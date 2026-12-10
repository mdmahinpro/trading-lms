<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function show()
    {
        return view('public.contact');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'subject' => ['nullable', 'string', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        ContactMessage::create($data);

        try {
            Mail::raw(
                "New contact message\n\nName: {$data['name']}\nEmail: {$data['email']}\n\n{$data['message']}",
                fn ($m) => $m->to(setting('contact.email'))->subject('Contact: '.($data['subject'] ?: 'Website message'))
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', 'Thanks! Your message has been sent — we reply within 24 hours.');
    }
}
