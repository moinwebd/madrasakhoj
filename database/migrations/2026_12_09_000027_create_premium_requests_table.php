<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Premium listing requests (advertising). Manual-payment flow only —
 * no payment gateway: the rep (or the admin on the madrasah's behalf)
 * requests a plan, pays by bKash/Nagad, and the admin verifies the
 * transaction ID by hand before approving.
 *
 * A premium is ACTIVE only while status = 'approved' AND
 * expires_at is in the future (see PremiumRequest::scopeActive).
 * When it expires it falls back to a normal listing automatically;
 * the madrasakhoj:premium-expiring command marks it 'expired'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premium_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('madrasah_id')->constrained()->cascadeOnDelete();
            $table->foreignId('premium_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('pending'); // pending | approved | rejected | expired
            $table->string('payment_method')->nullable(); // bkash | nagad
            $table->string('trx_id', 100)->nullable();
            // Price snapshot from the plan AT APPROVAL time — never from
            // user input, and immune to later plan price changes.
            $table->unsignedInteger('price_bdt')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['madrasah_id', 'status']);
            $table->index(['expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premium_requests');
    }
};
