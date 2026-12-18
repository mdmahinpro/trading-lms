@extends('layouts.admin', ['title' => 'Enrollments & Payments'])

@section('content')
<div class="mb-5 flex flex-wrap items-center gap-2">
    @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $label)
        <a href="{{ route('admin.enrollments.index', ['status' => $k]) }}"
           class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $status === $k ? 'bg-[var(--color-gold)] text-[#121212]' : 'bg-white/5 text-white/60 hover:text-white' }}">
            {{ $label }}
        </a>
    @endforeach
    <p class="ml-auto text-xs text-white/40">Paid courses require a verified payment before approval.</p>
</div>

<div class="space-y-3">
    @forelse($enrollments as $e)
        <div class="rounded-xl border border-white/10 bg-[#111] p-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-medium">{{ $e->user?->name }} <span class="text-white/40">→</span> {{ $e->course?->title }}</p>
                    <p class="text-xs text-white/40">{{ $e->user?->email }} · {{ $e->created_at?->format('d M Y H:i') }}</p>
                    <p class="mt-1 text-xs">
                        Course price:
                        <span class="font-semibold {{ $e->course?->isFree() ? 'text-emerald-300' : 'text-white' }}">{{ $e->course?->priceLabel() }}</span>
                    </p>
                </div>
                <span class="rounded px-2 py-0.5 text-[11px] {{ $e->status === 'approved' ? 'bg-emerald-500/15 text-emerald-300' : ($e->status === 'rejected' ? 'bg-red-500/15 text-red-300' : 'bg-amber-500/15 text-amber-300') }}">
                    {{ ucfirst($e->status) }}
                </span>
            </div>

            @if($p = $e->payment)
                <div class="mt-3 rounded-lg border border-white/10 bg-black/40 p-3 text-xs">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                        <span>Method: <b class="uppercase">{{ $p->method }}</b></span>
                        <span>TrxID: <b>{{ $p->trx_id }}</b></span>
                        <span>Sender: {{ $p->sender_number ?: '—' }}</span>
                        <span>Amount: <b>{{ $p->amount }}</b></span>
                        <span>Status:
                            <b class="{{ $p->status === 'verified' ? 'text-emerald-300' : ($p->status === 'rejected' ? 'text-red-300' : 'text-amber-300') }}">{{ ucfirst($p->status) }}</b>
                        </span>
                        @if($p->screenshot)
                            @php($shot = uploaded_image($p->screenshot))
                            <a href="{{ $shot['src'] }}" target="_blank" class="text-[var(--color-gold)] underline">View screenshot</a>
                        @endif
                    </div>
                    @if($p->status === 'pending')
                        <div class="mt-2 flex gap-2">
                            <form method="POST" action="{{ route('admin.payments.verify', $p) }}">@csrf
                                <button class="rounded bg-emerald-500/20 px-3 py-1 text-emerald-300 hover:bg-emerald-500/30">Verify payment</button>
                            </form>
                            <form method="POST" action="{{ route('admin.payments.reject', $p) }}">@csrf
                                <button class="rounded bg-red-500/20 px-3 py-1 text-red-300 hover:bg-red-500/30">Reject payment</button>
                            </form>
                        </div>
                    @endif
                </div>
            @endif

            @if($e->status === 'pending')
                <div class="mt-3 flex gap-2">
                    <form method="POST" action="{{ route('admin.enrollments.approve', $e) }}">@csrf
                        <button class="rounded bg-[var(--color-gold)] px-4 py-1.5 text-xs font-semibold text-[#121212]">Approve enrollment</button>
                    </form>
                    <form method="POST" action="{{ route('admin.enrollments.reject', $e) }}">@csrf
                        <button class="rounded bg-white/5 px-4 py-1.5 text-xs text-white/60 hover:text-white">Reject</button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <p class="rounded-xl border border-white/10 bg-[#111] p-8 text-center text-sm text-white/40">No enrollments in this filter.</p>
    @endforelse
</div>

<div class="mt-4">{{ $enrollments->links() }}</div>
@endsection
