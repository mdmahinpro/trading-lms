@extends('layouts.public', ['title' => 'Verify Certificate'])

@section('content')
<section class="container-site py-14 sm:py-20">
    <div class="mx-auto max-w-2xl">

        <div class="text-center">
            <p class="eyebrow reveal">Certificate Verification</p>
            <h1 class="reveal mt-3 text-3xl font-extrabold leading-tight sm:text-4xl">
                Check a certificate
            </h1>
            <p class="reveal mx-auto mt-4 max-w-lg text-sm leading-relaxed text-white/55">
                Enter the certificate number printed at the bottom of the certificate to confirm it is
                genuine and has not been revoked.
            </p>
        </div>

        {{-- Result --}}
        @if($certificate)
            @if($certificate->isRevoked())
                <div class="reveal mt-8 rounded-2xl border border-red-500/30 bg-red-500/[0.07] p-6 text-center">
                    <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-red-500/15 text-2xl text-red-300">
                        &#10005;
                    </div>
                    <p class="mt-4 text-lg font-bold text-red-300">Certificate revoked</p>
                    <p class="mt-2 text-sm text-white/60">
                        This certificate was issued on
                        {{ $certificate->issued_at->format('d F Y') }} and has since been revoked.
                    </p>
                    @if($certificate->revoked_reason)
                        <p class="mt-2 text-sm text-white/45">Reason: {{ $certificate->revoked_reason }}</p>
                    @endif
                    <p class="mt-4 font-mono text-xs text-white/40">{{ $certificate->certificate_number }}</p>
                </div>
            @else
                <div class="reveal mt-8 rounded-2xl border border-emerald-500/30 bg-emerald-500/[0.07] p-6 text-center">
                    <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-emerald-500/15 text-2xl text-emerald-300">
                        &#10003;
                    </div>
                    <p class="mt-4 text-lg font-bold text-emerald-300">Valid certificate</p>
                    <p class="mt-2 text-sm text-white/60">
                        This certificate was issued on
                        {{ $certificate->issued_at->format('d F Y') }}.
                    </p>

                    <dl class="mx-auto mt-6 grid max-w-md gap-px overflow-hidden rounded-xl bg-white/10 text-left sm:grid-cols-2">
                        <div class="bg-[#0d0d0d] px-4 py-3">
                            <dt class="text-[10px] uppercase tracking-[0.15em] text-white/40">Issued to</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $certificate->recipient_name }}</dd>
                        </div>
                        <div class="bg-[#0d0d0d] px-4 py-3">
                            <dt class="text-[10px] uppercase tracking-[0.15em] text-white/40">Certificate No</dt>
                            <dd class="mt-1 font-mono text-sm font-semibold">{{ $certificate->certificate_number }}</dd>
                        </div>
                        <div class="bg-[#0d0d0d] px-4 py-3 sm:col-span-2">
                            <dt class="text-[10px] uppercase tracking-[0.15em] text-white/40">Course</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $certificate->course_title }}</dd>
                        </div>
                    </dl>
                </div>
            @endif
        @elseif($number !== '')
            <div class="reveal mt-8 rounded-2xl border border-white/10 bg-white/[0.03] p-6 text-center">
                <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-white/5 text-2xl text-white/40">
                    ?
                </div>
                <p class="mt-4 text-lg font-bold">No certificate found</p>
                <p class="mt-2 text-sm text-white/55">
                    No certificate matches
                    <span class="font-mono text-white/75">{{ $number }}</span>.
                </p>
                <p class="mt-2 text-sm text-white/40">Check the number and try again.</p>
            </div>
        @endif

        {{-- Lookup form --}}
        <form method="GET" action="{{ url('/verify/certificate') }}" class="reveal mt-8">
            <label class="mb-1.5 block text-[10.5px] font-medium text-white/45" for="certificate-number">
                Certificate number
            </label>
            <div class="flex flex-col gap-3 sm:flex-row">
                <input id="certificate-number"
                       name="number"
                       value="{{ $number }}"
                       placeholder="TII-2026-000123"
                       required
                       class="field flex-1">
                <button class="btn-gold shrink-0">Verify</button>
            </div>
            <p class="mt-2 text-[11px] text-white/35">
                The number is printed in the footer of every certificate PDF.
            </p>
        </form>

        <p class="mt-8 text-center text-xs text-white/35">
            Verification confirms the certificate was issued by {{ setting('brand.name', 'Trust Income Idea') }}.
            It does not verify trading results or financial performance.
        </p>
    </div>
</section>
@endsection
