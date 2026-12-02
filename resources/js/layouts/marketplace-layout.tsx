import type { ReactNode } from 'react';
import { SiteFooter } from '@/components/marketplace/site-footer';
import { SiteHeader } from '@/components/marketplace/site-header';

/** Shared shell for every storefront page: header (nav + global search), content, footer. */
export default function MarketplaceLayout({
    children,
}: {
    children: ReactNode;
}) {
    return (
        <div className="flex min-h-svh flex-col bg-background text-foreground">
            <SiteHeader />
            <main className="mx-auto w-full max-w-[1280px] flex-1 px-4 py-6">
                {children}
            </main>
            <SiteFooter />
        </div>
    );
}
