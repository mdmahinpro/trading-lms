{{--
    A drag-and-drop image upload field.

    The plain file input was the reason the upload fields felt broken: it
    showed a bare "Choose File" button, it gave no feedback about what
    had been picked, and it gave no hint about what would happen to the
    file afterwards.

    This field shows the current image, accepts a drop or a click, names
    the file as soon as it is chosen, and says what the file will be
    turned into. The real file input stays in the form so the browser
    still posts the file.

    Usage:
        @include('partials.image-upload', [
            'name' => 'thumbnail',
            'label' => 'Thumbnail',
            'hint' => 'Shown on the course card and the course page.',
            'src' => $course->thumbnail ? uploaded_image($course->thumbnail) : null,
            'accept' => 'image/*',
        ])
--}}
@php
    $inputId = 'upload-'.($name ?? 'image').'-'.substr(md5($attributes['data-field'] ?? $name ?? 'image'), 0, 6);
    // The course editor watches for "data-course-field" and uploads the
    // file itself, so the attribute has to carry the same name.
    $fieldKey = $attributes['data-course-field'] ?? ($attributes['data-field'] ?? null);
    $currentSrc = $src['src'] ?? null;
    $variants = $src['variants'] ?? [];
    $base = $src['base'] ?? null;
    $accept = $accept ?? 'image/*';
@endphp

<div class="upload-field" data-upload-field>
    {{-- The current image, or a placeholder when there is none. --}}
    <div class="upload-field-preview">
        @if($currentSrc)
            <picture>
                @foreach(['avif' => 'image/avif', 'webp' => 'image/webp'] as $ext => $type)
                    @if(in_array($ext, $variants, true) && $base)
                        <source type="{{ $type }}" srcset="{{ $base }}.{{ $ext }}">
                    @endif
                @endforeach
                <img src="{{ $currentSrc }}" alt="{{ $alt ?? ($label ?? 'Uploaded image') }}" class="upload-field-image">
            </picture>
        @else
            <span class="upload-field-placeholder">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M18 12.75h.008v.008H18v-.008zM3.75 19.5h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z"/>
                </svg>
                <span class="text-[11px]">No image yet</span>
            </span>
        @endif
    </div>

    {{-- The drop zone. Clicking it opens the file picker. --}}
    <label for="{{ $inputId }}" class="upload-field-drop" data-upload-drop>
        <span class="upload-field-drop-title">Drop an image here, or click to choose</span>
        <span class="upload-field-drop-hint">
            @if($hint)
                {{ $hint }}
            @else
                AVIF, JPG, PNG or WebP up to 4 MB.
            @endif
        </span>
        <span class="upload-field-drop-note">
            Every upload is stored as AVIF, with a WebP and a JPG copy for older browsers.
        </span>
    </label>

    {{-- The real input. It stays in the form, so the file is posted. --}}
    <input id="{{ $inputId }}"
           type="file"
           name="{{ $name }}"
           accept="{{ $accept }}"
           class="sr-only"
           data-upload-input
           @if($fieldKey) data-course-field="{{ $fieldKey }}" @endif
           @foreach(($attributes ?? []) as $attr => $value)
               @if(in_array($attr, ['data-field', 'data-course-field'], true)) @continue @endif
               {{ $attr }}="{{ $value }}"
            @endforeach
    >

    {{-- The name of the file that was chosen. --}}
    <p class="upload-field-file" data-upload-name hidden></p>
</div>
