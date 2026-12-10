@php
    $socials = [
        ['icon' => 'youtube', 'url' => setting('social.youtube'), 'label' => 'YouTube'],
        ['icon' => 'instagram', 'url' => setting('social.instagram'), 'label' => 'Instagram'],
        ['icon' => 'tiktok', 'url' => setting('social.tiktok'), 'label' => 'TikTok'],
        ['icon' => 'telegram', 'url' => setting('social.telegram_main'), 'label' => 'Telegram'],
        ['icon' => 'facebook', 'url' => setting('social.facebook'), 'label' => 'Facebook'],
    ];
@endphp

<footer class="border-t border-white/10 bg-black pt-16">
    <div class="container-site">
        <div class="grid gap-10 pb-12 md:grid-cols-4">
            <div class="md:col-span-2">
                <a href="{{ route('home') }}" class="inline-block">
                    @if($logo = setting('brand.logo'))
                        <img src="{{ $logo }}" alt="{{ setting('brand.name') }}" class="h-10 w-auto">
                    @else
                        <span class="text-xl font-extrabold text-gold-gradient">{{ setting('brand.logo_text', 'Trading Path') }}</span>
                    @endif
                </a>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-white/55">{{ setting('footer.about') }}</p>
                <div class="mt-5 flex gap-3">
                    @foreach($socials as $s)
                        @if($s['url'])
                            <a href="{{ $s['url'] }}" target="_blank" rel="noopener" aria-label="{{ $s['label'] }}"
                               class="flex h-9 w-9 items-center justify-center rounded-full border border-white/15 text-white/60 transition hover:border-[var(--color-gold)] hover:text-[var(--color-gold)]">
                                @include('partials.icons.' . $s['icon'])
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            <div>
                <p class="mb-3 text-sm font-semibold">Company</p>
                <ul class="space-y-2 text-sm text-white/55">
                    <li><a href="{{ route('page', 'about') }}" class="hover:text-white">About Us</a></li>
                    <li><a href="{{ route('page', 'terms') }}" class="hover:text-white">Terms & Policies</a></li>
                    <li><a href="{{ route('page', 'privacy') }}" class="hover:text-white">Privacy Policy</a></li>
                    <li><a href="{{ route('courses.index') }}" class="hover:text-white">Courses & Services</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-white">Contact Us</a></li>
                </ul>
            </div>

            <div>
                <p class="mb-3 text-sm font-semibold">Support</p>
                <ul class="space-y-2 text-sm text-white/55">
                    <li class="flex items-center gap-2"><span class="text-[var(--color-gold)]">●</span>{{ setting('contact.response_time') }}</li>
                    <li class="flex items-center gap-2"><span class="text-[var(--color-gold)]">●</span>{{ setting('contact.availability') }}</li>
                    <li class="flex items-center gap-2"><span class="text-[var(--color-gold)]">●</span>Encrypted &amp; secure</li>
                    <li class="pt-1"><a href="mailto:{{ setting('contact.email') }}" class="hover:text-white">{{ setting('contact.email') }}</a></li>
                </ul>
            </div>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-white/10 py-6 text-xs text-white/40 md:flex-row">
            <p>{{ setting('footer.copyright') }}</p>
            <p>Trading involves risk. No profit is guaranteed.</p>
        </div>
    </div>
</footer>
