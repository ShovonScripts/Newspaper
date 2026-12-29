<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name_bn', 100);
            $table->string('slug', 100)->unique();
            $table->boolean('show_in_nav')->default(false);
            $table->unsignedSmallInteger('nav_order')->default(0);
            $table->enum('home_layout', [
                'asymmetric_grid',
                'four_col_row',
                'two_col_sidebar',
                'list_compact',
                'none',
            ])->default('none');
            $table->unsignedSmallInteger('home_order')->default(0);
            $table->unsignedTinyInteger('home_limit')->default(6);
            $table->boolean('is_active')->default(true);
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->timestamps();

            $table->index(['is_active', 'show_in_nav', 'nav_order'], 'idx_categories_nav');
            $table->index(['is_active', 'home_layout', 'home_order'], 'idx_categories_home');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
