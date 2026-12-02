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

## Full conversation transcript
_To be exported at the end of the project; see the export instructions given in chat. This section will link to the exported file once it has been generated and verified._
