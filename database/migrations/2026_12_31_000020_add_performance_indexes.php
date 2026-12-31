<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->index(['author_id', 'status', 'published_at'], 'idx_articles_author_pub');
            $table->index(['status', 'view_count'], 'idx_articles_status_views');
            $table->index(['status', 'updated_at'], 'idx_articles_status_updated');
        });

        Schema::table('ad_slots', function (Blueprint $table): void {
            $table->index(['is_active', 'priority'], 'idx_ad_slots_active_priority');
        });

        Schema::table('article_views_daily', function (Blueprint $table): void {
            $table->index(['view_date', 'article_id', 'views'], 'idx_views_daily_date_article');
        });
    }

    public function down(): void
    {
        Schema::table('article_views_daily', function (Blueprint $table): void {
            $table->dropIndex('idx_views_daily_date_article');
        });

        Schema::table('ad_slots', function (Blueprint $table): void {
            $table->dropIndex('idx_ad_slots_active_priority');
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropIndex('idx_articles_author_pub');
            $table->dropIndex('idx_articles_status_views');
            $table->dropIndex('idx_articles_status_updated');
        });
    }
};
