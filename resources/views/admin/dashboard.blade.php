@php
    $cards = [
        ['Pending Users', $stats['pending_users'], 'admin.users.index', 'status=pending', '#fbbf24'],
        ['Pending Enrollments', $stats['pending_enrollments'], 'admin.enrollments.index', 'status=pending', '#38bdf8'],
        ['Payments to Verify', $stats['pending_payments'], 'admin.enrollments.index', 'status=pending', '#22c55e'],
        ['Open Tickets', $stats['open_tickets'], 'admin.tickets.index', 'status=open', '#f472b6'],
        ['New Messages', $stats['new_messages'], 'admin.messages.index', '', '#a78bfa'],
        ['Approved Users', $stats['approved_users'], 'admin.users.index', 'status=approved', '#ffffff'],
    ];
@endphp

@extends('layouts.admin', ['title' => 'Dashboard'])

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($cards as [$label, $count, $route, $qs, $color])
        <a href="{{ route($route) }}{{ $qs ? '?'.$qs : '' }}"
           class="rounded-xl border border-white/10 bg-[#111] p-5 transition hover:border-[var(--color-gold)]/40">
            <p class="text-xs uppercase tracking-wide text-white/50">{{ $label }}</p>
            <p class="mt-2 text-3xl font-bold" style="color: {{ $color }}">{{ $count }}</p>
        </a>
    @endforeach
</div>

<div class="mt-8 grid gap-6 lg:grid-cols-2">
    <div class="rounded-xl border border-white/10 bg-[#111] p-5">
        <h2 class="mb-4 text-sm font-semibold">Recent signups</h2>
        <div class="space-y-2">
            @forelse($recentUsers as $u)
                <div class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-2 text-sm">
                    <div>
                        <p class="font-medium">{{ $u->name }}</p>
                        <p class="text-xs text-white/40">{{ $u->email }}</p>
                    </div>
                    <span class="rounded px-2 py-0.5 text-[11px] {{ $u->status === 'approved' ? 'bg-emerald-500/15 text-emerald-300' : ($u->status === 'rejected' ? 'bg-red-500/15 text-red-300' : 'bg-amber-500/15 text-amber-300') }}">
                        {{ ucfirst($u->status) }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-white/40">No users yet.</p>
            @endforelse
        </div>
    </div>

    <div class="rounded-xl border border-white/10 bg-[#111] p-5">
        <h2 class="mb-4 text-sm font-semibold">Recent enrollments</h2>
        <div class="space-y-2">
            @forelse($recentEnrollments as $e)
                <div class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-2 text-sm">
                    <div>
                        <p class="font-medium">{{ $e->user?->name }}</p>
                        <p class="text-xs text-white/40">{{ $e->course?->title }}</p>
                    </div>
                    <span class="rounded px-2 py-0.5 text-[11px] {{ $e->status === 'approved' ? 'bg-emerald-500/15 text-emerald-300' : ($e->status === 'rejected' ? 'bg-red-500/15 text-red-300' : 'bg-amber-500/15 text-amber-300') }}">
                        {{ ucfirst($e->status) }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-white/40">No enrollments yet.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="mt-6 rounded-xl border border-white/10 bg-[#111] p-5">
    <h2 class="mb-4 text-sm font-semibold">Open tickets</h2>
    <div class="space-y-2">
        @forelse($openTickets as $t)
            <a href="{{ route('admin.tickets.show', $t) }}" class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-2 text-sm hover:bg-white/10">
                <div>
                    <p class="font-medium">{{ $t->subject }}</p>
                    <p class="text-xs text-white/40">{{ $t->ownerName() }}</p>
                </div>
                <span class="rounded bg-amber-500/15 px-2 py-0.5 text-[11px] text-amber-300">{{ $t->statusLabel() }}</span>
            </a>
        @empty
            <p class="text-sm text-white/40">No open tickets.</p>
        @endforelse
    </div>
</div>
@endsection
