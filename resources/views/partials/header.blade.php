@php
    $nav = [
        ['label' => 'Home', 'route' => 'home'],
        ['label' => 'Courses & Services', 'route' => 'courses.index'],
        ['label' => 'Contact Us', 'route' => 'contact'],
    ];
    $user = auth()->user();
@endphp

<header
    x-data="{ open: false, scrolled: false }"
    x-init="window.addEventListener('scroll', () => scrolled = window.scrollY > 10)"
    class="sticky top-0 z-50 border-b transition-colors duration-300"
    :class="scrolled ? 'border-white/10 bg-black/90 backdrop-blur' : 'border-transparent bg-transparent'"
>
    <div class="container-site flex h-[72px] items-center justify-between gap-4">
        {{-- Logo --}}
        <a href="{{ route('home') }}" class="flex items-center gap-2">
            @if($logo = setting('brand.logo'))
                <img src="{{ $logo }}" alt="{{ setting('brand.name') }}" class="h-9 w-auto">
            @else
                <span class="text-lg font-extrabold tracking-tight text-gold-gradient">{{ setting('brand.logo_text', 'Trading Path') }}</span>
            @endif
        </a>

        {{-- Desktop nav --}}
        <nav class="hidden items-center gap-8 lg:flex">
            @foreach($nav as $item)
                <a href="{{ route($item['route']) }}"
                   class="text-sm font-medium transition-colors {{ request()->routeIs($item['route']) ? 'text-[var(--color-gold)]' : 'text-white/80 hover:text-white' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-3 lg:flex">
            @auth
                @if($user->is_admin)
                    <a href="{{ route('admin.dashboard') }}" class="btn-ghost !px-4 !py-2 text-xs">Admin</a>
                @endif
                <a href="{{ route('dashboard') }}" class="btn-ghost !px-4 !py-2 text-xs">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="text-sm text-white/70 hover:text-white">Log in</a>
                <a href="{{ route('register') }}" class="text-sm text-white/70 hover:text-white">Sign up</a>
            @endauth
            <a href="{{ setting('social.telegram_main', '#') }}" target="_blank" rel="noopener" class="btn-gold !px-5 !py-2.5 text-xs">
                Join Now
                <span aria-hidden>➔</span>
            </a>
        </div>

        {{-- Mobile toggle --}}
        <button @click="open = !open" class="lg:hidden" aria-label="Toggle menu">
            <svg x-show="!open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            <svg x-show="open" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    {{-- Mobile drawer --}}
    <div x-show="open" x-cloak x-transition class="border-t border-white/10 bg-black lg:hidden">
        <div class="container-site flex flex-col gap-1 py-4">
            @foreach($nav as $item)
                <a href="{{ route($item['route']) }}" class="rounded-lg px-3 py-3 text-sm {{ request()->routeIs($item['route']) ? 'text-[var(--color-gold)]' : 'text-white/80' }}">{{ $item['label'] }}</a>
            @endforeach
            <div class="my-2 h-px bg-white/10"></div>
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-3 text-sm text-white/80">Dashboard</a>
                @if($user->is_admin)
                    <a href="{{ route('admin.dashboard') }}" class="rounded-lg px-3 py-3 text-sm text-white/80">Admin panel</a>
                @endif
            @else
                <a href="{{ route('login') }}" class="rounded-lg px-3 py-3 text-sm text-white/80">Log in</a>
                <a href="{{ route('register') }}" class="rounded-lg px-3 py-3 text-sm text-white/80">Sign up</a>
            @endauth
            <a href="{{ setting('social.telegram_main', '#') }}" target="_blank" rel="noopener" class="btn-gold mt-2 w-full">Join Now</a>
        </div>
    </div>
</header>
