import { ShoppingCart, Star } from 'lucide-react';
import { DiscountBadge, Price } from '@/components/marketplace/price';
import { Button } from '@/components/ui/button';
import type { Offer } from '@/types/marketplace';

export function SellerOfferCard({
    offer,
    isBestPrice,
    inCartQuantity,
    onAdd,
    onBuyNow,
}: {
    offer: Offer;
    isBestPrice: boolean;
    inCartQuantity: number;
    onAdd: () => void;
    onBuyNow: () => void;
}) {
    return (
        <li
            className={`flex flex-col gap-4 rounded-xl border bg-card p-4 sm:flex-row sm:items-center ${
                isBestPrice ? 'border-primary' : 'border-transparent'
            }`}
        >
            <div className="flex flex-1 items-center gap-3">
                <div className="flex size-11 shrink-0 items-center justify-center rounded-full bg-secondary text-lg font-bold">
                    {offer.seller.name[0]}
                </div>
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="font-bold">{offer.seller.name}</span>
                        {isBestPrice && (
                            <span className="rounded bg-primary px-1.5 py-0.5 text-xs font-bold text-primary-foreground">
                                Best price
                            </span>
                        )}
                    </div>
                    <div className="flex items-center gap-3 text-sm text-muted-foreground">
                        <span className="inline-flex items-center gap-1">
                            <Star className="size-3.5 fill-primary text-primary" />
                            {offer.seller.rating.toFixed(1)}
                        </span>
                        <span>
                            {!offer.in_stock
                                ? 'Sold out'
                                : offer.stock <= 3
                                  ? `Only ${offer.stock} left`
                                  : 'In stock'}
                        </span>
                    </div>
                </div>
            </div>

            <div className="flex items-center justify-between gap-4 sm:justify-end">
                <div className="flex flex-col items-end gap-1">
                    {offer.discount_percent != null && (
                        <DiscountBadge percent={offer.discount_percent} />
                    )}
                    <Price
                        cents={offer.price_cents}
                        originalCents={offer.original_price_cents}
                        className="text-xl"
                    />
                </div>
                <div className="flex gap-2">
                    <Button
                        variant="secondary"
                        disabled={!offer.in_stock}
                        onClick={onAdd}
                        aria-label={`Add ${offer.seller.name} offer to cart`}
                    >
                        <ShoppingCart />
                        {inCartQuantity > 0
                            ? `In cart (${inCartQuantity})`
                            : 'Add'}
                    </Button>
                    <Button
                        disabled={!offer.in_stock}
                        onClick={onBuyNow}
                        className="font-bold"
                    >
                        Buy now
                    </Button>
                </div>
            </div>
        </li>
    );
}
