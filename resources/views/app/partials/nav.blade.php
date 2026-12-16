@php
    $items = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'dashboard'],
        ['label' => 'My Courses', 'route' => 'my.courses', 'icon' => 'courses'],
        ['label' => 'Certificates', 'route' => 'certificates.index', 'icon' => 'certificate'],
        ['label' => 'Billing', 'route' => 'billing.index', 'icon' => 'billing'],
        ['label' => 'Browse Courses', 'route' => 'courses.index', 'icon' => 'browse'],
        ['label' => 'Support', 'route' => 'support.index', 'icon' => 'support'],
        ['label' => 'My Account', 'route' => 'account.edit', 'icon' => 'account'],
    ];
@endphp

<div class="mb-4 flex items-center gap-3 border-b border-white/10 pb-4">
    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[var(--color-gold)]/20 font-bold text-[var(--color-gold)]">
        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
    </span>
    <div class="min-w-0">
        <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
        <p class="truncate text-xs text-white/40">{{ auth()->user()->email }}</p>
    </div>
</div>

<nav class="space-y-1 text-sm">
    @foreach($items as $it)
        <a href="{{ route($it['route']) }}"
           class="flex items-center gap-3 rounded-lg px-3 py-2.5 {{ request()->routeIs($it['route']) ? 'bg-[var(--color-gold)]/10 font-semibold text-[var(--color-gold)]' : 'text-white/60 hover:bg-white/5 hover:text-white' }}">
            @include('partials.nav-icon', ['icon' => $it['icon']])
            {{ $it['label'] }}
        </a>
    @endforeach

    @if(auth()->user()->is_admin)
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-white/60 hover:bg-white/5 hover:text-white">
            @include('partials.nav-icon', ['icon' => 'settings']) Admin panel
        </a>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="pt-2">@csrf
        <button class="w-full rounded-lg px-3 py-2 text-left text-xs text-white/40 hover:text-red-400">Log out</button>
    </form>
</nav>
