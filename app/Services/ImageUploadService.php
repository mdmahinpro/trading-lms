<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Handles admin image uploads.
 *
 * Browsers and design tools increasingly hand us AVIF, which Laravel's built-in
 * `image` validation rule rejects (it only allows jpg/jpeg/png/gif/bmp/webp).
 * We accept AVIF explicitly and normalise it to a format every browser can
 * display, so an uploaded thumbnail always shows up on the site.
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

    /** Formats the site stores and serves. */
    public const OUTPUT_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /** Max upload size in kilobytes. */
    public const MAX_KILOBYTES = 4096;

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
     * AVIF is converted to JPEG so it renders in every browser; other formats
     * are stored as-is.
     */
    public function store(UploadedFile $file, string $directory = 'courses'): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');

        if ($extension === 'avif') {
            return $this->storeConverted($file, $directory, 'jpg');
        }

        if ($extension === 'svg') {
            // SVG is already web-safe; keep it verbatim.
            return $file->storeAs($directory, $this->uniqueName('svg'), 'public');
        }

        if (! in_array($extension, self::OUTPUT_EXTENSIONS, true)) {
            $extension = 'jpg';
        }

        return $file->storeAs($directory, $this->uniqueName($extension), 'public');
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
     * Convert an AVIF upload to JPEG and store it on the public disk.
     */
    private function storeConverted(UploadedFile $file, string $directory, string $targetExtension): string
    {
        $source = $this->readImage($file);

        if ($source === null) {
            // No decoder available (no GD AVIF support). Fall back to storing
            // the original file so the upload is never lost. The name keeps the
            // real .avif extension instead of the MIME-guessed one.
            return $file->storeAs($directory, $this->uniqueName($file, 'avif'), 'public');
        }

        [$width, $height] = $this->dimensions($source);
        $canvas = imagecreatetruecolor($width, $height);

        // Flatten transparency onto black, then save as JPEG.
        imagealphablending($canvas, false);
        imagesavealpha($canvas, false);
        $background = imagecolorallocate($canvas, 0, 0, 0);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $background);
        imagealphablending($canvas, true);
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);
        imagedestroy($source);

        ob_start();
        imagejpeg($canvas, null, 85);
        $bytes = ob_get_clean();
        imagedestroy($canvas);

        $name = Str::random(40).'.'.$targetExtension;
        Storage::disk('public')->put($directory.'/'.$name, $bytes);

        return $directory.'/'.$name;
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

    /**
     * @return array{0: int, 1: int}
     */
    private function dimensions(\GdImage $image): array
    {
        $width = imagesx($image);
        $height = imagesy($image);

        return [max(1, $width), max(1, $height)];
    }
}
