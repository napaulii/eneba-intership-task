import { Head, router, usePage } from '@inertiajs/react';
import { SearchX, SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import { FilterSidebar } from '@/components/marketplace/filter-sidebar';
import type { StoreFilters } from '@/components/marketplace/filter-sidebar';
import { Pagination } from '@/components/marketplace/pagination';
import { ProductGrid } from '@/components/marketplace/product-grid';
import {
    EmptyState,
    ErrorMessage,
    ProductGridSkeleton,
} from '@/components/marketplace/states';
import { Button } from '@/components/ui/button';
import { useApi } from '@/hooks/use-api';
import { store } from '@/routes';
import type {
    FilterOptions,
    Paginated,
    ProductCard,
} from '@/types/marketplace';

const PER_PAGE = 12;

type StoreState = StoreFilters & { q: string; sort: string; page: number };

const split = (value: string | null) => (value ? value.split(',') : []);

/** The URL is the single source of truth: /store?q=ring&platform=Steam,Xbox&sort=price_asc */
function parseUrl(url: string): StoreState {
    const params = new URL(url, 'http://localhost').searchParams;

    return {
        q: params.get('q') ?? '',
        platform: split(params.get('platform')),
        region: split(params.get('region')),
        min: params.get('min_price') ?? '',
        max: params.get('max_price') ?? '',
        sort: params.get('sort') ?? 'relevance',
        page: Math.max(1, Number(params.get('page')) || 1),
    };
}

function toQuery(state: StoreState): string {
    const params = new URLSearchParams();

    if (state.q) params.set('q', state.q);
    if (state.platform.length) params.set('platform', state.platform.join(','));
    if (state.region.length) params.set('region', state.region.join(','));
    if (state.min) params.set('min_price', state.min);
    if (state.max) params.set('max_price', state.max);
    if (state.sort !== 'relevance') params.set('sort', state.sort);
    if (state.page > 1) params.set('page', String(state.page));

    return params.toString();
}

export default function Store() {
    const { url } = usePage();
    const state = parseUrl(url);
    const [filtersOpen, setFiltersOpen] = useState(false);

    const filters = useApi<FilterOptions>('/api/filters');
    const query = toQuery(state);
    const products = useApi<Paginated<ProductCard>>(
        `/api/products?${query ? `${query}&` : ''}per_page=${PER_PAGE}`,
    );

    const go = (patch: Partial<StoreState>) => {
        const next = { ...state, page: 1, ...patch };
        const qs = toQuery(next);

        router.get(
            qs ? `${store.url()}?${qs}` : store.url(),
            {},
            { preserveState: true, preserveScroll: true },
        );
    };

    const hasActiveFilters =
        state.platform.length > 0 ||
        state.region.length > 0 ||
        state.min !== '' ||
        state.max !== '';
    const reset = () =>
        go({ platform: [], region: [], min: '', max: '', q: state.q });

    const total = products.data?.meta.total;

    return (
        <>
            <Head title={state.q ? `Search: ${state.q}` : 'Store'} />

            <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold">
                        {state.q ? `Results for “${state.q}”` : 'Store'}
                    </h1>
                    <p className="text-muted-foreground" aria-live="polite">
                        {total !== undefined
                            ? `${total} ${total === 1 ? 'game' : 'games'}`
                            : ' '}
                    </p>
                </div>
                <div className="flex items-center gap-3">
                    <Button
                        variant="secondary"
                        className="lg:hidden"
                        aria-expanded={filtersOpen}
                        onClick={() => setFiltersOpen((open) => !open)}
                    >
                        <SlidersHorizontal /> Filters
                    </Button>
                    <label className="flex items-center gap-2 text-sm">
                        <span className="text-muted-foreground">Sort by</span>
                        <select
                            value={state.sort}
                            onChange={(e) => go({ sort: e.target.value })}
                            className="h-9 rounded-md border border-input bg-card px-3 text-sm text-foreground"
                        >
                            {(
                                filters.data?.sorts ?? [
                                    { value: 'relevance', label: 'Relevance' },
                                ]
                            ).map((sort) => (
                                <option key={sort.value} value={sort.value}>
                                    {sort.label}
                                </option>
                            ))}
                        </select>
                    </label>
                </div>
            </div>

            <div className="grid gap-8 lg:grid-cols-[260px_minmax(0,1fr)]">
                <div className={filtersOpen ? 'block' : 'hidden lg:block'}>
                    <FilterSidebar
                        options={filters.data}
                        filters={state}
                        hasActiveFilters={hasActiveFilters}
                        onChange={(patch) => go(patch)}
                        onReset={reset}
                    />
                </div>

                <section aria-label="Products" className="min-w-0">
                    {products.error ? (
                        <ErrorMessage
                            message={products.error.message}
                            onRetry={products.reload}
                        />
                    ) : products.loading && !products.data ? (
                        <ProductGridSkeleton count={PER_PAGE} />
                    ) : products.data && products.data.data.length === 0 ? (
                        <EmptyState
                            icon={<SearchX className="size-10" />}
                            title="No games found"
                            description="Try a different spelling, or remove some filters."
                            action={
                                (hasActiveFilters || state.q) && (
                                    <Button
                                        onClick={() =>
                                            go({
                                                platform: [],
                                                region: [],
                                                min: '',
                                                max: '',
                                                q: '',
                                            })
                                        }
                                    >
                                        Clear search and filters
                                    </Button>
                                )
                            }
                        />
                    ) : (
                        products.data && (
                            <div
                                className={
                                    products.loading
                                        ? 'opacity-60 transition-opacity'
                                        : undefined
                                }
                            >
                                <ProductGrid products={products.data.data} />
                                <Pagination
                                    page={products.data.meta.current_page}
                                    lastPage={products.data.meta.last_page}
                                    onPage={(page) => {
                                        go({ page });
                                        window.scrollTo({ top: 0 });
                                    }}
                                />
                            </div>
                        )
                    )}
                </section>
            </div>
        </>
    );
}
