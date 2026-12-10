<?php

use App\Models\Course;
use App\Services\YouTubeService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/**
 * Sync every published course that has a playlist ID from its YouTube playlist.
 * Run from cPanel cron:  php /home/USER/domains/example.com/artisan schedule:run
 */
Schedule::command('youtube:sync')->dailyAt('03:30')->withoutOverlapping();

Artisan::command('youtube:sync {course? : Optional course slug}', function (YouTubeService $yt) {
    $slug = $this->argument('course');

    $courses = $slug
        ? Course::where('slug', $slug)->get()
        : Course::whereNotNull('playlist_id')->where('playlist_id', '!=', '')->get();

    if ($courses->isEmpty()) {
        $this->warn($slug ? "No course found for slug '{$slug}'." : 'No courses have a playlist ID set.');

        return self::SUCCESS;
    }

    foreach ($courses as $course) {
        $result = $yt->syncPlaylist($course);
        $this->line(($result['ok'] ? '✔ ' : '✖ ')."{$course->title}: {$result['message']}");
    }

    return self::SUCCESS;
})->purpose('Sync lesson lists from YouTube unlisted playlists');
