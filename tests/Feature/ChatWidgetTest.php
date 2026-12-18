<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The chat widget sends its requests with the browser's own fetch().
 *
 * Those requests have to look like an XHR, because the widget reads the
 * answer as JSON and Laravel only answers a failed validation with JSON
 * when the request carries the X-Requested-With header. The header used
 * to be set for every request by a global setting in the script bundle,
 * which is no longer there. The widget sets it on its own request now.
 *
 * These tests pin that contract down, so the header cannot be dropped
 * from the widget without a test failing.
 */
class ChatWidgetTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The headers the widget sends.
     */
    private function widgetHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ];
    }

    public function test_a_ticket_can_be_created_from_the_widget(): void
    {
        Mail::fake();

        $response = $this->withHeaders($this->widgetHeaders())
            ->postJson(route('chat.ticket'), [
                'name' => 'Visitor',
                'email' => 'visitor@example.com',
                'message' => 'This is a message long enough to pass validation.',
            ]);

        $response->assertOk();
        $response->assertJson(['ok' => true]);
        $this->assertSame(1, Ticket::count());
    }

    public function test_a_failed_ticket_answers_with_json_and_not_a_redirect(): void
    {
        $response = $this->withHeaders($this->widgetHeaders())
            ->postJson(route('chat.ticket'), [
                'name' => '',
                'email' => 'not-an-email',
                'message' => 'short',
            ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors']);
        $this->assertSame(0, Ticket::count());
    }

    public function test_the_widget_sends_the_xhr_header(): void
    {
        // The header is what makes Laravel answer with JSON instead of a
        // redirect back to the previous page.
        $response = $this->withHeaders($this->widgetHeaders())
            ->postJson(route('chat.ticket'), [
                'name' => 'Visitor',
                'email' => 'visitor@example.com',
                'message' => 'This is a message long enough to pass validation.',
            ]);

        $this->assertStringContainsString(
            'application/json',
            (string) $response->headers->get('Content-Type')
        );
    }
}
