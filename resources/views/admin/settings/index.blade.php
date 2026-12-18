@extends('layouts.admin', ['title' => 'Settings'])

@section('content')
<div class="space-y-6">
    @foreach($grouped as $group => $items)
        <section class="rounded-xl border border-white/10 bg-[#111] p-5">
            <h2 class="mb-4 text-sm font-semibold capitalize text-[var(--color-gold)]">{{ str_replace('_', ' ', $group) }}</h2>

            {{-- Image settings upload separately (multipart) --}}
            @php($images = $items->where('type', 'image'))
            @if($images->count())
                <div class="mb-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($images as $setting)
                        <div class="rounded-xl border border-white/10 bg-black/40 p-4">
                            <p class="mb-3 text-xs font-semibold text-white/60">{{ $setting->key }}</p>
                            <form method="POST" action="{{ route('admin.settings.image') }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="key" value="{{ $setting->key }}">
                                @include('partials.image-upload', [
                                    'name' => 'image',
                                    'label' => $setting->key,
                                    'hint' => 'Drop an image here, or click to choose.',
                                    'src' => $setting->value ? uploaded_image($setting->value) : null,
                                ])
                                <button class="mt-3 w-full rounded-lg bg-[var(--color-gold)] px-4 py-2 text-xs font-semibold text-[#121212] transition hover:brightness-110">
                                    Upload image
                                </button>
                            </form>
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
