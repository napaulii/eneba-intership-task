import { useState } from 'react';
import { cn } from '@/lib/utils';

/** Game cover with a graceful fallback (gradient + initials) if the image fails to load. */
export function CoverImage({
    src,
    alt,
    className,
}: {
    src: string | null;
    alt: string;
    className?: string;
}) {
    const [failedSrc, setFailedSrc] = useState<string | null>(null);

    if (!src || failedSrc === src) {
        const initials = alt
            .split(/\s+/)
            .slice(0, 2)
            .map((word) => word[0])
            .join('')
            .toUpperCase();

        return (
            <div
                role="img"
                aria-label={alt}
                className={cn(
                    'flex items-center justify-center bg-gradient-to-br from-[#6b3fd4] to-[#1d0e45] text-3xl font-bold text-white/80',
                    className,
                )}
            >
                {initials}
            </div>
        );
    }

    return (
        <img
            src={src}
            alt={alt}
            loading="lazy"
            onError={() => setFailedSrc(src)}
            className={cn('object-cover', className)}
        />
    );
}
