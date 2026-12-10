@extends('layouts.app', ['title' => 'Ticket #'.$ticket->id])

@section('content')
<a href="{{ route('support.index') }}" class="text-xs text-white/50 hover:text-white">← All conversations</a>

<div class="mt-3 mb-4 flex items-center justify-between">
    <div>
        <h1 class="text-xl font-bold">{{ $ticket->subject }}</h1>
        <p class="text-xs text-white/40">#{{ $ticket->id }} · {{ $ticket->statusLabel() }}</p>
    </div>
</div>

@if(session('status'))
    <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
@endif

<div class="space-y-3">
    @foreach($ticket->messages as $m)
        <div class="max-w-[85%] rounded-xl p-4 text-sm {{ $m->isAdminReply() ? 'bg-white/5' : 'ml-auto bg-[var(--color-gold)]/10 border border-[var(--color-gold)]/30' }}">
            <p class="mb-1 text-xs font-semibold {{ $m->isAdminReply() ? 'text-white/60' : 'text-[var(--color-gold)]' }}">
                {{ $m->isAdminReply() ? 'Support Team' : $m->author_name }} · {{ $m->created_at?->format('d M Y H:i') }}
            </p>
            <p class="whitespace-pre-line text-white/90">{{ $m->body }}</p>
        </div>
    @endforeach
</div>

@if(! in_array($ticket->status, ['closed']))
    <form method="POST" action="{{ route('support.reply', $ticket) }}" class="mt-6">@csrf
        <textarea name="message" rows="3" class="field" placeholder="Write a reply…" required></textarea>
        <button class="btn-gold mt-2 !px-5 !py-2 text-xs">Send reply</button>
    </form>
@else
    <p class="mt-6 text-sm text-white/40">This ticket is closed. Open a new ticket if you need more help.</p>
@endif
@endsection
