<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'parent_id',
        'name_bn',
        'slug',
        'show_in_nav',
        'nav_order',
        'home_layout',
        'home_order',
        'home_limit',
        'is_active',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'show_in_nav' => 'boolean',
            'is_active' => 'boolean',
            'nav_order' => 'integer',
            'home_order' => 'integer',
            'home_limit' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('nav_order');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'category_id');
    }

    public function subArticles(): HasMany
    {
        return $this->hasMany(Article::class, 'subcategory_id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInNav(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereNull('parent_id')
            ->where('show_in_nav', true)
            ->orderBy('nav_order');
    }

    public function scopeForHome(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('home_layout', '!=', 'none')
            ->orderBy('home_order');
    }
}
