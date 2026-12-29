<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name_bn', 100);
            $table->string('slug', 140)->unique();
            $table->boolean('is_trending')->default(false);
            $table->unsignedSmallInteger('trending_order')->default(0);
            $table->timestamps();

            $table->index(['is_trending', 'trending_order'], 'idx_tags_trending');
        });

        Schema::create('article_tag', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();

            $table->primary(['article_id', 'tag_id']);
            $table->index('tag_id', 'idx_article_tag_tag');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_tag');
        Schema::dropIfExists('tags');
    }
};
