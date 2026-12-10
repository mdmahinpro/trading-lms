<?php

namespace App\Services;

use App\Models\RagChunk;
use App\Models\RagDocument;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class RagService
{
    private function baseUrl(): string
    {
        return rtrim(Setting::get('rag.base_url') ?: config('services.openai.base_url', 'https://api.openai.com/v1'), '/');
    }

    private function chatModel(): string
    {
        return Setting::get('rag.chat_model') ?: 'gpt-4o-mini';
    }

    private function embeddingModel(): string
    {
        return Setting::get('rag.embedding_model') ?: 'text-embedding-3-small';
    }

    private function key(): ?string
    {
        return (Setting::get('rag.openai_key') ?: config('services.openai.key')) ?: null;
    }

    /**
     * Chunk a document into ~800-character passages (with overlap) and store each.
     * When an API key is present each chunk is also embedded for semantic search;
     * without a key the chunks are still stored and used by keyword search.
     */
    public function reindex(RagDocument $document, string $text): int
    {
        $document->chunks()->delete();

        $chunks = $this->chunk($text);
        $count = 0;

        foreach ($chunks as $i => $chunk) {
            RagChunk::create([
                'rag_document_id' => $document->id,
                'position' => $i,
                'content' => $chunk,
                'embedding' => $this->embed($chunk),
            ]);
            $count++;
        }

        $document->update(['indexed_at' => now()]);

        return $count;
    }

    /**
     * Answer a question using ONLY retrieved chunks. Returns [answer, sources].
     *
     * Two modes:
     *  - With an API key: embeddings + LLM, strictly grounded in the document.
     *  - Without a key: keyword retrieval + a direct quote from the best
     *    matching passage (works with zero setup, never invents facts).
     * If nothing relevant is found, returns the fixed fallback — never hallucinates (C25).
     */
    public function answer(string $question): array
    {
        $fallback = Setting::get('rag.fallback', "I don't have that information in the course guide — please contact support.");

        $hasKey = (bool) $this->key();

        // Without a key we cannot embed the query — use keyword retrieval instead.
        if (! $hasKey) {
            return $this->answerWithoutKey($question, $fallback);
        }

        $query = $this->embed($question);
        if (! $query) {
            // Key exists but call failed — degrade to keyword mode rather than break.
            return $this->answerWithoutKey($question, $fallback);
        }

        $chunks = RagChunk::query()
            ->whereHas('ragDocument', fn ($q) => $q->where('is_active', true))
            ->get();

        if ($chunks->isEmpty()) {
            return [$fallback, []];
        }

        $scored = $chunks->map(function (RagChunk $c) use ($query) {
            $emb = is_array($c->embedding) ? $c->embedding : json_decode((string) $c->embedding, true);

            return ['chunk' => $c, 'score' => $this->cosine($query, $emb ?: [])];
        })->sortByDesc('score')->take(4)->filter(fn ($x) => $x['score'] >= 0.30);

        if ($scored->isEmpty()) {
            return [$fallback, []];
        }

        $context = $scored->map(fn ($x) => '- '.$x['chunk']->content)->implode("\n\n");

        $system = "You are a friendly human support agent for a forex and trading education website. "
            ."Speak naturally and warmly, like a helpful person chatting — never mention documents, passages, sources or 'the context'. "
            ."Answer the question using ONLY the information in the CONTEXT below. "
            ."If the answer is not in the context, say exactly: \"{$fallback}\" and nothing else. "
            ."Never invent facts, prices, names or promises. Never give financial advice or profit guarantees. "
            ."Keep it short (1-3 sentences), clear and conversational.";

        $user = "CONTEXT (course information):\n{$context}\n\nCUSTOMER QUESTION: {$question}";

        $answer = $this->chat($system, $user);

        if (! $answer || stripos($answer, $fallback) !== false) {
            return [$fallback, []];
        }

        $sources = $scored->map(fn ($x) => mb_substr($x['chunk']->content, 0, 80))->values()->all();

        return [$answer, $sources];
    }

    /**
     * No-API-key mode: find the best matching knowledge-base entry and reply with
     * its answer in a natural, support-style sentence. Purely local, never invents content.
     */
    private function answerWithoutKey(string $question, string $fallback): array
    {
        $chunks = RagChunk::query()
            ->whereHas('ragDocument', fn ($q) => $q->where('is_active', true))
            ->get();

        if ($chunks->isEmpty()) {
            return [$fallback, []];
        }

        // A Q&A-style document: every chunk is "Q: … A: …". Match on the question.
        $qa = $this->matchQaPair($question, $chunks->pluck('content'));
        if ($qa !== null) {
            return [$qa['answer'], [$qa['question']]];
        }

        // Casual greetings get a warm, human response instead of the fallback.
        $greeting = $this->greetingReply($question);
        if ($greeting !== null) {
            return [$greeting, []];
        }

        $words = $this->keywords($question);
        if (empty($words)) {
            return [$fallback, []];
        }

        $scored = $chunks->map(function (RagChunk $c) use ($words) {
            $haystack = mb_strtolower($c->content);
            $hits = 0;
            foreach ($words as $w) {
                $hits += mb_substr_count($haystack, $w);
            }
            if ($hits === 0) {
                return ['chunk' => $c, 'score' => 0.0];
            }

            // Prefer the passage where matched keywords are concentrated (density),
            // so a short, focused paragraph beats a longer nearby one.
            $density = $hits / max(1, mb_strlen($haystack) / 100);
            // Coverage = share of the question's keywords present in this passage.
            $coverage = $hits / max(1, count($words));

            return ['chunk' => $c, 'score' => $coverage + $density * 0.25];
        })->sortByDesc('score')->filter(fn ($x) => $x['score'] > 0)->take(1);

        if ($scored->isEmpty()) {
            return [$fallback, []];
        }

        $best = $scored->first()['chunk'];

        return [$this->composeReply($question, $best->content), [mb_substr($best->content, 0, 80)]];
    }

    /**
     * Turn a retrieved passage into a short, human reply.
     *
     * The document may be a formatted spec with headings, bullets and labelled
     * lines (e.g. "Q: … A: …", "Who is the instructor:"). We pull out the fact
     * that answers the question and reply in a plain, friendly sentence instead
     * of pasting the raw passage.
     */
    private function composeReply(string $question, string $raw): string
    {
        $passage = $this->cleanPassage($raw);
        $facts = $this->extractFacts($passage);
        $q = mb_strtolower($question);

        // 1) Instructor / mentor.
        if (preg_match('/\b(instructor|mentor|teacher|tutor|trainer|lecturer|who teaches)\b/', $q)) {
            $name = $this->findInstructor($facts);
            if (! $name) {
                // The name may live in a different passage — scan the whole document.
                $name = $this->findInstructor($this->extractFacts($this->cleanPassage($this->allActiveText())));
            }
            if ($name) {
                return "The course is taught by {$name}. You can read more about them on our About page.";
            }
        }

        // 2) "Who is/are X?" → answer with the matching labelled fact if we have one.
        if (preg_match('/^(who|what|which)\b/', $q)) {
            $labelled = $this->matchLabelledAnswer($q, $facts);
            if ($labelled) {
                return $this->polish($labelled);
            }
        }

        // 3) Any labelled answer whose label shares the question's key words.
        $labelled = $this->matchLabelledAnswer($q, $facts);
        if ($labelled) {
            return $this->polish($labelled);
        }

        // 4) Fall back to the most relevant standalone fact/sentence.
        $best = $this->bestFact($q, $facts ?: [$passage]);
        if ($best) {
            return $this->polish($best);
        }

        return $this->polish($passage);
    }

    /** Strip control characters, markdown marks and collapse whitespace. */
    private function cleanPassage(string $text): string
    {
        $text = preg_replace('/\*\*|__|`|#+\s*/u', '', $text);
        $text = preg_replace('/\s+/', ' ', (string) $text);

        return trim((string) $text);
    }

    /**
     * Break a passage into atomic facts: each sentence, bullet, and "Label: value"
     * line becomes its own unit so we can pick the one that answers the question.
     *
     * @return array<int,array{label:string|null,text:string}>
     */
    private function extractFacts(string $passage): array
    {
        $facts = [];

        // Split on sentence ends, bullets and "Q:/A:" markers.
        $parts = preg_split('/(?<=[.!?])\s+|\s*[•\-\x{2013}]\s+|(?:\bQ\s*:)/u', $passage);

        foreach ($parts as $part) {
            $part = trim($part, " \t\n\r\0\x0B:;-");

            // Drop leftover "A:" prefixes and stray labels like "Q".
            $part = preg_replace('/^A\s*:\s*/u', '', $part);
            $part = trim($part);

            if ($part === '' || mb_strlen($part) < 4) {
                continue;
            }

            $label = null;
            if (preg_match('/^([^:?]{2,40}):\s*(.+)$/u', $part, $m)) {
                $label = mb_strtolower(trim($m[1]));
                $part = trim($m[2]);
                if ($part === '') {
                    continue;
                }
            }

            // A bare question is not an answer — skip it (it comes from "Q: …" spec blocks).
            if (preg_match('/\?\s*$/u', $part)) {
                continue;
            }

            // Hard cap: a fact should be readable, not a wall of text.
            if (mb_strlen($part) > 260) {
                $part = mb_substr($part, 0, 260);
                $cut = mb_strrpos($part, ' ');
                if ($cut !== false && $cut > 120) {
                    $part = mb_substr($part, 0, $cut);
                }
                $part = rtrim($part, " ,;").'.';
            }

            $facts[] = ['label' => $label, 'text' => $part];
        }

        return $facts;
    }

    /** Find a person's name from labels like "Instructor:", "Mentor:", "Taught by". */
    private function findInstructor(array $facts): ?string
    {
        foreach ($facts as $f) {
            if ($f['label'] !== null && preg_match('/instructor|mentor|teacher|tutor|trainer|taught by|by$/u', $f['label'])) {
                $name = $this->personName($f['text']);
                if ($name) {
                    return $name;
                }
            }
            if (preg_match('/(?:instructor|mentor|teacher|tutor|trainer|taught by)\s*(?:is|:)?\s+([A-Z][\p{L}.\'-]+(?:\s+[A-Z][\p{L}.\'-]+){0,2})/u', $f['text'], $m)) {
                $name = $this->personName($m[1]);
                if ($name) {
                    return $name;
                }
            }
        }

        return null;
    }

    private function personName(string $text): ?string
    {
        $text = trim($text);
        if (preg_match('/^([A-Z][\p{L}.\'-]+(?:\s+[A-Z][\p{L}.\'-]+){0,2})/u', $text, $m)) {
            return $m[1];
        }

        return null;
    }

    /** Pick the labelled fact whose label best overlaps the question. */
    private function matchLabelledAnswer(string $q, array $facts): ?string
    {
        $qWords = $this->keywords($q);
        $bestScore = 0.0;
        $bestText = null;

        foreach ($facts as $f) {
            if ($f['label'] === null) {
                continue;
            }
            $labelWords = $this->keywords($f['label']);
            if (! $labelWords) {
                continue;
            }
            $overlap = count(array_intersect($qWords, $labelWords));
            if ($overlap === 0) {
                continue;
            }
            $score = $overlap / count($labelWords);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestText = $f['text'];
            }
        }

        return $bestScore >= 0.5 ? $bestText : null;
    }

    /** Score every fact against the question and return the most relevant one. */
    private function bestFact(string $q, array $facts): ?string
    {
        $qWords = $this->keywords($q);
        if (! $qWords) {
            return $facts[0]['text'] ?? null;
        }

        $best = null;
        $bestScore = 0.0;
        foreach ($facts as $f) {
            $text = is_array($f) ? $f['text'] : $f;
            $hay = mb_strtolower($text);
            $hits = 0;
            foreach ($qWords as $w) {
                if (mb_strpos($hay, $w) !== false) {
                    $hits++;
                }
            }
            if ($hits === 0) {
                continue;
            }
            // Reward keyword coverage, and mildly prefer complete sentences
            // over very short fragments ("Payment.", "Yes.").
            $score = ($hits / count($qWords)) + min(0.4, mb_strlen($text) / 400);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $text;
            }
        }

        return $bestScore >= 0.15 ? $best : null;
    }

    /** Tidy a fact into a natural sentence with a capital letter and a full stop. */
    private function polish(string $text): string
    {
        $text = $this->cleanPassage($text);
        // Remove numbered list markers and leftover spec labels.
        $text = preg_replace('/^\d+[.)]\s*/u', '', $text);
        $text = preg_replace('/\b(?:SYSTEM|NOTE|NOTE FOR THE ADMIN)[^:]*:/iu', '', $text);
        $text = trim($text, " \t\n\r\0\x0B-");

        if ($text === '') {
            return mb_strtoupper(mb_substr('I', 0, 1)).'m not sure.';
        }

        $text = mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
        if (! preg_match('/[.!?]$/u', $text)) {
            $text .= '.';
        }

        return $text;
    }

    /** All active-document text, for cross-passage lookups (e.g. a name in another chunk). */
    private function allActiveText(): string
    {
        return RagChunk::query()
            ->whereHas('ragDocument', fn ($q) => $q->where('is_active', true))
            ->orderBy('position')
            ->pluck('content')
            ->implode("\n");
    }

    /** Warm reply for simple greetings (hi, hello, salam…), else null. */
    private function greetingReply(string $question): ?string
    {
        $q = trim(mb_strtolower($question), " \t\n\r.!?,");
        if ($q === '') {
            return null;
        }

        $greetings = ['hi', 'hello', 'hey', 'hiya', 'salam', 'salaam', 'assalamu alaikum', 'assalamualaikum', 'good morning', 'good afternoon', 'good evening', 'thanks', 'thank you', 'thankyou', 'ok', 'okay'];
        if (in_array($q, $greetings, true)) {
            return $q === 'thanks' || $q === 'thank you' || $q === 'thankyou'
                ? "You're welcome! Is there anything else I can help you with?"
                : "Hello! 👋 I'm here to help. You can ask me about our courses, prices, payment, enrollment, or support.";
        }

        return null;
    }

    /**
     * Match a user's question against "Q: … A: …" pairs in the knowledge base.
     * Returns ['question' => …, 'answer' => …] for the best match, or null.
     *
     * @param  \Illuminate\Support\Collection<int,string>|array<int,string>  $chunks
     */
    private function matchQaPair(string $question, $chunks): ?array
    {
        $pairs = [];
        foreach ($chunks as $content) {
            if (preg_match('/Q\s*:\s*(.+?)\s*\nA\s*:\s*(.+)/su', $content, $m)) {
                $pairs[] = ['question' => trim($m[1]), 'answer' => trim($m[2])];
            }
        }

        if (! $pairs) {
            return null;
        }

        $qWords = $this->keywords($question);
        if (! $qWords) {
            return null;
        }

        $best = null;
        $bestScore = 0.0;
        foreach ($pairs as $pair) {
            $qDoc = array_unique($this->keywords($pair['question']));
            $aDoc = array_unique($this->keywords($pair['answer']));

            // The stored question matters more than the answer text.
            $qHits = count(array_intersect($qWords, $qDoc));
            $aHits = count(array_intersect($qWords, $aDoc));
            if ($qHits + $aHits === 0) {
                continue;
            }

            $score = ($qHits / count($qWords)) + ($aHits / count($qWords)) * 0.35;
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $pair;
            }
        }

        // Require decent overlap so off-topic questions still fall back.
        return $bestScore >= 0.34 ? $best : null;
    }

    /** Extract meaningful search keywords (drop short/common words). */
    private function keywords(string $text): array
    {
        $stop = ['the','and','for','are','was','you','your','can','how','what','when','where','who','why','does','do','is','it','to','of','in','on','at','a','an','i','my','me','we','our','this','that','with','have','has','will','be','from','about','not'];
        $words = preg_split('/[^a-z0-9]+/', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_filter($words, fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, $stop, true));

        return array_values(array_unique($words));
    }

    /* ----------------------------------------------------------------- */

    private function chunk(string $text): array
    {
        $text = preg_replace("/\r\n/", "\n", trim($text));
        // Strip a UTF-8 BOM that editors often prepend.
        $text = preg_replace('/^\x{FEFF}/u', '', $text);

        // A Q&A document: keep each "Q: … A: …" pair intact as one chunk.
        if (preg_match_all('/^\s*Q\s*:\s*.+?^\s*A\s*:\s*.+?(?=^\s*Q\s*:|\z)/msu', $text, $m) && count($m[0]) >= 2) {
            return array_values(array_filter(array_map('trim', $m[0])));
        }

        // Hard cap for one chunk; passages also break at natural line breaks.
        $size = 800;
        $overlap = 120;
        // Preferred passage length: keep chunks focused on one topic.
        $soft = 320;

        // First split into short blocks on line breaks so each passage stays topical.
        $paragraphs = preg_split("/\n+/", $text);
        $blocks = [];
        $buffer = '';

        foreach ($paragraphs as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }

            // A line that looks like a heading ("Refund Policy", "Payment Methods")
            // always starts a new passage, so topics stay separate.
            $isHeading = mb_strlen($p) <= 60 && ! preg_match('/[.!?:;]$/u', $p)
                && preg_match('/^[A-Z0-9]/u', $p) && ! preg_match('/\d{4}/', $p)
                && substr_count($p, ' ') <= 8;

            if ($isHeading && $buffer !== '') {
                $blocks[] = $buffer;
                $buffer = '';
            }

            // A single huge paragraph is hard-split below.
            if (mb_strlen($p) > $size) {
                if ($buffer !== '') {
                    $blocks[] = $buffer;
                    $buffer = '';
                }
                foreach ($this->hardSplit($p, $size, $overlap) as $piece) {
                    $blocks[] = $piece;
                }

                continue;
            }

            // Merge small paragraphs until the soft passage size is reached.
            if ($buffer !== '' && mb_strlen($buffer) + mb_strlen($p) + 2 > $soft) {
                $blocks[] = $buffer;
                $buffer = '';
            }
            $buffer = $buffer === '' ? $p : $buffer."\n\n".$p;
        }

        if ($buffer !== '') {
            $blocks[] = $buffer;
        }

        return array_values(array_filter($blocks));
    }

    /** Split an oversized paragraph into overlapping windows. */
    private function hardSplit(string $text, int $size, int $overlap): array
    {
        $out = [];
        $len = mb_strlen($text);
        $step = max(1, $size - $overlap);

        for ($start = 0; $start < $len; $start += $step) {
            $out[] = trim(mb_substr($text, $start, $size));
            if ($start + $size >= $len) {
                break;
            }
        }

        return $out;
    }

    private function embed(string $text): ?array
    {
        $key = $this->key();
        if (! $key) {
            return null;
        }

        try {
            $res = Http::withToken($key)->timeout(20)->post($this->baseUrl().'/embeddings', [
                'model' => $this->embeddingModel(),
                'input' => $text,
            ]);

            if (! $res->successful()) {
                report(new \RuntimeException('Embedding error: '.$res->status().' '.$res->body()));

                return null;
            }

            return $res->json('data.0.embedding');
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    private function chat(string $system, string $user): ?string
    {
        $key = $this->key();
        if (! $key) {
            return null;
        }

        try {
            $res = Http::withToken($key)->timeout(30)->post($this->baseUrl().'/chat/completions', [
                'model' => $this->chatModel(),
                'temperature' => 0.1,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $user],
                ],
            ]);

            if (! $res->successful()) {
                report(new \RuntimeException('Chat error: '.$res->status().' '.$res->body()));

                return null;
            }

            return $res->json('choices.0.message.content');
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    private function cosine(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        if ($n === 0) {
            return 0.0;
        }
        $dot = 0.0; $na = 0.0; $nb = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dot += $a[$i] * $b[$i];
            $na += $a[$i] * $a[$i];
            $nb += $b[$i] * $b[$i];
        }

        return ($na && $nb) ? ($dot / (sqrt($na) * sqrt($nb))) : 0.0;
    }
}
