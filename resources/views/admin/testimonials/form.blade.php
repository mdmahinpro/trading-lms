@extends('layouts.admin', ['title' => $testimonial->exists ? 'Edit testimonial' : 'New testimonial'])

@section('content')
<form method="POST" action="{{ $testimonial->exists ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" enctype="multipart/form-data" class="max-w-2xl space-y-4">
    @csrf
    @if($testimonial->exists) @method('PUT') @endif

    <div class="grid gap-4 rounded-xl border border-white/10 bg-[#111] p-5 sm:grid-cols-2">
        <div>
            <label class="mb-1 block text-xs text-white/50">Name *</label>
            <input name="name" value="{{ old('name', $testimonial->name) }}" class="field" required>
        </div>
        <div>
            <label class="mb-1 block text-xs text-white/50">Course</label>
            <input name="course" value="{{ old('course', $testimonial->course) }}" class="field">
        </div>
        <div class="sm:col-span-2">
            <label class="mb-1 block text-xs text-white/50">Quote *</label>
            <textarea name="quote" rows="4" class="field" required>{{ old('quote', $testimonial->quote) }}</textarea>
        </div>
        <div>
            <label class="mb-1 block text-xs text-white/50">Rating</label>
            <select name="rating" class="field-select">
                @for($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" @selected(old('rating', $testimonial->rating) == $i)>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>
                @endfor
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs text-white/50">Language</label>
            <select name="language" class="field-select">
                <option value="en" @selected(old('language', $testimonial->language) === 'en')>English</option>
                <option value="bn" @selected(old('language', $testimonial->language) === 'bn')>Bangla</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs text-white/50">Position</label>
            <input name="position" type="number" min="0" value="{{ old('position', $testimonial->position ?? 0) }}" class="field">
        </div>
        <div class="sm:col-span-2">
            <label class="mb-1 block text-xs text-white/50">Photo</label>
            @include('partials.image-upload', [
                'name' => 'photo',
                'label' => 'Testimonial photo',
                'hint' => 'Shown next to the review. A square picture works best.',
                'src' => (old('photo') ?? ($testimonial->photo ?? null)) ? uploaded_image(old('photo') ?? $testimonial->photo) : null,
            ])
        </div>
        <label class="flex items-center gap-2 text-sm sm:col-span-2">
            <input type="hidden" name="published" value="0">
            <input type="checkbox" name="published" value="1" @checked(old('published', $testimonial->published))>
            Published
        </label>
    </div>

    <div class="flex gap-2">
        <button class="btn-gold !px-5 !py-2.5 text-xs">Save</button>
        <a href="{{ route('admin.testimonials.index') }}" class="btn-ghost !px-5 !py-2.5 text-xs">Cancel</a>
    </div>
</form>
@endsection
