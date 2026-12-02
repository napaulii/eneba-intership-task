import { Link } from '@inertiajs/react';
import { CoverImage } from '@/components/marketplace/cover-image';
import { DiscountBadge, Price } from '@/components/marketplace/price';
import { show } from '@/routes/product';
import type { ProductCard as ProductCardData } from '@/types/marketplace';

export function ProductCard({ product }: { product: ProductCardData }) {
    return (
        <Link
            href={show(product.slug)}
            className="group flex h-full flex-col overflow-hidden rounded-lg border border-transparent bg-card transition-colors hover:border-primary focus-visible:border-primary focus-visible:outline-none"
        >
            <div className="relative">
                <CoverImage
                    src={product.cover_image_url}
                    alt={product.name}
                    className="aspect-[3/4] w-full"
                />
                <span className="absolute bottom-2 left-2 rounded bg-header/90 px-2 py-0.5 text-xs font-medium">
                    {product.platform}
                </span>
                {product.discount_percent != null && (
                    <span className="absolute top-2 right-2">
                        <DiscountBadge percent={product.discount_percent} />
                    </span>
                )}
            </div>
            <div className="flex flex-1 flex-col gap-1 p-3">
                <h3 className="line-clamp-2 min-h-10 text-sm leading-5 font-medium">
                    {product.name}
                </h3>
                <p className="text-xs text-muted-foreground">
                    {product.region} · {product.offers_count}{' '}
                    {product.offers_count === 1 ? 'offer' : 'offers'}
                </p>
                <div className="mt-auto pt-2">
                    {product.price_cents != null ? (
                        <>
                            <span className="block text-xs text-muted-foreground">
                                From
                            </span>
                            <Price
                                cents={product.price_cents}
                                originalCents={product.original_price_cents}
                                className="text-lg"
                            />
                        </>
                    ) : (
                        <span className="text-sm text-muted-foreground">
                            Out of stock
                        </span>
                    )}
                </div>
            </div>
        </Link>
    );
}
