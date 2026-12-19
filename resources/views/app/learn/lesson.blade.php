@extends('layouts.lesson', ['title' => $lesson->title])

@php
    $lessons = $course->modules->flatMap->lessons;
    $index = $lessons->search(fn ($l) => $l->id === $lesson->id);
    $prev = $index > 0 ? $lessons[$index - 1] : null;
    $next = $lessons->get($index + 1);
    $isDone = in_array($lesson->id, $completed);
    $total = $lessons->count();
    $doneCount = $lessons->whereIn('id', $completed)->count();
@endphp

@section('content')
<div class="mb-3 flex items-center justify-between">
    <a href="{{ route('dashboard') }}" class="text-xs text-white/50 hover:text-white">← Back to dashboard</a>
    <p class="text-xs text-white/50">{{ $course->title }} · {{ $doneCount }}/{{ $total }} lessons done</p>
</div>

<div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_300px]">
    <div>
        {{-- Player --}}
        <div class="relative overflow-hidden rounded-xl border border-white/10 bg-black shadow-[0_24px_60px_-24px_rgba(0,0,0,.85)]">
            @if($lesson->youtube_video_id)
                {{-- Custom Vimeo-style player: the YouTube iframe is fully covered by an
                     opaque click-shield, so its title, share icon and "Watch on YouTube"
                     are never visible. All controls are our own. --}}
                <div id="player-shell" class="vb-shell relative aspect-video select-none bg-black" data-video-id="{{ $lesson->youtube_video_id }}">
                    <div id="yt-frame" class="absolute inset-0 h-full w-full" style="pointer-events:none" tabindex="-1"></div>
                    {{-- Opaque shield blocks every click on YouTube's overlay.

                         It also carries the opaque bands that hide YouTube's
                         own control bar and title. Those bands used to live
                         on separate cover plates above the shield, but a
                         separate element could end up under the embed and
                         let YouTube's chrome show through. One element, one
                         stacking position, no guesswork. Our own controls
                         sit above the shield (z-20) so they still work. --}}
                    <div id="shield" class="absolute inset-0 z-10 vb-pointer"></div>

                    {{-- Visual cover: YouTube re-renders its own control bar and
                         logo inside the iframe on hover, which shows through the
                         transparent shield. These plates mark the bands the
                         shield covers and keep the layout honest. --}}
                    <div id="yt-cover-bottom" class="yt-cover pointer-events-none absolute inset-x-0 z-[11]"></div>
                    <div id="yt-cover-top" class="yt-cover pointer-events-none absolute inset-x-0 z-[11]"></div>

                    {{-- Watermark: the signed-in email, shown faintly on both
                         sides so a screen recording can be traced back to the
                         student who made it. It fades in after a short delay
                         so it never competes with the lesson content. --}}
                    <div id="watermark" class="pointer-events-none absolute inset-y-0 left-0 z-[12] hidden w-full items-center justify-between px-4 opacity-0 transition-opacity duration-700 sm:px-6">
                        <span class="vb-watermark select-none whitespace-nowrap text-[10px] leading-tight text-white/40 sm:text-xs">{{ auth()->user()->email }}</span>
                        <span class="vb-watermark select-none whitespace-nowrap text-right text-[10px] leading-tight text-white/40 sm:text-xs">{{ auth()->user()->email }}</span>
                    </div>

                    {{-- Big center play button (shown while paused). --}}
                    <button id="big-play" type="button" aria-label="Play"
                            class="vb-big-play absolute inset-0 z-20 m-auto flex items-center justify-center rounded-full text-white transition hover:scale-105 hover:text-black">
                        <svg id="big-play-icon" class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                    </button>

                    {{-- Buffering spinner --}}
                    <div id="spinner" class="vb-spinner pointer-events-none absolute inset-0 z-20 hidden items-center justify-center">
                        <svg class="h-12 w-12 animate-spin text-white/85" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".22" stroke-width="3"/>
                            <path d="M12 3a9 9 0 0 1 9 9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                    </div>

                    {{-- Replay veil (shown when the video ends) --}}
                    <div id="veil" class="vb-veil absolute inset-0 z-20 hidden"></div>

                    {{-- Custom control bar --}}
                    <div id="controls" class="vb-chrome absolute inset-x-0 bottom-0 z-20 transition-opacity duration-300">
                        {{-- Seek bar with buffered track, hover tooltip --}}
                        <div id="seek-wrap" class="group relative flex h-6 cursor-pointer items-center px-3">
                            <div class="vb-rail relative">
                                <div id="track-buffered" class="vb-buffered absolute inset-0 rounded-full"></div>
                                <div id="track-played" class="vb-played absolute inset-0 rounded-full" style="width:0%"></div>
                                <div id="seek-knob" class="vb-knob" style="left:0%"></div>
                            </div>
                            <div id="seek-tip" class="vb-tip pointer-events-none absolute bottom-8 hidden -translate-x-1/2 rounded-md bg-black/90 px-2 py-1 text-[11px] font-semibold tabular-nums text-white"></div>
                            <input id="seek" type="range" min="0" max="100" value="0" step="0.1" aria-label="Seek"
                                   class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                        </div>

                        {{-- Buttons row --}}
                        <div class="flex items-center gap-1.5 px-2.5 pb-2.5 pt-1 text-white">
                            <button id="btn-play" type="button" aria-label="Play/Pause" class="vb-btn">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path id="btn-play-icon" d="M8 5v14l11-7z"/></svg>
                            </button>
                            <button id="btn-back10" type="button" aria-label="Back 10 seconds" class="vb-btn hidden sm:flex">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12a9.5 9.5 0 1 0 3-6.9"/><path stroke-linecap="round" stroke-linejoin="round" d="M5.5 2.5v3.6h3.6"/></svg>
                            </button>
                            <button id="btn-fwd10" type="button" aria-label="Forward 10 seconds" class="vb-btn hidden sm:flex">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.5 12a9.5 9.5 0 1 1-3-6.9"/><path stroke-linecap="round" stroke-linejoin="round" d="M18.5 2.5v3.6h-3.6"/></svg>
                            </button>

                            {{-- Volume + slider --}}
                            <div id="vol-group" class="group/vol flex items-center">
                                <button id="btn-mute" type="button" aria-label="Volume" class="vb-btn" aria-haspopup="true">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path id="vol-body" stroke-linecap="round" stroke-linejoin="round" d="M11 5 6 9H3v6h3l5 4z"/>
                                        <path id="vol-levels" stroke-linecap="round" d="M15.5 8.5a5 5 0 0 1 0 7"/>
                                        <path id="vol-x" stroke-linecap="round" d="M15.5 9.5 20 14M20 9.5 15.5 14" style="display:none"/>
                                    </svg>
                                </button>
                                <div class="vb-vol-wrap">
                                    <input id="volume" type="range" min="0" max="100" value="100" step="1" aria-label="Volume" class="vb-vol">
                                </div>
                            </div>

                            <div class="ml-1 flex items-center gap-1.5 text-[11px] font-medium tabular-nums text-white/90">
                                <span id="time-current">0:00</span>
                                <span class="text-white/35">/</span>
                                <span id="time-duration">0:00</span>
                            </div>

                            <div class="ml-auto flex items-center gap-1">
                                <span id="quality-badge" class="vb-badge hidden">HD</span>

                                <div class="relative">
                                    <button id="btn-settings" type="button" aria-label="Settings" aria-haspopup="true" aria-expanded="false" class="vb-btn">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1.03 1.56V21a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1.11-1.56 1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.7 1.7 0 0 0 .34-1.87 1.7 1.7 0 0 0-1.56-1.03H3a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 4.65 8.85a1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.7 1.7 0 0 0 1.87.34H9a1.7 1.7 0 0 0 1.03-1.56V3a2 2 0 1 1 4 0v.09c0 .68.4 1.3 1.03 1.56a1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.7 1.7 0 0 0-.34 1.87V9c.26.63.88 1.03 1.56 1.03H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.51 1z"/></svg>
                                    </button>

                                    {{-- Settings popover: Quality + Speed --}}
                                    <div id="settings-menu" class="vb-menu absolute bottom-11 right-0 hidden min-w-[11.5rem] overflow-hidden rounded-xl border border-white/10 bg-[#141414]/95 shadow-2xl backdrop-blur">
                                        <div id="menu-quality" class="hidden">
                                            <button id="btn-quality" type="button" class="vb-menu-row w-full">
                                                <svg class="h-4 w-4 text-white/70" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 17V7m5 10v-6m5 6V4m5 13v-9"/></svg>
                                                <span class="text-white/85">Quality</span>
                                                <span id="quality-current" class="ml-auto text-xs font-semibold text-white/55">Auto</span>
                                            </button>
                                            <div id="quality-list" class="hidden border-t border-white/10 py-1"></div>
                                        </div>
                                        <div>
                                            <button id="btn-speed" type="button" class="vb-menu-row w-full">
                                                <svg class="h-4 w-4 text-white/70" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2"/><circle cx="12" cy="12" r="9"/></svg>
                                                <span class="text-white/85">Speed</span>
                                                <span id="speed-current" class="ml-auto text-xs font-semibold text-white/55">Normal</span>
                                            </button>
                                            <div id="speed-list" class="hidden border-t border-white/10 py-1"></div>
                                        </div>
                                    </div>
                                </div>

                                <button id="btn-full" type="button" aria-label="Fullscreen" class="vb-btn">
                                    <svg id="ico-expand" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 3H3v5M16 3h5v5M8 21H3v-5M16 21h5v-5"/></svg>
                                    <svg id="ico-exit" class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 3v5H3M16 3v5h5M8 21v-5H3M16 21v-5h5"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="flex aspect-video items-center justify-center text-sm text-white/40">
                    This lesson's video has not been uploaded yet.
                </div>
            @endif
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="eyebrow">Lesson {{ $index + 1 }} of {{ $total }}</p>
                <h1 class="mt-1 text-xl font-bold">{{ $lesson->title }}</h1>
                <p class="text-xs text-white/40">{{ $lesson->module->title }} @if($lesson->durationLabel()) · {{ $lesson->durationLabel() }} @endif</p>
            </div>
            <div class="flex items-center gap-2">
                @if($isDone)
                    <span class="inline-flex items-center rounded-lg border border-emerald-500/30 px-3 py-2 text-xs text-emerald-300">✓ Completed</span>
                @else
                    <button id="mark-complete" type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-white/20 px-3 py-2 text-xs text-white/80 transition hover:border-[var(--color-gold)] hover:text-[var(--color-gold)]">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        Mark as complete
                    </button>
                    <span id="done-badge" data-label="✓ Completed" class="inline-flex items-center rounded-lg border border-emerald-500/30 px-3 py-2 text-xs text-emerald-300" style="display:none"></span>
                @endif
            </div>
        </div>

        {{-- Watch progress bar (fills as the video is watched) --}}
        <div id="watch-progress-wrap" class="mt-3 {{ $isDone ? 'hidden' : '' }}">
            <div class="mb-1 flex items-center justify-between text-[11px] text-white/40">
                <span>Watch progress</span>
                <span id="watch-progress-label">0%</span>
            </div>
            <div class="h-1.5 overflow-hidden rounded bg-white/10">
                <div id="watch-progress-bar" class="h-1.5 w-0 bg-gradient-to-r from-[var(--color-gold)] to-[var(--color-gold-deep)] transition-[width] duration-300"></div>
            </div>
        </div>

        @if($lesson->youtube_video_id)
        <div id="player-error" class="mt-3 hidden rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-xs text-red-300">
            <span data-player-error-text>The video could not load. Check your connection, or use <b>Mark as complete</b> to continue.</span>
        </div>
        @endif

        <div class="mt-4 flex gap-2">
            @if($prev)
                <a href="{{ route('learn.lesson', [$course, $prev]) }}" class="btn-ghost !px-4 !py-2 text-xs">← Previous</a>
            @endif
            @if($next)
                <a href="{{ route('learn.lesson', [$course, $next]) }}" class="btn-gold !px-4 !py-2 text-xs">Next lesson →</a>
            @else
                <a href="{{ route('learn.show', $course) }}" class="btn-gold !px-4 !py-2 text-xs">Finish course →</a>
            @endif
        </div>
    </div>

    {{-- Curriculum --}}
    <aside class="card-dark h-fit max-h-[75vh] overflow-y-auto">
        <div class="border-b border-white/10 p-4">
            <p class="text-sm font-semibold">{{ $course->title }}</p>
            <div class="mt-2 h-1.5 overflow-hidden rounded bg-white/10">
                <div id="course-progress-bar" class="h-1.5 bg-gradient-to-r from-[var(--color-gold)] to-[var(--color-gold-deep)] transition-[width] duration-500" style="width: {{ $total ? round($doneCount / $total * 100) : 0 }}%"></div>
            </div>
            <p id="course-progress-label" class="mt-1.5 text-[11px] text-white/40">{{ $doneCount }}/{{ $total }} lessons done</p>
        </div>
        @foreach($course->modules as $module)
            <div class="border-b border-white/5 p-3">
                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-white/40">{{ $module->title }}</p>
                <ul class="space-y-0.5">
                    @foreach($module->lessons as $l)
                        @php
                            $isComplete = in_array($l->id, $completed);
                        @endphp
                        <li>
                            <a href="{{ route('learn.lesson', [$course, $l]) }}" data-lesson-id="{{ $l->id }}"
                               class="flex items-center gap-2 rounded-md px-2 py-1.5 text-xs {{ $l->id === $lesson->id ? 'bg-[var(--color-gold)]/15 text-white' : 'text-white/60 hover:bg-white/5 hover:text-white' }}">
                                <span class="lesson-tick flex h-4 w-4 shrink-0 items-center justify-center rounded-full text-[9px] {{ $isComplete ? 'bg-emerald-500 text-black' : 'border border-white/20' }}">
                                    {{ $isComplete ? '✓' : '' }}
                                </span>
                                <span class="line-clamp-2">{{ $l->title }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </aside>
</div>
@endsection

@if($lesson->youtube_video_id)
@push('scripts')
{{-- Load the YouTube iframe API asynchronously; our script below listens for it.
     The API itself is only served from youtube.com — youtube-nocookie.com 404s
     on /iframe_api — so the privacy-friendly host is applied to the embed
     through the player's `host` option instead. --}}
<script>
if (!window.YT) {
    var ytTag = document.createElement('script');
    ytTag.src = 'https://www.youtube.com/iframe_api';
    document.head.appendChild(ytTag);
}
</script>
<script>
(function () {
    const LESSON_ID = {{ $lesson->id }};
    const START_PERCENT = {{ (int) ($watchedPercent ?? 0) }};
    const PROGRESS_URL = '{{ route('learn.progress') }}';
    const CSRF = document.querySelector('meta[name=csrf-token]')?.content;

    // ---------- UI refs ----------
    const shell      = document.getElementById('player-shell');
    const videoId    = shell ? shell.dataset.videoId : null;
    const shield     = document.getElementById('shield');
    const bigPlay    = document.getElementById('big-play');
    const bigIcon    = document.getElementById('big-play-icon');
    const spinner    = document.getElementById('spinner');
    const veil       = document.getElementById('veil');
    const controls   = document.getElementById('controls');
    const seek       = document.getElementById('seek');
    const seekWrap   = document.getElementById('seek-wrap');
    const seekTip    = document.getElementById('seek-tip');
    const playedBar  = document.getElementById('track-played');
    const bufferedBar= document.getElementById('track-buffered');
    const seekKnob   = document.getElementById('seek-knob');
    const cur        = document.getElementById('time-current');
    const dur        = document.getElementById('time-duration');
    const playIcon   = document.getElementById('btn-play-icon');
    const muteBtn    = document.getElementById('btn-mute');
    const volLevels  = document.getElementById('vol-levels');
    const volX       = document.getElementById('vol-x');
    const volSlider  = document.getElementById('volume');
    const markBtn    = document.getElementById('mark-complete');
    const doneBadge  = document.getElementById('done-badge');
    const progWrap   = document.getElementById('watch-progress-wrap');
    const progBar    = document.getElementById('watch-progress-bar');
    const progLabel  = document.getElementById('watch-progress-label');
    const errBox     = document.getElementById('player-error');
    const watermark  = document.getElementById('watermark');

    const PLAY   = 'M8 5v14l11-7z';
    const PAUSE  = 'M6 5h4v14H6zM14 5h4v14h-4z';
    const REPLAY = 'M12 5V2L7 6l5 4V7a5 5 0 1 1-5 5H5a7 7 0 1 0 7-7z';

    // ---------- Player errors ----------
    //
    // The YouTube player reports failures with a numeric code. Showing the
    // generic "could not load" box for every code hid the real reason: a
    // video whose owner forbids embedding (101/150) needs a different fix
    // from a broken request (150/153) or a video that simply is gone (100).
    // The codes are translated into a sentence the student can act on.
    const PLAYER_ERRORS = {
        2: 'Invalid video ID. Please check the link for this lesson.',
        5: 'The video could not be played in this browser. Try another browser, or use "Mark as complete" to continue.',
        100: 'This video is no longer available. Please use "Mark as complete" to continue.',
        101: 'The owner of this video does not allow it to be played here. Please use "Mark as complete" to continue.',
        150: 'The owner of this video does not allow it to be played here. Please use "Mark as complete" to continue.',
        153: 'The video could not load because the request was not accepted. Please use "Mark as complete" to continue.',
    };

    /**
     * Show the error box with a message that matches the real failure.
     * `code` is the YouTube error code, or null when the player API itself
     * never arrived.
     */
    function showPlayerError(code) {
        if (!errBox) return;

        const message = (code !== null && code !== undefined && PLAYER_ERRORS[code])
            ? PLAYER_ERRORS[code]
            : 'The video could not load. Check your connection, or use Mark as complete to continue.';

        // The box carries a fixed sentence in the markup; swap in the
        // specific one so the student is told what actually went wrong.
        const text = errBox.querySelector('[data-player-error-text]');
        if (text) {
            text.textContent = message;
        } else {
            errBox.innerHTML = '<div class="max-w-md text-center"><p class="text-sm font-semibold text-white/90">Playback error</p><p class="mt-1 text-xs text-white/60" data-player-error-text></p></div>';
            const node = errBox.querySelector('[data-player-error-text]');
            if (node) node.textContent = message;
        }

        errBox.classList.remove('hidden');
    }

    // ---------- Watermark ----------
    // Fades the signed-in email in after a short delay so it identifies a
    // screen recording without distracting from the lesson itself.
    function showWatermark() {
        if (!watermark) return;
        watermark.classList.remove('hidden');
        watermark.classList.add('flex');
        // Force a reflow so the opacity transition actually runs.
        void watermark.offsetWidth;
        watermark.style.opacity = '1';
    }
    if (watermark) {
        const delay = 10000 + Math.floor(Math.random() * 5000); // 10-15s
        setTimeout(showWatermark, delay);
    }

    // ---------- Time helpers ----------
    const fmt = (s) => {
        s = Math.max(0, Math.floor(s || 0));
        const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
        return h ? h + ':' + String(m).padStart(2, '0') + ':' + String(sec).padStart(2, '0')
                 : m + ':' + String(sec).padStart(2, '0');
    };
    const setBar = (p) => {
        p = Math.max(0, Math.min(100, Math.round(p)));
        if (progBar) progBar.style.width = p + '%';
        if (progLabel) progLabel.textContent = p + '%';
    };
    setBar(START_PERCENT);

    let player = null, watched = 0, lastTime = 0, dragging = false;
    let completed = {{ $isDone ? 'true' : 'false' }};

    // ---------- Progress reporting ----------
    function report(extra = {}) {
        if (!CSRF) return Promise.resolve(null);
        return fetch(PROGRESS_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: JSON.stringify(Object.assign({ lesson_id: LESSON_ID, watch_seconds: Math.round(watched) }, extra)),
        }).then(r => r.json()).catch(() => null);
    }

    const TOTAL_LESSONS = {{ (int) $total }};
    const START_DONE = {{ (int) $doneCount }};

    function markCompletedUI() {
        completed = true;

        if (doneBadge) {
            doneBadge.textContent = doneBadge.dataset.label || '✓ Completed';
            doneBadge.classList.remove('hidden');
            doneBadge.style.display = 'inline-flex';
        }
        if (markBtn) {
            markBtn.classList.add('hidden');
            markBtn.style.display = 'none';
        }
        if (progBar) progBar.style.width = '100%';
        if (progLabel) progLabel.textContent = '100%';
        if (progWrap) progWrap.classList.add('hidden');

        // Tick this lesson in the curriculum sidebar and advance the course bar live.
        const link = document.querySelector('.lesson-tick')?.closest('[data-lesson-id="' + LESSON_ID + '"]')
            || document.querySelector('[data-lesson-id="' + LESSON_ID + '"]');
        const tick = link?.querySelector('.lesson-tick');
        if (tick && !tick.classList.contains('bg-emerald-500')) {
            tick.classList.remove('border', 'border-white/20');
            tick.classList.add('bg-emerald-500', 'text-black');
            tick.textContent = '✓';

            const done = Math.min(TOTAL_LESSONS, START_DONE + 1);
            const bar = document.getElementById('course-progress-bar');
            const label = document.getElementById('course-progress-label');
            if (bar && TOTAL_LESSONS) bar.style.width = Math.round(done / TOTAL_LESSONS * 100) + '%';
            if (label) label.textContent = done + '/' + TOTAL_LESSONS + ' lessons done';
        }
    }

    // Manual "Mark as complete" — works even if the video never plays (e.g. blocked network).
    if (markBtn) {
        markBtn.addEventListener('click', async () => {
            markBtn.disabled = true;
            markBtn.textContent = 'Saving…';
            await report({ complete: true, percent: 100 });
            markCompletedUI();
        });
    }

    // ---------- Volume ----------
    const volGroup = document.getElementById('vol-group');
    const VOL_KEY = 'vb.volume', MUTE_KEY = 'vb.muted';
    let volume = 100, muted = false;
    try {
        if (localStorage.getItem(VOL_KEY) !== null) volume = Math.max(0, Math.min(100, parseInt(localStorage.getItem(VOL_KEY), 10) || 0));
        muted = localStorage.getItem(MUTE_KEY) === '1';
    } catch (_) {}
    if (!volume) { volume = 100; muted = true; } // first visit: full volume, not muted

    const saveAudio = () => {
        try {
            localStorage.setItem(VOL_KEY, String(volume));
            localStorage.setItem(MUTE_KEY, muted ? '1' : '0');
        } catch (_) {}
    };
    // Clicking the icon: unmute restores the last non-zero level.
    function toggleMute() {
        if (muted || volume === 0) {
            muted = false;
            if (volume === 0) volume = 50;
        } else {
            muted = true;
        }
        applyVolume(true);
    }
    function applyVolume(persist) {
        const effective = (muted || volume === 0) ? 0 : volume;
        if (volSlider) {
            volSlider.value = effective;
            volSlider.style.setProperty('--vb-fill', String(effective));
        }
        if (volX) volX.style.display = effective === 0 ? '' : 'none';
        if (volLevels) volLevels.style.display = effective === 0 ? 'none' : '';
        muteBtn?.setAttribute('aria-label', effective === 0 ? 'Unmute' : 'Mute (' + volume + '%)');
        if (ready()) {
            if (effective === 0) player.mute();
            else { player.unMute(); player.setVolume(volume); }
        }
        if (persist) saveAudio();
    }
    if (volSlider) {
        volSlider.addEventListener('input', () => {
            volume = Math.max(0, Math.min(100, parseInt(volSlider.value, 10) || 0));
            muted = volume === 0;
            applyVolume(true);
        });
    }
    if (muteBtn) muteBtn.addEventListener('click', (e) => { e.stopPropagation(); toggleMute(); });
    if (volGroup) volGroup.addEventListener('dblclick', (e) => e.stopPropagation());

    // ---------- Settings menu: quality + speed ----------
    const menu        = document.getElementById('settings-menu');
    const settingsBtn = document.getElementById('btn-settings');
    const menuQuality = document.getElementById('menu-quality');
    const btnQuality  = document.getElementById('btn-quality');
    const qualityList = document.getElementById('quality-list');
    const qCurrent    = document.getElementById('quality-current');
    const qualityBadge= document.getElementById('quality-badge');
    const btnSpeed    = document.getElementById('btn-speed');
    const speedList   = document.getElementById('speed-list');
    const sCurrent    = document.getElementById('speed-current');

    const QMETA = {
        highres: [4320, '4320p'], hd2160: [2160, '2160p (4K)'], hd1440: [1440, '1440p'],
        hd1080:  [1080, '1080p (Full HD)'], hd720: [720, '720p (HD)'], large: [480, '480p'],
        medium:  [360, '360p'], small: [240, '240p'], tiny: [144, '144p'],
    };
    const RATES = [2, 1.75, 1.5, 1.25, 1, 0.75, 0.5];
    const RATE_LABELS = { 2: '2×', 1.75: '1.75×', 1.5: '1.5×', 1.25: '1.25×', 1: 'Normal', 0.75: '0.75×', 0.5: '0.5×' };

    function menuOpen() { return menu && !menu.classList.contains('hidden'); }
    function closeMenus() {
        if (!menu) return;
        menu.classList.add('hidden');
        qualityList?.classList.add('hidden');
        speedList?.classList.add('hidden');
        settingsBtn?.setAttribute('aria-expanded', 'false');
        showControls();
    }
    function openMenu() {
        menu?.classList.remove('hidden');
        settingsBtn?.setAttribute('aria-expanded', 'true');
        showControls(); // never auto-hide while a menu is open
    }

    settingsBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        menuOpen() ? closeMenus() : openMenu();
    });

    // --- Speed list (built once) ---
    (function buildSpeed() {
        if (!speedList) return;
        let inner = '';
        RATES.forEach((r, i) => {
            inner += '<button type="button" data-value="' + r + '" class="vb-menu-item flex w-full items-center gap-2 px-3.5 py-2 text-left text-xs">'
                + '<span class="vb-check' + (i === 4 ? '' : ' invisible') + '">✓</span>'
                + '<span>' + RATE_LABELS[r] + '</span></button>';
        });
        speedList.innerHTML = inner;
        speedList.querySelectorAll('button').forEach((b) => {
            b.addEventListener('click', (e) => {
                e.stopPropagation();
                const r = parseFloat(b.dataset.value);
                if (ready() && player.setPlaybackRate) player.setPlaybackRate(r);
                if (sCurrent) sCurrent.textContent = RATE_LABELS[r];
                speedList.querySelectorAll('.vb-check').forEach((c) => c.classList.add('invisible'));
                b.querySelector('.vb-check')?.classList.remove('invisible');
                closeMenus();
            });
        });
    })();

    btnSpeed?.addEventListener('click', (e) => {
        e.stopPropagation();
        const wasHidden = speedList.classList.contains('hidden');
        qualityList?.classList.add('hidden');
        speedList.classList.toggle('hidden', !wasHidden);
    });

    // --- Quality list (built from the levels YouTube actually offers) ---
    function populateQuality(levels) {
        if (!qualityList) return;
        if (!levels || !levels.length) {
            // No toggle available on this video/source — hide the whole row instead of faking it.
            menuQuality?.classList.add('hidden');
            return;
        }
        menuQuality?.classList.remove('hidden');

        let items = [{ code: 'auto', h: null, label: 'Auto (Recommended)' }];
        const seen = {};
        levels.forEach((c) => {
            const meta = QMETA[c];
            if (!meta || seen[c]) return;
            seen[c] = true;
            items.push({ code: c, h: meta[0], label: meta[1] });
        });
        if (items.length < 3 && (items.length === 1 || items[1].code !== 'auto')) {
            items = [items[0]].concat(items.filter((x) => x.code !== 'auto')).slice(0, 3);
        }
        items.sort((a, b) => (b.h || -1) - (a.h || -1));

        let current = 'auto';
        try { current = player && player.getPlaybackQuality ? player.getPlaybackQuality() : 'auto'; } catch (_) {}
        if (!seen[current]) current = 'auto';

        qualityList.innerHTML = items.map((it) =>
            '<button type="button" data-value="' + it.code + '" class="vb-menu-item flex w-full items-center gap-2 px-3.5 py-2 text-left text-xs">'
            + '<span class="vb-check' + (it.code === current ? '' : ' invisible') + '">✓</span>'
            + '<span>' + it.label + '</span></button>'
        ).join('');

        qualityList.querySelectorAll('button').forEach((b) => {
            b.addEventListener('click', (e) => {
                e.stopPropagation();
                try { if (player && player.setPlaybackQuality) player.setPlaybackQuality(b.dataset.value); } catch (_) {}
                showQuality(b.dataset.value, items);
                closeMenus();
            });
        });

        showQuality(current, items);
    }

    function showQuality(code, items) {
        const list = items || null;
        let label = 'Auto';
        if (code && code !== 'auto') {
            label = list ? (list.find((x) => x.code === code)?.label || QMETA[code]?.[1] || 'Auto') : (QMETA[code] ? QMETA[code][1] : 'Auto');
        }
        if (qCurrent) qCurrent.textContent = label;
        if (qualityBadge) {
            if (code === 'auto' || !code) qualityBadge.classList.add('hidden');
            else {
                const h = QMETA[code] ? QMETA[code][0] : 0;
                qualityBadge.textContent = h >= 1080 ? 'FULL HD' : h >= 720 ? 'HD' : h >= 480 ? '480p' : 'SD';
                qualityBadge.classList.remove('hidden');
            }
        }
    }

    btnQuality?.addEventListener('click', (e) => {
        e.stopPropagation();
        speedList?.classList.add('hidden');
        qualityList?.classList.toggle('hidden');
    });

    // YouTube can ignore or auto-change a quality request — mirror what actually plays.
    function syncQuality() {
        try {
            const actual = player && player.getPlaybackQuality ? player.getPlaybackQuality() : 'auto';
            if (!actual || actual === 'auto') { showQuality('auto'); return; }
            if (qCurrent) qCurrent.textContent = QMETA[actual] ? QMETA[actual][1] : 'Auto';
            if (qualityBadge) {
                const h = QMETA[actual] ? QMETA[actual][0] : 0;
                if (h >= 720) { qualityBadge.textContent = h >= 1080 ? 'FULL HD' : 'HD'; qualityBadge.classList.remove('hidden'); }
                else qualityBadge.classList.add('hidden');
            }
            if (qualityList) {
                qualityList.querySelectorAll('button').forEach((b) => {
                    b.querySelector('.vb-check')?.classList.toggle('invisible', b.dataset.value !== actual);
                });
            }
        } catch (_) {}
    }

    // Close menus on any outside click (document — the shield stops propagation for player clicks).
    document.addEventListener('click', closeMenus);

    // ---------- Player ----------
    function initPlayer() {
        if (!videoId || !shell || !window.YT || !window.YT.Player) return;
        try {
            player = new window.YT.Player('yt-frame', {
                videoId: videoId,
                // Serve the embed from the privacy-friendly no-cookie host.
                // The iframe API script itself is only published on
                // youtube.com, but the `host` option tells the player to
                // build the embed frame against youtube-nocookie.com, so
                // the visitor is not tracked by YouTube cookies.
                host: 'https://www.youtube-nocookie.com',
                // Exposed so the player can be inspected and driven from the
                // console (and by automated end-of-video checks).
                playerVars: {
                    origin: window.location.origin,
                    // Hide every piece of YouTube's own chrome: no control
                    // bar, no related videos, no logo, no keyboard shortcuts.
                    // The old "small branding" flag was dropped by YouTube, so
                    // the logo is suppressed with the overlay in app.css.
                    controls: 0, rel: 0, iv_load_policy: 3,
                    disablekb: 1, playsinline: 1, fs: 0,
                    cc_load_policy: 0,
                    // Autoplay has to start muted. Browsers refuse to autoplay
                    // audible media, so an unmuted autoplay is silently dropped
                    // and the lesson sits on a black frame with no error. The
                    // sound is restored right after the player is ready.
                    autoplay: 1, mute: 1,
                    enablejsapi: 1, widget_referrer: window.location.href,
                },
                events: {
                    onReady: () => {
                        dur.textContent = fmt(player.getDuration());
                        let q = [];
                        try { q = player.getAvailableQualityLevels ? player.getAvailableQualityLevels() : []; } catch (_) {}
                        populateQuality(q);
                        // Some videos report their ladder a moment after ready.
                        setTimeout(() => {
                            try {
                                const l = player.getAvailableQualityLevels ? player.getAvailableQualityLevels() : [];
                                if (l && l.length && qualityList && qualityList.childElementCount === 0) populateQuality(l);
                            } catch (_) {}
                        }, 2500);
                        syncQuality();
                        // Autoplay can still be refused by the browser even
                        // when muted (a low-power mode, a data-saver, or the
                        // student has "autoplay" switched off). Ask the
                        // player to start anyway; if it refuses, the big
                        // play button is already on screen.
                        //
                        // The player stays muted for this first call: the
                        // browser only allows playback to begin while it is
                        // muted, and the sound is restored once the player
                        // actually reports that it is playing.
                        try { player.mute(); player.playVideo(); } catch (_) {}
                    },
                    onError: (e) => showPlayerError(e && e.data),
                    onStateChange: (e) => {
                        const YT = window.YT;
                        const playing = e.data === YT.PlayerState.PLAYING;
                        const buffering = e.data === YT.PlayerState.BUFFERING;
                        const ended = e.data === YT.PlayerState.ENDED;

                        // Playback has started, so the browser's autoplay gate
                        // is satisfied and the student's own volume can be
                        // put back.
                        if (playing) applyVolume(false);

                        playIcon.setAttribute('d', ended ? REPLAY : (playing ? PAUSE : PLAY));
                        if (bigIcon) bigIcon.setAttribute('d', ended ? REPLAY : PLAY);

                        if (spinner) spinner.classList.toggle('hidden', !buffering);
                        if (spinner) spinner.classList.toggle('flex', buffering);
                        if (veil) veil.classList.toggle('hidden', !ended);

                        if (e.data !== -1) {
                            bigPlay.style.display = playing ? 'none' : 'flex';
                            bigPlay.style.opacity = '';
                        } else {
                            bigPlay.style.opacity = '0';
                        }

                        if (playing) { lastTime = player.getCurrentTime(); showControls(); }
                        else { controls.style.opacity = '1'; controls.style.pointerEvents = ''; clearTimeout(hideTimer); }

                        if (playing || ended) syncQuality();

                        // Reaching the end of the video marks the lesson as
                        // complete straight away. Without this the lesson only
                        // completed once the polled watch percentage happened
                        // to cross 95%, which it often never did.
                        if (ended && !completed) {
                            try {
                                const total = player.getDuration();
                                if (total && total > 0) watched = Math.max(watched, total);
                            } catch (_) {}

                            // The student watched the video to the end, so the
                            // interface confirms it straight away. The server
                            // call that follows only records it — a slow or
                            // failing request must not leave the player
                            // looking unfinished.
                            markCompletedUI();

                            report({ complete: true, percent: 100 }).then((res) => {
                                if (res && res.completed) markCompletedUI();
                            });
                        }
                    },
                    onPlaybackQualityChange: () => syncQuality(),
                },
            });
        } catch (e) {
            // The player could not even be constructed (a blocked API script,
            // for example). Report it through the same path so the student
            // gets a message instead of a silent black frame.
            showPlayerError(null);
        }
    }

    // The API calls this global when ready; also handle the case where it loaded before us.
    window.onYouTubeIframeAPIReady = initPlayer;
    if (window.YT && window.YT.Player) initPlayer();

    // Expose the player for console debugging and automated end-of-video checks.
    window.lessonPlayer = () => player;

    const ready = () => player && player.getPlayerState;

    // ---------- Controls ----------
    const toggle = () => {
        if (!ready()) {
            // API not ready yet — nothing to toggle; show controls so user sees state.
            controls.style.opacity = '1';
            return;
        }
        if (player.getPlayerState() === window.YT.PlayerState.PLAYING) player.pauseVideo();
        else player.playVideo();
    };

    const seekBy = (delta) => {
        if (!ready()) return;
        const d = player.getDuration() || 0;
        const t = Math.max(0, Math.min(d, (player.getCurrentTime() || 0) + delta));
        player.seekTo(t, true);
    };

    if (shield) shield.addEventListener('click', toggle);
    if (bigPlay) bigPlay.addEventListener('click', (e) => { e.stopPropagation(); toggle(); });
    document.getElementById('btn-play')?.addEventListener('click', (e) => { e.stopPropagation(); toggle(); });
    document.getElementById('btn-back10')?.addEventListener('click', (e) => { e.stopPropagation(); seekBy(-10); });
    document.getElementById('btn-fwd10')?.addEventListener('click', (e) => { e.stopPropagation(); seekBy(10); });

    // Real fullscreen on our own wrapper (the iframe API cannot do this).
    const icoExpand = document.getElementById('ico-expand');
    const icoExit   = document.getElementById('ico-exit');
    const toggleFull = async () => {
        try {
            if (!document.fullscreenElement) {
                await (shell.requestFullscreen ? shell.requestFullscreen() : shell.webkitRequestFullscreen());
            } else {
                await (document.exitFullscreen ? document.exitFullscreen() : document.webkitExitFullscreen());
            }
        } catch (_) {}
    };
    document.getElementById('btn-full')?.addEventListener('click', (e) => { e.stopPropagation(); toggleFull(); });
    document.addEventListener('fullscreenchange', () => {
        const on = !!document.fullscreenElement;
        if (shell) shell.classList.toggle('rounded-none', on);
        if (icoExpand) icoExpand.classList.toggle('hidden', on);
        if (icoExit) icoExit.classList.toggle('hidden', !on);
        closeMenus();
    });

    // Seek bar: live readout while dragging, jump on release.
    seek.addEventListener('input', () => {
        dragging = true;
        const d = ready() && player.getDuration ? player.getDuration() : 0;
        if (d) cur.textContent = fmt((parseFloat(seek.value) / 100) * d);
    });
    seek.addEventListener('change', () => {
        dragging = false;
        if (!ready()) return;
        const target = (seek.value / 100) * (player.getDuration() || 0);
        player.seekTo(target, true);
        if (player.getPlayerState() !== window.YT.PlayerState.PLAYING) player.playVideo();
    });

    // Hover time tooltip over the seek bar.
    if (seekWrap && seekTip) {
        seekWrap.addEventListener('pointermove', (e) => {
            const r = seekWrap.getBoundingClientRect();
            const raw = Math.max(0, Math.min(1, (e.clientX - r.left) / r.width));
            seekTip.classList.remove('hidden');
            seekTip.style.left = (raw * 100).toFixed(2) + '%';
            const d = ready() && player.getDuration ? player.getDuration() : 0;
            seekTip.textContent = fmt(raw * (d || 0));
        });
        seekWrap.addEventListener('pointerleave', () => seekTip.classList.add('hidden'));
    }

    // Smooth time readout + progress track + accumulate genuine watch time.
    setInterval(() => {
        if (!ready()) return;
        try {
            const d = player.getDuration();
            const c = player.getCurrentTime();
            if (!d) return;
            const pct = (c / d) * 100;
            if (!dragging) {
                seek.value = pct;
                cur.textContent = fmt(c);
            }
            if (playedBar) playedBar.style.width = pct + '%';
            if (seekKnob) seekKnob.style.left = pct + '%';
            if (bufferedBar) {
                const loaded = player.getVideoLoadedFraction ? (player.getVideoLoadedFraction() || 0) : 0;
                bufferedBar.style.width = Math.min(100, pct + loaded * 100) + '%';
            }
            dur.textContent = fmt(d);
            // Accumulate while playing. The ENDED state also counts: at that
            // point getCurrentTime() equals the duration, and skipping it left
            // the last seconds unwatched — which is why completion sometimes
            // never reached 95%.
            //
            // The old rule threw away any gap of two seconds or more. That
            // looked like a guard against seeking, but it also threw away the
            // real watch time lost to buffering, which is exactly what a
            // student on a slow connection experiences. The percentage then
            // crawled and the lesson never completed.
            //
            // The rule now is: credit the time the clock genuinely advanced
            // while the player was playing, and reset the reference only when
            // playback actually stops. A seek is detected by the clock
            // jumping backwards or by a gap larger than the whole video,
            // and in both cases the reference is re-based instead of
            // discarding the history.
            const state = player.getPlayerState();
            if (state === window.YT.PlayerState.PLAYING || state === window.YT.PlayerState.ENDED) {
                const delta = c - lastTime;
                if (delta > 0 && delta <= Math.max(5, d * 0.05)) {
                    watched += delta;
                }
                lastTime = c;
            } else {
                // Not playing: re-base so the next playing tick measures
                // from here rather than from before the pause.
                lastTime = c;
            }
        } catch (_) {}
    }, 250);

    // Push progress while playing. Runs every 3s so completion lands within a few
    // seconds of crossing 95%, then stops once the lesson is complete.
    let lastSent = -1;
    setInterval(() => {
        if (completed) return;
        if (!ready() || !player.getDuration || !player.getDuration()) return;
        const total = player.getDuration();
        const percent = Math.min(100, Math.round((watched / total) * 100));
        setBar(percent);

        // Always ask the server when the bar is close to the end, even if the
        // percent didn't visibly change — guarantees completion is detected.
        if (percent < 90 && percent === lastSent) return;
        lastSent = percent;

        report({ percent }).then(d => {
            if (d && d.completed) markCompletedUI();
        });
    }, 3000);

    // Controls chrome: auto-hide only while playing; never while a menu is open.
    let hideTimer;
    function showControls() {
        controls.style.opacity = '1';
        controls.style.pointerEvents = '';
        clearTimeout(hideTimer);
        hideTimer = setTimeout(() => {
            if (!ready()) return;
            if (menuOpen()) return; // keep chrome up while browsing quality/speed
            if (player.getPlayerState() === window.YT.PlayerState.PLAYING) {
                controls.style.opacity = '0';
                controls.style.pointerEvents = 'none';
            }
        }, 3000);
    }
    // The cover plate stays permanently opaque: it masks YouTube's own control
    // bar, while our chrome sits above it (z-20 vs z-11) and stays visible.
    showControls();

    shell.addEventListener('mousemove', showControls);
    shell.addEventListener('touchstart', showControls, { passive: true });
    shell.addEventListener('mouseleave', () => {
        // No persist idling veil: only the controls fade, the video stays fully visible.
        if (ready() && player.getPlayerState() === window.YT.PlayerState.PLAYING) controls.style.opacity = '0';
    });
    controls.addEventListener('mouseenter', () => clearTimeout(hideTimer));
    controls.addEventListener('mouseleave', showControls);

    // Modern touch: swipe/double-tap region is just our shield toggle (already wired).
    if (volGroup && matchMedia('(hover: none)').matches) {
        // Keep the slider reachable but always visible on touch devices.
        volGroup.style.setProperty('--vb-vol-w', '4.5rem');
    }

    // ---------- Keyboard ----------
    document.addEventListener('keydown', (e) => {
        if (e.target && ['INPUT', 'TEXTAREA', 'SELECT', 'BUTTON'].includes(e.target.tagName)) return;
        if (!ready()) return;
        switch (e.key) {
            case ' ':
            case 'k':
            case 'K':
                e.preventDefault(); toggle(); break;
            case 'ArrowRight': e.preventDefault(); seekBy(10); showControls(); break;
            case 'ArrowLeft':  e.preventDefault(); seekBy(-10); showControls(); break;
            case 'ArrowUp':
                e.preventDefault();
                volume = Math.min(100, volume + 5); muted = false; applyVolume(true); showControls(); break;
            case 'ArrowDown':
                e.preventDefault();
                volume = Math.max(0, volume - 5); muted = volume === 0; applyVolume(true); showControls(); break;
            case 'm':
            case 'M':
                toggleMute(); showControls(); break;
            case 'f':
            case 'F':
                e.preventDefault(); toggleFull(); break;
            case 'Escape':
                closeMenus(); break;
            default:
                if (/^[0-9]$/.test(e.key)) {
                    const d = player.getDuration();
                    if (d) player.seekTo((parseInt(e.key, 10) / 10) * d, true);
                }
        }
    });

    // Warn if the iframe API script fails to load at all. This is only a
    // fallback: the player itself reports a real failure through onError,
    // and a slow API download must not be mistaken for a broken video.
    window.addEventListener('load', () => {
        setTimeout(() => {
            if (!window.YT) showPlayerError(null);
        }, 15000);
    });

    // Safety net: if the server already considers this lesson complete (e.g. the
    // student finished it on another device), reflect it in the UI immediately.
    window.__lessonMarkComplete = markCompletedUI;
})();
</script>
@endpush
@endif
