<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function store(Request $request, Module $module)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'youtube_video_id' => ['nullable', 'string', 'max:500'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $yt = app(\App\Services\YouTubeService::class);
        $videoId = $yt->extractVideoId($data['youtube_video_id'] ?? null) ?? ($data['youtube_video_id'] ?? null);

        $module->lessons()->create([
            'title' => $data['title'],
            'youtube_video_id' => $videoId,
            'duration_seconds' => $data['duration_seconds'] ?? null,
            'position' => ($module->lessons()->max('position') ?? 0) + 1,
        ]);

        return back()->with('status', 'Lesson added.');
    }

    public function update(Request $request, Lesson $lesson)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'youtube_video_id' => ['nullable', 'string', 'max:500'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
            'published' => ['nullable'],
        ]);

        $yt = app(\App\Services\YouTubeService::class);
        $videoId = $yt->extractVideoId($data['youtube_video_id'] ?? null) ?? ($data['youtube_video_id'] ?? null);

        $lesson->update([
            'title' => $data['title'],
            'youtube_video_id' => $videoId,
            'duration_seconds' => $data['duration_seconds'] ?? null,
            'published' => $request->boolean('published'),
        ]);

        return back()->with('status', 'Lesson updated.');
    }

    public function destroy(Lesson $lesson)
    {
        $lesson->delete();

        return back()->with('status', 'Lesson deleted.');
    }

    /**
     * One-click "save ID": paste any YouTube URL/ID into the new-lesson row,
     * title is filled from YouTube when an API key is configured.
     */
    public function quickSave(Request $request, Module $module, \App\Services\YouTubeService $yt)
    {
        $request->validate(['input' => ['required', 'string', 'max:500']]);
        $video = $yt->resolveVideo($request->input('input'));

        if (! $video) {
            return back()->with('error', 'That does not look like a YouTube link or video ID.');
        }

        $title = filled($request->input('title'))
            ? $request->input('title')
            : ($video['title'] ?: 'Lesson '.($module->lessons()->count() + 1));

        $module->lessons()->create([
            'title' => $title,
            'youtube_video_id' => $video['video_id'],
            'duration_seconds' => $video['duration_seconds'],
            'position' => ($module->lessons()->max('position') ?? 0) + 1,
            'published' => true,
        ]);

        return back()->with('status', "Lesson added: {$title}");
    }

    /** One-click save for an existing lesson row (replaces the video link/ID). */
    public function quickUpdate(Request $request, Lesson $lesson, \App\Services\YouTubeService $yt)
    {
        $request->validate(['input' => ['required', 'string', 'max:500']]);
        $video = $yt->resolveVideo($request->input('input'));

        if (! $video) {
            return back()->with('error', 'That does not look like a YouTube link or video ID.');
        }

        $lesson->update([
            'youtube_video_id' => $video['video_id'],
            'title' => $request->input('title') ?: $lesson->title,
            'duration_seconds' => $video['duration_seconds'] ?: $lesson->duration_seconds,
        ]);

        return back()->with('status', "Video saved for \"{$lesson->title}\".");
    }
}
