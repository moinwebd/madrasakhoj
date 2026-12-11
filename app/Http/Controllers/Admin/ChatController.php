<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Madrasah;
use App\Models\Message;
use App\Support\Notify;
use Illuminate\Http\Request;

/**
 * Representative ↔ admin chat, admin side. The inbox lists one
 * row per madrasah that HAS messages (a madrasah with no chat
 * yet has no conversation to show). Opening a thread marks the
 * reps' messages in it as read; replying notifies that
 * madrasah's approved reps.
 */
class ChatController extends Controller
{
    public function index()
    {
        $conversations = Madrasah::whereHas('messages')
            ->with([
                'messages' => fn ($q) => $q->with('sender')->orderByDesc('created_at')->orderByDesc('id'),
                'approvedRepresentatives.user',
            ])
            ->get()
            ->map(fn (Madrasah $madrasah) => [
                'madrasah' => $madrasah,
                'reps' => $madrasah->approvedRepresentatives
                    ->map(fn ($link) => $link->user?->name)
                    ->filter()->values(),
                'last' => $madrasah->messages->first(),
                'unread' => $madrasah->messages
                    ->filter(fn (Message $m) => $m->read_at === null && ! $m->isFromAdmin())
                    ->count(),
            ])
            ->sortByDesc(fn (array $c) => $c['last']?->created_at)
            ->values();

        return view('admin.chat.index', compact('conversations'));
    }

    public function show(Madrasah $madrasah)
    {
        $madrasah->messages()->fromReps()->unread()->update(['read_at' => now()]);

        return view('admin.chat.show', [
            'madrasah' => $madrasah,
            'reps' => $madrasah->approvedRepresentatives()
                ->with('user')->get()
                ->map(fn ($link) => $link->user?->name)
                ->filter()->values(),
            'messages' => $madrasah->messages()->with('sender')->get(),
        ]);
    }

    public function store(Request $request, Madrasah $madrasah)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $message = new Message(['body' => $validated['body']]);
        $message->madrasah_id = $madrasah->id;
        $message->sender_id = $request->user()->id;
        $message->save();

        Notify::chatMessage($message);

        return redirect()->route('admin.chat.show', $madrasah)
            ->with('success', __('ui.flash.chat_sent'));
    }
}
