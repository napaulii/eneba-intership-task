# Deployment guide: Render (app) + Neon (PostgreSQL)

The app ships as one Docker image (`Dockerfile`): Apache + PHP 8.4 serving the Laravel backend and the
pre-built React frontend. On start it caches config, runs migrations and (optionally) seeds the demo
catalog. The database is a free **Neon** PostgreSQL project, so data does not disappear when Render
restarts or recreates the container.

> **Secrets rule:** `APP_KEY` and the database URL are entered only in the Render dashboard. Never commit
> them and never paste them into chats, issues or the AI conversation log.

## What was verified locally before deploying

The exact production image was built for `linux/amd64` (what Render runs) and started with production
settings against a fresh PostgreSQL 16: migrations, seeding, a warm restart, security headers, HTTPS
detection behind a proxy, CSRF, error pages without stack traces, and the full purchase journey in a browser.

## One-time setup

### 1. Neon database

1. Create a project at <https://console.neon.tech> (region: AWS Europe, Frankfurt, close to Render's
   `frankfurt` region).
2. Open **Connect**. Turn **Connection pooling OFF** (use the direct connection) and copy the connection string:
   `postgresql://USER:PASSWORD@ep-xxxx.eu-central-1.aws.neon.tech/neondb?sslmode=require`
3. If the string ends with `&channel_binding=require`, remove that part (keep `?sslmode=require`).

### 2. Application key

On your machine, in the project folder:

```bash
php artisan key:generate --show
```

Copy the printed `base64:...` value. It is only used by Render.

### 3. Push the code to GitHub

Render builds from the repository: <https://github.com/napaulii/eneba-intership-task>.

### 4. Render

1. <https://dashboard.render.com> -> **New** -> **Blueprint** -> pick the repository. Render reads `render.yaml`.
2. When prompted, enter the three secret values (`sync: false` values are only prompted at first creation):
    - `APP_KEY` = the `base64:...` value from step 2
    - `DB_URL` = the Neon connection string from step 1
    - `APP_URL` = your future URL, e.g. `https://pixelkeys.onrender.com` (adjust after the first deploy if Render
      gave the service a different name or suffix)
3. Click **Apply**. The first build takes several minutes.
4. If `APP_URL` was a guess: **Environment** tab -> set the real URL -> save (this redeploys).

## Verify the public site

1. `https://YOUR-URL/up` returns `200`.
2. Homepage shows the banner and sections; search `cyberpnk` finds Cyberpunk 2077.
3. Register an account, buy a game, confirm the key appears and the order is in "My orders".
4. Reload an old order after the service has been idle: the data is still there (it lives on Neon).

## Behaviour to expect

- Free web services on Render can stop after a period of inactivity and need a cold start (tens of seconds)
  on the next request; check Render's free-plan documentation for current limits. Neon's free compute also
  suspends when idle and wakes automatically (the container retries the database connection on start).
- `SEED_ON_BOOT=true` runs the (idempotent) seeder on every start: products, sellers, offers and the homepage
  are created or reset to the demo values; keys are only generated for offers that have none. The well-known
  demo account (`test@example.com`) is **never** created in production. After the first successful deploy you
  may set `SEED_ON_BOOT=false` if you want manual price/stock changes to survive restarts.
- Out-of-stock offers stay out of stock: sold keys are not regenerated on restart.

## Environment variables

| Variable                        | Value                  | Notes                                             |
| ------------------------------- | ---------------------- | ------------------------------------------------- |
| `APP_ENV` / `APP_DEBUG`         | `production` / `false` | debug must stay off                               |
| `APP_KEY`                       | secret                 | `php artisan key:generate --show`                 |
| `APP_URL`                       | public https URL       |                                                   |
| `DB_CONNECTION` / `DB_URL`      | `pgsql` / secret       | Neon connection string                            |
| `SESSION_DRIVER`, `CACHE_STORE` | `database`             | stored in PostgreSQL                              |
| `SESSION_SECURE_COOKIE`         | `true`                 | cookies only over HTTPS                           |
| `TRUSTED_PROXIES`               | `*`                    | Render terminates HTTPS in front of the container |
| `LOG_CHANNEL` / `LOG_LEVEL`     | `stderr` / `warning`   | visible in Render's log viewer                    |
| `SEED_ON_BOOT`                  | `true`                 | see above                                         |

## Troubleshooting

| Symptom                                            | Likely cause / fix                                                                    |
| -------------------------------------------------- | ------------------------------------------------------------------------------------- |
| Deploy fails with "APP_KEY is not set"             | Add `APP_KEY` in the Render environment tab                                           |
| "database migration failed after 6 attempts"       | Wrong `DB_URL`, pooled endpoint, or Neon project paused; recheck the string and retry |
| Pages load but login loops / "419 Page Expired"    | `APP_URL` wrong, or `SESSION_SECURE_COOKIE=true` while visiting over plain http       |
| CSS/JS requests use `http://` URLs and are blocked | `TRUSTED_PROXIES` is not `*`                                                          |
| Slow first request                                 | Cold start of Render and/or Neon (see above)                                          |

## Running the production image locally (optional)

```bash
docker build --platform linux/amd64 -t pixelkeys:local .
```

Start it with the same environment variables as in the table (use a local PostgreSQL for `DB_URL`) and open
the mapped port; set `SESSION_SECURE_COOKIE=false` when testing over http.
