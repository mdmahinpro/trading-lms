<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\DemoEnrollmentService;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    public function index()
    {
        return view('admin.courses.index', [
            'courses' => Course::withCount('modules')->orderBy('position')->get(),
        ]);
    }

    public function create()
    {
        // A new course starts published. The owner asked for the course to
        // appear on the site, and a course that is silently held back as a
        // draft is the reason a new course seemed to vanish.
        return view('admin.courses.form', ['course' => new Course(['status' => 'published'])]);
    }

    public function store(Request $request, ImageUploadService $images)
    {
        $data = $this->validated($request, $images);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['title']);

        // A new course joins the end of the order. The form leaves the
        // position empty most of the time, and a position of zero put the
        // course at the very front of the home page.
        if (blank($data['position'] ?? null)) {
            $data['position'] = Course::nextPosition();
        }

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $images->store($request->file('thumbnail'), 'courses');
        }

        $course = Course::create($data);

        // The demo accounts get access straight away so a newly added course
        // can be opened and reviewed without enrolling by hand.
        app(DemoEnrollmentService::class)->sync($course);

        return redirect()->route('admin.courses.edit', $course)->with('status', 'Course created. Now add modules & lessons.');
    }

    public function edit(Course $course)
    {
        $course->load(['modules.lessons']);

        return view('admin.courses.form', compact('course'));
    }

    public function update(Request $request, Course $course, ImageUploadService $images)
    {
        $data = $this->validated($request, $images);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $course->slug, $course->id);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $images->store($request->file('thumbnail'), 'courses');
        }

        $course->update($data);

        return back()->with('status', 'Course saved.');
    }

    public function destroy(Course $course)
    {
        $course->delete();

        return redirect()->route('admin.courses.index')->with('status', 'Course deleted.');
    }

    /** Pull lesson list from a YouTube unlisted playlist (C28). Also accepts a pasted link. */
    public function syncYoutube(Request $request, Course $course, \App\Services\YouTubeService $yt)
    {
        $result = $yt->syncPlaylist($course, $request->input('playlist'));

        return back()->with('status', $result['message']);
    }

    private function validated(Request $request, ImageUploadService $images): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190'],
            'tagline' => ['nullable', 'string', 'max:190'],
            'badge' => ['nullable', 'string', 'max:60'],
            'level' => ['nullable', 'string', 'max:60'],
            'duration_label' => ['nullable', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0'],
            'bullets' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'playlist_id' => ['nullable', 'string', 'max:190'],
            'trading_type' => ['nullable', 'in:forex,binary,stocks,crypto'],
            'status' => ['required', 'in:draft,published,coming_soon'],
            'position' => ['nullable', 'integer', 'min:0'],
            // Accepts AVIF as well; Laravel's built-in `image` rule does not.
            'thumbnail' => $images->rules(),
        ]);

        $data['currency'] = 'USD';
        $data['is_featured'] = $request->boolean('is_featured');
        $data['bullets'] = collect(explode("\n", (string) ($data['bullets'] ?? '')))
            ->map(fn ($b) => trim($b))->filter()->values()->all();

        unset($data['thumbnail_upload']);

        return $data;
    }

    private function uniqueSlug(string $base, ?int $ignore = null): string
    {
        $slug = Str::slug($base) ?: Str::random(8);
        $orig = $slug;
        $i = 1;
        while (Course::where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            $slug = $orig.'-'.$i++;
        }

        return $slug;
    }
}
