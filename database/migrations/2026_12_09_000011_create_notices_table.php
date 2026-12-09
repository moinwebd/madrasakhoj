<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admission notice board (Phase 2). Notices are written by the admin
     * only — there is no public notice form. A notice may belong to one
     * madrasah (madrasah_id) or be general (null). Only 'published'
     * notices appear on the public /notices page.
     */
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('madrasah_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('body');
            $table->date('publish_date')->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->timestamps();

            $table->index(['status', 'publish_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notices');
    }
};
