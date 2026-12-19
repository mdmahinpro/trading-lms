<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The course editor saves the thumbnail itself and then refreshes its own
 * preview.
 *
 * The preview used to be rebuilt from the file name, which produced a broken
 * image whenever the stored path was not what the code expected. The server
 * now sends the thumbnail with the formats it was written in, and the
 * editor uses those.
 */
class CourseEditorThumbnailTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Editor',
            'email' => 'editor-thumb@test.com',
            'phone' => '1',
            'password' => bcrypt('Password123'),
            'status' => User::APPROVED,
            'is_admin' => true,
        ]);
    }

    private function jpeg(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'thumb').'.jpg';
        $image = imagecreatetruecolor(120, 80);
        imagefill($image, 0, 0, imagecolorallocate($image, 10, 120, 220));
        imagejpeg($image, $path, 90);
        imagedestroy($image);

        return new UploadedFile($path, 'thumb.jpg', 'image/jpeg', null, true);
    }

    public function test_the_editor_payload_carries_the_thumbnail_and_its_formats(): void
    {
        Storage::fake('public');
        $this->seed();

        $course = Course::orderBy('position')->firstOrFail();

        $response = $this->actingAs($this->admin())
            ->putJson(route('admin.editor.courses.update', $course), [
                'title' => 'Editor Course',
                'thumbnail' => $this->jpeg(),
            ]);

        $response->assertOk();

        $payload = $response->json('course');

        $this->assertNotNull($payload['thumbnail'], 'The payload must carry the thumbnail.');
        $this->assertStringEndsWith('.avif', $payload['thumbnail']);
        $this->assertNotNull($payload['thumbnail_base'], 'The payload must carry the base path.');
        $this->assertContains('avif', $payload['thumbnail_variants']);
        $this->assertContains('webp', $payload['thumbnail_variants']);
        $this->assertContains('jpg', $payload['thumbnail_variants']);
    }

    public function test_the_editor_payload_carries_no_thumbnail_when_there_is_none(): void
    {
        Storage::fake('public');
        $this->seed();

        $course = Course::orderBy('position')->firstOrFail();
        $course->update(['thumbnail' => null]);

        $response = $this->actingAs($this->admin())
            ->putJson(route('admin.editor.courses.update', $course), [
                'title' => 'Editor Course',
            ]);

        $response->assertOk();

        $payload = $response->json('course');

        $this->assertNull($payload['thumbnail']);
        $this->assertNull($payload['thumbnail_base']);
        $this->assertSame([], $payload['thumbnail_variants']);
    }

    public function test_the_thumbnail_is_stored_as_avif_with_the_other_formats_beside_it(): void
    {
        Storage::fake('public');
        $this->seed();

        $course = Course::orderBy('position')->firstOrFail();

        $this->actingAs($this->admin())
            ->putJson(route('admin.editor.courses.update', $course), [
                'title' => 'Editor Course',
                'thumbnail' => $this->jpeg(),
            ])
            ->assertOk();

        $course->refresh();

        $this->assertStringEndsWith('.avif', $course->thumbnail);

        $base = substr($course->thumbnail, 0, -(strlen(pathinfo($course->thumbnail, PATHINFO_EXTENSION)) + 1));

        foreach (['avif', 'webp', 'jpg'] as $format) {
            Storage::disk('public')->assertExists($base.'.'.$format);
        }
    }
}
