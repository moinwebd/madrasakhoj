<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            // Nullable: existing rows keep NULL, and a submission may
            // legitimately have no union or village. Deleting a
            // union/village nulls the reference instead of deleting
            // the submission. The fields are carried through to the
            // created madrasah on approval (SubmissionReview).
            $table->foreignId('union_id')->nullable()->after('upazila_id')
                ->constrained()->nullOnDelete();
            $table->foreignId('village_id')->nullable()->after('union_id')
                ->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('union_id');
            $table->dropConstrainedForeignId('village_id');
        });
    }
};
