<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained()->cascadeOnDelete();
            $table->string('name_en'); // e.g. Mymensingh
            $table->string('name_bn'); // e.g. ময়মনসিংহ
            $table->string('slug')->unique(); // e.g. mymensingh
            $table->timestamps();

            $table->unique(['division_id', 'name_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
    }
};
