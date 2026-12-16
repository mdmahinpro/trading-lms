@extends('layouts.app', ['title' => 'Billing'])

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Billing &amp; Receipts</h1>
            <p class="mt-1 text-sm text-white/50">
                Every payment you have made, with a printable receipt for each completed purchase.
            </p>
        </div>
    </div>

    @if(session('status'))
        <div class="mt-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mt-4 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mt-6 space-y-3">
        @forelse($enrollments as $enrollment)
            @php
                $payment = $enrollment->payment;
                $isPaid = $payment && $payment->status === 'verified' && $enrollment->status === \App\Models\Enrollment::APPROVED;
                $isFree = $enrollment->course->isFree();
            @endphp

            <div class="card-dark flex flex-wrap items-center justify-between gap-4 p-5">
                <div class="min-w-0">
                    <p class="font-semibold">{{ $enrollment->course->title }}</p>
                    <p class="mt-1 text-xs text-white/45">
                        Enrolled {{ $enrollment->created_at->format('d M Y') }}
                        @if($payment && $payment->method)
                            · Paid via {{ ucfirst($payment->method) }}
                            @if($payment->trx_id)
                                ({{ $payment->trx_id }})
                            @endif
                        @endif
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @if($isPaid)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 text-[11px] font-semibold text-emerald-300">
                                ✓ Paid &amp; verified
                            </span>
                        @elseif($payment->status === 'rejected')
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-red-500/30 bg-red-500/10 px-2.5 py-1 text-[11px] font-semibold text-red-300">
                                ✕ Payment rejected
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 text-[11px] font-semibold text-amber-300">
                                ◷ Awaiting verification
                            </span>
                        @endif
                        @if($enrollment->status === \App\Models\Enrollment::APPROVED)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-2.5 py-1 text-[11px] font-semibold text-white/70">
                                Course active
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <p class="text-lg font-bold text-[var(--color-gold)]">
                            {{ $isFree ? 'Free' : '$'.number_format((float) $payment->amount, 2) }}
                        </p>
                        @if($isPaid)
                            <a href="{{ route('billing.receipt', $enrollment) }}"
                               class="text-xs text-white/50 underline decoration-white/25 underline-offset-4 hover:text-white">
                                View receipt
                            </a>
                        @else
                            <p class="text-[11px] text-white/35">Receipt available after verification</p>
                        @endif
                    </div>

                    @if($isPaid)
                        <a href="{{ route('billing.receipt', $enrollment) }}" class="btn-gold !px-5 !py-2.5 text-xs">
                            Receipt
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="card-dark p-8 text-center">
                <p class="text-sm text-white/60">You have no payments yet.</p>
                <a href="{{ route('courses.index') }}" class="btn-gold mt-4 !px-5 !py-2.5 text-xs">Browse courses →</a>
            </div>
        @endforelse
    </div>
@endsection
