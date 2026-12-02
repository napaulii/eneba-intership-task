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
| Decision | Reason |
|---|---|
| Prices as unsigned integer cents; `original_price_cents` on offers | No float rounding bugs; discounts/"deals" are derived from real data |
| Platform/Region/statuses as PHP backed enums stored in string columns | Simple, portable across SQLite and Postgres, validated in app code |
| `offers` unique on (`product_id`, `seller_id`) | One offer per seller per product |
| `order_items.digital_key_id` UNIQUE + `restrictOnDelete` | DB-level guarantee a key is never sold twice; purchase history cannot be orphaned |
| `digital_keys.key` hidden on the model; unique | Keys must never be serialized unless explicitly selected for the owner |
| `homepage_blocks` (type, payload JSON, position) + `homepage_block_product` pivot | Banner and sections are backend-driven and curated; no hardcoded frontend content |
| Cover art via Steam CDN URLs, frontend fallback planned | Publicly reachable; every URL checked to return HTTP 200; demo only |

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
| Decision | Reason |
|---|---|
| JSON routes in `routes/api.php`, mounted under `/api` with the **web** middleware group (`bootstrap/app.php`) | Same session cookie + CSRF protection as Fortify login; no extra token system needed. Verified: a POST without a CSRF token returns 419 |
| Catalog lists only products with at least one **in-stock** offer; "in stock" = an offer with an unsold key (`Offer::unsoldKeys()` is the single definition) | Customers never see items they can't buy; avoids NULL-price sorting differences between SQLite and Postgres |
| Search = SQL `LIKE` (all words, case-insensitive, wildcards escaped) with a Levenshtein typo fallback in PHP (`ProductSearch`) | No Elasticsearch; same behaviour on SQLite and Postgres; tolerance grows with word length (<=3 letters exact, <=6 one typo, else two) |
| Relevance order is computed in PHP over matching ids, then paged (`ProductCatalog::paginateByRelevance`) | PHPStan rejected building a raw SQL `CASE`; this avoids raw SQL entirely and the matching set is small |
| Filters: repeated or comma-separated `platform`/`region`, `min_price`/`max_price` in euros converted to cents, validated by a FormRequest | Predictable validation errors (422 JSON) |
| `CartPricer` is the only place prices/stock are computed; client sends only `offer_id` + `quantity` | "Never trust frontend prices"; cart validation and checkout share the same logic |
| `CheckoutService::placeOrder` runs in one DB transaction: re-price, optional `expected_total_cents` check (409 `price_changed`), lock unsold keys (`lockForUpdate`), claim each with a conditional UPDATE, insert order items | Atomic; two buyers cannot get the same key; DB UNIQUE on `order_items.digital_key_id` is the final backstop |
| Payment is simulated (`payment_method` card/paypal, always succeeds); no card data collected | Assignment: no real payment processing |
| `OrderPolicy::view` (403 for other users); activation keys appear only in `GET /api/orders/{id}` and the checkout response, never in the list or product endpoints | Prevent key leakage |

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

## Full conversation transcript
_To be exported at the end of the project; see the export instructions given in chat. This section will link to the exported file once it has been generated and verified._
