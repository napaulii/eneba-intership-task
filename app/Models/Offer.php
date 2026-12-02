<?php

namespace App\Models;

use App\Enums\KeyStatus;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read int $stock Unsold key count; only present when loaded with withCount(... as stock)
 */
class Offer extends Model
{
    protected $fillable = ['product_id', 'seller_id', 'price_cents', 'original_price_cents'];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'original_price_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<Seller, $this> */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /** @return HasMany<DigitalKey, $this> */
    public function digitalKeys(): HasMany
    {
        return $this->hasMany(DigitalKey::class);
    }

    /** @return HasMany<DigitalKey, $this> */
    public function availableKeys(): HasMany
    {
        return $this->digitalKeys()->where('status', KeyStatus::Available->value);
    }

    /**
     * Constraint for a keys query: only unsold keys. Reused for stock counts and in-stock checks
     * so "available" means the same thing everywhere.
     */
    public static function unsoldKeys(): Closure
    {
        return fn ($keys) => $keys->where('status', KeyStatus::Available->value);
    }

    /** Constraint for an offers query (whereHas / with): offers with at least one unsold key. */
    public static function inStockConstraint(): Closure
    {
        return fn ($offers) => $offers->whereHas('digitalKeys', self::unsoldKeys());
    }

    /**
     * Only offers that still have at least one unsold key.
     *
     * @param  Builder<Offer>  $query
     * @return Builder<Offer>
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->whereHas('digitalKeys', self::unsoldKeys());
    }
}
