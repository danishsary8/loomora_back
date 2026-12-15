# Loomora

> Plan your day, focus on it, and see how it really went.

Loomora is a mobile-first to-do list with a fixed weekly schedule, built as an installable web app (PWA). This repository is the **backend API**. The web app lives in `Loomora_front`.

**Status:** live (v2). It powers the guest-to-account flow, to-dos with subtasks, repeats and reminders, a weekly schedule, daily intentions, notes, Focus sessions, streaks and stats, daily trackers and habits, Web Push, and the Ask Loomora assistant. The previous Daycraft backend is kept in [`legacy/`](legacy/) for reference only.

**API reference:** <https://danishsary8.github.io/loomora_back/>, built from [`docs/openapi.yaml`](docs/openapi.yaml) on every change.

## Stack

| Part | Choice |
|---|---|
| Language / framework | PHP 8.3, Laravel 12 |
| Database | PostgreSQL 16 (Neon in production) |
| Auth | Laravel Sanctum bearer tokens (30 days), Google sign-in via Socialite |
| Email | Laravel mailer: `log` locally, Brevo API in production |
| Tests / style | Pest, Laravel Pint, Larastan (PHPStan) |
| Hosting | Render (Docker), see [docs/DEPLOY.md](docs/DEPLOY.md) |

The API contract is [`docs/openapi.yaml`](docs/openapi.yaml). Every endpoint lives under `/api/v1`.

## How the API works

Five rules hold across every endpoint:

1. **Auth.** `POST /auth/register` and `POST /auth/login` return `{token, expires_at, user}`. Send the token as `Authorization: Bearer <token>`; it lasts 30 days. Google sign-in uses one redirect (`GET /auth/google/redirect`) that signs in or creates the account.
2. **Response shape.** A single resource is `{"data": {...}}` and a list is `{"data": [...]}`. Errors are `{"message": "..."}`, and a 422 adds `errors` per field, for example `{"errors": {"title": ["..."]}}`.
3. **Local days.** "Today" belongs to the user, not the server. Routes about a day take the date in the path (`/days/2026-12-15/log`) or as `?date=YYYY-MM-DD`, worked out from the user's saved time zone. Day pages (intentions, trackers, habits) refuse dates more than 366 days from the user's own today.
4. **Guest import is safe to repeat.** A guest plans on the device first. At sign-up, `POST /import` moves everything in one transaction per call. Every row keeps the UUID the device gave it, so sending the same data twice creates nothing new, and a row the account already has is skipped, never overwritten. All checks run before anything is written.
5. **Rate limits.** Auth routes allow 10 requests a minute per IP, and signed-in routes 120 a minute per user. Feedback, email verification, the scheduler and the assistant have their own tighter limits.

| Area | What it covers |
|---|---|
| Auth, Me | Register, sign in, Google, email verification, password reset, profile, preferences, account deletion |
| Todos, Reminders | To-dos with subtasks, priority, repeats, soft delete with restore; due reminders, snooze, dismiss, Web Push subscriptions |
| Schedule | Weekly items, per-day skips and overrides, check-ins |
| Days | Daily intentions, trackers (water, mood, energy) |
| Habits | A daily habit list and its per-day ticks |
| Notes, Focus | Notes with blocks and tags; Focus timer sessions |
| Analytics, Streak | Stats for a date range, tracker history, the current streak |
| Import, Assistant | Guest-to-account import; the Ask Loomora planner |

Full request and response details for all of them are in the [API reference](https://danishsary8.github.io/loomora_back/).

## Run it locally

### Option A: without Docker

You need PHP 8.3 (with `pdo_pgsql` or `pdo_sqlite`) and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Pick a database in `.env`:

- **Quickest (SQLite):** set `DB_CONNECTION=sqlite`, leave `DB_URL` empty, then run `touch database/database.sqlite`.
- **Like production (Postgres):** keep `DB_CONNECTION=pgsql` and set `DB_URL=pgsql://user:password@127.0.0.1:5432/loomora`.

Then:

```bash
php artisan migrate
php artisan serve
curl http://127.0.0.1:8000/api/v1/health
# {"status":"ok"}
```

### Option B: with Docker

```bash
docker network create loomora
docker run -d --name loomora-db --network loomora \
  -e POSTGRES_USER=loomora -e POSTGRES_PASSWORD=loomora -e POSTGRES_DB=loomora postgres:16
docker build -t loomora-api .
docker run --rm --network loomora -p 10000:10000 \
  -e APP_KEY="base64:$(openssl rand -base64 32)" \
  -e DB_CONNECTION=pgsql \
  -e DB_URL=pgsql://loomora:loomora@loomora-db:5432/loomora \
  loomora-api
curl http://127.0.0.1:10000/api/v1/health?deep=1
# {"status":"ok","database":"ok"}
```

The container runs the migrations on start and stops with `FATAL: migrations failed` if it cannot reach the database.

## Run the checks

```bash
php artisan test              # Pest (in-memory SQLite by default)
./vendor/bin/pint --test      # code style
./vendor/bin/phpstan analyse  # static analysis
npx @redocly/cli lint docs/openapi.yaml   # API contract
```

CI (GitHub Actions) runs Pint, PHPStan and the tests against Postgres 16 on every pull request, lints the API contract, and builds the Docker image. The tests also run on SQLite; the 45 that need Postgres (concurrency and migrations) skip there.

To preview the API reference page locally:

```bash
npx @redocly/cli@1.34.5 build-docs docs/openapi.yaml -o api-docs.html
```

## Environment variables

Values are never committed. Locally they go in `.env`; in production they go in the Render dashboard.

| Name | What it is |
|---|---|
| `APP_KEY` | Laravel's encryption key (`base64:...`). Encrypts the Google sign-in state and signs email links. |
| `APP_URL` | Public URL of this API, e.g. `https://loomora-api.onrender.com`. |
| `APP_DEBUG` | Use `false` in production and hosted staging to keep stack traces private. |
| `FRONTEND_URL` | One canonical HTTPS frontend origin per hosted API environment, with no path or trailing slash. CORS and auth links use this setting. Production uses `https://loomora-craft.vercel.app`. |
| `DB_CONNECTION` | `pgsql` (or `sqlite` locally). |
| `DB_URL` | Database connection string. In production: Neon's **direct** (not pooled) connection string. |
| `GOOGLE_CLIENT_ID` | Google OAuth client ID. |
| `GOOGLE_CLIENT_SECRET` | Google OAuth client secret. |
| `GOOGLE_REDIRECT_URI` | `https://<api-host>/api/v1/auth/google/callback`. |
| `GOOGLE_DELETION_ENABLED` | `true` lets a Google-only account confirm deletion with Google. Default `false`. |
| `MAIL_MAILER` | `log` locally (emails go to `storage/logs`), `brevo` in production. |
| `BREVO_API_KEY` | Brevo API key (only needed when `MAIL_MAILER=brevo`). |
| `MAIL_FROM_ADDRESS` | Sender address. Must be a sender verified in Brevo. |
| `FEEDBACK_TO_EMAIL` | Where feedback messages are emailed. |
| `ASSISTANT_API_KEY` | Gemini API key (Google AI Studio) for Ask Loomora. Empty: the assistant answers 503. |
| `ASSISTANT_MODEL` | Optional Gemini model name. Empty: `gemini-3.5-flash-lite`. |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | Web Push key pair. Generate once per environment and keep it stable; see [Enable Web Push](docs/DEPLOY.md#enable-web-push). |
| `VAPID_SUBJECT` | `mailto:` address that push services can contact. |
| `SCHEDULER_TOKEN` | 32+ character secret the scheduler sends to `POST /internal/run-scheduler` to deliver due reminders. |
| `APP_NAME`, `APP_ENV`, `LOG_CHANNEL`, `LOG_LEVEL` | Standard Laravel settings; the defaults in `.env.example` work. |

## Docs

Planning:
- [01 Product brief](docs/01-product-brief.md)
- [02 Feature list](docs/02-feature-list.md)
- [03 User stories (R1)](docs/03-user-stories-r1.md)
- [04 User flows](docs/04-user-flows.md)
- [05 Screen map](docs/05-screen-map.md)
- [06 Roadmap and automation](docs/06-roadmap-and-automation.md)
- [07 Project decisions](docs/07-project-decisions.md)
- [08 Data model](docs/08-data-model.md)
- [09 API design](docs/09-api-design.md)
- [10 Tech and structure](docs/10-tech-and-structure.md)

Building and running:
- [API contract (OpenAPI)](docs/openapi.yaml)
- [API reference page](https://danishsary8.github.io/loomora_back/)
- [Deployment guide](docs/DEPLOY.md)

Working files:
- [Tasks](docs/TASKS.md)
- [Progress](docs/PROGRESS.md)
- [Decisions](docs/DECISIONS.md)
- [Security findings](docs/SECURITY-FINDINGS.md)

Rules for AI-assisted work: [CLAUDE.md](CLAUDE.md)
