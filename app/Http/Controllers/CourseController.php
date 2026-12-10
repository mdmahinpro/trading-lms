<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;

class CourseController extends Controller
{
    public function index()
    {
        // Free course first (C3): order by price ascending, then position.
        $courses = Course::published()
            ->orderByRaw('CASE WHEN price = 0 THEN 0 ELSE 1 END')
            ->orderBy('position')
            ->get();

        return view('public.courses.index', compact('courses'));
    }

    public function show(Course $course)
    {
        abort_unless(in_array($course->status, ['published', 'coming_soon']), 404);

        $course->load(['modules.lessons' => fn ($q) => $q->where('published', true)]);

        $enrollment = null;
        $hasAccess = false;
        if ($u = auth()->user()) {
            $enrollment = Enrollment::where('user_id', $u->id)->where('course_id', $course->id)->first();
            $hasAccess = $enrollment?->status === Enrollment::APPROVED;
        }

        return view('public.courses.show', [
            'course' => $course,
            'enrollment' => $enrollment,
            'hasAccess' => $hasAccess,
            'batchDate' => HomeController::batchDate(),
        ]);
    }
}
