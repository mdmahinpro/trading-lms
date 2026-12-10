<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;

class ReviewController extends Controller
{
    public function index()
    {
        $testimonials = Testimonial::where('published', true)->orderBy('position')->get();

        return view('public.reviews', compact('testimonials'));
    }
}
