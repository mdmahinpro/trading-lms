<?php

namespace App\Http\Controllers;

use App\Mail\TicketActivity;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Services\RagService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ChatController extends Controller
{
    /** Widget "Support" tab → creates a real ticket. */
    public function createTicket(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $ticket = Ticket::create([
            'user_id' => auth()->id(),
            'guest_email' => $data['email'],
            'guest_name' => $data['name'],
            'subject' => 'Website chat message',
            'status' => Ticket::OPEN,
        ]);

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'author_name' => $data['name'],
            'body' => $data['message'],
        ]);

        // Notify the admin — the chat widget ticket used to send no email at all.
        Mail::to(setting('contact.email'))->queue(new TicketActivity($ticket, route('admin.tickets.show', $ticket)));

        return response()->json(['ok' => true, 'ticket' => $ticket->id]);
    }

    /** Widget "AI" tab → RAG answer grounded ONLY in the uploaded document. */
    public function askAi(Request $request, RagService $rag)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'token' => ['required', 'string', 'max:64'],
        ]);

        if (setting('rag.enabled', '1') !== '1') {
            return response()->json(['answer' => 'The assistant is currently offline. Please use the Support tab.']);
        }

        $conversation = ChatConversation::firstOrCreate([
            'session_token' => $data['token'],
            'user_id' => auth()->id(),
        ]);

        ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'role' => 'user',
            'body' => $data['message'],
        ]);

        [$answer, $sources] = $rag->answer($data['message']);

        ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'role' => 'assistant',
            'body' => $answer,
            'sources' => $sources,
        ]);

        return response()->json(['answer' => $answer]);
    }
}
