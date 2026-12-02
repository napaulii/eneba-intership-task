import { AlertTriangle } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';

export function LoadingIndicator({ label = 'Loading…' }: { label?: string }) {
    return (
        <div
            role="status"
            className="flex items-center justify-center gap-3 py-16 text-muted-foreground"
        >
            <Spinner className="size-6" />
            <span>{label}</span>
        </div>
    );
}

export function ProductGridSkeleton({ count = 8 }: { count?: number }) {
    return (
        <div
            className="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4"
            aria-hidden
        >
            {Array.from({ length: count }, (_, i) => (
                <div key={i} className="space-y-3">
                    <Skeleton className="aspect-[3/4] w-full rounded-lg bg-secondary" />
                    <Skeleton className="h-4 w-3/4 bg-secondary" />
                    <Skeleton className="h-4 w-1/3 bg-secondary" />
                </div>
            ))}
        </div>
    );
}

export function EmptyState({
    icon,
    title,
    description,
    action,
}: {
    icon?: ReactNode;
    title: string;
    description?: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed border-border px-6 py-16 text-center">
            {icon && <div className="text-muted-foreground">{icon}</div>}
            <h2 className="text-xl font-bold">{title}</h2>
            {description && (
                <p className="max-w-md text-muted-foreground">{description}</p>
            )}
            {action}
        </div>
    );
}

export function ErrorMessage({
    message,
    onRetry,
}: {
    message: string;
    onRetry?: () => void;
}) {
    return (
        <div
            role="alert"
            className="flex flex-col items-center gap-3 rounded-xl border border-destructive/60 bg-destructive/10 px-6 py-10 text-center"
        >
            <AlertTriangle className="size-8 text-destructive" />
            <p className="font-medium">{message}</p>
            {onRetry && (
                <Button variant="secondary" onClick={onRetry}>
                    Try again
                </Button>
            )}
        </div>
    );
}
