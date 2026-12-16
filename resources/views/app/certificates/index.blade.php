@extends('layouts.app', ['title' => 'Certificates'])

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold">My Certificates</h1>
    <p class="mt-1 text-sm text-white/50">Download a certificate for every course you have finished.</p>
</div>

@if(session('success'))
    <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">{{ session('error') }}</div>
@endif

{{-- Ready to claim: the course is finished but no certificate was issued yet. --}}
@if(count($eligible))
    <div class="mb-6">
        <p class="eyebrow">Ready to claim</p>
        <div class="mt-3 space-y-3">
            @foreach($eligible as $course)
                <div class="card-dark flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                    <div class="min-w-0">
                        <p class="text-lg font-semibold">{{ $course->title }}</p>
                        <p class="mt-1 text-sm text-white/50">All lessons completed — your certificate is ready.</p>
                    </div>
                    <form method="POST" action="{{ route('certificates.store', $course) }}" class="shrink-0">
                        @csrf
                        <button class="btn-gold">Issue certificate →</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Issued certificates --}}
<p class="eyebrow">Issued</p>

@if($issued->count())
    <div class="mt-3 space-y-3">
        @foreach($issued as $certificate)
            <div class="card-dark flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-lg font-semibold">{{ $certificate->course_title }}</p>
                        @if($certificate->isRevoked())
                            <span class="rounded-full bg-red-500/15 px-2 py-0.5 text-[11px] font-semibold text-red-300">Revoked</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-white/50">
                        Issued {{ $certificate->issued_at->format('d M Y') }}
                        · <span class="font-mono text-white/70">{{ $certificate->certificate_number }}</span>
                    </p>
                    <a href="{{ $certificate->verificationUrl() }}" target="_blank" rel="noopener"
                       class="mt-1 inline-block text-xs text-[var(--color-gold)] underline underline-offset-2 hover:opacity-80">
                        View public verification page ↗
                    </a>
                </div>
                <a href="{{ route('certificates.download', $certificate) }}" class="btn-gold shrink-0">Download PDF ↓</a>
            </div>
        @endforeach
    </div>
@else
    <div class="card-dark mt-3 p-8 text-center">
        <p class="text-sm text-white/50">No certificates yet.</p>
        <p class="mt-1 text-sm text-white/40">Finish every lesson in a course to unlock one.</p>
    </div>
@endif
@endsection
