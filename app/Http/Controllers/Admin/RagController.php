<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RagDocument;
use App\Models\Setting;
use App\Services\RagService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RagController extends Controller
{
    public function index()
    {
        // First visit on a fresh site: load the starter knowledge base so the
        // AI Assistant answers out of the box. The admin can replace it any time.
        if (! RagDocument::where('is_active', true)->exists()) {
            $starter = base_path('docs/KNOWLEDGE-BASE-STARTER.txt');
            if (is_file($starter)) {
                DB::transaction(function () use ($starter) {
                    $text = file_get_contents($starter);
                    if (trim((string) $text) === '') {
                        return;
                    }
                    $doc = RagDocument::create([
                        'title' => 'Trading Path Academy — Course Guide & FAQ',
                        'filename' => 'KNOWLEDGE-BASE-STARTER.txt',
                        'is_active' => true,
                    ]);
                    app(RagService::class)->reindex($doc, $text);
                });
            }
        }

        return view('admin.rag.index', [
            'document' => RagDocument::where('is_active', true)->latest()->first(),
            'documents' => RagDocument::latest()->get(),
            'settings' => [
                'enabled' => setting('rag.enabled', '1') === '1',
                'key' => setting('rag.openai_key'),
                'base_url' => setting('rag.base_url') ?: 'https://api.openai.com/v1',
                'chat_model' => setting('rag.chat_model') ?: 'gpt-4o-mini',
                'embedding_model' => setting('rag.embedding_model') ?: 'text-embedding-3-small',
                'fallback' => setting('rag.fallback'),
            ],
        ]);
    }

    /** Save the AI assistant configuration (key, base URL, models, fallback, toggle). */
    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['nullable'],
            'openai_key' => ['nullable', 'string', 'max:400'],
            'base_url' => ['nullable', 'url', 'max:400'],
            'chat_model' => ['nullable', 'string', 'max:120'],
            'embedding_model' => ['nullable', 'string', 'max:120'],
            'fallback' => ['nullable', 'string', 'max:1000'],
        ]);

        Setting::set('rag.enabled', $request->boolean('enabled') ? '1' : '0', 'boolean', 'support');

        // Only overwrite the key when a new value is typed (leaving it blank keeps the existing key).
        if (! empty($data['openai_key'])) {
            Setting::set('rag.openai_key', trim($data['openai_key']), 'string', 'support');
        }
        if ($request->boolean('clear_key')) {
            Setting::set('rag.openai_key', '', 'string', 'support');
        }

        Setting::set('rag.base_url', $data['base_url'] ?: 'https://api.openai.com/v1', 'string', 'support');
        Setting::set('rag.chat_model', $data['chat_model'] ?: 'gpt-4o-mini', 'string', 'support');
        Setting::set('rag.embedding_model', $data['embedding_model'] ?: 'text-embedding-3-small', 'string', 'support');
        Setting::set('rag.fallback', $data['fallback'] ?: "I don't have that information in the course guide — please contact support.", 'text', 'support');

        return back()->with('status', 'AI assistant settings saved.');
    }

    /**
     * Upload the ONE source document. Replacing it rebuilds the whole index (C25).
     * Plain text / .md / .txt files are read directly.
     */
    public function store(Request $request, RagService $rag)
    {
        $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'file' => ['required', 'file', 'mimes:txt,md,csv,json', 'max:10240'],
        ]);

        $text = file_get_contents($request->file('file')->getRealPath());
        if (trim((string) $text) === '') {
            return back()->withErrors(['file' => 'The uploaded document is empty.']);
        }

        DB::transaction(function () use ($request, $rag, $text) {
            RagDocument::query()->update(['is_active' => false]);

            $doc = RagDocument::create([
                'title' => $request->title,
                'filename' => $request->file('file')->getClientOriginalName(),
                'is_active' => true,
            ]);

            $count = $rag->reindex($doc, $text);

            session()->flash('status', "Document indexed into {$count} chunks. The AI assistant now answers only from this document.");
        });

        return back();
    }

    /** Add the knowledge-base document by pasting text — no file or API key required. */
    public function storeText(Request $request, RagService $rag)
    {
        $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'text' => ['required', 'string', 'min:20'],
        ]);

        $doc = null;
        $count = 0;

        DB::transaction(function () use ($request, $rag, &$doc, &$count) {
            RagDocument::query()->update(['is_active' => false]);

            $doc = RagDocument::create([
                'title' => $request->title,
                'filename' => 'pasted-text.txt',
                'is_active' => true,
            ]);

            $count = $rag->reindex($doc, $request->input('text'));
        });

        $mode = setting('rag.openai_key') ? 'AI mode (semantic search)' : 'keyword mode (no API key)';

        return back()->with('status', "Knowledge base saved — {$count} chunks indexed in {$mode}.");
    }
}
