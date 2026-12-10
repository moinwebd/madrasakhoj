<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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

    /** Madrasah submissions this account registered (via /nibondhon). */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'user_id');
    }

    /** The account's most recent registration submission, if any. */
    public function latestRegistrationSubmission(): ?Submission
    {
        return $this->submissions()
            ->where('kind', 'new_madrasah')
            ->orderByDesc('created_at')->first();
    }

    /** True when the account registered a madrasah that is still awaiting a decision. */
    public function hasPendingRegistration(): bool
    {
        return $this->submissions()
            ->where('kind', 'new_madrasah')
            ->where('status', 'pending')->exists();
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
