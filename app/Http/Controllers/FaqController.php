<?php

namespace App\Http\Controllers;

use App\Models\Faq;

class FaqController extends Controller
{
    public function index()
    {
        $faqs = Faq::where('published', true)->orderBy('position')->get();

        return view('public.faq', compact('faqs'));
    }
}
