<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->string('name_bn', 80);
            $table->string('name_en', 80);
            $table->string('slug', 80)->unique();
            $table->unsignedTinyInteger('sort_order')->default(0);
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained('divisions')->restrictOnDelete();
            $table->string('name_bn', 80);
            $table->string('name_en', 80);
            $table->string('slug', 80)->unique();
            $table->string('svg_id', 60)->unique();
            $table->decimal('lat', 9, 6);
            $table->decimal('lng', 9, 6);

            $table->index('division_id', 'idx_districts_division');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
        Schema::dropIfExists('divisions');
    }
};
