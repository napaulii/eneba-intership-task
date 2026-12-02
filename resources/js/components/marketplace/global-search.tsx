import { Link, router, usePage } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { FormEvent, KeyboardEvent } from 'react';
import { CoverImage } from '@/components/marketplace/cover-image';
import { Price } from '@/components/marketplace/price';
import { Spinner } from '@/components/ui/spinner';
import { useApi } from '@/hooks/use-api';
import { useDebouncedValue } from '@/hooks/use-debounced-value';
import { store } from '@/routes';
import { show } from '@/routes/product';
import type { Paginated, ProductCard } from '@/types/marketplace';

function SearchBox({ initialQuery }: { initialQuery: string }) {
    const [query, setQuery] = useState(initialQuery);
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(-1);
    const container = useRef<HTMLFormElement>(null);
    const listId = useId();

    const term = useDebouncedValue(query.trim());
    const { data, loading } = useApi<Paginated<ProductCard>>(
        term.length >= 2
            ? `/api/products?q=${encodeURIComponent(term)}&per_page=6`
            : null,
    );
    const results = term.length >= 2 ? (data?.data ?? []) : [];
    const showDropdown = open && term.length >= 2;

    // Close the dropdown when clicking anywhere outside the search box.
    useEffect(() => {
        const onPointerDown = (event: MouseEvent) => {
            if (!container.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', onPointerDown);

        return () => document.removeEventListener('mousedown', onPointerDown);
    }, []);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        setOpen(false);

        if (active >= 0 && results[active]) {
            router.visit(show(results[active].slug));

            return;
        }

        const q = query.trim();
        router.visit(q ? `${store.url()}?q=${encodeURIComponent(q)}` : store());
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'Escape') {
            setOpen(false);
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            setOpen(true);
            setActive((i) => Math.min(i + 1, results.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive((i) => Math.max(i - 1, -1));
        }
    };

    return (
        <form
            ref={container}
            role="search"
            onSubmit={submit}
            className="relative w-full"
        >
            <label htmlFor="global-search" className="sr-only">
                Search games
            </label>
            <Search className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-muted-foreground" />
            <input
                id="global-search"
                type="search"
                role="combobox"
                aria-expanded={showDropdown}
                aria-controls={listId}
                aria-autocomplete="list"
                autoComplete="off"
                maxLength={100}
                placeholder="Search games, e.g. Cyberpunk, Elden Ring…"
                value={query}
                onChange={(e) => {
                    setQuery(e.target.value);
                    setOpen(true);
                    setActive(-1);
                }}
                onFocus={() => setOpen(true)}
                onKeyDown={onKeyDown}
                className="h-11 w-full rounded-lg border border-input bg-background pr-4 pl-10 text-base text-foreground outline-none placeholder:text-muted-foreground focus-visible:border-primary focus-visible:ring-[3px] focus-visible:ring-ring/40"
            />

            {showDropdown && (
                <div
                    id={listId}
                    role="listbox"
                    className="absolute top-full right-0 left-0 z-50 mt-2 overflow-hidden rounded-lg border border-border bg-popover shadow-xl"
                >
                    {loading && results.length === 0 ? (
                        <div className="flex items-center gap-2 p-4 text-muted-foreground">
                            <Spinner /> Searching…
                        </div>
                    ) : results.length === 0 ? (
                        <p className="p-4 text-muted-foreground">
                            No games found for “{term}”.
                        </p>
                    ) : (
                        <>
                            {results.map((product, index) => (
                                <Link
                                    key={product.id}
                                    href={show(product.slug)}
                                    role="option"
                                    aria-selected={index === active}
                                    onClick={() => {
                                        setOpen(false);
                                        setQuery('');
                                    }}
                                    className={`flex items-center gap-3 px-3 py-2 hover:bg-accent ${
                                        index === active ? 'bg-accent' : ''
                                    }`}
                                >
                                    <CoverImage
                                        src={product.cover_image_url}
                                        alt=""
                                        className="h-14 w-10 shrink-0 rounded"
                                    />
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate font-medium">
                                            {product.name}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {product.platform} ·{' '}
                                            {product.region}
                                        </span>
                                    </span>
                                    {product.price_cents != null && (
                                        <Price cents={product.price_cents} />
                                    )}
                                </Link>
                            ))}
                            <button
                                type="submit"
                                className="w-full border-t border-border px-3 py-3 text-left text-sm font-medium text-primary hover:bg-accent"
                            >
                                See all results for “{term}”
                            </button>
                        </>
                    )}
                </div>
            )}
        </form>
    );
}

/** Site-wide search. Shows live suggestions; Enter opens the full results in the store. */
export function GlobalSearch() {
    const { url } = usePage();
    const parsed = new URL(url, 'http://localhost');
    const current =
        parsed.pathname === store.url()
            ? (parsed.searchParams.get('q') ?? '')
            : '';

    // Re-create the box when the URL's query changes so the input mirrors it.
    return <SearchBox key={current} initialQuery={current} />;
}
