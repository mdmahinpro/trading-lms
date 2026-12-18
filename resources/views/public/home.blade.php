@extends('layouts.public', ['title' => setting('brand.name').' — '.setting('brand.tagline'), 'metaDescription' => setting('hero.subtext')])

@section('content')
{{-- ============================= HERO — 3-rail layout =============================
     Geometry measured from tradingchart.org at 1650px:
       left rail 225px | centre 620px | right rail 355px | gap 16px
--}}
<section class="relative overflow-hidden">
    <div class="pointer-events-none absolute -top-40 left-1/2 h-[520px] w-[520px] -translate-x-1/2 rounded-full bg-[var(--color-gold-deep)]/10 blur-3xl"></div>
    <div class="container-rails relative py-5">

        {{-- ---------- FULL-WIDTH HEADLINE BAND ---------- --}}
        {{-- The headline sits above the three rails (as on tradingchart.org) so
             the columns below start on a clean baseline and none of them has to
            absorb the hero copy. --}}
        <div class="reveal mx-auto mb-6 max-w-3xl text-center">
            <p class="eyebrow">{{ setting('brand.tagline') }}</p>
            <h1 class="mt-2.5 text-[1.875rem] font-bold leading-[1.15] tracking-[-0.02em] sm:text-[2.25rem] lg:text-[2.5rem]">
                {{ setting('hero.headline_1') }}
                <span class="text-gold-gradient">{{ setting('hero.headline_2') }}</span>
            </h1>
            <p class="mx-auto mt-3 max-w-xl text-[14px] leading-[1.6] text-white/65">{{ setting('hero.subtext') }}</p>

            <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('courses.index') }}" class="btn-gold !px-8 !py-3 text-[14.5px]">Enroll Now <span aria-hidden>➔</span></a>
                <a href="{{ setting('social.telegram_main', '#') }}" target="_blank" rel="noopener" class="btn-ghost !px-6 !py-3 text-[14.5px]">
                    Join Telegram
                </a>
            </div>
        </div>

        <div class="layout-rails">

            {{-- ---------- LEFT RAIL: benefit icon cards ---------- --}}
            <aside class="flex flex-col gap-3">
                @foreach([
                    ['pill.1', 'cash'],
                    ['pill.2', 'chart'],
                    ['pill.3', 'shield'],
                    ['pill.4', 'mentor'],
                ] as [$pillKey, $icon])
                    @if($pill = setting($pillKey))
                        <a href="{{ route('courses.index') }}" class="rail-card reveal">
                            <span class="grid h-6 w-6 place-items-center text-[var(--color-gold)]">
                                @switch($icon)
                                    @case('chart')
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path d="M3 17l5-6 4 4 4-6 5 5"/><path d="M3 21h18"/>
                                        </svg>
                                        @break
                                    @case('shield')
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>
                                        </svg>
                                        @break
                                    @case('mentor')
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.5 3.1-5.5 7-5.5s7 2 7 5.5"/>
                                        </svg>
                                        @break
                                    @default
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9"/><path d="M12 7v10M9.5 9.5h4a1.5 1.5 0 010 3h-3a1.5 1.5 0 000 3h4"/>
                                        </svg>
                                @endswitch
                            </span>
                            <span class="text-[11px] font-semibold leading-[1.25] tracking-[-0.01em] text-white/75">{{ $pill }}</span>
                        </a>
                    @endif
                @endforeach

                {{-- Contact card — the Telegram CTA and the instructor sit in one
                     bordered panel so the two read as a single block. The card
                     follows the tiles directly (no mt-auto) so the rail never
                     opens a dead gap between the button and the mentor. --}}
                <div class="reveal panel overflow-hidden !p-4">
                    <a href="{{ setting('social.telegram_main', '#') }}" target="_blank" rel="noopener"
                       class="flex w-full items-center justify-center gap-2 rounded-[12px] bg-[#0e95ca] px-3 py-2.5 text-[12px] font-bold leading-tight text-white transition-opacity hover:opacity-90">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.9 4.3L18.8 19c-.2 1-.9 1.3-1.8.8l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.4-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.2 12.5 1.4 11c-1-.3-1-1 .2-1.5l19-7.3c.9-.3 1.6.2 1.3 2.1z"/></svg>
                        Join Free Telegram
                    </a>

                    @if(setting('hero.whatsapp_url'))
                        <a href="{{ setting('hero.whatsapp_url') }}" target="_blank" rel="noopener"
                           class="mt-2 flex w-full items-center justify-center gap-2 rounded-[12px] bg-[#029347] px-3 py-2.5 text-[12px] font-bold leading-tight text-white transition-opacity hover:opacity-90">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 00-8.7 15l-1.2 4.3 4.4-1.2A10 10 0 1012 2zm0 2a8 8 0 110 16 8 8 0 01-4.2-1.2l-.3-.2-2.6.7.7-2.5-.2-.3A8 8 0 0112 4zm-3 4c-.2 0-.5.1-.7.4-.3.3-.8.8-.8 1.9 0 1.1.8 2.2.9 2.4.1.1 1.6 2.5 4 3.4 2 .8 2.4.7 2.8.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.6-.3-1.6-.8c-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6.6 6.6 0 01-3.3-2.9c-.1-.2 0-.4.1-.5l.4-.5c.2-.2.2-.3.1-.5l-.7-1.7c-.2-.4-.4-.4-.6-.4z"/></svg>
                            Message us on Whatsapp
                        </a>
                    @endif

                    {{-- Instructor — directly beneath the Telegram button. --}}
                    @if(setting('mentor.name') || setting('mentor.role'))
                        <a href="{{ route('courses.index') }}"
                           class="mt-3 flex items-center gap-2.5 border-t border-[#272728] pt-3 text-left">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-[var(--color-gold)]/30 bg-[var(--color-gold)]/10 text-[var(--color-gold)]">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.5 3.1-5.5 7-5.5s7 2 7 5.5"/>
                                </svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[9px] font-bold uppercase tracking-[0.14em] text-white/35">Your instructor</span>
                                <span class="mt-1 block text-[13px] font-bold leading-tight text-white">{{ setting('mentor.name', 'Your Mentor') }}</span>
                                <span class="mt-0.5 block truncate text-[10.5px] font-medium leading-[1.3] text-white/55">{{ setting('mentor.role', 'Trading mentor') }}</span>
                            </span>
                        </a>
                    @endif
                </div>
            </aside>

            {{-- ---------- CENTRE: countdown, batch, videos ---------- --}}
            <div class="panel reveal relative z-10 overflow-hidden p-6">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60%_50%_at_50%_0%,rgba(255,219,44,0.10),transparent_70%)]"></div>
                <div class="relative">
                    {{-- Countdown --}}
                    @if($batchDate)
                        <div class="mt-7" x-data="countdown('{{ $batchDate->toIso8601String() }}')">
                            {{-- The upcoming course/batch must be named, not just timed. --}}
                            @php
                                $courseName = setting('batch.course_name', 'Forex Trading Mastery');
                            @endphp
                            <div class="mb-3 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-[var(--color-gold)]/30 bg-[var(--color-gold)]/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.1em] text-[var(--color-gold)]">
                                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-[var(--color-gold)]" aria-hidden="true"></span>
                                    Upcoming batch
                                </span>
                                <span class="text-sm font-semibold text-white">{{ $courseName }}</span>
                            </div>
                            <p class="mb-2 text-[11px] font-bold uppercase tracking-[0.14em] text-white/40">Starts in</p>
                            <div class="flex gap-2">
                                @foreach([['days', 'Days'], ['hours', 'Hours'], ['mins', 'Mins'], ['secs', 'Secs']] as [$model, $label])
                                    <div class="flex-1 rounded-[12px] border border-white/10 bg-white/[0.04] px-3 py-3 text-center">
                                        <p class="text-[1.75rem] font-bold leading-none text-[var(--color-gold)]" x-text="{{ $model }}">00</p>
                                        <p class="mt-1.5 text-[10px] font-semibold uppercase tracking-[0.08em] text-white/40">{{ $label }}</p>
                                    </div>
                                @endforeach
                            </div>
                            <p class="mt-2 text-xs text-white/55">
                                {{ setting('batch.label', 'Starting on') }} {{ $batchDate->format('l, d F Y') }} · {{ setting('batch.timezone', 'Asia/Dhaka') }}
                            </p>
                        </div>
                    @endif

                    {{-- Video tutorials --}}
                    @if(setting('academy.video_1') || setting('academy.video_2'))
                        <div class="mt-7 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach([
                                ['academy.video_1', 'academy.video_1_thumb', 'academy.video_1_title', 'Trading Chart Academy — Getting Started'],
                                ['academy.video_2', 'academy.video_2_thumb', 'academy.video_2_title', 'Live Forex Trading Walkthrough'],
                            ] as [$vKey, $imgKey, $titleKey, $fallbackTitle])
                                @if(setting($vKey))
                                    @php
                                        // Fall back to the YouTube thumbnail when no
                                        // custom image has been uploaded, so the card
                                        // is never empty.
                                        $ytId = \Illuminate\Support\Str::afterLast((string) setting($vKey), 'v=');
                                        $ytThumb = $ytId && $ytId !== (string) setting($vKey)
                                            ? 'https://i.ytimg.com/vi/'.$ytId.'/hqdefault.jpg'
                                            : null;
                                        $customThumb = setting($imgKey) ?: null;
                                        $thumbSrc = $customThumb ?: $ytThumb;
                                    @endphp
                                    <a href="{{ setting($vKey) }}" target="_blank" rel="noopener"
                                       class="group overflow-hidden rounded-[12px] border border-white/10 bg-white/[0.03] transition-colors hover:border-[var(--color-gold)]/40">
                                        @if($thumbSrc)
                                            {{-- The play overlay also covers the YouTube
                                                 "P" watermark baked into hqdefault thumbs. --}}
                                            <span class="relative block aspect-video w-full">
                                                @if($customThumb && (str_ends_with($customThumb, '.jpg') || str_ends_with($customThumb, '.jpeg') || str_ends_with($customThumb, '.png')))
                                                    @include('partials.picture', [
                                                        'src' => asset($customThumb),
                                                        'webp' => preg_replace('/\.(jpe?g|png)$/i', '-480.webp', $customThumb),
                                                        'alt' => '',
                                                        'sizes' => '(min-width: 640px) 50vw, 100vw',
                                                        'class' => 'h-full w-full object-cover',
                                                        'attributes' => ['onerror' => "this.src='".$ytThumb."'"],
                                                    ])
                                                @else
                                                    <img src="{{ $thumbSrc }}" alt="" class="h-full w-full object-cover" loading="lazy"
                                                         onerror="this.src='{{ $ytThumb }}'">
                                                @endif
                                                <span class="absolute inset-0 grid place-items-center bg-black/25 transition-colors group-hover:bg-black/10">
                                                    <span class="grid h-11 w-11 place-items-center rounded-full bg-black/55 text-white backdrop-blur-sm">
                                                        <svg class="h-4 w-4 translate-x-[1px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                                    </span>
                                                </span>
                                                {{-- YouTube burns its watermark into the bottom-left
                                                     corner of hqdefault thumbnails. The opaque
                                                     band hides it; the fade above blends it. --}}
                                                <span class="pointer-events-none absolute bottom-0 left-0 h-8 w-14 bg-gradient-to-t from-black via-black/95 to-transparent"></span>
                                            </span>
                                        @else
                                            <div class="grid aspect-video w-full place-items-center bg-black/40">
                                                <svg class="h-9 w-9 text-white/70" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                            </div>
                                        @endif
                                        <p class="px-3 py-2.5 text-[13px] font-medium leading-snug text-white/85 group-hover:text-white">
                                            {{ setting($titleKey, $fallbackTitle) }}
                                        </p>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- ---------- RIGHT RAIL: VIP member + status checker ---------- --}}
            <aside class="flex flex-col gap-4">
                <div class="panel reveal overflow-hidden p-5">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[var(--color-gold)]/12 text-[var(--color-gold)]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-white/35">Exclusive access</p>
                            <h3 class="mt-1 text-[1.25rem] font-extrabold leading-none tracking-[-0.01em] text-white">VIP MEMBER</h3>
                        </div>
                    </div>
                    <p class="mt-3.5 text-[12.5px] leading-[1.6] text-white/65">{{ setting('vip.desc') }}</p>
                    <a href="{{ route('courses.index') }}" class="btn-gold mt-4 w-full !py-2.5 text-[13px]">Enroll Now</a>
                </div>

                <div class="panel reveal p-5" x-data="vipChecker()">
                    <h3 class="text-[14px] font-semibold text-white">Check your status below</h3>
                    <div class="my-3 h-px w-full bg-[#272728]"></div>
                    <form @submit.prevent="check()" class="space-y-2.5">
                        <div>
                            <label class="mb-1 block text-[10.5px] font-medium text-white/45">Broker</label>
                            <select x-model="form.broker" class="field-select !py-2.5 text-[12.5px]">
                                @php
                                    $brokerOptions = collect(json_decode(setting('brokers', '[]') ?: '[]', true) ?: [])
                                        ->filter(fn ($b) => ($b['enabled'] ?? true))
                                        ->mapWithKeys(fn ($b) => [
                                            strtolower(str_replace(' ', '_', $b['name'])) => $b['name'],
                                        ]);
                                @endphp
                                @forelse($brokerOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @empty
                                    <option value="exness">Exness</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[10.5px] font-medium text-white/45">Account ID</label>
                            <input x-model="form.account_id" class="field !py-2.5 text-[12.5px]" placeholder="e.g.12356798" required>
                        </div>
                        <div>
                            <label class="mb-1 block text-[10.5px] font-medium text-white/45">Email</label>
                            <input x-model="form.email" type="email" class="field !py-2.5 text-[12.5px]" placeholder="your@example.com" required>
                        </div>

                        @if(setting('vip.turnstile_site_key'))
                            <div class="cf-turnstile" data-sitekey="{{ setting('vip.turnstile_site_key') }}"></div>
                        @endif

                        <button class="btn-gold w-full !py-2.5 text-[13px] font-bold" :disabled="loading">
                            <span x-text="loading ? 'Verifying…' : 'Check My Status'"></span>
                        </button>
                    </form>

                    <div x-show="result" x-cloak x-transition class="mt-4 rounded-lg border px-4 py-3 text-sm"
                         :class="result?.status === 'active' ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200' : 'border-white/15 bg-white/5 text-white/70'">
                        <p class="font-semibold" x-text="result?.status === 'active' ? 'VIP Active ✨' : 'Not found'"></p>
                        <p class="mt-1 text-xs" x-text="result?.message"></p>
                        <template x-if="result?.status === 'active' && result.telegram">
                            <a :href="result.telegram" target="_blank" class="mt-2 inline-block text-xs font-semibold text-[var(--color-gold)]">Open VIP Telegram →</a>
                        </template>
                    </div>
                    <p class="mt-3 text-[11px] text-white/30">We never share the member list. Results are only Active or Not found.</p>
                </div>

                {{-- Community channels — a compact strip that closes the rail
                     and gives the social links a permanent home. --}}
                @php
                    $channels = array_filter([
                        ['url' => setting('social.telegram_main'), 'label' => 'Community', 'icon' => 'telegram'],
                        ['url' => setting('social.telegram_signals'), 'label' => 'Signals', 'icon' => 'signal'],
                        ['url' => setting('social.youtube'), 'label' => 'YouTube', 'icon' => 'youtube'],
                        ['url' => setting('social.tiktok'), 'label' => 'TikTok', 'icon' => 'tiktok'],
                    ]);
                @endphp
                @if($channels)
                    <div class="panel reveal p-4">
                        <p class="text-[9.5px] font-bold uppercase tracking-[0.16em] text-white/35">Stay connected</p>
                        <div class="mt-2.5 grid grid-cols-2 gap-2">
                            @foreach($channels as $ch)
                                <a href="{{ $ch['url'] }}" target="_blank" rel="noopener"
                                   class="flex items-center gap-2 rounded-[11px] border border-[#272728] bg-[#0d0d0c] px-2.5 py-2 transition-colors hover:border-[var(--color-gold)]/40">
                                    <span class="grid h-5 w-5 shrink-0 place-items-center rounded-md bg-white/5 text-[var(--color-gold)]">
                                        @switch($ch['icon'])
                                            @case('telegram')
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.9 4.3L18.8 19c-.2 1-.9 1.3-1.8.8l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.4-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.2 12.5 1.4 11c-1-.3-1-1 .2-1.5l19-7.3c.9-.3 1.6.2 1.3 2.1z"/></svg>
                                                @break
                                            @case('signal')
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 18l5-6 4 4 4-7 5 5"/></svg>
                                                @break
                                            @case('youtube')
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.6 7.2a2.5 2.5 0 00-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 002.4 7.2 26 26 0 002 12a26 26 0 00.4 4.8 2.5 2.5 0 001.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 001.8-1.8A26 26 0 0022 12a26 26 0 00-.4-4.8zM10 15V9l5.2 3L10 15z"/></svg>
                                                @break
                                            @default
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 5.82A4.28 4.28 0 0115.54 3h-3.09v12.4a2.59 2.59 0 01-2.59 2.5 2.59 2.59 0 110-5.18c.27 0 .52.04.76.12V9.7a5.7 5.7 0 00-.76-.05A5.72 5.72 0 1015.54 15.4V8.9a7.35 7.35 0 004.29 1.38V7.19a4.29 4.29 0 01-3.23-1.37z"/></svg>
                                        @endswitch
                                    </span>
                                    <span class="truncate text-[11.5px] font-semibold text-white/80">{{ $ch['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</section>

{{-- ============================= BENEFITS =============================
     Mirrors the reference's 4-up benefit strip under the hero.
     Each tile carries an icon, a headline and a short supporting line.
--}}

{{-- ============================= STATS ============================= --}}
{{-- ============================= STATS =============================
     Reference shows a 4-up row of icon tiles under the hero.
--}}
<section class="pb-4">
    <div class="container-wide grid grid-cols-2 gap-4 md:grid-cols-4 md:gap-5">
        @foreach([
            ['stat.subscribers', 'stat.subscribers_label', '+', 'youtube'],
            ['stat.traders', 'stat.traders_label', '+', 'chart'],
            ['stat.students', 'stat.students_label', 'K+', 'users'],
            ['stat.years', 'stat.years_label', '+', 'badge'],
        ] as [$numKey, $labelKey, $suffix, $icon])
            @php
                $raw    = (int) setting($numKey, 0);
                $target = $suffix === 'K+' && $raw < 1000 ? $raw * 1000 : $raw;
            @endphp
            <div class="stat-tile reveal" x-data="counter({{ $target }})">
                <span class="mb-3 grid h-11 w-11 place-items-center rounded-full bg-[var(--color-gold)]/12 text-[var(--color-gold)]">
                    @switch($icon)
                        @case('youtube')
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.6 7.2a2.5 2.5 0 00-1.8-1.8C18.3 5 12 5 12 5s-6.3 0-7.8.4A2.5 2.5 0 002.4 7.2 26 26 0 002 12a26 26 0 00.4 4.8 2.5 2.5 0 001.8 1.8C5.7 19 12 19 12 19s6.3 0 7.8-.4a2.5 2.5 0 001.8-1.8A26 26 0 0022 12a26 26 0 00-.4-4.8zM10 15.1V8.9l5.2 3.1z"/></svg>
                            @break
                        @case('chart')
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 17l5-6 4 4 4-6 5 5"/><path d="M3 21h18"/></svg>
                            @break
                        @case('users')
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-5.2 6-5.2s6 1.9 6 5.2"/><path d="M16 5.2a3.2 3.2 0 010 5.8M17.5 14.4c2.1.7 3.5 2.3 3.5 4.6"/></svg>
                            @break
                        @default
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="9" r="5"/><path d="M8.5 13.5L7 21l5-2.5L17 21l-1.5-7.5"/></svg>
                    @endswitch
                </span>
                <p class="text-[1.875rem] font-bold leading-[1.33] text-gold-gradient">
                    <span x-text="display()">{{ $suffix === 'K+' && $raw < 1000 ? $raw.'K' : $raw }}</span>+
                </p>
                <p class="mt-1 label-sm text-white/40">{{ setting($labelKey) }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ============================= SERVICES / COURSES ============================= --}}
<section class="border-t border-white/10 section-pad" id="courses">
    <div class="container-site">
        <div class="section-head">
            <p class="eyebrow">Our Programs</p>
            <h2 class="h-section">Courses <span class="text-gold-gradient">& Services</span></h2>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            {{-- Every published course is listed here. The three-card cap
                 used to sit here, which meant a course added after the third
                 one never reached the home page at all. The featured ones
                 are already first in the order, so they still lead. --}}
            @foreach($courses as $course)
                <article class="service-card reveal transition hover:border-[var(--color-gold)]/40">
                    {{-- Reference cards lead with a visual band, then the copy. --}}
                    <div class="relative grid aspect-[16/9] w-full place-items-center overflow-hidden bg-gradient-to-br from-[#1c1c1b] to-[#0e0e0e]">
                        @if($course->thumbnail)
                            {{-- Stored thumbnails live on the public disk, under /storage/. They are
                                 stored as AVIF, WebP and JPEG with the same base name, so the
                                 browser is offered the smallest format it can display. --}}
                            @php
                                $thumb = uploaded_image($course->thumbnail);
                            @endphp
                            @include('partials.picture', [
                                'src' => $thumb['src'],
                                'base' => $thumb['base'],
                                'variants' => $thumb['variants'],
                                'alt' => $course->title,
                                'class' => 'h-full w-full object-cover',
                                'sizes' => '(min-width: 768px) 33vw, 100vw',
                            ])
                        @else
                            <span class="grid h-14 w-14 place-items-center rounded-full bg-white/[0.04] text-[var(--color-gold)]">
                                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 17l5-6 4 4 4-6 5 5"/><path d="M3 21h18"/></svg>
                            </span>
                        @endif
                        @if($course->badge)
                            <span class="absolute left-4 top-4 rounded-full bg-black/60 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-white/85 backdrop-blur">{{ $course->badge }}</span>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col p-6">
                        <h3 class="h-card">{{ $course->title }}</h3>
                        <p class="mt-2 copy-muted">{{ $course->tagline }}</p>
                        <ul class="mt-4 space-y-2 copy-muted">
                            {{-- Blade cannot parse a null-coalescing operator inside a
                                 directive argument, so the list is prepared first. --}}
                            @php
                                $bullets = array_slice($course->bullets ?? [], 0, 4);
                            @endphp
                            @foreach($bullets as $b)
                                <li class="flex items-start gap-2"><span class="mt-0.5 text-[var(--color-gold)]">✓</span>{{ $b }}</li>
                            @endforeach
                        </ul>
                        <div class="mt-auto flex items-center justify-between gap-3 border-t border-white/10 pt-4">
                            <span class="text-sm font-bold {{ $course->isFree() ? 'text-emerald-300' : '' }}">{{ $course->priceLabel() }}</span>
                            <a href="{{ route('courses.show', $course) }}" class="btn-ghost !px-4 !py-2 text-xs">Explore</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================= QUOTE / CAREER ============================= --}}
<section class="border-t border-white/10 section-pad">
    <div class="container-site max-w-3xl text-center">
        <p class="reveal text-[1.875rem] font-bold leading-[1.33]">
            “{{ setting('mentor.quote') }}”
        </p>
        <p class="reveal mt-4 copy-muted">— {{ setting('mentor.name') }}</p>
        <a href="{{ route('courses.index') }}" class="btn-gold reveal mt-8">Build a Successful Trading Career</a>
    </div>
</section>

{{-- ============================= MENTOR JOURNEY ============================= --}}
<section class="border-t border-white/10 section-pad">
    <div class="container-site grid items-center gap-10 lg:grid-cols-2">
        <div class="reveal">
            <p class="eyebrow">Meet Your Mentor</p>
            <h2 class="mt-2 h-section">{{ setting('mentor.name') }}</h2>
            <p class="copy-muted">{{ setting('mentor.role') }}</p>
            <p class="mt-4 copy">{{ setting('mentor.bio') }}</p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                @foreach([
                    ['mentor.stat_courses', 'Courses'],
                    ['mentor.stat_students', 'Students'],
                    ['mentor.stat_profit', 'Generated'],
                    ['mentor.stat_experience', 'Experience'],
                ] as [$key, $label])
                    <div class="rounded-[20px] border border-white/10 bg-white/[0.03] p-4">
                        <p class="text-lg font-bold text-[var(--color-gold)]">{{ setting($key) }}</p>
                        <p class="label-sm mt-1 text-white/40">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="reveal">
            @if($photo = setting('mentor.photo'))
                <img src="{{ $photo }}" alt="{{ setting('mentor.name') }}" class="rounded-2xl border border-white/10 object-cover">
            @else
                <div class="flex aspect-square items-center justify-center rounded-2xl border border-white/10 bg-gradient-to-br from-[var(--color-gold)]/20 to-transparent">
                    <span class="text-6xl font-extrabold text-[var(--color-gold)]">{{ strtoupper(substr(setting('mentor.name', 'M'), 0, 1)) }}</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Risk disclaimer (mandatory) --}}
    <div class="container-site mt-10">
        <div class="rounded-xl border border-amber-500/20 bg-amber-500/5 px-5 py-4 text-xs leading-relaxed text-amber-200/70">
            <b class="text-amber-300">Risk Disclaimer:</b> Trading forex, CFDs and other leveraged products carries a high level of risk and may not be suitable for all investors. Past performance is not indicative of future results. No content on this website is financial advice, and no profit is guaranteed. Never risk money you cannot afford to lose.
        </div>
    </div>
</section>

{{-- ============================= OPEN YOUR TRADING ACCOUNT ============================= --}}
<section class="border-t border-white/10 section-pad">
    <div class="container-site">
        <div class="section-head">
            <p class="eyebrow">Getting Started</p>
            <h2 class="h-section">Open Your Trading Account</h2>
            <p class="mt-2.5 copy-muted">Choose the right broker for your trading style.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($brokers as $broker)
                <a href="{{ $broker['url'] ?? '#' }}" target="_blank" rel="noopener"
                   class="service-card reveal transition hover:border-[var(--color-gold)]/40">
                    <div class="flex flex-1 flex-col items-center justify-center gap-3 p-6 text-center">
                        @php
                            // Each broker ships its own logo file (svg or png) in
                            // public/images/brokers. Wordmarks need more width
                            // than square app icons, so size them per asset.
                            $logoFile = null;
                            foreach (['svg', 'png', 'ico'] as $ext) {
                                if (! empty($broker['logo']) && file_exists(public_path('images/brokers/'.$broker['logo'].'.'.$ext))) {
                                    $logoFile = $broker['logo'].'.'.$ext;
                                    break;
                                }
                            }
                            // A wordmark logo already spells the brand name, so the
                            // caption would repeat it. Symbol-only marks still
                            // need the name underneath.
                            $isWordmark = (bool) ($broker['wordmark'] ?? false);
                        @endphp
                        {{-- A fixed-height stage keeps every logo on the same
                             optical line, so a short wordmark and a tall symbol
                             do not leave the card looking half empty. --}}
                        <span class="flex h-16 w-full items-center justify-center">
                            @if($logoFile)
                                <img src="{{ asset('images/brokers/'.$logoFile) }}" alt="{{ $broker['name'] }}"
                                     class="{{ $isWordmark ? 'h-7 w-auto max-w-[160px] object-contain' : 'h-14 w-14 object-contain' }}"
                                     loading="lazy">
                            @else
                                <span class="grid h-14 w-14 place-items-center rounded-xl bg-white/5 text-xl font-bold text-[var(--color-gold)]">{{ strtoupper(substr($broker['name'], 0, 1)) }}</span>
                            @endif
                        </span>
                        @if(! $isWordmark)
                            <div>
                                <p class="text-[15px] font-semibold leading-tight">{{ $broker['name'] }}</p>
                                <p class="label-sm mt-1 text-white/40">{{ $broker['type'] }}</p>
                            </div>
                        @else
                            {{-- The wordmark carries the name; only the category
                                 is added so the two are not duplicated. --}}
                            <p class="label-sm text-white/40">{{ $broker['type'] }}</p>
                        @endif
                    </div>
                    <div class="border-t border-white/10 px-6 py-3 text-center">
                        <span class="text-xs font-semibold text-[var(--color-gold)]">Open account →</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================= CONNECT WITH US ============================= --}}
<section class="border-t border-white/10 section-pad">
    <div class="container-site">
        <div class="section-head">
            <p class="eyebrow">Stay Connected</p>
            <h2 class="h-section">Connect With Us</h2>
        </div>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
            @foreach([
                ['YouTube', 'social.youtube', 'social.youtube_handle', 'youtube'],
                ['Telegram', 'social.telegram_main', 'social.telegram_personal_id', 'telegram'],
                ['Facebook', 'social.facebook', 'social.facebook_handle', 'facebook'],
                ['TikTok', 'social.tiktok', 'social.tiktok_handle', 'tiktok'],
                ['Instagram', 'social.instagram', 'social.instagram_handle', 'instagram'],
                ['Signals Channel', 'social.telegram_signals', 'social.telegram_public_id', 'signal'],
            ] as [$label, $urlKey, $handleKey, $icon])
                <a href="{{ setting($urlKey, '#') }}" target="_blank" rel="noopener"
                   class="reveal card-dark group flex min-w-0 flex-col items-start gap-3 p-5 transition hover:border-[var(--color-gold)]/40">
                    <span class="grid h-10 w-10 place-items-center rounded-xl border border-white/10 bg-white/[0.04] text-white/80 transition-colors group-hover:border-[var(--color-gold)]/30 group-hover:text-[var(--color-gold)]">
                        @switch($icon)
                            @case('youtube')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.6 7.2a2.5 2.5 0 00-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 002.4 7.2 26 26 0 002 12a26 26 0 00.4 4.8 2.5 2.5 0 001.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 001.8-1.8A26 26 0 0022 12a26 26 0 00-.4-4.8zM10 15V9l5.2 3L10 15z"/></svg>
                                @break
                            @case('telegram')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.9 4.3L18.8 19c-.2 1-.9 1.3-1.8.8l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.4-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.2 12.5 1.4 11c-1-.3-1-1 .2-1.5l19-7.3c.9-.3 1.6.2 1.3 2.1z"/></svg>
                                @break
                            @case('facebook')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06c0 5 3.66 9.15 8.44 9.94v-7.03H7.9v-2.91h2.54V9.85c0-2.52 1.5-3.91 3.77-3.91 1.1 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.78-1.63 1.57v1.88h2.78l-.45 2.91h-2.33V22c4.78-.79 8.44-4.94 8.44-9.94z"/></svg>
                                @break
                            @case('tiktok')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 5.82A4.28 4.28 0 0115.54 3h-3.09v12.4a2.59 2.59 0 01-2.59 2.5 2.59 2.59 0 110-5.18c.27 0 .52.04.76.12V9.7a5.7 5.7 0 00-.76-.05A5.72 5.72 0 1015.54 15.4V8.9a7.35 7.35 0 004.29 1.38V7.19a4.29 4.29 0 01-3.23-1.37z"/></svg>
                                @break
                            @case('instagram')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2.5" y="2.5" width="19" height="19" rx="5.5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1.2" fill="currentColor" stroke="none"/></svg>
                                @break
                            @default
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M3 18l5-6 4 4 4-7 5 5"/></svg>
                        @endswitch
                    </span>
                    <span class="w-full min-w-0">
                        <span class="block text-[13px] font-semibold leading-tight text-white">{{ $label }}</span>
                        <span class="mt-1 block truncate text-[11px] text-white/40">{{ setting($handleKey) }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================= MONTHLY GIVEAWAY ============================= --}}
@if(setting('giveaway.enabled', '1') === '1')
<section class="border-t border-white/10 section-pad">
    <div class="container-site">
        <div class="reveal overflow-hidden rounded-2xl border border-[var(--color-gold)]/20 bg-gradient-to-br from-[var(--color-gold)]/10 to-transparent p-8 sm:p-10">
            <div class="grid items-center gap-6 md:grid-cols-[1fr_auto]">
                <div>
                    <p class="eyebrow">{{ setting('giveaway.date') }}</p>
                    <h2 class="mt-2 h-section">{{ setting('giveaway.heading') }}</h2>
                    <p class="mt-2 copy-muted">{{ setting('giveaway.desc') }}</p>
                    <p class="mt-3 inline-block rounded-full bg-white/10 px-4 py-1.5 text-sm font-semibold">🎁 {{ setting('giveaway.prize') }}</p>
                </div>
                <a href="{{ setting('giveaway.cta_url', '#') }}" target="_blank" rel="noopener" class="btn-gold shrink-0">Join the giveaway →</a>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ============================= INSIDE THE ACADEMY ============================= --}}
@php
    $showcaseVideoId  = setting('inside.video_id') ?: \Illuminate\Support\Str::afterLast(setting('inside.video_url', ''), 'v=');
    $showcaseThumb    = setting('inside.video_thumb') ?: '/images/videos/forex-beginner-30min.jpg';
    $showcaseTitle    = setting('inside.video_title', 'Inside Trading Chart');
    $showcaseHeading  = setting('inside.heading', 'Inside Trading Chart');
    $showcaseSub      = setting('inside.subheading', 'See exactly what you get inside the academy.');
@endphp
<section class="showcase border-t border-white/10 section-pad">
    <div class="showcase-inner container-site">
        {{-- Centered heading --}}
        <div class="reveal mx-auto max-w-3xl text-center">
            <h2 class="text-[2.625rem] font-bold leading-tight text-white/85">&ldquo;{{ $showcaseHeading }}&rdquo;</h2>
            <p class="mx-auto mt-4 max-w-2xl copy-muted">{{ $showcaseSub }}</p>
        </div>

        {{-- Video frame with floating benefit pills --}}
        <div class="reveal relative mx-auto mt-14 max-w-[1120px] px-4 sm:px-0">
            <div class="showcase-pill-wrap is-left">
                <span class="showcase-pill">
                    Personalised Experience
                    <svg class="h-5 w-5 text-[var(--color-gold)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
            </div>
            <div class="showcase-pill-wrap is-right">
                <span class="showcase-pill">
                    Proven Profitable Strategies
                    <svg class="h-5 w-5 text-[var(--color-gold)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
            </div>
            <div class="showcase-pill-wrap is-left-lower">
                <span class="showcase-pill">
                    Multiple Topics &amp; Classes
                    <svg class="h-5 w-5 text-[var(--color-gold)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
            </div>
            <div class="showcase-pill-wrap is-right-lower">
                <span class="showcase-pill">
                    Dedicated Premium Support
                    <svg class="h-5 w-5 text-[var(--color-gold)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
            </div>

            <div class="showcase-video group mx-auto"
                 x-data="{ playing: false }"
                 :class="{ 'is-playing': playing }"
                 @click="playing = true"
                 @keydown.enter.prevent="playing = true"
                 @keydown.space.prevent="playing = true"
                 role="button"
                 tabindex="0"
                 aria-label="Play video: {{ $showcaseTitle }}">
                @include('partials.picture', [
                    'src' => asset($showcaseThumb),
                    'webp' => preg_replace('/\.(jpe?g|png)$/i', '-960.webp', $showcaseThumb),
                    'webpSmall' => preg_replace('/\.(jpe?g|png)$/i', '-480.webp', $showcaseThumb),
                    'alt' => $showcaseTitle,
                    'sizes' => '(min-width: 1150px) 1120px, 100vw',
                    'class' => 'showcase-thumb',
                ])
                <div class="showcase-play" aria-hidden="true">
                    <svg class="ml-1 h-7 w-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                </div>
                <template x-if="playing">
                    <iframe src="https://www.youtube-nocookie.com/embed/{{ $showcaseVideoId }}?autoplay=1&rel=0&modestbranding=1"
                            title="{{ $showcaseTitle }}"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen loading="lazy"></iframe>
                </template>
            </div>
        </div>

        {{-- Supporting benefits + CTA --}}
        <div class="reveal mx-auto mt-12 grid max-w-4xl gap-6 md:grid-cols-3">
            @foreach([
                ['Personalised Experience', 'Guidance matched to your level and goals.'],
                ['Proven Strategies', 'Structured methods you can backtest and repeat.'],
                ['Multiple Topics & Classes', 'From market structure to risk management.'],
            ] as [$title, $text])
                <div class="card-dark p-6">
                    <span class="mb-3 flex h-9 w-9 items-center justify-center rounded-full bg-[var(--color-gold)]/15 text-[var(--color-gold)]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m20 6-11 11-5-5"/></svg>
                    </span>
                    <h3 class="text-lg font-bold text-white">{{ $title }}</h3>
                    <p class="mt-1.5 copy-muted">{{ $text }}</p>
                </div>
            @endforeach
        </div>

        <div class="reveal mt-10 text-center">
            <a href="{{ route('courses.index') }}" class="btn-gold">See all courses →</a>
        </div>
    </div>
</section>

{{-- ============================= TESTIMONIALS ============================= --}}
<section class="border-t border-white/10 section-pad">
    <div class="container-site">
        <div class="section-head">
            <p class="eyebrow">Real Student Reviews</p>
            <h2 class="h-section">{{ setting('testimonials.heading') }}</h2>
            <div class="mt-3 inline-flex items-center gap-2 rounded-full bg-white/5 px-4 py-1.5 text-sm">
                <span class="text-2xl font-extrabold text-[var(--color-gold)]">{{ setting('testimonials.percent') }}%</span>
                <span class="text-white/50">{{ setting('testimonials.percent_label') }}</span>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            @foreach($testimonials as $t)
                <figure class="reveal card-dark p-6">
                    <div class="mb-3 flex gap-0.5 text-[var(--color-gold)]">
                        @for($i = 0; $i < $t->rating; $i++)<span>★</span>@endfor
                    </div>
                    <blockquote class="copy">“{{ $t->quote }}”</blockquote>
                    <figcaption class="mt-4 flex items-center gap-3">
                        @if($t->photo)
                            @php
                                $avatar = uploaded_image($t->photo);
                            @endphp
                            @include('partials.picture', [
                                'src' => $avatar['src'],
                                'base' => $avatar['base'],
                                'variants' => $avatar['variants'],
                                'alt' => $t->name,
                                'class' => 'h-9 w-9 rounded-full object-cover',
                                'sizes' => '36px',
                            ])
                        @else
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[var(--color-gold)]/20 text-xs font-bold text-[var(--color-gold)]">{{ strtoupper(substr($t->name, 0, 1)) }}</span>
                        @endif
                        <div>
                            <p class="text-sm font-semibold">{{ $t->name }}</p>
                            <p class="text-[11px] text-white/40">{{ $t->course }}</p>
                        </div>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================= FAQ ============================= --}}
<section class="border-t border-white/10 section-pad" id="faq">
    <div class="container-site max-w-3xl">
        <div class="section-head">
            <p class="eyebrow">Questions</p>
            <h2 class="h-section">Frequently Asked Questions</h2>
        </div>
        <div class="space-y-2" x-data="{ open: null }">
            @foreach($faqs as $i => $faq)
                <div class="overflow-hidden rounded-xl border border-white/10">
                    <button @click="open = open === {{ $i }} ? null : {{ $i }}" class="flex w-full items-center justify-between gap-4 bg-white/[0.03] px-5 py-4 text-left text-sm font-medium">
                        <span>{{ $faq->question }}</span>
                        <span class="text-[var(--color-gold)] transition-transform" :class="open === {{ $i }} ? 'rotate-45' : ''">+</span>
                    </button>
                    <div x-show="open === {{ $i }}" x-collapse>
                        <p class="copy-muted px-5 pb-4">{{ $faq->answer }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================= GET IN TOUCH (Email / Ticket / Telegram — NO phone) --}}
<section class="border-t border-white/10 section-pad">
    <div class="container-site">
        <div class="section-head">
            <p class="eyebrow">Support</p>
            <h2 class="h-section">Get In Touch</h2>
            <p class="mt-2.5 copy-muted">{{ setting('contact.response_time') }} · {{ setting('contact.availability') }}</p>
        </div>
        @include("partials.contact-channels")
    </div>
</section>

{{-- ============================= COMMUNITY (2 Telegram + QR) ============================= --}}
<section class="border-t border-white/10 section-pad">
    <div class="container-site">
        <div class="section-head">
            <p class="eyebrow">Community</p>
            <h2 class="h-section">Join Our Community</h2>
            <p class="mt-2.5 copy-muted">Subscribe to both channels to stay updated.</p>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            @foreach([
                ['Live Signals Channel', 'social.telegram_signals', 'social.telegram_public_id', 'community.qr_signals'],
                ['Official Channel', 'social.telegram_main', 'social.telegram_personal_id', 'community.qr_official'],
            ] as [$title, $urlKey, $idKey, $qrKey])
                <div class="reveal card-dark flex flex-col items-center gap-4 p-8 text-center sm:flex-row sm:text-left">
                    <div class="flex h-28 w-28 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-white/10 bg-white/[0.04]">
                        @if($qr = setting($qrKey))
                            <img src="{{ $qr }}" alt="{{ $title }} QR" class="h-full w-full object-contain">
                        @else
                            <span class="text-[10px] text-white/30">QR code<br>(add in admin)</span>
                        @endif
                    </div>
                    <div>
                        <p class="font-semibold">{{ $title }}</p>
                        <p class="mt-1 text-xs text-white/50">{{ setting($idKey) }}</p>
                        <a href="{{ setting($urlKey, '#') }}" target="_blank" rel="noopener" class="mt-3 inline-block text-xs font-semibold text-[var(--color-gold)]">Join channel →</a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 text-center">
            <a href="{{ setting('social.telegram_group', '#') }}" target="_blank" rel="noopener" class="btn-ghost">
                Join the discussion group
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6"/></svg>
            </a>
        </div>
    </div>
</section>
@endsection

@push('scripts')

@if(setting('vip.turnstile_site_key'))
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
@endpush
