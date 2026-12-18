@extends('layouts.public', ['title' => 'Student Reviews — '.setting('brand.name'), 'metaDescription' => 'Real reviews from real students.'])

@section('content')
<section class="border-b border-white/10 bg-gradient-to-b from-[#0a0a0a] to-black section-pad">
    <div class="container-site text-center">
        <p class="eyebrow">Testimonials</p>
        <h1 class="mt-3 text-[2.5rem] font-bold leading-[1.2] sm:text-[3.25rem]">Student <span class="text-gold-gradient">Reviews</span></h1>
        <p class="mx-auto mt-3 max-w-lg copy-muted">Every review here is from a real student.</p>
    </div>
</section>

<section class="section-pad">
    <div class="container-site grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse($testimonials as $t)
            <figure class="card-dark p-6">
                <div class="mb-3 flex gap-0.5 text-[var(--color-gold)]">
                    @for($i = 0; $i < $t->rating; $i++)<span>★</span>@endfor
                </div>
                <blockquote class="copy">“{{ $t->quote }}”</blockquote>
                <figcaption class="mt-4 flex items-center gap-3">
                    @if($t->photo)
                        @php($avatar = uploaded_image($t->photo))
                        @include('partials.picture', [
                            'src' => $avatar['src'],
                            'base' => $avatar['base'],
                            'variants' => $avatar['variants'],
                            'alt' => $t->name,
                            'class' => 'h-9 w-9 rounded-full object-cover',
                            'sizes' => '36px',
                        ])
                    @else
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[var(--color-gold)]/20 text-xs font-bold text-[var(--color-gold)]">{{ strtoupper(substr($t->name, 0, 1)) }}</span>
                    @endif
                    <div>
                        <p class="text-sm font-semibold">{{ $t->name }}</p>
                        <p class="text-[11px] text-white/40">{{ $t->course }}</p>
                    </div>
                </figcaption>
            </figure>
        @empty
            <p class="text-sm text-white/40">Reviews coming soon.</p>
        @endforelse
    </div>
</section>
@endsection
