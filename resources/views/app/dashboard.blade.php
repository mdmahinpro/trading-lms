@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold">Welcome back, {{ explode(' ', auth()->user()->name)[0] }}!</h1>
    <p class="mt-1 text-sm text-white/50">Pick up where you left off.</p>
</div>

@if(session('status'))
    <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
@endif

{{-- Stats --}}
<div class="grid gap-3 sm:grid-cols-4">
    @foreach([
        ['Total Courses', $stats['courses']],
        ['Completed', $stats['completed']],
        ['Watch Time', $stats['watch']],
        ['Certificates', $stats['certificates']],
    ] as [$label, $value])
        <div class="card-dark p-4">
            <p class="text-[11px] uppercase tracking-wide text-white/40">{{ $label }}</p>
            <p class="mt-1 text-2xl font-bold text-[var(--color-gold)]">{{ $value }}</p>
        </div>
    @endforeach
</div>

{{-- Continue learning --}}
@if($myCourses->count())
    @php($next = $myCourses->firstWhere(fn ($c) => $c['next']))
    @if($next)
        <div class="card-dark mt-6 flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
            <div>
                <p class="eyebrow">Continue Learning</p>
                <p class="mt-1 text-lg font-semibold">{{ $next['course']->title }}</p>
                <p class="text-sm text-white/50">Next: {{ $next['next']->title }} · {{ $next['done'] }}/{{ $next['total'] }} lessons done</p>
            </div>
            <a href="{{ route('learn.lesson', [$next['course'], $next['next']]) }}" class="btn-gold shrink-0">Resume →</a>
        </div>
    @endif
@endif

{{-- My courses --}}
<h2 class="mt-8 mb-3 text-lg font-semibold">My Courses</h2>
<div class="grid gap-4 md:grid-cols-2">
    @forelse($myCourses as $item)
        <div class="card-dark overflow-hidden">
            <div class="h-1 bg-white/5">
                <div class="h-1 bg-gradient-to-r from-[var(--color-gold)] to-[var(--color-gold-deep)]" style="width: {{ $item['percent'] }}%"></div>
            </div>
            <div class="p-5">
                <p class="font-semibold">{{ $item['course']->title }}</p>
                <p class="text-xs text-white/40">{{ $item['course']->tagline }}</p>
                <p class="mt-3 text-xs text-white/60">{{ $item['done'] }}/{{ $item['total'] }} lessons · {{ $item['percent'] }}% complete</p>
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('learn.show', $item['course']) }}" class="btn-gold !px-4 !py-2 text-xs">
                        {{ $item['done'] ? 'Continue' : 'Start course' }}
                    </a>
                    @if($item['done'] === $item['total'] && $item['total'] > 0)
                        <span class="inline-flex items-center rounded-lg border border-emerald-500/30 px-3 py-2 text-xs text-emerald-300">✓ Completed</span>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="card-dark p-6 md:col-span-2">
            <p class="text-sm text-white/60">You have no active courses yet.</p>
            <a href="{{ route('courses.index') }}" class="btn-gold mt-4 !px-4 !py-2 text-xs">Browse courses →</a>
        </div>
    @endforelse
</div>

{{-- Pending --}}
@if($pending->count())
    <h2 class="mt-8 mb-3 text-lg font-semibold">Awaiting approval</h2>
    <div class="space-y-2">
        @foreach($pending as $e)
            <div class="card-dark flex items-center justify-between p-4 text-sm">
                <div>
                    <p class="font-medium">{{ $e->course->title }}</p>
                    <p class="text-xs text-white/40">
                        @if($e->course->isFree())
                            Awaiting admin approval
                        @elseif($e->payment)
                            Payment submitted — awaiting verification
                        @else
                            Complete the payment to continue
                        @endif
                    </p>
                </div>
                <a href="{{ route('courses.show', $e->course) }}" class="text-xs text-[var(--color-gold)]">View →</a>
            </div>
        @endforeach
    </div>
@endif
@endsection
