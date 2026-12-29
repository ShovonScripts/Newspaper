<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Division extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name_bn',
        'name_en',
        'slug',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function districts(): HasMany
    {
        return $this->hasMany(District::class)->orderBy('name_en');
    }
}
