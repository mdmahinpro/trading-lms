<?php

use App\Models\Course;
use App\Services\LessonDurationBackfill;
use App\Services\YouTubeService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

/**
 * Sync every published course that has a playlist ID from its YouTube playlist.
 * Run from cron:  php artisan schedule:run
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

Artisan::command('youtube:durations {--limit= : Stop after this many lessons}', function (LessonDurationBackfill $backfill) {
    $limit = $this->option('limit');

    $result = $backfill->run($limit ? (int) $limit : null);

    $this->line("Scanned {$result['scanned']} lesson(s).");
    $this->line("Filled {$result['filled']} duration(s).");

    if ($result['failed'] > 0) {
        $this->warn("{$result['failed']} lesson(s) had no readable duration and were left alone.");
    }

    return self::SUCCESS;
})->purpose('Fill in the duration of the lessons that have a video but no time');

Artisan::command('mail:check {--to= : Send a test message to this address instead of the configured support address}', function () {
    $mailer = config('mail.default');
    $transport = config("mail.mailers.{$mailer}.transport");

    $this->line("mailer:    {$mailer}");
    $this->line("transport: {$transport}");
    $this->line('host:      '.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port'));
    $this->line('from:      '.config('mail.from.address').' ('.config('mail.from.name').')');

    if ($transport === 'log') {
        $this->warn('The log transport is active — nothing will actually be sent.');
        $this->line('Set MAIL_MAILER=failover (or smtp) and fill in the SMTP credentials for real delivery.');

        return self::SUCCESS;
    }

    $to = $this->option('to') ?: (setting('contact.email') ?: config('mail.from.address'));

    try {
        Mail::raw('Trust Income Idea SMTP check. If you are reading this, outbound mail works.', function ($message) use ($to) {
            $message->to($to)->subject('Trust Income Idea — SMTP delivery check');
        });

        $this->info("Test message sent to {$to}.");
        $this->line('Check the SPF, DKIM and DMARC results in the received headers.');

        return self::SUCCESS;
    } catch (\Throwable $e) {
        $this->error('Mail delivery failed: '.$e->getMessage());

        return self::FAILURE;
    }
})->purpose('Verify the production SMTP configuration by sending a test message');
