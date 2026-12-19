<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The course editor has one button that saves the whole course.
 *
 * Every field autosaves on its own, but the admin asked for a single
 * action that commits the course — in particular after a playlist has
 * been imported — so the course is never left half-saved.
 */
class CourseEditorUnifiedSaveTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Editor',
            'email' => 'editor-save@test.com',
            'phone' => '1',
            'password' => bcrypt('Password123'),
            'status' => User::APPROVED,
            'is_admin' => true,
        ]);
    }

    private function course(): Course
    {
        $this->seed();

        return Course::orderBy('position')->firstOrFail();
    }

    public function test_the_editor_offers_one_save_button_for_the_whole_course(): void
    {
        $course = $this->course();

        $html = $this->actingAs($this->admin())
            ->get(route('admin.courses.edit', $course))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(
            'data-action="save-course"',
            $html,
            'The editor should have one button that saves the whole course.'
        );
    }

    public function test_one_request_saves_every_course_field_at_once(): void
    {
        $course = $this->course();

        $this->actingAs($this->admin())
            ->putJson(route('admin.editor.courses.update', $course), [
                'title' => 'Everything Saved Course',
                'tagline' => 'One click save',
                'badge' => 'NEW',
                'level' => 'BEGINNER',
                'duration_label' => '12 sessions',
                'price' => 149.5,
                'trading_type' => 'forex',
                'position' => 3,
                'status' => 'published',
                'is_featured' => true,
                'bullets' => "First bullet\nSecond bullet",
                'description' => 'The whole course in one request.',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $course->refresh();

        $this->assertSame('Everything Saved Course', $course->title);
        $this->assertSame('One click save', $course->tagline);
        $this->assertSame('NEW', $course->badge);
        $this->assertSame('BEGINNER', $course->level);
        $this->assertSame('12 sessions', $course->duration_label);
        $this->assertSame(149.5, (float) $course->price);
        $this->assertSame('forex', $course->trading_type);
        $this->assertSame(3, $course->position);
        $this->assertSame('published', $course->status);
        $this->assertTrue((bool) $course->is_featured);
        $this->assertSame(['First bullet', 'Second bullet'], $course->bullets);
        $this->assertSame('The whole course in one request.', $course->description);
    }

    public function test_the_playlist_link_is_saved_with_the_course(): void
    {
        $course = $this->course();

        $this->actingAs($this->admin())
            ->putJson(route('admin.editor.courses.update', $course), [
                'title' => 'Playlist Course',
                'playlist_id' => 'PLabcdefghijklmnop',
            ])
            ->assertOk();

        $this->assertSame(
            'PLabcdefghijklmnop',
            $course->refresh()->playlist_id,
            'The playlist link belongs to the course and must survive the save.'
        );
    }

    public function test_the_save_reports_the_saved_course_back_to_the_editor(): void
    {
        $course = $this->course();

        $response = $this->actingAs($this->admin())
            ->putJson(route('admin.editor.courses.update', $course), [
                'title' => 'Reported Course',
            ])
            ->assertOk();

        // The editor repaints the curriculum from this payload, so the
        // price and the status have to travel with it.
        $payload = $response->json('course');

        $this->assertIsArray($payload);
        $this->assertArrayHasKey('price', $payload);
        $this->assertArrayHasKey('status', $payload);
        $this->assertArrayHasKey('modules', $payload);
    }
}
