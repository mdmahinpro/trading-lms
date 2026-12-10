<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;

class ContactMessageController extends Controller
{
    public function index()
    {
        return view('admin.messages.index', [
            'messages' => ContactMessage::latest()->paginate(25),
        ]);
    }

    public function toggle(ContactMessage $message)
    {
        $message->update(['handled' => ! $message->handled]);

        return back()->with('status', 'Message status updated.');
    }
}
