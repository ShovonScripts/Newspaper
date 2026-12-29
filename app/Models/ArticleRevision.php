<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'article_id',
        'editor_id',
        'kicker',
        'title',
        'excerpt',
        'body_html',
        'meta_title',
        'meta_description',
        'focus_keyword',
        'word_count',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'word_count' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    /**
     * Records a snapshot of an article and trims old snapshots beyond $keepLatest.
     */
    public static function captureFor(Article $article, ?int $editorId = null, ?string $note = null, int $keepLatest = 25): self
    {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $article->body_html)) ?? '');
        $words = $plain === '' ? 0 : count(array_filter(preg_split('/\s+/u', $plain) ?: [], fn ($w) => $w !== ''));

        $revision = self::create([
            'article_id' => $article->id,
            'editor_id' => $editorId,
            'kicker' => $article->kicker,
            'title' => $article->title,
            'excerpt' => $article->excerpt,
            'body_html' => $article->body_html,
            'meta_title' => $article->meta_title,
            'meta_description' => $article->meta_description,
            'focus_keyword' => $article->focus_keyword,
            'word_count' => $words,
            'note' => $note,
        ]);

        // Keep storage lean: prune older revisions beyond $keepLatest
        $cutoffIds = self::query()
            ->where('article_id', $article->id)
            ->orderByDesc('id')
            ->skip($keepLatest)
            ->take(50)
            ->pluck('id');

        if ($cutoffIds->isNotEmpty()) {
            self::query()->whereIn('id', $cutoffIds)->delete();
        }

        return $revision;
    }
}
