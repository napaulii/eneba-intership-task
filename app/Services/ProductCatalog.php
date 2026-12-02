<?php

namespace App\Services;

use App\Models\Offer;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** Builds the store query: search, filters, sorting, pagination. */
class ProductCatalog
{
    public function __construct(private readonly ProductSearch $search) {}

    /**
     * @param  array{q?: ?string, platform?: list<string>, region?: list<string>, min_price?: numeric, max_price?: numeric, sort?: string, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Product::query()
            ->withListing()
            // The store only lists products somebody can actually sell right now.
            ->whereHas('offers', Offer::inStockConstraint());

        if (! empty($filters['platform'])) {
            $query->whereIn('platform', $filters['platform']);
        }
        if (! empty($filters['region'])) {
            $query->whereIn('region', $filters['region']);
        }

        // Price filter: the product must have an in-stock offer inside the price range.
        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            $query->whereHas('offers', function ($o) use ($filters) {
                $o->whereHas('digitalKeys', Offer::unsoldKeys());
                if (isset($filters['min_price'])) {
                    $o->where('price_cents', '>=', $this->toCents($filters['min_price']));
                }
                if (isset($filters['max_price'])) {
                    $o->where('price_cents', '<=', $this->toCents($filters['max_price']));
                }
            });
        }

        $term = trim((string) ($filters['q'] ?? ''));
        $matchedIds = null;
        if ($term !== '') {
            $matchedIds = $this->search->matchingIds($term);
            $query->whereIn('id', $matchedIds ?: [0]);
        }

        $sort = $filters['sort'] ?? 'relevance';
        $perPage = $filters['per_page'] ?? 12;

        // Searching + "relevance" sort: order by how well the name matched (see ProductSearch).
        if ($sort === 'relevance' && $matchedIds) {
            return $this->paginateByRelevance($query, $matchedIds, $perPage);
        }

        match ($sort) {
            'price_asc' => $query->orderBy('min_price_cents')->orderBy('name'),
            'price_desc' => $query->orderByDesc('min_price_cents')->orderBy('name'),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            default => $query->orderByDesc('release_date')->orderBy('name'), // no search term: newest first
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Relevance order can't be expressed as a plain column, so rank the (small) set of matching
     * ids in PHP and only load the products of the requested page.
     *
     * @param  Builder<Product>  $query  already filtered
     * @param  array<int, int>  $matchedIds  ids in relevance order
     * @return LengthAwarePaginator<int, Product>
     */
    private function paginateByRelevance(Builder $query, array $matchedIds, int $perPage): LengthAwarePaginator
    {
        $allowed = array_flip($query->pluck('id')->all());
        $ranked = collect($matchedIds)->filter(fn (int $id) => isset($allowed[$id]))->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $pageIds = $ranked->forPage($page, $perPage)->values();

        $items = Product::query()->withListing()->whereIn('id', $pageIds->all())->get()
            ->sortBy(fn (Product $p) => $pageIds->search($p->id))
            ->values();

        return (new LengthAwarePaginator($items, $ranked->count(), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]))->withQueryString();
    }

    private function toCents(float|int|string $euros): int
    {
        return (int) round(((float) $euros) * 100);
    }
}
