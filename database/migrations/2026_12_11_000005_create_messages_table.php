<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            // One thread per madrasah (not per rep user): a rep's
            // conversation is their madrasah's thread, and the admin
            // sees one conversation per madrasah — the same scoping
            // the whole codebase uses (MadrasahPolicy, Notify::toReps).
            $table->foreignId('madrasah_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            // Null until the other side opens the thread.
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['madrasah_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
