import { Head, Link } from '@inertiajs/react';
import { PackageOpen } from 'lucide-react';
import { CoverImage } from '@/components/marketplace/cover-image';
import {
    EmptyState,
    ErrorMessage,
    LoadingIndicator,
} from '@/components/marketplace/states';
import { Button } from '@/components/ui/button';
import { useApi } from '@/hooks/use-api';
import { formatPrice } from '@/lib/money';
import { store } from '@/routes';
import { show } from '@/routes/orders';
import type { Order } from '@/types/marketplace';

export default function Orders() {
    const { data, error, loading, reload } = useApi<{ data: Order[] }>(
        '/api/orders',
    );

    return (
        <>
            <Head title="My orders" />
            <h1 className="mb-6 text-3xl font-bold">My orders</h1>

            {error ? (
                <ErrorMessage message={error.message} onRetry={reload} />
            ) : loading || !data ? (
                <LoadingIndicator label="Loading your orders…" />
            ) : data.data.length === 0 ? (
                <EmptyState
                    icon={<PackageOpen className="size-10" />}
                    title="No orders yet"
                    description="Your purchases and activation keys will show up here."
                    action={
                        <Button asChild>
                            <Link href={store()}>Browse the store</Link>
                        </Button>
                    }
                />
            ) : (
                <ul className="space-y-4">
                    {data.data.map((order) => (
                        <li
                            key={order.id}
                            className="flex flex-col gap-4 rounded-xl bg-card p-5 md:flex-row md:items-center"
                        >
                            <div className="min-w-0 flex-1 space-y-3">
                                <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                                    <h2 className="text-lg font-bold">
                                        Order #{order.id}
                                    </h2>
                                    <span className="rounded-full bg-success/20 px-2 py-0.5 text-xs font-bold text-success capitalize">
                                        {order.status}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        {new Date(
                                            order.created_at,
                                        ).toLocaleString()}
                                    </span>
                                </div>
                                <ul className="flex flex-wrap gap-3">
                                    {order.items.map((item) => (
                                        <li
                                            key={item.id}
                                            className="flex items-center gap-2 text-sm"
                                        >
                                            <CoverImage
                                                src={
                                                    item.product.cover_image_url
                                                }
                                                alt=""
                                                className="h-12 w-9 rounded"
                                            />
                                            <span>
                                                {item.product.name}
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.product.platform}
                                                </span>
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                            <div className="flex items-center justify-between gap-6 md:flex-col md:items-end md:justify-center">
                                <span className="text-xl font-bold">
                                    {formatPrice(order.total_cents)}
                                </span>
                                <Button asChild variant="secondary">
                                    <Link href={show({ order: order.id })}>
                                        View keys
                                    </Link>
                                </Button>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
