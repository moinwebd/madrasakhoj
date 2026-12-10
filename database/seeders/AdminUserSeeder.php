<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * The one admin account. Password comes from env ADMIN_PASSWORD so the
 * real password never lives in code; the default placeholder below is a
 * LOCAL placeholder only. It MUST be changed (env) before any live deploy —
 * see README "Security" + "Admin login". Email from ADMIN_EMAIL.
 * The account is the super_admin (may do destructive actions such
 * as database restore); any other admin account is a plain 'admin'.
 *
 * FAIL CLOSED IN PRODUCTION: when APP_ENV is production, seeding
 * refuses to create the account unless ADMIN_PASSWORD is set to a
 * non-default value AND ADMIN_PATH is set to a non-default slug.
 * A predictable password or a predictable panel URL must never
 * reach a live server by accident. Local / testing keep the old
 * defaults so development and the test suite are unaffected.
 */
class AdminUserSeeder extends Seeder
{
    /** Local-only placeholder password — never allowed in production. */
    private const DEFAULT_PASSWORD = 'admin1234';

    public function run(): void
    {
        if (app()->environment('production')) {
            $password = env('ADMIN_PASSWORD');
            if ($password === null || $password === '' || $password === self::DEFAULT_PASSWORD) {
                throw new \RuntimeException(
                    'ADMIN_PASSWORD must be set to a strong, non-default value in production before seeding the admin account.'
                );
            }

            $path = config('admin.path');
            if ($path === null || $path === '' || $path === 'admin') {
                throw new \RuntimeException(
                    'ADMIN_PATH must be set to a non-default slug in production before seeding the admin account.'
                );
            }
        }

        $user = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@madrasakhoj.com')],
            [
                'name' => 'অ্যাডমিন',
                'password' => Hash::make(env('ADMIN_PASSWORD', self::DEFAULT_PASSWORD)),
                'email_verified_at' => now(),
            ]
        );

        // is_admin / role are not mass-assignable (see User
        // $fillable) — set them by direct assignment.
        $user->is_admin = true;
        $user->role = 'super_admin';
        $user->save();
    }
}
