# Pixelforge image generator

A Laravel + Inertia + Vue app that generates images through the [Pixelforge API](https://pixelforge.promptedit.dev/docs), shows the price before generating and charges the actual cost with a markup.

**Live:** https://pixelforge.zugan.app

## What it does

- Sign up, sign in, sign out.
- Create an image from a prompt, size, quality and up to 4 reference images, with a price estimate that updates as you type.
- History with status, estimate, charged price, errors, filters and live updates.
- Generations are sent from a queue; results arrive by webhook, with polling as a fallback.

## Stack

PHP 8.4, Laravel 13, Inertia 3, Vue 3, Tailwind 4, Pest. MySQL in production, SQLite in tests.

## Running locally

Requires PHP 8.4 with `bcmath`, Composer and Node 22+.

```bash
composer run setup        # packages, .env, key, migrations (SQLite), frontend build
```

Fill in `.env`:

```dotenv
PIXELFORGE_API_KEY=
PIXELFORGE_WEBHOOK_SECRET=
```

Start the app, the queue worker, the logs and Vite:

```bash
composer run dev
```

The scheduler is separate, it runs the polling:

```bash
php artisan schedule:work
```

To receive webhooks locally, open a tunnel to the port the app is running on (`ngrok http 8000`) and register `https://<tunnel>/webhooks/pixelforge` in Pixelforge. Without it the polling delivers the results, a few minutes later.

### Settings

| Variable | Default | Meaning |
|---|---|---|
| `PIXELFORGE_MARKUP_PERCENTAGE` | 25 | Markup over the provider cost |
| `PIXELFORGE_SUBMIT_RETRY_MINUTES` | 30 | How long a job keeps trying to submit a generation |
| `PIXELFORGE_LOST_MARGIN_MINUTES` | 5 | Extra time before a job is considered lost |

### Tests

```bash
php artisan test
composer run lint:test
```

No request leaves the machine: the Pixelforge API is faked.

## How it works

```
POST /images ──► images row (pending) ──► GenerateImage job ──► POST /v1/generations
                                                                      │
                     ImageService::save() ◄── webhook ◄───────────────┤
                              ▲                                       │
                              └────────── polling, every minute ◄─────┘
```

The job, the webhook and the polling all apply results through `ImageService::save()`, so the rules below hold whichever arrives first.

### Money

- Amounts are stored and calculated as **integer nano-dollars** (1e-9 USD), never as floats.
- The charge uses the `usage` and the `rates` of the generation itself: rates are fixed when it is created, so a later price change does not affect it.
- The markup is rounded **up** to a nano-dollar. Estimates round the minimum down and the maximum up.
- The estimate is a **range**: the number of prompt and reasoning tokens is not known in advance.
- Failed generations cost 0. Our cost (`price_nano`) never reaches the browser.
- A used token type without a rate raises an error instead of being charged as zero; an unknown token type is logged.

### Submitting

- Each image has its own UUID, sent as the `Idempotency-Key`. Retries return the same generation, so nothing is paid for twice.
- The job is unique per image. Rate and concurrency limits are waited out for up to 30 minutes, with a growing delay that respects `Retry-After` (up to a minute). Overload and connection errors are given up after 6 of them, counted separately so that a long wait for a slot is not failed by one outage. Permanent errors fail at once. None of these is charged.

### Webhooks

- The HMAC signature and a five-minute timestamp window are verified before anything else.
- Events are deduplicated by id in the same transaction that updates the image. If saving fails, the event is not recorded, so its retry is processed.
- Statuses only move forward: a late `processing` cannot undo `succeeded`, and a final status is never charged again.
- A generation that does not match the `pixelforge_id` of the image is ignored.

### When a webhook is lost

`pixelforge:poll-generations` runs every minute:

- **stuck** — submitted, not final, no change for 2 minutes: ask `GET /v1/generations/{id}`. At most 20 per run to stay within the rate limit, the longest unchecked first. A rate limit or an outage ends the run; one broken image does not stop the others.
- **lost** — still not submitted after the retry window and its margin: dispatch the job again with the same UUID.

### Pricing outage

Prices are cached for 10 minutes. If the pricing endpoint is down, the last known prices are used, so images can still be created.

## Deployment

A push to `main` runs the tests, builds two Docker images, pushes them to GitHub Container Registry and deploys them to EC2 over SSH with a key that can only run `deploy/deploy.sh`. The script backs up the database, migrates, checks `/up` and returns to the previous release on failure (migrations are not rolled back). HTTPS is provided by a Cloudflare Tunnel, no ports are published.

Containers: nginx, PHP-FPM, queue worker, scheduler, MySQL, cloudflared. See `deploy/`.

## Known limitations

- **Submit failures are not reconciled.** If Pixelforge accepted a generation but every response and the webhook were lost, the user sees an error while we pay for it. A late webhook does recover it. The fix is to look it up through `GET /v1/generations` by `metadata.image_id`, without submitting again.
- **A worker that is down longer than the retry window** fails waiting jobs without trying them.
- **The estimate is recalculated through the URL**, so a very long prompt may exceed the limit of a server. It should be a POST request.
- **The actual price may fall outside of the estimate** if prices change between the two.
- **Rates with more than three decimals** (dollars per 1M tokens) are truncated; all current rates have two.
- **The limit of 3 concurrent generations** is handled by retrying, not by a local queue of slots.
- **Images expire** 24 hours after they are generated and are shown as expired; they are not copied to our storage.
