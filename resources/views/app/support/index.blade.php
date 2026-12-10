@extends('layouts.app', ['title' => 'Support'])

@section('content')
@php($current = request('tab', 'conversations'))
<div x-data="{ tab: '{{ $current }}' }">
    <div class="mb-5 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Support</h1>
        <div class="flex rounded-lg border border-white/10 p-1 text-xs">
            <button @click="tab = 'conversations'" :class="tab === 'conversations' ? 'bg-[var(--color-gold)] text-[#121212]' : 'text-white/60'" class="rounded-md px-3 py-1.5 font-semibold">Conversations</button>
            <button @click="tab = 'new'" :class="tab === 'new' ? 'bg-[var(--color-gold)] text-[#121212]' : 'text-white/60'" class="rounded-md px-3 py-1.5 font-semibold">New Ticket</button>
        </div>
    </div>

    @if(session('status'))
        <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
    @endif

    {{-- Conversations --}}
    <div x-show="tab === 'conversations'">
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach(['' => 'All', 'open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $k => $label)
                <a href="{{ route('support.index', array_filter(['status' => $k])) }}"
                   class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ ($status ?? '') === $k ? 'bg-[var(--color-gold)] text-[#121212]' : 'bg-white/5 text-white/60 hover:text-white' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="space-y-2">
            @forelse($tickets as $t)
                <a href="{{ route('support.show', $t) }}" class="card-dark flex items-center justify-between p-4 hover:border-white/25">
                    <div>
                        <p class="font-medium">{{ $t->subject }}</p>
                        <p class="text-xs text-white/40">{{ $t->messages_count }} message(s) · {{ $t->created_at?->diffForHumans() }}</p>
                    </div>
                    <span class="rounded px-2 py-0.5 text-[11px] {{ $t->status === 'open' ? 'bg-amber-500/15 text-amber-300' : ($t->status === 'in_progress' ? 'bg-sky-500/15 text-sky-300' : ($t->status === 'resolved' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-white/10 text-white/50')) }}">{{ $t->statusLabel() }}</span>
                </a>
            @empty
                <div class="card-dark p-8 text-center">
                    <p class="text-sm text-white/50">Your conversations live here.</p>
                    <button @click="tab = 'new'" class="btn-gold mt-4 !px-4 !py-2 text-xs">Open a ticket</button>
                </div>
            @endforelse
        </div>
    </div>

    {{-- New ticket --}}
    <div x-show="tab === 'new'" x-cloak>
        <form method="POST" action="{{ route('support.store') }}" class="card-dark space-y-3 p-6">@csrf
            <div>
                <label class="mb-1 block text-xs text-white/50">Subject</label>
                <input name="subject" class="field" placeholder="What do you need help with?" required>
            </div>
            <div>
                <label class="mb-1 block text-xs text-white/50">Message</label>
                <textarea name="message" rows="6" class="field" required></textarea>
            </div>
            <button class="btn-gold !px-5 !py-2.5 text-xs">Submit ticket</button>
        </form>
    </div>
</div>
@endsection
