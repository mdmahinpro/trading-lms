<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A course that is created in the admin has to appear on the public site.
 *
 * Two things used to keep it hidden: the create form defaulted the status to
 * `draft`, and the homepage only looked at the first three courses in the
 * table rather than at the ones that were marked as featured. These tests
 * lock in that a new course is published by default, that it lands at the end
 * of the order instead of the front, and that a featured course reaches the
 * homepage and the courses page.
 */
class CourseVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    public function test_the_create_form_defaults_to_published(): void
    {
        $html = $this->actingAs($this->admin())->get(route('admin.courses.create'))->getContent();

        // The status field is a select. The published option must be the
        // one that is marked as selected.
        $this->assertMatchesRegularExpression(
            '/<option[^>]*value="published"[^>]*selected/',
            $html,
            'A new course should default to the published status.'
        );
    }

    public function test_a_new_course_is_created_as_published(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'Brand New Course',
                'price' => 0,
                'status' => 'published',
            ])
            ->assertSessionHasNoErrors();

        $course = Course::where('title', 'Brand New Course')->firstOrFail();

        $this->assertSame('published', $course->status);
    }

    public function test_a_new_course_joins_the_end_of_the_order(): void
    {
        $before = Course::max('position') ?? 0;

        $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'Last In Line Course',
                'price' => 0,
                'status' => 'published',
            ])
            ->assertSessionHasNoErrors();

        $course = Course::where('title', 'Last In Line Course')->firstOrFail();

        $this->assertGreaterThan(
            $before,
            $course->position,
            'A course with no position should be placed at the end, not the front.'
        );
    }

    public function test_a_published_course_appears_on_the_courses_page(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'Visible On Courses Page',
                'price' => 0,
                'status' => 'published',
            ])
            ->assertSessionHasNoErrors();

        $this->get('/courses')
            ->assertOk()
            ->assertSee('Visible On Courses Page');
    }

    public function test_a_featured_course_appears_on_the_homepage(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'Featured On Homepage',
                'price' => 0,
                'status' => 'published',
                'is_featured' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->get('/')
            ->assertOk()
            ->assertSee('Featured On Homepage');
    }

    public function test_a_fourth_course_is_not_cut_off_from_the_homepage(): void
    {
        // The home page used to show only the first three courses, so a
        // course added after those three never appeared there.
        $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'The Fourth Course',
                'price' => 0,
                'status' => 'published',
            ])
            ->assertSessionHasNoErrors();

        $this->get('/')
            ->assertOk()
            ->assertSee('The Fourth Course');
    }

    public function test_a_draft_course_stays_off_the_public_site(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'Hidden Draft Course',
                'price' => 0,
                'status' => 'draft',
            ])
            ->assertSessionHasNoErrors();

        $this->get('/courses')->assertOk()->assertDontSee('Hidden Draft Course');
        $this->get('/')->assertOk()->assertDontSee('Hidden Draft Course');
    }
}
