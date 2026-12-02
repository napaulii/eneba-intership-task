import { Head } from '@inertiajs/react';
import { HeroBanner } from '@/components/marketplace/hero-banner';
import { ProductSection } from '@/components/marketplace/product-section';
import {
    ErrorMessage,
    LoadingIndicator,
} from '@/components/marketplace/states';
import { useApi } from '@/hooks/use-api';
import type { HomeBlock } from '@/types/marketplace';

/** Every section on this page (banner, best sellers, deals...) is described by /api/home. */
export default function Home() {
    const { data, error, loading, reload } = useApi<{ data: HomeBlock[] }>(
        '/api/home',
    );

    return (
        <>
            <Head title="Digital game keys at the best prices" />

            {error ? (
                <ErrorMessage message={error.message} onRetry={reload} />
            ) : loading && !data ? (
                <LoadingIndicator label="Loading the store…" />
            ) : (
                <div className="space-y-12">
                    {data?.data.map((block) =>
                        block.type === 'banner' ? (
                            <HeroBanner key={block.slug} block={block} />
                        ) : (
                            <ProductSection key={block.slug} block={block} />
                        ),
                    )}
                </div>
            )}
        </>
    );
}
