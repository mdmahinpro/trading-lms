@extends('layouts.admin', ['title' => $course->exists ? 'Edit course' : 'New course'])

@section('content')
@php($isNew = ! $course->exists)
<form method="POST" action="{{ $isNew ? route('admin.courses.store') : route('admin.courses.update', $course) }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @if(! $isNew) @method('PUT') @endif

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Main details --}}
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-xl border border-white/10 bg-[#111] p-5">
                <h2 class="mb-4 text-sm font-semibold">Course details</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs text-white/50">Title *</label>
                        <input name="title" value="{{ old('title', $course->title) }}" class="field" required>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs text-white/50">Tagline</label>
                        <input name="tagline" value="{{ old('tagline', $course->tagline) }}" class="field" placeholder="Beginner to Advanced Trading Masterclass">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Badge</label>
                        <input name="badge" value="{{ old('badge', $course->badge) }}" class="field" placeholder="BEGINNER TO ADVANCED">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Level</label>
                        <input name="level" value="{{ old('level', $course->level) }}" class="field" placeholder="ADVANCED">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Duration label</label>
                        <input name="duration_label" value="{{ old('duration_label', $course->duration_label) }}" class="field" placeholder="10 sessions">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Price (USD, 0 = free)</label>
                        <input name="price" type="number" step="0.01" min="0" value="{{ old('price', $course->price ?? 0) }}" class="field" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Trading type</label>
                        <select name="trading_type" class="field">
                            @foreach(['forex','binary','stocks','crypto'] as $t)
                                <option value="{{ $t }}" @selected(old('trading_type', $course->trading_type) === $t)>{{ ucfirst($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Position (lower = earlier)</label>
                        <input name="position" type="number" min="0" value="{{ old('position', $course->position ?? 0) }}" class="field">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs text-white/50">Bullets (one per line)</label>
                        <textarea name="bullets" rows="6" class="field">{{ old('bullets', is_array($course->bullets) ? implode("\n", $course->bullets) : '') }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs text-white/50">Description</label>
                        <textarea name="description" rows="3" class="field">{{ old('description', $course->description) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Side --}}
        <div class="space-y-4">
            <div class="rounded-xl border border-white/10 bg-[#111] p-5">
                <h2 class="mb-4 text-sm font-semibold">Publish</h2>
                <label class="mb-1 block text-xs text-white/50">Status</label>
                <select name="status" class="field">
                    @foreach(['draft' => 'Draft', 'published' => 'Published', 'coming_soon' => 'Coming soon'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('status', $course->status) === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                <label class="mt-3 flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $course->is_featured))>
                    Featured on home page
                </label>
                <button class="btn-gold mt-4 w-full !py-2.5 text-xs">{{ $isNew ? 'Create course' : 'Save changes' }}</button>
            </div>

            <div class="rounded-xl border border-white/10 bg-[#111] p-5">
                <h2 class="mb-4 text-sm font-semibold">Media & playlist</h2>
                <label class="mb-1 block text-xs text-white/50">Thumbnail</label>
                <input type="file" name="thumbnail" accept="image/*" class="field !py-2 text-xs">
                @if($course->thumbnail)
                    <img src="{{ asset('storage/'.$course->thumbnail) }}" class="mt-2 h-20 rounded-lg object-cover">
                @endif
                <label class="mb-1 mt-3 block text-xs text-white/50">Slug</label>
                <input name="slug" value="{{ old('slug', $course->slug) }}" class="field" placeholder="auto from title">
                <label class="mb-1 mt-3 block text-xs text-white/50">YouTube unlisted playlist link or ID</label>
                <input name="playlist_id" value="{{ old('playlist_id', $course->playlist_id) }}" class="field" placeholder="https://youtube.com/playlist?list=PL… or PL…">
                <p class="mt-1 text-[11px] text-white/30">Paste the full playlist link. Then use <b>Import playlist</b> below — every video becomes a lesson.</p>
            </div>
        </div>
    </div>
</form>

@unless($isNew)
    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="rounded-xl border border-white/10 bg-[#111] p-5">
                <div class="mb-4 rounded-lg border border-[var(--color-gold)]/30 bg-[var(--color-gold)]/5 p-4">
                    <h3 class="text-sm font-semibold text-[var(--color-gold)]">Import playlist → lessons</h3>
                    <p class="mt-1 text-[11px] text-white/50">Paste a YouTube playlist link. Every video is created/updated as a lesson automatically — no video IDs to copy by hand.</p>
                    <form method="POST" action="{{ route('admin.courses.sync-youtube', $course) }}" class="mt-3 flex flex-wrap gap-2">
                        @csrf
                        <input name="playlist" value="{{ $course->playlist_id }}" class="field !flex-1 !py-2 text-xs" placeholder="https://www.youtube.com/playlist?list=PL…">
                        <button class="btn-gold !px-4 !py-2 text-xs">Import playlist</button>
                    </form>
                    <p class="mt-2 text-[10px] text-white/30">Requires a YouTube Data API key (Admin → Settings → youtube_api_key). Playlist must be Unlisted and belong to the key's channel.</p>
                </div>

                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-sm font-semibold">Curriculum</h2>
                    <span class="text-[11px] text-white/40">{{ $course->modules->sum(fn ($m) => $m->lessons->count()) }} lessons</span>
                </div>

                @forelse($course->modules as $module)
                    <div class="mb-4 rounded-lg border border-white/10 bg-black/30 p-4">
                        <form method="POST" action="{{ route('admin.modules.update', $module) }}" class="flex flex-wrap items-end gap-2">@csrf @method('PUT')
                            <div class="flex-1">
                                <input name="title" value="{{ $module->title }}" class="field !py-2" required>
                            </div>
                            <input name="day_range" value="{{ $module->day_range }}" class="field !w-32 !py-2" placeholder="Days 1–9">
                            <button class="rounded bg-white/10 px-3 py-2 text-xs">Save</button>
                        </form>

                        <ul class="mt-3 space-y-2">
                            @foreach($module->lessons as $lesson)
                                <li class="rounded-md bg-white/5 px-3 py-2">
                                    <form method="POST" action="{{ route('admin.lessons.update', $lesson) }}" class="flex flex-wrap items-center gap-2">@csrf @method('PUT')
                                        <span class="w-5 text-center text-xs text-white/40">{{ $lesson->position }}</span>
                                        <input name="title" value="{{ $lesson->title }}" class="field !flex-1 !py-1.5 text-xs" required>
                                        <input name="youtube_video_id" value="{{ $lesson->youtube_video_id }}" class="field !w-60 !py-1.5 text-xs" placeholder="video ID or paste a link → Save">
                                        <input name="duration_seconds" value="{{ $lesson->duration_seconds }}" class="field !w-20 !py-1.5 text-xs" placeholder="secs">
                                        <label class="flex items-center gap-1 text-[11px] text-white/60">
                                            <input type="hidden" name="published" value="0">
                                            <input type="checkbox" name="published" value="1" @checked($lesson->published)> Live
                                        </label>
                                        <button class="rounded bg-white/10 px-2 py-1 text-[11px]">Save</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.lessons.quick-update', $lesson) }}" class="mt-1 flex gap-2">@csrf
                                        <input name="input" class="field !flex-1 !py-1 !text-[11px]" placeholder="Paste a YouTube link here → one-click save" autocomplete="off">
                                        <button class="rounded bg-[var(--color-gold)] px-2 py-1 text-[11px] font-semibold text-[#121212]">Save ID</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.lessons.destroy', $lesson) }}" class="mt-1 text-right" onsubmit="return confirm('Delete lesson?')">@csrf @method('DELETE')
                                        <button class="text-[11px] text-red-400/70 hover:text-red-400">Delete</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>

                        <form method="POST" action="{{ route('admin.lessons.quick', $module) }}" class="mt-2 flex flex-wrap gap-2 border-t border-white/10 pt-3">@csrf
                            <input name="title" class="field !flex-1 !py-1.5 text-xs" placeholder="Lesson title (blank = from YouTube)">
                            <input name="input" class="field !w-72 !py-1.5 text-xs" placeholder="Paste a YouTube link → one-click save" required autocomplete="off">
                            <button class="rounded bg-[var(--color-gold)] px-3 py-1.5 text-[11px] font-semibold text-[#121212]">Save ID + Add</button>
                        </form>

                        <form method="POST" action="{{ route('admin.modules.destroy', $module) }}" class="mt-2 text-right" onsubmit="return confirm('Delete module and its lessons?')">@csrf @method('DELETE')
                            <button class="text-[11px] text-red-400/70 hover:text-red-400">Delete module</button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-white/40">No modules yet — add one or sync from a playlist.</p>
                @endforelse

                <form method="POST" action="{{ route('admin.modules.store', $course) }}" class="mt-4 flex flex-wrap gap-2 border-t border-white/10 pt-4">@csrf
                    <input name="title" class="field !flex-1 !py-2" placeholder="Module title" required>
                    <input name="day_range" class="field !w-32 !py-2" placeholder="Days 1–9">
                    <button class="btn-gold !px-4 !py-2 text-xs">+ Add module</button>
                </form>
            </div>
        </div>
    </div>
@endunless
@endsection
