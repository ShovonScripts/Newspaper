<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_views_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->date('view_date');
            $table->unsignedInteger('views')->default(0);

            $table->unique(['article_id', 'view_date'], 'uq_article_date');
            $table->index(['view_date', 'views'], 'idx_view_date_views');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_views_daily');
    }
};
