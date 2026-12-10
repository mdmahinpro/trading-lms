@php
    $links = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '▦'],
        ['label' => 'Users', 'route' => 'admin.users.index', 'icon' => '◎'],
        ['label' => 'Enrollments', 'route' => 'admin.enrollments.index', 'icon' => '▣'],
        ['label' => 'Courses', 'route' => 'admin.courses.index', 'icon' => '✎'],
        ['label' => 'VIP Members', 'route' => 'admin.vip.index', 'icon' => '✦'],
        ['label' => 'Support Tickets', 'route' => 'admin.tickets.index', 'icon' => '☏'],
        ['label' => 'Testimonials', 'route' => 'admin.testimonials.index', 'icon' => '❝'],
        ['label' => 'FAQs', 'route' => 'admin.faqs.index', 'icon' => '?'],
        ['label' => 'Pages', 'route' => 'admin.pages.edit', 'params' => \App\Models\Page::where('key','about')->first()?->id ?? 1, 'icon' => '▤'],
        ['label' => 'Messages', 'route' => 'admin.messages.index', 'icon' => '✉'],
        ['label' => 'AI Knowledge Base', 'route' => 'admin.rag.index', 'icon' => '⌘'],
        ['label' => 'Settings', 'route' => 'admin.settings.index', 'icon' => '⚙'],
    ];
@endphp

<nav class="space-y-1 p-3 text-sm">
    @foreach($links as $l)
        @php
            $class = request()->routeIs(str_replace('.index', '.*', $l['route'])) || request()->routeIs($l['route'])
                ? 'bg-[var(--color-gold)]/10 text-[var(--color-gold)] font-semibold'
                : 'text-white/60 hover:bg-white/5 hover:text-white';
        @endphp
        <a href="{{ isset($l['params']) ? route($l['route'], $l['params']) : route($l['route']) }}"
           class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors {{ $class }}">
            <span class="w-4 text-center text-xs opacity-70">{{ $l['icon'] }}</span>
            {{ $l['label'] }}
        </a>
    @endforeach
</nav>
