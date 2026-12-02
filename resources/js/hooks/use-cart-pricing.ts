import { useEffect, useState } from 'react';
import { api, ApiError } from '@/lib/api';
import type { CartItem } from '@/lib/cart';
import type { CartPricing } from '@/types/marketplace';

type Pricing = { for: CartItem[]; data?: CartPricing; error?: ApiError };

/** Ask the server for real prices/availability of what is in the (localStorage) cart. */
export function useCartPricing(items: CartItem[]) {
    const [pricing, setPricing] = useState<Pricing | null>(null);
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        if (items.length === 0) {
            return;
        }

        const controller = new AbortController();

        api<CartPricing>('/api/cart/validate', {
            method: 'POST',
            body: { items },
            signal: controller.signal,
        })
            .then((data) => setPricing({ for: items, data }))
            .catch((error: unknown) => {
                if (!controller.signal.aborted) {
                    setPricing({
                        for: items,
                        error:
                            error instanceof ApiError
                                ? error
                                : new ApiError(
                                      'Network error. Please retry.',
                                      0,
                                  ),
                    });
                }
            });

        return () => controller.abort();
    }, [items, retry]);

    return {
        data: pricing?.data,
        error: pricing?.for === items ? pricing.error : undefined,
        loading: items.length > 0 && pricing?.for !== items,
        retry: () => setRetry((n) => n + 1),
    };
}
