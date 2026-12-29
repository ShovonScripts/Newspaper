<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->string('folder', 60)->default('general')->after('original_name');
            $table->string('credit', 160)->nullable()->after('caption');
            $table->string('tags_csv', 255)->nullable()->after('credit');
            $table->unsignedTinyInteger('focal_x')->default(50)->after('height');
            $table->unsignedTinyInteger('focal_y')->default(50)->after('focal_x');

            $table->index('folder', 'idx_media_folder');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->dropIndex('idx_media_folder');
            $table->dropColumn(['folder', 'credit', 'tags_csv', 'focal_x', 'focal_y']);
        });
    }
};
