@extends('layouts.app', ['title' => $course->title])

@section('content')
<h1 class="text-2xl font-bold">{{ $course->title }}</h1>
<p class="text-sm text-white/50">{{ $course->tagline }}</p>

<div class="mt-6 space-y-4">
    @foreach($course->modules as $module)
        <div class="card-dark p-5">
            <p class="text-sm font-semibold">{{ $module->title }} @if($module->day_range)<span class="text-xs font-normal text-white/40">· {{ $module->day_range }}</span>@endif</p>
            <ul class="mt-3 space-y-1">
                @foreach($module->lessons as $lesson)
                    <li>
                        <a href="{{ route('learn.lesson', [$course, $lesson]) }}" class="flex items-center gap-2 rounded-md px-2 py-2 text-sm hover:bg-white/5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full text-[10px] {{ in_array($lesson->id, $completed) ? 'bg-emerald-500 text-black' : 'border border-white/20' }}">
                                {{ in_array($lesson->id, $completed) ? '✓' : '' }}
                            </span>
                            {{ $lesson->title }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
@endsection
