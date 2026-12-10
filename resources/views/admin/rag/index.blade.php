@extends('layouts.admin', ['title' => 'AI Knowledge Base (RAG)'])

@section('content')
<div class="grid gap-6 lg:grid-cols-[1fr_380px]">

    {{-- LEFT: configuration --}}
    <div class="space-y-6">
        <div class="rounded-xl border border-white/10 bg-[#111] p-5">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-sm font-semibold">AI Assistant settings</h2>
                <span class="rounded px-2 py-0.5 text-[11px] {{ $settings['key'] ? 'bg-emerald-500/15 text-emerald-300' : 'bg-amber-500/15 text-amber-300' }}">
                    {{ $settings['key'] ? 'AI mode (semantic)' : 'Keyword mode (no API key)' }}
                </span>
            </div>

            <p class="mb-4 text-xs text-white/50">
                The chat widget answers <b>only</b> from the document below. Leave the API key blank to use built-in keyword search (free, no setup) — the assistant still answers from your document.
            </p>

            <form method="POST" action="{{ route('admin.rag.settings') }}" class="space-y-4">@csrf @method('PUT')

                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" name="enabled" value="1" @checked($settings['enabled'])>
                    Enable the AI Assistant tab in the chat widget
                </label>

                <div>
                    <label class="mb-1 block text-xs text-white/50">API key <span class="text-white/30">(OpenAI or any compatible provider)</span></label>
                    <input name="openai_key" type="password" autocomplete="off"
                           class="field text-xs"
                           placeholder="{{ $settings['key'] ? '•••••••• (saved — leave blank to keep)' : 'sk-... (blank = keyword mode)' }}">
                    @if($settings['key'])
                        <label class="mt-1 flex items-center gap-1.5 text-[11px] text-white/40">
                            <input type="checkbox" name="clear_key" value="1"> Remove the saved key
                        </label>
                    @endif
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Base URL</label>
                        <input name="base_url" value="{{ $settings['base_url'] }}" class="field text-xs" placeholder="https://api.openai.com/v1">
                        <p class="mt-1 text-[10px] text-white/30">Works with OpenAI, OpenRouter, Groq, etc.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Chat model</label>
                        <input name="chat_model" value="{{ $settings['chat_model'] }}" class="field text-xs" placeholder="gpt-4o-mini">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Embedding model</label>
                        <input name="embedding_model" value="{{ $settings['embedding_model'] }}" class="field text-xs" placeholder="text-embedding-3-small">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-white/50">Fallback message</label>
                        <input name="fallback" value="{{ $settings['fallback'] }}" class="field text-xs">
                    </div>
                </div>

                <button class="btn-gold !px-5 !py-2 text-xs">Save settings</button>
                <p class="text-[10px] text-white/30">After changing the API key or embedding model, re-save your document below to rebuild the index.</p>
            </form>
        </div>

        {{-- Current document --}}
        <div class="rounded-xl border border-white/10 bg-[#111] p-5">
            <h2 class="mb-2 text-sm font-semibold">Active document</h2>
            @if($document)
                <p class="text-sm"><span class="font-medium">{{ $document->title }}</span> <span class="text-white/40">({{ $document->filename }})</span></p>
                <p class="mt-1 text-xs text-white/50">Indexed {{ $document->indexed_at?->diffForHumans() }} · {{ $document->chunks()->count() }} chunks</p>
            @else
                <p class="text-sm text-white/40">No document yet. Add one on the right to activate the assistant.</p>
            @endif

            <h3 class="mb-2 mt-5 text-sm font-semibold">History</h3>
            <div class="space-y-1">
                @forelse($documents as $d)
                    <div class="flex justify-between rounded bg-white/5 px-3 py-1.5 text-xs">
                        <span>{{ $d->title }} <span class="text-white/40">({{ $d->filename }})</span></span>
                        <span class="{{ $d->is_active ? 'text-emerald-300' : 'text-white/30' }}">{{ $d->is_active ? 'Active' : 'Archived' }}</span>
                    </div>
                @empty
                    <p class="text-xs text-white/30">Nothing yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- RIGHT: add document --}}
    <div class="space-y-6">
        <div class="rounded-xl border border-[var(--color-gold)]/30 bg-[var(--color-gold)]/5 p-5">
            <h2 class="mb-1 text-sm font-semibold text-[var(--color-gold)]">Paste text</h2>
            <p class="mb-3 text-[11px] text-white/50">Easiest option — paste your course guide, FAQ or policies directly. No file or API key needed.</p>
            <form method="POST" action="{{ route('admin.rag.text') }}" class="space-y-3">@csrf
                <input name="title" class="field text-xs" placeholder="Document title (e.g. Course Guide & FAQ)" required>
                <textarea name="text" rows="9" class="field text-xs" placeholder="Paste your document text here…" required></textarea>
                <button class="btn-gold w-full !py-2 text-xs">Save & index</button>
            </form>
        </div>

        <div class="rounded-xl border border-white/10 bg-[#111] p-5">
            <h2 class="mb-3 text-sm font-semibold">Upload a file</h2>
            <form method="POST" action="{{ route('admin.rag.store') }}" enctype="multipart/form-data" class="space-y-3">@csrf
                <input name="title" class="field text-xs" placeholder="Document title" required>
                <input type="file" name="file" accept=".txt,.md,.csv,.json" class="field !py-2 text-xs" required>
                <button class="w-full rounded-lg border border-white/15 bg-white/5 py-2 text-xs hover:text-white">Upload & reindex</button>
            </form>
        </div>
    </div>
</div>
@endsection
