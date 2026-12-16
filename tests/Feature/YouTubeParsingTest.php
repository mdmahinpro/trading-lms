<?php

namespace Tests\Feature;

use App\Services\YouTubeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YouTubeParsingTest extends TestCase
{
    use RefreshDatabase;

    public function test_playlist_links_are_parsed(): void
    {
        $yt = new YouTubeService();

        $this->assertSame('PLabcDEF123456789', $yt->extractPlaylistId('https://www.youtube.com/playlist?list=PLabcDEF123456789'));
        $this->assertSame('PLxyzXYZ987654321', $yt->extractPlaylistId('https://www.youtube.com/watch?v=abc12345678&list=PLxyzXYZ987654321'));
        $this->assertSame('PLplainlistID123456', $yt->extractPlaylistId('PLplainlistID123456'));
        $this->assertNull($yt->extractPlaylistId('not a link'));
    }

    public function test_video_links_are_parsed(): void
    {
        $yt = new YouTubeService();

        $this->assertSame('aqz-KE-bpKQ', $yt->extractVideoId('https://www.youtube.com/watch?v=aqz-KE-bpKQ&t=30s'));
        $this->assertSame('aqz-KE-bpKQ', $yt->extractVideoId('https://youtu.be/aqz-KE-bpKQ'));
        $this->assertSame('aqz-KE-bpKQ', $yt->extractVideoId('aqz-KE-bpKQ'));
        $this->assertNull($yt->extractVideoId('garbage'));
    }

    public function test_lesson_player_hides_youtube_overlay(): void
    {
        $this->seed();
        $course = \App\Models\Course::where('price', 0)->firstOrFail();
        $lesson = $course->modules->flatMap->lessons->firstOrFail();
        $lesson->update(['youtube_video_id' => 'aqz-KE-bpKQ']);

        $user = \App\Models\User::create([
            'name' => 'P', 'email' => 'p@test.com', 'phone' => '1',
            'password' => bcrypt('Password123'), 'status' => \App\Models\User::APPROVED,
        ]);
        \App\Models\Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id, 'status' => 'approved', 'approved_at' => now()]);

        $html = $this->actingAs($user)->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->assertSee('id="btn-full"', false)
            ->assertDontSee('Watch on YouTube')
            ->getContent();

        // Custom player structure: shield over iframe, custom controls, no YouTube-native controls.
        $this->assertStringContainsString('id="shield"', $html);
        $this->assertStringContainsString('controls: 0', $html);
    }
}
