<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Lesson;

class DashboardController extends Controller
{
    public function index()
    {
        return $this->render();
    }

    public function myCourses()
    {
        return $this->render();
    }

    private function render()
    {
        $user = auth()->user();

        $enrollments = $user->enrollments()->with(['course.modules.lessons', 'payment'])->get();

        // Only approved enrollments are visible as "My Courses" (C30).
        $approved = $enrollments->where('status', Enrollment::APPROVED);
        $pending = $enrollments->where('status', Enrollment::PENDING);

        $completedIds = $user->completedLessonIds();

        $myCourses = $approved->map(function (Enrollment $e) use ($completedIds) {
            $course = $e->course;
            $lessons = $course->modules->flatMap->lessons;
            $total = $lessons->count();
            $done = $lessons->whereIn('id', $completedIds)->count();

            return [
                'course' => $course,
                'total' => $total,
                'done' => $done,
                'percent' => $total ? (int) round($done / $total * 100) : 0,
                'next' => $lessons->first(fn ($l) => ! in_array($l->id, $completedIds)),
            ];
        });

        $stats = [
            'courses' => $approved->count(),
            'completed' => $user->progress()->whereNotNull('completed_at')->count(),
            'watch' => $this->humanWatch($user->totalWatchSeconds()),
            'certificates' => 0,
        ];

        // Certificates = fully completed courses
        $stats['certificates'] = $myCourses->filter(fn ($c) => $c['total'] > 0 && $c['done'] === $c['total'])->count();

        return view('app.dashboard', [
            'myCourses' => $myCourses,
            'pending' => $pending,
            'stats' => $stats,
        ]);
    }

    private function humanWatch(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);

        return "{$h}h {$m}m";
    }
}
