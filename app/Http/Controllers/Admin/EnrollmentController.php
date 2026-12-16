<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\EnrollmentApproved;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $q = Enrollment::with(['user', 'course', 'payment']);

        if (in_array($status, ['pending', 'approved', 'rejected'])) {
            $q->where('status', $status);
        }

        return view('admin.enrollments.index', [
            'enrollments' => $q->latest()->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function approve(Enrollment $enrollment)
    {
        // Payment must be verified first for paid courses (C30).
        $course = $enrollment->course;
        if (! $course->isFree()) {
            $payment = $enrollment->payment;
            if (! $payment || $payment->status !== 'verified') {
                return back()->withErrors(['payment' => 'Verify the payment first for paid courses.']);
            }
        }

        $enrollment->update(['status' => Enrollment::APPROVED, 'approved_at' => now()]);

        Mail::to($enrollment->user->email)->queue(new EnrollmentApproved($enrollment, route('dashboard')));

        return back()->with('status', 'Enrollment approved — the course now appears in the student\'s My Courses.');
    }

    public function reject(Enrollment $enrollment)
    {
        $enrollment->update(['status' => Enrollment::REJECTED]);

        return back()->with('status', 'Enrollment rejected.');
    }

    /** Verify or reject a submitted manual payment. */
    public function verifyPayment(\App\Models\Payment $payment)
    {
        $payment->update(['status' => 'verified', 'admin_note' => null]);

        return back()->with('status', 'Payment marked as verified. You can now approve the enrollment.');
    }

    public function rejectPayment(\App\Models\Payment $payment)
    {
        $payment->update(['status' => 'rejected']);

        return back()->with('status', 'Payment rejected — the student can submit new details.');
    }
}
