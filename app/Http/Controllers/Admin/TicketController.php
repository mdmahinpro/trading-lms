<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\TicketReplied;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $q = Ticket::with('user')->withCount('messages')->latest();

        if (in_array($status, ['open', 'in_progress', 'resolved', 'closed'])) {
            $q->where('status', $status);
        }

        return view('admin.tickets.index', [
            'tickets' => $q->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => [
                'open' => Ticket::where('status', Ticket::OPEN)->count(),
                'in_progress' => Ticket::where('status', Ticket::IN_PROGRESS)->count(),
            ],
        ]);
    }

    public function show(Ticket $ticket)
    {
        $ticket->load('messages');

        return view('admin.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['message' => ['required', 'string', 'min:1', 'max:5000']]);

        $reply = TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => null, // admin reply
            'author_name' => auth()->user()->name.' (Support)',
            'body' => $data['message'],
        ]);

        // Email the student — admin replies used to be invisible to them.
        if ($ticket->guest_email ?: $ticket->user?->email) {
            Mail::to($ticket->guest_email ?: $ticket->user?->email)
                ->queue(new TicketReplied($ticket, $reply, route('support.show', $ticket)));
        }

        if ($ticket->status === Ticket::OPEN) {
            $ticket->update(['status' => Ticket::IN_PROGRESS]);
        }

        return back()->with('status', 'Reply sent.');
    }

    public function status(Request $request, Ticket $ticket)
    {
        $request->validate(['status' => ['required', 'in:open,in_progress,resolved,closed']]);
        $ticket->update(['status' => $request->status]);

        return back()->with('status', 'Status updated.');
    }
}
