@extends('layouts.admin', ['title' => $faq->exists ? 'Edit FAQ' : 'New FAQ'])

@section('content')
<form method="POST" action="{{ $faq->exists ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" class="max-w-2xl space-y-4">
    @csrf
    @if($faq->exists) @method('PUT') @endif

    <div class="space-y-4 rounded-xl border border-white/10 bg-[#111] p-5">
        <div>
            <label class="mb-1 block text-xs text-white/50">Question *</label>
            <input name="question" value="{{ old('question', $faq->question) }}" class="field" required>
        </div>
        <div>
            <label class="mb-1 block text-xs text-white/50">Answer *</label>
            <textarea name="answer" rows="5" class="field" required>{{ old('answer', $faq->answer) }}</textarea>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs text-white/50">Position</label>
                <input name="position" type="number" min="0" value="{{ old('position', $faq->position ?? 0) }}" class="field">
            </div>
            <label class="flex items-end gap-2 pb-3 text-sm">
                <input type="hidden" name="published" value="0">
                <input type="checkbox" name="published" value="1" @checked(old('published', $faq->published))>
                Published
            </label>
        </div>
    </div>

    <div class="flex gap-2">
        <button class="btn-gold !px-5 !py-2.5 text-xs">Save</button>
        <a href="{{ route('admin.faqs.index') }}" class="btn-ghost !px-5 !py-2.5 text-xs">Cancel</a>
    </div>
</form>
@endsection
