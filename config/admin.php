<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin panel URL path
    |--------------------------------------------------------------------------
    |
    | The admin panel does NOT live at /admin. It lives at a random,
    | unpredictable slug set via ADMIN_PATH in .env (at least 24
    | characters, letters and digits only). The hidden URL is an extra
    | layer only — the real security is auth + admin middleware,
    | login throttling and roles (see README "Security").
    |
    | To change the admin URL later: generate a new random slug
    | (e.g. `openssl rand -hex 16`), set ADMIN_PATH in .env, done —
    | no code change needed; the old URL stops working immediately.
    |
    */
    'path' => env('ADMIN_PATH', 'admin'),
];
