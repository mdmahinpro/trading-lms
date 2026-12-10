@extends('layouts.admin', ['title' => 'Support Tickets'])

@section('content')
<div class="mb-5 flex flex-wrap gap-2">
    @foreach(['all' => 'All', 'open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $k => $label)
        <a href="{{ route('admin.tickets.index', ['status' => $k]) }}"
           class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $status === $k ? 'bg-[var(--color-gold)] text-[#121212]' : 'bg-white/5 text-white/60 hover:text-white' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="overflow-x-auto rounded-xl border border-white/10 bg-[#111]">
    <table class="w-full text-sm">
        <thead class="border-b border-white/10 text-left text-xs uppercase text-white/40">
            <tr>
                <th class="px-4 py-3">Ticket</th>
                <th class="px-4 py-3">From</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Created</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/5">
            @forelse($tickets as $t)
                <tr class="hover:bg-white/[0.03]">
                    <td class="px-4 py-3">
                        <p class="font-medium">#{{ $t->id }} — {{ $t->subject }}</p>
                        <p class="text-xs text-white/40">{{ $t->messages_count }} message(s)</p>
                    </td>
                    <td class="px-4 py-3 text-xs">
                        <p>{{ $t->ownerName() }}</p>
                        <p class="text-white/40">{{ $t->user?->email ?? $t->guest_email }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <span class="rounded px-2 py-0.5 text-[11px] {{ $t->status === 'open' ? 'bg-amber-500/15 text-amber-300' : ($t->status === 'in_progress' ? 'bg-sky-500/15 text-sky-300' : ($t->status === 'resolved' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-white/10 text-white/50')) }}">
                            {{ $t->statusLabel() }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-xs text-white/50">{{ $t->created_at?->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.tickets.show', $t) }}" class="rounded bg-white/5 px-3 py-1 text-xs text-white/60 hover:text-white">Open</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-white/40">No tickets.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
