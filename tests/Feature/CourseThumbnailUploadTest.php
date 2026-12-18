<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Course thumbnails are often supplied as AVIF, which Laravel's built-in
 * `image` rule rejects ("The thumbnail field must be an image"). These tests
 * lock in that AVIF uploads validate, are normalised to a browser-safe format,
 * and reach the public homepage.
 */
class CourseThumbnailUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    private function makeAvif(): UploadedFile
    {
        // A real AVIF payload; fall back to a PNG payload named .avif when the
        // GD build cannot write AVIF, so the test still exercises the path.
        $source = public_path('images/videos/forex-beginner-30min.jpg');
        $path = tempnam(sys_get_temp_dir(), 'avif').'.avif';

        if (is_file($source) && function_exists('imageavif')) {
            $image = imagecreatefromjpeg($source);
            imageavif($image, $path, 70);
            imagedestroy($image);

            return new UploadedFile($path, 'thumb.avif', 'image/avif', null, true);
        }

        $png = $this->generateImage('thumb.png', 40, 40);
        $bytes = file_get_contents($png->getRealPath());
        file_put_contents($path, $bytes);

        return new UploadedFile($path, 'thumb.avif', 'image/avif', null, true);
    }

    public function test_avif_thumbnail_upload_is_accepted(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'AVIF Thumbnail Course',
                'price' => 0,
                'status' => 'draft',
                'thumbnail' => $this->makeAvif(),
            ]);

        $response->assertSessionHasNoErrors();

        $course = Course::where('title', 'AVIF Thumbnail Course')->firstOrFail();
        $this->assertNotEmpty($course->thumbnail, 'The thumbnail path should be stored on the course.');
        $this->assertStringStartsWith('courses/', $course->thumbnail);
        Storage::disk('public')->assertExists($course->thumbnail);
    }

    public function test_avif_thumbnail_is_stored_as_avif_with_a_jpeg_fallback(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'AVIF Format Course',
                'price' => 0,
                'status' => 'draft',
                'thumbnail' => $this->makeAvif(),
            ])
            ->assertSessionHasNoErrors();

        $course = Course::where('title', 'AVIF Format Course')->firstOrFail();

        // The stored path is the master format. AVIF is the smallest, so it
        // is what the browser is sent to.
        $this->assertStringEndsWith('.avif', $course->thumbnail);

        $contents = Storage::disk('public')->get($course->thumbnail);

        $this->assertNotEmpty($contents);
        $this->assertSame(
            'image/avif',
            (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents),
            'An AVIF upload is stored as AVIF.'
        );

        // The JPEG fallback has to exist beside it, so a browser without
        // AVIF support still gets a picture.
        $base = substr($course->thumbnail, 0, -(strlen(pathinfo($course->thumbnail, PATHINFO_EXTENSION)) + 1));

        Storage::disk('public')->assertExists($base.'.jpg');
    }

    public function test_home_renders_the_stored_course_thumbnail(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'Rendered Thumbnail Course',
                'price' => 0,
                'status' => 'published',
                'is_featured' => 1,
                'position' => 0,
                'thumbnail' => $this->makeAvif(),
            ])
            ->assertSessionHasNoErrors();

        $course = Course::where('title', 'Rendered Thumbnail Course')->firstOrFail();

        // The public card must point at the public disk path, not a bare
        // relative path that would 404.
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('/storage/'.$course->thumbnail, $html);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'Bad Upload Course',
                'price' => 0,
                'status' => 'draft',
                'thumbnail' => UploadedFile::fake()->create('notes.txt', 8),
            ])
            ->assertSessionHasErrors('thumbnail');
    }
}
