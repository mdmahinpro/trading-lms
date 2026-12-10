<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'My Courses' }} — {{ setting('brand.name') }}</title>
    <link rel="stylesheet" href="/poppins.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-[#080808] text-white">
    @include('partials.header')

    <div class="container-site grid gap-6 py-8 lg:grid-cols-[240px_1fr]">
        <aside class="card-dark h-fit p-4 lg:sticky lg:top-24">
            @include('app.partials.nav')
        </aside>
        <section class="min-w-0">
            @yield('content')
        </section>
    </div>

    @include('partials.chat-widget')
    @stack('scripts')
</body>
</html>
