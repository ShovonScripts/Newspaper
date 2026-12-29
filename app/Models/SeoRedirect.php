<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SeoRedirect extends Model
{
    protected $fillable = [
        'from_path',
        'to_url',
        'status_code',
        'hits',
        'last_hit_at',
        'is_active',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function normalizePath(string $path): string
    {
        $trimmed = trim($path);
        $parsed = parse_url($trimmed, PHP_URL_PATH);
        $clean = is_string($parsed) ? $parsed : $trimmed;
        $clean = '/'.ltrim($clean, '/');
        if ($clean !== '/') {
            $clean = rtrim($clean, '/');
        }

        return $clean;
    }
}
