<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'cover_image_url',
        'platform', 'region', 'genre', 'release_date',
    ];

    protected function casts(): array
    {
        return ['release_date' => 'date'];
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function homepageBlocks(): BelongsToMany
    {
        return $this->belongsToMany(HomepageBlock::class, 'homepage_block_product');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
