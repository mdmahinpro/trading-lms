<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;

/**
 * Keeps the demo accounts able to open every course.
 *
 * While the site is being built and reviewed, the admin would otherwise have
 * to enrol the test student by hand after every new course, video or playlist
 * import. This service grants that access once, automatically.
 *
 * It is deliberately narrow:
 *
 *   - Only the seeded demo/test accounts are touched. Real customers are
 *     never enrolled by a background job.
 *   - Enrolments are created, never deleted, so a student's progress and an
 *     existing approval are always preserved.
 *   - A rejected enrolment is left alone: the admin rejected it on purpose.
 */
class DemoEnrollmentService
{
    /** The accounts that are always kept in sync. */
    public const DEMO_EMAILS = [
        'user@techely.com',
        'admin@techely.com',
    ];

    /**
     * Enrol the demo accounts on a course, keeping their access intact.
     *
     * Returns the number of enrolments that were newly created.
     */
    public function sync(Course $course): int
    {
        $created = 0;

        $users = User::whereIn('email', self::DEMO_EMAILS)->get();

        foreach ($users as $user) {
            $enrollment = Enrollment::firstOrCreate(
                ['user_id' => $user->id, 'course_id' => $course->id],
                ['status' => Enrollment::APPROVED, 'approved_at' => now()]
            );

            if ($enrollment->wasRecentlyCreated) {
                $created++;
                continue;
            }

            // An existing enrolment keeps its own status and progress. The
            // only thing worth repairing is a pending one for a demo
            // account, which would otherwise lock the reviewer out.
            if ($enrollment->status === Enrollment::PENDING) {
                $enrollment->update([
                    'status' => Enrollment::APPROVED,
                    'approved_at' => $enrollment->approved_at ?? now(),
                ]);
            }
        }

        return $created;
    }

    /**
     * Enrol the demo accounts on every course that is missing them.
     *
     * Used by the seeder and by the admin "sync access" action.
     */
    public function syncAll(): int
    {
        $created = 0;

        foreach (Course::orderBy('position')->get() as $course) {
            $created += $this->sync($course);
        }

        return $created;
    }
}
