export class ApiError extends Error {
    constructor(
        message: string,
        public status: number,
        public data: unknown = null,
    ) {
        super(message);
    }
}

/** Laravel stores the CSRF token in the XSRF-TOKEN cookie; echo it back in a header. */
function xsrfToken(): string | undefined {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : undefined;
}

type Options = {
    method?: 'GET' | 'POST';
    body?: unknown;
    signal?: AbortSignal;
};

export async function api<T>(url: string, options: Options = {}): Promise<T> {
    const headers: Record<string, string> = { Accept: 'application/json' };
    const token = xsrfToken();

    if (options.body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    if (token) {
        headers['X-XSRF-TOKEN'] = token;
    }

    const response = await fetch(url, {
        method: options.method ?? 'GET',
        headers,
        body:
            options.body === undefined
                ? undefined
                : JSON.stringify(options.body),
        credentials: 'same-origin',
        signal: options.signal,
    });

    const data: unknown = await response.json().catch(() => null);

    if (!response.ok) {
        const message =
            typeof data === 'object' &&
            data !== null &&
            'message' in data &&
            typeof data.message === 'string'
                ? data.message
                : `Request failed (${response.status})`;

        throw new ApiError(message, response.status, data);
    }

    return data as T;
}
