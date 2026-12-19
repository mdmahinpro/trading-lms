<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Services\DemoEnrollmentService;
use App\Services\YouTubeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON endpoints that back the admin course editor.
 *
 * The editor used to be a stack of plain forms, so every save re-rendered the
 * whole page and lost scroll position, open menus and unsaved input. These
 * endpoints return the updated curriculum so the UI can patch it in place.
 */
class CourseEditorController extends Controller
{
    /** Full curriculum payload for a course. */
    public function show(Course $course): JsonResponse
    {
        return response()->json($this->payload($course));
    }

    /** Update the course's own fields. */
    public function updateCourse(Request $request, Course $course, \App\Services\ImageUploadService $images): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:190'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:190'],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:190'],
            'badge' => ['sometimes', 'nullable', 'string', 'max:60'],
            'level' => ['sometimes', 'nullable', 'string', 'max:60'],
            'duration_label' => ['sometimes', 'nullable', 'string', 'max:60'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'bullets' => ['sometimes', 'nullable'],
            'description' => ['sometimes', 'nullable', 'string'],
            'playlist_id' => ['sometimes', 'nullable', 'string', 'max:190'],
            'trading_type' => ['sometimes', 'nullable', 'in:forex,binary,stocks,crypto'],
            'status' => ['sometimes', 'required', 'in:draft,published,coming_soon'],
            'position' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_featured' => ['sometimes', 'boolean'],
            'thumbnail' => $images->rules(),
        ]);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $images->store($request->file('thumbnail'), 'courses');
        }

        if (array_key_exists('bullets', $data)) {
            $data['bullets'] = collect(explode("\n", (string) ($data['bullets'] ?? '')))
                ->map(fn ($b) => trim($b))->filter()->values()->all();
        }

        if (array_key_exists('is_featured', $data)) {
            $data['is_featured'] = $request->boolean('is_featured');
        }

        // The slug is derived once and then stays put, so a rename never
        // breaks a link that is already shared.
        if (array_key_exists('slug', $data) && filled($data['slug'])) {
            $data['slug'] = $this->uniqueSlug($data['slug'], $course->id);
        }

        $course->fill($data)->save();

        // Keep the demo accounts able to open the course, so adding a course
        // or a playlist never means enrolling by hand again.
        app(DemoEnrollmentService::class)->sync($course);

        return response()->json([
            'ok' => true,
            'message' => 'Course saved.',
            'course' => $this->payload($course->fresh()),
        ]);
    }

    /** Add a module. */
    public function storeModule(Request $request, Course $course): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'day_range' => ['nullable', 'string', 'max:60'],
        ]);

        $module = $course->modules()->create([
            'title' => $data['title'],
            'day_range' => $data['day_range'] ?? null,
            'position' => ($course->modules()->max('position') ?? 0) + 1,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Module added.',
            'module' => $this->modulePayload($module),
            'course' => $this->payload($course),
        ]);
    }

    /** Rename a module. */
    public function updateModule(Request $request, Module $module): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'day_range' => ['nullable', 'string', 'max:60'],
        ]);

        $module->update($data);

        return response()->json([
            'ok' => true,
            'message' => 'Module updated.',
            'module' => $this->modulePayload($module),
        ]);
    }

    public function destroyModule(Module $module): JsonResponse
    {
        $course = $module->course;
        $module->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Module deleted.',
            'course' => $this->payload($course),
        ]);
    }

    /** Add a lesson to a module, resolving a pasted YouTube link. */
    public function storeLesson(Request $request, Module $module, YouTubeService $yt): JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:190'],
            'youtube_video_id' => ['nullable', 'string', 'max:500'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
            'published' => ['sometimes', 'boolean'],
        ]);

        $paste = $request->input('input') ?: ($data['youtube_video_id'] ?? null);
        $video = $paste ? $yt->resolveVideo($paste) : null;

        if ($paste && ! $video) {
            return response()->json([
                'ok' => false,
                'message' => 'That does not look like a YouTube link or video ID.',
            ], 422);
        }

        $title = $request->input('title')
            ?: ($video['title'] ?? null)
            ?: 'Lesson '.($module->lessons()->count() + 1);

        $lesson = $module->lessons()->create([
            'title' => $title,
            'youtube_video_id' => $video['video_id'] ?? $yt->extractVideoId($paste),
            'duration_seconds' => $video['duration_seconds'] ?? ($data['duration_seconds'] ?? null),
            'position' => ($module->lessons()->max('position') ?? 0) + 1,
            'published' => $request->boolean('published', true),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Lesson added: {$title}",
            'lesson' => $this->lessonPayload($lesson),
            'course' => $this->payload($module->course),
        ]);
    }

    /** Update a lesson in place. */
    public function updateLesson(Request $request, Lesson $lesson, YouTubeService $yt): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:190'],
            'youtube_video_id' => ['sometimes', 'nullable', 'string', 'max:500'],
            'duration_seconds' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'published' => ['sometimes', 'boolean'],
        ]);

        $paste = $request->input('input');
        $video = $paste ? $yt->resolveVideo($paste) : null;

        if ($paste && ! $video) {
            return response()->json([
                'ok' => false,
                'message' => 'That does not look like a YouTube link or video ID.',
            ], 422);
        }

        $updates = [];

        if (array_key_exists('title', $data)) {
            $updates['title'] = $data['title'];
        }

        if ($paste) {
            $updates['youtube_video_id'] = $video['video_id'];
            if ($video['title'] && ! $request->filled('title')) {
                $updates['title'] = $video['title'];
            }
            if ($video['duration_seconds']) {
                $updates['duration_seconds'] = $video['duration_seconds'];
            }
        } elseif (array_key_exists('youtube_video_id', $data)) {
            $raw = trim((string) ($data['youtube_video_id'] ?? ''));
            // An empty field clears the link rather than storing "".
            $updates['youtube_video_id'] = $raw === '' ? null : ($yt->extractVideoId($raw) ?? $raw);
        }

        if (array_key_exists('duration_seconds', $data)) {
            $updates['duration_seconds'] = $data['duration_seconds'];
        }

        if (array_key_exists('published', $data)) {
            $updates['published'] = $request->boolean('published');
        }

        $lesson->fill($updates)->save();

        return response()->json([
            'ok' => true,
            'message' => 'Lesson saved.',
            'lesson' => $this->lessonPayload($lesson),
        ]);
    }

    public function destroyLesson(Lesson $lesson): JsonResponse
    {
        $course = $lesson->module->course;
        $lesson->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Lesson deleted.',
            'course' => $this->payload($course),
        ]);
    }

    /**
     * Import a playlist into the course.
     *
     * Runs as a queued job when the course has many videos so the request
     * returns immediately instead of holding the browser for a minute.
     */
    public function syncYoutube(Request $request, Course $course, YouTubeService $yt): JsonResponse
    {
        $request->validate(['playlist' => ['nullable', 'string', 'max:500']]);

        $playlist = $request->input('playlist') ?: $course->playlist_id;

        if (! $playlist) {
            return response()->json([
                'ok' => false,
                'message' => 'Paste a YouTube playlist link or a playlist ID first.',
            ], 422);
        }

        $result = $yt->syncPlaylist($course, $playlist);

        if (! ($result['ok'] ?? false)) {
            return response()->json(['ok' => false, 'message' => $result['message']], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => $result['message'],
            'course' => $this->payload($course->fresh()),
        ]);
    }

    /* ------------------------------------------------------------------ */

    /** Curriculum shape sent to the browser. */
    private function payload(Course $course): array
    {
        $course->load(['modules' => fn ($q) => $q->orderBy('position')]);

        $modules = $course->modules->map(fn ($m) => $this->modulePayload($m))->values();

        // The thumbnail is sent with the formats it was written in, so the
        // editor can refresh its preview with the same <picture> the public
        // page uses. Without it the preview kept showing the old image (or
        // none) after an upload.
        $thumbnail = $course->thumbnail ? uploaded_image($course->thumbnail) : null;

        return [
            'id' => $course->id,
            'title' => $course->title,
            'slug' => $course->slug,
            'status' => $course->status,
            'price' => $course->price,
            'playlist_id' => $course->playlist_id,
            'thumbnail' => $thumbnail['src'] ?? null,
            'thumbnail_base' => $thumbnail['base'] ?? null,
            'thumbnail_variants' => $thumbnail['variants'] ?? [],
            'modules' => $modules,
            'lesson_count' => $modules->sum(fn ($m) => count($m['lessons'])),
            'video_count' => $modules->sum(fn ($m) => count(array_filter($m['lessons'], fn ($l) => $l['youtube_video_id']))),
        ];
    }

    private function modulePayload(Module $module): array
    {
        $module->loadMissing('lessons');

        return [
            'id' => $module->id,
            'title' => $module->title,
            'day_range' => $module->day_range,
            'position' => $module->position,
            'lessons' => $module->lessons
                ->sortBy('position')
                ->map(fn ($l) => $this->lessonPayload($l))
                ->values()
                ->all(),
        ];
    }

    private function lessonPayload(Lesson $lesson): array
    {
        return [
            'id' => $lesson->id,
            'title' => $lesson->title,
            'youtube_video_id' => $lesson->youtube_video_id,
            'duration_seconds' => $lesson->duration_seconds,
            'published' => (bool) $lesson->published,
            'position' => $lesson->position,
            'url' => $lesson->youtube_video_id
                ? 'https://www.youtube.com/watch?v='.$lesson->youtube_video_id
                : null,
        ];
    }

    private function uniqueSlug(string $base, ?int $ignore = null): string
    {
        $slug = \Illuminate\Support\Str::slug($base) ?: \Illuminate\Support\Str::random(8);
        $orig = $slug;
        $i = 1;

        while (Course::where('slug', $slug)
            ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))
            ->exists()) {
            $slug = $orig.'-'.$i++;
        }

        return $slug;
    }
}
