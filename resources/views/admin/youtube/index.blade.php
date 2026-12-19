@extends('layouts.admin', ['title' => 'YouTube', 'subtitle' => 'Video times and the playlist import'])

@section('content')
<div class="space-y-5">

    {{-- The state of the connection, in plain words. --}}
    <section class="admin-panel">
        <div class="admin-panel-head">
            <h2 class="admin-panel-title">Video times</h2>
            <span class="text-[11px] text-white/35">How the site reads the length of each video</span>
        </div>
        <div class="admin-panel-body">
            <div class="flex items-start gap-3 rounded-xl border px-4 py-3.5
                        {{ $summary['ok'] ? 'border-emerald-500/25 bg-emerald-500/[0.07]' : 'border-amber-500/25 bg-amber-500/[0.07]' }}">
                <span class="mt-0.5 shrink-0
                             {{ $summary['ok'] ? 'text-emerald-300' : 'text-amber-300' }}">
                    @if($summary['ok'])
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @else
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    @endif
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-white/90">{{ $summary['title'] }}</p>
                    <p class="mt-1 text-xs leading-relaxed text-white/50">{{ $summary['detail'] }}</p>
                </div>
            </div>

            @if($missing > 0)
                <p class="mt-3 text-xs text-white/45">
                    <span class="font-semibold text-amber-300">{{ $missing }}</span>
                    lesson(s) still have a video but no time. Their time readout on the lesson page stays empty.
                </p>
            @else
                <p class="mt-3 text-xs text-emerald-300/80">Every lesson that has a video also has its time.</p>
            @endif
        </div>
    </section>

    {{-- The API key. --}}
    <section class="admin-panel">
        <div class="admin-panel-head">
            <h2 class="admin-panel-title">YouTube Data API key</h2>
            <span class="text-[11px] text-white/35">The reliable way to read the length of every video</span>
        </div>
        <div class="admin-panel-body">
            <form method="POST" action="{{ route('admin.youtube.key') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="mb-1 block text-[11px] font-semibold text-white/50">API key</label>
                    <input name="key" value="{{ $report['api_key']['ok'] ? '' : (setting('stats.youtube_api_key') ?? '') }}"
                           class="field font-mono text-xs"
                           placeholder="AIzaSy…"
                           autocomplete="off" spellcheck="false">
                    <p class="mt-1.5 text-[11px] leading-relaxed text-white/40">
                        Create one in the Google Cloud console: enable <span class="text-white/60">YouTube Data API v3</span>,
                        then make an API key. It takes about two minutes and it is free. The key is only used by this
                        server to read video lengths.
                    </p>
                </div>
                <div class="flex justify-end">
                    <button class="btn-gold !px-5 !py-2.5 text-xs">Save and test the key</button>
                </div>
            </form>
        </div>
    </section>

    {{-- What each source can do. --}}
    <section class="admin-panel">
        <div class="admin-panel-head">
            <h2 class="admin-panel-title">Where the times come from</h2>
        </div>
        <div class="admin-panel-body space-y-3">
            @foreach(['api_key', 'watch_page'] as $source)
                @php($row = $report[$source])
                <div class="flex items-start gap-3 rounded-xl border border-white/[0.08] bg-black/30 px-4 py-3">
                    <span class="mt-0.5 shrink-0 {{ $row['ok'] ? 'text-emerald-300' : 'text-white/25' }}">
                        @if($row['ok'])
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @else
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 12h12"/></svg>
                        @endif
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-white/80">{{ $row['label'] }}</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-white/45">{{ $row['detail'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Fill in the missing times now. --}}
    <section class="admin-panel">
        <div class="admin-panel-head">
            <h2 class="admin-panel-title">Fill in the missing times</h2>
            <span class="text-[11px] text-white/35">Reads every lesson that has a video but no length</span>
        </div>
        <div class="admin-panel-body">
            <p class="mb-3 text-xs leading-relaxed text-white/45">
                Run this after adding a key, or after importing a playlist whose times could not be read.
                The lessons that already have a time are left alone.
            </p>
            <form method="POST" action="{{ route('admin.youtube.backfill') }}"
                  onsubmit="return confirm('Read the length of every lesson that has a video? This makes one request per lesson.')">
                @csrf
                <button class="btn-gold !px-5 !py-2.5 text-xs">Read the missing times</button>
            </form>
        </div>
    </section>
</div>
@endsection
