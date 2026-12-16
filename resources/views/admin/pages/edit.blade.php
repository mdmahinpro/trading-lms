@extends('layouts.admin', ['title' => 'Edit page: '.$page->title])

@section('content')
{{-- Switch between the content pages without going back to the menu. --}}
@php($allPages = \App\Models\Page::orderBy('id')->get())
<div class="mb-4 flex flex-wrap gap-2">
    @foreach($allPages as $item)
        <a href="{{ route('admin.pages.edit', $item) }}"
           class="rounded-lg border px-3 py-1.5 text-xs {{ $item->key === $page->key
                ? 'border-[var(--color-gold)] bg-[var(--color-gold)]/10 text-[var(--color-gold)]'
                : 'border-white/10 bg-white/5 text-white/60 hover:text-white' }}">
            {{ $item->title }}
        </a>
    @endforeach
</div>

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
