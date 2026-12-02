import { useCallback, useEffect, useState } from 'react';
import { api, ApiError } from '@/lib/api';

type Result<T> = { url: string; data?: T; error?: ApiError };

/**
 * GET a JSON endpoint. Pass `null` to skip. While a new URL loads, the previous data
 * stays available (so lists don't flash empty when a filter changes).
 */
export function useApi<T>(url: string | null) {
    const [result, setResult] = useState<Result<T> | null>(null);
    const [version, setVersion] = useState(0);

    useEffect(() => {
        if (url === null) {
            return;
        }

        const controller = new AbortController();

        api<T>(url, { signal: controller.signal })
            .then((data) => setResult({ url, data }))
            .catch((error: unknown) => {
                if (controller.signal.aborted) {
                    return;
                }

                setResult({
                    url,
                    error:
                        error instanceof ApiError
                            ? error
                            : new ApiError('Network error. Please retry.', 0),
                });
            });

        return () => controller.abort();
    }, [url, version]);

    const reload = useCallback(() => setVersion((v) => v + 1), []);
    const current = url !== null && result?.url === url ? result : null;

    return {
        data: result?.data,
        error: current?.error,
        loading: url !== null && current === null,
        reload,
    };
}
