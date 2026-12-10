<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * In-app notifications (/notifications). Any logged-in user —
 * admin or rep — sees ONLY their own notifications: the queries
 * below always run through the authenticated user's own
 * notifications relation, and show() 404s on anyone else's row.
 * Clicking a notification marks it read and sends the user to
 * the related item (admin/rep page stored in the notification
 * data); an unknown or foreign URL falls back to the list.
 * Deleting is the same scope: destroy() 403s on anyone else's row.
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', __('ui.notifications.all_read'));
    }

    public function destroy(Request $request, DatabaseNotification $notification)
    {
        if ($notification->notifiable_id !== $request->user()->id
            || $notification->notifiable_type !== User::class) {
            abort(403);
        }

        $notification->delete();

        return redirect()->route('notifications.index')
            ->with('success', __('ui.notifications.deleted'));
    }

    public function show(Request $request, DatabaseNotification $notification)
    {
        if ($notification->notifiable_id !== $request->user()->id
            || $notification->notifiable_type !== User::class) {
            abort(404);
        }

        if (! $notification->read_at) {
            $notification->markAsRead();
        }

        $url = $notification->data['url'] ?? null;

        // Only follow URLs that point back to this app (stored by
        // us via route()); anything else goes to the list.
        if (is_string($url) && $url !== '') {
            $host = parse_url($url, PHP_URL_HOST);
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);
            if ($host === null || $host === $appHost || $host === $request->getHost()) {
                return redirect()->to($url);
            }
        }

        return redirect()->route('notifications.index');
    }
}
