<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function show(string $key)
    {
        $page = Page::where('key', $key)->first();

        if (! $page) {
            $page = new Page([
                'key' => $key,
                'title' => Str::headline($key),
                'body' => '<p>This page is being prepared. Please check back soon.</p>',
            ]);
        }

        return view('public.page', compact('page'));
    }
}
