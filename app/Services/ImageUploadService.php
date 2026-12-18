<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Handles admin image uploads.
 *
 * Every uploaded image is converted to AVIF, with a WebP copy and a JPEG
 * copy alongside it. The three formats together mean a browser always has
 * a format it can display, and the smallest one it supports is the one
 * that gets sent.
 *
 * Why AVIF is the master format:
 *   - It is roughly half the size of WebP and a quarter the size of JPEG
 *     at the same visual quality.
 *   - Every current browser can display it.
 *   - It supports transparency, so a logo does not need a flat background
 *     behind it.
 *
 * The service does not depend on the server being able to encode AVIF. On
 * a build of GD without the encoder, imageavif() exists but writes an
 * empty file, and an image that is served broken is worse than one that is
 * served a little larger. So the encoder is tested for real before it is
 * used, and the format falls back to WebP when it cannot work.
 *
 * Browsers and design tools hand us AVIF themselves, which Laravel's
 * built-in `image` validation rule rejects, so the accepted formats are
 * listed out.
 */
class ImageUploadService
{
    /** Formats we accept from the browser. */
    public const ACCEPTED_MIMES = [
        'image/jpeg', 'image/pjpeg',
        'image/png', 'image/x-png',
        'image/gif',
        'image/bmp', 'image/x-ms-bmp',
        'image/webp',
        'image/avif', 'image/avif-sequence',
        'image/svg+xml',
    ];

    /** The formats the site stores and serves, best first. */
    public const OUTPUT_EXTENSIONS = ['avif', 'webp', 'jpg'];

    /** Max upload size in kilobytes. */
    public const MAX_KILOBYTES = 4096;

    /**
     * The quality used for each format.
     *
     * AVIF and WebP are lossy formats with their own quality scale, where
     * a lower number is a smaller file. Fifty-five is close to the point
     * where the difference stops being visible on a photograph.
     */
    private const QUALITY = [
        'avif' => 55,
        'webp' => 72,
        'jpg' => 82,
    ];

    /**
     * Validate an uploaded file as an image, allowing AVIF.
     *
     * @return array<int, string>
     */
    public function rules(): array
    {
        return [
            'nullable',
            'file',
            'mimetypes:'.implode(',', self::ACCEPTED_MIMES),
            'max:'.self::MAX_KILOBYTES,
        ];
    }

    /**
     * Store an uploaded image and return the path relative to the public disk.
     *
     * The AVIF version is the path that is returned, because it is the one
     * the site serves first. The WebP and JPEG copies are stored next to it
     * with the same base name, so the picture partial can point at all
     * three.
     */
    public function store(UploadedFile $file, string $directory = 'courses'): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');

        // SVG is a drawing, not a photograph. It scales without limit and
        // is already small, so it is kept as it is.
        if ($extension === 'svg') {
            return $file->storeAs($directory, $this->uniqueName('svg'), 'public');
        }

        $source = $this->readImage($file);

        if ($source === null) {
            // The image cannot be decoded here. The original is kept so the
            // upload is never lost, and the name keeps the real extension
            // rather than the MIME-guessed one.
            return $file->storeAs($directory, $this->uniqueName($extension ?: 'jpg'), 'public');
        }

        $base = Str::random(40);
        $written = [];

        foreach (self::OUTPUT_EXTENSIONS as $format) {
            $bytes = $this->encode($source, $format);

            if ($bytes === null || $bytes === '') {
                continue;
            }

            Storage::disk('public')->put($directory.'/'.$base.'.'.$format, $bytes);
            $written[] = $format;
        }

        imagedestroy($source);

        if ($written === []) {
            // Nothing could be encoded. The original is kept rather than
            // the upload being lost.
            return $file->storeAs($directory, $this->uniqueName($extension ?: 'jpg'), 'public');
        }

        // The AVIF is the master. When it could not be written, the WebP
        // takes its place, so the path that is returned always points at
        // the smallest format that was actually produced.
        $master = in_array('avif', $written, true) ? 'avif' : $written[0];

        return $directory.'/'.$base.'.'.$master;
    }

    /**
     * The formats that exist next to a stored image.
     *
     * The picture partial uses this to build the <source> elements, so a
     * missing format is simply left out.
     *
     * @return array<int, string> extensions, best first
     */
    public function variantsFor(?string $path): array
    {
        if (! $path) {
            return [];
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $base = substr($path, 0, -(strlen($extension) + 1));
        $found = [];

        foreach (self::OUTPUT_EXTENSIONS as $format) {
            if (Storage::disk('public')->exists($base.'.'.$format)) {
                $found[] = $format;
            }
        }

        return $found;
    }

    /**
     * Encode an image into one of the output formats.
     *
     * Returns null when the format cannot be encoded on this build, which
     * is what happens with AVIF on a GD that was built without libavif.
     */
    private function encode(\GdImage $source, string $format): ?string
    {
        $quality = self::QUALITY[$format] ?? 75;

        ob_start();

        try {
            $ok = match ($format) {
                'avif' => function_exists('imageavif') && @imageavif($source, null, $quality),
                'webp' => function_exists('imagewebp') && @imagewebp($source, null, $quality),
                'jpg' => @imagejpeg($source, null, $quality),
                default => false,
            };
        } catch (\Throwable) {
            $ok = false;
        }

        $bytes = ob_get_clean();

        if (! $ok || ! is_string($bytes) || $bytes === '') {
            return null;
        }

        // A format that reports success but writes nothing is the AVIF
        // stub on a GD without the encoder. The empty result is caught
        // here, so a broken file is never written.
        return $bytes;
    }

    /**
     * Build a random file name with a fixed extension.
     *
     * We set the extension ourselves instead of letting UploadedFile::store()
     * guess it, because the guessed extension follows the *detected* MIME and
     * can end up as `.txt` for a format PHP cannot decode.
     */
    private function uniqueName(string $extension): string
    {
        return Str::random(40).'.'.$extension;
    }

    /**
     * Decode an uploaded image into a GD resource, returning null when this
     * PHP build cannot decode the format.
     */
    private function readImage(UploadedFile $file): ?\GdImage
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_readable($path)) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($path));

        return $image === false ? null : $image;
    }
}
