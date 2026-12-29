<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    protected $fillable = [
        'name_bn',
        'slug',
        'is_trending',
        'trending_order',
    ];

    protected function casts(): array
    {
        return [
            'is_trending' => 'boolean',
            'trending_order' => 'integer',
        ];
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_tag');
    }

    public function scopeTrending(Builder $query): Builder
    {
        return $query->where('is_trending', true)->orderBy('trending_order');
    }
}
