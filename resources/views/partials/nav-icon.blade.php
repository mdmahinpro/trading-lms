{{--
    Navigation icons.

    These were unicode glyphs (▦ ✎ ▣ ◎ ✦ ❝ ✉ ☏ ▤ ? ⌘ ⚙). Glyphs are drawn
    from the font, so each one lands on its own baseline and optical size —
    which is why the menu looked misaligned. Real SVG paths give every item
    the same 24x24 viewBox, the same stroke weight and the same centre.

    Usage: @include('partials.nav-icon', ['icon' => 'dashboard'])
--}}
@php
    $icon = $icon ?? 'dashboard';
@endphp

<span class="admin-nav-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">        @switch($icon)
            @case('dashboard')
                <rect x="3" y="3" width="7.5" height="8" rx="1.5"/><rect x="13.5" y="3" width="7.5" height="5" rx="1.5"/><rect x="3" y="14" width="7.5" height="7" rx="1.5"/><rect x="13.5" y="11" width="7.5" height="10" rx="1.5"/>
                @break
            @case('courses')
                <path d="M4 5.5A1.5 1.5 0 015.5 4H10a2 2 0 012 2v13a1.6 1.6 0 00-1.6-1.6H4z"/><path d="M20 5.5A1.5 1.5 0 0018.5 4H14a2 2 0 00-2 2v13a1.6 1.6 0 011.6-1.6H20z"/>
                @break
            @case('certificate')
                <circle cx="12" cy="9.5" r="5.5"/><path d="M8.2 14.2L7 21l5-2.4L17 21l-1.2-6.8"/>
                @break
            @case('enrollments')
                <path d="M16 20v-1.5a3.5 3.5 0 00-3.5-3.5h-5A3.5 3.5 0 004 18.5V20"/><circle cx="10" cy="8" r="3.5"/><path d="M19 8v6M22 11h-6"/>
                @break
            @case('users')
                <circle cx="9" cy="8" r="3.5"/><path d="M2.5 20v-1.5A3.5 3.5 0 016 15h6a3.5 3.5 0 013.5 3.5V20"/><path d="M16.5 5.2a3.5 3.5 0 010 5.6M18 14.2a3.5 3.5 0 013 3.3V20"/>
                @break
            @case('vip')
                <path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="M9 12l2 2 4-4"/>
                @break
            @case('testimonials')
                <path d="M21 15a2 2 0 01-2 2H8l-4 4V5a2 2 0 012-2h13a2 2 0 012 2z"/><path d="M8 9h8M8 13h5"/>
                @break
            @case('messages')
                <rect x="2.5" y="4.5" width="19" height="15" rx="2.5"/><path d="M3 6.5l9 6 9-6"/>
                @break
            @case('tickets')
                <path d="M20 12a2.5 2.5 0 00-2.5-2.5H17V7.5A1.5 1.5 0 0015.5 6h-11A1.5 1.5 0 003 7.5v2A2.5 2.5 0 00.5 12 2.5 2.5 0 003 14.5v2A1.5 1.5 0 004.5 18h11a1.5 1.5 0 001.5-1.5v-2A2.5 2.5 0 0020 12z"/><path d="M12 6v12" stroke-dasharray="2 2.5"/>
                @break
            @case('pages')
                <path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>
                @break
            @case('faqs')
                <circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 113.5 2.3c-.6.3-1 .9-1 1.7v.4"/><path d="M12 17.5h.01"/>
                @break
            @case('rag')
                <path d="M12 2.5a4 4 0 00-4 4v1.2L6.6 9a2 2 0 00-.6 2.7l.6 1a2 2 0 002.7.6l1.3-1.2H16l1.3 1.2a2 2 0 002.7-.6l.6-1a2 2 0 00-.6-2.7L18.4 7.7V6.5a4 4 0 00-4-4z"/><path d="M9 20h6M12 17v3"/>
                @break
            @case('settings')
                <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.6 1.6 0 00-1.8-.3 1.6 1.6 0 00-1 1.5V21a2 2 0 11-4 0v-.1A1.6 1.6 0 008.9 19a1.6 1.6 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.6 1.6 0 00.3-1.8 1.6 1.6 0 00-1.5-1H3a2 2 0 110-4h.1A1.6 1.6 0 004.6 8.9a1.6 1.6 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.6 1.6 0 001.8.3H9a1.6 1.6 0 001-1.5V3a2 2 0 114 0v.1a1.6 1.6 0 001 1.5 1.6 1.6 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.6 1.6 0 00-.3 1.8V9a1.6 1.6 0 001.5 1H21a2 2 0 110 4h-.1a1.6 1.6 0 00-1.5 1z"/>
                @break
            @case('support')
                <path d="M20 12a2.5 2.5 0 00-2.5-2.5H17V7.5A1.5 1.5 0 0015.5 6h-11A1.5 1.5 0 003 7.5v2A2.5 2.5 0 00.5 12 2.5 2.5 0 003 14.5v2A1.5 1.5 0 004.5 18h11a1.5 1.5 0 001.5-1.5v-2A2.5 2.5 0 0020 12z"/><path d="M12 6v12" stroke-dasharray="2 2.5"/>
                @break
            @case('account')
                <circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0115 0"/>
                @break
            @case('browse')
                <path d="M11 4H6.5A2.5 2.5 0 004 6.5v11A2.5 2.5 0 006.5 20h11a2.5 2.5 0 002.5-2.5V13"/><path d="M14.5 4H20v5.5M20 4l-9 9"/>
                @break
            @case('billing')
                <path d="M6 2.5h12a1 1 0 011 1v17l-2.5-1.6-2.5 1.6-2.5-1.6L9 20.5 6.5 18.9V3.5a1 1 0 011-1z"/><path d="M9.5 8h5M9.5 12h5"/>
                @break
            @default
                <circle cx="12" cy="12" r="9"/>
        @endswitch
    </svg>
</span>
