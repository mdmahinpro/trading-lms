<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\Request;

class LearnController extends Controller
{
    public function show(Course $course)
    {
        $this->authorizeAccess($course);

        $course->load(['modules.lessons' => fn ($q) => $q->where('published', true)]);
        $completed = auth()->user()->completedLessonIds();
        $first = $course->modules->flatMap->lessons->first();

        if ($first) {
            return redirect()->route('learn.lesson', [$course, $first]);
        }

        return view('app.learn.index', [
            'course' => $course,
            'completed' => $completed,
        ]);
    }

    public function lesson(Course $course, Lesson $lesson)
    {
        $this->authorizeAccess($course);

        // Lesson must belong to this course.
        abort_unless($lesson->module && $lesson->module->course_id === $course->id, 404);

        $course->load(['modules.lessons' => fn ($q) => $q->where('published', true)]);
        $completed = auth()->user()->completedLessonIds();

        $progress = LessonProgress::firstOrNew([
            'user_id' => auth()->id(),
            'lesson_id' => $lesson->id,
        ]);

        $watchedPercent = $progress->completed_at
            ? 100
            : ($progress->watch_seconds && $lesson->duration_seconds
                ? min(99, (int) round($progress->watch_seconds / $lesson->duration_seconds * 100))
                : 0);

        return view('app.learn.lesson', [
            'course' => $course,
            'lesson' => $lesson,
            'completed' => $completed,
            'watchedPercent' => $watchedPercent,
        ]);
    }

    /** Player heartbeat — records watch time, sets Completed at >=95% or when the student marks it done. */
    public function progress(Request $request)
    {
        $data = $request->validate([
            'lesson_id' => ['required', 'integer', 'exists:lessons,id'],
            'watch_seconds' => ['sometimes', 'integer', 'min:0'],
            'percent' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'complete' => ['sometimes', 'boolean'],
        ]);

        $lesson = Lesson::with('module')->findOrFail($data['lesson_id']);
        $course = $lesson->module->course;

        $this->authorizeAccess($course);

        $progress = LessonProgress::firstOrCreate(
            ['user_id' => auth()->id(), 'lesson_id' => $lesson->id],
            ['watch_seconds' => 0]
        );

        $progress->watch_seconds = max($progress->watch_seconds, (int) ($data['watch_seconds'] ?? 0));

        $percent = (float) ($data['percent'] ?? 0);
        $manual = $request->boolean('complete');

        if (! $progress->completed_at && ($manual || $percent >= 95)) {
            $progress->completed_at = now();
        }

        $progress->save();

        return response()->json([
            'completed' => (bool) $progress->completed_at,
            'watch_seconds' => $progress->watch_seconds,
            'percent' => $progress->watch_seconds && $lesson->duration_seconds
                ? min(100, round($progress->watch_seconds / $lesson->duration_seconds * 100))
                : (int) $percent,
        ]);
    }

    private function authorizeAccess(Course $course): void
    {
        $ok = Enrollment::where('user_id', auth()->id())
            ->where('course_id', $course->id)
            ->where('status', Enrollment::APPROVED)
            ->exists();

        abort_unless($ok, 403, 'You need approved access to this course.');
    }
}
