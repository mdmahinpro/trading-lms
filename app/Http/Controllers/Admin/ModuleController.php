<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Module;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'day_range' => ['nullable', 'string', 'max:60'],
        ]);

        $course->modules()->create([
            'title' => $data['title'],
            'day_range' => $data['day_range'] ?? null,
            'position' => ($course->modules()->max('position') ?? 0) + 1,
        ]);

        return back()->with('status', 'Module added.');
    }

    public function update(Request $request, Module $module)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'day_range' => ['nullable', 'string', 'max:60'],
        ]);

        $module->update($data);

        return back()->with('status', 'Module updated.');
    }

    public function destroy(Module $module)
    {
        $module->delete();

        return back()->with('status', 'Module deleted.');
    }
}
