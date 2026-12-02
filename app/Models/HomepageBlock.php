<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class HomepageBlock extends Model
{
    public const TYPE_BANNER = 'banner';

    public const TYPE_PRODUCT_LIST = 'product_list';

    protected $fillable = ['slug', 'type', 'title', 'subtitle', 'payload', 'position', 'is_active'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'homepage_block_product')
            ->withPivot('position')
            ->orderByPivot('position');
    }
}
