<?php

namespace App\Http\Controllers\Api;

use App\Enums\Platform;
use App\Enums\Region;
use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Product;
use Illuminate\Support\Collection;

class FilterController extends Controller
{
    /** GET /api/filters: options for the catalog sidebar, with counts of sellable products. */
    /** @return array<string, mixed> */
    public function __invoke(): array
    {
        $sellable = fn () => Product::query()->whereHas('offers', Offer::inStockConstraint());

        $platforms = $sellable()->selectRaw('platform, count(*) as total')->groupBy('platform')->pluck('total', 'platform');
        $regions = $sellable()->selectRaw('region, count(*) as total')->groupBy('region')->pluck('total', 'region');

        $inStock = Offer::query()->inStock();

        return [
            'platforms' => $this->options(Platform::values(), $platforms),
            'regions' => $this->options(Region::values(), $regions),
            'price' => [
                'min_cents' => (int) (clone $inStock)->min('price_cents'),
                'max_cents' => (int) (clone $inStock)->max('price_cents'),
            ],
            'sorts' => [
                ['value' => 'relevance', 'label' => 'Relevance'],
                ['value' => 'price_asc', 'label' => 'Price: low to high'],
                ['value' => 'price_desc', 'label' => 'Price: high to low'],
                ['value' => 'name_asc', 'label' => 'Name: A to Z'],
                ['value' => 'name_desc', 'label' => 'Name: Z to A'],
            ],
        ];
    }

    /**
     * Only list options that actually have products, in enum order.
     *
     * @param  list<string>  $values
     * @param  Collection<string, int>  $counts
     * @return array<int, array{value: string, count: int}>
     */
    private function options(array $values, Collection $counts): array
    {
        return collect($values)
            ->filter(fn ($v) => ($counts[$v] ?? 0) > 0)
            ->map(fn ($v) => ['value' => $v, 'count' => (int) $counts[$v]])
            ->values()
            ->all();
    }
}
