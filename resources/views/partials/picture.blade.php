{{--
    A picture that serves the smallest file the browser can use.

    Every image the owner uploads is stored three times: as AVIF, as WebP
    and as JPEG, all with the same base name. This partial points a
    browser at the AVIF first, the WebP second and the JPEG last, so the
    browser downloads the smallest file it can display and still gets an
    image on a browser that understands none of the modern formats.

    The "sizes" attribute tells the browser which file it needs before it
    has downloaded anything, and "loading" keeps an image below the fold
    from slowing down the page it is on.

    Usage for an uploaded image:
        @include('partials.picture', [
            'src' => asset('storage/'.$course->thumbnail),
            'variants' => ['avif', 'webp', 'jpg'],
            'base' => asset('storage/'.Str::beforeLast($course->thumbnail, '.')),
            'alt' => $course->title,
            'class' => 'h-full w-full object-cover',
        ])

    Usage for a static image that only has one file:
        @include('partials.picture', [
            'src' => asset('/images/brand/logo.svg'),
            'alt' => 'Trust Income Idea',
        ])
--}}
@php
    $loading = $loading ?? 'lazy';
    $decoding = $decoding ?? 'async';
    $sizes = $sizes ?? '100vw';
    $variants = $variants ?? [];
    $base = $base ?? null;

    // The modern formats, in the order a browser should try them.
    $sources = [
        'avif' => 'image/avif',
        'webp' => 'image/webp',
    ];
@endphp
<picture>
    @foreach($sources as $extension => $type)
        @if(in_array($extension, $variants, true) && $base)
            <source type="{{ $type }}" srcset="{{ $base }}.{{ $extension }}">
        @endif
    @endforeach
    @if(!empty($webpSmall))
        <source type="image/webp" media="(max-width: 767px)" srcset="{{ $webpSmall }}">
    @endif
    @if(!empty($webp))
        <source type="image/webp" srcset="{{ $webp }}">
    @endif
    <img src="{{ $src }}"
         alt="{{ $alt ?? '' }}"
         width="{{ $width ?? null }}"
         height="{{ $height ?? null }}"
         sizes="{{ $sizes }}"
         loading="{{ $loading }}"
         decoding="{{ $decoding }}"
         @class($class ?? null)
         @foreach(($attributes ?? []) as $attrName => $attrValue)
             {{ $attrName }}="{{ $attrValue }}"
         @endforeach
    >
</picture>
