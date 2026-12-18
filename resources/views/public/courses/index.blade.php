@extends('layouts.public', ['title' => 'Courses & Services — '.setting('brand.name'), 'metaDescription' => 'Browse our forex trading courses and services.'])

@section('content')
<section class="border-b border-white/10 bg-gradient-to-b from-[#0a0a0a] to-black section-pad">
    <div class="container-site text-center">
        <p class="eyebrow">Our Programs</p>
        <h1 class="mt-3 text-[2.5rem] font-bold leading-[1.2] sm:text-[3.25rem]">Courses <span class="text-gold-gradient">& Services</span></h1>
        <p class="mx-auto mt-4 max-w-xl copy-muted">Start with the free program, then advance your skills with structured professional training.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container-site grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach($courses as $course)
            <article class="card-dark group relative flex flex-col overflow-hidden p-6 transition hover:border-[var(--color-gold)]/30 hover:shadow-[var(--shadow-gold-sm)]">
                @if($course->isFree())
                    <span class="absolute right-4 top-4 rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-[10px] font-bold uppercase text-emerald-300">Free</span>
                @endif
                @if($course->status === 'coming_soon')
                    <span class="absolute right-4 top-4 rounded-full bg-sky-500/15 px-2.5 py-0.5 text-[10px] font-bold uppercase text-sky-300">Coming soon</span>
                @endif

                <p class="eyebrow">{{ $course->badge }}</p>
                <h2 class="mt-2 text-xl font-bold">{{ $course->title }}</h2>
                <p class="mt-1 copy-muted">{{ $course->tagline }}</p>

                <ul class="mt-4 space-y-2 copy-muted">
                    {{-- Blade cannot parse a null-coalescing operator inside a
                         directive argument, so the list is prepared first. --}}
                    @php
                        $bullets = array_slice($course->bullets ?? [], 0, 5);
                    @endphp
                    @foreach($bullets as $b)
                        <li class="flex items-start gap-2"><span class="mt-0.5 text-[var(--color-gold)]">✓</span>{{ $b }}</li>
                    @endforeach
                </ul>

                <div class="mt-auto pt-5">
                    <div class="flex items-center justify-between border-t border-white/10 pt-4">
                        <div>
                            <p class="text-[10px] uppercase text-white/40">Price</p>
                            <p class="text-lg font-bold {{ $course->isFree() ? 'text-emerald-300' : 'text-white' }}">{{ $course->priceLabel() }}</p>
                        </div>
                        <a href="{{ route('courses.show', $course) }}" class="btn-gold !px-4 !py-2 text-xs">View details →</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endsection
