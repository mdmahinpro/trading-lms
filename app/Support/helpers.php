<?php

if (! function_exists('setting')) {
    /**
     * Read an admin-editable setting with a default.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return \App\Models\Setting::get($key, $default);
    }
}

if (! function_exists('uploaded_image')) {
    /**
     * The details a template needs to draw an uploaded image.
     *
     * Every uploaded image is stored three times with the same base name:
     * as AVIF, as WebP and as JPEG. This returns the URL of the smallest
     * format that exists, the URL of the base name, and the list of the
     * formats that were written, so the picture partial can offer them in
     * the right order.
     *
     * An image that was uploaded before the three-format change has only
     * one file, and that file is served as it is.
     *
     * @return array{src: ?string, base: ?string, variants: array<int, string>}
     */
    function uploaded_image(?string $path): array
    {
        if (! $path) {
            return ['src' => null, 'base' => null, 'variants' => []];
        }

        // A full URL is served as it is.
        if (str_starts_with($path, 'http')) {
            return ['src' => $path, 'base' => null, 'variants' => []];
        }

        $path = ltrim($path, '/');

        // The setting stores the public URL, which already starts with
        // /storage. The path on the disk does not. Stripping the prefix
        // once here keeps the two apart, so the URL is not built as
        // /storage/storage/...
        $diskPath = preg_replace('#^storage/#', '', $path);

        // The path is relative to the public disk, which is served from
        // /storage.
        $url = asset('storage/'.$diskPath);

        $extension = pathinfo($diskPath, PATHINFO_EXTENSION);
        $basePath = $extension !== '' ? substr($diskPath, 0, -(strlen($extension) + 1)) : $diskPath;
        $base = asset('storage/'.$basePath);

        // The formats are looked for on the disk. The disk is not hit for
        // every image on a page, only for the ones that are drawn.
        $variants = [];
        $disk = \Illuminate\Support\Facades\Storage::disk('public');

        foreach (['avif', 'webp', 'jpg'] as $format) {
            if ($disk->exists($basePath.'.'.$format)) {
                $variants[] = $format;
            }
        }

        // Nothing found next to it — the image was uploaded before the
        // three-format change, so the original file is served.
        if ($variants === []) {
            return ['src' => $url, 'base' => null, 'variants' => []];
        }

        // The smallest format that exists is the one the browser is sent
        // to by default. The others are offered as <source> elements.
        $master = $variants[0];

        return [
            'src' => $base.'.'.$master,
            'base' => $base,
            'variants' => $variants,
        ];
    }
}
