<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    public function index()
    {
        return view('admin.testimonials.index', [
            'testimonials' => Testimonial::orderBy('position')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.testimonials.form', ['testimonial' => new Testimonial(['rating' => 5, 'published' => true, 'language' => 'en'])]);
    }

    public function store(Request $request, ImageUploadService $images)
    {
        $data = $this->validated($request, $images);
        if ($request->hasFile('photo')) {
            $data['photo'] = $images->store($request->file('photo'), 'testimonials');
        }
        Testimonial::create($data);

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimonial added.');
    }

    public function edit(Testimonial $testimonial)
    {
        return view('admin.testimonials.form', compact('testimonial'));
    }

    public function update(Request $request, Testimonial $testimonial, ImageUploadService $images)
    {
        $data = $this->validated($request, $images);
        if ($request->hasFile('photo')) {
            $data['photo'] = $images->store($request->file('photo'), 'testimonials');
        }
        $testimonial->update($data);

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimonial updated.');
    }

    public function destroy(Testimonial $testimonial)
    {
        $testimonial->delete();

        return back()->with('status', 'Testimonial deleted.');
    }

    private function validated(Request $request, ImageUploadService $images): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'course' => ['nullable', 'string', 'max:120'],
            'quote' => ['required', 'string', 'max:1000'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'language' => ['required', 'in:en,bn'],
            'position' => ['nullable', 'integer', 'min:0'],
            // Laravel's own "image" rule rejects AVIF, so the formats the
            // service accepts are listed instead.
            'photo' => $images->rules(),
        ]);
        $data['published'] = $request->boolean('published');
        $data['position'] = $data['position'] ?? 0;

        return $data;
    }
}
