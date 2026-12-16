<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin' }} — {{ setting('brand.name', 'Admin') }}</title>
    <link rel="stylesheet" href="/poppins.css">
    @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="admin-shell min-h-screen">
    <div class="flex min-h-screen">

        {{-- Desktop sidebar --}}
        <aside class="admin-sidebar hidden w-[248px] shrink-0 border-r border-white/[0.07] bg-black lg:block">
            <div class="sticky top-0 flex h-screen flex-col">
                <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-white/[0.07] px-5">
                    @if($logo = setting('brand.logo'))
                        <img src="{{ $logo }}" alt="" aria-hidden="true" class="h-8 w-8 shrink-0 rounded-lg object-cover ring-1 ring-white/10"
                             onerror="this.style.display='none'; this.nextElementSibling && (this.nextElementSibling.style.display='inline');">
                    @endif
                    <span class="truncate text-[13px] font-extrabold leading-none text-white">{{ setting('brand.name', 'Trust Income Idea') }}</span>
                    <span class="ml-auto rounded bg-white/[0.07] px-1.5 py-0.5 text-[9px] font-bold tracking-wider text-white/40">ADMIN</span>
                </div>

                {{-- Search: jump straight to a section without hunting the list --}}
                <div class="px-4 pt-4">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-white/30" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                        </svg>
                        <input id="admin-nav-search" type="search" placeholder="Filter menu…"
                               class="w-full rounded-lg border border-white/[0.08] bg-white/[0.03] py-2 pl-8 pr-3 text-[12px] text-white placeholder:text-white/25 focus:border-[var(--color-gold)]/40 focus:outline-none">
                    </div>
                </div>

                <nav id="admin-nav" class="flex-1 overflow-y-auto px-4 pb-6 pt-3">
                    @include('admin.partials.sidebar')
                </nav>

                <div class="shrink-0 border-t border-white/[0.07] p-4">
                    <a href="/" target="_blank" class="admin-nav-link">
                        <span class="admin-nav-icon">↗</span>
                        View live site
                    </a>
                </div>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            {{-- Top bar --}}
            <header class="sticky top-0 z-40 flex h-16 items-center justify-between gap-3 border-b border-white/[0.07] bg-[#0a0a0a]/90 px-4 backdrop-blur md:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button id="admin-menu-toggle" class="rounded-lg border border-white/10 p-2 text-white/70 transition hover:bg-white/5 lg:hidden" aria-label="Toggle admin menu">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-semibold tracking-tight">{{ $title ?? 'Dashboard' }}</h1>
                        @isset($subtitle)
                            <p class="truncate text-[11px] text-white/40">{{ $subtitle }}</p>
                        @endisset
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    @auth
                        <a href="{{ route('admin.dashboard') }}" class="hidden items-center gap-2 rounded-lg border border-white/10 px-3 py-1.5 text-[12px] text-white/60 transition hover:border-white/20 hover:text-white sm:flex">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[var(--color-gold)]/20 text-[10px] font-bold text-[var(--color-gold)]">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            {{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }}
                        </a>
                    @endauth
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="rounded-lg border border-white/10 px-3 py-1.5 text-[12px] text-white/60 transition hover:border-red-500/40 hover:text-red-300">
                            Log out
                        </button>
                    </form>
                </div>
            </header>

            {{-- Mobile drawer --}}
            <div id="admin-mobile-nav" class="hidden border-b border-white/[0.07] bg-black lg:hidden">
                <div class="max-h-[70vh] overflow-y-auto px-4 py-3">
                    @include('admin.partials.sidebar')
                </div>
            </div>

            <main class="p-4 md:p-6">
                @if(session('status'))
                    <div class="admin-flash border-emerald-500/30 bg-emerald-500/10 text-emerald-300">
                        <span class="mt-0.5 shrink-0">✓</span><span>{{ session('status') }}</span>
                    </div>
                @endif
                @if(session('error'))
                    <div class="admin-flash border-red-500/30 bg-red-500/10 text-red-300">
                        <span class="mt-0.5 shrink-0">!</span><span>{{ session('error') }}</span>
                    </div>
                @endif
                @if($errors->any())
                    <div class="admin-flash border-red-500/30 bg-red-500/10 text-red-300">
                        <span class="mt-0.5 shrink-0">!</span>
                        <ul class="list-inside list-disc">
                            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')

    {{-- Shell behaviour (drawer + menu filter) on every admin page. --}}
    <script type="module" src="{{ Vite::asset('resources/js/admin-shell.js') }}"></script>
</body>
</html>
