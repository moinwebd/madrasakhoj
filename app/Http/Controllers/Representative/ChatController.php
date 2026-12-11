<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use App\Models\Message;
use App\Support\Notify;
use Illuminate\Http\Request;

/**
 * Representative ↔ admin chat, rep side (one thread per madrasah).
 * A rep sees ONLY their own madrasah's thread — Gate 'manage'
 * (MadrasahPolicy) 403s anything else. Opening the thread marks
 * the admin's messages as read; sending notifies all admins.
 */
class ChatController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    public function show(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $madrasah->messages()->fromAdmins()->unread()->update(['read_at' => now()]);

        return view('representatives.chat.show', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'messages' => $madrasah->messages()->with('sender')->get(),
        ]);
    }

    public function store(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $message = new Message(['body' => $validated['body']]);
        $message->madrasah_id = $madrasah->id;
        $message->sender_id = $request->user()->id;
        $message->save();

        Notify::chatMessage($message);

        return redirect()->route('rep.chat.show', $madrasah)
            ->with('success', __('ui.flash.chat_sent'));
    }
}
