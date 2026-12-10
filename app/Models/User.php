<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    // TwoFactorAuthenticatable is groundwork only: 2FA is NOT enabled
    // (Fortify features list is empty; google2fa packages are not
    // installed). The columns exist so enrolment can be added later
    // without a data migration — see README "Security".
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /** Super admin: the one account allowed the destructive actions (e.g. database restore). */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /** All representative links for this user (any status). */
    public function representatives(): HasMany
    {
        return $this->hasMany(MadrasahRepresentative::class);
    }

    /** Approved representative links only. */
    public function approvedRepresentatives(): HasMany
    {
        return $this->hasMany(MadrasahRepresentative::class)->where('status', 'approved');
    }

    /** True when the user is an approved representative of any madrasah. */
    public function isRepresentative(): bool
    {
        return $this->approvedRepresentatives()->exists();
    }

    /** Madrasahs this user represents (approved links only). */
    public function representedMadrasahs()
    {
        return Madrasah::whereIn(
            'id',
            $this->approvedRepresentatives()->select('madrasah_id')
        );
    }
}
