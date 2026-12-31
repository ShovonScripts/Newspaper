<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use SoftDeletes;

    /**
     * Lightweight columns for listing cards, homepage blocks, widgets, and admin tables.
     * Deliberately excludes longText `body_html` and heavy SEO metadata columns.
     *
     * @var array<int, string>
     */
    public const CARD_COLUMNS = [
        'articles.id',
        'articles.category_id',
        'articles.subcategory_id',
        'articles.author_id',
        'articles.district_id',
        'articles.featured_image_id',
        'articles.kicker',
        'articles.title',
        'articles.slug',
        'articles.excerpt',
        'articles.reporter_name',
        'articles.status',
        'articles.is_lead',
        'articles.lead_position',
        'articles.is_breaking',
        'articles.is_special',
        'articles.view_count',
        'articles.seo_score',
        'articles.published_at',
        'articles.created_at',
        'articles.updated_at',
    ];

    protected $fillable = [
        'category_id',
        'subcategory_id',
        'author_id',
        'district_id',
        'featured_image_id',
        'kicker',
        'title',
        'slug',
        'excerpt',
        'body_html',
        'image_caption',
        'reporter_name',
        'reporter_initials',
        'status',
        'is_lead',
        'lead_position',
        'is_breaking',
        'is_special',
        'special_group',
        'view_count',
        'published_at',
        'meta_title',
        'meta_description',
        'focus_keyword',
        'meta_keywords',
        'canonical_url',
        'meta_robots',
        'og_title',
        'og_description',
        'seo_score',
    ];

    protected function casts(): array
    {
        return [
            'is_lead' => 'boolean',
            'lead_position' => 'integer',
            'is_breaking' => 'boolean',
            'is_special' => 'boolean',
            'view_count' => 'integer',
            'seo_score' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function featuredImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_image_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tag');
    }

    public function dailyViews(): HasMany
    {
        return $this->hasMany(ArticleViewDaily::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)->orderByDesc('id');
    }

    public function scopeCardColumns(Builder $query): Builder
    {
        return $query->select(self::CARD_COLUMNS);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeBreaking(Builder $query): Builder
    {
        return $query->where('is_breaking', true)->orderByDesc('published_at');
    }

    public function scopeLeads(Builder $query): Builder
    {
        return $query->where('is_lead', true)
            ->orderByRaw('lead_position IS NULL, lead_position ASC')
            ->orderByDesc('published_at');
    }

    public function scopeSpecial(Builder $query): Builder
    {
        return $query->where('is_special', true)->orderByDesc('published_at');
    }

    public function getUrlAttribute(): string
    {
        $categorySlug = $this->category?->slug ?? 'news';

        if ($this->subcategory && $this->subcategory->slug) {
            return "/{$categorySlug}/{$this->subcategory->slug}/{$this->id}";
        }

        return "/{$categorySlug}/{$this->id}";
    }
}
