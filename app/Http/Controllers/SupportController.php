<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = auth()->user()->tickets()->withCount('messages')->latest();

        if (in_array($status, [Ticket::OPEN, Ticket::IN_PROGRESS, Ticket::RESOLVED, Ticket::CLOSED])) {
            $query->where('status', $status);
        }

        return view('app.support.index', [
            'tickets' => $query->get(),
            'status' => $status,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(setting('support.tickets_enabled', '1') === '1', 404);

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $ticket = Ticket::create([
            'user_id' => auth()->id(),
            'guest_email' => auth()->user()->email,
            'guest_name' => auth()->user()->name,
            'subject' => $data['subject'],
            'status' => Ticket::OPEN,
        ]);

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'author_name' => auth()->user()->name,
            'body' => $data['message'],
        ]);

        $this->notifyAdmin($ticket);

        return redirect()->route('support.show', $ticket)->with('status', 'Ticket opened — our team will reply soon.');
    }

    public function show(Ticket $ticket)
    {
        abort_unless($ticket->user_id === auth()->id(), 403);

        $ticket->load('messages');

        return view('app.support.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === auth()->id(), 403);

        $data = $request->validate(['message' => ['required', 'string', 'min:1', 'max:5000']]);

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'author_name' => auth()->user()->name,
            'body' => $data['message'],
        ]);

        if ($ticket->status === Ticket::RESOLVED || $ticket->status === Ticket::CLOSED) {
            $ticket->update(['status' => Ticket::OPEN]);
        }

        $this->notifyAdmin($ticket);

        return back()->with('status', 'Reply sent.');
    }

    private function notifyAdmin(Ticket $ticket): void
    {
        try {
            Mail::raw(
                "New support activity — ticket #{$ticket->id}\n\n{$ticket->subject}\n".route('admin.tickets.show', $ticket),
                fn ($m) => $m->to(setting('contact.email'))->subject('Support ticket #'.$ticket->id)
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
