<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ad_slots', function (Blueprint $table): void {
            $table->string('format', 40)->default('leaderboard')->after('type');
            $table->string('mobile_image_path', 255)->nullable()->after('image_path');
            $table->string('sponsor_name', 120)->nullable()->after('mobile_image_path');
            $table->string('headline', 220)->nullable()->after('sponsor_name');
            $table->string('cta_text', 60)->nullable()->after('headline');
            $table->foreignId('category_id')->nullable()->after('device')->constrained('categories')->nullOnDelete();
            $table->unsignedSmallInteger('priority')->default(10)->after('category_id');
            $table->boolean('is_dismissible')->default(true)->after('priority');
            $table->unsignedBigInteger('impressions_count')->default(0)->after('is_active');
            $table->unsignedBigInteger('clicks_count')->default(0)->after('impressions_count');

            $table->index(['is_active', 'format']);
            $table->index(['category_id']);
        });
    }

    public function down(): void
    {
        Schema::table('ad_slots', function (Blueprint $table): void {
            $table->dropIndex(['is_active', 'format']);
            $table->dropIndex(['category_id']);
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn([
                'format',
                'mobile_image_path',
                'sponsor_name',
                'headline',
                'cta_text',
                'priority',
                'is_dismissible',
                'impressions_count',
                'clicks_count',
            ]);
        });
    }
};
