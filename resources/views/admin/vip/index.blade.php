@extends('layouts.admin', ['title' => 'VIP Members'])

@section('content')
<div class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <div>
        <form method="GET" class="mb-4 flex flex-wrap gap-2">
            <input name="q" value="{{ $search }}" placeholder="Search account ID / email" class="field !w-64 !py-2 text-sm">
            <select name="broker" class="field-select !w-40 !py-2 text-sm" onchange="this.form.submit()">
                <option value="">All brokers</option>
                @foreach($brokers as $b)
                    <option value="{{ $b }}" @selected($activeBroker === $b)>{{ ucfirst($b) }}</option>
                @endforeach
            </select>
            <button class="rounded bg-white/10 px-4 py-2 text-sm">Filter</button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-white/10 bg-[#111]">
            <table class="w-full text-sm">
                <thead class="border-b border-white/10 text-left text-xs uppercase text-white/40">
                    <tr>
                        <th class="px-4 py-3">Broker</th>
                        <th class="px-4 py-3">Account ID</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($members as $m)
                        <tr class="hover:bg-white/[0.03]">
                            <td class="px-4 py-2 capitalize">{{ $m->broker }}</td>
                            <td class="px-4 py-2 font-mono text-xs">{{ $m->account_id }}</td>
                            <td class="px-4 py-2 text-xs">{{ $m->email }}</td>
                            <td class="px-4 py-2">
                                <form method="POST" action="{{ route('admin.vip.update', $m) }}" class="flex items-center gap-1">@csrf @method('PUT')
                                    <select name="status" class="field-select !w-24 !py-1 text-[11px]" onchange="this.form.submit()">
                                        <option value="active" @selected($m->status === 'active')>Active</option>
                                        <option value="inactive" @selected($m->status === 'inactive')>Inactive</option>
                                    </select>
                                    <input type="hidden" name="member_label" value="{{ $m->member_label }}">
                                </form>
                            </td>
                            <td class="px-4 py-2 text-right">
                                <form method="POST" action="{{ route('admin.vip.destroy', $m) }}" onsubmit="return confirm('Remove VIP member?')">@csrf @method('DELETE')
                                    <button class="text-xs text-red-400/70 hover:text-red-400">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-white/40">No VIP members yet. Import a CSV to get started.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $members->links() }}</div>
    </div>

    <div class="space-y-4">
        <div class="rounded-xl border border-white/10 bg-[#111] p-5">
            <h2 class="mb-3 text-sm font-semibold">Import CSV</h2>
            <p class="mb-3 text-xs text-white/50">Columns: <code class="text-[var(--color-gold)]">broker, account_id, email, status, member_label</code> (only account_id + email required).</p>
            <form method="POST" action="{{ route('admin.vip.import') }}" enctype="multipart/form-data" class="space-y-2">@csrf
                <input type="file" name="file" accept=".csv,.txt" class="field !py-2 text-xs" required>
                <button class="btn-gold w-full !py-2 text-xs">Import members</button>
            </form>
        </div>

        <div class="rounded-xl border border-white/10 bg-[#111] p-5">
            <h2 class="mb-3 text-sm font-semibold">Add one member</h2>
            <form method="POST" action="{{ route('admin.vip.store') }}" class="space-y-2">@csrf
                <select name="broker" class="field-select !py-2 text-xs">
                    @foreach(['exness','quotex','binance','pocket_option','other'] as $b)
                        <option value="{{ $b }}">{{ ucfirst(str_replace('_', ' ', $b)) }}</option>
                    @endforeach
                </select>
                <input name="account_id" class="field !py-2 text-xs" placeholder="Account ID" required>
                <input name="email" type="email" class="field !py-2 text-xs" placeholder="Email" required>
                <input name="member_label" class="field !py-2 text-xs" placeholder="Label (e.g. VIP Member)">
                <select name="status" class="field-select !py-2 text-xs">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <button class="btn-gold w-full !py-2 text-xs">Add member</button>
            </form>
        </div>
    </div>
</div>
@endsection
