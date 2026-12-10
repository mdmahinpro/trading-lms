<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    /** Step 1: create a PENDING enrollment request. */
    public function store(Request $request, Course $course)
    {
        abort_unless($course->status === 'published', 404);

        if ($course->status === 'coming_soon') {
            return back()->withErrors(['course' => 'This course is not open for enrollment yet.']);
        }

        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => auth()->id(), 'course_id' => $course->id],
            ['status' => Enrollment::PENDING]
        );

        if ($enrollment->status === Enrollment::APPROVED) {
            return redirect()->route('learn.show', $course)->with('status', 'You already have access to this course.');
        }

        if ($course->isFree()) {
            // Free courses still require admin approval (C24) — no payment step.
            return back()->with('status', 'Enrollment requested! You will get access once an admin approves it.');
        }

        return redirect()->route('courses.show', $course)->with('status', 'Enrollment started — complete the payment below.');
    }

    /** Step 2 (paid courses): submit manual bKash/Nagad transaction for verification. */
    public function payment(Request $request, Course $course)
    {
        $request->validate([
            'method' => ['required', 'in:bkash,nagad,card,other'],
            'trx_id' => ['required', 'string', 'max:80'],
            'sender_number' => ['nullable', 'string', 'max:30'],
            'screenshot' => ['nullable', 'image', 'max:4096'],
        ]);

        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => auth()->id(), 'course_id' => $course->id],
            ['status' => Enrollment::PENDING]
        );

        abort_if($enrollment->status === Enrollment::APPROVED, 403);

        $path = $request->hasFile('screenshot')
            ? $request->file('screenshot')->store('payments', 'public')
            : null;

        Payment::updateOrCreate(
            ['enrollment_id' => $enrollment->id],
            [
                'method' => $request->method,
                'trx_id' => $request->trx_id,
                'sender_number' => $request->sender_number,
                'amount' => $course->price,
                'screenshot' => $path,
                'status' => 'pending',
            ]
        );

        return redirect()->route('dashboard')->with('status', 'Payment submitted! Your enrollment will appear in My Courses once the admin verifies your payment.');
    }
}
