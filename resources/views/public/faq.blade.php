@extends('layouts.public', ['title' => 'FAQ — '.setting('brand.name'), 'metaDescription' => 'Frequently asked questions about our courses and support.'])

@section('content')
<section class="border-b border-white/10 bg-gradient-to-b from-[#0a0a0a] to-black section-pad">
    <div class="container-site text-center">
        <p class="eyebrow">Questions</p>
        <h1 class="mt-3 text-[2.5rem] font-bold leading-[1.2] sm:text-[3.25rem]">Frequently Asked <span class="text-gold-gradient">Questions</span></h1>
    </div>
</section>

<section class="section-pad">
    <div class="container-site max-w-3xl space-y-2" x-data="{ open: 0 }">
        @foreach($faqs as $i => $faq)
            <div class="overflow-hidden rounded-xl border border-white/10">
                <button @click="open = open === {{ $i }} ? null : {{ $i }}" class="flex w-full items-center justify-between gap-4 bg-white/[0.03] px-5 py-4 text-left text-sm font-medium">
                    <span>{{ $faq->question }}</span>
                    <span class="text-[var(--color-gold)] transition-transform" :class="open === {{ $i }} ? 'rotate-45' : ''">+</span>
                </button>
                <div x-show="open === {{ $i }}" x-collapse>
                    <p class="copy-muted px-5 pb-4">{{ $faq->answer }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="container-site mt-12 max-w-3xl text-center">
        <p class="copy-muted">Still have questions?</p>
        <a href="{{ route('contact') }}" class="btn-gold mt-4">Contact us →</a>
    </div>
</section>
@endsection
