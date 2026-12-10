<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'status' => User::PENDING,
        ]);

        // Notify admin of a new signup request.
        try {
            Mail::raw(
                "New signup awaiting approval\n\nName: {$user->name}\nEmail: {$user->email}\nPhone: {$user->phone}\n\nApprove in the admin panel: ".route('admin.users.index'),
                fn ($m) => $m->to(setting('contact.email'))->subject('New signup awaiting approval')
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('login')->with('status', 'Account created! Your registration is pending admin approval — you will receive an email once it is approved.');
    }
}
