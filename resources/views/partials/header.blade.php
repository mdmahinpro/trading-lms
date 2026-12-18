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
    class="sticky top-0 z-50 overflow-x-clip border-b transition-colors duration-300"
    :class="scrolled ? 'border-white/10 bg-black/90 backdrop-blur' : 'border-transparent bg-transparent'"
>
    <div class="flex min-h-[6.9375rem] w-full items-center justify-between gap-4 px-4 lg:mx-4 lg:max-w-[calc(100%-2rem)]">
        {{-- Logo — a square brand mark paired with the wordmark.
             The mark is decorative; the wordmark carries the site name. --}}
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5">
            @if($logo = setting('brand.logo'))
                {{-- The mark is drawn at 48 pixels across, so the small copy is
                     used when it is there. It weighs a fraction of the file the
                     browser used to download for it. --}}
                @if(str_ends_with($logo, '.jpg') || str_ends_with($logo, '.jpeg') || str_ends_with($logo, '.png'))
                    @include('partials.picture', [
                        'src' => $logo,
                        'webp' => preg_replace('/\.(jpe?g|png)$/i', '-192.webp', $logo),
                        'alt' => '',
                        'sizes' => '48px',
                        'class' => 'h-12 w-12 shrink-0 rounded-xl object-cover ring-1 ring-white/15 shadow-[0_0_24px_rgba(255,193,7,0.22)]',
                        'loading' => 'eager',
                        'decoding' => 'sync',
                        'attributes' => ['aria-hidden' => 'true', 'onerror' => "this.style.display='none'; this.nextElementSibling && (this.nextElementSibling.style.display='flex');"],
                    ])
                @else
                    <img src="{{ $logo }}" alt="" aria-hidden="true"
                         class="h-12 w-12 shrink-0 rounded-xl object-cover ring-1 ring-white/15 shadow-[0_0_24px_rgba(255,193,7,0.22)]"
                         width="48" height="48" loading="eager" decoding="sync"
                         onerror="this.style.display='none'; this.nextElementSibling && (this.nextElementSibling.style.display='flex');">
                @endif
                {{-- Fallback mark, shown if the logo image fails to load --}}
                <span class="hidden h-10 w-10 shrink-0 place-items-center rounded-[10px] border border-[var(--color-gold)]/40 bg-black/40 text-[var(--color-gold)]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 17l5-6 4 4 4-6 5 5"/><path d="M3 21h18"/>
                    </svg>
                </span>
            @else
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-[10px] border border-[var(--color-gold)]/40 bg-black/40 text-[var(--color-gold)]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 17l5-6 4 4 4-6 5 5"/><path d="M3 21h18"/>
                    </svg>
                </span>
            @endif
            <span class="flex flex-col leading-none">
                <span class="text-[15px] font-extrabold leading-tight tracking-tight text-white">{{ setting('brand.logo_text') ?: setting('brand.name', 'Trust Income Idea') }}</span>
                <span class="mt-1 text-[9px] font-semibold uppercase tracking-[0.18em] text-[var(--color-gold)]">{{ setting('brand.tagline', 'Professional Forex & Income Education') }}</span>
            </span>
        </a>

        {{-- Desktop nav --}}
        <nav class="hidden items-center gap-8 lg:flex">
            @foreach($nav as $item)
                <a href="{{ route($item['route']) }}"
                   class="text-base font-medium transition-colors {{ request()->routeIs($item['route']) ? 'text-[var(--color-gold)]' : 'text-white/80 hover:text-white' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-3 lg:flex">
            @auth
                @if($user->is_admin)
                    <a href="{{ route('admin.dashboard') }}" class="btn-ghost !px-4 !py-2 text-sm">Admin</a>
                @endif
                <a href="{{ route('dashboard') }}" class="btn-ghost !px-4 !py-2 text-sm">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="text-base text-white/70 hover:text-white">Log in</a>
                <a href="{{ route('register') }}" class="text-base text-white/70 hover:text-white">Sign up</a>
            @endauth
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
        </div>
    </div>
</header>
