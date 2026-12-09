<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $subject ?? __('ui.site_name') }}</title>
</head>
<body style="font-family: sans-serif; color: #1c1917; line-height: 1.6; max-width: 560px; margin: 0 auto; padding: 16px;">
    <p style="font-weight: bold; color: #065f46; font-size: 18px;">{{ __('ui.site_name') }} — madrasakhoj.com</p>
    <p>{{ __('notifications.mail.greeting') }}</p>
    @yield('content')
    @isset($url)
        <p><a href="{{ $url }}" style="display: inline-block; background: #065f46; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none;">{{ __('notifications.mail.action') }}</a></p>
    @endisset
    <hr style="border: none; border-top: 1px solid #e7e5e4; margin-top: 24px;">
    <p style="font-size: 12px; color: #78716c;">{{ __('notifications.mail.footer') }}</p>
</body>
</html>
