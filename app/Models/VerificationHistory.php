<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationHistory extends Model
{
    public const ACTIONS = [
        'verified' => 'যাচাই করা হয়েছে',
        'unverified' => 'যাচাই বাতিল করা হয়েছে',
        'created' => 'তৈরি করা হয়েছে',
        'imported' => 'CSV থেকে আমদানি করা হয়েছে',
    ];

    protected $fillable = ['madrasah_id', 'user_id', 'action', 'notes'];

    public function madrasah(): BelongsTo
    {
        return $this->belongsTo(Madrasah::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
