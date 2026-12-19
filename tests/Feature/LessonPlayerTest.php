<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards the lesson player fixes:
 *  - the player gets a wide column instead of a small box surrounded by space
 *  - YouTube's own chrome (control bar, like/share, logo) is suppressed
 *  - the signed-in email is watermarked onto the frame
 *  - reaching the end of the video completes the lesson on its own
 */
class LessonPlayerTest extends TestCase
{
    use RefreshDatabase;

    private function enrolledStudent(): array
    {
        $this->seed();

        $course = Course::orderBy('position')->firstOrFail();
        $lesson = $course->modules->flatMap->lessons->firstOrFail();
        $lesson->update(['youtube_video_id' => 'aqz-KE-bpKQ', 'published' => true]);

        $user = User::create([
            'name' => 'Student',
            'email' => 'student-'.uniqid().'@test.com',
            'phone' => '1',
            'password' => bcrypt('Password123'),
            'status' => User::APPROVED,
        ]);

        Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        return [$user, $course, $lesson];
    }

    public function test_lesson_page_uses_the_wide_player_layout(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        // The lesson page must not inherit the narrow app shell, which squeezed
        // the player into a small box with a lot of empty space around it.
        $this->assertStringContainsString('layouts.lesson', $this->compiledViewPathHint());
        $this->assertStringContainsString('id="player-shell"', $html);
        $this->assertStringContainsString('id="shield"', $html);
    }

    /** The view name the lesson page extends, read from the rendered page. */
    private function compiledViewPathHint(): string
    {
        // The lesson blade extends layouts.lesson; assert that indirectly by
        // checking the layout file exists and the page does not use layouts.app.
        $lesson = file_get_contents(resource_path('views/app/learn/lesson.blade.php'));

        return str_contains($lesson, "extends('layouts.lesson'") ? 'layouts.lesson' : 'layouts.app';
    }

    public function test_youtube_own_chrome_is_suppressed(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        // YouTube's own controls must stay off, and the deprecated
        // modestbranding flag (which no longer hides the logo) must be gone.
        $this->assertMatchesRegularExpression('/controls:\s*0/', $html);
        $this->assertMatchesRegularExpression('/rel:\s*0/', $html);

        // The flag must not be passed to YouTube. The word may still appear in
        // a comment explaining why it was dropped, so only the playerVars
        // block is checked.
        preg_match('/playerVars:\s*\{(.*?)\n\s*\}/s', $html, $m);
        $this->assertNotEmpty($m, 'The playerVars block should be present.');
        $this->assertDoesNotMatchRegularExpression('/modestbranding/', $m[1]);

        // The embed is served from the privacy-friendly host.
        $this->assertStringContainsString('youtube-nocookie.com', $html);

        // Opaque plates mask YouTube's control bar and logo. The shield
        // itself carries the bands, so the plates are no longer needed.
        $this->assertStringContainsString('id="shield"', $html);
        $this->assertStringNotContainsString('id="yt-cover-bottom"', $html);
        $this->assertStringNotContainsString('id="yt-cover-top"', $html);
    }

    /**
     * The lesson has to start playing on its own.
     *
     * Autoplay used to be switched off in the player parameters, so every
     * student had to press play before anything happened.
     */
    public function test_the_video_autoplays(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        preg_match('/playerVars:\s*\{(.*?)\n\s*\}/s', $html, $m);
        $this->assertNotEmpty($m, 'The playerVars block should be present.');

        $this->assertMatchesRegularExpression(
            '/autoplay:\s*1/',
            $m[1],
            'Autoplay must be switched on so the lesson starts by itself.'
        );

        // A browser refuses to autoplay audible media, so the embed has to
        // start muted. The sound is restored once playback has begun.
        $this->assertMatchesRegularExpression(
            '/mute:\s*1/',
            $m[1],
            'The embed must start muted, otherwise the browser blocks autoplay.'
        );

        // The player is also asked to start explicitly, for the browsers
        // that ignore the autoplay parameter.
        $this->assertStringContainsString(
            'player.playVideo()',
            $html,
            'The player should be asked to start once it is ready.'
        );
    }

    /**
     * The sound comes back after playback has started.
     *
     * Starting muted is a browser requirement, not a choice, so the
     * student's own volume has to be restored when the video plays.
     */
    public function test_the_sound_is_restored_once_the_video_plays(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        // The volume is put back when the player reports that it is playing.
        $this->assertMatchesRegularExpression(
            '/if\s*\(playing\)\s*applyVolume\(false\)/',
            $html,
            'The saved volume should be restored when playback starts.'
        );

        // applyVolume un-mutes whenever the level is above zero.
        $this->assertStringContainsString(
            'player.unMute()',
            $html,
            'The player should be un-muted once the video plays.'
        );
    }

    /**
     * A playback failure must say what actually went wrong.
     *
     * Every YouTube error used to raise the same "the video could not load"
     * box, so a video whose owner forbids embedding looked exactly like a
     * broken connection.
     */
    public function test_playback_errors_are_reported_with_their_own_message(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        // The error handler receives the code from the player.
        $this->assertStringContainsString(
            'onError: (e) => showPlayerError(e && e.data)',
            $html,
            'The player error code should be passed to the error handler.'
        );

        // A video that may not be embedded (101/150) needs its own wording.
        $this->assertMatchesRegularExpression(
            '/101:\s*\'[^\']*does not allow[^\']*\'/',
            $html,
            'An embedding ban should have its own message.'
        );

        // A video that is gone (100) is different again.
        $this->assertMatchesRegularExpression(
            '/100:\s*\'[^\']*no longer available[^\']*\'/',
            $html,
            'A missing video should have its own message.'
        );

        // A configuration error (153) is not a connection problem.
        $this->assertMatchesRegularExpression(
            '/153:\s*\'[^\']*request was not accepted[^\']*\'/',
            $html,
            'A configuration error should have its own message.'
        );

        // The generic message stays as the fallback for an unknown code.
        $this->assertStringContainsString(
            'The video could not load. Check your connection, or use Mark as complete to continue.',
            $html,
            'The generic message should remain as the fallback.'
        );
    }

    /**
     * A slow download of the player API is not a broken video.
     *
     * The old check gave up after six seconds and showed the error box even
     * though the player was about to work.
     */
    public function test_a_slow_player_api_download_is_not_reported_as_a_failure(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        $this->assertDoesNotMatchRegularExpression(
            '/if\s*\(!window\.YT[^\)]*\)\s*\{?\s*if\s*\(errBox\)/',
            $html,
            'The error box must not be shown by a bare timeout.'
        );

        // The fallback waits long enough for a slow connection.
        $this->assertMatchesRegularExpression(
            '/if\s*\(!window\.YT\)\s*showPlayerError\(null\)/',
            $html,
            'A missing player API should still be reported.'
        );
    }

    public function test_email_is_watermarked_onto_the_player(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="watermark"', $html);
        $this->assertStringContainsString($user->email, $html);

        // The watermark must not be on screen immediately; it fades in later so
        // it does not distract from the lesson.
        $this->assertMatchesRegularExpression('/opacity-0/', $html);
    }

    public function test_reaching_the_end_of_the_video_completes_the_lesson(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $this->actingAs($user)->postJson(route('learn.progress'), [
            'lesson_id' => $lesson->id,
            'watch_seconds' => 600,
            'percent' => 100,
            'complete' => true,
        ])->assertOk()->assertJson(['completed' => true]);

        $this->assertNotNull(
            LessonProgress::where('user_id', $user->id)
                ->where('lesson_id', $lesson->id)
                ->value('completed_at')
        );
    }

    public function test_player_script_treats_the_ended_state_as_watched(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        // While playing, the ENDED state must also count towards watch time.
        // It used to be skipped, which left the final seconds unwatched and
        // stopped the lesson from ever reaching 95%.
        $this->assertStringContainsString(
            'PlayerState.ENDED',
            $html,
            'The ended state should count towards watch time.'
        );

        // Finishing the video must report completion explicitly.
        $this->assertMatchesRegularExpression('/if\s*\(ended\s*&&\s*!completed\)/', $html);
        $this->assertStringContainsString('complete: true', $html);
    }

    public function test_watch_time_survives_buffering(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        // The old rule discarded any gap of two seconds or more, which threw
        // away the watch time lost to buffering — the percentage then crawled
        // and the lesson never completed on a slow connection.
        $this->assertStringNotContainsString(
            'c - lastTime < 2',
            $html,
            'Watch time must not be discarded just because the player buffered.'
        );

        $this->assertStringContainsString(
            'Math.max(5, d * 0.05)',
            $html,
            'A generous gap should be tolerated before the reference is re-based.'
        );
    }

    public function test_completion_is_confirmed_in_the_interface_without_waiting_for_the_server(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        // The student watched the video to the end, so the interface says so
        // straight away. The server call that follows only records it.
        $this->assertMatchesRegularExpression(
            '/if\s*\(ended\s*&&\s*!completed\)\s*\{.*?markCompletedUI\(\);.*?report\(\{\s*complete:\s*true/s',
            $html,
            'The completion UI should be updated before the request is sent.'
        );
    }

    public function test_the_youtube_chrome_is_masked_by_opaque_bands(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        // The opaque bands live on the shield. Two separate cover plates
        // could end up under the embed and let YouTube's control row show
        // through the gap, so the shield carries them.
        $this->assertStringContainsString('id="shield"', $html);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression(
            '/#shield\s*\{[^}]*linear-gradient/s',
            $css,
            'The shield should paint the opaque bands.'
        );

        // A gradient written "to top" loses its direction in the CSS build
        // and ends up inverted, which left the band under YouTube's control
        // row transparent.
        $this->assertDoesNotMatchRegularExpression(
            '/linear-gradient\(to top[^)]*\)/',
            $css,
            'Gradients must use an explicit angle so the build cannot invert them.'
        );
    }

    /**
     * The picture must show the real colours.
     *
     * The shield used to fade from solid black at the very top of the frame
     * down to transparent over the first hundred pixels, and from
     * transparent up to solid black across the last ninety-six. That
     * dimmed a wide slice of the actual video by eighty percent and read as
     * a dark, soft-edged band across the top and bottom of the lesson.
     *
     * Each band is now sized to the exact height of the chrome it hides and
     * is drawn once, so the middle of the frame carries no paint at all.
     */
    public function test_the_shield_does_not_dim_the_picture(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk();

        $css = file_get_contents(resource_path('css/app.css'));

        // Pull out the shield rule.
        $this->assertSame(
            1,
            preg_match('/#shield\s*\{([^}]*)\}/s', $css, $m),
            'The shield should have exactly one rule.'
        );
        $shield = $m[1];

        // Each band must be a flat, fully opaque black. A band that fades
        // out paints the picture underneath it.
        $this->assertSame(
            2,
            substr_count($shield, 'linear-gradient(180deg, #000 0%, #000 100%)'),
            'Both bands must be flat, fully opaque black.'
        );

        // A band must not fade towards transparent anywhere.
        $this->assertDoesNotMatchRegularExpression(
            '/rgba\(0,\s*0,\s*0,\s*0\)/',
            $shield,
            'The shield must not fade to transparent, because that fades over the picture.'
        );

        // The bands are sized, so they only cover the chrome they hide.
        $this->assertMatchesRegularExpression(
            '/background-size:\s*100%\s+4rem,\s*100%\s+4\.5rem/',
            $shield,
            'The bands must be sized to the chrome they hide, not to the whole frame.'
        );

        // They are painted once, not tiled down the frame.
        $this->assertMatchesRegularExpression(
            '/background-repeat:\s*no-repeat,\s*no-repeat/',
            $shield,
            'The bands must not be repeated down the frame.'
        );
    }

    /**
     * The watermark must not blur the edges of the picture.
     *
     * It used to be two rotated columns sitting directly on the video, with
     * a soft shadow on rotated type. That reads as a blurred smear down
     * both sides of the frame.
     */
    public function test_the_watermark_does_not_blur_the_video_edges(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();

        $html = $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->getContent();

        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertSame(
            1,
            preg_match('/\.vb-watermark\s*\{([^}]*)\}/s', $css, $m),
            'The watermark should have exactly one rule.'
        );
        $watermark = $m[1];

        // The watermark is upright now, so it cannot smear down the sides.
        $this->assertDoesNotMatchRegularExpression(
            '/writing-mode/',
            $watermark,
            'The watermark must not be rotated, because rotated type reads as a blur.'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/rotate\(/',
            $watermark,
            'The watermark must not be rotated.'
        );

        // No blur function anywhere on the text. Only the declarations are
        // checked, so the word "blur" in a comment cannot fail the test.
        $this->assertDoesNotMatchRegularExpression(
            '/\bblur\s*\(/',
            $watermark,
            'The watermark must not be blurred.'
        );

        // The watermark sits in the black band at the top of the frame, so
        // it never overlaps the picture.
        $this->assertMatchesRegularExpression(
            '/id="watermark"[^>]*absolute left-0 top-0[^>]*h-16/',
            $html,
            'The watermark should sit in the top band, not down the sides of the picture.'
        );
    }

    /**
     * The control bar must not darken the picture a second time.
     *
     * The shield already paints an opaque band across the bottom. The bar
     * used to add its own gradient on top of that, which darkened the same
     * strip twice and read as a thick black band.
     */
    public function test_the_control_bar_does_not_double_up_the_darkening(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertSame(
            1,
            preg_match('/\.vb-chrome\s*\{([^}]*)\}/s', $css, $m),
            'The control bar should have exactly one rule.'
        );
        $bar = $m[1];

        // It must not go to solid black — the shield already does that.
        $this->assertDoesNotMatchRegularExpression(
            '/#000\s+100%/',
            $bar,
            'The control bar must not paint solid black on top of the shield.'
        );

        // Nor may it be near-opaque.
        $this->assertDoesNotMatchRegularExpression(
            '/rgba\(0,\s*0,\s*0,\s*\.9\d*\)/',
            $bar,
            'The control bar must stay translucent.'
        );
    }
}
