@extends('layouts.admin', ['title' => 'Edit page: '.$page->title])

@section('content')
<form method="POST" action="{{ route('admin.pages.update', $page) }}" class="max-w-3xl space-y-4">@csrf @method('PUT')
    <div class="space-y-4 rounded-xl border border-white/10 bg-[#111] p-5">
        <div>
            <label class="mb-1 block text-xs text-white/50">Title</label>
            <input name="title" value="{{ old('title', $page->title) }}" class="field" required>
        </div>
        <div>
            <label class="mb-1 block text-xs text-white/50">Meta description</label>
            <input name="meta_description" value="{{ old('meta_description', $page->meta_description) }}" class="field">
        </div>
        <div>
            <label class="mb-1 block text-xs text-white/50">Body (basic HTML allowed)</label>
            <textarea name="body" rows="16" class="field font-mono text-xs">{{ old('body', $page->body) }}</textarea>
        </div>
    </div>
    <button class="btn-gold !px-5 !py-2.5 text-xs">Save page</button>
</form>
@endsection
