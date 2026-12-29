<?php

namespace App\Models;

use App\Support\BanglaHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Poll extends Model
{
    protected $fillable = [
        'question',
        'description',
        'image_media_id',
        'is_active',
        'is_featured',
        'ends_at',
        'total_votes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'ends_at' => 'datetime',
            'total_votes' => 'integer',
        ];
    }

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('sort_order');
    }

    public function imageMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', now('UTC'));
            });
    }

    public function isOpen(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->ends_at === null || $this->ends_at->isFuture();
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicPayload(?int $votedOptionId = null): array
    {
        $this->loadMissing(['options', 'imageMedia']);

        $total = (int) $this->total_votes;
        $computedSum = (int) $this->options->sum('votes_count');
        if ($computedSum !== $total) {
            $total = $computedSum;
        }

        $options = $this->options->map(function (PollOption $option) use ($total): array {
            $count = (int) $option->votes_count;
            $percent = $total > 0 ? round(($count / $total) * 100, 1) : 0.0;
            $percentDisplay = fmod($percent, 1.0) === 0.0 ? (string) (int) $percent : number_format($percent, 1);

            return [
                'id' => $option->id,
                'label_bn' => $option->label_bn,
                'votes_count' => $count,
                'votes_count_bn' => BanglaHelper::toBnDigits($count),
                'percent' => $percent,
                'percent_bn' => BanglaHelper::toBnDigits($percentDisplay).'%',
            ];
        })->values()->all();

        $imageUrl = $this->imageMedia?->path
            ? url('/img/resize/card_md/'.ltrim($this->imageMedia->path, '/'))
            : null;

        return [
            'id' => $this->id,
            'question' => $this->question,
            'description' => $this->description,
            'image_url' => $imageUrl,
            'is_open' => $this->isOpen(),
            'ends_at_bn' => $this->ends_at ? BanglaHelper::formatDateTimeBn($this->ends_at) : null,
            'total_votes' => $total,
            'total_votes_bn' => BanglaHelper::toBnDigits($total),
            'voted_option_id' => $votedOptionId,
            'options' => $options,
        ];
    }
}
