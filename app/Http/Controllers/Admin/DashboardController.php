<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Failed queue jobs (mostly mail) — surfaced here so a broken SMTP
        // provider is visible in the UI instead of only in storage/logs.
        $failedJobs = 0;
        $recentFailures = collect();
        if (DB::getSchemaBuilder()->hasTable('failed_jobs')) {
            $failedJobs = DB::table('failed_jobs')->count();
            $recentFailures = DB::table('failed_jobs')
                ->select('id', 'exception', 'failed_at')
                ->latest('id')
                ->take(5)
                ->get();
        }

        return view('admin.dashboard', [
            'stats' => [
                'pending_users' => User::where('status', User::PENDING)->count(),
                'approved_users' => User::where('status', User::APPROVED)->count(),
                'pending_enrollments' => Enrollment::where('status', Enrollment::PENDING)->count(),
                'pending_payments' => Payment::where('status', 'pending')->count(),
                'open_tickets' => Ticket::whereIn('status', [Ticket::OPEN, Ticket::IN_PROGRESS])->count(),
                'new_messages' => ContactMessage::where('handled', false)->count(),
                'failed_jobs' => $failedJobs,
            ],
            'recentUsers' => User::latest()->take(6)->get(),
            'recentEnrollments' => Enrollment::with(['user', 'course', 'payment'])->latest()->take(6)->get(),
            'openTickets' => Ticket::with('user')->whereIn('status', [Ticket::OPEN, Ticket::IN_PROGRESS])->latest()->take(6)->get(),
            'recentFailures' => $recentFailures,
        ]);
    }
}
