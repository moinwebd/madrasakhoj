<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * The one admin account. Password comes from env ADMIN_PASSWORD so the
 * real password never lives in code; the default 'admin1234' is a LOCAL
 * placeholder only. It MUST be changed (env) before any live deploy —
 * see README "Security" + "Admin login". Email from ADMIN_EMAIL.
 * The account is the super_admin (may do destructive actions such
 * as database restore); any other admin account is a plain 'admin'.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@madrasakhoj.com')],
            [
                'name' => 'অ্যাডমিন',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'admin1234')),
                'is_admin' => true,
                'role' => 'super_admin',
                'email_verified_at' => now(),
            ]
        );
    }
}
