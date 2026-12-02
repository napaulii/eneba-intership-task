import { formatPrice } from '@/lib/money';
import { cn } from '@/lib/utils';

export function DiscountBadge({ percent }: { percent: number }) {
    return (
        <span className="rounded bg-success px-1.5 py-0.5 text-xs font-bold text-[#0d2e1c]">
            -{percent}%
        </span>
    );
}

export function Price({
    cents,
    originalCents,
    className,
}: {
    cents: number;
    originalCents?: number | null;
    className?: string;
}) {
    return (
        <span className={cn('inline-flex items-baseline gap-2', className)}>
            <span className="font-bold">{formatPrice(cents)}</span>
            {originalCents != null && originalCents > cents && (
                <span className="text-sm text-muted-foreground line-through">
                    {formatPrice(originalCents)}
                </span>
            )}
        </span>
    );
}
