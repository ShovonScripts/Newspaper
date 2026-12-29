<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('focus_keyword', 120)->nullable()->after('meta_description');
            $table->string('meta_keywords', 300)->nullable()->after('focus_keyword');
            $table->string('canonical_url', 500)->nullable()->after('meta_keywords');
            $table->string('meta_robots', 80)->nullable()->after('canonical_url');
            $table->string('og_title', 200)->nullable()->after('meta_robots');
            $table->string('og_description', 320)->nullable()->after('og_title');
            $table->unsignedTinyInteger('seo_score')->default(0)->after('og_description');

            $table->index(['status', 'seo_score'], 'idx_articles_seo_score');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex('idx_articles_seo_score');
            $table->dropColumn([
                'focus_keyword',
                'meta_keywords',
                'canonical_url',
                'meta_robots',
                'og_title',
                'og_description',
                'seo_score',
            ]);
        });
    }
};
