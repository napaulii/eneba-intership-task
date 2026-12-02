import { Head, Link } from '@inertiajs/react';
import { Minus, Plus, ShoppingCart, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { CoverImage } from '@/components/marketplace/cover-image';
import { Price } from '@/components/marketplace/price';
import {
    EmptyState,
    ErrorMessage,
    LoadingIndicator,
} from '@/components/marketplace/states';
import { Button } from '@/components/ui/button';
import { api, ApiError } from '@/lib/api';
import { cart, MAX_QUANTITY, useCart } from '@/lib/cart';
import type { CartItem } from '@/lib/cart';
import { formatPrice } from '@/lib/money';
import { show } from '@/routes/product';
import { store } from '@/routes';
import type { CartLine, CartPricing } from '@/types/marketplace';

type Pricing = { for: CartItem[]; data?: CartPricing; error?: ApiError };

/** Ask the server for real prices/availability of what is in the (localStorage) cart. */
function useCartPricing(items: CartItem[]) {
    const [pricing, setPricing] = useState<Pricing | null>(null);
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        if (items.length === 0) {
            return;
        }

        const controller = new AbortController();

        api<CartPricing>('/api/cart/validate', {
            method: 'POST',
            body: { items },
            signal: controller.signal,
        })
            .then((data) => setPricing({ for: items, data }))
            .catch((error: unknown) => {
                if (!controller.signal.aborted) {
                    setPricing({
                        for: items,
                        error:
                            error instanceof ApiError
                                ? error
                                : new ApiError(
                                      'Network error. Please retry.',
                                      0,
                                  ),
                    });
                }
            });

        return () => controller.abort();
    }, [items, retry]);

    return {
        data: pricing?.data,
        error: pricing?.for === items ? pricing.error : undefined,
        loading: items.length > 0 && pricing?.for !== items,
        retry: () => setRetry((n) => n + 1),
    };
}

const STATUS_TEXT: Record<CartLine['status'], string | null> = {
    ok: null,
    sold_out: 'This offer is sold out. Remove it to continue.',
    insufficient_stock: 'Not enough keys left for this quantity.',
    not_found: 'This offer is no longer available.',
};

function CartLineRow({ line }: { line: CartLine }) {
    const maxQuantity = Math.max(
        1,
        Math.min(MAX_QUANTITY, line.stock ?? MAX_QUANTITY),
    );
    const problem = STATUS_TEXT[line.status];

    return (
        <li className="flex gap-4 rounded-xl bg-card p-4">
            {line.product ? (
                <Link href={show(line.product.slug)} className="shrink-0">
                    <CoverImage
                        src={line.product.cover_image_url}
                        alt={line.product.name}
                        className="h-28 w-20 rounded-lg"
                    />
                </Link>
            ) : (
                <div className="h-28 w-20 shrink-0 rounded-lg bg-secondary" />
            )}

            <div className="flex min-w-0 flex-1 flex-col gap-2">
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <div className="min-w-0">
                        <h2 className="font-bold">
                            {line.product?.name ?? 'Unavailable offer'}
                        </h2>
                        {line.product && line.seller && (
                            <p className="text-sm text-muted-foreground">
                                {line.product.platform} · {line.product.region}{' '}
                                · Sold by {line.seller.name}
                            </p>
                        )}
                    </div>
                    {line.unit_price_cents != null && (
                        <Price
                            cents={line.unit_price_cents}
                            originalCents={line.original_price_cents}
                            className="text-lg"
                        />
                    )}
                </div>

                {problem && (
                    <p role="alert" className="text-sm text-destructive">
                        {problem}
                    </p>
                )}

                <div className="mt-auto flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-2">
                        <Button
                            variant="secondary"
                            size="icon"
                            aria-label="Decrease quantity"
                            disabled={line.quantity <= 1}
                            onClick={() =>
                                cart.setQuantity(
                                    line.offer_id,
                                    line.quantity - 1,
                                )
                            }
                        >
                            <Minus />
                        </Button>
                        <span
                            aria-label="Quantity"
                            className="w-8 text-center font-bold"
                        >
                            {line.quantity}
                        </span>
                        <Button
                            variant="secondary"
                            size="icon"
                            aria-label="Increase quantity"
                            disabled={line.quantity >= maxQuantity}
                            onClick={() =>
                                cart.setQuantity(
                                    line.offer_id,
                                    line.quantity + 1,
                                )
                            }
                        >
                            <Plus />
                        </Button>
                    </div>
                    <div className="flex items-center gap-4">
                        {line.status === 'ok' &&
                            line.line_total_cents != null && (
                                <span className="font-bold">
                                    {formatPrice(line.line_total_cents)}
                                </span>
                            )}
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => cart.remove(line.offer_id)}
                        >
                            <Trash2 /> Remove
                        </Button>
                    </div>
                </div>
            </div>
        </li>
    );
}

export default function Cart() {
    const { items } = useCart();
    const { data, error, loading, retry } = useCartPricing(items);

    return (
        <>
            <Head title="Shopping cart" />
            <h1 className="mb-6 text-3xl font-bold">Shopping cart</h1>

            {items.length === 0 ? (
                <EmptyState
                    icon={<ShoppingCart className="size-10" />}
                    title="Your cart is empty"
                    description="Find a game you like and pick the best seller offer."
                    action={
                        <Button asChild>
                            <Link href={store()}>Browse the store</Link>
                        </Button>
                    }
                />
            ) : error ? (
                <ErrorMessage message={error.message} onRetry={retry} />
            ) : !data ? (
                <LoadingIndicator label="Checking prices…" />
            ) : (
                <div className="grid gap-8 lg:grid-cols-[1fr_340px]">
                    <ul
                        className={`space-y-4 ${loading ? 'opacity-60' : ''}`}
                        aria-busy={loading}
                    >
                        {data.lines.map((line) => (
                            <CartLineRow key={line.offer_id} line={line} />
                        ))}
                    </ul>

                    <aside
                        aria-label="Order summary"
                        className="h-fit space-y-4 rounded-xl bg-card p-5 lg:sticky lg:top-28"
                    >
                        <h2 className="text-lg font-bold">Order summary</h2>
                        <dl className="space-y-2 text-sm">
                            <div className="flex justify-between">
                                <dt className="text-muted-foreground">Items</dt>
                                <dd>
                                    {data.lines
                                        .filter((l) => l.status === 'ok')
                                        .reduce((n, l) => n + l.quantity, 0)}
                                </dd>
                            </div>
                            <div className="flex justify-between border-t border-border pt-3 text-lg font-bold">
                                <dt>Total</dt>
                                <dd>{formatPrice(data.total_cents)}</dd>
                            </div>
                        </dl>
                        {!data.can_checkout && (
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                Some items are unavailable. Remove or adjust
                                them to continue.
                            </p>
                        )}
                        <Button
                            asChild={data.can_checkout && !loading}
                            size="lg"
                            className="w-full font-bold"
                            disabled={!data.can_checkout || loading}
                        >
                            {data.can_checkout && !loading ? (
                                <Link href="/checkout">
                                    Proceed to checkout
                                </Link>
                            ) : (
                                'Proceed to checkout'
                            )}
                        </Button>
                        <p className="text-xs text-muted-foreground">
                            Prices and availability are confirmed again at
                            checkout. Digital keys are delivered instantly.
                        </p>
                    </aside>
                </div>
            )}
        </>
    );
}
