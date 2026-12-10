<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'stats' => [
                'pending_users' => User::where('status', User::PENDING)->count(),
                'approved_users' => User::where('status', User::APPROVED)->count(),
                'pending_enrollments' => Enrollment::where('status', Enrollment::PENDING)->count(),
                'pending_payments' => Payment::where('status', 'pending')->count(),
                'open_tickets' => Ticket::whereIn('status', [Ticket::OPEN, Ticket::IN_PROGRESS])->count(),
                'new_messages' => ContactMessage::where('handled', false)->count(),
            ],
            'recentUsers' => User::latest()->take(6)->get(),
            'recentEnrollments' => Enrollment::with(['user', 'course', 'payment'])->latest()->take(6)->get(),
            'openTickets' => Ticket::with('user')->whereIn('status', [Ticket::OPEN, Ticket::IN_PROGRESS])->latest()->take(6)->get(),
        ]);
    }
}
