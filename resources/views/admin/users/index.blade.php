@extends('layouts.admin', ['title' => 'Users'])

@section('content')
<div class="mb-5 flex flex-wrap items-center gap-2">
    @foreach(['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $label)
        <a href="{{ route('admin.users.index', ['status' => $k]) }}"
           class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $status === $k ? 'bg-[var(--color-gold)] text-[#121212]' : 'bg-white/5 text-white/60 hover:text-white' }}">
            {{ $label }} <span class="opacity-60">({{ $counts[$k] }})</span>
        </a>
    @endforeach
    <form class="ml-auto" action="{{ route('admin.users.index') }}" method="GET">
        <input type="hidden" name="status" value="{{ $status }}">
        <input name="q" value="{{ request('q') }}" placeholder="Search name / email" class="field !w-56 !py-1.5 text-xs">
    </form>
</div>

<div class="overflow-x-auto rounded-xl border border-white/10 bg-[#111]">
    <table class="w-full text-sm">
        <thead class="border-b border-white/10 text-left text-xs uppercase text-white/40">
            <tr>
                <th class="px-4 py-3">User</th>
                <th class="px-4 py-3">Phone</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Joined</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/5">
            @forelse($users as $user)
                <tr class="hover:bg-white/[0.03]">
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ $user->name }} @if($user->is_admin)<span class="ml-1 rounded bg-[var(--color-gold)]/20 px-1.5 text-[10px] text-[var(--color-gold)]">ADMIN</span>@endif</p>
                        <p class="text-xs text-white/40">{{ $user->email }}</p>
                    </td>
                    <td class="px-4 py-3 text-white/60">{{ $user->phone }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded px-2 py-0.5 text-[11px] {{ $user->status === 'approved' ? 'bg-emerald-500/15 text-emerald-300' : ($user->status === 'rejected' ? 'bg-red-500/15 text-red-300' : 'bg-amber-500/15 text-amber-300') }}">
                            {{ ucfirst($user->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-xs text-white/50">{{ $user->created_at?->format('d M Y') }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-2">
                            @if($user->status === 'pending')
                                <form method="POST" action="{{ route('admin.users.approve', $user) }}">@csrf
                                    <button class="rounded bg-emerald-500/20 px-3 py-1 text-xs text-emerald-300 hover:bg-emerald-500/30">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.users.reject', $user) }}">@csrf
                                    <button class="rounded bg-red-500/20 px-3 py-1 text-xs text-red-300 hover:bg-red-500/30">Reject</button>
                                </form>
                            @elseif($user->status === 'rejected')
                                <form method="POST" action="{{ route('admin.users.approve', $user) }}">@csrf
                                    <button class="rounded bg-emerald-500/20 px-3 py-1 text-xs text-emerald-300">Approve</button>
                                </form>
                            @endif
                            @if($user->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.toggle-admin', $user) }}">@csrf
                                    <button class="rounded bg-white/5 px-3 py-1 text-xs text-white/60 hover:text-white">
                                        {{ $user->is_admin ? 'Remove admin' : 'Make admin' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-white/40">No users found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $users->links() }}</div>
@endsection
