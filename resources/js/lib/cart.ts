import { useSyncExternalStore } from 'react';

/**
 * The shopping cart lives in localStorage and stores only offer ids + quantities.
 * Prices and availability are always fetched from the server (/api/cart/validate).
 */
export type CartItem = { offer_id: number; quantity: number };

export const MAX_QUANTITY = 5;

const STORAGE_KEY = 'pixelkeys_cart_v1';
const EMPTY: CartItem[] = [];

function load(): CartItem[] {
    try {
        const parsed: unknown = JSON.parse(
            localStorage.getItem(STORAGE_KEY) ?? '[]',
        );

        if (!Array.isArray(parsed)) {
            return EMPTY;
        }

        return parsed.filter(
            (item): item is CartItem =>
                typeof item?.offer_id === 'number' &&
                typeof item?.quantity === 'number' &&
                item.quantity > 0,
        );
    } catch {
        return EMPTY;
    }
}

let items: CartItem[] = load();
const listeners = new Set<() => void>();

function commit(next: CartItem[]): void {
    items = next;

    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
    } catch {
        // Storage can be blocked (private mode); the in-memory cart still works.
    }

    listeners.forEach((listener) => listener());
}

// Keep several open tabs in sync.
window.addEventListener('storage', (event) => {
    if (event.key === STORAGE_KEY) {
        items = load();
        listeners.forEach((listener) => listener());
    }
});

const clamp = (quantity: number) =>
    Math.min(MAX_QUANTITY, Math.max(1, Math.floor(quantity)));

export const cart = {
    add(offerId: number, quantity = 1): void {
        const existing = items.find((item) => item.offer_id === offerId);

        commit(
            existing
                ? items.map((item) =>
                      item.offer_id === offerId
                          ? {
                                ...item,
                                quantity: clamp(item.quantity + quantity),
                            }
                          : item,
                  )
                : [...items, { offer_id: offerId, quantity: clamp(quantity) }],
        );
    },
    setQuantity(offerId: number, quantity: number): void {
        commit(
            items.map((item) =>
                item.offer_id === offerId
                    ? { ...item, quantity: clamp(quantity) }
                    : item,
            ),
        );
    },
    remove(offerId: number): void {
        commit(items.filter((item) => item.offer_id !== offerId));
    },
    clear(): void {
        commit([]);
    },
};

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

export function useCart(): { items: CartItem[]; count: number } {
    const current = useSyncExternalStore(
        subscribe,
        () => items,
        () => EMPTY,
    );

    return {
        items: current,
        count: current.reduce((sum, item) => sum + item.quantity, 0),
    };
}
