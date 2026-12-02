import { Link, router, usePage } from '@inertiajs/react';
import {
    Gamepad2,
    LogOut,
    Package,
    Settings,
    ShoppingCart,
    User,
} from 'lucide-react';
import { GlobalSearch } from '@/components/marketplace/global-search';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useCart } from '@/lib/cart';
import { cart, home, login, logout, register, store } from '@/routes';
import { index as orders } from '@/routes/orders';
import { edit } from '@/routes/profile';
import type { User as UserType } from '@/types';

export function SiteHeader() {
    const { auth } = usePage<{ auth: { user: UserType | null } }>().props;
    const { count } = useCart();

    return (
        <header className="z-40 border-b border-border bg-header md:sticky md:top-0">
            <div className="mx-auto flex max-w-[1280px] flex-wrap items-center gap-x-6 gap-y-3 px-4 py-3">
                <Link
                    href={home()}
                    className="flex items-center gap-2 text-2xl font-bold tracking-tight text-primary"
                >
                    <Gamepad2 className="size-8" />
                    PixelKeys
                </Link>

                <div className="order-3 w-full md:order-none md:max-w-2xl md:flex-1">
                    <GlobalSearch />
                </div>

                <nav
                    aria-label="Main"
                    className="ml-auto flex items-center gap-1 sm:gap-2"
                >
                    <Button
                        asChild
                        variant="ghost"
                        className="hidden sm:inline-flex"
                    >
                        <Link href={store()}>Store</Link>
                    </Button>

                    <Button asChild variant="ghost" className="relative">
                        <Link href={cart()} aria-label={`Cart, ${count} items`}>
                            <ShoppingCart className="size-5" />
                            <span className="hidden sm:inline">Cart</span>
                            {count > 0 && (
                                <span className="absolute -top-1 -right-1 flex size-5 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-foreground">
                                    {count}
                                </span>
                            )}
                        </Link>
                    </Button>

                    {auth.user ? (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button variant="secondary" className="gap-2">
                                    <User />
                                    <span className="hidden max-w-28 truncate sm:inline">
                                        {auth.user.name}
                                    </span>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-56">
                                <DropdownMenuLabel className="font-normal">
                                    <span className="block truncate font-bold">
                                        {auth.user.name}
                                    </span>
                                    <span className="block truncate text-xs text-muted-foreground">
                                        {auth.user.email}
                                    </span>
                                </DropdownMenuLabel>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem asChild>
                                    <Link
                                        href={orders()}
                                        className="cursor-pointer"
                                    >
                                        <Package className="mr-2" />
                                        My orders
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem asChild>
                                    <Link
                                        href={edit()}
                                        className="cursor-pointer"
                                    >
                                        <Settings className="mr-2" />
                                        Settings
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem asChild>
                                    <Link
                                        href={logout()}
                                        as="button"
                                        className="w-full cursor-pointer"
                                        data-test="logout-button"
                                        onClick={() => router.flushAll()}
                                    >
                                        <LogOut className="mr-2" />
                                        Log out
                                    </Link>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    ) : (
                        <>
                            <Button asChild variant="ghost">
                                <Link href={login()}>Log in</Link>
                            </Button>
                            <Button asChild className="font-bold">
                                <Link href={register()}>Sign up</Link>
                            </Button>
                        </>
                    )}
                </nav>
            </div>
        </header>
    );
}
