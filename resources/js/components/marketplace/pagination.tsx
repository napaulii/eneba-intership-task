import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';

export function Pagination({
    page,
    lastPage,
    onPage,
}: {
    page: number;
    lastPage: number;
    onPage: (page: number) => void;
}) {
    if (lastPage <= 1) {
        return null;
    }

    const start = Math.max(1, Math.min(page - 2, lastPage - 4));
    const pages = Array.from(
        { length: Math.min(5, lastPage) },
        (_, i) => start + i,
    );

    return (
        <nav
            aria-label="Pagination"
            className="mt-8 flex items-center justify-center gap-2"
        >
            <Button
                variant="secondary"
                size="icon"
                aria-label="Previous page"
                disabled={page <= 1}
                onClick={() => onPage(page - 1)}
            >
                <ChevronLeft />
            </Button>
            {pages.map((p) => (
                <Button
                    key={p}
                    variant={p === page ? 'default' : 'secondary'}
                    size="icon"
                    aria-current={p === page ? 'page' : undefined}
                    onClick={() => onPage(p)}
                >
                    {p}
                </Button>
            ))}
            <Button
                variant="secondary"
                size="icon"
                aria-label="Next page"
                disabled={page >= lastPage}
                onClick={() => onPage(page + 1)}
            >
                <ChevronRight />
            </Button>
        </nav>
    );
}
