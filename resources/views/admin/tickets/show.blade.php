@extends('layouts.admin', ['title' => 'Ticket #'.$ticket->id])

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-lg font-semibold">{{ $ticket->subject }}</h2>
        <p class="text-xs text-white/40">{{ $ticket->ownerName() }} · {{ $ticket->user?->email ?? $ticket->guest_email }}</p>
    </div>
    <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}" class="flex items-center gap-2">@csrf
        <select name="status" class="field-select !w-36 !py-1.5 text-xs">
            @foreach(['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $v => $l)
                <option value="{{ $v }}" @selected($ticket->status === $v)>{{ $l }}</option>
            @endforeach
        </select>
        <button class="rounded bg-white/10 px-3 py-1.5 text-xs">Update</button>
    </form>
</div>

<div class="space-y-3">
    @foreach($ticket->messages as $m)
        <div class="max-w-[85%] rounded-xl p-4 text-sm {{ $m->isAdminReply() ? 'ml-auto bg-[var(--color-gold)]/10 border border-[var(--color-gold)]/30' : 'bg-white/5' }}">
            <p class="mb-1 text-xs font-semibold {{ $m->isAdminReply() ? 'text-[var(--color-gold)]' : 'text-white/60' }}">
                {{ $m->author_name }} · {{ $m->created_at?->format('d M Y H:i') }}
            </p>
            <p class="whitespace-pre-line text-white/90">{{ $m->body }}</p>
        </div>
    @endforeach
</div>

<form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" class="mt-6">@csrf
    <textarea name="message" rows="4" class="field" placeholder="Write a reply…" required></textarea>
    <button class="btn-gold mt-2 !px-5 !py-2 text-xs">Send reply</button>
</form>
@endsection
