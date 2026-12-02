import { Link } from '@inertiajs/react';
import { CoverImage } from '@/components/marketplace/cover-image';
import { Button } from '@/components/ui/button';
import type { HomeBlock } from '@/types/marketplace';

/** Large promotional banner. All text, link and image come from the API (homepage_blocks). */
export function HeroBanner({ block }: { block: HomeBlock }) {
    const payload = block.payload ?? {};

    return (
        <section
            aria-label={block.title ?? 'Promotion'}
            className="relative isolate overflow-hidden rounded-2xl bg-header"
        >
            <CoverImage
                src={payload.image_url ?? null}
                alt=""
                className="absolute inset-0 -z-20 h-full w-full"
            />
            <div className="absolute inset-0 -z-10 bg-gradient-to-r from-[#1d0e45] via-[#1d0e45]/85 to-transparent" />
            <div className="flex min-h-72 max-w-2xl flex-col items-start justify-center gap-4 p-8 sm:p-12 lg:min-h-96">
                {payload.badge && (
                    <span className="rounded-full bg-primary px-3 py-1 text-xs font-bold tracking-wide text-primary-foreground uppercase">
                        {payload.badge}
                    </span>
                )}
                <h1 className="text-4xl leading-tight font-bold sm:text-5xl">
                    {block.title}
                </h1>
                {block.subtitle && (
                    <p className="text-lg text-white/85">{block.subtitle}</p>
                )}
                {payload.cta_label && payload.cta_url && (
                    <Button asChild size="lg" className="mt-2 px-8 font-bold">
                        <Link href={payload.cta_url}>{payload.cta_label}</Link>
                    </Button>
                )}
            </div>
        </section>
    );
}
