<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Module;
use Illuminate\Support\Facades\Http;

class YouTubeService
{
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
        // The Data API gives exact durations, but it needs a key and the key
        // is often not configured. Without one the lessons were saved with
        // no duration at all, which left the player with nothing to show in
        // its time readout and left the progress heartbeat with nothing to
        // measure the watch percentage against.
        //
        // The watch page carries the duration whether or not a key is
        // configured, so it is used as the fallback. The API is tried first
        // because it is one request for fifty videos and the watch page is
        // one request per video.
        $durations = [];
        if ($key) {
            $durations = $this->fetchDurations($key, array_column($items, 'video_id'));
        }

        if (count($durations) < count($items)) {
            $missing = array_values(array_diff(
                array_column($items, 'video_id'),
                array_keys($durations)
            ));
            $durations = array_merge($durations, $this->fetchDurationsFromWatchPages($missing));
        }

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

        // The Data API gives the duration when a key is configured. The
        // watch page gives it when one is not, so the duration is never
        // left empty.
        if ($key = $this->apiKey()) {
            $dur = $this->fetchDurations($key, [$id]);
            $duration = $dur[$id] ?? null;
        }

        if ($duration === null) {
            $dur = $this->fetchDurationsFromWatchPages([$id]);
            $duration = $dur[$id] ?? null;
        }

        return ['video_id' => $id, 'title' => $title, 'duration_seconds' => $duration];
    }

    /* ------------------------------------------------------------------ */

    /**
     * The duration of one video, in seconds.
     *
     * The Data API is used when a key is configured, because it is one
     * request. The watch page is used otherwise, and also for the videos
     * the API did not answer for.
     *
     * Returns null when the duration cannot be read, rather than zero, so
     * the caller can tell "no time" from "a video that is zero seconds
     * long".
     */
    public function durationFor(string $videoId): ?int
    {
        $videoId = trim($videoId);

        if ($videoId === '') {
            return null;
        }

        if ($key = $this->apiKey()) {
            $durations = $this->fetchDurations($key, [$videoId]);

            if (isset($durations[$videoId]) && $durations[$videoId] > 0) {
                return $durations[$videoId];
            }
        }

        $durations = $this->fetchDurationsFromWatchPages([$videoId]);

        return $durations[$videoId] ?? null;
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

    /** @return array<string,int> videoId => seconds */
    private function fetchDurations(string $key, array $ids): array
    {
        $durations = [];
        foreach (array_chunk($ids, 50) as $batch) {
            try {
                $res = Http::timeout(20)->get('https://www.googleapis.com/youtube/v3/videos', [
                    'part' => 'contentDetails',
                    'id' => implode(',', $batch),
                    'key' => $key,
                ]);
                foreach ($res->json('items') ?? [] as $v) {
                    $durations[$v['id']] = $this->iso8601ToSeconds($v['contentDetails']['duration'] ?? 'PT0S');
                }
            } catch (\Throwable) {
                // Durations are optional.
            }
        }

        return $durations;
    }

    /**
     * Read the duration of each video from its watch page.
     *
     * The Data API needs a key, and a key is not always configured. The
     * watch page carries the duration in the player response for every
     * public and unlisted video, so the duration can be read without one.
     *
     * One request per video, so this is only used for the videos the API
     * did not answer for.
     *
     * @return array<string,int> videoId => seconds
     */
    private function fetchDurationsFromWatchPages(array $ids): array
    {
        $durations = [];

        foreach (array_slice($ids, 0, 100) as $id) {
            try {
                $res = Http::timeout(20)
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) '
                            .'AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
                        'Accept-Language' => 'en-US,en;q=0.9',
                    ])
                    ->get('https://www.youtube.com/watch?v='.$id);

                if (! $res->successful()) {
                    continue;
                }

                $body = $res->body();

                // The duration is published twice: once as whole seconds and
                // once in milliseconds. The seconds value is the one to
                // trust, so it is read first.
                if (preg_match('/"lengthSeconds":"(\d+)"/', $body, $m)) {
                    $seconds = (int) $m[1];
                    if ($seconds > 0) {
                        $durations[$id] = $seconds;

                        continue;
                    }
                }

                if (preg_match('/"approxDurationMs":"(\d+)"/', $body, $m)) {
                    $seconds = (int) round(((int) $m[1]) / 1000);
                    if ($seconds > 0) {
                        $durations[$id] = $seconds;
                    }
                }
            } catch (\Throwable) {
                // A duration is a nice-to-have. One unreachable video does
                // not stop the rest of the playlist from syncing.
            }
        }

        return $durations;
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
