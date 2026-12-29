<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleViewDaily extends Model
{
    public $timestamps = false;

    protected $table = 'article_views_daily';

    protected $fillable = [
        'article_id',
        'view_date',
        'views',
    ];

    protected function casts(): array
    {
        return [
            'view_date' => 'date',
            'views' => 'integer',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
