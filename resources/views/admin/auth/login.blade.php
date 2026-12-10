{{--
    Dedicated Super Admin login — shown ONLY at the admin slug root
    (GET /{ADMIN_PATH}). This page is never linked from any public
    navigation, sitemap or robots file. It does not use the public
    layout: no site nav, no footer links — only the brand and the form.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('ui.admin.login_title') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/icon-192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper font-sans text-ink">
<main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
    <div class="text-center">
        <img src="{{ asset('images/logo.png') }}" alt="{{ __('ui.site_name') }}" width="64" height="64" class="mx-auto h-16 w-16 rounded-2xl bg-white p-1 ring-1 ring-line">
        <p class="logo-bengali mt-3">{{ __('ui.site_name') }}</p>
        <p class="logo-english">madrasakhoj.com</p>
        <p class="mt-2 text-sm font-semibold tracking-wide text-emerald-800">{{ __('ui.admin.panel') }}</p>
    </div>

    <section class="card mt-6 p-6 sm:p-8">
        <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.login_heading') }}</h1>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.login_note') }}</p>

        @if($errors->any())
            <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-100">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.login.store') }}" method="POST" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="field-label">{{ __('ui.auth.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="field" autocomplete="email">
            </div>
            <div>
                <label for="password" class="field-label">{{ __('ui.auth.password') }}</label>
                <div class="relative">
                    <input id="password" type="password" name="password" required
                           class="field pr-11" autocomplete="current-password">
                    @include('partials.password-toggle')
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-stone-600">
                <input type="checkbox" name="remember"> {{ __('ui.auth.remember') }}
            </label>
            <button type="submit" class="w-full rounded-lg bg-emerald-800 px-6 py-3 font-semibold text-white">{{ __('ui.auth.login_btn') }}</button>
        </form>
    </section>
</main>
</body>
</html>
