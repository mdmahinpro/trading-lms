@extends('layouts.public', ['title' => $course->title.' — '.setting('brand.name'), 'metaDescription' => $course->description])

@section('content')
<section class="border-b border-white/10 bg-gradient-to-b from-[#0a0a0a] to-black py-12">
    <div class="container-site grid gap-10 lg:grid-cols-[1fr_400px]">
        {{-- Left: course info --}}
        <div>
            <p class="eyebrow">{{ $course->badge }} @if($course->duration_label)· {{ $course->duration_label }}@endif</p>
            <h1 class="mt-3 text-3xl font-extrabold sm:text-4xl">{{ $course->title }}</h1>
            <p class="mt-2 text-white/55">{{ $course->tagline }}</p>

            @if($batchDate)
                <div class="mt-6 inline-block rounded-xl border border-white/10 bg-white/[0.03] px-5 py-4"
                     x-data="countdown('{{ $batchDate->toIso8601String() }}')">
                    <p class="text-[11px] uppercase tracking-wider text-white/40">Next batch starts in</p>
                    <div class="mt-2 flex gap-2 text-center">
                        @foreach([['days', 'Days'], ['hours', 'Hours'], ['mins', 'Mins'], ['secs', 'Secs']] as [$model, $label])
                            <div class="w-14 rounded-lg bg-black/60 py-2">
                                <p class="text-xl font-bold text-[var(--color-gold)]" x-text="{{ $model }}">00</p>
                                <p class="text-[9px] uppercase text-white/40">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-white/50">{{ $batchDate->format('l, d F Y \a\t g:i A') }} ({{ setting('batch.timezone', 'Asia/Dhaka') }})</p>
                </div>
            @endif

            @if($course->description)
                <p class="mt-6 max-w-2xl text-sm leading-relaxed text-white/65">{{ $course->description }}</p>
            @endif

            {{-- What you'll learn --}}
            @if($course->bullets)
                <div class="mt-8">
                    <h2 class="mb-3 text-lg font-semibold">What you'll learn</h2>
                    <ul class="grid gap-2 sm:grid-cols-2">
                        @foreach($course->bullets as $b)
                            <li class="flex items-start gap-2 text-sm text-white/70"><span class="mt-0.5 text-[var(--color-gold)]">✓</span>{{ $b }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Curriculum --}}
            @if($course->modules->count())
                <div class="mt-10" x-data="{ open: 0 }">
                    <h2 class="mb-3 text-lg font-semibold">Course curriculum</h2>
                    <div class="space-y-2">
                        @foreach($course->modules as $i => $module)
                            <div class="overflow-hidden rounded-xl border border-white/10">
                                <button @click="open = open === {{ $i }} ? null : {{ $i }}" class="flex w-full items-center justify-between bg-white/[0.03] px-4 py-3 text-left">
                                    <span class="text-sm font-semibold">
                                        {{ $module->title }}
                                        @if($module->day_range)<span class="ml-1 text-xs font-normal text-white/40">{{ $module->day_range }}</span>@endif
                                    </span>
                                    <span class="text-xs text-white/40">{{ $module->lessons->count() }} lessons</span>
                                </button>
                                <div x-show="open === {{ $i }}" x-collapse>
                                    <ul class="divide-y divide-white/5">
                                        @foreach($module->lessons as $l)
                                            <li class="flex items-center justify-between px-4 py-2.5 text-sm text-white/60">
                                                <span class="flex items-center gap-2"><span class="text-[var(--color-gold)]">▶</span>{{ $l->title }}</span>
                                                <span class="text-xs text-white/30">{{ $l->durationLabel() }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Instructor --}}
            <div class="mt-10 flex items-center gap-4 rounded-xl border border-white/10 bg-white/[0.02] p-5">
                @if($photo = setting('mentor.photo'))
                    <img src="{{ $photo }}" alt="{{ setting('mentor.name') }}" class="h-16 w-16 rounded-full object-cover">
                @else
                    <span class="flex h-16 w-16 items-center justify-center rounded-full bg-[var(--color-gold)]/20 text-xl font-bold text-[var(--color-gold)]">{{ strtoupper(substr(setting('mentor.name', 'M'), 0, 1)) }}</span>
                @endif
                <div>
                    <p class="text-xs uppercase text-white/40">Your instructor</p>
                    <p class="font-semibold">{{ setting('mentor.name') }}</p>
                    <p class="text-xs text-white/50">{{ setting('mentor.role') }}</p>
                </div>
            </div>
        </div>

        {{-- Right: enrollment card (the ONLY place with Enroll) --}}
        <aside class="h-fit lg:sticky lg:top-24">
            <div class="card-dark p-6">
                <div class="flex items-baseline justify-between">
                    <p class="text-2xl font-bold {{ $course->isFree() ? 'text-emerald-300' : 'text-white' }}">{{ $course->priceLabel() }}</p>
                    @if(! $course->isFree())
                        <p class="text-xs text-white/40">one-time</p>
                    @endif
                </div>

                @if(session('status'))
                    <div class="mt-3 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-xs text-emerald-300">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="mt-3 rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-xs text-red-300">{{ $errors->first() }}</div>
                @endif

                @if($course->status === 'coming_soon')
                    <p class="mt-4 rounded-lg bg-sky-500/10 px-4 py-3 text-center text-sm text-sky-300">Opening soon — follow us on Telegram for the launch.</p>
                    <a href="{{ setting('social.telegram_main', '#') }}" target="_blank" class="btn-gold mt-3 w-full">Join Telegram</a>

                @elseif($hasAccess)
                    <a href="{{ route('learn.show', $course) }}" class="btn-gold mt-5 w-full">Continue learning →</a>

                @elseauth
                    @if($enrollment && $enrollment->status === 'pending')
                        @if($enrollment->payment)
                            {{-- Payment already submitted --}}
                            <div class="mt-4 rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                                Payment submitted ({{ strtoupper($enrollment->payment->method) }} · {{ $enrollment->payment->trx_id }}). Awaiting admin verification.
                            </div>
                        @elseif(! $course->isFree())
                            {{-- Step 2: manual payment form --}}
                            <p class="mt-4 text-xs text-white/50">
                                @if($bkash = setting('payment.bkash_number'))
                                    <b class="text-white">bKash:</b> {{ $bkash }}@endif
                                @if($nagad = setting('payment.nagad_number'))
                                    @if($bkash) · @endif<b class="text-white">Nagad:</b> {{ $nagad }}@endif
                                @if(! $bkash && ! $nagad)<b class="text-white">{{ setting('contact.email') }}</b>@endif
                            </p>
                            <p class="mt-1 text-[11px] text-white/40">{{ setting('payment.instructions') }}</p>
                            <form method="POST" action="{{ route('enroll.payment', $course) }}" enctype="multipart/form-data" class="mt-3 space-y-2">@csrf
                                <select name="method" class="field !py-2 text-sm" required>
                                    <option value="bkash">bKash</option>
                                    <option value="nagad">Nagad</option>
                                    <option value="other">Other</option>
                                </select>
                                <input name="trx_id" class="field !py-2 text-sm" placeholder="Transaction ID (TrxID)" required>
                                <input name="sender_number" class="field !py-2 text-sm" placeholder="Your payment number">
                                <input type="file" name="screenshot" accept="image/*" class="field !py-2 text-xs">
                                <button class="btn-gold w-full">Submit payment</button>
                            </form>
                        @else
                            <div class="mt-4 rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                                Enrollment requested — awaiting admin approval.
                            </div>
                        @endif
                    @else
                        {{-- Step 1: Enroll --}}
                        <form method="POST" action="{{ route('enroll.store', $course) }}" class="mt-4">@csrf
                            <button class="btn-gold w-full">{{ $course->isFree() ? 'Enroll for free' : 'Enroll now' }}</button>
                        </form>
                        <p class="mt-3 text-center text-[11px] text-white/40">
                            {{ $course->isFree() ? 'Free access — admin approval required.' : 'Continue to payment after clicking enroll.' }}
                        </p>
                    @endif

                @else
                    <a href="{{ route('login') }}" class="btn-gold mt-5 w-full">Log in to enroll</a>
                    <p class="mt-3 text-center text-xs text-white/40">
                        New here? <a href="{{ route('register') }}" class="text-[var(--color-gold)]">Create an account</a>
                    </p>
                @endauth

                <ul class="mt-5 space-y-2 border-t border-white/10 pt-4 text-xs text-white/50">
                    <li class="flex items-center gap-2"><span class="text-[var(--color-gold)]">✓</span>Lifetime access to lessons</li>
                    <li class="flex items-center gap-2"><span class="text-[var(--color-gold)]">✓</span>Live market updates & direction</li>
                    <li class="flex items-center gap-2"><span class="text-[var(--color-gold)]">✓</span>Private community access</li>
                    <li class="flex items-center gap-2"><span class="text-[var(--color-gold)]">✓</span>Mentor Q&A support</li>
                </ul>
            </div>
        </aside>
    </div>
</section>
@endsection
