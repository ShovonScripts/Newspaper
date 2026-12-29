<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kicker', 120)->nullable();
            $table->string('title', 300);
            $table->text('excerpt')->nullable();
            $table->longText('body_html');
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->string('focus_keyword', 120)->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->string('note', 180)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['article_id', 'id'], 'idx_revisions_article_latest');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_revisions');
    }
};
