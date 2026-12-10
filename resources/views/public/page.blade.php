@extends('layouts.public', ['title' => $page->title.' — '.setting('brand.name'), 'metaDescription' => $page->meta_description])

@section('content')
<section class="border-b border-white/10 bg-gradient-to-b from-[#0a0a0a] to-black py-14">
    <div class="container-site">
        <h1 class="text-3xl font-extrabold sm:text-4xl">{{ $page->title }}</h1>
    </div>
</section>

<section class="py-12">
    <div class="container-site max-w-3xl">
        <div class="prose-invert space-y-4 text-sm leading-relaxed text-white/70 [&_h3]:mt-6 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-white [&_p]:leading-relaxed">
            {!! $page->body !!}
        </div>
    </div>
</section>
@endsection
