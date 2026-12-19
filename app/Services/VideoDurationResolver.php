<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Reads the length of a YouTube video.
 *
 * YouTube publishes the length in several places, and which ones answer
 * depends on the machine asking:
 *
 *   - The Data API answers with exact seconds, but it needs an API key.
 *   - The watch page carries the length, but YouTube refuses it from some
 *     server addresses with a "Sign in to confirm you're not a bot" page.
 *   - The innertube "next" endpoint is a different service to the player
 *     endpoint, and it is usually still reachable when the player one is
 *     not. It publishes the length of the videos it lists.
 *   - The oEmbed endpoint answers with the title, and never with a length.
 *
 * The resolver tries them in that order and takes the first length it is
 * given. A source that is not answered is skipped, so one blocked address
 * never stops the others from working.
 *
 * Nothing here throws. A length that cannot be read is reported as null, so
 * the caller can tell "no length" from "a video that is zero seconds long".
 */
class VideoDurationResolver
{
    /** How long to wait for YouTube before giving up on a source. */
    private const TIMEOUT = 15;

    /** The browser agent YouTube serves the fullest pages to. */
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) '
        .'AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    /**
     * The length of one video, in seconds, or null when it cannot be read.
     */
    public function for(string $videoId): ?int
    {
        $videoId = trim($videoId);

        if ($videoId === '') {
            return null;
        }

        if ($key = $this->apiKey()) {
            $seconds = $this->fromDataApi($key, [$videoId])[$videoId] ?? null;

            if ($seconds) {
                return $seconds;
            }
        }

        return $this->fromWatchPage($videoId)
            ?? $this->fromInnertube($videoId);
    }

    /**
     * The length of several videos at once.
     *
     * @param  array<int,string>  $ids
     * @return array<string,int> videoId => seconds
     */
    public function forMany(array $ids): array
    {
        $ids = array_values(array_filter(array_map('trim', $ids)));

        if ($ids === []) {
            return [];
        }

        $found = [];

        // The Data API answers for fifty videos in one request, so it is
        // always tried first when a key is available.
        if ($key = $this->apiKey()) {
            $found = $this->fromDataApi($key, $ids);
        }

        $missing = array_values(array_diff($ids, array_keys($found)));

        if ($missing === []) {
            return $found;
        }

        // The watch page is one request per video. It is only used for the
        // videos the API did not answer for.
        foreach ($missing as $id) {
            $seconds = $this->fromWatchPage($id);

            if ($seconds) {
                $found[$id] = $seconds;
            }
        }

        $stillMissing = array_values(array_diff($missing, array_keys($found)));

        if ($stillMissing === []) {
            return $found;
        }

        // The innertube endpoint is the last resort. It is reached when the
        // watch page refuses the request, which is what happens on a server
        // address that YouTube does not trust.
        foreach ($stillMissing as $id) {
            $seconds = $this->fromInnertube($id);

            if ($seconds) {
                $found[$id] = $seconds;
            }
        }

        return $found;
    }

    /**
     * The length from the Data API.
     *
     * @param  array<int,string>  $ids
     * @return array<string,int>
     */
    private function fromDataApi(string $key, array $ids): array
    {
        $durations = [];

        foreach (array_chunk($ids, 50) as $batch) {
            try {
                $res = Http::timeout(self::TIMEOUT)->get('https://www.googleapis.com/youtube/v3/videos', [
                    'part' => 'contentDetails',
                    'id' => implode(',', $batch),
                    'key' => $key,
                ]);

                if (! $res->successful()) {
                    continue;
                }

                foreach ($res->json('items') ?? [] as $video) {
                    $seconds = $this->iso8601ToSeconds($video['contentDetails']['duration'] ?? 'PT0S');

                    if ($seconds > 0 && isset($video['id'])) {
                        $durations[$video['id']] = $seconds;
                    }
                }
            } catch (\Throwable) {
                // A length is a nice-to-have. One failed request does not
                // stop the other sources from being tried.
            }
        }

        return $durations;
    }

    /**
     * The length from the watch page.
     *
     * The watch page publishes the length twice: once in whole seconds and
     * once in milliseconds. The seconds value is the one to trust, so it is
     * read first.
     */
    private function fromWatchPage(string $videoId): ?int
    {
        try {
            $res = Http::timeout(self::TIMEOUT)
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])
                ->get('https://www.youtube.com/watch?v='.$videoId);

            if (! $res->successful()) {
                return null;
            }

            $body = $res->body();

            if (preg_match('/"lengthSeconds":"(\d+)"/', $body, $m)) {
                $seconds = (int) $m[1];

                if ($seconds > 0) {
                    return $seconds;
                }
            }

            if (preg_match('/"approxDurationMs":"(\d+)"/', $body, $m)) {
                $seconds = (int) round(((int) $m[1]) / 1000);

                if ($seconds > 0) {
                    return $seconds;
                }
            }
        } catch (\Throwable) {
            // The next source is tried instead.
        }

        return null;
    }

    /**
     * The length from the innertube "next" endpoint.
     *
     * This is the endpoint the watch page itself calls. It is a different
     * service to the player endpoint, and it stays reachable on the server
     * addresses where the player endpoint answers with a bot check.
     *
     * The response lists the video that was asked for together with the
     * videos around it, and every one of them carries a "lengthText" such
     * as "12:34". The video that was asked for is picked out by its id.
     */
    private function fromInnertube(string $videoId): ?int
    {
        try {
            $res = Http::timeout(self::TIMEOUT)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Origin' => 'https://www.youtube.com',
                    'User-Agent' => self::USER_AGENT,
                    'X-YouTube-Client-Name' => '1',
                    'X-YouTube-Client-Version' => '2.20240726.00.00',
                ])
                ->post('https://www.youtube.com/youtubei/v1/next', [
                    'context' => [
                        'client' => [
                            'clientName' => 'WEB',
                            'clientVersion' => '2.20240726.00.00',
                            'hl' => 'en',
                            'gl' => 'US',
                            'platform' => 'DESKTOP',
                            'userAgent' => self::USER_AGENT,
                        ],
                    ],
                    'videoId' => $videoId,
                ]);

            if (! $res->successful()) {
                return null;
            }

            $seconds = $this->lengthFromInnertube($res->body(), $videoId);

            if ($seconds) {
                return $seconds;
            }
        } catch (\Throwable) {
            // Nothing else can be tried, so the length stays unknown.
        }

        return null;
    }

    /**
     * Find the length of one video inside an innertube response.
     *
     * The response is walked for objects that hold both a video id and a
     * length, so the video that was asked for is matched rather than the
     * first length that happens to be in the page.
     */
    private function lengthFromInnertube(string $body, string $videoId): ?int
    {
        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            return null;
        }

        $found = $this->walkForLength($decoded, $videoId);

        return $found;
    }

    /**
     * Walk a decoded innertube response for the length of one video.
     *
     * @param  array<mixed>  $node
     */
    private function walkForLength(array $node, string $videoId): ?int
    {
        foreach ($node as $key => $value) {
            // The video id can sit on its own, as a plain string, with the
            // length in the object that holds it.
            if ($key === 'videoId' && $value === $videoId) {
                $seconds = $this->lengthTextToSeconds($this->lengthTextIn($node));

                if ($seconds) {
                    return $seconds;
                }
            }

            if (! is_array($value)) {
                continue;
            }

            // The shape that carries both: a renderer with a video id and a
            // length next to it.
            if (isset($value['videoId']) && $value['videoId'] === $videoId) {
                $seconds = $this->lengthTextToSeconds($this->lengthTextIn($value));

                if ($seconds) {
                    return $seconds;
                }
            }

            $found = $this->walkForLength($value, $videoId);

            if ($found) {
                return $found;
            }
        }

        return null;
    }

    /**
     * The "lengthText" value of an object, whichever key it sits under.
     *
     * @param  array<mixed>  $node
     */
    private function lengthTextIn(array $node): ?string
    {
        $candidates = [
            $node['lengthText'] ?? null,
            $node['lengthText']->simpleText ?? null,
            $node['lengthSeconds'] ?? null,
            $node['approxDurationMs'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                return $candidate;
            }

            if (is_object($candidate) && isset($candidate->simpleText)) {
                return (string) $candidate->simpleText;
            }

            // The response is decoded into plain arrays, so the text sits
            // in an array of its own.
            if (is_array($candidate) && isset($candidate['simpleText'])) {
                return (string) $candidate['simpleText'];
            }
        }

        return null;
    }

    /**
     * Turn "12:34" or "1:02:03" into seconds.
     *
     * A plain number is read as seconds. The millisecond value is read as
     * milliseconds.
     */
    private function lengthTextToSeconds(?string $length): ?int
    {
        if ($length === null || $length === '') {
            return null;
        }

        if (str_contains($length, ':')) {
            $parts = array_reverse(explode(':', $length));
            $seconds = 0;

            foreach ($parts as $i => $part) {
                $seconds += ((int) $part) * (60 ** $i);
            }

            return $seconds > 0 ? $seconds : null;
        }

        $number = (int) $length;

        if ($number <= 0) {
            return null;
        }

        // A value this large is a millisecond count rather than seconds.
        return $number > 100000 ? (int) round($number / 1000) : $number;
    }

    private function apiKey(): ?string
    {
        return config('services.youtube.key') ?: (setting('stats.youtube_api_key') ?: null);
    }

    private function iso8601ToSeconds(string $duration): int
    {
        try {
            $d = new \DateInterval($duration);

            return ($d->d * 86400) + ($d->h * 3600) + ($d->i * 60) + $d->s;
        } catch (\Throwable) {
            return 0;
        }
    }
}
