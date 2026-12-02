import { Head, Link, router } from '@inertiajs/react';
import { PackageX } from 'lucide-react';
import { toast } from 'sonner';
import { CoverImage } from '@/components/marketplace/cover-image';
import { Price } from '@/components/marketplace/price';
import { SellerOfferCard } from '@/components/marketplace/seller-offer-card';
import {
    EmptyState,
    ErrorMessage,
    LoadingIndicator,
} from '@/components/marketplace/states';
import { Button } from '@/components/ui/button';
import { useApi } from '@/hooks/use-api';
import { cart as cartStore, useCart } from '@/lib/cart';
import { cart as cartRoute, store } from '@/routes';
import type { Offer } from '@/types/marketplace';
import type { ProductDetail } from '@/types/marketplace';

export default function Product({ slug }: { slug: string }) {
    const { data, error, loading, reload } = useApi<{ data: ProductDetail }>(
        `/api/products/${encodeURIComponent(slug)}`,
    );
    const { items } = useCart();

    if (error?.status === 404) {
        return (
            <>
                <Head title="Game not found" />
                <EmptyState
                    icon={<PackageX className="size-10" />}
                    title="Game not found"
                    description="This product doesn't exist or is no longer listed."
                    action={
                        <Button asChild>
                            <Link href={store()}>Browse the store</Link>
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
        return <LoadingIndicator label="Loading game…" />;
    }

    const product = data.data;
    const inStock = product.offers.filter((offer) => offer.in_stock);
    const bestOfferId = inStock[0]?.id; // API returns in-stock offers cheapest first
    const quantityInCart = (offer: Offer) =>
        items.find((item) => item.offer_id === offer.id)?.quantity ?? 0;

    const add = (offer: Offer) => {
        cartStore.add(offer.id);
        toast.success(`${product.name} added to your cart`, {
            action: {
                label: 'View cart',
                onClick: () => router.visit(cartRoute()),
            },
        });
    };

    const buyNow = (offer: Offer) => {
        toast.dismiss();
        if (quantityInCart(offer) === 0) {
            cartStore.add(offer.id);
        }

        router.visit(cartRoute());
    };

    return (
        <>
            <Head title={`${product.name} (${product.platform})`} />

            <nav
                aria-label="Breadcrumb"
                className="mb-4 text-sm text-muted-foreground"
            >
                <Link href={store()} className="hover:text-white">
                    Store
                </Link>{' '}
                / <span className="text-foreground">{product.name}</span>
            </nav>

            <div className="grid gap-8 md:grid-cols-[280px_minmax(0,1fr)] lg:grid-cols-[340px_minmax(0,1fr)]">
                <CoverImage
                    src={product.cover_image_url}
                    alt={`${product.name} cover`}
                    className="aspect-[3/4] w-full max-w-xs rounded-xl md:max-w-none"
                />

                <div className="space-y-8">
                    <div className="space-y-4">
                        <h1 className="text-3xl font-bold sm:text-4xl">
                            {product.name}
                        </h1>
                        <ul className="flex flex-wrap gap-2 text-sm">
                            {[
                                product.platform,
                                product.region,
                                product.genre,
                                product.release_date
                                    ? `Released ${new Date(product.release_date).getFullYear()}`
                                    : null,
                            ]
                                .filter(Boolean)
                                .map((tag) => (
                                    <li
                                        key={tag}
                                        className="rounded-full bg-secondary px-3 py-1"
                                    >
                                        {tag}
                                    </li>
                                ))}
                        </ul>
                        <p className="max-w-3xl leading-relaxed text-white/85">
                            {product.description}
                        </p>
                        {inStock[0] && (
                            <p className="text-muted-foreground">
                                Best price{' '}
                                <Price
                                    cents={inStock[0].price_cents}
                                    originalCents={
                                        inStock[0].original_price_cents
                                    }
                                    className="text-2xl text-foreground"
                                />
                            </p>
                        )}
                    </div>

                    <section
                        aria-labelledby="offers-heading"
                        className="space-y-4"
                    >
                        <h2 id="offers-heading" className="text-xl font-bold">
                            Compare offers ({product.offers.length})
                        </h2>
                        {inStock.length === 0 && (
                            <p className="rounded-lg bg-destructive/10 p-4 text-sm">
                                All sellers are currently sold out of this game.
                            </p>
                        )}
                        <ul className="space-y-3">
                            {product.offers.map((offer) => (
                                <SellerOfferCard
                                    key={offer.id}
                                    offer={offer}
                                    isBestPrice={
                                        offer.id === bestOfferId &&
                                        inStock.length > 1
                                    }
                                    inCartQuantity={quantityInCart(offer)}
                                    onAdd={() => add(offer)}
                                    onBuyNow={() => buyNow(offer)}
                                />
                            ))}
                        </ul>
                    </section>
                </div>
            </div>
        </>
    );
}
