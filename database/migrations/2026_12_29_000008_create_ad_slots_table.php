<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_slots', function (Blueprint $table) {
            $table->id();
            $table->string('slot_key', 80)->unique();
            $table->string('label', 120);
            $table->enum('type', ['script', 'image_banner'])->default('image_banner');
            $table->text('code_html')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('target_url', 500)->nullable();
            $table->enum('device', ['all', 'desktop', 'mobile'])->default('all');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_slots');
    }
};
