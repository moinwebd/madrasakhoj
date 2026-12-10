<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rep job creation (Moin, 10 Dec 2026): a representative creates a
     * job for their own madrasah; it stays pending until the admin
     * approves it. `vacancies` = how many posts (null = not stated);
     * `created_by` = the rep who filed it, so the admin's decision
     * can be notified back to them.
     */
    public function up(): void
    {
        Schema::table('madrasah_jobs', function (Blueprint $table) {
            $table->unsignedInteger('vacancies')->nullable()->after('type');
            $table->foreignId('created_by')->nullable()->after('contact')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('madrasah_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn('vacancies');
        });
    }
};
