<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Lesson' }} — {{ setting('brand.name') }}</title>
    <link rel="stylesheet" href="/poppins.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-[#080808] text-white">
    @include('partials.header')

    {{-- Lesson pages use a wider container than the rest of the app: the
         video is the focus, so the app's 240px nav rail is dropped and the
         player gets the full width of the viewport. --}}
    <div class="mx-auto w-full max-w-[1500px] px-4 py-6 sm:px-6">
        @yield('content')
    </div>

    @include('partials.chat-widget')
    @stack('scripts')
</body>
</html>
