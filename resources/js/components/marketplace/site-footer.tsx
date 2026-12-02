import { Link } from '@inertiajs/react';
import { Gamepad2 } from 'lucide-react';
import { cart, home, store } from '@/routes';
import { index as orders } from '@/routes/orders';

export function SiteFooter() {
    return (
        <footer className="mt-12 border-t border-border bg-header">
            <div className="mx-auto grid max-w-[1280px] gap-8 px-4 py-10 md:grid-cols-3">
                <div className="space-y-3">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 text-xl font-bold text-primary"
                    >
                        <Gamepad2 className="size-6" />
                        PixelKeys
                    </Link>
                    <p className="text-sm text-muted-foreground">
                        A demo digital game marketplace. Compare seller offers
                        and get instant (fictional) activation keys.
                    </p>
                </div>
                <nav aria-label="Footer" className="space-y-2 text-sm">
                    <h2 className="font-bold">Marketplace</h2>
                    <ul className="space-y-2 text-muted-foreground">
                        <li>
                            <Link href={store()} className="hover:text-white">
                                Browse store
                            </Link>
                        </li>
                        <li>
                            <Link href={cart()} className="hover:text-white">
                                Shopping cart
                            </Link>
                        </li>
                        <li>
                            <Link href={orders()} className="hover:text-white">
                                Order history
                            </Link>
                        </li>
                    </ul>
                </nav>
                <p className="text-sm text-muted-foreground">
                    This is a portfolio project inspired by eneba.com and is not
                    affiliated with it. No real payments are processed and all
                    activation keys are fictional. Cover art belongs to its
                    respective owners.
                </p>
            </div>
        </footer>
    );
}
