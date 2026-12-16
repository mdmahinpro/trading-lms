<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    /**
     * The student's billing section: every enrollment that has a payment
     * attached, so they can see what they paid for and pull a receipt.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $enrollments = $user->enrollments()
            ->with(['course', 'payment'])
            ->whereHas('payment')
            ->latest()
            ->get();

        return view('app.billing.index', [
            'enrollments' => $enrollments,
        ]);
    }

    /**
     * A receipt is only available once the payment has been verified and the
     * enrollment approved — the same condition that unlocks the course. A
     * student cannot pull a receipt for a payment the admin has not checked.
     */
    public function receipt(Request $request, Enrollment $enrollment)
    {
        $this->authorizeEnrollment($request, $enrollment);

        $payment = $enrollment->payment;

        if (! $payment || ! $this->isPaid($enrollment)) {
            return back()->withErrors(['billing' => 'A receipt is available once the payment is verified and the course is approved.']);
        }

        return view('app.billing.receipt', [
            'enrollment' => $enrollment,
            'payment' => $payment,
            'receiptNumber' => $this->receiptNumber($payment),
        ]);
    }

    /**
     * A receipt is only paid when the payment was verified AND the enrollment
     * was approved, because that is the point at which the course is actually
     * accessible to the student.
     */
    private function isPaid(Enrollment $enrollment): bool
    {
        $payment = $enrollment->payment;

        return $payment
            && $payment->status === 'verified'
            && $enrollment->status === Enrollment::APPROVED;
    }

    /**
     * A stable, human-readable receipt reference derived from the payment.
     */
    private function receiptNumber(Payment $payment): string
    {
        return 'RCP-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * A student may only see their own receipts. An admin may see any.
     */
    private function authorizeEnrollment(Request $request, Enrollment $enrollment): void
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if ($user->id !== $enrollment->user_id && ! $user->is_admin) {
            abort(403, 'This receipt belongs to another student.');
        }
    }
}
