<?php

/*
 * Behind a load balancer (Render, etc.) HTTPS is terminated before PHP runs, so Laravel must
 * trust the proxy's X-Forwarded-* headers to build correct https:// URLs and detect secure
 * requests. Laravel's TrustProxies middleware reads this value.
 *
 * TRUSTED_PROXIES="*"                  trust every proxy (fine when the app is only reachable
 *                                      through the platform's load balancer, as on Render)
 * TRUSTED_PROXIES="10.0.0.1,10.0.0.2"  trust only these IPs
 * (unset)                              trust no proxy (local development)
 */
$proxies = (string) env('TRUSTED_PROXIES', '');

return [
    'proxies' => $proxies === '*'
        ? '*'
        : ($proxies !== '' ? array_map('trim', explode(',', $proxies)) : null),
];
