<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Reports whether the site can read YouTube.
 *
 * The lesson durations come from YouTube, and the sources that publish them
 * are not all available from every machine:
 *
 *   - The Data API answers exactly, but it needs an API key.
 *   - The watch page publishes the length, but YouTube answers some server
 *     addresses with a "Sign in to confirm you're not a bot" page instead.
 *   - The innertube endpoints publish titles and lists, not the length of
 *     the video that was asked for.
 *
 * The site owner cannot see any of this from the outside: a playlist sync
 * that cannot read a single length still reports success. This class turns
 * that into something the admin screen can show, so the reason a duration
 * is missing is visible instead of guessed at.
 */
class YouTubeConnection
{
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) '
        .'AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    /**
     * The state of every source, keyed by its name.
     *
     * @return array<string,array{ok:bool,label:string,detail:string}>
     */
    public function report(?string $probeVideoId = null): array
    {
        $key = $this->apiKey();
        $videoId = $probeVideoId ?: $this->anyLessonVideoId();

        $report = [];

        $report['api_key'] = [
            'ok' => (bool) $key,
            'label' => 'YouTube Data API key',
            'detail' => $key
                ? 'A key is saved. Durations are read from the API, which is exact and is not affected by YouTube blocking the server address.'
                : 'No key is saved. Add one in Settings to make the durations exact and reliable.',
        ];

        if ($key && $videoId) {
            $api = $this->probeApi($key, $videoId);
            $report['api_key']['ok'] = $api['ok'];
            $report['api_key']['detail'] = $api['detail'];
        }

        $watch = $this->probeWatchPage($videoId);
        $report['watch_page'] = [
            'ok' => $watch['ok'],
            'label' => 'YouTube watch page',
            'detail' => $watch['detail'],
        ];

        $report['overall_ok'] = ($report['api_key']['ok'] || $watch['ok']);

        return $report;
    }

    /**
     * A plain summary for the admin screen.
     *
     * @return array{ok:bool,title:string,detail:string}
     */
    public function summary(?string $probeVideoId = null): array
    {
        $report = $this->report($probeVideoId);

        $apiOk = $report['api_key']['ok'];
        $watchOk = $report['watch_page']['ok'];

        if ($apiOk) {
            return [
                'ok' => true,
                'title' => 'Video times are being read',
                'detail' => 'The YouTube Data API key is working, so every video length is read exactly.',
            ];
        }

        if ($watchOk) {
            return [
                'ok' => true,
                'title' => 'Video times are being read, but a key would make it sturdier',
                'detail' => 'The watch page answers from this server. Adding a Data API key removes the dependence on it.',
            ];
        }

        return [
            'ok' => false,
            'title' => 'Video times cannot be read from this server',
            'detail' => 'YouTube is refusing this server address ("Sign in to confirm you\'re not a bot"). '
                .'Add a YouTube Data API key in Settings — the API is not blocked, and it reads every length exactly.',
        ];
    }

    /**
     * The API key that is in use.
     */
    public function apiKey(): ?string
    {
        $key = config('services.youtube.key') ?: (setting('stats.youtube_api_key') ?: null);

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    /**
     * Test the Data API with the saved key.
     *
     * @return array{ok:bool,detail:string}
     */
    private function probeApi(string $key, ?string $videoId): array
    {
        if (! $videoId) {
            return ['ok' => false, 'detail' => 'A key is saved, but there is no lesson with a video to test it against.'];
        }

        try {
            $res = Http::timeout(15)->get('https://www.googleapis.com/youtube/v3/videos', [
                'part' => 'contentDetails',
                'id' => $videoId,
                'key' => $key,
            ]);

            if ($res->successful()) {
                $items = $res->json('items') ?? [];

                return [
                    'ok' => count($items) > 0,
                    'detail' => count($items) > 0
                        ? 'The key works. The API answers with the exact length of every video.'
                        : 'The key was accepted but YouTube returned no video for it.',
                ];
            }

            $message = $res->json('error.message') ?? 'HTTP '.$res->status();

            return [
                'ok' => false,
                'detail' => 'The key was refused: '.$message
                    .' Check that the YouTube Data API v3 is enabled for the project the key belongs to.',
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'detail' => 'Could not reach the Data API: '.$e->getMessage()];
        }
    }

    /**
     * Test the watch page.
     *
     * @return array{ok:bool,detail:string}
     */
    private function probeWatchPage(?string $videoId): array
    {
        if (! $videoId) {
            return ['ok' => false, 'detail' => 'There is no lesson with a video to test the watch page against.'];
        }

        try {
            $res = Http::timeout(15)
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])
                ->get('https://www.youtube.com/watch?v='.$videoId);

            if (! $res->successful()) {
                return ['ok' => false, 'detail' => 'The watch page answered with HTTP '.$res->status().'.'];
            }

            $body = $res->body();

            if (str_contains($body, 'Sign in to confirm')) {
                return [
                    'ok' => false,
                    'detail' => 'YouTube is refusing this server address with a bot check, so the watch page carries no length. '
                        .'A Data API key gets around this, because the API is not blocked.',
                ];
            }

            if (preg_match('/"lengthSeconds":"(\d+)"/', $body, $m)) {
                return [
                    'ok' => true,
                    'detail' => 'The watch page answers from this server, and it publishes the length.',
                ];
            }

            return ['ok' => false, 'detail' => 'The watch page answered but did not publish a length for this video.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'detail' => 'Could not reach the watch page: '.$e->getMessage()];
        }
    }

    /**
     * Any lesson that has a video, to test against.
     */
    private function anyLessonVideoId(): ?string
    {
        return \App\Models\Lesson::whereNotNull('youtube_video_id')
            ->where('youtube_video_id', '!=', '')
            ->value('youtube_video_id');
    }
}
