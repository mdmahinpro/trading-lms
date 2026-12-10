<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $grouped = Setting::query()->orderBy('key')->get()->groupBy('group');

        return view('admin.settings.index', compact('grouped'));
    }

    public function update(Request $request)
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
            if ($type === 'image' && ! $value) {
                continue;
            }
            Setting::set($key, $value, $type, $existing->group);
        }

        return back()->with('status', 'Settings saved.');
    }

    /** Upload an image for an image-type setting (logo, mentor photo, QR codes, thumbnails). */
    public function uploadImage(Request $request)
    {
        $request->validate([
            'key' => ['required', 'string', 'exists:settings,key'],
            'image' => ['required', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'],
        ]);

        $setting = Setting::where('key', $request->key)->firstOrFail();
        $path = $request->file('image')->store('settings', 'public');

        Setting::set($setting->key, '/storage/'.$path, 'image', $setting->group);

        return back()->with('status', 'Image updated for '.$setting->key.'.');
    }
}
