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
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                    @if($logo = setting('brand.logo'))
                        @if(str_ends_with($logo, '.jpg') || str_ends_with($logo, '.jpeg') || str_ends_with($logo, '.png'))
                            @include('partials.picture', [
                                'src' => $logo,
                                'webp' => preg_replace('/\.(jpe?g|png)$/i', '-192.webp', $logo),
                                'alt' => '',
                                'sizes' => '40px',
                                'class' => 'h-10 w-10 shrink-0 rounded-[10px] object-cover ring-1 ring-white/10',
                                'loading' => 'lazy',
                                'attributes' => ['aria-hidden' => 'true'],
                            ])
                        @else
                            <img src="{{ $logo }}" alt="" aria-hidden="true" width="40" height="40" loading="lazy"
                                 class="h-10 w-10 shrink-0 rounded-[10px] object-cover ring-1 ring-white/10">
                        @endif
                    @endif
                    <span class="flex flex-col leading-none">
                        <span class="text-[15px] font-extrabold text-white">{{ setting('brand.name', 'Trust Income Idea') }}</span>
                        <span class="mt-1 text-[9px] font-semibold uppercase tracking-[0.18em] text-[var(--color-gold)]">{{ setting('brand.tagline', 'Professional Forex & Income Education') }}</span>
                    </span>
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
                    <li class="pt-1"><a href="https://trustincomeidea.com" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 hover:text-white">
                        <svg class="h-3.5 w-3.5 text-[var(--color-gold)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 010 18a15 15 0 010-18z"/>
                        </svg>
                        trustincomeidea.com
                    </a></li>
                </ul>
            </div>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-white/10 py-6 text-xs text-white/40 md:flex-row">
            <p>&copy; {{ date('Y') }} {{ setting('brand.name', 'Trust Income Idea') }}. All rights reserved.</p>
            <p>Trading involves risk. No profit is guaranteed.</p>
        </div>
    </div>
</footer>
