<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $grouped = Setting::query()->orderBy('key')->get()->groupBy('group');

        return view('admin.settings.index', compact('grouped'));
    }

    public function update(Request $request, ImageUploadService $images)
    {
        // Accept arbitrary key/value pairs posted from the settings form.
        $values = $request->input('settings', []);

        foreach ($values as $key => $value) {
            $existing = Setting::where('key', $key)->first();
            if (! $existing) {
                continue;
            }
            $type = $existing->type;
            if ($type === 'boolean') {
                $value = $value ? '1' : '0';
            }
            // Never wipe a stored image when the text box was left blank.
            // The admin form posts every input, so an empty box must not
            // clear an uploaded file.
            if ($type === 'image' && ! $value) {
                continue;
            }
            Setting::set($key, $value, $type, $existing->group);
        }

        // An uploaded file always wins over the text box value.
        foreach ($request->file('images', []) as $key => $file) {
            $existing = Setting::where('key', $key)->first();
            if (! $existing || ! $file) {
                continue;
            }
            $path = $images->store($file, 'settings');
            Setting::set($key, '/storage/'.$path, 'image', $existing->group);
        }

        return back()->with('status', 'Settings saved.');
    }

    /** Upload an image for an image-type setting (logo, mentor photo, QR codes, thumbnails). */
    public function uploadImage(Request $request, ImageUploadService $images)
    {
        $request->validate([
            'key' => ['required', 'string', 'exists:settings,key'],
            // The service accepts AVIF as well, which Laravel's own "image"
            // rule rejects. The formats are listed so a design tool that
            // hands over an AVIF is not refused.
            'image' => $images->rules(),
        ]);

        $setting = Setting::where('key', $request->key)->firstOrFail();
        $path = $images->store($request->file('image'), 'settings');

        Setting::set($setting->key, '/storage/'.$path, 'image', $setting->group);

        return back()->with('status', 'Image updated for '.$setting->key.'.');
    }
}
