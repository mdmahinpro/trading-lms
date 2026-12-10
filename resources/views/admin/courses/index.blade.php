@extends('layouts.admin', ['title' => 'Courses'])

@section('content')
<div class="mb-5 flex items-center justify-between">
    <p class="text-sm text-white/50">Free courses appear first on the public Courses page automatically.</p>
    <a href="{{ route('admin.courses.create') }}" class="btn-gold !px-4 !py-2 text-xs">+ New course</a>
</div>

<div class="overflow-x-auto rounded-xl border border-white/10 bg-[#111]">
    <table class="w-full text-sm">
        <thead class="border-b border-white/10 text-left text-xs uppercase text-white/40">
            <tr>
                <th class="px-4 py-3">Course</th>
                <th class="px-4 py-3">Price</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Modules</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/5">
            @foreach($courses as $c)
                <tr class="hover:bg-white/[0.03]">
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ $c->title }}</p>
                        <p class="text-xs text-white/40">{{ $c->badge }} · {{ $c->duration_label }}</p>
                    </td>
                    <td class="px-4 py-3">{{ $c->priceLabel() }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded px-2 py-0.5 text-[11px] {{ $c->status === 'published' ? 'bg-emerald-500/15 text-emerald-300' : ($c->status === 'coming_soon' ? 'bg-sky-500/15 text-sky-300' : 'bg-white/10 text-white/50') }}">
                            {{ ucfirst(str_replace('_', ' ', $c->status)) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-white/60">{{ $c->modules_count }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('courses.show', $c) }}" target="_blank" class="rounded bg-white/5 px-3 py-1 text-xs text-white/60 hover:text-white">View</a>
                            <a href="{{ route('admin.courses.edit', $c) }}" class="rounded bg-white/5 px-3 py-1 text-xs text-white/60 hover:text-white">Edit</a>
                            <form method="POST" action="{{ route('admin.courses.destroy', $c) }}" onsubmit="return confirm('Delete this course and all its lessons?')">@csrf @method('DELETE')
                                <button class="rounded bg-red-500/15 px-3 py-1 text-xs text-red-300">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
