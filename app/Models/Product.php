<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $release_date
 */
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

    /** @return HasMany<Offer, $this> */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    /** @return BelongsToMany<HomepageBlock, $this> */
    public function homepageBlocks(): BelongsToMany
    {
        return $this->belongsToMany(HomepageBlock::class, 'homepage_block_product');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Load what a product card needs: in-stock offers (cheapest first) and the lowest
     * in-stock price as `min_price_cents` (also usable for sorting).
     */
    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeWithListing(Builder $query): Builder
    {
        return $query
            ->with(['offers' => fn ($offers) => $offers->whereHas('digitalKeys', Offer::unsoldKeys())->orderBy('price_cents')])
            ->withMin(['offers as min_price_cents' => Offer::inStockConstraint()], 'price_cents');
    }
}
