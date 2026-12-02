import { Head, Link, usePage } from '@inertiajs/react';
import { Check, CheckCircle2, Copy, LockKeyhole } from 'lucide-react';
import { CoverImage } from '@/components/marketplace/cover-image';
import {
    EmptyState,
    ErrorMessage,
    LoadingIndicator,
} from '@/components/marketplace/states';
import { Button } from '@/components/ui/button';
import { useApi } from '@/hooks/use-api';
import { useClipboard } from '@/hooks/use-clipboard';
import { formatPrice } from '@/lib/money';
import { store } from '@/routes';
import { index } from '@/routes/orders';
import { show as showProduct } from '@/routes/product';
import type { Order, OrderItem } from '@/types/marketplace';

function ActivationKey({ value }: { value: string }) {
    const [copied, copy] = useClipboard();

    return (
        <div className="flex items-center gap-2">
            <code
                data-test="activation-key"
                className="rounded-md bg-header px-3 py-2 font-mono text-base tracking-wider select-all"
            >
                {value}
            </code>
            <Button
                variant="secondary"
                size="sm"
                onClick={() => void copy(value)}
                aria-label="Copy activation key"
            >
                {copied === value ? <Check /> : <Copy />}
                {copied === value ? 'Copied' : 'Copy'}
            </Button>
        </div>
    );
}

function PurchasedItem({ item }: { item: OrderItem }) {
    return (
        <li className="flex flex-col gap-4 rounded-xl bg-card p-4 sm:flex-row sm:items-center">
            <Link href={showProduct(item.product.slug)} className="shrink-0">
                <CoverImage
                    src={item.product.cover_image_url}
                    alt={item.product.name}
                    className="h-28 w-20 rounded-lg"
                />
            </Link>
            <div className="min-w-0 flex-1 space-y-2">
                <div>
                    <h3 className="font-bold">{item.product.name}</h3>
                    <p className="text-sm text-muted-foreground">
                        {item.product.platform} · {item.product.region} · Sold
                        by {item.seller.name} · {formatPrice(item.price_cents)}
                    </p>
                </div>
                {item.key && <ActivationKey value={item.key} />}
            </div>
        </li>
    );
}

export default function OrderPage({ orderId }: { orderId: number }) {
    const { url } = usePage();
    const justPlaced = new URL(url, 'http://localhost').searchParams.has(
        'placed',
    );
    const { data, error, loading, reload } = useApi<{ data: Order }>(
        `/api/orders/${orderId}`,
    );

    if (error?.status === 403 || error?.status === 404) {
        return (
            <>
                <Head title="Order not found" />
                <EmptyState
                    icon={<LockKeyhole className="size-10" />}
                    title="Order not available"
                    description="This order doesn't exist, or it belongs to another account."
                    action={
                        <Button asChild>
                            <Link href={index()}>Go to my orders</Link>
                        </Button>
                    }
                />
            </>
        );
    }

    if (error) {
        return <ErrorMessage message={error.message} onRetry={reload} />;
    }

    if (loading || !data) {
        return <LoadingIndicator label="Loading your order…" />;
    }

    const order = data.data;

    return (
        <>
            <Head title={`Order #${order.id}`} />

            {justPlaced && (
                <div
                    role="status"
                    className="mb-6 flex items-start gap-4 rounded-xl border border-success/60 bg-success/10 p-5"
                >
                    <CheckCircle2 className="size-8 shrink-0 text-success" />
                    <div>
                        <h2 className="text-xl font-bold">
                            Payment successful. Thank you!
                        </h2>
                        <p className="text-white/85">
                            Your activation keys are ready below. They are also
                            saved in your order history.
                        </p>
                    </div>
                </div>
            )}

            <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold">Order #{order.id}</h1>
                    <p className="text-muted-foreground">
                        {new Date(order.created_at).toLocaleString()} ·{' '}
                        <span className="capitalize">{order.status}</span> ·{' '}
                        Payment: <span>{order.payment_status}</span>
                    </p>
                </div>
                <p className="text-2xl font-bold">
                    {formatPrice(order.total_cents)}
                </p>
            </div>

            <ul className="space-y-4">
                {order.items.map((item) => (
                    <PurchasedItem key={item.id} item={item} />
                ))}
            </ul>

            <div className="mt-8 flex flex-wrap gap-3">
                <Button asChild>
                    <Link href={store()}>Continue shopping</Link>
                </Button>
                <Button asChild variant="secondary">
                    <Link href={index()}>All my orders</Link>
                </Button>
            </div>
        </>
    );
}
