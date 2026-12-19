<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Module;
use Illuminate\Support\Facades\Http;

class YouTubeService
{
    public function __construct(private ?VideoDurationResolver $durations = null) {}

    /**
     * The resolver that reads the length of a video.
     *
     * It is created lazily so the service can still be built by hand, the
     * way the tests and the console commands do.
     */
    private function durations(): VideoDurationResolver
    {
        return $this->durations ??= app(VideoDurationResolver::class);
    }

    /**
     * Turn whatever the admin pasted into a playlist ID.
     * Accepts a bare ID or any YouTube URL containing ?list= / &list=.
     * Also supports the unlisted share format youtu.be/…/playlist?list=… .
     */
    public function extractPlaylistId(?string $input): ?string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }

        if (preg_match('/[?&]list=([A-Za-z0-9_-]{10,})/', $input, $m)) {
            return $m[1];
        }

        if (preg_match('/^([A-Za-z0-9_-]{10,})$/', $input)) {
            return $input;
        }

        return null;
    }

    /** Pull a single video ID out of a bare ID or any youtube URL. */
    public function extractVideoId(?string $input): ?string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }
        if (preg_match('/(?:v=|youtu\.be\/|embed\/|shorts\/)([A-Za-z0-9_-]{11})/', $input, $m)) {
            return $m[1];
        }
        if (preg_match('/^([A-Za-z0-9_-]{11})$/', $input)) {
            return $input;
        }

        return null;
    }

    /**
     * Sync a course's lessons from a playlist.
     *
     * Primary source is the public YouTube RSS feed — it needs NO API key and
     * returns every video in a (public or unlisted) playlist in order. If an
     * API key is configured we additionally fetch exact durations.
     */
    public function syncPlaylist(Course $course, ?string $paste = null): array
    {
        $playlistId = $this->extractPlaylistId($paste) ?: $this->extractPlaylistId($course->playlist_id);

        if (! $playlistId) {
            return ['ok' => false, 'message' => 'Paste a YouTube playlist link (e.g. https://youtube.com/playlist?list=PL…) or a playlist ID.'];
        }

        // Persist the detected ID so the next click is truly one-click.
        if ($playlistId !== $course->playlist_id) {
            $course->update(['playlist_id' => $playlistId]);
        }

        // ---- 1) Fetch the playlist videos. With an API key we get the FULL
        //         list; without one we use the public RSS feed (latest ~15 only). ----
        $key = $this->apiKey();
        $items = [];
        $error = null;

        if ($key) {
            [$items, $error] = $this->fetchPlaylistViaApi($playlistId, $key);
        }

        if (empty($items)) {
            [$rssItems, $rssError] = $this->fetchPlaylistViaRss($playlistId);
            $items = $rssItems;
            $error = $error ?: $rssError;
        }

        if (empty($items)) {
            return ['ok' => false, 'message' => $error ?: 'No videos found in that playlist. Make sure it is Unlisted or Public (not Private).'];
        }

        // ---- 3) Durations ----
        //
        // The length of every video is read so the player has a time to
        // show and the progress heartbeat has something to measure against.
        //
        // The resolver tries the Data API first (it needs a key), then the
        // watch page, then the innertube endpoint. The last one matters on
        // a server address that YouTube answers with a bot check, where the
        // watch page carries no length at all.
        $durations = $this->durations()->forMany(array_column($items, 'video_id'));

        // ---- 4) Upsert into a module (create one if the course has none) ----
        $module = $course->modules()->orderBy('position')->first();
        if (! $module) {
            $module = Module::create([
                'course_id' => $course->id,
                'title' => 'Course Lessons',
                'position' => 1,
            ]);
        }

        $created = 0;
        $updated = 0;
        $withDuration = 0;
        // Keep existing manual lessons; add/reorder synced ones after them.
        $basePos = (int) $module->lessons()->max('position');

        foreach ($items as $i => $it) {
            $lesson = $module->lessons()->where('youtube_video_id', $it['video_id'])->first();
            $isNew = ! $lesson;
            $lesson ??= $module->lessons()->make(['youtube_video_id' => $it['video_id']]);

            $lesson->fill([
                'title' => $lesson->title ?: $it['title'],
                'position' => $isNew ? $basePos + $i + 1 : $lesson->position,
                'duration_seconds' => $durations[$it['video_id']] ?? $lesson->duration_seconds,
                'published' => true,
            ])->save();

            if ($lesson->duration_seconds) {
                $withDuration++;
            }

            $isNew ? $created++ : $updated++;
        }

        $total = count($items);
        $missing = $total - $withDuration;

        // The message says what actually happened. A sync that silently
        // leaves the durations empty looks like it worked, and the problem
        // only shows up later on the lesson page.
        $message = "Playlist synced: {$created} new lesson(s) added, {$updated} updated. "
            ."{$total} videos in the playlist.";

        if ($missing > 0) {
            $message .= " {$missing} video(s) had no readable duration.";
        } else {
            $message .= ' All durations were read.';
        }

        return [
            'ok' => true,
            'message' => $message,
        ];
    }

    /** Resolve a single pasted video into [video_id, title?, duration_seconds?]. */
    public function resolveVideo(string $input): ?array
    {
        $id = $this->extractVideoId($input);
        if (! $id) {
            return null;
        }

        $title = null;
        $duration = null;

        // Try oEmbed (no key) for the title.
        try {
            $res = Http::timeout(10)->get('https://www.youtube.com/oembed', [
                'url' => 'https://www.youtube.com/watch?v='.$id,
                'format' => 'json',
            ]);
            if ($res->successful()) {
                $title = $res->json('title');
            }
        } catch (\Throwable) {
            // ignore
        }

        // The length is read through the resolver, which tries the Data
        // API, then the watch page, then the innertube endpoint. The last
        // one is what answers on a server address that YouTube refuses the
        // watch page on.
        $duration = $this->durations()->for($id);

        return ['video_id' => $id, 'title' => $title, 'duration_seconds' => $duration];
    }

    /* ------------------------------------------------------------------ */

    /**
     * The duration of one video, in seconds.
     *
     * The resolver reads the length from the Data API when a key is
     * configured, from the watch page when it answers, and from the
     * innertube endpoint when it does not.
     *
     * Returns null when the duration cannot be read, rather than zero, so
     * the caller can tell "no time" from "a video that is zero seconds
     * long".
     */
    public function durationFor(string $videoId): ?int
    {
        return $this->durations()->for($videoId);
    }

    private function apiKey(): ?string
    {
        return config('services.youtube.key') ?: (setting('stats.youtube_api_key') ?: null);
    }

    /**
     * @return array{0: array<int,array{video_id:string,title:string}>, 1: ?string} items + error
     */
    private function fetchPlaylistViaRss(string $playlistId): array
    {
        try {
            $res = Http::timeout(20)->get('https://www.youtube.com/feeds/videos.xml', [
                'playlist_id' => $playlistId,
            ]);

            if (! $res->successful()) {
                return [[], $res->status() === 404
                    ? 'That playlist was not found. Check the link, and make sure the playlist is Unlisted or Public.'
                    : 'YouTube returned HTTP '.$res->status().' while loading the playlist.'];
            }

            $xml = @simplexml_load_string($res->body());
            if (! $xml) {
                return [[], 'Could not read the playlist feed. Please check the playlist link.'];
            }

            $entries = $xml->entry ?? [];
            if (! count($entries)) {
                return [[], 'This playlist has no videos (or is Private). Make it Unlisted or Public.'];
            }

            $items = [];
            foreach ($entries as $entry) {
                $ns = $entry->children('yt', true);
                $videoId = (string) ($ns->videoId ?? '');
                if (! $videoId) {
                    continue;
                }
                $items[] = [
                    'video_id' => $videoId,
                    'title' => (string) ($entry->title ?? 'Untitled lesson'),
                ];
            }

            return [$items, null];
        } catch (\Throwable $e) {
            report($e);

            return [[], 'Could not reach YouTube. Check your internet connection and try again.'];
        }
    }

    private function fetchPlaylistViaApi(string $playlistId, string $key): array
    {
        $items = [];
        $pageToken = null;

        do {
            $res = Http::timeout(20)->get('https://www.googleapis.com/youtube/v3/playlistItems', array_filter([
                'part' => 'snippet,contentDetails',
                'playlistId' => $playlistId,
                'maxResults' => 50,
                'pageToken' => $pageToken,
                'key' => $key,
            ]));

            if (! $res->successful()) {
                return [[], $this->apiError($res)];
            }

            $data = $res->json();
            foreach ($data['items'] ?? [] as $item) {
                $videoId = $item['contentDetails']['videoId'] ?? ($item['snippet']['resourceId']['videoId'] ?? null);
                if (! $videoId) {
                    continue;
                }
                $items[] = [
                    'video_id' => $videoId,
                    'title' => $item['snippet']['title'] ?? 'Untitled lesson',
                ];
            }
            $pageToken = $data['nextPageToken'] ?? null;
        } while ($pageToken);

        return [$items, null];
    }

    private function apiError($res): string
    {
        $reason = $res->json('error.errors.0.reason');
        $msg = $res->json('error.message') ?? ('HTTP '.$res->status());

        return match ($reason) {
            'quotaExceeded' => 'YouTube daily API quota exhausted — try the playlist again tomorrow.',
            'playlistNotFound' => 'Playlist not found. Use an Unlisted or Public playlist link.',
            'keyInvalid', 'badRequest' => 'YouTube API key is invalid. Check it under Admin → Settings.',
            default => 'YouTube API error: '.$msg,
        };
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
