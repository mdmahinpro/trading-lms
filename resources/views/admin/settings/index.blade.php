@extends('layouts.admin', ['title' => 'Settings'])

@section('content')
<div class="space-y-6">
    @foreach($grouped as $group => $items)
        <section class="rounded-xl border border-white/10 bg-[#111] p-5">
            <h2 class="mb-4 text-sm font-semibold capitalize text-[var(--color-gold)]">{{ str_replace('_', ' ', $group) }}</h2>

            {{-- Image settings upload separately (multipart) --}}
            @php($images = $items->where('type', 'image'))
            @if($images->count())
                <div class="mb-5 grid gap-4 sm:grid-cols-2">
                    @foreach($images as $setting)
                        <div class="rounded-lg border border-white/10 bg-black/40 p-3">
                            <p class="mb-2 text-xs text-white/50">{{ $setting->key }}</p>
                            <div class="flex items-center gap-3">
                                <div class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-md bg-white/5">
                                    @if($setting->value)
                                        <img src="{{ $setting->value }}" class="h-full w-full object-contain">
                                    @else
                                        <span class="text-[10px] text-white/30">none</span>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('admin.settings.image') }}" enctype="multipart/form-data" class="flex-1 space-y-1">@csrf
                                    <input type="hidden" name="key" value="{{ $setting->key }}">
                                    <input type="file" name="image" accept="image/*" class="field !py-1.5 text-[11px]" required>
                                    <button class="w-full rounded bg-white/10 px-3 py-1 text-[11px] hover:text-white">Upload</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.settings.update') }}" class="grid gap-4 md:grid-cols-2">@csrf @method('PUT')
                @foreach($items->where('type', '!=', 'image') as $setting)
                    <div>
                        <label class="mb-1 block text-xs text-white/50">{{ $setting->key }}</label>
                        @if($setting->type === 'boolean')
                            <input type="hidden" name="settings[{{ $setting->key }}]" value="0">
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="settings[{{ $setting->key }}]" value="1" @checked($setting->value === '1')>
                                Enabled
                            </label>
                        @elseif($setting->type === 'text' || strlen((string) $setting->value) > 90)
                            <textarea name="settings[{{ $setting->key }}]" rows="3" class="field text-xs">{{ $setting->value }}</textarea>
                        @else
                            <input name="settings[{{ $setting->key }}]" value="{{ $setting->value }}" class="field text-xs">
                        @endif
                    </div>
                @endforeach
                <div class="md:col-span-2 flex justify-end">
                    <button class="btn-gold !px-6 !py-2.5 text-xs">Save {{ str_replace('_', ' ', $group) }}</button>
                </div>
            </form>
        </section>
    @endforeach
</div>
@endsection
