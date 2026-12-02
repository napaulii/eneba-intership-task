import { Head, Link, router, usePage } from '@inertiajs/react';
import { CreditCard, ShieldCheck, ShoppingCart, Wallet } from 'lucide-react';
import { useState } from 'react';
import { CoverImage } from '@/components/marketplace/cover-image';
import {
    EmptyState,
    ErrorMessage,
    LoadingIndicator,
} from '@/components/marketplace/states';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useCartPricing } from '@/hooks/use-cart-pricing';
import { api, ApiError } from '@/lib/api';
import { cart, useCart } from '@/lib/cart';
import { formatPrice } from '@/lib/money';
import { login, store } from '@/routes';
import { show } from '@/routes/orders';
import type { User } from '@/types';
import type { Order } from '@/types/marketplace';

type Method = 'card' | 'paypal';

const METHODS: {
    value: Method;
    label: string;
    hint: string;
    icon: typeof Wallet;
}[] = [
    {
        value: 'card',
        label: 'Credit / debit card',
        hint: 'Simulated',
        icon: CreditCard,
    },
    { value: 'paypal', label: 'PayPal', hint: 'Simulated', icon: Wallet },
];

export default function Checkout() {
    const { auth } = usePage<{ auth: { user: User } }>().props;
    const { items } = useCart();
    const { data, error, loading, retry } = useCartPricing(items);
    const [method, setMethod] = useState<Method>('card');
    const [submitting, setSubmitting] = useState(false);
    const [completed, setCompleted] = useState(false);
    const [problem, setProblem] = useState<string | null>(null);

    const pay = async () => {
        if (!data || submitting) {
            return;
        }

        setSubmitting(true);
        setProblem(null);

        try {
            // Only ids and quantities are sent. The server re-prices everything; the total we
            // saw is sent too so the server can warn us if a price changed in the meantime.
            const response = await api<{ data: Order }>('/api/checkout', {
                method: 'POST',
                body: {
                    items,
                    payment_method: method,
                    expected_total_cents: data.total_cents,
                },
            });

            setCompleted(true);
            cart.clear();
            router.visit(
                show({ order: response.data.id }, { query: { placed: 1 } }),
            );
        } catch (caught) {
            const apiError =
                caught instanceof ApiError
                    ? caught
                    : new ApiError('Network error. Please try again.', 0);

            if (apiError.status === 401) {
                router.visit(login());

                return;
            }

            setProblem(
                apiError.status === 419
                    ? 'Your session expired. Please reload the page and try again.'
                    : apiError.message,
            );

            if (apiError.status === 409 || apiError.status === 422) {
                retry(); // show the current prices / availability
            }
        } finally {
            setSubmitting(false);
        }
    };

    if (completed) {
        return (
            <LoadingIndicator label="Payment successful. Opening your order…" />
        );
    }

    return (
        <>
            <Head title="Checkout" />
            <h1 className="mb-6 text-3xl font-bold">Checkout</h1>

            {items.length === 0 ? (
                <EmptyState
                    icon={<ShoppingCart className="size-10" />}
                    title="Your cart is empty"
                    description="Add a game to your cart before checking out."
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
                <div className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_380px]">
                    <div className="space-y-8">
                        <section
                            aria-labelledby="review-heading"
                            className="space-y-4 rounded-xl bg-card p-5"
                        >
                            <h2
                                id="review-heading"
                                className="text-lg font-bold"
                            >
                                1. Review your items
                            </h2>
                            <ul className="divide-y divide-border">
                                {data.lines.map((line) => (
                                    <li
                                        key={line.offer_id}
                                        className="flex items-center gap-4 py-3"
                                    >
                                        {line.product ? (
                                            <CoverImage
                                                src={
                                                    line.product.cover_image_url
                                                }
                                                alt={line.product.name}
                                                className="h-16 w-12 shrink-0 rounded"
                                            />
                                        ) : (
                                            <div className="h-16 w-12 shrink-0 rounded bg-secondary" />
                                        )}
                                        <div className="min-w-0 flex-1">
                                            <p className="font-medium">
                                                {line.product?.name ??
                                                    'Unavailable offer'}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {line.seller
                                                    ? `Sold by ${line.seller.name} · `
                                                    : ''}
                                                Qty {line.quantity}
                                            </p>
                                            {line.status !== 'ok' && (
                                                <p
                                                    role="alert"
                                                    className="text-sm text-destructive"
                                                >
                                                    {line.status ===
                                                    'insufficient_stock'
                                                        ? `Only ${line.stock} left.`
                                                        : 'No longer available.'}
                                                </p>
                                            )}
                                        </div>
                                        {line.status === 'ok' &&
                                            line.line_total_cents != null && (
                                                <span className="font-bold">
                                                    {formatPrice(
                                                        line.line_total_cents,
                                                    )}
                                                </span>
                                            )}
                                    </li>
                                ))}
                            </ul>
                            {!data.can_checkout && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    Some items are unavailable.{' '}
                                    <Link href="/cart" className="underline">
                                        Update your cart
                                    </Link>{' '}
                                    to continue.
                                </p>
                            )}
                        </section>

                        <section
                            aria-labelledby="payment-heading"
                            className="space-y-4 rounded-xl bg-card p-5"
                        >
                            <h2
                                id="payment-heading"
                                className="text-lg font-bold"
                            >
                                2. Payment method
                            </h2>
                            <div
                                role="radiogroup"
                                aria-labelledby="payment-heading"
                                className="grid gap-3 sm:grid-cols-2"
                            >
                                {METHODS.map(
                                    ({ value, label, hint, icon: Icon }) => (
                                        <label
                                            key={value}
                                            className={`flex cursor-pointer items-center gap-3 rounded-lg border p-4 ${
                                                method === value
                                                    ? 'border-primary bg-secondary'
                                                    : 'border-border'
                                            }`}
                                        >
                                            <input
                                                type="radio"
                                                name="payment_method"
                                                value={value}
                                                checked={method === value}
                                                onChange={() =>
                                                    setMethod(value)
                                                }
                                                className="accent-[var(--primary)]"
                                            />
                                            <Icon className="size-5" />
                                            <span className="flex-1">
                                                <span className="block font-medium">
                                                    {label}
                                                </span>
                                                <span className="text-xs text-muted-foreground">
                                                    {hint}
                                                </span>
                                            </span>
                                        </label>
                                    ),
                                )}
                            </div>
                            <p className="flex items-start gap-2 text-sm text-muted-foreground">
                                <ShieldCheck className="mt-0.5 size-4 shrink-0" />
                                This is a demo. No real payment is processed and
                                no card details are collected. Clicking “Pay”
                                simulates a successful payment.
                            </p>
                        </section>
                    </div>

                    <aside
                        aria-label="Order summary"
                        className="h-fit space-y-4 rounded-xl bg-card p-5 lg:sticky lg:top-28"
                    >
                        <h2 className="text-lg font-bold">Order summary</h2>
                        <dl className="space-y-2 text-sm">
                            <div className="flex justify-between">
                                <dt className="text-muted-foreground">
                                    Account
                                </dt>
                                <dd className="truncate pl-4">
                                    {auth.user.email}
                                </dd>
                            </div>
                            <div className="flex justify-between border-t border-border pt-3 text-lg font-bold">
                                <dt>Total</dt>
                                <dd>{formatPrice(data.total_cents)}</dd>
                            </div>
                        </dl>

                        {problem && (
                            <p
                                role="alert"
                                className="rounded-lg bg-destructive/10 p-3 text-sm"
                            >
                                {problem}
                            </p>
                        )}

                        <Button
                            size="lg"
                            className="w-full font-bold"
                            disabled={
                                !data.can_checkout || loading || submitting
                            }
                            onClick={() => void pay()}
                        >
                            {submitting ? (
                                <>
                                    <Spinner /> Processing…
                                </>
                            ) : (
                                `Pay ${formatPrice(data.total_cents)}`
                            )}
                        </Button>
                        <p className="text-xs text-muted-foreground">
                            Your fictional activation keys appear right after
                            payment and stay in your order history.
                        </p>
                    </aside>
                </div>
            )}
        </>
    );
}
