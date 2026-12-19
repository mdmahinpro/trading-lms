@php
    /**
     * Admin sidebar, grouped so related items sit together and the menu can
     * be scanned instead of hunted through. Counts come from the layout so
     * the admin can see what needs attention at a glance.
     */
    $groups = [
        'Overview' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'dashboard', 'match' => 'admin.dashboard'],
        ],
        'Learning' => [
            ['label' => 'Courses', 'route' => 'admin.courses.index', 'icon' => 'courses', 'match' => 'admin.courses.*'],
            ['label' => 'YouTube', 'route' => 'admin.youtube.index', 'icon' => 'courses', 'match' => 'admin.youtube.*'],
            ['label' => 'Enrollments', 'route' => 'admin.enrollments.index', 'icon' => 'enrollments', 'match' => 'admin.enrollments.*', 'badge' => $adminCounts['pending_enrollments'] ?? null],
            ['label' => 'Users', 'route' => 'admin.users.index', 'icon' => 'users', 'match' => 'admin.users.*', 'badge' => $adminCounts['pending_users'] ?? null],
        ],
        'Audience' => [
            ['label' => 'VIP Members', 'route' => 'admin.vip.index', 'icon' => 'vip', 'match' => 'admin.vip.*'],
            ['label' => 'Testimonials', 'route' => 'admin.testimonials.index', 'icon' => 'testimonials', 'match' => 'admin.testimonials.*'],
            ['label' => 'Messages', 'route' => 'admin.messages.index', 'icon' => 'messages', 'match' => 'admin.messages.*', 'badge' => $adminCounts['new_messages'] ?? null],
            ['label' => 'Support Tickets', 'route' => 'admin.tickets.index', 'icon' => 'tickets', 'match' => 'admin.tickets.*', 'badge' => $adminCounts['open_tickets'] ?? null],
        ],
        'Content' => [
            ['label' => 'Pages', 'route' => 'admin.pages.edit', 'icon' => 'pages', 'match' => 'admin.pages.*', 'params' => \App\Models\Page::where('key', 'about')->first()?->key ?? 'about'],
            ['label' => 'FAQs', 'route' => 'admin.faqs.index', 'icon' => 'faqs', 'match' => 'admin.faqs.*'],
            ['label' => 'AI Knowledge Base', 'route' => 'admin.rag.index', 'icon' => 'rag', 'match' => 'admin.rag.*'],
        ],
        'System' => [
            ['label' => 'System Status', 'route' => 'admin.system.index', 'icon' => 'dashboard', 'match' => 'admin.system.*'],
            ['label' => 'Settings', 'route' => 'admin.settings.index', 'icon' => 'settings', 'match' => 'admin.settings.*'],
        ],
    ];
@endphp

@foreach($groups as $groupLabel => $links)
    <div class="admin-nav-group" data-group="{{ $groupLabel }}">
        <span class="admin-group-label">{{ $groupLabel }}</span>
        @foreach($links as $l)
            @php
                $isActive = request()->routeIs($l['match']);
                $href = isset($l['params']) ? route($l['route'], $l['params']) : route($l['route']);
            @endphp
            <a href="{{ $href }}" data-nav-label="{{ strtolower($l['label']) }}"
               class="admin-nav-link {{ $isActive ? 'is-active' : '' }}">
                @include('partials.nav-icon', ['icon' => $l['icon']])
                <span class="truncate">{{ $l['label'] }}</span>
                @if(! empty($l['badge']))
                    <span class="admin-nav-badge">{{ $l['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </div>
@endforeach
