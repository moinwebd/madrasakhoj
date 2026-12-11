<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One message in the representative ↔ admin chat (Task A).
 *
 * The thread is scoped by MADRASAH, not by rep user: one thread
 * per madrasah. Only `body` is mass-assignable — the controller
 * sets madrasah_id / sender_id itself, never from request input.
 */
class Message extends Model
{
    protected $fillable = [
        'body',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function madrasah(): BelongsTo
    {
        return $this->belongsTo(Madrasah::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /** Messages sent by an admin user. */
    public function scopeFromAdmins($query)
    {
        return $query->whereHas('sender', fn ($q) => $q->where('is_admin', true));
    }

    /** Messages sent by a representative (any non-admin user). */
    public function scopeFromReps($query)
    {
        return $query->whereHas('sender', fn ($q) => $q->where('is_admin', false));
    }

    /** Messages the other side has not opened yet. */
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    /** True when the sender is an admin. */
    public function isFromAdmin(): bool
    {
        return (bool) $this->sender?->is_admin;
    }
}
