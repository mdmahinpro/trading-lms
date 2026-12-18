<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use App\Services\YouTubeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The lesson durations have to be filled in without a YouTube API key.
 *
 * The Data API needs a key, and a key is often not configured on the live
 * server. The watch page publishes the duration for every public and
 * unlisted video, so it is used as the fallback. These tests cover that
 * path, and the playlist sync that depends on it.
 */
class YouTubeKeylessDurationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A watch page body that carries the duration the way YouTube publishes
     * it: once in whole seconds, once in milliseconds.
     */
    private function watchPage(?string $lengthSeconds = null, ?string $approxMs = null): string
    {
        $parts = [];

        if ($lengthSeconds !== null) {
            $parts[] = '"lengthSeconds":"'.$lengthSeconds.'"';
        }

        if ($approxMs !== null) {
            $parts[] = '"approxDurationMs":"'.$approxMs.'"';
        }

        return '<html><head><script>var ytInitialPlayerResponse = {'
            .implode(',', $parts)
            .'};</script></head><body></body></html>';
    }

    public function test_a_duration_is_read_from_the_watch_page_without_an_api_key(): void
    {
        config(['services.youtube.key' => null]);

        Http::fake([
            'www.youtube.com/watch?v=aqz-KE-bpKQ' => Http::response($this->watchPage('754')),
            'www.youtube.com/oembed*' => Http::response(['title' => 'Big Buck Bunny']),
        ]);

        $resolved = (new YouTubeService())->resolveVideo('https://www.youtube.com/watch?v=aqz-KE-bpKQ');

        $this->assertNotNull($resolved);
        $this->assertSame('aqz-KE-bpKQ', $resolved['video_id']);
        $this->assertSame(754, $resolved['duration_seconds']);
    }

    public function test_the_millisecond_value_is_used_when_the_seconds_value_is_missing(): void
    {
        config(['services.youtube.key' => null]);

        Http::fake([
            'www.youtube.com/watch?v=aqz-KE-bpKQ' => Http::response($this->watchPage(null, '754000')),
            'www.youtube.com/oembed*' => Http::response(['title' => 'Big Buck Bunny']),
        ]);

        $resolved = (new YouTubeService())->resolveVideo('aqz-KE-bpKQ');

        $this->assertNotNull($resolved);
        $this->assertSame(754, $resolved['duration_seconds']);
    }

    public function test_a_playlist_sync_fills_in_the_durations_without_an_api_key(): void
    {
        config(['services.youtube.key' => null]);
        $this->seed();

        $course = Course::create([
            'title' => 'Duration Course',
            'slug' => 'duration-course',
            'price' => 0,
            'status' => 'published',
        ]);

        $feed = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<feed xmlns="http://www.w3.org/2005/Atom" xmlns:yt="http://www.youtube.com/xml/schemas/2015">'
            .'<entry><yt:videoId>aaaaaaaaaaa</yt:videoId><title>First Video</title></entry>'
            .'<entry><yt:videoId>bbbbbbbbbbb</yt:videoId><title>Second Video</title></entry>'
            .'</feed>';

        Http::fake([
            'www.youtube.com/feeds/videos.xml*' => Http::response($feed),
            'www.youtube.com/watch?v=aaaaaaaaaaa' => Http::response($this->watchPage('120')),
            'www.youtube.com/watch?v=bbbbbbbbbbb' => Http::response($this->watchPage('300')),
            'www.googleapis.com/*' => Http::response(['items' => []]),
        ]);

        $result = (new YouTubeService())->syncPlaylist($course, 'PLabcDEF123456789');

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertStringContainsString('All durations were read', $result['message']);

        $lessons = Lesson::where('youtube_video_id', 'aaaaaaaaaaa')->first();
        $this->assertNotNull($lessons);
        $this->assertSame(120, $lessons->duration_seconds);

        $second = Lesson::where('youtube_video_id', 'bbbbbbbbbbb')->first();
        $this->assertNotNull($second);
        $this->assertSame(300, $second->duration_seconds);
    }

    public function test_a_playlist_sync_says_how_many_durations_could_not_be_read(): void
    {
        config(['services.youtube.key' => null]);
        $this->seed();

        $course = Course::create([
            'title' => 'Partial Duration Course',
            'slug' => 'partial-duration-course',
            'price' => 0,
            'status' => 'published',
        ]);

        $feed = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<feed xmlns="http://www.w3.org/2005/Atom" xmlns:yt="http://www.youtube.com/xml/schemas/2015">'
            .'<entry><yt:videoId>aaaaaaaaaaa</yt:videoId><title>First Video</title></entry>'
            .'<entry><yt:videoId>bbbbbbbbbbb</yt:videoId><title>Second Video</title></entry>'
            .'</feed>';

        Http::fake([
            'www.youtube.com/feeds/videos.xml*' => Http::response($feed),
            'www.youtube.com/watch?v=aaaaaaaaaaa' => Http::response($this->watchPage('120')),
            'www.youtube.com/watch?v=bbbbbbbbbbb' => Http::response('<html><body>no duration here</body></html>'),
            'www.googleapis.com/*' => Http::response(['items' => []]),
        ]);

        $result = (new YouTubeService())->syncPlaylist($course, 'PLabcDEF123456789');

        $this->assertTrue($result['ok']);
        $this->assertStringContainsString('1 video(s) had no readable duration', $result['message']);

        // The lesson that did have a duration still got it.
        $lesson = Lesson::where('youtube_video_id', 'aaaaaaaaaaa')->first();
        $this->assertSame(120, $lesson->duration_seconds);
    }

    public function test_the_content_security_policy_allows_the_youtube_player_api(): void
    {
        config(['services.youtube.key' => null]);
        $this->seed();

        $course = Course::where('price', 0)->firstOrFail();

        $module = Module::firstOrCreate([
            'course_id' => $course->id,
            'title' => 'Player Module',
        ]);

        $lesson = Lesson::create([
            'module_id' => $module->id,
            'course_id' => $course->id,
            'title' => 'Player Lesson',
            'youtube_video_id' => 'aqz-KE-bpKQ',
            'position' => 1,
        ]);

        $user = User::create([
            'name' => 'P',
            'email' => 'player@test.com',
            'phone' => '1',
            'password' => bcrypt('Password123'),
            'status' => User::APPROVED,
        ]);

        \App\Models\Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('learn.lesson', [$course, $lesson]));

        $response->assertOk();

        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertNotSame('', $csp, 'The lesson page must send a content security policy.');
        $this->assertStringContainsString(
            'https://www.youtube.com',
            $csp,
            'The YouTube iframe API script must be allowed, or the player never starts.'
        );
    }
}
