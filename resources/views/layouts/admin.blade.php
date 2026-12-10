<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin' }} — {{ setting('brand.name', 'Admin') }}</title>
    <link rel="stylesheet" href="/poppins.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-[#0a0a0a] text-white">
    <div class="flex min-h-screen">
        <aside class="hidden w-64 shrink-0 border-r border-white/10 bg-black md:block">
            <div class="flex h-16 items-center gap-2 border-b border-white/10 px-5">
                <span class="text-gold-gradient font-extrabold">{{ setting('brand.logo_text', 'Trading Path') }}</span>
                <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px]">ADMIN</span>
            </div>
            @include('admin.partials.sidebar')
        </aside>

        <div class="min-w-0 flex-1">
            <header class="flex h-16 items-center justify-between border-b border-white/10 px-4 md:px-6">
                <div class="flex items-center gap-3">
                    <button class="md:hidden" onclick="document.getElementById('admin-mobile-nav').classList.toggle('hidden')" aria-label="Toggle admin menu">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="text-sm font-semibold">{{ $title ?? 'Dashboard' }}</h1>
                </div>
                <div class="flex items-center gap-4 text-sm">
                    <a href="/" target="_blank" class="text-white/60 hover:text-white">View site ↗</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="text-white/60 hover:text-red-400">Log out</button>
                    </form>
                </div>
            </header>
            <div id="admin-mobile-nav" class="hidden border-b border-white/10 bg-black md:hidden">
                @include('admin.partials.sidebar')
            </div>
            <div class="p-6">
                @if(session('status'))
                    <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
                @endif
                @if(session('error'))
                    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                        <ul class="list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
