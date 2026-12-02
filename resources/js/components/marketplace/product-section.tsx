import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useRef } from 'react';
import { ProductCard } from '@/components/marketplace/product-card';
import { Button } from '@/components/ui/button';
import { store } from '@/routes';
import type { HomeBlock } from '@/types/marketplace';

/** A titled, horizontally scrollable row of product cards (homepage sections). */
export function ProductSection({ block }: { block: HomeBlock }) {
    const scroller = useRef<HTMLDivElement>(null);

    const scroll = (direction: 1 | -1) =>
        scroller.current?.scrollBy({
            left: direction * 640,
            behavior: 'smooth',
        });

    if (block.products.length === 0) {
        return null;
    }

    return (
        <section
            aria-labelledby={`section-${block.slug}`}
            className="space-y-4"
        >
            <div className="flex items-end justify-between gap-4">
                <div>
                    <h2
                        id={`section-${block.slug}`}
                        className="text-2xl font-bold"
                    >
                        {block.title}
                    </h2>
                    {block.subtitle && (
                        <p className="text-sm text-muted-foreground">
                            {block.subtitle}
                        </p>
                    )}
                </div>
                <div className="flex items-center gap-2">
                    <Link
                        href={store()}
                        className="mr-2 text-sm font-medium text-primary hover:underline"
                    >
                        View all
                    </Link>
                    <Button
                        variant="secondary"
                        size="icon"
                        aria-label="Scroll left"
                        className="hidden sm:inline-flex"
                        onClick={() => scroll(-1)}
                    >
                        <ChevronLeft />
                    </Button>
                    <Button
                        variant="secondary"
                        size="icon"
                        aria-label="Scroll right"
                        className="hidden sm:inline-flex"
                        onClick={() => scroll(1)}
                    >
                        <ChevronRight />
                    </Button>
                </div>
            </div>
            <div
                ref={scroller}
                className="-mx-4 scrollbar-none flex snap-x gap-4 overflow-x-auto px-4 pb-2"
            >
                {block.products.map((product) => (
                    <div
                        key={product.id}
                        className="w-44 shrink-0 snap-start sm:w-52"
                    >
                        <ProductCard product={product} />
                    </div>
                ))}
            </div>
        </section>
    );
}
