<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * In-app notifications (Laravel database notifications).
 *
 * One row per recipient per event — the bell icon, the
 * /notifications list and the read/unread state all read from
 * here. The `data` JSON holds kind, title, body, url and
 * madrasah_id (see App\Notifications\MadrasaKhojNotification).
 * Nothing is ever deleted automatically; old rows can be pruned
 * by a future cleanup command.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
