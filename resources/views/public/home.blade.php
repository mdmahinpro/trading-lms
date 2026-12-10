@extends('layouts.public', ['title' => setting('brand.name').' — '.setting('brand.tagline'), 'metaDescription' => setting('hero.subtext')])

@section('content')
{{-- ============================= HERO ============================= --}}
<section class="relative overflow-hidden">
    <div class="pointer-events-none absolute -top-40 left-1/2 h-[520px] w-[520px] -translate-x-1/2 rounded-full bg-[var(--color-gold-deep)]/10 blur-3xl"></div>
    <div class="container-site relative py-16 text-center sm:py-24">
        <p class="eyebrow reveal">{{ setting('brand.tagline') }}</p>
        <h1 class="reveal mx-auto mt-4 max-w-4xl text-4xl font-extrabold leading-tight sm:text-5xl lg:text-6xl">
            {{ setting('hero.headline_1') }}
            <span class="text-gold-gradient">{{ setting('hero.headline_2') }}</span>
        </h1>
        <p class="reveal mx-auto mt-5 max-w-xl text-sm leading-relaxed text-white/55">{{ setting('hero.subtext') }}</p>

        {{-- Countdown --}}
        @if($batchDate)
            <div class="reveal mt-8 inline-block" x-data="countdown('{{ $batchDate->toIso8601String() }}')">
                <p class="mb-2 text-[11px] uppercase tracking-[0.2em] text-white/40">Next batch starts in</p>
                <div class="flex justify-center gap-2 sm:gap-3">
                    @foreach([['days', 'Days'], ['hours', 'Hours'], ['mins', 'Mins'], ['secs', 'Secs']] as [$model, $label])
                        <div class="w-16 rounded-xl border border-white/10 bg-white/[0.04] py-3 sm:w-20">
                            <p class="text-2xl font-extrabold text-[var(--color-gold)] sm:text-3xl" x-text="{{ $model }}">00</p>
                            <p class="text-[9px] uppercase tracking-wide text-white/40 sm:text-[10px]">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-white/40">{{ $batchDate->format('l, d F Y') }} · {{ setting('batch.timezone', 'Asia/Dhaka') }}</p>
            </div>
        @endif

        {{-- CTAs: NO Enroll button here (C21). CTA goes to Courses page. --}}
        <div class="reveal mt-8 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('courses.index') }}" class="btn-gold">Explore Courses <span aria-hidden>➔</span></a>
            <a href="{{ setting('social.telegram_main', '#') }}" target="_blank" rel="noopener" class="btn-ghost">
                Join Telegram
            </a>
            @if(setting('hero.whatsapp_url'))
                <a href="{{ setting('hero.whatsapp_url') }}" target="_blank" rel="noopener" class="btn-ghost">WhatsApp</a>
            @endif
        </div>

        {{-- 4 pills --}}
        <div class="reveal mx-auto mt-10 flex max-w-3xl flex-wrap justify-center gap-2">
            @for($i = 1; $i <= 4; $i++)
                @if($pill = setting("pill.$i"))
                    <span class="rounded-full border border-white/10 bg-white/[0.03] px-4 py-2 text-xs font-medium text-white/70">
                        <span class="mr-1.5 text-[var(--color-gold)]">✦</span>{{ $pill }}
                    </span>
                @endif
            @endfor
        </div>

        {{-- Live follower count (from /api/youtube/subscribers) --}}
        <div class="reveal mt-8 flex items-center justify-center gap-2 text-xs text-white/40"
             x-data="{ subs: {{ (int) setting('stat.subscribers', 0) }} }"
             x-init="fetch('/api/youtube/subscribers').then(r=>r.json()).then(d=>{ if(d.subscribers) subs = d.subscribers }).catch(()=>{})">
            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-[var(--color-gold)]"></span>
            <span><span x-text="subs.toLocaleString()">{{ setting('stat.subscribers') }}</span> followers · {{ setting('stat.years') }}+ years of experience</span>
        </div>
    </div>
</section>

{{-- ============================= VIP CHECKER ============================= --}}
<section id="vip" class="border-y border-white/10 bg-[#060606] py-16">
    <div class="container-site grid items-center gap-10 lg:grid-cols-2">
        <div class="reveal">
            <p class="eyebrow">{{ setting('vip.subheading') }}</p>
            <h2 class="mt-3 text-3xl font-extrabold sm:text-4xl">{{ setting('vip.heading') }}</h2>
            <p class="mt-3 text-sm text-white/55">{{ setting('vip.desc') }}</p>
            <ul class="mt-5 space-y-2 text-sm text-white/65">
                <li class="flex items-center gap-2"><span class="text-[var(--color-gold)]">✓</span>Priority access to premium signals</li>
                <li class="flex items-center gap-2"><span class="text-[var(--color-gold)]">✓</span>Exclusive community rewards</li>
                <li class="flex items-center gap-2"><span class="text-[var(--color-gold)]">✓</span>Direct mentor support</li>
            </ul>
        </div>

        <div class="reveal card-dark p-6" x-data="vipChecker()">
            <h3 class="mb-4 text-lg font-semibold">Check your VIP status</h3>
            <form @submit.prevent="check()" class="space-y-3">
                <div>
                    <label class="mb-1 block text-xs text-white/50">Broker</label>
                    <select x-model="form.broker" class="field">
                        @foreach(['exness' => 'Exness', 'quotex' => 'Quotex', 'binance' => 'Binance', 'pocket_option' => 'Pocket Option'] as $v => $label)
                            <option value="{{ $v }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs text-white/50">Account ID</label>
                    <input x-model="form.account_id" class="field" placeholder="Your broker account ID" required>
                </div>
                <div>
                    <label class="mb-1 block text-xs text-white/50">Email</label>
                    <input x-model="form.email" type="email" class="field" placeholder="Email used with us" required>
                </div>

                @if(setting('vip.turnstile_site_key'))
                    <div class="cf-turnstile" data-sitekey="{{ setting('vip.turnstile_site_key') }}"></div>
                @endif

                <button class="btn-gold w-full" :disabled="loading">
                    <span x-text="loading ? 'Verifying…' : 'Check Status'"></span>
                </button>
            </form>

            <div x-show="result" x-cloak x-transition class="mt-4 rounded-lg border px-4 py-3 text-sm"
                 :class="result?.status === 'active' ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200' : 'border-white/15 bg-white/5 text-white/70'">
                <p class="font-semibold" x-text="result?.status === 'active' ? 'VIP Active ✨' : 'Not found'"></p>
                <p class="mt-1 text-xs" x-text="result?.message"></p>
                <template x-if="result?.status === 'active' && result?.telegram">
                    <a :href="result.telegram" target="_blank" class="mt-2 inline-block text-xs font-semibold text-[var(--color-gold)]">Open VIP Telegram →</a>
                </template>
            </div>
            <p class="mt-3 text-[11px] text-white/30">We never share the member list. Results are only Active or Not found.</p>
        </div>
    </div>
</section>

{{-- ============================= STATS ============================= --}}
<section class="py-14">
    <div class="container-site grid grid-cols-2 gap-6 text-center md:grid-cols-4">
        @foreach([
            ['stat.subscribers', 'stat.subscribers_label', '+'],
            ['stat.traders', 'stat.traders_label', '+'],
            ['stat.students', 'stat.students_label', 'K+'],
            ['stat.years', 'stat.years_label', '+'],
        ] as [$numKey, $labelKey, $suffix])
            @php($raw = (int) setting($numKey, 0))
            @php($target = $suffix === 'K+' && $raw < 1000 ? $raw * 1000 : $raw)
            <div class="reveal" x-data="counter({{ $target }})">
                <p class="text-3xl font-extrabold text-gold-gradient sm:text-4xl">
                    <span x-text="display()">{{ $suffix === 'K+' && $raw < 1000 ? $raw.'K' : $raw }}</span>+
                </p>
                <p class="mt-1 text-xs text-white/50">{{ setting($labelKey) }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ============================= SERVICES / COURSES ============================= --}}
<section class="border-t border-white/10 py-16" id="courses">
    <div class="container-site">
        <div class="mb-10 text-center">
            <p class="eyebrow">Our Programs</p>
            <h2 class="mt-2 text-3xl font-extrabold sm:text-4xl">Courses <span class="text-gold-gradient">& Services</span></h2>
        </div>

        <div class="grid gap-6 md:grid-cols-3">
            @foreach($courses->take(3) as $course)
                <article class="reveal card-dark flex flex-col p-6 transition hover:border-[var(--color-gold)]/30">
                    <p class="eyebrow">{{ $course->badge }}</p>
                    <h3 class="mt-2 text-xl font-bold">{{ $course->title }}</h3>
                    <p class="mt-1 text-sm text-white/50">{{ $course->tagline }}</p>
                    <ul class="mt-4 space-y-2 text-sm text-white/65">
                        @foreach(array_slice($course->bullets ?? [], 0, 5) as $b)
                            <li class="flex items-start gap-2"><span class="mt-0.5 text-[var(--color-gold)]">✓</span>{{ $b }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-auto flex items-center justify-between border-t border-white/10 pt-4">
                        <span class="text-sm font-bold {{ $course->isFree() ? 'text-emerald-300' : '' }}">{{ $course->priceLabel() }}</span>
                        {{-- No Enroll button on cards — only "Explore" links (C21) --}}
                        <a href="{{ route('courses.show', $course) }}" class="text-xs font-semibold text-[var(--color-gold)] hover:underline">Explore →</a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================= QUOTE / CAREER ============================= --}}
<section class="border-t border-white/10 py-16">
    <div class="container-site max-w-3xl text-center">
        <p class="reveal text-2xl font-semibold leading-relaxed sm:text-3xl">
            “{{ setting('mentor.quote') }}”
        </p>
        <p class="reveal mt-4 text-sm text-white/50">— {{ setting('mentor.name') }}</p>
        <a href="{{ route('courses.index') }}" class="btn-gold reveal mt-8">Build a Successful Trading Career</a>
    </div>
</section>

{{-- ============================= MENTOR JOURNEY ============================= --}}
<section class="border-t border-white/10 py-16">
    <div class="container-site grid items-center gap-10 lg:grid-cols-2">
        <div class="reveal">
            <p class="eyebrow">Meet Your Mentor</p>
            <h2 class="mt-2 text-3xl font-extrabold">{{ setting('mentor.name') }}</h2>
            <p class="text-sm text-white/50">{{ setting('mentor.role') }}</p>
            <p class="mt-4 text-sm leading-relaxed text-white/65">{{ setting('mentor.bio') }}</p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                @foreach([
                    ['mentor.stat_courses', 'Courses'],
                    ['mentor.stat_students', 'Students'],
                    ['mentor.stat_profit', 'Generated'],
                    ['mentor.stat_experience', 'Experience'],
                ] as [$key, $label])
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
                        <p class="text-lg font-bold text-[var(--color-gold)]">{{ setting($key) }}</p>
                        <p class="text-[11px] uppercase text-white/40">{{ $label }}</p>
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
<section class="border-t border-white/10 py-16">
    <div class="container-site">
        <div class="mb-8 text-center">
            <p class="eyebrow">Getting Started</p>
            <h2 class="mt-2 text-3xl font-extrabold">Open Your Trading Account</h2>
            <p class="mt-2 text-sm text-white/50">Choose the right broker for your trading style.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($brokers as $broker)
                <a href="{{ $broker['url'] ?? '#' }}" target="_blank" rel="noopener"
                   class="reveal card-dark flex flex-col items-center gap-3 p-6 text-center transition hover:border-[var(--color-gold)]/40 hover:shadow-[var(--shadow-gold-sm)]">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/5 text-lg font-bold text-[var(--color-gold)]">{{ strtoupper(substr($broker['name'], 0, 1)) }}</span>
                    <div>
                        <p class="font-semibold">{{ $broker['name'] }}</p>
                        <p class="text-[11px] uppercase text-white/40">{{ $broker['type'] }}</p>
                    </div>
                    <span class="text-xs font-semibold text-[var(--color-gold)]">Open account →</span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================= CONNECT WITH US ============================= --}}
<section class="border-t border-white/10 py-16">
    <div class="container-site">
        <div class="mb-8 text-center">
            <p class="eyebrow">Stay Connected</p>
            <h2 class="mt-2 text-3xl font-extrabold">Connect With Us</h2>
        </div>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
            @foreach([
                ['YouTube', 'social.youtube', 'social.youtube_handle'],
                ['Telegram', 'social.telegram_main', 'social.telegram_personal_id'],
                ['Facebook', 'social.facebook', 'social.facebook_handle'],
                ['TikTok', 'social.tiktok', 'social.tiktok_handle'],
                ['Instagram', 'social.instagram', 'social.instagram_handle'],
                ['Telegram Premium', 'social.telegram_signals', 'social.telegram_public_id'],
            ] as [$label, $urlKey, $handleKey])
                <a href="{{ setting($urlKey, '#') }}" target="_blank" rel="noopener"
                   class="reveal card-dark flex flex-col gap-2 p-5 transition hover:border-[var(--color-gold)]/40">
                    <span class="font-semibold">{{ $label }}</span>
                    <span class="truncate text-xs text-white/40">{{ setting($handleKey) }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================= MONTHLY GIVEAWAY ============================= --}}
@if(setting('giveaway.enabled', '1') === '1')
<section class="border-t border-white/10 py-16">
    <div class="container-site">
        <div class="reveal overflow-hidden rounded-2xl border border-[var(--color-gold)]/20 bg-gradient-to-br from-[var(--color-gold)]/10 to-transparent p-8 sm:p-10">
            <div class="grid items-center gap-6 md:grid-cols-[1fr_auto]">
                <div>
                    <p class="eyebrow">{{ setting('giveaway.date') }}</p>
                    <h2 class="mt-2 text-3xl font-extrabold">{{ setting('giveaway.heading') }}</h2>
                    <p class="mt-2 text-sm text-white/60">{{ setting('giveaway.desc') }}</p>
                    <p class="mt-3 inline-block rounded-full bg-white/10 px-4 py-1.5 text-sm font-semibold">🎁 {{ setting('giveaway.prize') }}</p>
                </div>
                <a href="{{ setting('giveaway.cta_url', '#') }}" target="_blank" rel="noopener" class="btn-gold shrink-0">Join the giveaway →</a>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ============================= INSIDE THE ACADEMY ============================= --}}
<section class="border-t border-white/10 py-16">
    <div class="container-site grid items-center gap-10 lg:grid-cols-2">
        <div class="reveal">
            <p class="eyebrow">Inside the Academy</p>
            <h2 class="mt-2 text-3xl font-extrabold">What You Get Inside</h2>
            <ul class="mt-5 space-y-3 text-sm text-white/70">
                <li class="flex items-start gap-3"><span class="text-[var(--color-gold)]">✓</span><span><b class="text-white">Personalised Experience</b> — guidance matched to your level and goals.</span></li>
                <li class="flex items-start gap-3"><span class="text-[var(--color-gold)]">✓</span><span><b class="text-white">Proven Strategies</b> — structured methods you can backtest and repeat.</span></li>
                <li class="flex items-start gap-3"><span class="text-[var(--color-gold)]">✓</span><span><b class="text-white">Multiple Topics & Classes</b> — from market structure to risk management.</span></li>
            </ul>
            <a href="{{ route('courses.index') }}" class="btn-gold mt-6">See all courses →</a>
        </div>

        <div class="reveal aspect-video overflow-hidden rounded-2xl border border-white/10 bg-black">
            <iframe class="h-full w-full" src="https://www.youtube-nocookie.com/embed/{{ \Illuminate\Support\Str::afterLast(setting('inside.video_url', ''), 'v=') }}?rel=0&modestbranding=1"
                    title="Inside the academy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
        </div>
    </div>
</section>

{{-- ============================= TESTIMONIALS ============================= --}}
<section class="border-t border-white/10 py-16">
    <div class="container-site">
        <div class="mb-8 text-center">
            <p class="eyebrow">Real Student Reviews</p>
            <h2 class="mt-2 text-3xl font-extrabold">{{ setting('testimonials.heading') }}</h2>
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
                    <blockquote class="text-sm leading-relaxed text-white/75">“{{ $t->quote }}”</blockquote>
                    <figcaption class="mt-4 flex items-center gap-3">
                        @if($t->photo)
                            <img src="{{ asset('storage/'.$t->photo) }}" alt="{{ $t->name }}" class="h-9 w-9 rounded-full object-cover">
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
<section class="border-t border-white/10 py-16" id="faq">
    <div class="container-site max-w-3xl">
        <div class="mb-8 text-center">
            <p class="eyebrow">Questions</p>
            <h2 class="mt-2 text-3xl font-extrabold">Frequently Asked Questions</h2>
        </div>
        <div class="space-y-2" x-data="{ open: null }">
            @foreach($faqs as $i => $faq)
                <div class="overflow-hidden rounded-xl border border-white/10">
                    <button @click="open = open === {{ $i }} ? null : {{ $i }}" class="flex w-full items-center justify-between gap-4 bg-white/[0.03] px-5 py-4 text-left text-sm font-medium">
                        <span>{{ $faq->question }}</span>
                        <span class="text-[var(--color-gold)] transition-transform" :class="open === {{ $i }} ? 'rotate-45' : ''">+</span>
                    </button>
                    <div x-show="open === {{ $i }}" x-collapse>
                        <p class="px-5 pb-4 text-sm leading-relaxed text-white/60">{{ $faq->answer }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================= GET IN TOUCH (Email / Ticket / Telegram — NO phone) --}}
<section class="border-t border-white/10 py-16">
    <div class="container-site">
        <div class="mb-8 text-center">
            <p class="eyebrow">Support</p>
            <h2 class="mt-2 text-3xl font-extrabold">Get In Touch</h2>
            <p class="mt-2 text-sm text-white/50">{{ setting('contact.response_time') }} · {{ setting('contact.availability') }}</p>
        </div>
        <div class="grid gap-4 md:grid-cols-3">
            <a href="mailto:{{ setting('contact.email') }}" class="reveal card-dark p-6 transition hover:border-[var(--color-gold)]/40">
                <p class="text-sm font-semibold">✉ Email</p>
                <p class="mt-1 text-xs text-white/50">{{ setting('contact.email') }}</p>
            </a>
            <a href="{{ route('contact') }}" class="reveal card-dark p-6 transition hover:border-[var(--color-gold)]/40">
                <p class="text-sm font-semibold">☏ Support Ticket</p>
                <p class="mt-1 text-xs text-white/50">Open a ticket and track the conversation</p>
            </a>
            <a href="{{ setting('social.telegram_main', '#') }}" target="_blank" rel="noopener" class="reveal card-dark p-6 transition hover:border-[var(--color-gold)]/40">
                <p class="text-sm font-semibold">➤ Telegram</p>
                <p class="mt-1 text-xs text-white/50">{{ setting('social.telegram_public_id') }}</p>
            </a>
        </div>
    </div>
</section>

{{-- ============================= COMMUNITY (2 Telegram + QR) ============================= --}}
<section class="border-t border-white/10 py-16">
    <div class="container-site">
        <div class="mb-8 text-center">
            <p class="eyebrow">Community</p>
            <h2 class="mt-2 text-3xl font-extrabold">Join Our Community</h2>
            <p class="mt-2 text-sm text-white/50">Subscribe to both channels to stay updated.</p>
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
                ➤ Join the discussion group
            </a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
function vipChecker() {
    return {
        form: { broker: 'exness', account_id: '', email: '' },
        loading: false,
        result: null,
        async check() {
            this.loading = true;
            this.result = null;
            const token = document.querySelector('[name="cf-turnstile-response"]')?.value ?? '';
            try {
                const res = await fetch('{{ route('vip.check') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ ...this.form, 'cf-turnstile-response': token }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.result = { status: 'error', message: data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Check failed.') };
                } else {
                    this.result = data;
                }
            } catch (e) {
                this.result = { status: 'error', message: 'Connection error — please try again.' };
            }
            this.loading = false;
        },
    };
}
</script>
@if(setting('vip.turnstile_site_key'))
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
@endpush
