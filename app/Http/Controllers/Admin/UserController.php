<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AccountApproved;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $q = User::query()->orderByDesc('created_at');

        if (in_array($status, [User::PENDING, User::APPROVED, User::REJECTED])) {
            $q->where('status', $status);
        }

        if ($search = $request->query('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }

        return view('admin.users.index', [
            'users' => $q->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => [
                'all' => User::count(),
                'pending' => User::where('status', User::PENDING)->count(),
                'approved' => User::where('status', User::APPROVED)->count(),
                'rejected' => User::where('status', User::REJECTED)->count(),
            ],
        ]);
    }

    public function approve(User $user)
    {
        $user->update(['status' => User::APPROVED, 'approved_at' => now()]);

        // Approval email — only now can the user log in (C22).
        Mail::to($user->email)->queue(new AccountApproved($user, route('login')));

        return back()->with('status', "{$user->name} approved.");
    }

    public function reject(User $user)
    {
        $user->update(['status' => User::REJECTED]);

        return back()->with('status', "{$user->name} rejected.");
    }

    public function toggleAdmin(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'You cannot change your own admin role.']);
        }

        $user->update(['is_admin' => ! $user->is_admin]);

        return back()->with('status', 'Role updated.');
    }
}
