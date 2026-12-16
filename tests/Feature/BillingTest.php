<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Covers the student billing section and the POS-style payment receipt.
 */
class BillingTest extends TestCase
{
    use RefreshDatabase;

    private function paidEnrollment(User $user, ?Course $course = null, string $paymentStatus = 'verified', string $enrollmentStatus = Enrollment::APPROVED): array
    {
        $course = $course ?: Course::create([
            'slug' => 'forex-mastery-'.uniqid(),
            'title' => 'Forex Mastery',
            'status' => 'published',
            'price' => 99,
            'currency' => 'USD',
            'bullets' => [],
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'status' => $enrollmentStatus,
        ]);

        $payment = Payment::create([
            'enrollment_id' => $enrollment->id,
            'method' => 'usdt',
            'trx_id' => 'TX-998877',
            'sender_number' => '+15551234567',
            'amount' => 99,
            'status' => $paymentStatus,
        ]);

        return [$enrollment, $payment, $course];
    }

    public function test_a_student_sees_their_billing_section(): void
    {
        $user = User::factory()->create(['status' => User::APPROVED]);
        $this->paidEnrollment($user);

        $response = $this->actingAs($user)->get('/billing');

        $response->assertOk();
        $response->assertSee('Billing');
        $response->assertSee('Forex Mastery');
    }

    public function test_guests_are_redirected_away_from_billing(): void
    {
        $this->get('/billing')->assertRedirect('/login');
    }

    public function test_a_student_can_open_the_receipt_for_a_verified_payment(): void
    {
        $user = User::factory()->create(['status' => User::APPROVED]);
        [$enrollment, $payment] = $this->paidEnrollment($user);

        $response = $this->actingAs($user)->get('/billing/'.$enrollment->id.'/receipt');

        $response->assertOk();
        $response->assertSee('Payment Receipt');
        $response->assertSee('RCP-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT));
        $response->assertSee('Forex Mastery');
    }

    public function test_the_receipt_shows_the_amount_and_customer_name(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace', 'status' => User::APPROVED]);
        [$enrollment] = $this->paidEnrollment($user);

        $response = $this->actingAs($user)->get('/billing/'.$enrollment->id.'/receipt');

        $response->assertOk();
        $response->assertSee('Ada Lovelace');
        $response->assertSee('99.00');
        $response->assertSee('TX-998877');
    }

    public function test_a_receipt_is_not_available_before_the_payment_is_verified(): void
    {
        $user = User::factory()->create(['status' => User::APPROVED]);
        [$enrollment] = $this->paidEnrollment($user, null, 'pending');

        $this->actingAs($user)
            ->get('/billing/'.$enrollment->id.'/receipt')
            ->assertRedirect();
    }

    public function test_a_receipt_is_not_available_before_the_enrollment_is_approved(): void
    {
        $user = User::factory()->create(['status' => User::APPROVED]);
        [$enrollment] = $this->paidEnrollment($user, null, 'verified', Enrollment::PENDING);

        $this->actingAs($user)
            ->get('/billing/'.$enrollment->id.'/receipt')
            ->assertRedirect();
    }

    public function test_a_student_cannot_open_another_students_receipt(): void
    {
        $owner = User::factory()->create(['status' => User::APPROVED]);
        $other = User::factory()->create(['status' => User::APPROVED]);

        [$enrollment] = $this->paidEnrollment($owner);

        $this->actingAs($other)
            ->get('/billing/'.$enrollment->id.'/receipt')
            ->assertForbidden();
    }

    public function test_an_admin_can_open_any_receipt(): void
    {
        $owner = User::factory()->create(['status' => User::APPROVED]);
        $admin = User::factory()->create(['status' => User::APPROVED, 'is_admin' => true]);

        [$enrollment] = $this->paidEnrollment($owner);

        $this->actingAs($admin)
            ->get('/billing/'.$enrollment->id.'/receipt')
            ->assertOk();
    }

    public function test_the_billing_list_only_shows_the_own_payments(): void
    {
        $user = User::factory()->create(['status' => User::APPROVED]);
        $other = User::factory()->create(['status' => User::APPROVED]);

        $this->paidEnrollment($user);
        $this->paidEnrollment($other);

        $response = $this->actingAs($user)->get('/billing');

        $response->assertOk();
        $this->assertSame(1, $user->enrollments()->count());
    }
}
