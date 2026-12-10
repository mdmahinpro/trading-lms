@extends('layouts.admin', ['title' => 'FAQs'])

@section('content')
<div class="mb-5 flex items-center justify-between">
    <p class="text-sm text-white/50">Recommended: include one FAQ stating that no profit is guaranteed.</p>
    <a href="{{ route('admin.faqs.create') }}" class="btn-gold !px-4 !py-2 text-xs">+ New FAQ</a>
</div>

<div class="space-y-2">
    @forelse($faqs as $faq)
        <div class="rounded-xl border border-white/10 bg-[#111] p-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-medium">{{ $faq->question }}</p>
                    <p class="mt-1 text-sm text-white/60">{{ $faq->answer }}</p>
                </div>
                <div class="flex shrink-0 gap-2">
                    <a href="{{ route('admin.faqs.edit', $faq) }}" class="rounded bg-white/5 px-3 py-1 text-xs text-white/60 hover:text-white">Edit</a>
                    <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')
                        <button class="rounded bg-red-500/15 px-3 py-1 text-xs text-red-300">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <p class="text-sm text-white/40">No FAQs yet.</p>
    @endforelse
</div>
@endsection
