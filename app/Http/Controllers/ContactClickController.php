<?php

namespace App\Http\Controllers;

use App\Models\ContactClick;
use App\Models\Madrasah;
use App\Support\BotCheck;
use Illuminate\Http\Request;

/**
 * Contact-click tracking (Phase 2 analytics). Profile contact links
 * go through here: the click is counted, then the visitor is sent
 * on to the phone / email / website itself.
 *
 * Counting rules: only verified (public) madrasahs, only real
 * browsers (bot User-Agents are ignored), and once per session per
 * madrasah+channel — a refresh does not inflate the count. No
 * personal data is stored. The redirect target always comes from
 * the madrasah's own stored contact info, never from the request,
 * so this cannot be used as an open redirect.
 */
class ContactClickController extends Controller
{
    public function track(Request $request, string $slug, string $channel)
    {
        if (! in_array($channel, array_keys(ContactClick::CHANNELS), true)) {
            abort(404);
        }

        $madrasah = Madrasah::where('slug', $slug)->where('verified', true)->firstOrFail();

        $target = $this->targetFor($madrasah, $channel);
        if ($target === null) {
            abort(404);
        }

        $sessionKey = "contact_clicked_{$madrasah->id}_{$channel}";
        if (! BotCheck::isBot($request->userAgent()) && ! session()->has($sessionKey)) {
            ContactClick::create([
                'madrasah_id' => $madrasah->id,
                'channel' => $channel,
            ]);
            session()->put($sessionKey, true);
        }

        return redirect()->away($target);
    }

    protected function targetFor(Madrasah $madrasah, string $channel): ?string
    {
        if ($channel === 'phone') {
            if (! $madrasah->phone) {
                return null;
            }
            $number = preg_replace('/[^0-9+]/', '', explode(',', $madrasah->phone)[0]);

            return $number !== '' ? 'tel:'.$number : null;
        }

        if ($channel === 'email') {
            if (! $madrasah->email) {
                return null;
            }

            return 'mailto:'.explode('/', $madrasah->email)[0];
        }

        // Website: only a stored http(s) URL is ever used.
        if (! $madrasah->website) {
            return null;
        }
        $url = trim($madrasah->website);

        return filter_var($url, FILTER_VALIDATE_URL)
            && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            ? $url : null;
    }
}
