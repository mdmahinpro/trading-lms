<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use App\Services\VideoDurationResolver;
use App\Services\YouTubeConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The lesson lengths have to be readable from the server.
 *
 * YouTube publishes the length in more than one place, and which of them
 * answers depends on the machine asking. A server address that YouTube does
 * not trust gets a bot check on the watch page, so the length has to come
 * from somewhere else. These tests cover the order the sources are tried
 * in, and the admin panel that tells the owner which one is working.
 */
class VideoDurationResolverTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A watch page that carries a length, the way YouTube publishes it.
     */
    private function watchPage(?string $seconds = null, ?string $millis = null): string
    {
        $parts = [];

        if ($seconds !== null) {
            $parts[] = '"lengthSeconds":"'.$seconds.'"';
        }

        if ($millis !== null) {
            $parts[] = '"approxDurationMs":"'.$millis.'"';
        }

        return '<html><script>var ytInitialPlayerResponse = {'.implode(',', $parts).'};</script></html>';
    }

    public function test_the_watch_page_length_is_used_when_the_api_key_is_missing(): void
    {
        config(['services.youtube.key' => null]);

        Http::fake([
            'www.youtube.com/watch?v=aqz-KE-bpKQ' => Http::response($this->watchPage('754')),
        ]);

        $this->assertSame(754, (new VideoDurationResolver())->for('aqz-KE-bpKQ'));
    }

    public function test_the_api_is_used_when_a_key_is_configured(): void
    {
        config(['services.youtube.key' => 'test-key']);

        Http::fake([
            'www.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [[
                    'id' => 'aqz-KE-bpKQ',
                    'contentDetails' => ['duration' => 'PT12M34S'],
                ]],
            ]),
            'www.youtube.com/watch*' => Http::response($this->watchPage('999')),
        ]);

        // 12 minutes 34 seconds.
        $this->assertSame(754, (new VideoDurationResolver())->for('aqz-KE-bpKQ'));
    }

    public function test_a_watch_page_that_refuses_with_a_bot_check_falls_through(): void
    {
        config(['services.youtube.key' => null]);

        Http::fake([
            // The page YouTube serves a server address it does not trust.
            'www.youtube.com/watch*' => Http::response('<html>Sign in to confirm you\'re not a bot</html>'),
        ]);

        // Nothing could be read, so no length is invented.
        $this->assertNull((new VideoDurationResolver())->for('aqz-KE-bpKQ'));
    }

    public function test_the_innertube_endpoint_is_tried_when_the_watch_page_refuses(): void
    {
        config(['services.youtube.key' => null]);

        Http::fake([
            'www.youtube.com/watch*' => Http::response('<html>Sign in to confirm you\'re not a bot</html>'),
            'www.youtube.com/youtubei/v1/next' => Http::response(json_encode([
                'videoPrimaryInfoRenderer' => [
                    'videoId' => 'aqz-KE-bpKQ',
                    'lengthText' => ['simpleText' => '12:34'],
                ],
            ])),
        ]);

        $this->assertSame(754, (new VideoDurationResolver())->for('aqz-KE-bpKQ'));
    }

    public function test_one_innertube_request_answers_for_several_videos(): void
    {
        config(['services.youtube.key' => null]);

        // The response publishes the length of the videos around the one
        // that was asked for, so one request answers for several of the
        // videos in a playlist.
        Http::fake([
            'www.youtube.com/watch*' => Http::response('<html>Sign in to confirm you\'re not a bot</html>'),
            'www.youtube.com/youtubei/v1/next' => Http::response(json_encode([
                'playerOverlays' => [
                    'playerOverlayRenderer' => [
                        'endScreen' => [
                            'watchNextEndScreenRenderer' => [
                                'results' => [
                                    ['endScreenVideoRenderer' => [
                                        'videoId' => 'aaaaaaaaaaa',
                                        'lengthText' => ['simpleText' => '2:41:18'],
                                    ]],
                                    ['endScreenVideoRenderer' => [
                                        'videoId' => 'bbbbbbbbbbb',
                                        'lengthText' => ['simpleText' => '21:56'],
                                    ]],
                                ],
                            ],
                        ],
                    ],
                ],
            ])),
        ]);

        $found = (new VideoDurationResolver())->forMany(['aaaaaaaaaaa', 'bbbbbbbbbbb']);

        $this->assertSame(9678, $found['aaaaaaaaaaa']);
        $this->assertSame(1316, $found['bbbbbbbbbbb']);
    }

    public function test_a_length_in_hours_and_minutes_is_read_correctly(): void
    {
        config(['services.youtube.key' => null]);

        Http::fake([
            'www.youtube.com/youtubei/v1/next' => Http::response(json_encode([
                'videoPrimaryInfoRenderer' => [
                    'videoId' => 'aqz-KE-bpKQ',
                    'lengthText' => ['simpleText' => '2:41:18'],
                ],
            ])),
            'www.youtube.com/watch*' => Http::response('<html>Sign in to confirm</html>'),
        ]);

        // 2 hours, 41 minutes and 18 seconds.
        $this->assertSame(9678, (new VideoDurationResolver())->for('aqz-KE-bpKQ'));
    }

    public function test_a_video_with_no_readable_length_reports_nothing(): void
    {
        config(['services.youtube.key' => null]);

        Http::fake([
            'www.youtube.com/watch*' => Http::response('<html>Sign in to confirm</html>'),
            'www.youtube.com/youtubei/v1/next' => Http::response('{}'),
        ]);

        $this->assertNull((new VideoDurationResolver())->for('aqz-KE-bpKQ'));
    }

    public function test_many_videos_are_read_in_one_go(): void
    {
        config(['services.youtube.key' => null]);

        Http::fake([
            'www.youtube.com/watch?v=aaaaaaaaaaa' => Http::response($this->watchPage('120')),
            'www.youtube.com/watch?v=bbbbbbbbbbb' => Http::response($this->watchPage('300')),
            'www.youtube.com/watch?v=ccccccccccc' => Http::response('<html>Sign in to confirm</html>'),
        ]);

        $found = (new VideoDurationResolver())->forMany([
            'aaaaaaaaaaa', 'bbbbbbbbbbb', 'ccccccccccc',
        ]);

        $this->assertSame(120, $found['aaaaaaaaaaa']);
        $this->assertSame(300, $found['bbbbbbbbbbb']);
        $this->assertArrayNotHasKey('ccccccccccc', $found);
    }

    public function test_an_empty_video_id_is_never_looked_up(): void
    {
        Http::fake();

        $this->assertNull((new VideoDurationResolver())->for('   '));

        Http::assertNothingSent();
    }

    public function test_the_panel_says_when_no_key_is_saved(): void
    {
        config(['services.youtube.key' => null]);
        \App\Models\Setting::set('stats.youtube_api_key', '');

        $summary = (new YouTubeConnection())->summary();

        $this->assertFalse($summary['ok']);
        $this->assertStringContainsString('Data API key', $summary['detail']);
    }

    public function test_the_panel_says_when_the_key_works(): void
    {
        config(['services.youtube.key' => 'test-key']);

        $this->seed();
        $course = Course::where('price', 0)->firstOrFail();
        $module = Module::firstOrCreate(['course_id' => $course->id, 'title' => 'M']);
        Lesson::create([
            'module_id' => $module->id,
            'course_id' => $course->id,
            'title' => 'L',
            'youtube_video_id' => 'aqz-KE-bpKQ',
        ]);

        Http::fake([
            'www.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [['id' => 'aqz-KE-bpKQ', 'contentDetails' => ['duration' => 'PT12M34S']]],
            ]),
            'www.youtube.com/watch*' => Http::response('<html>Sign in to confirm</html>'),
        ]);

        $summary = (new YouTubeConnection())->summary();

        $this->assertTrue($summary['ok']);
        $this->assertStringContainsString('exactly', $summary['detail']);
    }

    public function test_the_panel_reports_a_bot_check_on_the_watch_page(): void
    {
        config(['services.youtube.key' => null]);
        \App\Models\Setting::set('stats.youtube_api_key', '');

        $this->seed();
        $course = Course::where('price', 0)->firstOrFail();
        $module = Module::firstOrCreate(['course_id' => $course->id, 'title' => 'M']);
        Lesson::create([
            'module_id' => $module->id,
            'course_id' => $course->id,
            'title' => 'L',
            'youtube_video_id' => 'aqz-KE-bpKQ',
        ]);

        Http::fake([
            'www.youtube.com/watch*' => Http::response('<html>Sign in to confirm you\'re not a bot</html>'),
        ]);

        $report = (new YouTubeConnection())->report();

        $this->assertFalse($report['watch_page']['ok']);
        $this->assertStringContainsString('bot check', $report['watch_page']['detail']);
    }

    public function test_an_admin_can_open_the_youtube_panel(): void
    {
        config(['services.youtube.key' => null]);
        \App\Models\Setting::set('stats.youtube_api_key', '');

        $admin = User::create([
            'name' => 'A',
            'email' => 'admin-panel@test.com',
            'phone' => '1',
            'password' => bcrypt('Password123'),
            'status' => User::APPROVED,
            'is_admin' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.youtube.index'));

        $response->assertOk();
        $response->assertSee('Video times');
        $response->assertSee('YouTube Data API key');
    }

    public function test_the_saved_key_is_written_and_reported(): void
    {
        config(['services.youtube.key' => null]);

        $admin = User::create([
            'name' => 'A',
            'email' => 'admin-key@test.com',
            'phone' => '1',
            'password' => bcrypt('Password123'),
            'status' => User::APPROVED,
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.youtube.key'), ['key' => 'AIzaSyTESTKEY'])
            ->assertRedirect();

        $this->assertSame('AIzaSyTESTKEY', \App\Models\Setting::get('stats.youtube_api_key'));
    }
}
