@extends('layouts.admin', ['title' => 'System Status'])

@section('content')
<div class="space-y-6">

    {{-- Overall verdict: one line that answers "is the site okay?" --}}
    <section class="rounded-xl border p-5
        @if($failures > 0) border-red-500/40 bg-red-500/5
        @elseif($warnings > 0) border-amber-500/40 bg-amber-500/5
        @else border-emerald-500/40 bg-emerald-500/5 @endif">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-semibold">
                    @if($failures > 0)
                        {{ $failures }} problem{{ $failures === 1 ? '' : 's' }} need attention
                    @elseif($warnings > 0)
                        Everything works, with {{ $warnings }} warning{{ $warnings === 1 ? '' : 's' }}
                    @else
                        Everything is working
                    @endif
                </h1>
                <p class="mt-1 text-xs text-white/50">
                    Last checked just now. Everything on this page is safe to use — no technical knowledge needed.
                </p>
            </div>
            <a href="{{ route('admin.system.index') }}" class="btn-gold !px-4 !py-2 text-xs">Check again</a>
        </div>
    </section>

    {{-- The checks --}}
    <section class="space-y-3">
        @foreach($checks as $check)
            <div class="rounded-xl border border-white/10 bg-[#111] p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-block h-2 w-2 shrink-0 rounded-full
                                @if($check['state'] === 'ok') bg-emerald-400
                                @elseif($check['state'] === 'warn') bg-amber-400
                                @else bg-red-500 @endif"></span>
                            <h3 class="text-sm font-semibold">{{ $check['name'] }}</h3>
                            <span class="text-[10px] uppercase tracking-wide text-white/30">
                                @if($check['state'] === 'ok') OK
                                @elseif($check['state'] === 'warn') Warning
                                @else Problem @endif
                            </span>
                        </div>
                        <p class="mt-1 pl-4 text-xs text-white/50">{{ $check['explanation'] }}</p>
                        <p class="mt-1 pl-4 text-xs text-white/80">{{ $check['detail'] }}</p>

                        @if(! empty($check['fix']))
                            <p class="mt-2 ml-4 rounded-lg border border-amber-500/25 bg-amber-500/10 px-3 py-2 text-xs text-amber-200">
                                <strong>What to do:</strong> {{ $check['fix'] }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </section>

    {{-- Safe actions --}}
    <section class="rounded-xl border border-white/10 bg-[#111] p-5">
        <h2 class="mb-1 text-sm font-semibold text-[var(--color-gold)]">Safe actions</h2>
        <p class="mb-4 text-xs text-white/50">
            These buttons are safe to press. Each one only does the thing it says and reports back what happened.
        </p>

        <div class="grid gap-4 md:grid-cols-2">

            {{-- Maintenance mode --}}
            <div class="rounded-lg border border-white/10 bg-black/30 p-4">
                <h3 class="text-sm font-semibold">Close the site for changes</h3>
                <p class="mt-1 text-xs text-white/50">
                    Turns the public site into a simple "we are working on it" page. Students and visitors cannot
                    browse or enroll while it is on. You can still sign in and use everything below.
                </p>
                <form method="POST" action="{{ route('admin.system.maintenance') }}" class="mt-3">
                    @csrf
                    @if($maintenanceOn)
                        <input type="hidden" name="enabled" value="0">
                        <button class="w-full rounded bg-emerald-500/20 px-4 py-2 text-xs font-semibold text-emerald-300 hover:bg-emerald-500/30">
                            Turn maintenance mode OFF — reopen the site
                        </button>
                    @else
                        <input type="hidden" name="enabled" value="1">
                        <button class="w-full rounded bg-amber-500/20 px-4 py-2 text-xs font-semibold text-amber-300 hover:bg-amber-500/30">
                            Turn maintenance mode ON — close the site
                        </button>
                    @endif
                </form>
            </div>

            {{-- Backup --}}
            <div class="rounded-lg border border-white/10 bg-black/30 p-4">
                <h3 class="text-sm font-semibold">Back up the site now</h3>
                <p class="mt-1 text-xs text-white/50">
                    Copies the database and every uploaded file into an encrypted backup. Run one before any large
                    change, and keep the encryption key safe — without it the backup cannot be restored.
                </p>
                <form method="POST" action="{{ route('admin.system.backup') }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="text" name="destinations" placeholder="Leave blank to use the configured location"
                           class="field text-xs">
                    <button class="w-full rounded bg-white/10 px-4 py-2 text-xs font-semibold hover:bg-white/15">
                        Run a backup now
                    </button>
                </form>

                @if($recentBackups)
                    <div class="mt-3 border-t border-white/10 pt-3">
                        <p class="mb-2 text-[11px] text-white/40">Recent backups</p>
                        @foreach($recentBackups as $backup)
                            <div class="mb-1 flex items-center justify-between gap-2 text-[11px]">
                                <span class="truncate text-white/60" title="{{ $backup['name'] }}">{{ $backup['name'] }}</span>
                                <span class="shrink-0 text-white/35">{{ $backup['size'] }} · {{ $backup['age'] }}</span>
                            </div>
                            <form method="POST" action="{{ route('admin.system.backup.verify') }}" class="mb-2">
                                @csrf
                                <input type="hidden" name="file" value="{{ $backup['path'] }}">
                                <button class="w-full rounded border border-white/10 px-3 py-1 text-[11px] hover:bg-white/10">
                                    Verify "{{ $backup['name'] }}" can be restored
                                </button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Certificates --}}
            <div class="rounded-lg border border-white/10 bg-black/30 p-4">
                <h3 class="text-sm font-semibold">Rebuild certificate PDFs</h3>
                <p class="mt-1 text-xs text-white/50">
                    {{ $certStats['issued'] }} certificate(s) issued, {{ $certStats['with_pdf'] }} PDF file(s) on disk.
                    Use this if a student says their certificate will not download.
                </p>
                <form method="POST" action="{{ route('admin.system.certificates') }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="text" name="user" placeholder="Student email (blank = everyone)"
                           class="field text-xs">
                    <button class="w-full rounded bg-white/10 px-4 py-2 text-xs font-semibold hover:bg-white/15">
                        Rebuild the missing PDFs
                    </button>
                </form>
            </div>

            {{-- Test email --}}
            <div class="rounded-lg border border-white/10 bg-black/30 p-4">
                <h3 class="text-sm font-semibold">Send a test email</h3>
                <p class="mt-1 text-xs text-white/50">
                    Sends a short message so you can confirm outgoing mail works. Use this before you promise a
                    student that they will receive something.
                </p>
                <form method="POST" action="{{ route('admin.system.test-email') }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="email" name="to" placeholder="Leave blank to use the support address"
                           class="field text-xs">
                    <button class="w-full rounded bg-white/10 px-4 py-2 text-xs font-semibold hover:bg-white/15">
                        Send the test email
                    </button>
                </form>
            </div>
        </div>
    </section>

    {{-- Reference --}}
    <section class="rounded-xl border border-white/10 bg-[#111] p-5">
        <h2 class="mb-3 text-sm font-semibold text-[var(--color-gold)]">Reference</h2>
        <dl class="grid gap-3 text-xs sm:grid-cols-2">
            <div>
                <dt class="text-white/40">Site address</dt>
                <dd class="text-white/80">{{ $appUrl }}</dd>
            </div>
            <div>
                <dt class="text-white/40">Published courses</dt>
                <dd class="text-white/80">{{ $certStats['courses'] }}</dd>
            </div>
            <div>
                <dt class="text-white/40">Certificates issued</dt>
                <dd class="text-white/80">{{ $certStats['issued'] }}</dd>
            </div>
            <div>
                <dt class="text-white/40">Certificate PDFs on disk</dt>
                <dd class="text-white/80">{{ $certStats['with_pdf'] }}</dd>
            </div>
        </dl>
    </section>

</div>
@endsection
