<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Services\LessonDurationBackfill;
use App\Services\YouTubeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The lessons that were synced before the duration fallback existed were
 * saved with an empty time. These tests cover the backfill that fills them
 * in, and the console command that runs it.
 */
class LessonDurationBackfillTest extends TestCase
{
    use RefreshDatabase;

    private function watchPage(?string $seconds): string
    {
        $body = $seconds === null
            ? ''
            : '"lengthSeconds":"'.$seconds.'"';

        return '<html><head><script>var ytInitialPlayerResponse = {'.$body.'};</script></head></html>';
    }

    private function lessonWith(string $videoId, ?int $duration): Lesson
    {
        $course = Course::create([
            'title' => 'Backfill Course',
            'slug' => 'backfill-course',
            'price' => 0,
            'status' => 'published',
        ]);

        $module = Module::create([
            'course_id' => $course->id,
            'title' => 'Backfill Module',
            'position' => 1,
        ]);

        return Lesson::create([
            'module_id' => $module->id,
            'course_id' => $course->id,
            'title' => 'Backfill Lesson '.$videoId,
            'youtube_video_id' => $videoId,
            'duration_seconds' => $duration,
            'position' => 1,
        ]);
    }

    public function test_a_lesson_without_a_duration_is_filled_in(): void
    {
        config(['services.youtube.key' => null]);

        $lesson = $this->lessonWith('aaaaaaaaaaa', null);

        Http::fake([
            'www.youtube.com/watch?v=aaaaaaaaaaa' => Http::response($this->watchPage('321')),
        ]);

        $result = (new LessonDurationBackfill(new YouTubeService()))->run();

        $this->assertSame(1, $result['scanned']);
        $this->assertSame(1, $result['filled']);
        $this->assertSame(0, $result['failed']);

        $this->assertSame(321, $lesson->fresh()->duration_seconds);
    }

    public function test_a_lesson_that_already_has_a_duration_is_left_alone(): void
    {
        config(['services.youtube.key' => null]);

        $lesson = $this->lessonWith('bbbbbbbbbbb', 99);

        Http::fake([
            'www.youtube.com/watch?v=bbbbbbbbbbb' => Http::response($this->watchPage('321')),
        ]);

        $result = (new LessonDurationBackfill(new YouTubeService()))->run();

        $this->assertSame(0, $result['scanned']);
        $this->assertSame(99, $lesson->fresh()->duration_seconds);
    }

    public function test_a_lesson_whose_duration_cannot_be_read_is_left_alone(): void
    {
        config(['services.youtube.key' => null]);

        $lesson = $this->lessonWith('ccccccccccc', null);

        Http::fake([
            'www.youtube.com/watch?v=ccccccccccc' => Http::response('<html><body>nothing here</body></html>'),
        ]);

        $result = (new LessonDurationBackfill(new YouTubeService()))->run();

        $this->assertSame(1, $result['scanned']);
        $this->assertSame(0, $result['filled']);
        $this->assertSame(1, $result['failed']);

        $this->assertNull($lesson->fresh()->duration_seconds);
    }

    public function test_the_console_command_fills_in_the_missing_durations(): void
    {
        config(['services.youtube.key' => null]);

        $lesson = $this->lessonWith('ddddddddddd', null);

        Http::fake([
            'www.youtube.com/watch?v=ddddddddddd' => Http::response($this->watchPage('180')),
        ]);

        $this->artisan('youtube:durations')
            ->expectsOutputToContain('Filled 1 duration(s).')
            ->assertSuccessful();

        $this->assertSame(180, $lesson->fresh()->duration_seconds);
    }
}
