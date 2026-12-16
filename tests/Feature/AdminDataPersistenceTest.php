<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\DemoEnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards the data the admin panel owns.
 *
 * A reseed must never roll back the admin's work, and the demo accounts
 * must be able to open every course without the admin enrolling them by
 * hand each time.
 */
class AdminDataPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed();

        return User::where('email', 'admin@techely.com')->firstOrFail();
    }

    public function test_the_seeder_does_not_overwrite_admin_edited_courses(): void
    {
        $this->seed();

        $course = Course::where('slug', 'forex-trading-advance-course')->firstOrFail();

        // Edit the course the way the admin panel does.
        $course->update([
            'tagline' => 'Edited in the admin panel',
            'price' => 149,
            'bullets' => ['Edited bullet'],
        ]);

        $this->seed();

        $course->refresh();
        $this->assertSame('Edited in the admin panel', $course->tagline);
        $this->assertEquals(149, $course->price);
        $this->assertSame(['Edited bullet'], $course->bullets);
    }

    public function test_the_seeder_does_not_clear_lesson_videos(): void
    {
        $this->seed();

        $course = Course::orderBy('position')->firstOrFail();
        $module = $course->modules()->orderBy('position')->firstOrFail();
        $lesson = $module->lessons()->firstOrFail();

        // The admin points a lesson at a video in the course editor.
        $lesson->update(['youtube_video_id' => 'ADMIN_SET_VIDEO', 'duration_seconds' => 4242]);

        $this->seed();

        $lesson->refresh();
        $this->assertSame('ADMIN_SET_VIDEO', $lesson->youtube_video_id);
        $this->assertEquals(4242, $lesson->duration_seconds);
    }

    public function test_the_seeder_does_not_overwrite_admin_settings(): void
    {
        \App\Models\Setting::updateOrCreate(
            ['key' => 'brand.logo'],
            ['value' => '/images/brand/logo-edited.svg', 'type' => 'image', 'group' => 'brand']
        );

        $this->seed();

        $this->assertSame(
            '/images/brand/logo-edited.svg',
            \App\Models\Setting::where('key', 'brand.logo')->value('value')
        );
    }

    public function test_the_seeder_keeps_existing_enrollments_and_progress(): void
    {
        $this->seed();

        $student = User::where('email', 'user@techely.com')->firstOrFail();
        $course = Course::orderBy('position')->firstOrFail();
        $lesson = $course->modules->flatMap->lessons->firstOrFail();

        // The demo sync already enrolled the student; the point here is that
        // the row survives the reseed with its progress intact.
        Enrollment::updateOrCreate(
            ['user_id' => $student->id, 'course_id' => $course->id],
            ['status' => Enrollment::APPROVED, 'approved_at' => now()]
        );

        LessonProgress::create([
            'user_id' => $student->id,
            'lesson_id' => $lesson->id,
            'watch_seconds' => 321,
            'completed_at' => now(),
        ]);

        $this->seed();

        $enrollment = Enrollment::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->firstOrFail();
        $this->assertSame(Enrollment::APPROVED, $enrollment->status);

        $progress = LessonProgress::where('user_id', $student->id)
            ->where('lesson_id', $lesson->id)
            ->firstOrFail();
        $this->assertEquals(321, $progress->watch_seconds);
        $this->assertNotNull($progress->completed_at);
    }

    public function test_demo_accounts_are_enrolled_on_every_course(): void
    {
        $this->seed();

        $demo = User::whereIn('email', DemoEnrollmentService::DEMO_EMAILS)->pluck('id')->all();
        $this->assertNotEmpty($demo);

        foreach (Course::all() as $course) {
            foreach ($demo as $userId) {
                $this->assertTrue(
                    Enrollment::where('user_id', $userId)
                        ->where('course_id', $course->id)
                        ->where('status', Enrollment::APPROVED)
                        ->exists(),
                    "The demo account {$userId} should be enrolled on course {$course->id}."
                );
            }
        }
    }

    public function test_the_demo_sync_never_touches_real_customers(): void
    {
        $this->seed();

        $customer = User::create([
            'name' => 'Real Customer',
            'email' => 'real-customer-'.uniqid().'@test.com',
            'phone' => '1',
            'password' => bcrypt('Password123'),
            'status' => User::APPROVED,
        ]);

        $course = Course::orderBy('position')->firstOrFail();

        app(DemoEnrollmentService::class)->sync($course);

        $this->assertFalse(
            Enrollment::where('user_id', $customer->id)->exists(),
            'A real customer must never be enrolled by the demo sync.'
        );
    }

    public function test_the_demo_sync_does_not_downgrade_a_rejected_enrollment(): void
    {
        $this->seed();

        $student = User::where('email', 'user@techely.com')->firstOrFail();
        $course = Course::orderBy('position')->firstOrFail();

        Enrollment::updateOrCreate(
            ['user_id' => $student->id, 'course_id' => $course->id],
            ['status' => Enrollment::REJECTED]
        );

        app(DemoEnrollmentService::class)->sync($course);

        $this->assertSame(
            Enrollment::REJECTED,
            Enrollment::where('user_id', $student->id)
                ->where('course_id', $course->id)
                ->value('status'),
            'A rejected enrolment should be left as the admin set it.'
        );
    }
}
