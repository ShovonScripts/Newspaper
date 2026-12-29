<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('featured_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('kicker', 120)->nullable();
            $table->string('title', 300);
            $table->string('slug', 320);
            $table->text('excerpt')->nullable();
            $table->longText('body_html');
            $table->string('image_caption', 350)->nullable();
            $table->string('reporter_name', 120)->nullable();
            $table->string('reporter_initials', 30)->nullable();
            $table->enum('status', ['draft', 'scheduled', 'published', 'archived'])->default('draft');
            $table->boolean('is_lead')->default(false);
            $table->unsignedTinyInteger('lead_position')->nullable();
            $table->boolean('is_breaking')->default(false);
            $table->boolean('is_special')->default(false);
            $table->string('special_group', 100)->nullable();
            $table->unsignedInteger('view_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at'], 'idx_articles_pub');
            $table->index(['category_id', 'status', 'published_at'], 'idx_articles_cat_pub');
            $table->index(['subcategory_id', 'status', 'published_at'], 'idx_articles_sub_pub');
            $table->index(['district_id', 'status', 'published_at'], 'idx_articles_district_pub');
            $table->index(['status', 'is_lead', 'lead_position'], 'idx_articles_lead');
            $table->index(['status', 'is_breaking', 'published_at'], 'idx_articles_breaking');
            $table->index(['status', 'is_special', 'published_at'], 'idx_articles_special');

            // FULLTEXT index is supported by MySQL/MariaDB; SQLite test runs skip it.
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->fullText(['title', 'excerpt', 'body_html'], 'ft_articles_search');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
