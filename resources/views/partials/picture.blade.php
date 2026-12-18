{{--
    A picture that serves the smallest file the browser can use.

    The images the site draws are much smaller on screen than the file that
    is stored: the header mark is 48 pixels across, and the course cards
    are about 380 pixels wide. Serving the full-size file made every page
    download far more than it needed to.

    The <picture> element offers the modern formats first and the original
    file last, so a browser that does not understand WebP still gets an
    image. The "sizes" attribute tells the browser which file it needs
    before it has downloaded anything.

    Usage:
        @include('partials.picture', [
            'src' => '/images/videos/forex-beginner-30min.jpg',
            'webp' => '/images/videos/forex-beginner-30min-960.webp',
            'webpSmall' => '/images/videos/forex-beginner-30min-480.webp',
            'alt' => $course->title,
            'sizes' => '(min-width: 768px) 33vw, 100vw',
            'class' => 'h-full w-full object-cover',
            'loading' => 'lazy',
        ])
--}}
@php
    $loading = $loading ?? 'lazy';
    $decoding = $decoding ?? 'async';
    $sizes = $sizes ?? '100vw';
@endphp
<picture>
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
         @foreach(($attributes ?? []) as $name => $value)
             {{ $name }}="{{ $value }}"
         @endforeach>
</picture>
