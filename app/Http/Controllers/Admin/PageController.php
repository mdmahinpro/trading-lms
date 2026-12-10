<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function edit(Page $page)
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        $page->update($data);

        return back()->with('status', 'Page saved.');
    }
}
