@extends('layouts.admin', [
    'title' => $course->exists ? 'Edit course' : 'New course',
    'subtitle' => $course->exists ? $course->title : 'Create a new course',
])

@section('content')
@php
    $isNew = ! $course->exists;

    // The curriculum is handed to the SPA as JSON so it can re-render the
    // tree instantly after a save, with no page reload.
    $curriculum = [
        'modules' => $course->exists
            ? $course->modules->sortBy('position')->map(fn ($m) => [
                'id' => $m->id,
                'title' => $m->title,
                'day_range' => $m->day_range,
                'position' => $m->position,
                'lessons' => $m->lessons->sortBy('position')->map(fn ($l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'youtube_video_id' => $l->youtube_video_id,
                    'duration_seconds' => $l->duration_seconds,
                    'published' => (bool) $l->published,
                    'position' => $l->position,
                    'url' => $l->youtube_video_id ? 'https://www.youtube.com/watch?v='.$l->youtube_video_id : null,
                ])->values()->all(),
            ])->values()->all()
            : [],
    ];

    // The module and lesson routes carry the record id in the path, and the
    // id is only known once a row is on screen. The templates below end with
    // a marker the editor replaces with the real id — using a placeholder
    // id such as 0 produced URLs like /admin/editor/modules/0/129, which
    // bound the wrong record (or none at all) and silently did nothing.
    $editorUrls = $course->exists ? [
        'updateCourse' => route('admin.editor.courses.update', $course),
        'storeModule' => route('admin.editor.modules.store', $course),
        'syncYoutube' => route('admin.editor.courses.sync-youtube', $course),
        'updateModule' => route('admin.editor.modules.update', ['module' => '__ID__']),
        'destroyModule' => route('admin.editor.modules.destroy', ['module' => '__ID__']),
        'storeLesson' => route('admin.editor.lessons.store', ['module' => '__ID__']),
        'updateLesson' => route('admin.editor.lessons.update', ['lesson' => '__ID__']),
        'destroyLesson' => route('admin.editor.lessons.destroy', ['lesson' => '__ID__']),
    ] : [];
    // Totals for the header. The curriculum is a plain array, so it is
    // counted with array_sum/collect rather than the collection helpers.
    $totalLessons = collect($curriculum['modules'])->sum(fn ($m) => count($m['lessons']));
    $totalVideos = collect($curriculum['modules'])->sum(
        fn ($m) => collect($m['lessons'])->where('youtube_video_id')->count()
    );
@endphp

<div id="course-editor"
     data-course-id="{{ $course->id }}"
     data-curriculum="{{ json_encode($curriculum) }}"
     data-urls="{{ json_encode($editorUrls) }}">

    {{-- Sticky bar: keeps the save state and actions in view --}}
    <div class="admin-sticky-bar">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('admin.courses.index') }}" class="rounded-lg border border-white/10 p-1.5 text-white/60 transition hover:bg-white/5 hover:text-white" title="Back to courses">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="m15 18-6-6 6-6"/></svg>
            </a>
            <div class="min-w-0">
                <p class="truncate text-[13px] font-semibold">{{ $course->exists ? $course->title : 'New course' }}</p>
                <p class="text-[11px] text-white/40">
                    <span id="curriculum-lesson-count">{{ $totalLessons }}</span> lessons ·
                    <span id="curriculum-video-count">{{ $totalVideos }}</span> with video
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span id="autosave-hint" class="admin-saved-hint opacity-0">✓ Saved</span>
            @if($course->exists && $course->exists)
                {{-- One button that saves the whole course at once: every
                     field, the playlist ID and the publish settings. The
                     individual fields still autosave, so this is the
                     explicit "I am done" action rather than the only way
                     to save. --}}
                <button class="rounded-lg bg-[var(--color-gold)] px-4 py-1.5 text-[12px] font-semibold text-[#121212] transition hover:opacity-90"
                        data-action="save-course" title="Save every change on this page">Save course</button>
                <a href="{{ route('courses.show', $course) }}" target="_blank" class="rounded-lg border border-white/10 px-3 py-1.5 text-[12px] text-white/60 transition hover:border-white/25 hover:text-white">View page ↗</a>
            @endif
        </div>
    </div>

    @if($isNew)
        {{-- Creating a course still needs a real form for the file upload. --}}
        <form method="POST" action="{{ route('admin.courses.store') }}" enctype="multipart/form-data" class="admin-panel">
            @csrf
            <div class="admin-panel-head">
                <h2 class="admin-panel-title">Course details</h2>
                <span class="text-[11px] text-white/40">Create the course first, then add modules and videos.</span>
            </div>
            <div class="admin-panel-body">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Title *</label>
                        <input name="title" value="{{ old('title') }}" class="field" required autofocus>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Tagline</label>
                        <input name="tagline" value="{{ old('tagline') }}" class="field" placeholder="Beginner to Advanced Trading Masterclass">
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Badge</label>
                        <input name="badge" value="{{ old('badge') }}" class="field" placeholder="BEGINNER TO ADVANCED">
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Level</label>
                        <input name="level" value="{{ old('level') }}" class="field" placeholder="ADVANCED">
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Duration label</label>
                        <input name="duration_label" value="{{ old('duration_label') }}" class="field" placeholder="10 sessions">
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Price (USD, 0 = free)</label>
                        <input name="price" type="number" step="0.01" min="0" value="{{ old('price', 0) }}" class="field" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Trading type</label>
                        <select name="trading_type" class="field-select">
                            @foreach(['forex','binary','stocks','crypto'] as $t)
                                <option value="{{ $t }}" @selected(old('trading_type') === $t)>{{ ucfirst($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Position</label>
                        <input name="position" type="number" min="0" value="{{ old('position') }}" class="field" placeholder="Last">
                        <p class="mt-1 text-[11px] text-white/35">Leave empty to add it to the end of the list.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Bullets (one per line)</label>
                        <textarea name="bullets" rows="5" class="field">{{ old('bullets') }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Description</label>
                        <textarea name="description" rows="3" class="field">{{ old('description') }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Thumbnail</label>
                        @include('partials.image-upload', [
                            'name' => 'thumbnail',
                            'label' => 'Course thumbnail',
                            'hint' => 'Shown on the course card and at the top of the course page.',
                            'src' => null,
                        ])
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-white/50">Status</label>
                        <select name="status" class="field-select">
                            @foreach(['draft' => 'Draft', 'published' => 'Published', 'coming_soon' => 'Coming soon'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('status', 'published') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-white/35">
                            A published course appears in Courses &amp; Services. A draft stays hidden.
                        </p>
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured'))>
                            <span>
                                Featured on home page
                                <span class="mt-0.5 block text-[11px] text-white/35">Puts this course first in the home page row.</span>
                            </span>
                        </label>
                    </div>
                </div>
                <div class="mt-6 flex items-center justify-end gap-3">
                    <a href="{{ route('admin.courses.index') }}" class="btn-ghost !px-5 !py-2.5 text-xs">Cancel</a>
                    <button class="btn-gold !px-6 !py-2.5 text-xs">Create course</button>
                </div>
            </div>
        </form>
    @else
        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_320px]">

            {{-- Left: details + curriculum --}}
            <div class="min-w-0 space-y-5">

                {{-- Course details (autosaved) --}}
                <section class="admin-panel">
                    <div class="admin-panel-head">
                        <h2 class="admin-panel-title">Course details</h2>
                        <span class="text-[11px] text-white/35">Changes save automatically</span>
                    </div>
                    <div class="admin-panel-body grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Title</label>
                            <input data-course-field="title" value="{{ $course->title }}" class="field">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Tagline</label>
                            <input data-course-field="tagline" value="{{ $course->tagline }}" class="field" placeholder="Beginner to Advanced Trading Masterclass">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Badge</label>
                            <input data-course-field="badge" value="{{ $course->badge }}" class="field" placeholder="BEGINNER TO ADVANCED">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Level</label>
                            <input data-course-field="level" value="{{ $course->level }}" class="field" placeholder="ADVANCED">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Duration label</label>
                            <input data-course-field="duration_label" value="{{ $course->duration_label }}" class="field" placeholder="10 sessions">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Price (USD, 0 = free)</label>
                            <input data-course-field="price" type="number" step="0.01" min="0" value="{{ $course->price }}" class="field">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Trading type</label>
                            <select data-course-field="trading_type" class="field-select">
                                @foreach(['forex','binary','stocks','crypto'] as $t)
                                    <option value="{{ $t }}" @selected($course->trading_type === $t)>{{ ucfirst($t) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Position</label>
                            <input data-course-field="position" type="number" min="0" value="{{ $course->position }}" class="field">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Bullets (one per line)</label>
                            <textarea data-course-field="bullets" rows="5" class="field">{{ is_array($course->bullets) ? implode("\n", $course->bullets) : '' }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Description</label>
                            <textarea data-course-field="description" rows="3" class="field">{{ $course->description }}</textarea>
                        </div>
                    </div>
                </section>

                {{-- Playlist import --}}
                <section class="admin-panel">
                    <div class="admin-panel-head">
                        <h2 class="admin-panel-title">Import from a YouTube playlist</h2>
                        <span class="text-[11px] text-white/35">Every video becomes a lesson</span>
                    </div>
                    <div class="admin-panel-body">
                        <div class="flex flex-wrap gap-2">
                            <input id="playlist-input" class="field !w-auto !flex-1 !py-2 text-xs"
                                   value="{{ $course->playlist_id }}" placeholder="https://www.youtube.com/playlist?list=PL…">
                            <button class="btn-gold !px-5 !py-2 text-xs" data-action="sync-playlist">Import playlist</button>
                        </div>
                        <p id="playlist-status" class="mt-2 text-[11px] text-white/40">
                            Paste an Unlisted or Public playlist link. Needs a YouTube Data API key in Settings; without one the public feed is used (about 15 most recent videos).
                        </p>
                    </div>
                </section>

                {{-- Curriculum --}}
                <section class="admin-panel">
                    <div class="admin-panel-head">
                        <h2 class="admin-panel-title">Curriculum</h2>
                        <span class="text-[11px] text-white/40">
                            <span id="curriculum-lesson-count">{{ $totalLessons }}</span> lessons ·
                            <span id="curriculum-video-count">{{ $totalVideos }}</span> with video
                        </span>
                    </div>
                    <div class="admin-panel-body space-y-4">
                        <div id="curriculum" class="space-y-3"></div>

                        <div class="flex flex-wrap items-center gap-2 border-t border-white/[0.07] pt-4">
                            <input id="new-module-title" class="field !w-auto !flex-1 !py-2 text-xs" placeholder="New module title">
                            <input id="new-module-days" class="field !w-32 !py-2 text-xs" placeholder="Days 1–9">
                            <button class="btn-gold !px-5 !py-2 text-xs" data-action="add-module">+ Add module</button>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Right: publish + media --}}
            <div class="space-y-5">
                <section class="admin-panel">
                    <div class="admin-panel-head"><h2 class="admin-panel-title">Publish</h2></div>
                    <div class="admin-panel-body space-y-3">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Status</label>
                            <select data-course-field="status" class="field-select">
                                @foreach(['draft' => 'Draft', 'published' => 'Published', 'coming_soon' => 'Coming soon'] as $v => $l)
                                    <option value="{{ $v }}" @selected($course->status === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" data-course-field="is_featured" value="1" @checked($course->is_featured) class="accent-[var(--color-gold)]">
                            Featured on home page
                        </label>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-white/50">Slug</label>
                            <input data-course-field="slug" value="{{ $course->slug }}" class="field">
                        </div>
                    </div>
                </section>

                <section class="admin-panel">
                    <div class="admin-panel-head"><h2 class="admin-panel-title">Thumbnail</h2></div>
                    <div class="admin-panel-body">
                        {{-- The thumbnail is uploaded on its own as soon as it is picked, so it
                             does not have to wait for the rest of the course to be saved. The
                             editor script posts it to the course API. --}}
                        @php
                            $thumb = $course->thumbnail ? uploaded_image($course->thumbnail) : null;
                        @endphp
                        @include('partials.image-upload', [
                            'name' => 'thumbnail',
                            'label' => 'Course thumbnail',
                            'hint' => 'Shown on the course card and at the top of the course page.',
                            'src' => $thumb,
                            'data-course-field' => 'thumbnail',
                        ])
                        <p class="mt-2 text-[11px] text-white/35">
                            Picking a file uploads it straight away. Every upload is stored as AVIF, with a WebP and a JPG copy for older browsers.
                        </p>
                    </div>
                </section>

                <section class="admin-panel">
                    <div class="admin-panel-head"><h2 class="admin-panel-title">Danger zone</h2></div>
                    <div class="admin-panel-body">
                        <form method="POST" action="{{ route('admin.courses.destroy', $course) }}"
                              onsubmit="return confirm('Delete this course and all its lessons?')">
                            @csrf @method('DELETE')
                            <button class="w-full rounded-lg border border-red-500/25 px-4 py-2 text-xs text-red-300/80 transition hover:bg-red-500/10 hover:text-red-300">
                                Delete course
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/course-editor.js') }}"></script>
@endpush
