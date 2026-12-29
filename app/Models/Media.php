<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    /**
     * Whitelisted newsroom media folders (slug => Bangla label).
     *
     * @var array<string, string>
     */
    public const FOLDERS = [
        'general' => 'সাধারণ',
        'news' => 'সংবাদ',
        'politics' => 'রাজনীতি',
        'sports' => 'খেলাধুলা',
        'entertainment' => 'বিনোদন',
        'gallery' => 'ছবিঘর',
        'infographic' => 'ইনফোগ্রাফিক',
        'ads' => 'বিজ্ঞাপন',
    ];

    protected $fillable = [
        'disk',
        'path',
        'original_name',
        'folder',
        'mime_type',
        'size_bytes',
        'width',
        'height',
        'focal_x',
        'focal_y',
        'alt_text',
        'caption',
        'credit',
        'tags_csv',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'focal_x' => 'integer',
            'focal_y' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'featured_image_id');
    }

    public function galleryItems(): HasMany
    {
        return $this->hasMany(PhotoGalleryItem::class, 'media_id');
    }

    public function coverGalleries(): HasMany
    {
        return $this->hasMany(PhotoGallery::class, 'cover_media_id');
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }
}
