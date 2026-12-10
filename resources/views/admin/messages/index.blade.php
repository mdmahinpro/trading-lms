@extends('layouts.admin', ['title' => 'Contact Messages'])

@section('content')
<div class="space-y-3">
    @forelse($messages as $m)
        <div class="rounded-xl border border-white/10 bg-[#111] p-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-medium">{{ $m->subject ?: '(no subject)' }}</p>
                    <p class="text-xs text-white/40">{{ $m->name }} · {{ $m->email }} · {{ $m->created_at?->format('d M Y H:i') }}</p>
                </div>
                <span class="rounded px-2 py-0.5 text-[10px] {{ $m->handled ? 'bg-emerald-500/15 text-emerald-300' : 'bg-amber-500/15 text-amber-300' }}">
                    {{ $m->handled ? 'Handled' : 'New' }}
                </span>
            </div>
            <p class="mt-2 whitespace-pre-line text-sm text-white/70">{{ $m->message }}</p>
            <form method="POST" action="{{ route('admin.messages.toggle', $m) }}" class="mt-2">@csrf
                <button class="rounded bg-white/5 px-3 py-1 text-xs text-white/60 hover:text-white">{{ $m->handled ? 'Mark as new' : 'Mark handled' }}</button>
            </form>
        </div>
    @empty
        <p class="rounded-xl border border-white/10 bg-[#111] p-8 text-center text-sm text-white/40">No messages.</p>
    @endforelse
</div>
<div class="mt-4">{{ $messages->links() }}</div>
@endsection
