# AI Development Log

Development log for the Eneba Software Engineer Internship assignment, built with Claude Code
(Claude Sonnet 5.5). This file summarizes significant prompts, decisions, errors and fixes.
It is **not** the full transcript; see "Full conversation transcript" at the bottom.

## Session 1 — 2026-12-02

### Prompt

The user supplied the full assignment brief (marketplace inspired by eneba.com: store, homepage
driven by backend content, search with typo tolerance, product page with multi-seller offers,
cart/checkout with fictional keys, authentication, Eneba-style UI) and asked to start with
Phase 1 (inspect/verify) and Phase 2 (database), working autonomously.

### Phase 1 — Inspection findings

- Laravel 13.45, PHP 8.4.28, Node 24, React 19 + Inertia 3, Vite+ (`vp`), Tailwind 4, Fortify (registration only), Pest.
- Existing tests: 25 pass / 2 skipped. Production build (`npm run build`) succeeds. App serves on :8000.
- DB is SQLite (`DB_CONNECTION=sqlite`); PostgreSQL is **not** connected yet. `pdo_pgsql` is installed locally.
- `.env` is gitignored. No `routes/api.php` exists.
- Deployment risks noted:
    - Wayfinder output (`resources/js/actions|routes|wayfinder`) is gitignored, so it must be generated in the Docker build.
    - Render terminates TLS at a proxy, so trusted proxies must be configured for correct HTTPS URLs.
    - Neon needs `sslmode=require`; migrations must run on container start.
    - Fortify `home` is `/dashboard`; it should point at the store/home.

### Phase 2 — Database decisions

| Decision                                                                          | Reason                                                                            |
| --------------------------------------------------------------------------------- | --------------------------------------------------------------------------------- |
| Prices as unsigned integer cents; `original_price_cents` on offers                | No float rounding bugs; discounts/"deals" are derived from real data              |
| Platform/Region/statuses as PHP backed enums stored in string columns             | Simple, portable across SQLite and Postgres, validated in app code                |
| `offers` unique on (`product_id`, `seller_id`)                                    | One offer per seller per product                                                  |
| `order_items.digital_key_id` UNIQUE + `restrictOnDelete`                          | DB-level guarantee a key is never sold twice; purchase history cannot be orphaned |
| `digital_keys.key` hidden on the model; unique                                    | Keys must never be serialized unless explicitly selected for the owner            |
| `homepage_blocks` (type, payload JSON, position) + `homepage_block_product` pivot | Banner and sections are backend-driven and curated; no hardcoded frontend content |
| Cover art via Steam CDN URLs, frontend fallback planned                           | Publicly reachable; every URL checked to return HTTP 200; demo only               |

Created: 7 migrations, 7 models (+ `User::orders()`), 5 enums, `MarketplaceSeeder`, `HomepageSeeder`, updated `DatabaseSeeder`.

### Verification

- `php artisan migrate` + `db:seed` ran without errors; re-running the seeder is idempotent (counts unchanged).
- Seeded: 23 products, 4 fictional sellers, 69 offers, 376 fictional keys (3–8 per offer), 4 homepage blocks (1 banner + 3 lists), 1 demo user.
- No offer has `original_price_cents <= price_cents`.
- Existing test suite still passes (25 passed, 2 skipped).
- Not yet verified: migrations on PostgreSQL (planned before deployment).

### Errors / fixes

- BSD `sed` on macOS rejected a GNU-style in-place edit; replaced with a normal file edit.
- First draft of `DatabaseSeeder` did not call the new seeders and was not idempotent; rewritten using `firstOrCreate` and `$this->call()`.
- Used additive `migrate`/`db:seed` rather than `migrate:fresh` to avoid destroying local data.

### Prompt (Phase 3)

"Start Phase 3" — backend API: catalog, search/filter/sort, product detail with offers, homepage content, cart pricing, checkout and orders.

### Phase 3 — Backend decisions

| Decision                                                                                                                                                                                                                      | Reason                                                                                                                                  |
| ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| JSON routes in `routes/api.php`, mounted under `/api` with the **web** middleware group (`bootstrap/app.php`)                                                                                                                 | Same session cookie + CSRF protection as Fortify login; no extra token system needed. Verified: a POST without a CSRF token returns 419 |
| Catalog lists only products with at least one **in-stock** offer; "in stock" = an offer with an unsold key (`Offer::unsoldKeys()` is the single definition)                                                                   | Customers never see items they can't buy; avoids NULL-price sorting differences between SQLite and Postgres                             |
| Search = SQL `LIKE` (all words, case-insensitive, wildcards escaped) with a Levenshtein typo fallback in PHP (`ProductSearch`)                                                                                                | No Elasticsearch; same behaviour on SQLite and Postgres; tolerance grows with word length (<=3 letters exact, <=6 one typo, else two)   |
| Relevance order is computed in PHP over matching ids, then paged (`ProductCatalog::paginateByRelevance`)                                                                                                                      | PHPStan rejected building a raw SQL `CASE`; this avoids raw SQL entirely and the matching set is small                                  |
| Filters: repeated or comma-separated `platform`/`region`, `min_price`/`max_price` in euros converted to cents, validated by a FormRequest                                                                                     | Predictable validation errors (422 JSON)                                                                                                |
| `CartPricer` is the only place prices/stock are computed; client sends only `offer_id` + `quantity`                                                                                                                           | "Never trust frontend prices"; cart validation and checkout share the same logic                                                        |
| `CheckoutService::placeOrder` runs in one DB transaction: re-price, optional `expected_total_cents` check (409 `price_changed`), lock unsold keys (`lockForUpdate`), claim each with a conditional UPDATE, insert order items | Atomic; two buyers cannot get the same key; DB UNIQUE on `order_items.digital_key_id` is the final backstop                             |
| Payment is simulated (`payment_method` card/paypal, always succeeds); no card data collected                                                                                                                                  | Assignment: no real payment processing                                                                                                  |
| `OrderPolicy::view` (403 for other users); activation keys appear only in `GET /api/orders/{id}` and the checkout response, never in the list or product endpoints                                                            | Prevent key leakage                                                                                                                     |

Endpoints: `GET /api/home`, `/api/filters`, `/api/products`, `/api/products/{slug}`; `POST /api/cart/validate`; authenticated: `POST /api/checkout`, `GET /api/orders`, `GET /api/orders/{id}`.

### Verification (Phase 3)

- 24 new Pest feature tests (catalog, search, typos, filters, sorting, pagination, validation, homepage, product page key-leak check, cart pricing, checkout success, duplicate-key prevention, rollback on partial failure, price-change warning, authorization). Suite: 51 tests, 49 pass, 2 skipped (pre-existing).
- Manual curl checks against the seeded local DB: typo query `cyberpnk` finds Cyberpunk 2077; `baldurs gate` finds Baldur's Gate 3; Xbox + max price filter + sort works.
- `phpstan` (level 7) and `pint` pass.
- Not yet verified: concurrent checkout on real PostgreSQL (row locks are a no-op on SQLite); will be checked with a Postgres run before deployment.

### Errors / fixes (Phase 3)

- Price filter bug found by curl: `max_price` was rejected whenever `min_price` was absent because of an unconditional `gte:min_price` rule. Fixed with `Rule::when(filled('min_price'), ...)`.
- PHPStan reported 89 errors on the new code (missing generics, array types, scope calls from untyped closures, enum-cast properties). Fixed at the source with PHPDoc generics, typed returns, and `Offer::unsoldKeys()/inStockConstraint()` helpers; no ignore comments or baseline.
- A weak test that only asserted the route had the `web` middleware was deleted (it did not prove CSRF enforcement); CSRF was verified manually instead.

### Prompt (Phase 4)

"Start Phase 4" — storefront frontend: shared layout and navigation, homepage, catalog, product page, global search, cart.

### Phase 4 — Frontend decisions

| Decision                                                                                                                                                                   | Reason                                                                                                                                                                   |
| -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| App branded **PixelKeys** (own name/logo), Eneba-_inspired_ palette: deep purple surfaces, yellow primary, light-purple text, Roboto font                                  | Resembles the reference without copying its brand/assets; `APP_NAME` updated in `.env.example`                                                                           |
| Re-pointed the starter kit's shadcn CSS variables (`resources/css/app.css`) to the marketplace palette instead of restyling each component                                 | Existing auth, settings and UI components (buttons, inputs, checkboxes, dropdowns) pick up the theme automatically, so every page is consistent including login/register |
| Storefront pages live in `resources/js/pages/shop/*` and get `MarketplaceLayout` (header + global search + footer) via the layout resolver in `app.tsx`                    | One place decides the shell; auth/settings pages keep their own layouts                                                                                                  |
| Pages are thin Inertia shells that fetch JSON from `/api/*` with a small `useApi` hook                                                                                     | Matches the REST architecture; keeps the previous list while a new filter loads                                                                                          |
| Store state lives in the URL (`/store?q=&platform=Steam,Xbox&min_price=&sort=&page=`) and filters navigate with Inertia `router.get(..., {preserveState, preserveScroll})` | Shareable/bookmarkable links; browser back/forward just work; the global search box and filters read the same source                                                     |
| Cart in `localStorage` (`lib/cart.ts`, `useSyncExternalStore`), storing only `{offer_id, quantity}`                                                                        | Assignment allows localStorage; prices/stock always come from `POST /api/cart/validate` so the browser can't set a price                                                 |
| API client reads Laravel's `XSRF-TOKEN` cookie and sends `X-XSRF-TOKEN`                                                                                                    | Keeps CSRF protection on for POSTs                                                                                                                                       |
| Cover images have a gradient/initials fallback if the CDN image fails                                                                                                      | Required "fallback images"                                                                                                                                               |

Built: header with global search (debounced suggestions, keyboard navigation, "see all results"), cart badge, account menu; footer; `ProductCard`, `ProductGrid`, `ProductSection` (horizontal scroller), `HeroBanner`, `SellerOfferCard`, `FilterSidebar`, `Pagination`, loading/empty/error states; pages `shop/home`, `shop/store`, `shop/product`, `shop/cart`; removed the starter `welcome` page. Login/register/sidebar now show the PixelKeys logo.

### Verification (Phase 4)

- `npm run check` (lint + format, deny-warnings), `tsc --noEmit`, `npm run build`, PHP tests (51; 49 pass, 2 skipped), PHPStan and Pint all pass.
- Checked in the browser pane against the seeded DB: homepage sections render from the API; store filters/sort via URL; typo search `cyberpnk` shows Cyberpunk 2077 in the dropdown; clicking it opens the product page with 3 compared offers and a "Best price" badge; Add/Buy now fill the cart; cart totals match (2 x 17.84 + 18.54 = 54.22); quantity stepper and Remove work; empty cart, unknown product (404), no search results and invalid filter (422) each show a proper state; login page is themed; mobile layout checked on store and homepage.
- Only console errors seen were the intentional 404 and 422 from the edge-case checks.
- Not done yet: checkout, order confirmation, order history (Phase 5). The cart's "Proceed to checkout" and the header's "My orders" link point at `/checkout` and `/orders`, which do not exist until Phase 5.

### Errors / fixes (Phase 4)

- Screenshots in the browser pane sometimes showed the previous frame (the page had already updated); verified state through the DOM/localStorage instead of trusting a single screenshot.
- Dev server note: `VITE_APP_NAME` is read when Vite starts, so the running dev server still shows the old title until restarted.
- Small polish after testing: dismiss the "added to cart" toast on Buy now, clear the search box after choosing a suggestion, rebrand auth/sidebar logos.

### Prompt (Phase 5)

"Start Phase 5" — complete purchase flow: authentication integration, checkout, simulated payment, key delivery, order confirmation and order history.

### Phase 5 — Decisions

| Decision                                                                                                                                                                                                 | Reason                                                                                                                     |
| -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| `/checkout`, `/orders`, `/orders/{id}` sit behind Laravel's `auth` middleware; guests are redirected to login and then returned to the page they wanted (Laravel "intended" URL), also after registering | Required protection with no custom auth code; the cart survives because it is in localStorage                              |
| Fortify `home` changed from `/dashboard` to `/`; `/dashboard` now redirects to the order history; the starter dashboard page was removed; auth tests updated accordingly                                 | The starter dashboard had no purpose in a storefront                                                                       |
| Settings pages moved from the sidebar layout to the storefront layout                                                                                                                                    | One consistent look and navigation across the app                                                                          |
| Simulated payment has only a payment-method choice (card / PayPal), **no card fields**                                                                                                                   | Collecting card-like input in a fake form would be misleading and unnecessary; UI states clearly that nothing is processed |
| Checkout sends only `items`, `payment_method` and `expected_total_cents`; on 409 (price changed) or 422 (unavailable) the page re-validates and shows the new prices                                     | Server stays the source of truth while the customer gets a clear message                                                   |
| After a successful payment the cart is cleared immediately and the page shows a short "opening your order" state                                                                                         | Prevents accidental double-purchase and avoids flashing an empty-cart screen                                               |
| Confirmation and history are the same data source: `GET /api/orders/{id}` (keys, owner only) and `GET /api/orders` (no keys). A `?placed=1` query shows the success banner                               | No duplicated logic; keys are fetched fresh, never stored in the browser                                                   |
| Shared `useCartPricing` hook used by cart and checkout                                                                                                                                                   | One implementation of price/stock validation on the client                                                                 |

Built: `shop/checkout`, `shop/order` (confirmation + key copy buttons), `shop/orders` (history); header and footer link to order history.

### Verification (Phase 5)

- New Pest tests (`PurchasePagesTest`, updated auth/dashboard tests): guests redirected for customer pages, pages render for logged-in users, public pages open to guests, intended-URL redirect after login and after registration. Full suite: 61 tests, 59 pass, 2 skipped (pre-existing). PHPStan, Pint, `npm run check`, `tsc` and the production build pass.
- Real browser end-to-end run on a **separate throwaway SQLite database** (second server on 127.0.0.1:8001) so the dev database stayed untouched (verified: 0 orders, 0 sold keys there):
    1. Guest added Elden Ring (GameStash, EUR 32.59) via Buy now -> cart -> Proceed to checkout -> redirected to login.
    2. Registered a new test account -> returned to `/checkout` automatically.
    3. Paid -> redirected to `/orders/1?placed=1` showing the success banner and one activation key with a copy button; cart emptied.
    4. DB check: 1 order (paid/completed, EUR 32.59), 1 order item, that key `sold` with `sold_at` set, 375 keys still available.
    5. Order history lists the order; `/api/orders/1` = 200 for the owner, 403 for another user's order, 404 for a missing one; the UI shows "Order not available".
    6. Price-change test: changed an offer price in the DB after the checkout page loaded, then paid -> server refused (409), page showed the warning and re-priced the button; no order or key was consumed.
    7. Logged out via the account menu: header shows Log in / Sign up, `/api/orders/1` = 401, `/orders` redirects.
- Settings page checked on the new layout.
- Not yet tested in a browser: two simultaneous checkouts for the last key (covered by unit tests on SQLite; real row locking needs PostgreSQL, planned before deployment), and tablet/desktop widths for checkout and order pages.

### Errors / fixes (Phase 5)

- Running `wayfinder:generate` by hand dropped the `.form()` helpers that the Vite plugin normally generates (type errors in the auth pages); regenerated with `--with-form`.
- Two planned text replacements silently missed because the formatter had rewrapped the lines; caught by lint (unused imports) and fixed.
- The first run of the new page test failed because the page files did not exist yet, which confirmed the test really checks page existence.
- Copy fix: "Payment paid" -> "Payment: paid".

### Prompt (Phase 6)

"Start Phase 6" — testing and polish: customer journey, search/filter/sort, auth and authorization, key availability and duplicate-purchase prevention, fix errors, visual consistency, responsive layouts, production build.

### Phase 6 — Work done

**Automated tests added** (suite is now 72 tests: 70 pass, 2 skipped from the starter kit; 423 assertions):

- `PurchaseJourneyTest`: one test walks homepage -> typo search -> product comparison -> cart pricing -> guest refused -> register -> pay -> keys delivered -> product shows the offer sold out -> order history -> key retrievable -> after logout the order is unreachable.
- Query-count regression tests: listing 15 products runs the same number of queries as listing 6 (no N+1), and order history uses a constant number of queries.
- Hostile/unusual search input (SQL-like strings, `%_\`, HTML, Unicode/emoji, blank), over-long term rejected (422), API rate limit (429 after 120 requests/minute).

**Real PostgreSQL verification** (user approved starting OrbStack and pulling the official `postgres:16-alpine` image; used a throwaway container on port 55432, removed afterwards):

- Whole Pest suite: 72 tests, same result on PostgreSQL 16 as on SQLite.
- `migrate:fresh --seed` works; re-seeding is idempotent (376 keys after a second run); foreign keys and the UNIQUE constraint on `order_items.digital_key_id` are present.
- Real concurrency test: separate PHP processes boot the app, wait for a shared start time, then all call `CheckoutService::placeOrder` at once.
    - 10 buyers, 1 key left: exactly 1 order succeeded, 9 were refused.
    - 12 buyers, 6 keys: exactly 6 succeeded, 6 refused.
    - 12 buyers each buying two offers (5 keys each, carts in the same call): exactly 5 succeeded, no deadlocks or errors.
    - Afterwards: every key sold exactly once (17 order items = 17 distinct keys), nothing oversold, and no paid order without items (failed attempts rolled back).
    - Caveat: this proves the outcome is correct, not which of the three safeguards (row lock, conditional update, UNIQUE constraint) did the work in each case.
- Note: Laravel's `unsignedInteger` becomes a plain `integer` on PostgreSQL, so "price >= 0" is enforced by validation and code, not by a database check.

**Responsive audit** (script measured horizontal overflow on every page at 375, 768 and 1280 px, plus screenshots of the trickiest pages):

- Found and fixed a real bug: the product page overflowed horizontally at 768 px because the offer rows did not fit the narrow right-hand column. Fix: offer cards stack until the `xl` breakpoint, and all two-column grids use `minmax(0, 1fr)` so columns can shrink.
- Header is now sticky only from tablet width up (it took ~140 px of a phone screen).
- After the fix no page overflows at 375, 768 or 1280 px.

**Polish and hardening:**

- Proper SVG favicon and meta description; removed the leftover Laravel favicon/touch icon; page-title fallback is now PixelKeys.
- Rate limit of 120 requests/minute on all `/api` routes (typo search does extra work).
- `composer audit` and `npm audit --omit=dev`: no known vulnerabilities.

### Errors / fixes (Phase 6)

- Responsive overflow on the product page (above).
- The project formatter (`npm run check:fix`) also reformats Markdown, so it re-padded the tables in this log; content unchanged.
- Docker was not running at first; started OrbStack only after the user approved the plan.

### Still open

- Tablet/desktop screenshots were checked for product, checkout and store; the homepage banner and order pages were only measured, not eyeballed at every width.
- Security headers (CSP etc.) and secure-cookie settings belong to deployment (Phase 7).

### Prompt (Phase 7)

"Start Phase 7" — prepare the app for deployment: Dockerfile/config, production environment variables, Neon PostgreSQL, Render free tier. Standing rule from the brief: do not push, deploy externally or expose credentials without approval.

### Phase 7 — What was prepared (nothing was pushed or deployed)

| Item | Decision / reason |
|---|---|
| `Dockerfile` (2 stages) | Stage 1 installs PHP deps (`--no-dev`) and Node deps and compiles the React app (the Vite build also runs `wayfinder:generate`, so PHP and Node are both needed there). Stage 2 is a slim `php:8.4-apache` image with only runtime files: 192 MB, no `.env`, no dev packages, no secrets in the image environment |
| `docker/entrypoint.sh` | Fails fast if `APP_KEY` is missing; caches config/routes/views at start (config depends on runtime env vars); runs `migrate --force` with retries (Neon/Render cold starts); optional idempotent seeding; then Apache |
| `docker/apache-vhost.conf`, `php.ini` | Listens on `$PORT`; `public/` as document root; baseline security headers (nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy, HSTS); PHP errors to stderr, display off, OPcache on; minimal `Server` header |
| `render.yaml` (Blueprint) | Docker web service, free plan, Frankfurt, health check `/up`; secrets (`APP_KEY`, `DB_URL`, `APP_URL`) are `sync: false` so they are entered in the dashboard, never in Git. Keys were checked against Render's published Blueprint spec |
| `config/trustedproxy.php` + `TRUSTED_PROXIES` env | Render terminates HTTPS in front of the container; trusting the proxy gives correct `https://` URLs and secure cookies. Default is to trust nobody. (First attempt put `env()` in `bootstrap/app.php`; PHPStan flagged it as unreliable with cached config, so it moved to a config file) |
| Seeder change | The well-known demo account (`test@example.com` / `password`) is only created in `local`/`testing`, never on a public deployment |
| `docs/DEPLOYMENT.md` | Step-by-step Neon + Render guide, env var table, troubleshooting |

### Verification (Phase 7)

- Built the production image for `linux/amd64` (Render's architecture) after the user approved pulling the base images. Warm and cold starts run against a fresh PostgreSQL 16 container: caches, 10 migrations, seeding, Apache; a second start reports "Nothing to migrate" and the catalog is unchanged (376 keys).
- Checked in the running container: security headers present; assets (JS/CSS/fonts manifest) served; API search with a typo works; 404 page and validation errors leak no stack trace with `APP_DEBUG=false`; CSRF still enforced (POST without token = 419); guests redirected from `/checkout`; no demo user in the production database.
- Proxy handling verified both ways: with `TRUSTED_PROXIES=*` URLs become `https://` and cookies get the `secure` flag; with it unset, forged `X-Forwarded-*` headers are ignored.
- Full purchase journey in a browser against the production image (register from the intended checkout redirect -> pay -> key shown); database rows checked (1 paid order, 1 sold key).
- New tests: seeder gating by environment, idempotent reseeding, proxy trust on/off. Suite: 77 tests (75 pass, 2 skipped); PHPStan, Pint, lint, TypeScript and the frontend build pass.
- Secret scan of tracked files: only placeholders (dummy build-only key, example connection strings). No `.env` or database file is tracked.
- Test containers and the network were removed afterwards (the user's own `rabbitmq` container was not touched).

### Errors / fixes (Phase 7)

- Docker warned that the throw-away build key was set with `ENV`; it is now exported inline for the build commands only.
- Debian's default Apache `security.conf` overrode my `ServerTokens Prod`; renamed my file to load last and set `ServerName` to silence the startup warning.
- My first seeder test failed because `db:seed` refuses to run in production without `--force` (a Laravel safety); the test now runs the seeder class directly.
- PHPStan caught `env()` use outside config (see above).

### Not done yet (needs the user)

- Pushing the repository to GitHub, creating the Neon project, creating the Render service and entering the secrets. The public URL does not exist yet, so the deployed application has **not** been verified.
- Free-tier spin-down times could not be confirmed from the documentation page that was read; the guide tells the user to check Render's free-plan page.

## Full conversation transcript

_To be exported at the end of the project; see the export instructions given in chat. This section will link to the exported file once it has been generated and verified._
