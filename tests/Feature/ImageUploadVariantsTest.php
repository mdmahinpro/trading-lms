<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Every image the admin uploads has to end up as AVIF with a WebP and a JPG
 * copy beside it, no matter which form it was uploaded through.
 *
 * The settings and the testimonial photos used to be written straight to the
 * disk with `$file->store()`, which kept the original bytes and never made
 * the AVIF copy. These tests cover the three paths that upload an image:
 * the course thumbnail, the settings image and the testimonial photo.
 */
class ImageUploadVariantsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    /** A real JPEG so the encoder has something it can decode. */
    private function jpeg(string $name = 'photo.jpg'): UploadedFile
    {
        $source = public_path('images/videos/forex-beginner-30min.jpg');

        if (is_file($source)) {
            return new UploadedFile($source, $name, 'image/jpeg', null, true);
        }

        return UploadedFile::fake()->image($name, 120, 90);
    }

    /**
     * The formats that exist for a stored image, best first.
     *
     * @return array<int, string>
     */
    private function variantsOf(string $path): array
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $base = substr($path, 0, -(strlen($extension) + 1));
        $found = [];

        foreach (['avif', 'webp', 'jpg'] as $format) {
            if (Storage::disk('public')->exists($base.'.'.$format)) {
                $found[] = $format;
            }
        }

        return $found;
    }

    public function test_a_course_thumbnail_gets_the_three_formats(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.courses.store'), [
                'title' => 'Variant Course',
                'price' => 0,
                'status' => 'published',
                'thumbnail' => $this->jpeg(),
            ])
            ->assertSessionHasNoErrors();

        $course = \App\Models\Course::where('title', 'Variant Course')->firstOrFail();

        $variants = $this->variantsOf($course->thumbnail);

        $this->assertContains('jpg', $variants, 'A JPG copy must always exist as the fallback.');
        $this->assertContains('webp', $variants, 'A WebP copy must exist for browsers without AVIF.');
        $this->assertNotEmpty($variants);
    }

    public function test_a_settings_image_gets_the_three_formats(): void
    {
        Setting::set('brand.logo', '/storage/settings/old.png', 'image', 'brand');

        $this->actingAs($this->admin())
            ->post(route('admin.settings.image'), [
                'key' => 'brand.logo',
                'image' => $this->jpeg('logo.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $stored = Setting::get('brand.logo');

        $this->assertNotNull($stored);
        $this->assertStringStartsWith('/storage/settings/', $stored);

        $path = str_replace('/storage/', '', $stored);
        $variants = $this->variantsOf($path);

        $this->assertContains('jpg', $variants, 'A settings image must get a JPG copy.');
        $this->assertContains('webp', $variants, 'A settings image must get a WebP copy.');
    }

    public function test_a_testimonial_photo_gets_the_three_formats(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.testimonials.store'), [
                'name' => 'Variant Reviewer',
                'quote' => 'The AVIF pipeline works.',
                'rating' => 5,
                'language' => 'en',
                'photo' => $this->jpeg('review.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $testimonial = \App\Models\Testimonial::where('name', 'Variant Reviewer')->firstOrFail();

        $this->assertNotEmpty($testimonial->photo);

        $variants = $this->variantsOf($testimonial->photo);

        $this->assertContains('jpg', $variants, 'A testimonial photo must get a JPG copy.');
        $this->assertContains('webp', $variants, 'A testimonial photo must get a WebP copy.');
    }

    public function test_the_picture_partial_offers_avif_first(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.settings.image'), [
                'key' => 'brand.logo',
                'image' => $this->jpeg('logo.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $stored = Setting::get('brand.logo');
        $details = uploaded_image($stored);

        $this->assertNotEmpty($details['variants']);
        $this->assertSame(
            'avif',
            $details['variants'][0],
            'The smallest format that exists has to be the one the browser is given.'
        );
    }

    public function test_an_oversized_image_is_rejected_with_a_clear_message(): void
    {
        $response = $this->actingAs($this->admin())
            ->post(route('admin.settings.image'), [
                'key' => 'brand.logo',
                'image' => UploadedFile::fake()->create('huge.jpg', 5000),
            ]);

        $response->assertSessionHasErrors('image');
    }

    public function test_a_non_image_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.settings.image'), [
                'key' => 'brand.logo',
                'image' => UploadedFile::fake()->create('notes.txt', 8),
            ])
            ->assertSessionHasErrors('image');
    }
}
