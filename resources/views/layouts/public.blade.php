<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? setting('brand.name', config('app.name')) }}</title>
    <meta name="description" content="{{ $metaDescription ?? setting('footer.about', '') }}">
    <meta property="og:title" content="{{ $title ?? setting('brand.name') }}">
    <meta property="og:description" content="{{ $metaDescription ?? setting('footer.about', '') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="canonical" href="{{ url()->current() }}">

    <link rel="icon" href="/images/brand/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="/images/brand/logo-mark.jpg">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="/poppins.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('head')
</head>
<body class="bg-black text-white antialiased">
    @include('partials.header')

    <main>
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.chat-widget')

    @stack('scripts')
</body>
</html>
