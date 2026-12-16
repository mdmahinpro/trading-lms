{{--
    Contact channel cards — Email / Support Ticket / Telegram.

    Shared by the home page and the contact page so both use the same icon
    treatment. The icons are real SVGs rather than unicode glyphs: glyphs such
    as ✉ ☏ ➤ render at whatever size and baseline the font decides, which is
    why they ended up mismatched.
--}}
@php
    $channels = [
        [
            'href' => 'mailto:'.setting('contact.email'),
            'external' => false,
            'title' => 'Email',
            'detail' => setting('contact.email'),
            'icon' => 'mail',
        ],
        [
            'href' => route('support.index'),
            'external' => false,
            'title' => 'Support Ticket',
            'detail' => 'Log in to open and track a ticket',
            'icon' => 'ticket',
        ],
        [
            'href' => setting('social.telegram_main', '#'),
            'external' => true,
            'title' => 'Telegram',
            'detail' => setting('social.telegram_public_id'),
            'icon' => 'telegram',
        ],
    ];
@endphp

<div class="grid gap-4 md:grid-cols-3">
    @foreach($channels as $card)
        <a href="{{ $card['href'] }}" @if($card['external']) target="_blank" rel="noopener" @endif
           class="reveal card-dark group flex items-center gap-4 p-5 transition hover:border-[var(--color-gold)]/40">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-[var(--color-gold)]/25 bg-[var(--color-gold)]/10 text-[var(--color-gold)] transition-colors group-hover:bg-[var(--color-gold)]/16">
                @switch($card['icon'])
                    @case('mail')
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2.5" y="4.5" width="19" height="15" rx="2.5"/><path d="M3 6.5l9 6 9-6"/>
                        </svg>
                        @break
                    @case('ticket')
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 12a2.5 2.5 0 00-2.5-2.5H17V7.5A1.5 1.5 0 0015.5 6h-11A1.5 1.5 0 003 7.5v2A2.5 2.5 0 00.5 12 2.5 2.5 0 003 14.5v2A1.5 1.5 0 004.5 18h11a1.5 1.5 0 001.5-1.5v-2A2.5 2.5 0 0020 12z"/><path d="M12 6v12" stroke-dasharray="2 2.5"/>
                        </svg>
                        @break
                    @default
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.9 4.3L18.8 19c-.2 1-.9 1.3-1.8.8l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.4-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.2 12.5 1.4 11c-1-.3-1-1 .2-1.5l19-7.3c.9-.3 1.6.2 1.3 2.1z"/></svg>
                @endswitch
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-[14px] font-semibold leading-tight text-white">{{ $card['title'] }}</span>
                <span class="mt-1 block truncate text-[12px] leading-snug text-white/50">{{ $card['detail'] }}</span>
            </span>
        </a>
    @endforeach
</div>
