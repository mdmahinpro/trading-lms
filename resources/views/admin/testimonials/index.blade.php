@extends('layouts.admin', ['title' => 'Testimonials'])

@section('content')
<div class="mb-5 flex items-center justify-between">
    <p class="text-sm text-white/50">Only publish <b>real</b> student testimonials.</p>
    <a href="{{ route('admin.testimonials.create') }}" class="btn-gold !px-4 !py-2 text-xs">+ New testimonial</a>
</div>

<div class="grid gap-3 md:grid-cols-2">
    @forelse($testimonials as $t)
        <div class="rounded-xl border border-white/10 bg-[#111] p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    @if($t->photo)
                        @php($avatar = uploaded_image($t->photo))
                        @include('partials.picture', [
                            'src' => $avatar['src'],
                            'base' => $avatar['base'],
                            'variants' => $avatar['variants'],
                            'alt' => $t->name,
                            'class' => 'h-10 w-10 rounded-full object-cover',
                            'sizes' => '40px',
                        ])
                    @else
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[var(--color-gold)]/20 text-sm font-bold text-[var(--color-gold)]">{{ strtoupper(substr($t->name, 0, 1)) }}</span>
                    @endif
                    <div>
                        <p class="font-medium">{{ $t->name }}</p>
                        <p class="text-xs text-white/40">{{ $t->course }} · {{ strtoupper($t->language) }}</p>
                    </div>
                </div>
                <span class="rounded px-2 py-0.5 text-[10px] {{ $t->published ? 'bg-emerald-500/15 text-emerald-300' : 'bg-white/10 text-white/50' }}">{{ $t->published ? 'Published' : 'Hidden' }}</span>
            </div>
            <p class="mt-3 text-sm text-white/70">“{{ $t->quote }}”</p>
            <div class="mt-3 flex gap-2">
                <a href="{{ route('admin.testimonials.edit', $t) }}" class="rounded bg-white/5 px-3 py-1 text-xs text-white/60 hover:text-white">Edit</a>
                <form method="POST" action="{{ route('admin.testimonials.destroy', $t) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')
                    <button class="rounded bg-red-500/15 px-3 py-1 text-xs text-red-300">Delete</button>
                </form>
            </div>
        </div>
    @empty
        <p class="text-sm text-white/40">No testimonials yet.</p>
    @endforelse
</div>
@endsection
