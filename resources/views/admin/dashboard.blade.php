@extends('layouts.admin', ['title' => 'Dashboard', 'subtitle' => 'What needs your attention'])

@section('content')
@php
    $cards = [
        ['label' => 'Pending Users', 'count' => $stats['pending_users'], 'route' => 'admin.users.index', 'qs' => 'status=pending', 'color' => '#fbbf24'],
        ['label' => 'Pending Enrollments', 'count' => $stats['pending_enrollments'], 'route' => 'admin.enrollments.index', 'qs' => 'status=pending', 'color' => '#38bdf8'],
        ['label' => 'Payments to Verify', 'count' => $stats['pending_payments'], 'route' => 'admin.enrollments.index', 'qs' => 'status=pending', 'color' => '#22c55e'],
        ['label' => 'Open Tickets', 'count' => $stats['open_tickets'], 'route' => 'admin.tickets.index', 'qs' => 'status=open', 'color' => '#f472b6'],
        ['label' => 'New Messages', 'count' => $stats['new_messages'], 'route' => 'admin.messages.index', 'qs' => '', 'color' => '#a78bfa'],
        ['label' => 'Approved Users', 'count' => $stats['approved_users'], 'route' => 'admin.users.index', 'qs' => 'status=approved', 'color' => '#ffffff'],
    ];

    // Only surface the failure card when something actually failed.
    if (($stats['failed_jobs'] ?? 0) > 0) {
        $cards[] = ['label' => 'Failed Jobs (mail)', 'count' => $stats['failed_jobs'], 'route' => 'admin.messages.index', 'qs' => '', 'color' => '#ef4444'];
    }
@endphp
<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
    @foreach($cards as $card)
        <a href="{{ route($card['route']) }}{{ $card['qs'] ? '?' . $card['qs'] : '' }}" class="admin-stat group">
            {{-- A soft tinted wash that lifts on hover --}}
            <span class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full opacity-[0.07] blur-2xl transition-opacity duration-300 group-hover:opacity-20"
                  style="background: {{ $card['color'] }}"></span>
            <span class="admin-stat-label">{{ $card['label'] }}</span>
            <span class="admin-stat-value block" style="color: {{ $card['color'] }}">{{ $card['count'] }}</span>
            <span class="mt-3 inline-flex items-center gap-1 text-[11px] font-medium text-white/35 transition-colors group-hover:text-white/70">
                Review
                <span class="transition-transform duration-200 group-hover:translate-x-0.5">→</span>
            </span>
        </a>
    @endforeach
</div>

<div class="mt-5 grid gap-4 lg:grid-cols-2">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <h2 class="admin-panel-title">Recent signups</h2>
            <a href="{{ route('admin.users.index') }}" class="text-[11px] text-white/40 transition hover:text-[var(--color-gold)]">View all →</a>
        </div>
        <div class="admin-panel-body space-y-2">
            @forelse($recentUsers as $u)
                <a href="{{ route('admin.users.index') }}" class="admin-row">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white/[0.06] text-[11px] font-bold text-white/60">
                        {{ strtoupper(substr($u->name, 0, 1)) }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[13px] font-medium">{{ $u->name }}</span>
                        <span class="block truncate text-[11px] text-white/40">{{ $u->email }}</span>
                    </span>
                    <span class="shrink-0 rounded px-2 py-0.5 text-[10px] font-semibold {{ $u->status === 'approved' ? 'bg-emerald-500/15 text-emerald-300' : ($u->status === 'rejected' ? 'bg-red-500/15 text-red-300' : 'bg-amber-500/15 text-amber-300') }}">
                        {{ ucfirst($u->status) }}
                    </span>
                </a>
            @empty
                <p class="py-6 text-center text-[13px] text-white/35">No users yet.</p>
            @endforelse
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-head">
            <h2 class="admin-panel-title">Recent enrollments</h2>
            <a href="{{ route('admin.enrollments.index') }}" class="text-[11px] text-white/40 transition hover:text-[var(--color-gold)]">View all →</a>
        </div>
        <div class="admin-panel-body space-y-2">
            @forelse($recentEnrollments as $e)
                <a href="{{ route('admin.enrollments.index') }}" class="admin-row">
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[13px] font-medium">{{ $e->user?->name ?? 'Unknown' }}</span>
                        <span class="block truncate text-[11px] text-white/40">{{ $e->course?->title ?? '—' }}</span>
                    </span>
                    <span class="shrink-0 rounded px-2 py-0.5 text-[10px] font-semibold {{ $e->status === 'approved' ? 'bg-emerald-500/15 text-emerald-300' : ($e->status === 'rejected' ? 'bg-red-500/15 text-red-300' : 'bg-amber-500/15 text-amber-300') }}">
                        {{ ucfirst($e->status) }}
                    </span>
                </a>
            @empty
                <p class="py-6 text-center text-[13px] text-white/35">No enrollments yet.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="admin-panel mt-4">
    <div class="admin-panel-head">
        <h2 class="admin-panel-title">Open tickets</h2>
        <a href="{{ route('admin.tickets.index') }}" class="text-[11px] text-white/40 transition hover:text-[var(--color-gold)]">View all →</a>
    </div>
    <div class="admin-panel-body space-y-2">
        @forelse($openTickets as $t)
            <a href="{{ route('admin.tickets.show', $t) }}" class="admin-row">
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[13px] font-medium">{{ $t->subject }}</span>
                    <span class="block truncate text-[11px] text-white/40">{{ $t->ownerName() }}</span>
                </span>
                <span class="shrink-0 rounded bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold text-amber-300">{{ $t->statusLabel() }}</span>
            </a>
        @empty
            <p class="py-6 text-center text-[13px] text-white/35">No open tickets.</p>
        @endforelse
    </div>
</section>

@if(($stats['failed_jobs'] ?? 0) > 0)
    <section class="mt-4 rounded-2xl border border-red-500/25 bg-red-500/[0.06] p-5">
        <h2 class="mb-1 text-sm font-semibold text-red-300">Failed background jobs</h2>
        <p class="mb-4 text-[11px] text-white/50">
            These emails could not be sent. Check the mail settings and retry with
            <code class="text-white/70">php artisan queue:retry</code>.
        </p>
        <div class="space-y-2">
            @foreach($recentFailures as $f)
                <div class="rounded-lg bg-black/30 px-3 py-2 text-[11px]">
                    <p class="text-red-300">{{ str($f->exception)->before("\n")->limit(160) }}</p>
                    <p class="mt-1 text-white/35">{{ $f->failed_at }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endif
@endsection
