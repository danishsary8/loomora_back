# Loomora: Progress Log

Claude Code appends one entry at the end of every session or task. Newest entries go at the bottom.

## Entry template

```md
### YYYY-MM-DD: T-000 <title>
- **Branch / PR:** ...
- **What changed:** ...
- **How it was verified:** (tests run, commands, output)
- **Problems:** ...
- **Questions:** ...
```

## Open questions

- **Q-AI-1 (2026-11-28, B-058 / DEC-005), answered by the owner the same day:** Google Gemini API, free tier. Model `gemini-3.5-flash-lite` (about 500 free requests per day per project; `gemini-3.8-flash` gives only about 20). The owner creates the key in Google AI Studio and adds it on Render; it is never committed or pasted in chat. Unblocks B-059 and UX-035.
- **R4 streak history:** The feature list marks historical streaks Must, while B-047 directs the client to GET /streak, which returns current and longest values. Confirm whether the Insights client should derive the visible range from summary days, including the treatment of streaks that began earlier, or whether a history API is required.

_Questions that need the planner or Danish. Includes any place where code and docs disagree._

- **Q-B069 the 500 to-do limit (2026-12-22), answered by the owner on 2026-12-23: count only open to-dos (DEC-012, B-070).** Original question: `POST /todos` (and adding as a guest) counts every to-do that is not deleted, including ones finished long ago and the copies made by repeats. docs/08 rule 11 says repeat copies do not count, while DECISIONS I9 says manual creation is unchanged. Finished to-dos from past days are not shown on Today, so an active user could reach 500 with no way to delete old ones and could then never add another. Should the limit count only open to-dos, or should repeat copies be left out as in rule 11? Nothing was changed.

- **Q-B044 guest import capacity (2026-11-24), answered by the planner the same day** (see the [implementation entry](#2026-11-24-b-044-lossless-guest-import-implementation)). Original question: `POST /import` rejects any guest plan with more than 500 to-dos, and any plan that would take the account past 500, even when the extra rows were created by repeats. DECISIONS I5 / Q17 let repeats pass 500 only at check-off; no rule covers import. Decisions needed (Q-B044-1 to 4) are in the [B-044 entry](#2026-11-24-b-044-lossless-guest-import-investigation).

- **B-043 Focus sessions (2026-11-23), answered by the planner.** Approved: Q-B043-0 (Option A), Q-B043-1, Q-B043-2, Q-B043-4 (with safeguards) and Q-B043-6. Amended: Q-B043-3 (no 60 s minimum; any `focus_ms > 0` is saved). Deferred: Q-B043-5 (no import change in B-043; coordinate with B-044). Later approved (2026-11-23): exact segment durations (`active_ms` may not exceed its segment's wall time, no 1 s tolerance) and no server-clock limit on `ended_at`. See the [B-043 design](B-043-focus-session-design.md#approved-decisions).

- **B-039 guest import clarification (2026-11-21).** Rule 9 in `docs/08-data-model.md` describes one import call and an all-or-nothing outcome. The current frontend intentionally sends bounded, ordered chunks and retains the guest copy until all succeed. The API commits each successful request and an already accepted chunk remains safe to retry. Should the data-model rule explicitly state per-request atomicity and whole-plan guest retention, or does the planner require a different end-to-end guarantee? Keep the current behavior pending that decision.

- **Q24 (2026-11-20, B-032 / B-033), code-level validation resolved.** The planner chose one canonical frontend origin per API environment. Production uses `https://loomora-craft.vercel.app`. Preview authentication requires a separate approved frontend, API and database. Confirmation of the actual Render setting remains part of Q25.
- **Q25 (2026-11-20, B-031 / QA-005 and QA-009), blocked:** Who can verify the exact Render candidate branch and SHA, HTTPS `APP_URL`, the configured canonical `FRONTEND_URL`, debug disabled, a stable environment-specific `APP_KEY`, and proxy-only ingress with trustworthy client IP and HTTPS forwarding? The owner also needs to confirm Neon uses a direct TLS-required `DB_URL`, the Google client secret was replaced as planned and the candidate callback is registered, and Brevo has an environment-specific key and verified sender. Record redacted pass/fail evidence from real Google consent and delivered verification/reset links on the paired staging candidate using synthetic accounts.

- **Q23 (B-034 / B-042 / QA-004), conditionally approved for Option A.** The planner approved purpose-bound Google confirmation using a signed authentication time within five minutes. The Google deletion flow stays disabled pending verification of Loomora's provider client, dedicated callback and paired frontend in staging. Q23 remains open for end-to-end evidence under QA-009.

- ~~**Q1**~~ Resolved 2026-10-24: B-002 (PR #2) merged, so B-003 onward branch from `v2-rebuild` as normal. Original question: These tasks need the Laravel app from B-002, which is still in review (PR #2). Branching them from `v2-rebuild` now gives no app to build or test. Should I wait for B-002 to merge (current choice), or stack the next branches on `feat/B-002-scaffold-laravel`?

- **Q3 (2026-10-24, B-005):** docs/09 says register "sends a verification email", but the verify/resend endpoints and Brevo (needs `BREVO_API_KEY`) are not in B-005. Register does not send an email yet. Suggest a separate task for email verification + Brevo once the key exists.
- **Q4 (2026-10-24, B-005):** docs/09 says `docs/openapi.yaml` is "kept in sync", but no task creates it yet. Add a task for it (and should every API task update it)?
- **Q5 (2026-10-24, B-005):** Choices to confirm: wrong password returns **422** with `errors.email` (Laravel convention, matches the error shape) rather than 401; minimum password length **8**; `/me` wraps the user in `data` (Laravel API resource default) while register/login return `{token, expires_at, user}`.

- **Q8 (2026-10-25, B-008):** Real Brevo sending is untested (needs `BREVO_API_KEY` and a verified sender in Brevo). Danish: when ready, set `MAIL_MAILER=brevo`, `BREVO_API_KEY` and `MAIL_FROM_ADDRESS` (a sender verified in Brevo) on Render, then register a test account and confirm the email arrives. Also: `MAIL_MAILER` is a new env name, so `render.yaml` (in PR #7, B-004) needs it added; I'll add it there unless you prefer otherwise.
- **Q9 (2026-10-25, B-008):** Frontend routes assumed by the email links: `{FRONTEND_URL}/verify-email?id=&expires=&signature=` (POST those three to `/auth/email/verify`) and `{FRONTEND_URL}/reset-password?token=&email=` (POST with `password` to `/auth/password/reset`). OK for the front repo? Verify links last 24 h, reset links 60 min.

- **Q6 (2026-10-24, B-006):** docs/08 rule 1 shows undated to-dos only "if not done", so checking off an undated item makes it vanish from Today right away (a due-today item stays visible as done). Implemented exactly as written. Should an undated item done *today* stay visible until the day ends?
- **Q7 (2026-10-24, B-006):** Choices to confirm: (a) `category` is optional on create and defaults to `other` (docs/02 says optional, docs/08 has no null); (b) `?date=` must be within 1 day of the user's local today, otherwise 422; (c) another user's to-do returns **403** (policy) rather than 404; (d) to-dos sort overdue first, then by due date, then creation time.
- **Q10 (2026-10-25, B-010):** docs/08 says `schedule_items.days` is `smallint[]`. I used `jsonb` (an array of 0 to 6) because Laravel has no portable array column and local tests run on sqlite. Same data and API shape; B-011 can still filter by weekday in PHP or with `jsonb` operators. OK, or switch to a real Postgres array (tests would then need Postgres everywhere)?
- **Q11 (2026-10-25, B-010):** Choices to confirm: `category` optional (defaults to `other`, same as to-dos); `starts_on` optional (defaults to today in the user's time zone); `ends_on` must be on or after `starts_on`; `end_time` must be later on the same day (no items crossing midnight); another user's item -> 403.

- ~~**Q2**~~ Worked around 2026-10-25: the image is now built and smoke-tested by a `docker` job in CI (GitHub runners can reach `deb.debian.org`). Allowing `deb.debian.org` here is still useful for local builds. Original question: (2026-10-24, B-004) `docker build .` cannot finish in this cloud session: the network policy returns 403 for `deb.debian.org`, so `apt-get install libpq-dev` (needed for `pdo_pgsql`) fails. Danish: please add `deb.debian.org` under Allowed domains in this environment's network settings (https://code.claude.com/docs/en/cloud-environments#network-access), or say if a `docker build` job in CI is preferred as the check instead. Work is saved on `feat/B-004-docker-render`; no PR until the build is proven.

- **Q14 (2026-10-25, B-015):** Choices to confirm: (a) `GET /auth/google/redirect` also accepts an optional `timezone` (not in docs/09), because a new account needs one; without it the account starts on `UTC`; (b) Google sign-in and sign-up both link `google_id` to an existing account with the same email and mark the email verified, only when Google says the email is verified; (c) frontend route assumed: `{FRONTEND_URL}/auth/google/callback?code=` or `?error=` (`account_not_found`, `account_already_exists`, `email_not_verified`, `google_failed`); (d) stateless OAuth: the intent rides in an encrypted state that expires after 10 minutes (no session/cookie, since API and frontend are on different domains). Real login needs Render secrets (separate step, per the task).

- **Q12 (2026-10-25, B-011 to B-013 on hold):** B-011 (occurrences) is built directly on how `schedule_items.days` is stored (Q10), so I did not start it until Q10 is answered. B-012 (streak) needs B-006 and B-011; B-013 (import) needs to-dos, schedule items, exceptions and check-ins. I took B-014 and B-015 first since they only need B-005. Answer Q10 and the next session starts B-011.
- **Q13 (2026-10-25, B-014):** Choices to confirm: `POST /feedback` works for guests too (docs/08 allows `user_id` null; a token links it to the account), limited to 10 per hour, message max 5000 chars; a user's feedback is deleted with the account (docs/08 rule 10 "all their rows"); Google-only accounts cannot delete yet (422) until B-015 adds Google re-auth; the feedback email is plain text with Reply-To set to the user.

- **Q16 (2026-11-19, B-019):** Choices to confirm (also in DECISIONS I2, I3): a subtask cannot have its own `due_date` (422) and inherits the parent's category; `parent_id` cannot be changed after create; another user's or an unknown `parent_id` is a 404 on `POST /todos` (as the task says) but a 422 on `POST /import` (an import row error, like an unknown schedule item). The "no `repeat_rule` or `remind_at` on subtasks" rule is left to B-020 and B-021, since those columns do not exist yet.

- **Q16 answered (planner, 2026-11-19):** approved as written.
- **Q17 answered (planner, 2026-11-19):** approved as written (a, b, c). Repeats may pass the 500 limit; a check-off never fails.
- **Q17 (2026-11-19, B-020):** Choices to confirm (DECISIONS I4, I5): (a) the next to-do is created even when the user is at the 500 to-dos limit, so a check-off never fails (the limit can then be passed by repeats); (b) deleting the next to-do clears `next_todo_id`, so unchecking and checking the old one again creates a new next one; (c) `POST /import` accepts `next_todo_id` (a to-do in the payload or the user's), so a guest's already-repeated to-do does not repeat twice.

- **Q21 (2026-11-19, B-024):** Choices to confirm: (a) `POST /import` takes at most 1000 `daily_intentions` and skips a day the user already has (server copy wins, as for to-dos); the task gave no cap and no rule for a clash. (b) The import does not apply the 366-day window of the day endpoints, because guest data may be older. (c) A blank or whitespace-only text deletes the row, like an empty one. (d) `PUT` without a `text` key is a 422 rather than a delete.

- **Q20 (2026-11-19, B-023, step 2 not done):** The task says to test the fixture cases (DC-10) "against the existing local-date helper", but no such helper exists: each class computes the user's local date inline (`CarbonImmutable::now($user->timezone)`, `StreakService`, `TodayRequest::localDate()`, `RepeatTodoService`). DC-10 in `docs/research/daycraft-task-prompts.md` describes a new `App\Support\LocalDate` (`forUser`, `todayFor`, `rangeUtc`), which B-023 does not list. Should I add `LocalDate`, use it in those places and add `tests/Fixtures/local-date-cases.json` plus its test? I did not invent it. Until then B-023 steps 1 and 3 are done and step 2 is open.

- **Q19 (2026-11-19, B-022, the question the task asked for):** Should a daily command permanently delete to-dos that were soft-deleted more than 7 days ago? It is destructive, so none was added; until you decide, deleted rows stay in the table (they are removed when the account is deleted). Also confirm (DECISIONS I8): restoring a to-do is not checked against the 500 limit, and restoring a not-deleted to-do returns 200 instead of 404.

- **Planner answers (2026-11-19, review 5):**
  - **Q18:** (a) the next copy should keep its reminder, moved by the same distance as the due date: new task B-026. (b) No: keep 403 on the older to-do endpoints, no API churn. (c) 422 for an offset-less `remind_at` is right. (d) Import of `remind_dismissed_at` approved.
  - **Q19:** No purge command. Soft-deleted rows stay (they go when the account is deleted); we never delete data without Danish's explicit decision. Restore is not checked against the 500 limit; restoring a to-do that is not deleted returns 200. Both approved.
  - **Q20:** Yes, add `LocalDate`: new task B-027 (B-023 step 2 moved there; B-023 is done for steps 1 and 3).
  - **Q21:** (a) to (d) approved.
- **Q18 (2026-11-19, B-021):** Choices to confirm (DECISIONS I6, I7): (a) a repeating to-do's next copy gets **no** reminder; the alternative is to move `remind_at` by the same number of days as the due date (so "remind me at 07:00" repeats too). Which do you want? (b) Reminder endpoints return 404 for another user's to-do (as the task says), but `PATCH`/`DELETE /todos/{todo}` and check-off still return 403 (Q7c). Should those switch to 404 too, for one rule across the API (a small follow-up task)? (c) `remind_at` without an offset is a 422 rather than read as UTC. (d) `POST /import` also takes `remind_dismissed_at`, so a reminder the guest already dismissed does not pop up again after sign-up.

- **Q15 (2026-10-25, B-016):** Choices to confirm: (a) `X-Frame-Options: DENY`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'`, `Referrer-Policy: no-referrer`, `nosniff` on every response, HSTS only over HTTPS; (b) `trustProxies(at: '*')` because Render's proxy IPs are not fixed (safe only while the app is reachable only through Render); (c) `APP_DEBUG` is not listed in `render.yaml` because Laravel defaults it to false when unset; the `.env.example` comment says it must be false in production.

## Log

### 2026-10-24: B-001 Tidy repo for the rebuild
- **Branch / PR:** `feat/B-001-tidy-repo` (PR into `v2-rebuild`)
- **What changed:** `.gitignore` now ignores `legacy/vendor`, `legacy/node_modules`, `legacy/.env` (and `.env.*` except the two example files), `legacy/storage/*.key`. Added the "reference only" notice at the top of `legacy/README.md`. No mail-diagnostic code copied anywhere.
- **How it was verified:** created dummy `legacy/vendor/x`, `legacy/.env`, `legacy/storage/oauth.key`; `git check-ignore -v` matched all three to the new rules and `git status` showed only the intended edits (dummies removed after). `gitleaks dir .` -> no leaks found. `git ls-files` lists no `.env` or `.key` files.
- **Problems:** `legacy/README.md` already existed (the old Daycraft README). I put the notice on top and kept the old text below instead of replacing it, so nothing is deleted.
- **Questions:** none.

### 2026-10-24: B-002 Scaffold Laravel 12 app
- **Branch / PR:** `feat/B-002-scaffold-laravel` (PR into `v2-rebuild`)
- **What changed:** Fresh Laravel 12 skeleton in the repo root (`legacy/`, `docs/`, `README.md`, `CLAUDE.md`, `.gitignore` untouched). Example tests replaced by Pest 4 (`tests/Pest.php`). Pint included. Sanctum installed via `php artisan install:api`, `HasApiTokens` on `User`. `GET /api/v1/health` -> `{"status":"ok"}` with `tests/Feature/HealthTest.php`. `.env.example` lists the docs/10 backend variables with empty secret values.
- **How it was verified:** `php artisan test` -> 1 passed (2 assertions). `./vendor/bin/pint --test` -> passed. `php artisan serve --port=8123` + `curl localhost:8123/api/v1/health` -> `{"status":"ok"}`. Temporary `.env` deleted afterwards; nothing secret committed.
- **Problems:** none. The default `users` migration (integer id) is still the skeleton one; B-005 replaces it with the UUID version from docs/08.
- **Questions:** The skeleton keeps `package.json`, `vite.config.js` and `resources/` (Laravel defaults). The API only needs mail views; OK to remove the rest in a later task?

## Planner answers (2026-10-25)
- **Q1:** B-002 (PR #2) is merged into `v2-rebuild`. Branch B-003 to B-006 from `v2-rebuild` now. From now on, if a task needs an unmerged task, stack on its branch and say so in the PR instead of stopping.
- **B-002 question:** Yes. Add task B-007 to remove the unused Laravel frontend defaults (`package.json`, `vite.config.js`, `resources/js`, `resources/css`, welcome view). Keep mail views.
- **B-001 question:** Keeping the old README text under the notice is fine.

### 2026-10-24: B-005 Users table and email/password auth
- **Branch / PR:** `feat/B-005-auth` (PR into `v2-rebuild`)
- **What changed:** `users` migration rewritten to docs/08 (UUID id, nullable password, google_id, timezone, goal enum, heard_from, survey_done, streak fields; no remember_token). Sanctum `personal_access_tokens` and `sessions` now use UUID user ids. `User` uses `HasUuids`; only name/email/password/timezone are fillable; password and google_id hidden. `RegisterRequest`, `LoginRequest` (emails lower-cased), `UserResource`, `Api/V1/AuthController`. Routes: `POST /api/v1/auth/register`, `/auth/login` (throttle `auth`: 10/min per IP), `POST /auth/logout`, `GET /me` (Sanctum + throttle `api`: 120/min per user). Token expiry 30 days (`config/sanctum.php`). `/api/*` errors always render as JSON (401 instead of a redirect).
- **How it was verified:** `php artisan test` -> 15 passed (74 assertions) on sqlite, and the same 15 passed against Postgres 16 (Docker). `./vendor/bin/pint --test` -> passed. `migrate:fresh` on Postgres -> 6 migrations DONE; `users.id`, `personal_access_tokens.tokenable_id`, `sessions.user_id` are `uuid`. Tests cover register, duplicate email, validation, server-owned fields ignored (`id`, `user_id`, `current_streak`, `email_verified_at`), login, wrong password, unknown email, Google-only account, 30-day expiry, rate limit, me, 401 JSON, logout revokes only the current token, expired token rejected.
- **Problems:** a new user first serialised `current_streak: null` (DB defaults aren't on the in-memory model). Fixed with model `$attributes` defaults; covered by a test.
- **Questions:** Q3, Q4, Q5.

### 2026-10-24: B-003 GitHub Actions CI
- **Branch / PR:** `feat/B-003-ci` (PR into `v2-rebuild`)
- **What changed:** `.github/workflows/ci.yml`. Runs on every pull request and on pushes to `main` and `v2-rebuild`. PHP 8.3 (`shivammathur/setup-php`, `pdo_pgsql`), Composer cache keyed on `composer.lock`, Postgres 16 service, `.env` copied from `.env.example` + `key:generate`, then `pint --test` and `php artisan test`. `DB_CONNECTION=pgsql` and `DB_URL` are set as job env, which overrides the sqlite defaults in `phpunit.xml` (those `<env>` entries are not forced), so CI tests run against Postgres while local runs stay on in-memory sqlite.
- **How it was verified:** YAML parses. Locally ran the same steps: `composer install`, `cp .env.example .env`, `key:generate`, `pint --test` -> passed, `php artisan test` -> 1 passed. The Postgres part could not run locally (no Docker daemon in this environment); the PR's own CI run is the check for that ("Done when").
- **Problems:** none.
- **Questions:** none.

## Planner answers (2026-10-25, review 2)
- B-001, B-002, B-003, B-005 are merged and marked done. Good work.
- **Q3:** Verification email and password reset are task B-008. **Q4:** `docs/openapi.yaml` is task B-009. **Q5:** Confirmed: wrong password -> 422 with `errors.email`; min password 8; keep the response shapes and document them in B-009.
- B-004 (Docker/Render) is still open: finish it, but do not deploy.

### 2026-10-25: B-008 Email verification and password reset (Brevo)
- **Branch / PR:** `feat/B-008-email` (PR into `v2-rebuild`)
- **What changed:** Endpoints: `POST /auth/email/verify` (public, throttle `auth`), `POST /auth/email/resend` (signed in, throttle `verification` 3 per 10 min per user, no mail if already verified), `POST /auth/password/forgot` (same answer for unknown emails), `POST /auth/password/reset` (Laravel password broker; revokes all tokens). Register now sends the verification mail (a mail failure is reported, signup still succeeds). `EmailVerification` service signs `id|email|expires` with HMAC (APP_KEY), so links expire after 24 h and die when the email changes. `VerifyEmailMail`, `ResetPasswordMail`, neo-brutalist HTML layout on cream `#F5EDE6`, all text in `lang/en/mail.php` and `lang/en/auth_flow.php`. Mail transport by env: `MAIL_MAILER=log` (local/test, added to `.env.example`) or `brevo` via `symfony/brevo-mailer` (`Mail::extend`, key from `BREVO_API_KEY`). `MAIL_FROM_ADDRESS`/`MAIL_FROM_NAME` fall back to defaults when empty. `FRONTEND_URL` is now `config('app.frontend_url')`.
- **How it was verified:** `php artisan test` -> 31 passed (130 assertions) on sqlite and Postgres 16. `./vendor/bin/pint --test` -> passed. `gitleaks dir .` -> no leaks. Tests (with `Mail::fake()`): mail on register, register survives a mail failure, verify with the mailed link, tampered/expired/stale(email changed)/missing link rejected, resend, no resend when verified, resend throttle, resend needs auth, forgot sends a frontend link, unknown email same answer and no mail, reset works + tokens revoked + login with new password, invalid/reused/expired token rejected, password validation, both mails render with link and translated text, Brevo transport builds from config.
- **Problems:** `Mail::fake()` also swaps the container's mail manager, so the transport test lives in its own file.
- **Questions:** Q8 (real Brevo test, `MAIL_MAILER` in render.yaml), Q9 (frontend link paths).

### 2026-10-24: B-006 To-dos API
- **Branch / PR:** `feat/B-006-todos`, stacked on `feat/B-005-auth` (needs its users/auth), PR into `v2-rebuild`.
- **What changed:** `todos` migration (UUID id, `user_id` FK with cascade delete, `title` max 200, `category` enum of the 6 categories, nullable `due_date`/`done_at`, index on user+due_date). `Todo` model with `forToday` scope and computed `isOverdueOn`/`isOldOn` (overdue = due before today and not done; old = overdue more than 30 days). `TodoPolicy` (owner only), `TodayRequest` (date checked against the user's time zone), `StoreTodoRequest` (500 per user limit), `UpdateTodoRequest`, `TodoResource` (`overdue`, `old` flags). `TodoController` + routes: `GET /todos?date=`, `POST /todos`, `PATCH /todos/{id}`, `DELETE /todos/{id}`, `POST`/`DELETE /todos/{id}/done` (`{todo}` must be a UUID). Published `lang/en` and added the two new messages there.
- **How it was verified:** `php artisan test` -> 35 passed (153 assertions) on sqlite and on Postgres 16 (Docker). `./vendor/bin/pint --test` -> passed. Mutation check: making `TodoPolicy` always allow made the ownership test fail, so the test really guards access. Tests cover due today (done and not), undated not done, undated done hidden, overdue first + flag, old after 30 days, future hidden, date validation, create defaults, validation, `user_id` ignored, 500 limit, edit, delete, 404 for unknown/malformed id, done/undone, idempotent done, other users' to-dos not listed and 403 on edit/done/undone/delete, 401 without token, cascade on account delete.
- **Problems:** the Docker daemon had stopped while the session was idle; restarted it for the Postgres run.
- **Questions:** Q6, Q7.

### 2026-10-24: B-004 Dockerfile and Render blueprint (first attempt, blocked)
- **Branch / PR:** `feat/B-004-docker-render` (pushed, no PR yet)
- **What changed:** `Dockerfile` (composer stage + `php:8.3-apache`, `pdo_pgsql`, `opcache`, docroot `public/`). `docker/entrypoint.sh`: binds Render's `$PORT`, caches config/routes, runs `php artisan migrate --force` with 3 attempts (Neon wakes slowly), then exits 1 with a FATAL line if all fail. `render.yaml`: `loomora-api`, free plan, Docker, health check `/api/v1/health`, 11 env names from docs/10 with `sync: false` (no values). `.dockerignore` excludes `.env`, `vendor`, `legacy`, `docs`, `tests`.
- **How it was verified:** `render.yaml` checked against docs/10: all 11 names, no values. Composer stage of the build succeeds. The apt stage cannot run here (see Q2), so `docker build .` is NOT verified.
- **Problems:** Docker Hub returned 429 (rate limit); images were pulled from `mirror.gcr.io` and tagged locally. A local-only Dockerfile copy with the sandbox proxy CA was used for testing; it is not committed.
- **Questions:** Q2.

### 2026-10-25: B-004 Dockerfile and Render blueprint (finished)
- **Branch / PR:** `feat/B-004-docker-render` (PR into `v2-rebuild`)
- **What changed:** Added a `docker` job to `.github/workflows/ci.yml`: builds the image, starts it against a Postgres 16 service and waits for `GET /api/v1/health`, then starts it with a wrong `DB_URL` and checks it exits non-zero with the `FATAL: migrations failed` line. Dockerfile, entrypoint, `render.yaml`, `.dockerignore` unchanged from the first attempt. Nothing deployed.
- **How it was verified:** Locally: `config:cache` and `route:cache` succeed; ran the entrypoint script (Apache paths pointed at temp files) against Postgres 16 -> config and routes cached, all 5 migrations DONE, then the server command ran; with a wrong `DB_URL` -> 3 attempts, `FATAL: migrations failed after 3 attempts, refusing to start`, server command never ran; `$PORT` rewrite gives `Listen 10000` / `<VirtualHost *:10000>`. `docker build .` itself runs in CI (this session's network blocks the Debian mirror), so the PR's `docker` job is the "Done when" check.
- **Problems:** none new.
- **Questions:** none.

### 2026-10-25: B-007 Remove unused Laravel frontend defaults
- **Branch / PR:** `feat/B-007-api-only` (PR into `v2-rebuild`)
- **What changed:** Deleted `package.json`, `vite.config.js`, `resources/js/*`, `resources/css/app.css`, `resources/views/welcome.blade.php` and the `/` web route (`routes/web.php` now only has a comment). Kept `resources/views/` (with `.gitkeep`) for the mail templates coming in B-008; Laravel's own mail views live in `vendor/`. Removed the `npm install` / `npm run build` steps from the Composer `setup` script, and `composer dev` now just runs `php artisan serve` (it used `npx concurrently` and Vite).
- **How it was verified:** `composer validate` -> valid. `php artisan test` -> 15 passed. `./vendor/bin/pint --test` -> passed. `php artisan serve` + `curl /api/v1/health` -> `{"status":"ok"}`; `curl /` -> 404.
- **Problems:** first serve check gave `GET /` 500 because my `routes/web.php` edit had not been applied (a chained shell command stopped early); fixed and re-checked.
- **Questions:** none.

### 2026-10-25: B-009 OpenAPI contract file
- **Branch / PR:** `feat/B-009-openapi` (PR into `v2-rebuild`). Docs only; it also documents the endpoints from PR #5 (to-dos, B-006) and PR #8 (email/password, B-008), which are still in review.
- **What changed:** `docs/openapi.yaml` (OpenAPI 3.1): `/health`, `/auth/register`, `/auth/login`, `/auth/logout`, `/auth/email/verify`, `/auth/email/resend`, `/auth/password/forgot`, `/auth/password/reset`, `/me`, `/todos` (GET, POST), `/todos/{todo}` (PATCH, DELETE), `/todos/{todo}/done` (POST, DELETE). Bearer auth, shared error responses (401, 403, 404, 422, 429 with `Retry-After`), request/response examples, rate limits and the documented shapes (`{token, expires_at, user}` vs `{data: user}`). CLAUDE.md: new "API contract" section (update openapi.yaml in the same PR, lint command, response shapes).
- **How it was verified:** `npx @redocly/cli@1.34.5 lint docs/openapi.yaml` -> "Your API description is valid", 2 warnings left on purpose: server URL is localhost (no production URL yet) and `/health` has no 4xx response (it has none).
- **Problems:** a `: ` inside a description broke YAML parsing; quoted it.
- **Questions:** none. If PR #5 or #8 changes during review, this file needs the same change.

### 2026-10-25: B-010 Schedule items API
- **Branch / PR:** `feat/B-010-schedule-items`, stacked on `feat/B-009-openapi` (PR #9) so the contract is updated in the same PR (CLAUDE.md rule). PR into `v2-rebuild`.
- **What changed:** `schedule_items` migration (UUID id, `user_id` FK cascade, `title` max 200, `category` enum, `start_time`/`end_time` time, `days` jsonb, `starts_on`, nullable `ends_on`). `ScheduleItem` model + factory, `User::scheduleItems()`. `ScheduleItemPolicy` (owner only). `StoreScheduleItemRequest` / `UpdateScheduleItemRequest` sharing rules: HH:MM times, start < end, days non-empty, distinct, 0 to 6, `ends_on` >= `starts_on`, 100 per user; edits are checked against stored values. `ScheduleItemResource` (times as HH:MM, days sorted). Routes: `GET`/`POST /schedule/items`, `PATCH`/`DELETE /schedule/items/{item}` (`{item}` must be a UUID). Messages in `lang/en/schedule.php`. `docs/openapi.yaml` updated (paths, `Time`, `Weekdays`, `ScheduleItem` schemas).
- **How it was verified:** `php artisan test` -> 30 passed (144 assertions) on sqlite and Postgres 16. `./vendor/bin/pint --test` -> passed. Redocly lint -> valid (same 2 expected warnings). Mutation check: policy always-allow makes the ownership test fail. Tests: create for several days, defaults (starts_on in user time zone across the UTC date line, category), explicit dates, start >= end rejected, validation of days/times/title/category/dates, `user_id` ignored, 100 limit, list only mine in time order, edit all repeats (checked against stored times), delete, 404 unknown/malformed id, 403 on another user's item, 401 without token, cascade on account delete.
- **Problems:** none.
- **Questions:** Q10, Q11.

### 2026-10-24: B-011 Schedule occurrences, exceptions, check-ins, now/next
- **Branch / PR:** `feat/B-011-schedule-occurrences` (PR into `v2-rebuild`). **Stacked on `feat/B-010-schedule-items` (PR #10, unmerged)**; merge B-010 first, then this diff shrinks to B-011 only.
- **What changed:** migrations + models for `schedule_exceptions` and `schedule_checkins` (UUID, cascade on item delete, unique (item, date)). `ScheduleService`: `forDate`, `forRange`, `nowAndNext`, `matchesRule` (docs/08 rules 4, 6, 7; weekday 0 = Monday). Endpoints: `GET /schedule/day?date=`, `/schedule/week?start=`, `/schedule/now?date=&time=`, `PUT|DELETE /schedule/items/{id}/exceptions/{date}`, `POST|DELETE /schedule/items/{id}/checkins/{date}`, `POST /schedule/copy-day`. Occurrence shape: `{item_id, date, title, category, start_time, end_time, done, overridden}`. Day returns `{date, data: [...]}`, week returns `{start, data: [{date, occurrences}]}` (7 days), now returns `{now, next}`, each an occurrence or null.
- **How it was verified:** `pint --test` passed; `php artisan test` -> 58 passed (280 assertions) on sqlite and the same 58 on local Postgres 16. 28 new tests cover weekday match, starts_on/ends_on inclusive, ordering, skip, override (full and title-only), restore, replacing an exception, check-in toggle and idempotency, now/next (start inclusive, end exclusive, Free, nothing more today, skipped ignored, overrides used), time zone checks incl. near-midnight UTC, copy-day, cross-user 403, cascade on item delete.
- **Problems:** none. `docs/openapi.yaml` updated with all B-011 endpoints; `npx @redocly/cli lint docs/openapi.yaml` is valid. Also: B-004..B-010, B-014, B-015 already have open PRs but `v2-rebuild`'s TASKS.md still lists them `todo`, so a scheduled run starting from `v2-rebuild` would redo them. Please merge or mark them.
- **Questions:**
  - **Q12:** "Free" and "Nothing more today" are returned as `null` (`now`/`next`); the client supplies the text via i18n. OK?
  - **Q13:** `copy-day` is read as: every item that runs on `from_weekday` also runs on `to_weekdays` (edits the repeat definitions, no new rows). Is that the intended meaning?
  - **Q14:** Exceptions and check-ins are only allowed on dates where the item actually occurs (else 422). Check-ins on future dates are allowed. Should future check-ins be refused?
  - **Q15:** `/schedule/now` rejects a `date` more than 1 day from the user's today (docs/09 "checked against the user's time zone"). `/day` and `/week` accept any date.

### 2026-10-24: B-012 Streak API
- **Branch / PR:** `feat/B-012-streak` (PR into `v2-rebuild`). **Stacked on B-011 (`feat/B-011-schedule-occurrences`, PR #13, which sits on B-010) and merges B-006 (`feat/B-006-todos`, PR #5)**, because it needs to-dos and the schedule. Merge #5 and #10 to #13 first; this diff then shrinks to B-012. Merge conflicts in `routes/api.php`, `User.php`, `PROGRESS.md` were resolved by keeping both sides.
- **What changed:** `StreakService` (rule 8): walks back from yesterday, a counted day adds 1, a planned day with no check-off breaks, an empty day is skipped, today is never judged and adds 1 once counted. Counted = a to-do `done_at` on that local day (user time zone) or a schedule check-in with that `date`. Planned = a to-do due that day or a (non-skipped) schedule occurrence. Stores `current_streak`, `longest_streak` (never lowered), `last_streak_date`. `GET /streak?date=` returns `{data: {current_streak, longest_streak, today_counted}}`. Recomputed on to-do done/undone and on schedule check-in/undo (using the server's local "today" for the user). `docs/openapi.yaml` has `/streak`.
- **How it was verified:** `pint --test` passed; `php artisan test` -> 101 passed (421 assertions) on sqlite and on local Postgres 16; openapi lint valid. 23 new tests: zero, today counted, consecutive days, today not judged, undated to-do, schedule check-in, planned-day break, skipped empty days, schedule planned day, skip exception, other users ignored, time zones (UTC+7 midnight edge both ways, UTC-7), stored values, longest kept, endpoint, hooks on to-do and schedule check-off/undo, `/me`.
- **Problems:** none.
- **Questions:**
  - **Q16:** A schedule check-in counts on the occurrence `date`, not on the day it was tapped (a late check-in for yesterday counts for yesterday). To-dos count on the `done_at` local day. OK?
  - **Q17:** Overdue to-dos do not make older days "planned"; only a to-do whose `due_date` is that day does. Undated to-dos never plan a day. OK?
  - **Q18:** The look-back is capped at 400 days, so a current streak is at most 401; `longest_streak` is kept separately and never lowered.

### 2026-10-24: B-013 Guest data import
- **Branch / PR:** `feat/B-013-import` (PR into `v2-rebuild`). **Stacked on B-012 (`feat/B-012-streak`, PR #14)**, which sits on B-011 (#13), B-010 (#10) and includes B-006 (#5). Merge those first.
- **What changed:** `POST /import` with `ImportRequest` (all validation and ownership/limit checks before any write), `ImportService` (one `DB::transaction`), `ImportController`, `lang/en/import.php`. Payload: `todos`, `schedule_items`, `exceptions`, `checkins`, every row with its client UUID (`exceptions`/`checkins` point at `schedule_item_id`). Response `{data: {todos|schedule_items|exceptions|checkins: {created, skipped}}}`. Existing rows (same id, or same item+day for exceptions/check-ins) are left untouched and counted as skipped, so a repeat creates nothing and never overwrites newer server edits. Streak is recomputed once after the import. `docs/openapi.yaml` has `/import`.
- **How it was verified:** `pint --test` passed; `php artisan test` -> 133 passed (572 assertions) on sqlite and on local Postgres 16; openapi lint valid. 32 new tests: success with ids kept, visible via normal endpoints, partial/empty payload, starts_on default, streak recompute, repeat import (no duplicates, no overwrite, same-day exception/check-in skipped), invalid rows write nothing (every row kind), duplicate ids/days, forced mid-write failure rolls everything back, limits (500 to-dos / 100 items counting existing, payload cap), other users' ids refused for all four kinds, items of other users, `user_id` from client ignored.
- **Problems:** none.
- **Questions:**
  - **Q19:** On a repeat import an existing row is skipped, not updated ("server copy wins"). OK, or should the import update rows the user already has?
  - **Q20:** Imported exceptions and check-ins are not required to fall on a date the item occurs (guest data may predate later edits to `days`); they only need a valid date and an item. Should they be?
  - **Q21:** The whole import is refused (422) if it would pass 500 to-dos or 100 items, rather than importing part. Payload caps: 5000 exceptions, 10000 check-ins.

### 2026-10-25: B-015 Google sign-in (code only)
- **Branch / PR:** `feat/B-015-google`, stacked on `feat/B-009-openapi` (PR #9) for the contract. PR into `v2-rebuild`.
- **What changed:** `laravel/socialite` added; `config/services.php` `google` block (env names only). `GoogleAuthController`: `GET /auth/google/redirect?intent=sign_in|sign_up` (stateless, encrypted expiring state, scopes openid/email/profile), `GET /auth/google/callback` (errors `account_not_found` / `account_already_exists` per intent, plus `email_not_verified` and `google_failed`; links `google_id`, marks email verified, creates Google-only users with no password), redirect to the frontend with a 64-char one-time code stored hashed in the cache for 5 minutes; `POST /auth/google/exchange` (code -> `{token, expires_at, user}`, single use via `Cache::pull`). No logging of tokens or codes. Routes under the `auth` throttle. `config('app.frontend_url')` added (also added in PR #8; trivial conflict for whichever merges second). Messages in `lang/en/google.php`. `docs/openapi.yaml` updated.
- **How it was verified:** `php artisan test` -> 28 passed (149 assertions) on sqlite and Postgres 16, with a mocked Socialite provider. `./vendor/bin/pint --test` -> passed. Redocly lint -> valid (2 new warnings: the two Google redirect endpoints have no 2xx, they only redirect). `grep` shows no logging calls in the controller. Tests: redirect builds a Google URL with client id and encrypted intent/time zone; intent validation; sign-up creates a Google-only verified user; sign-up when account exists; sign-in when none exists; sign-in links an existing email account (case-insensitive) and verifies it; lookup by google_id when email changed; unverified Google email refused; bad/expired/forged state and Google `error` fail safely; Google token failure fails safely; exchange works once; expired/unknown/short code rejected; Google-only user cannot use password login.
- **Problems:** none.
- **Questions:** Q14.

### 2026-10-25: B-014 Feedback and account endpoints
- **Branch / PR:** `feat/B-014-feedback-account`, stacked on `feat/B-009-openapi` (PR #9) for the contract. PR into `v2-rebuild`.
- **What changed:** `feedback` table (UUID, nullable `user_id` FK cascade, message, created_at) + `Feedback` model. `POST /feedback` (guests or signed in, throttle `feedback` 10/hour): stores the row, then emails `FEEDBACK_TO_EMAIL` (`config('services.feedback.to')`) as plain text with Reply-To; a mail failure is reported but the row stays. `PATCH /me` (name, timezone only). `POST /me/survey` (goal enum + heard_from, both optional; always sets `survey_done`). `DELETE /me` (password confirmation) -> `User::deleteWithData()` in one transaction: tokens, password reset rows, sessions, then the user (FK cascades remove feedback, and to-dos/schedule once those PRs land). Messages in `lang/en/account.php`. `docs/openapi.yaml` updated.
- **How it was verified:** `php artisan test` -> 29 passed (147 assertions) on sqlite and Postgres 16. `./vendor/bin/pint --test` -> passed. Redocly lint -> valid. The "no rows behind" test walks every table in the schema and checks no `user_id`, `tokenable_id` or `email` still points at the deleted user, while another user's token and feedback survive.
- **Problems:** the plain-text feedback email HTML-escaped `<`, `&` and quotes; switched the text template to raw output and added a test with `&` and quotes.
- **Questions:** Q12 (B-011 to B-013 hold), Q13.

## Planner review (2026-10-25)
- B-004 to B-014 reviewed and merged (B-015 pending a conflict). Code is clean: no debug leftovers, no client-supplied `user_id`, tests green in CI. Good work.
- Gap found: CORS is not configured, so a browser on Vercel cannot call the API. Added B-016. Also added B-017 (static analysis) and B-018 (README and DEPLOY.md).

### 2026-10-25: B-017 Static analysis and unused-code check
- **Branch / PR:** `feat/B-017-larastan` (PR into `v2-rebuild`)
- **What changed:** `larastan/larastan` ^3 (PHPStan 2) dev dependency; `phpstan.neon` at level 6 over `app`, `bootstrap/app.php`, `config`, `database`, `routes`. CI runs PHPStan after Pint. Fixes for every finding: typed `@property` docblocks on all models (date casts now Carbon), generic `HasFactory`, `@return array<int, Closure>` on FormRequest `after()` hooks, generic `ImportService::fill()` and `setAttribute()` for id/created_at, `User` narrowing before `associate()`, a typed `GoogleProvider` helper for `stateless()`, typed import payload before `collect()`, removed unnecessary nullsafe calls. Unused code: removed `lang/en/pagination.php` and `lang/en/passwords.php` (no references; framework defaults remain); no unused custom translation keys; policies look unreferenced to grep but are auto-discovered.
- **How it was verified:** CI: Pint, PHPStan (0 errors) and tests (175) green, Docker job green. Locally: Pint passed, 175 tests on sqlite and Postgres 16. First CI run found 487 errors (about 440 from Pest closures, 47 in app code); second run 12; third run 0.
- **Problems:** this session cannot download new packages from GitHub anymore ("Could not authenticate against github.com"), so Larastan was added with `composer require --dev --no-install` and PHPStan only ran in CI. Pest tests are excluded from analysis because `$this` inside a Pest closure is the test case, which PHPStan cannot see; they still run as tests.
- **Questions:** none.

### 2026-10-25: B-016 Production hardening (CORS, headers, config)
- **Branch / PR:** `feat/B-016-hardening` (PR into `v2-rebuild`)
- **What changed:** `config/cors.php` published: only `api/*`, origins read from `FRONTEND_URL` (comma-separated, trailing slashes trimmed), methods GET/POST/PUT/PATCH/DELETE/OPTIONS, headers Accept/Authorization/Content-Type/X-Requested-With, exposes `Retry-After`, no credentials (bearer tokens), 24 h preflight cache. `SecurityHeaders` middleware (nosniff, frame DENY, no-referrer, CSP `default-src 'none'`, HSTS over HTTPS) appended globally. `trustProxies(at: '*')` so Render's `X-Forwarded-Proto` gives correct `https` URLs. `HealthController`: `GET /api/v1/health` unchanged and DB-free; `?deep=1` runs `select 1` and returns 503 `{status: error, database: unavailable}` on failure. API errors were already JSON (B-005); test added that a 404 with debug off has no trace. `.env.example` comments for `APP_DEBUG` and `FRONTEND_URL`. `docs/openapi.yaml` health updated.
- **How it was verified:** `php artisan test` -> 172 passed (736 assertions) on sqlite and Postgres 16. `./vendor/bin/pint --test` -> passed. Redocly lint -> valid. Tests: allowed origin passes a PATCH preflight (no credentials header); second listed origin allowed; other origin gets no `Access-Control-Allow-Origin` on preflight or GET; comma-separated `FRONTEND_URL` parsing; security headers; HSTS only when `X-Forwarded-Proto: https`; 404 JSON without trace when debug is off; plain health never queries the DB; deep health ok; deep health 503 when the DB fails.
- **Problems:** `env()` ignores `putenv()`, so the parsing test sets `$_SERVER`/`$_ENV` and restores them.
- **Questions:** Q15.

### 2026-10-25: B-018 README and deployment guide
- **Branch / PR:** `feat/B-018-readme-deploy` (PR into `v2-rebuild`)
- **What changed:** `README.md` rewritten for the API: what Loomora is, stack table, run locally without Docker (SQLite or Postgres) and with Docker (Postgres container + image), how to run tests/Pint/PHPStan/Redocly, environment variable table (12 names from `render.yaml` + `APP_DEBUG`, meaning only, no values), links to `docs/openapi.yaml` and `docs/DEPLOY.md`, docs 08-10 added to the doc list. New `docs/DEPLOY.md`: click-by-click Neon (US region, direct connection, no `-pooler`), Brevo (verified sender, API key), Google (same client ID, new secret, delete old secret, redirect `https://<api-host>/api/v1/auth/google/callback`), Render (Blueprint from `render.yaml`, generating `APP_KEY`, every env var, no `APP_DEBUG`), first-deploy checks (logs, health, `?deep=1`, register + email, Google, CORS) and free-plan notes.
- **How it was verified:** a script checked that all 12 `render.yaml` names appear in both README and DEPLOY.md, and that `.env.example` has no name missing from `render.yaml` (besides local-only APP_NAME/APP_ENV/APP_DEBUG/LOG_*). Confirmed Laravel accepts Neon's `postgresql://...?sslmode=` URL form (connected to local Postgres 16 with that scheme). `php artisan test` -> 175 passed on sqlite and Postgres; Pint passed (docs-only change).
- **Problems:** none. The README mentions `./vendor/bin/phpstan`, which arrives with B-017 (PR #17).
- **Questions:** none.

## Planner note (2026-11-19)
- B-019 to B-025 added (R2 and R1 leftovers). B-022 contains a question for the planner about hard-deleting old soft-deleted to-dos; do not add a purge command until it is answered.
- R3 and R4 backend tasks will be written from docs/research/daycraft-task-prompts.md (DC-30 to DC-52) after R2 is merged.

### 2026-11-19: B-019 Subtasks, priority and notes on to-dos
- **Branch / PR:** `feat/B-019-subtasks-priority-notes` (PR into `v2-rebuild`)
- **What changed:** migration adds `todos.notes` (text null), `todos.priority` (enum low/normal/high, default normal) and `todos.parent_id` (uuid null, self foreign key, cascade). `Todo` gets `parent`/`subtasks` relations, a `topLevel` scope and `markDone()` (parent and its open subtasks in one transaction). `POST /todos` accepts `notes`, `priority`, `parent_id`; `PATCH` accepts `notes`, `priority`; shared field rules in `TodoRules`. The Today list shows top-level to-dos with nested `subtasks` (creation order); every Todo response has `priority`, `notes`, `parent_id`, `subtasks`. `POST /import` accepts the three fields; parents may come after their subtasks in the payload (sorted before writing). openapi updated (new `Priority` schema). Decisions I1 to I3.
- **How it was verified:** `vendor/bin/pest` -> 210 passed (911 assertions) on SQLite (25 new: 19 in `TodoSubtaskTest`, 6 in `ImportTest`). `./vendor/bin/pint --test` -> passed. `vendor/bin/phpstan analyse` -> no errors. `npx @redocly/cli lint docs/openapi.yaml` -> valid (same 4 warnings as before).
- **Problems:** this machine's PHP has `pdo_sqlite` off and no `.env`, so tests ran as `APP_KEY=... php -d extension=pdo_sqlite vendor/bin/pest` (the 210 "warnings" are the missing `.env`). The local Postgres does not take the CI credentials, so Postgres is checked by CI only.
- **Questions:** Q16.

### 2026-11-19: B-020 Repeating to-dos
- **Branch / PR:** `feat/B-020-repeating-todos`, stacked on `feat/B-019-subtasks-priority-notes` (B-019 not merged yet). Pushed, no PR opened (asked not to).
- **What changed:** migration adds `todos.repeat_rule` (jsonb null) and `todos.next_todo_id` (self foreign key, null on delete). `Todo` normalizes the rule (daily, or weekly with sorted days 0-6). New `RepeatTodoService::checkOff()` marks done and, the first time, creates the next to-do in the same transaction (fields, rule and undone subtask copies; due date per DECISIONS I4). Validation: the rule shape (`TodoRules::repeatRuleRules`, shared with import), a repeating to-do needs a due date on create and edit, a subtask cannot repeat (finishes the B-019 rule). Resource returns `repeat_rule` and `next_todo_id`. `POST /import` accepts both (links set after all rows exist). openapi: new `RepeatRule` schema and the check-off behaviour.
- **How it was verified:** `vendor/bin/pest` -> 234 passed (1013 assertions) on SQLite, 24 new in `RepeatTodoTest`: daily, weekly across the week boundary (Saturday -> Monday) and same weekday next week, 00:30 in Asia/Phnom_Penh (UTC date still the day before; temporarily switching the service to UTC makes this test fail), overdue and early check-off, toggling twice creates one, missing due date 422 (create, clearing it on edit, adding a rule to an undated to-do), subtasks copied undone in order, bad rules, subtask cannot repeat, import linking and errors. `./vendor/bin/pint --test` passed, `vendor/bin/phpstan analyse` no errors, Redocly lint valid (same 4 warnings).
- **Problems:** same local setup as B-019 (tests run with `php -d extension=pdo_sqlite` and a throwaway `APP_KEY`; Postgres is checked by CI only). The B-019 author fix needed a one-time `git push --force-with-lease` on that branch, approved by Danish in this session.
- **Questions:** Q17.

### 2026-11-19: B-021 In-app reminders for to-dos
- **Branch / PR:** `feat/B-021-reminders` from `v2-rebuild`. Pushed, no PR opened (asked not to).
- **What changed:** migration adds `todos.remind_at` and `todos.remind_dismissed_at` (timestamptz null) and an index on `(user_id, remind_at)`. `Todo` stores both in UTC whatever offset is sent, clears the dismissal whenever `remind_at` changes (model `saving` hook), and gets `dismissReminder()`, `snoozeReminder()` and a `dueReminders` scope. New `ReminderController`: `GET /reminders/due` (undone, not dismissed, `remind_at <= now`, oldest first, max 50), `POST /todos/{todo}/reminder/dismiss`, `POST /todos/{todo}/reminder/snooze {minutes: 5|10|30|60}`; another user's to-do is a 404 via the new `TodoPolicy::remind`. `POST`/`PATCH /todos` accept `remind_at` (ISO 8601 with offset, shared rule `TodoRules::dateTimeRules`); not on subtasks (422). `POST /import` accepts `remind_at` and `remind_dismissed_at`. The resource returns `remind_at`. A repeat's next to-do does not copy the reminder. Postgres connection now sets `timezone: UTC`. openapi: new `Reminders` tag, three paths, `RemindAt` schema, `remind_at` on `Todo`, `TodoInput`, PATCH and import. Decisions I6, I7. "Deleted" to-dos are hard-deleted until B-022, so they drop out by themselves; B-022's soft-delete scope will cover the due list automatically.
- **How it was verified:** `vendor/bin/pest` -> 265 passed (1135 assertions) on SQLite, 31 new in `ReminderTest`: offset converted to UTC, milliseconds accepted, no-offset values 422, clearing, subtask 422 (create, edit, snooze, import), dismissal cleared only when `remind_at` changes, due list order and the `<= now` edge, done/dismissed/deleted/other user's excluded, max 50, dismiss (kept time, idempotent, 404 other user and unknown id), snooze 5/10/30/60 (shows up again after the snooze) and 0/15/120/-5/'ten'/null -> 422, 404 other user, repeat does not copy, import in UTC. `./vendor/bin/pint --test` passed, `vendor/bin/phpstan analyse` no errors, `npx @redocly/cli lint docs/openapi.yaml` valid (same 4 warnings as before).
- **Problems:** same local setup as B-019/B-020 (tests run with `php -d extension=pdo_sqlite` and a throwaway `APP_KEY`; Postgres, including the `timestamptz` columns and the new `timezone` setting, is checked by CI only). Laravel's `date_format` rule compares by re-formatting, so it rejects `Z` against `P`; used `date` plus an ISO 8601 regex instead.
- **Questions:** Q18.

### 2026-11-19: B-022 To-do soft delete and restore
- **Branch / PR:** `feat/B-022-soft-delete`, stacked on `feat/B-021-reminders` (PR #22, not merged yet) because both change the Todo model, resource and openapi. PR into `v2-rebuild`.
- **What changed:** migration adds `todos.deleted_at`. `Todo` uses `SoftDeletes`; `deleteWithSubtasks()` soft-deletes the to-do and its live subtasks with one timestamp and clears `next_todo_id` on a to-do pointing at it; `restoreWithSubtasks()` brings back the to-do and the subtasks with that timestamp. `DELETE /todos/{todo}` uses it (204). New `POST /todos/{todo}/restore` (`TodoRestoreController`): 200 within 7 days, 410 after, 404 for another user or unknown id, 422 for a subtask whose parent is still deleted. Import: the "already has this id" check and the "id belongs to another account" check now include deleted rows (no primary key clash). Existing delete tests now use `assertSoftDeleted`. No purge command (see Q19). openapi and DECISIONS I8 updated.
- **How it was verified:** NOT run (this session cannot install Composer packages: "Could not authenticate against github.com"). `php -l` on every changed PHP file and a YAML parse of `docs/openapi.yaml` only. `tests/Feature/TodoRestoreTest.php` (hidden from lists, 404 on a second delete, limit, `next_todo_id` cleared, restore with subtasks, earlier-deleted subtask stays deleted, 7 days vs 8 days (410), other user 404, not-deleted is a no-op, subtask under deleted parent 422, reminders, import, account deletion leaves no rows) is written but unexecuted. Pint, PHPStan and Redocly did not run either. CI on the PR is the real check.
- **Problems:** no local test run (above); `npx` downloads were also denied.
- **Questions:** Q19.

### 2026-11-19: B-023 Time format and week start preferences (steps 1 and 3; step 2 waits on Q20)
- **Branch / PR:** `feat/B-023-preferences`, stacked on `feat/B-022-soft-delete` (PR #23) which is stacked on `feat/B-021-reminders` (PR #22). PR into `v2-rebuild`.
- **What changed:** migration adds `users.time_format` (enum `12h|24h`, default `24h`) and `users.week_starts_on` (smallint, default 1 = Monday, 7 = Sunday). `User` constants, model defaults (so a fresh user serialises correctly) and fillable. `PATCH /me` accepts both (`12h|24h`; integer 1 to 7); `UserResource` returns both. `timezone` already used the PHP identifier list (`timezone:all`), so it is unchanged. openapi: `User` schema, the `PATCH /me` body and examples.
- **How it was verified:** `php -l` and a YAML parse only; the Composer packages cannot be installed in this session, so Pest, Pint, PHPStan and Redocly did not run here. `tests/Feature/PreferencesTest.php` covers the defaults (also after registering), saving both, changing one at a time, days 1 to 7, and 422 for `time_format: 'x'`, a number, null, `week_starts_on` 8, 0, -1, text and 1.5, plus a good and bad time zone. CI on the PR is the check.
- **Problems:** step 2 (fixture file and its test) is not done, see Q20. The "Done when" line "every fixture case" is therefore open.
- **Questions:** Q20.

### 2026-11-19: B-024 Daily intention API
- **Branch / PR:** `feat/B-024-daily-intention`, stacked on `feat/B-023-preferences` (PR #24, stacked on #23 and #22). PR into `v2-rebuild`.
- **What changed:** table `daily_intentions` (uuid, `user_id` cascade, `local_date`, `text` 200, timestamps, unique `(user_id, local_date)`), `DailyIntention` model, `User::dailyIntentions()`. `GET` and `PUT /days/{date}/intention` (`DailyIntentionController`): `{data:{date, text}}`, `text` null when none; PUT upserts, an empty or blank text deletes the row. `{date}` must be a real `Y-m-d` within 366 days of the user's own today, either direction (`IntentionDateRequest`, `SaveIntentionRequest`), else 422. `POST /import` accepts `daily_intentions` (`date`, `text`; one per day, idempotent) and returns `daily_intentions: {created, skipped}`. openapi: new Days tag, both operations, the import body and response, `IntentionResponse`.
- **How it was verified:** `php -l` and a YAML parse only; Composer packages cannot be installed in this session, so Pest, Pint, PHPStan and Redocly did not run here. `tests/Feature/DailyIntentionTest.php` covers put then get, a second put updating the same row, empty / blank / null deleting, text length (200 ok, 201 and missing 422), the 366-day window both ways and measured from the user's own today (00:30 in Phnom Penh), bad dates, another user's data untouched and unseen, 401, deletion with the account, and import (twice leaves one row, server copy wins, bad rows write nothing, duplicate days 422). CI on the PR is the check.
- **Problems:** no local test run (above).
- **Questions:** Q21.

### 2026-11-19: B-025 `has_password` on the user
- **Branch / PR:** `feat/B-025-has-password`, stacked on `feat/B-024-daily-intention` (PR #25, stacked on #24, #23, #22). PR into `v2-rebuild`.
- **What changed:** `UserResource` returns `has_password` (true when the account has a password, false for Google-only accounts); the hash itself stays hidden. It appears everywhere the user is returned (`/me`, `PATCH /me`, register, login, Google exchange). openapi: `User` schema (required) and the examples.
- **How it was verified:** `php -l` and a YAML parse only; Composer packages cannot be installed in this session, so Pest, Pint, PHPStan and Redocly did not run here. `tests/Feature/HasPasswordTest.php`: an email account is true, a Google-only account (no password, with a Google id) is false and exposes neither `password` nor `google_id`, and the field is present in the login response and `PATCH /me`. CI on the PR is the check.
- **Problems:** no local test run (above).
- **Questions:** none.


### 2026-11-19: B-026 Repeating to-do keeps its reminder time
- **Branch / PR:** `feat/B-026-repeat-reminder` from `v2-rebuild` (PR into `v2-rebuild`).
- **What changed:** `RepeatTodoService::createNext()` sets the next to-do's `remind_at` to the old one plus the number of days the due date moved (null when there was none); `remind_dismissed_at` is not copied; copied subtasks get no reminder. The old ReminderTest case "does not copy the reminder" is replaced by 8 cases in `RepeatTodoTest` (daily, weekly across the week boundary, reminder one hour before a 09:00 due time, overdue jump to today, no reminder, dismissal not carried, 00:30 in Asia/Phnom_Penh, subtasks without reminder). DECISIONS I7 and the check-off text in `docs/openapi.yaml` updated.
- **How it was verified:** `php -l` on changed PHP files and a YAML parse of `docs/openapi.yaml` only. `composer install` times out in this session (GitHub packages cannot be downloaded through the proxy), so Pest, Pint, PHPStan and Redocly did NOT run here. CI on the PR is the real check.
- **Problems:** no local test run (above). The shift is whole 24 h steps in UTC (matches "same distance in UTC"); in a zone with daylight saving the local reminder time shifts by an hour across the change.
- **Questions:** Q22: should the shift keep the local clock time across a daylight-saving change (shift in the user's zone) instead of the UTC distance? Current choice follows the "Done when" wording.

### 2026-11-19: B-027 Local-date helper and fixture cases
- **Branch / PR:** `feat/B-027-local-date`, stacked on `feat/B-026-repeat-reminder` (PR #28, not merged yet) because both change `RepeatTodoService`. PR into `v2-rebuild`.
- **What changed:** new `App\Support\LocalDate` with `forUser`, `todayFor`, `rangeUtc` and one extra helper, `startOfDay` (midnight of a Y-m-d in the user's zone, used by `rangeUtc` and the requests' `localDate()`). Replaced the inline local-date code in `StreakService`, `TodayRequest`, `IntentionDateRequest`, `RepeatTodoService`, `ScheduleNowRequest`, `StoreScheduleItemRequest`, `ImportService` and `TodoResource` (no `now($user->timezone)` or `CarbonImmutable::now($tz)` is left in `app/`). No behaviour change intended. Added `tests/Fixtures/local-date-cases.json` (Phnom Penh 00:30 local, Kolkata 23:59 and 00:01, Los Angeles 17:00, New York spring-forward day = 23 h and fall-back day = 25 h) and `tests/Feature/LocalDateTest.php`, which runs every case through `forUser`, `todayFor` and `rangeUtc`.
- **How it was verified:** `php -l` on every changed file. The fixture's expected values were computed with PHP's native `DateTime` (independent of Carbon). Pest, Pint, PHPStan and Redocly did NOT run here (`composer install` cannot download packages in this session; openapi is untouched). CI on the PR is the real check.
- **Problems:** no local test run (above). If CI shows a failure from Carbon 3 returning float day diffs, the replaced comparisons use the same values as before.
- **Questions:** none.

- **Planner answers (2026-11-19, review 7):** B-026 and B-027 merged and done. **Q22:** keep the UTC-distance shift; Cambodia has no daylight saving, so no change now. Revisit only if a DST region becomes a target.

### 2026-11-20: B-028 Account security and deletion integrity

- Branch `feat/B-028-account-security` from `v2-rebuild` at `8442cbb`. Reviewed the local QA-001 report, including QA-004.
- Eloquent can cancel a model delete by returning `false`. `User::deleteWithData()` previously ignored that result, committed token, reset-token and session cleanup, and returned `204` while the account survived. A test-only deletion listener confirmed the partial cleanup before the fix. The transaction now rolls back and the API returns a JSON `500` on cancellation.
- The tests verify JSON `401` for missing or invalid bearer tokens, password confirmation, the signed-in account as the deletion target, and cascades through to-dos (including soft-deleted subtasks), schedules, exceptions, check-ins, intentions and feedback. Both deleted-account tokens return `401` and the other account keeps its data and access. Existing coverage verifies logout revokes only its current token, expired tokens return `401`, invalid login credentials return `422`, and to-dos, schedules, reminders, intentions and imports preserve ownership boundaries.
- `docs/openapi.yaml` records deletion rollback and the existing rate-limit response on deletion and logout. `docs/09-api-design.md` now describes password-confirmed deletion and the current Google-only `422` response.
- `php vendor/bin/pest` on disposable PostgreSQL 17.4 and `php -d extension=pdo_sqlite vendor/bin/pest` on in-memory SQLite each passed 368 tests with 1,499 assertions. The initial parallel runs produced warnings for the missing local `.env` and one SQLite Blade cache rename error on Windows. The final runs passed without warnings after environment setup.
- `php vendor/bin/pint --test`, `php vendor/bin/phpstan analyse --no-progress --memory-limit=1G --debug`, the B-017 manual unused-code check of changed PHP, and `git diff --check` passed. `npx @redocly/cli lint docs/openapi.yaml` passed with the four existing warnings about localhost, the health operation's 4xx coverage, and the two redirect-only Google operations.
- `docker build -t loomora-b028 .` passed. On an isolated Docker network, startup applied 15 migrations to disposable PostgreSQL 16 and `/api/v1/health?deep=1` reported the API and database healthy. With a missing database, the container logged the expected fatal error after three attempts and exited 1. The initial Docker probe required starting Docker Desktop, and the smoke harness required retrying the health probe while Apache started. The disposable containers and network were stopped and removed after the checks.
- Q23 remains open. Keep Google signup out of the public release until the planner approves a verified deletion path or explicitly decides its launch scope.

### 2026-11-20: B-029 Patch backend runtime dependencies

- Started `feat/B-029-runtime-dependency-patches` from `v2-rebuild` at `5f0be5e`, the merge of [B-028 PR #31](https://github.com/danishsary8/loomora_back/pull/31).
- QA-001 / QA-005 reproduced with 11 production advisories. The lockfile held affected releases. The targeted Composer update moved Laravel to 12.71.0, phpseclib to 4.0.3, Symfony MIME to 7.4.22, and Symfony HTTP Client, HTTP Foundation, HTTP Kernel and Routing to 7.4.23. The update kept the existing dependency constraints and changed seven packages. `composer validate --strict` passed and `composer audit --locked --no-dev` returned zero advisories.
- `RuntimeDependencyLockTest` failed all seven cases on the original lock and passed all seven (14 assertions) on the patched lock. It reads the production package versions directly from the lockfile and runs without the advisory service.
- The full Pest suite passed on disposable PostgreSQL 16 and in-memory SQLite, with 375 tests and 1,513 assertions on each. The runs used PHP 8.4.26 on Windows with separate test and smoke databases.
- Pint, Larastan (`php vendor/bin/phpstan analyse --no-progress --memory-limit=1G --debug`), the B-017 manual unused-code review and `git diff --check` passed. The only new PHP is the regression, and all its imports, variables and assertions are used. Redocly validated the OpenAPI file with its four existing warnings. The API and OpenAPI contract have no diff.
- Docker built the production image. In the PHP 8.3.37 container, Laravel 12.71.0 applied 15 migrations against disposable PostgreSQL 16 and deep health returned `{"status":"ok","database":"ok"}`. A missing database caused startup to exit 1 after three attempts. The Composer build stage emitted PHP 8.6 deprecation notices. The final smoke run used a generated disposable app key after correcting a Windows PowerShell compatibility error.
- The full Composer audit still reports dev-only `symfony/yaml` advisory [GHSA-hwfg-qwvh-2wfx](https://github.com/symfony/symfony/security/advisories/GHSA-hwfg-qwvh-2wfx). Frontend toolchain, browser hardening and fresh redacted secret-scan evidence remain open under QA-005. Google-only deletion remains blocked by Q23, and QA-009 still requires staged sign-off.

### 2026-11-20: B-030 Patch the backend development dependency advisory

- Started `feat/B-030-dev-dependency-security` in an isolated worktree from the fetched `v2-rebuild` tip `926a15a`. Verified the B-028 and B-029 merges on the branch's first-parent history and marked both tasks `done`.
- The baseline `composer audit --locked` reported one advisory (`PKSA-nktx-f1n1-b4yd`, CVE-2026-123792) in dev-only `symfony/yaml` v7.4.21. Pathological YAML can consume excessive parser CPU and cause denial of service. Symfony rates the advisory high and identifies v7.4.23 as the first patched 7.4 release. [Symfony advisory](https://github.com/symfony/symfony/security/advisories/GHSA-hwfg-qwvh-2wfx)
- Laravel Sail's `^6.0|^7.0|^8.0` constraint allowed the patch. Composer's dry run and the final lockfile diff showed a single update from v7.4.21 to v7.4.23, in `packages-dev`. Both `composer audit --locked` and `composer audit --locked --no-dev` then reported zero advisories. The production audit also reported zero on the baseline. `composer validate --strict` passed before and after.
- `RuntimeDependencyLockTest` reads the relevant package section directly from the lockfile. On the original lock, the YAML case failed with `symfony/yaml v7.4.21 is below the patched release 7.4.23` and the seven runtime cases passed. On the patched lock, all eight cases passed with 16 assertions.
- The full Pest suite passed on disposable PostgreSQL 16.16 and in-memory SQLite, with 376 tests and 1,515 assertions each on PHP 8.4.26. Local Composer autoload generation stalled. The test run reused generated autoload files from B-029 after checking the baseline manifests and all installed package versions and references. The patched installation matched the new lock, and its YAML autoload configuration and PHP file paths matched the baseline.
- Pint, PHPStan/Larastan (`--debug`), the B-017 manual unused-code review and `git diff --check` passed. Redocly validated OpenAPI with the four existing warnings about localhost, missing health 4xx documentation and the two redirect-only Google operations.
- The production Docker image built on PHP 8.3.37 with Laravel 12.71.0. It applied 15 migrations to a separate disposable PostgreSQL database, and `/api/v1/health?deep=1` returned HTTP 200 with `{"status":"ok","database":"ok"}`. The image omitted `symfony/yaml`. The Composer build stage emitted the existing PHP 8.6 deprecation notices.
- B-030 is ready for planner review. The frontend toolchain and browser hardening portions of QA-005 and the QA-009 staged sign-off remain open.

### 2026-11-20: B-031 Backend security and secrets audit

- Started `feat/B-031-backend-security-audit` from the fetched `v2-rebuild` tip `199ec25`. Verified [B-030 PR #33](https://github.com/danishsary8/loomora_back/pull/33) on the base branch and marked B-030 done.
- **Medium, fixed:** Root variants such as `.env.local` and `.env.testing` were eligible for tracking. The ignore rules now cover `.env.*` and keep the root and legacy templates available. The new CI check failed on `.env.local` against the base rules and passed with the fix. It also checks the existing Composer credential and storage key paths.
- **Low, fixed:** The CORS middleware returns preflight responses before the appended security headers middleware can run. The Pest test failed for the missing `X-Content-Type-Options` header, then passed with all five existing headers on a proxied HTTPS preflight. OpenAPI records the headers. The existing CORS decision, response status and bearer-based auth contract are preserved.
- **Medium, blocked:** The multi-origin `FRONTEND_URL` mismatch affects Google callback, verification and reset links. Q24 records the canonical-origin decision needed before any auth link behavior changes. Q25 records the deployment evidence still required. QA-001's earlier HTTPS observations establish the public header and CORS baseline for that audit, while this task verified the source and a disposable container.
- **Automated secret scan:** Gitleaks 8.30.1 reported zero findings across the 355 tracked files and 147 reachable base commits, including the history of 37 fetched upstream branches. The scanner used full redaction and a report template containing rule, file, line and commit metadata only. The candidate tracked files were also scanned with zero findings. No owner rotation was triggered by the scan.
- **Manual configuration review:** The root `.env.example` covers all 13 documented deployment settings and leaves secret values empty. The legacy templates use empty values or placeholders. Laravel defaults debug to false when unset. Render injects the application key, which Laravel uses for OAuth state encryption and signed verification links. CORS scopes allowed origins to `api/*` and disables browser credentials. The API uses Sanctum bearer tokens with 30-day expiry. The documented PostgreSQL `DB_URL` carries `sslmode=require`, which Laravel retained in a synthetic config check. The default is `prefer` when no TLS mode is configured. Wildcard proxy trust assumes the service is reachable only through Render's trusted edge.
- **Automated behavior checks:** Pest ran 378 tests with 1,531 assertions each on disposable PostgreSQL 16.16 and in-memory SQLite. Tests cover CORS, bearer token expiry and revocation, ownership, mocked Google, faked mail, Brevo transport construction and resend throttling. A synthetic unhandled API exception returned only `{"message":"Server Error"}` with debug disabled on the base and candidate. The Docker smoke applied 15 migrations and verified deep health, CORS, proxied preflight headers, a sanitized JSON `404`, and the public auth limit of 10 requests per minute with `429` and `Retry-After` on request 11. Manual inspection confirmed the signed-in API, email resend and feedback limit definitions and route assignments.
- **Other checks:** Both locked Composer audits returned zero advisories and strict validation passed. The local Pest runs used 141 installed packages copied from B-030 after checking both Composer manifests and all installed versions and references against the lock. Pint, Larastan (`--debug`), B-017 unused-code review of changed PHP and `git diff --check` passed. Redocly reported its four existing warnings about localhost, the health operation and the two Google redirects. Docker built the production image on PHP 8.3.37. Its Composer build stage repeated the existing PHP 8.6 deprecation notices.
- **Release boundaries:** This work used local fixtures, disposable databases and the prior QA-001 report. Q23 and the QA-009 staging gate remain open. Frontend QA-005 work has its own scope.

### 2026-11-20: B-032 Staging integration and release readiness

- **Branch / PR:** `feat/B-032-staging-release-readiness` into `v2-rebuild`. [B-031 PR #34](https://github.com/danishsary8/loomora_back/pull/34) merged at the assessed backend base `2db49f9c324d143371421b22133750bca74b1e64`.
- **Scope:** Backend verification and deployment documentation. Used a separate backend worktree and a clean detached frontend worktree. Live probes used only anonymous GET, HEAD and OPTIONS. Local tests used disposable databases, mocked Google responses and in-memory or faked mail.
- **Recommendation:** **NO-GO for public release.** The canonical frontend returns 404 on app and auth entry links. The active Render SHA and a paired staging environment are unverified. Q23 needs a tested deletion path or a planner-approved launch scope. QA-005 and QA-009 remain open for planner review.

#### Environment and deployment provenance

| Environment | Commit evidence | Observed result |
|---|---|---|
| Public frontend `https://loomora-craft.vercel.app` | Vercel alias mapped to READY production deployment `dpl_DV53gg1xKhSr2XbBFneDuyDy3Yge`, `v2-rebuild` SHA `acd5e7d3e1cd68373e2f5db384c1da276a95e56e`. [Vercel deployment](https://vercel.com/danishs-projects-79a48970/loomora-craft/DV53gg1xKhSr2XbBFneDuyDy3Yge) | `/`, `/sw.js` and `/manifest.webmanifest` returned 200. `/today`, `/week`, `/profile`, `/auth/google/callback`, `/reset-password` and `/verify-email` returned 404. The public JS bundle points to the Render URL below. |
| Frontend candidate | Fetched `v2-rebuild` and reviewed `3ffcdfee47f79d5c20db1495f75a753684f7a86c` (QA-013 merge). Vercel reports the same SHA on READY preview `dpl_H5hQp8Eg5EHP7p5ssQmt7Svnnvri`. [Vercel preview](https://vercel.com/danishs-projects-79a48970/loomora-craft/H5hQp8Eg5EHP7p5ssQmt7Svnnvri) | The candidate includes a root SPA rewrite. Anonymous preview `/today` returned 302. Verification of routing through the protected preview and its API/database pairing is pending. |
| Public API `https://loomora-api.onrender.com` | Active SHA, deployment branch and migration version are blocked — owner verification required. The repository's default branch is `main`, and the checked-in Render blueprint has no branch pin. | Shallow and deep health returned 200. The deep check confirms a DB query succeeded at probe time. Render response headers do not identify the Git SHA. |
| Backend candidate | `v2-rebuild` at `2db49f9c324d143371421b22133750bca74b1e64`. | Ran Pest and built and smoked the Docker image against local disposable PostgreSQL 16.16. |
| Approved staging pair | No approved isolated frontend, API and database pair was identified from the handoff, repository docs or available deployment metadata. | Hosted mutating flows, provider delivery and authenticated integration are blocked — owner verification required. |

Public route and API probes were run on 20 November 2026 at approximately 15:34 ICT. The workspace's `QA-001-report.md` records baseline browser evidence for frontend `c1c6736` and backend `8442cbb`.

#### API and security evidence

| Check | Result |
|---|---|
| Availability and HTTPS | **Public pass.** Plain HTTP redirected to HTTPS (301). `GET /api/v1/health` returned `{"status":"ok"}`. `GET /api/v1/health?deep=1` returned `{"status":"ok","database":"ok"}`. Local Pest also covered deep-health failure with a sanitized 503. |
| Headers and CORS | **Public pass for observed requests.** Health, anonymous errors and the login preflight carried HSTS, CSP `default-src 'none'; frame-ancestors 'none'`, `DENY`, `nosniff` and `no-referrer`. The canonical preflight returned 204 with matching allow-origin and permitted Authorization and Content-Type. The unrelated origin received the canonical origin value, which fails the browser's origin match. The sampled responses lacked `Access-Control-Allow-Credentials`. `Retry-After` was exposed on API responses. The API also advertised PHP and Apache version headers. |
| Error sanitization | **Public pass for anonymous errors.** `GET /me` returned JSON 401 and an unknown API route returned JSON 404. Both carried a `message` with no trace. **Local pass for 500.** Debug-off Pest returned `{"message":"Server Error"}` on a synthetic unhandled exception. Owner confirmation of live `APP_DEBUG=false` remains open. |
| Tokens and authorization | **Local pass.** Pest covered 30-day expiry issuance, expired token rejection, current-token logout, ownership enforcement, delete rollback and cascade, and reset revocation. Live authenticated verification is blocked. |
| Rate limiting | **Local pass.** Route assignments give 10 public auth requests per minute per IP, 120 signed-in requests per minute per user, 3 verification resends per 10 minutes and 10 feedback requests per hour. Pest exercised auth, resend and feedback limits. The localhost Docker run returned ten 422 validation responses followed by 429 with `Retry-After: 60`. The public limiter remains unverified. |
| Browser hardening | **Open under QA-005.** Public frontend root sent HSTS. The response had no CSP header. Frontend deployment hardening and QA-014 dependency evidence are owned separately. |

#### Frontend and backend integration matrix

Source review applies to the frontend candidate above. Local results refer to backend Pest on the assessed backend SHA. The signed-in browser matrix on a deployed candidate pair remains blocked.

| Flow and frontend caller | Expected contract and local evidence | Hosted status |
|---|---|---|
| Register, login, logout and current user — `src/lib/api/auth.ts`, `src/lib/api/session.ts`, `src/features/profile/ProfilePage.tsx` | `POST /auth/register` (201) and `POST /auth/login` (200) return bare `{token, expires_at, user}`. `GET /me` unwraps `{data: user}`. Logout expects an empty 204 and clears the device session even when server revocation fails. `AuthTest` verifies issue, expiry, lookup and revocation. | Anonymous `GET /me` returned 401. Signed-in flow blocked. |
| Guest-to-account import — `src/features/auth/useSavePlan.ts`, `src/lib/storage/saveGuestPlan.ts`, `src/lib/api/account.ts` | `POST /import` takes client UUIDs plus to-dos, schedule definitions, exceptions, check-ins and intentions. The caller expects `{data: counts}`, retains the guest snapshot until all calls succeed, and retries idempotently. `ImportTest` covers transaction rollback and duplicate prevention per request. | Blocked. Include interrupted multi-request import, retry and session change in QA-009. |
| Today to-dos and subtasks — `src/lib/api/todos.ts`, `src/lib/storage/ServerTodoRepository.ts`, `src/lib/storage/serverMapping.ts` | `GET /todos?date=` returns `{data: [...]}` with nested subtasks. Create/update and done/undone unwrap `{data: todo}`; delete is 204. `TodoTest`, `TodoSubtaskTest`, `TodoRestoreTest` and `RepeatTodoTest` cover ownership, nested items, repeat and restore. | Blocked. The public `/today` entry route returns 404. |
| Weekly schedules and occurrence changes — `src/lib/api/schedule.ts`, `src/lib/storage/ServerScheduleRepository.ts`, `src/features/schedule/week/useWeek.ts` | Week uses `GET /schedule/items` repeat definitions; date views use `GET /schedule/day?date=` and map `item_id`. Saves call the item, exception and check-in endpoints. `ScheduleItemTest` and `ScheduleOccurrenceTest` cover these routes and the backend's week endpoint. The copy-day caller difference is recorded below. | Blocked. The public `/week` entry route returns 404. |
| Streak and daily intention — `src/lib/api/account.ts`, `src/lib/storage/ServerStreakRepository.ts`, `src/features/today/DailyIntention.tsx` | `GET /streak?date=` unwraps `{data: streak}`; `GET/PUT /days/{date}/intention` unwrap `{data: {date, text}}`. `StreakTest`, `LocalDateTest` and `DailyIntentionTest` cover date semantics, upsert/clear and isolation. | Blocked. |
| Password-account deletion — `src/features/profile/DeleteAccountSheet.tsx`, `src/lib/api/auth.ts` | Legacy sessions refresh `has_password` via `GET /me`. `DELETE /me` sends the current password and accepts only 204 as success. `FeedbackAndAccountTest` covers bearer auth, 422, rollback, cascade and revocation. | Blocked. Google-only deletion stays unresolved under Q23. |
| Email verification and password reset — `src/features/auth/VerifyEmailPage.tsx`, `src/features/auth/ResendVerification.tsx`, `src/features/auth/ForgotPasswordPage.tsx`, `src/features/auth/ResetPasswordPage.tsx` | Verification sends `id`, `expires`, `signature` to `POST /auth/email/verify` and reads `{message, user}`. Resend requires bearer auth. Reset sends `token`, `email`, `password` to `POST /auth/password/reset`. Forgot sends email to `POST /auth/password/forgot`. `EmailAndPasswordTest` and `MailTransportTest` cover faked links, validation, throttling and transport wiring. | **Public route failure.** Both landing routes return 404. Brevo delivery and received-link browser flows are blocked. |
| Google OAuth callback — `src/features/auth/GoogleButton.tsx`, `src/features/auth/GoogleCallbackPage.tsx`, `src/lib/api/auth.ts` | Full browser navigation to `GET /auth/google/redirect` with intent/timezone, provider callback to `GET /auth/google/callback`, then frontend code or error handling. `POST /auth/google/exchange` consumes one code and returns the bare token envelope. `GoogleAuthTest` covers mocked OAuth, invalid state, expired codes and single use. | **Public route failure.** Frontend callback returns 404. Real consent, provider registration and exchange on the paired candidate are blocked. |

`src/lib/api/client.ts` parses `message`, 422 field errors and numeric `Retry-After`, handles empty 204 bodies, and clears a session only for a 401 from that session unless the caller preserves it. Network and 5xx failures drive service-failure UI. Backend OpenAPI blob `c7b598cddae6b0e170f1c4f0ec32a9a8fc69e909` and frontend blob `ba9d006e21cc70118f23ccb39a08a36e53bbb7e3` differ in security-header documentation and logout/deletion error documentation. The compared request and success shapes agree.

| Difference | Expected behavior and proposed owner |
|---|---|
| Production deep links in `src/app/routes.tsx` and `vercel.json`, including the auth link targets generated by the API. | Direct navigation should serve the SPA for `/today`, `/week`, `/profile`, `/auth/google/callback`, `/verify-email` and `/reset-password`. Vercel's public alias predates the QA-013 rewrite. Frontend/Vercel owner verifies direct routes and PWA start on the approved candidate. |
| Contract copy drift for `POST /auth/logout` and `DELETE /me` in frontend `docs/openapi.yaml`, with callers in `src/lib/api/auth.ts` and `src/features/profile/DeleteAccountSheet.tsx`. | Sync the frontend spec with backend header notes, logout 429, and deletion 422/429/500 and rollback wording. Frontend contract owner verifies those error paths at sign-off. |
| Copy Day endpoint usage. `src/features/schedule/week/useWeek.ts` sends one `PATCH /schedule/items/{item}` per change. | The documented `POST /schedule/copy-day` accepts one weekday operation and returns changed items in `data`. Multiple client calls can partially succeed when one fails. Frontend owner verifies partial-failure/retry behavior and decides whether the account-mode caller should use the bulk endpoint. |

#### Local verification

| Check | Command and result |
|---|---|
| PostgreSQL Pest | `php vendor/bin/pest --colors=never --do-not-cache-result --display-warnings` with a loopback Docker PostgreSQL 16.16 database dedicated to Pest. **378 passed, 1,531 assertions**, exit 0. |
| SQLite Pest | `php -d extension=pdo_sqlite vendor/bin/pest --colors=never --do-not-cache-result --display-warnings` with in-memory SQLite. **378 passed, 1,531 assertions**, exit 0. |
| PHP style and analysis | `php vendor/bin/pint --test --no-ansi` passed. `php -d extension=pdo_sqlite vendor/bin/phpstan analyse --no-progress --memory-limit=1G --debug --no-ansi` reported no errors. |
| Composer | `composer validate --strict`, `composer audit --locked --no-dev` and `composer audit --locked` all exited 0. Both audits reported zero advisories. |
| OpenAPI | `npx --yes @redocly/cli lint docs/openapi.yaml` passed with four existing warnings (localhost URL, health 4xx coverage and the two redirect-only Google operations). |
| B-017 unused-code review | Scoped manual review found no added PHP or dependencies. Checked runtime route, middleware, policy, mail transport and translation references against the assessed change. `git diff --check` passed. |
| Docker | `docker build --progress plain -t loomora-b032:local .` passed using cached layers. PHP 8.3.37 and Laravel 12.71.0 ran 15 migrations against a separate disposable database. Deep health returned HTTP 200 with `database: ok`. Local HTTPS forwarding, preflight headers and the auth rate limit were exercised. |

Windows Composer extracted the 141 locked packages and stalled at optimized autoload generation. The run used generated Composer loader files from the B-031 worktree after checking both manifests and all installed versions and references against the lock. Package discovery succeeded. A minimal ignored local `.env` resolved the Pest startup warnings and both full suites were rerun.

#### Q23 and Q24

- **Q23 (B-034 / B-042 / QA-004), conditionally approved for Option A.** The planner approved purpose-bound Google confirmation using a signed authentication time within five minutes. The Google deletion flow stays disabled pending verification of Loomora's provider client, dedicated callback and paired frontend in staging. Q23 remains open for end-to-end evidence under QA-009.
- **Q24 — Policy decided, configuration verification pending.** The production origin is `https://loomora-craft.vercel.app`. Each hosted environment uses one origin and preview auth uses a paired staging environment. `config/cors.php` still splits a comma list. `GoogleAuthController`, `EmailVerification` and `PasswordResetController` each append a path to the whole configured value. Follow-up for the backend owner: validate a single hosted origin consistently for CORS and all three auth-link builders, preserve documented local setup, and add regression coverage for invalid multi-origin input. The Render owner confirms the configured value as part of Q25.

#### Q25 owner verification checklist

For each row record environment, date, owner initials, pass/fail and a redacted evidence reference. Remove account and user identifiers, credentials, tokens and signed query strings from the evidence.

| Evidence required | Recorded evidence / status | Owner |
|---|---|---|
| Exact deployed frontend and backend SHAs and branch names, plus proof of an approved staging pair and isolated DB | Public and preview frontend SHAs are recorded above. Render deployment record, staging frontend-to-API pairing and database isolation: **blocked — owner verification required**. | Render and Vercel owners |
| `APP_URL`, `FRONTEND_URL`, forwarded HTTPS and trusted client IP | Public HTTPS and CORS sampled successfully. Record expected URL and origin match, HTTPS link generation and proxy-only ingress with forwarded headers set by the trusted edge. Source trusts all proxies. **Blocked — owner verification required**. | Render owner |
| `APP_DEBUG=false` and stable, environment-specific `APP_KEY` | Record debug flag confirmation and key presence, stability and separation as booleans. **Blocked — owner verification required**. | Render owner |
| Direct Neon PostgreSQL with TLS required and expected migrations | Public deep health passed. Record non-pooled endpoint confirmation, `sslmode=require`, effective TLS and migration count/version for the candidate. **Blocked — owner verification required**. | Render and Neon owners |
| Google registration, consent and callback | Record matching `https://<staging-api-host>/api/v1/auth/google/callback`, consent/test-user configuration, environment-appropriate client credentials and one-time callback exchange outcome. **Blocked — owner verification required**. | Google OAuth owner |
| Brevo sender and delivery | Record verified sender, environment-specific mail config, and provider plus inbox delivery timestamps for verification and reset using an approved staging recipient. **Blocked — owner verification required**. | Brevo owner |
| Received verification and reset links | Record canonical HTTPS host and landing path only, then outcome for verification, password recovery, invalid/expired links and session revocation. **Blocked — owner verification required**. | QA-009 owner with provider owners |
| Request logging and retention | Verify the exact candidate's collected application, Apache, Render, reverse-proxy, frontend and other log streams using synthetic data. Record which request fields each stream captures, who can access the logs and the retention period. **Blocked — owner verification required**. | Render, Vercel and log collector owners |

#### Remaining release dependencies

- **QA-005:** B-029/B-030 dependency remediation and B-031 source security/secret scanning are merged. Both current Composer audits reported zero advisories. Frontend dependency evidence remains with Antigravity's QA-014. Frontend browser hardening and effective deployment security still need sign-off.
- **QA-009:** Establish the approved pair and record both deployed SHAs, complete Q25, run the signed-in matrix with synthetic data, verify QA-002/QA-013 direct entry and PWA startup on the candidate, confirm guest persistence and account recovery, and record migration, rollback and monitoring ownership. The planner retains the release decision and Q23 scope.

### 2026-11-20: B-033 Canonical frontend origin validation

- Started `feat/B-033-canonical-frontend-origin` from the fetched `v2-rebuild` tip `65d29e457172b9871af65a2a1928fdc76458702f`. Verified the merge of [B-032 PR #35](https://github.com/danishsary8/loomora_back/pull/35) and marked B-032 done.
- CORS split `FRONTEND_URL` into a list, while Google callback, verification and reset builders appended paths to the raw value. Laravel now validates `app.frontend_url` at boot and derives exact, credential-free CORS matching from it. All three auth builders use the validated value. Configuration caching preserves the approved origin, and boot also replaces any old cached CORS allowlist.
- Accepted inputs include the production HTTPS origin, HTTPS with a non-default port, and local HTTP on `localhost`, `127.0.0.1` or `[::1]`. The value is the exact browser origin, with a lowercase scheme and host and no default port, user information, path, query or fragment. Empty, malformed and multi-origin values fail startup with a fixed diagnostic. HTTP requests that encounter the configuration error receive a generic 500. Unset configuration uses `http://localhost:5173` for local and build tooling.
- The RED run on the base failed 23 of 64 focused tests. All 19 invalid origin cases wrote a cache, the multi-origin Google callback returned a 302, and three CORS checks failed because the default frontend origin was omitted. The initial GREEN run passed 64 tests and 274 assertions. Follow-up regressions reproduced stale cached CORS state, malformed Punycode acceptance and rejection of browser-canonical IPv6 with embedded IPv4. The final suites passed those regressions along with cached and uncached boot, mocked Google, faked mail, response shapes and local development.

| Verification | Result |
|---|---|
| Pest on disposable PostgreSQL 16.16 | `php vendor/bin/pest --do-not-cache-result --compact --colors=never` passed 409 tests with 1,656 assertions. |
| Pest on in-memory SQLite | `php -d extension=pdo_sqlite vendor/bin/pest --do-not-cache-result --compact --colors=never` passed 409 tests with 1,656 assertions. |
| Style and analysis | `php vendor/bin/pint --test` passed. `php vendor/bin/phpstan analyse --no-progress --memory-limit=1G --debug` reported no errors. The B-017 unused-code review confirmed references to the new validator, exception and test helpers. `git diff --check` passed. |
| Composer | `composer validate --strict`, `composer audit --locked` and `composer audit --locked --no-dev` passed. Both audits reported zero advisories. |
| OpenAPI | `npx @redocly/cli lint docs/openapi.yaml` passed with four existing warnings for the localhost server, health 4xx documentation and the two Google redirects. |
| Docker | `docker build -t loomora-b033:local .` passed. The PHP 8.3.37 image cached configuration and ran 15 migrations against a separate disposable PostgreSQL 16.16 database. Deep health returned HTTP 200 with `{"status":"ok","database":"ok"}`. Only the approved CORS origin received an allow-origin header. An IDNA origin cached successfully on the production image. An invalid multi-origin container exited 1 before migrations with a fixed diagnostic. |

Windows Composer extracted all 141 locked packages and stalled during optimized autoload generation. Local verification used generated loader files from B-032 after matching both Composer manifests and all installed versions and references to the lock. Laravel package discovery succeeded, and Docker generated optimized production autoload files during the build.

The Render owner must confirm the approved HTTPS `FRONTEND_URL` and the other Q25 evidence. Q23 still requires a planner decision on Google-only account deletion. QA-009 still requires the paired staging flows and owner sign-off.

### 2026-11-20: B-034 Google-only account deletion security design

- **Branch.** Created the isolated `feat/B-034-google-deletion-design` worktree from fetched `v2-rebuild` at `bb19bc0bd0e8b6bbcda2d8ed8c2098f82a9f8d5e`. Confirmed that commit merged [B-033 PR #36](https://github.com/danishsary8/loomora_back/pull/36) and marked B-033 done.
- **Finding.** `DeleteMeRequest` rejects null-password accounts with 422 before account deletion begins. The existing Google sign-in flow does not prove recent authentication. The [B-034 design](B-034-google-account-deletion-design.md) compares the three options and proposes a separate, purpose-bound Google proof with recent signed `auth_time`, the same Sanctum token and a final 204-only delete. It records cross-account, replay, database and frontend requirements. The proposal is documentation only.
- **Existing tests.** Ran focused Pest in in-memory SQLite and a disposable loopback PostgreSQL 16.16 container. Each run passed **232 tests, 1,032 assertions**. The `--filter` included `FeedbackAndAccountTest`, `GoogleAuthTest`, `AuthTest`, `HasPasswordTest`, `EmailAndPasswordTest`, `TodoRestoreTest`, `TodoTest`, `ScheduleItemTest`, `ScheduleOccurrenceTest`, `ReminderTest` and `DailyIntentionTest`. This covers password deletion, Google-only refusal, mocked OAuth, bearer authorization and revocation, account ownership, cascades and rollback. Mail was faked or in-memory. Windows Composer stalled generating optimized autoload files after extraction. Package discovery and verification used generated loader files from B-033 after both Composer manifests and all 141 installed package versions and references matched the lock.
- **Documentation checks.** `git diff --check`, the local Markdown link and tracker checks, and `php vendor/bin/pint --test --no-ansi` passed. Redocly validated the existing OpenAPI with its four baseline warnings. The staged diff was limited to Markdown, so no new code needed unused-code analysis. Full backend and frontend suites, live Google consent, real email, Render and Neon were outside this verification. Staging the proposed Google flow requires separate approval and implementation.
- **Planner review.** Q23 remains open. Decide whether to approve the Google design with its staged provider capability gate or keep Google-only signup outside public launch. Accept mailbox assurance explicitly if choosing email confirmation. QA-004 disclosures, Q25 and QA-009 remain open.

### 2026-11-20: B-035 Google-only account recovery and deletion readiness

- **Branch.** Confirmed that fetched `v2-rebuild` at `e6e705fc1db5d513394a70a34f81ec66be9f33c1` merged [B-034 PR #37](https://github.com/danishsary8/loomora_back/pull/37). Marked B-034 done and created the isolated `feat/B-035-google-account-recovery` worktree from that merge.
- **Result.** Conditional viability. Explicit recovery creates a password on the existing Google-linked account, consumes the reset token and revokes existing bearer sessions in the sequential case. Subsequent password sign-in and explicit password confirmation use the existing transactional delete. Tests and documentation changed. The [B-035 design addendum](B-034-google-account-deletion-design.md#b-035-addendum-existing-password-recovery) records the sequence, security tradeoffs and frontend handoff against `Loomora_front` at `077c69ec73e1c072a9cdbc904b280e182d50e71a`.
- **Regression coverage.** Three new Pest tests exercise the recovery-to-deletion flow with fake mail and real broker and Sanctum credentials, rejected credentials and replay, and deletion rollback on a database constraint failure. A stronger mocked Google sign-in test checks the linked UUID and password-enabled state. These tests pass against the existing backend. A separate temporary RED check confirmed a pre-existing partial password reset when bearer cleanup fails. It returned 500 and retained both credentials while saving the password hash. The evidence branch contains the passing regressions. Atomic reset and consistency across the shared credential paths require planner approval for broader work.
- **Verification.** Full Pest passed on disposable PostgreSQL 16.16 and in-memory SQLite, with 412 tests and 1,848 assertions per engine. Windows PHP 8.4 used `-d extension=pdo_sqlite` to enable its bundled SQLite driver. Pint, Larastan level 6, unused-code review, `composer validate --strict`, both locked Composer audits, Markdown links and `git diff --check` passed. The audits reported zero advisories. Redocly validated OpenAPI with four existing warnings. The production Docker image built, applied 15 migrations to a disposable PostgreSQL database and answered deep health with both fields `ok`. The invalid-database smoke exited with code 1 and the expected migration failure message.
- **Release status.** B-035's research and tests merged in [PR #38](https://github.com/danishsary8/loomora_back/pull/38) at `d9556d4203ced6f3b4c481338a954b959e153343`. Q23 remains open. Q25 remains blocked on redacted owner evidence for the exact candidate and its Render, Neon, Google and Brevo configuration. QA-009 requires an approved disposable staging pair, exact frontend/backend SHAs and browser verification with synthetic accounts, including actual reset delivery, session revocation and explicit deletion. Local tests used fake or array mail and mocked Google.

### 2026-11-20: B-036 Password reset atomicity and credential safety

- **Base and cause.** The isolated `feat/B-036-password-reset-atomicity` worktree started from the verified B-035 merge. Laravel 12.71's broker retrieves the user, validates the hashed token and its expiry, calls the application callback, and then deletes the token by account email. The original callback saved the password and deleted Sanctum bearers outside a transaction. Wrapping only the callback would still leave broker consumption outside the commit.
- **Fix.** Reset checks that the configured database token repository shares the user connection. It starts the transaction before locking the user row and calling the broker, binds the broker lookup to that UUID, and commits after the broker returns. The stock Eloquent provider and Sanctum relation resolve to the same connection. A failed password save or required delete rolls back the writes. Password sign-in verifies the current hash and issues its bearer under that row lock. Google exchange rechecks and claims the cached code under the same lock before issuance. Account deletion locks the current account, rechecks the bearer and current password, then runs the existing transaction and cascades. Deletion uses the configured broker table on the shared database. [Reset controller](../app/Http/Controllers/Api/V1/PasswordResetController.php) · [Deletion transaction](../app/Models/User.php)
- **RED and GREEN.** Commit `3990cab` adds two regression cases with real PostgreSQL and SQLite foreign-key restrictions. On the original code, both faults returned the sanitized 500. At bearer revocation the password changed while the bearers and reset row remained. At reset-token consumption the password changed and bearers were removed while the reset row remained. With the fix, both faults keep the original password, both prior bearers and the same reset row. The unexpired credential successfully retries. Identity, Google linkage and another account's credentials are preserved. A separate regression covers configured reset-table cleanup and rejection of the old reset token after the email is registered again. [Rollback and cleanup tests](../tests/Feature/PasswordResetAtomicityTest.php)
- **PostgreSQL races.** Eight cases use an advisory barrier to pause one HTTP-kernel worker and `pg_blocking_pids` to confirm a second request waits on the first before release. Two redemptions returned 200 and 422. A reset that won rejected the old password with 422. A login or Google exchange that issued before reset had its bearer removed, and a fresh request with that bearer returned 401. A deletion that won returned 204, and the overlapping reset, password login or Google exchange separately returned 422 with no orphaned bearer or reset row. A deletion waiting behind reset returned 401 even when the reset reused the same password. The account and its data remained present, and unrelated-account data and credentials were preserved in the applicable cases. [PostgreSQL races](../tests/Feature/CredentialConcurrencyTest.php)
- **Remaining boundaries at B-036.** Two disposable PostgreSQL characterization checks confirmed that a pre-reset cached Google code can issue a valid bearer after reset and that a `GET /me` authenticated before revocation can finish with 200 while a fresh request returns 401. Google callback/linking and reset-link issuance still ran outside the shared user lock. Registration created the account before synchronous verification mail and initial bearer issuance. [B-037](TASKS.md#b-037-credential-lifecycle-across-authentication-boundaries) addresses these paths and defines the revocation policy.
- **Frontend and release.** The reset response, token validation errors, `has_password` and explicit deletion flow retain their existing API contract. The [B-035 handoff](B-034-google-account-deletion-design.md#frontend-handoff-after-approval) still applies if the planner approves launch. Q23 remains open until the planner approves the assurance model and paired staging verifies the full flow. Q25 and QA-009 remain open.

| Verification | Result |
|---|---|
| Pest on disposable PostgreSQL 16.16 | 423 passed, 1,948 assertions. Includes both injected database faults, configured reset-table cleanup, the B-035 regressions and all eight race cases. |
| Pest on in-memory SQLite | 415 passed, 1,881 assertions. Eight PostgreSQL-only race cases skipped. |
| Style and analysis | Pint, Larastan level 6, B-017 unused-code review, CI environment-file ignore checks and `git diff --check` passed. |
| Composer | `composer validate --strict`, `composer audit --locked` and `composer audit --locked --no-dev` passed. Both audits reported zero advisories. |
| OpenAPI | Redocly passed with the four baseline warnings for the localhost server, health responses and Google redirects. `docs/openapi.yaml` stayed unchanged. |
| Production Docker | Build passed. PHP 8.3.37 applied all 15 migrations to disposable PostgreSQL and returned HTTP 200 from deep health with both fields `ok`. A synthetic HTTP reset returned 200, the old bearer returned 401, fresh sign-in succeeded on the same account, and explicit deletion returned 204. The invalid database smoke refused startup with exit 1. The Composer build stage emitted PHP 8.6 deprecation warnings from vendor code. |

Windows Composer initially took several minutes to finish optimized autoloading and plugin discovery. The early suite processes encountered a Pest plugin error at shutdown when its manifest appeared mid-run. Both reported suite results above are clean final reruns after setup completed.

### 2026-11-21 B-037 credential lifecycle across authentication boundaries

- **Base and evidence.** The isolated branch starts at the verified [B-036 PR #39 merge](https://github.com/danishsary8/loomora_back/pull/39), `24d4e7225fe212dfe73e41be9827e8509fe625ac`. B-036 recorded the baseline stale Google exchange and in-flight read results. Source review also found unsynchronized OAuth linking and reset-link issuance, a subject mismatch on email fallback, and registration separating account creation from bearer issuance. Verification for this change exercised the repaired paths with synthetic accounts.
- **Google grants.** Two nullable columns on the user hold the latest grant's digest and expiry. The existing row lock now covers grant creation, consumption, password reset and deletion. A newer callback replaces the pending grant. Reset clears it in the same commit as password save, bearer revocation and broker token consumption. Deletion removes the row. Exchange consumes the grant and writes the bearer together. A failed bearer insert rolls consumption back, so an unexpired grant can be retried. The additive upgrade keeps pre-existing users, bearers and recovery links. Legacy cached Google codes expire through their original cache TTL and receive the standard 422 on the upgraded API.
- **Recovery identity.** The Laravel broker retains its email-keyed table, 60-minute expiry and 60-second reissue throttle. Issuance and redemption lock the current user and give the broker that UUID. Deletion and new-account creation remove any row for the email under the account transaction. This prevents a reset row from crossing a deletion and registration handled by the new code. Historical rows under an email that was already reassigned before the upgrade carry no UUID and cannot be retrospectively attributed. The release cutover should allow any pre-cutover reset links to expire if account history cannot establish which user owned them.
- **Bearer policy.** Requests arriving with revoked bearers receive 401. Profile changes, survey submission, logout, verification resend and password-confirmed deletion recheck the account and bearer under the user lock. Reads authenticated before revocation may finish. Application resource routes such as to-dos, schedules and import retain authorization at request entry. An email already authorized or a response already committed can arrive after revocation. A subsequently presented bearer still has to authenticate.

| Operation | Lock and commit | External boundary |
|---|---|---|
| Email signup and password sign-in | Unique email insertion and first bearer commit together. Password sign-in checks the hash and issues the bearer under the user lock. | Registration mail follows commit. Delivery failure keeps the account and bearer. |
| Google callback and linking | Existing subject takes precedence over email. The callback locks the resolved UUID and rejects a mismatched subject or a UUID removed while it waited. Signup handles concurrent inserts with existing uniqueness constraints. Grant and link commit together. | Google is called before the database transaction. A still-valid provider response is resolved against the account state at its first database lookup. |
| Google exchange | An indexed digest lookup locks the matching user, checks expiry and commits consumption with bearer issuance. | The cache has no role in issuing or redeeming B-037 grants. Rate limiting still uses the configured cache. |
| Password recovery | Issuance, redemption and removal serialize on the user row. The broker's same-connection database writes participate in the transaction. | Reset mail is attempted after commit. The generic response survives delivery failure and the broker permits retry after its throttle. A superseded or deleted link is invalid even if delivery arrives later. |
| Logout and account deletion | Logout deletes the rechecked current bearer. Deletion rechecks the bearer and password, then commits all cleanup including cascades. | A successful delete returns empty 204. New requests with the old bearer return 401. |

**Planner decision on provider state.** A stateless Google redirect carries intent and expiry. A callback still awaiting Google carries no resolved Loomora identity. If account deletion and replacement finish before the first identity lookup, a still-valid provider response is evaluated against the current account state. The transaction prevents a callback from switching to a replacement once it has chosen a UUID. Extending revocation to provider flows that began before deletion would require a separate design, such as short-lived, identity-scoped deletion records with a retention and purge policy. That affects the immediate-deletion contract and needs planner approval. The callback rechecks state expiry after the provider call and any account-lock wait.

**Frontend and staging.** Existing client payloads, redirects, resource envelopes, account confirmations and 30-day bearer expiry apply. A superseded or revoked Google code uses the existing 422 error on `code`, so the user can restart Google sign-in. Q23 still needs a mailbox-assurance and launch decision. Under Q25 and QA-009, stage the exact frontend/API pair with disposable data and confirmed Render, Neon, Google and Brevo configuration. Verify real consent and delivered mail with synthetic accounts, repeat the B-035 recovery and explicit deletion sequence, and verify fresh sign-in and old credential rejection. Rehearse migration and rollback with a single version serving credential traffic. Drain legacy credential handlers before B-037 serves traffic and account for the legacy five-minute grant TTL. A rollback to older handlers removes the B-037 revocation guarantees and needs planner sign-off.

#### Verification

The PostgreSQL workers used independent connections, explicit timeouts and advisory barriers. Reset that committed before exchange caused 422. Exchange that committed first had its bearer revoked by reset. Concurrent exchanges produced one 200 and one 422. A callback that followed reset linked successfully and its fresh code exchanged on the same UUID. A callback waiting on a deleted UUID rejected the sign-in, and concurrent subject linking retained a single matching subject. Reset-link issuance and redemption serialized in both orders. Issuance and deletion left no orphan in either order. Account mutations waiting behind revocation returned 401, an already-authorized `GET /me` completed with 200, and the next request with its old bearer returned 401. Parallel signups left one user and one initial bearer. Fault injection verified rollback and retry for grant exchange and password reset, and atomic cleanup when registration's first bearer failed. The upgraded API preserved existing users and valid credentials, and rejected legacy cached grants.

| Check | Result |
|---|---|
| Pest on disposable PostgreSQL 16.16 | 448 passed, 2,143 assertions |
| Dedicated PostgreSQL concurrency suite | 24 passed, 179 assertions |
| Pest on in-memory SQLite | 424 passed, 1,964 assertions. The 24 PostgreSQL cases were skipped. |
| Style, static analysis and diff | Pint, Larastan level 6, unused-code review and `git diff --check` passed. |
| Composer | Strict validation and both locked audits passed. Both audits reported zero advisories. |
| OpenAPI | Redocly passed with the four existing localhost, health and redirect warnings. |
| Production Docker | Build passed with vendor deprecation warnings in the Composer stage. PHP 8.3.37 applied all 16 migrations to disposable PostgreSQL. Deep health returned 200 with database `ok`. Registration returned 201, deletion returned empty 204 and the old bearer returned 401. |

### 2026-11-21 B-038 credential cutover and rollback readiness

- **Branch:** `feat/B-038-credential-cutover-readiness`, based directly on B-037 merge `1188595d4aa0b3c5ab2638b4ee6db0d2829640e7`. The verified B-036 parent is `24d4e7225fe212dfe73e41be9827e8509fe625ac`.
- **Upgrade evidence:** The two production images ran sequentially against one disposable PostgreSQL 16.16 database. The candidate applied only the sixteenth migration. All original columns on eight synthetic identity, credential and planner tables matched, including the soft-deleted to-do. All three original sessions authenticated their original UUIDs. Both grant columns started null. An unexpired B-036 reset for a known continuous owner succeeded. The old Google grant was still present in cache and returned 422 with no bearer issued. [Rehearsal and compatibility matrix](B-038-credential-cutover-runbook.md)
- **Release impact:** Old and new writers use independent Google grant stores. Traffic fencing and drainage precede the change. A historical reset row has no original account UUID. If continuous ownership cannot be shown, age out historical links with issuance and redemption fenced before reopening. Use a B-037-compatible application for recovery and retain the additive schema. Hosted backup/restore evidence, Q23, Q25 and QA-009 remain owner gates.
- **Coverage:** Existing behavior passed characterization. The change adds a test-only two-image rehearsal and an operator runbook. The application, migration, dependencies and API contract are unchanged.

| Check | Local result |
|---|---|
| Focused Google, recovery, reset and email Pest | 42 passed, 441 assertions, 12.30 s |
| Dedicated PostgreSQL concurrency Pest | 24 passed, 179 assertions, 20.62 s |
| Full Pest on PostgreSQL 16.16, PHP 8.3.37 | 448 passed, 2,143 assertions, zero skips or failures, 55.11 s |
| Full Pest on in-memory SQLite, PHP 8.3.37 | 424 passed, 1,964 assertions, 24 PostgreSQL-only skips, zero failures, 29.73 s |
| Production Docker | Deep health returned 200. Fresh Google exchange, replay rejection, reset/revocation, registration, deletion and re-registration passed. A database outage returned only the standard HTTP 500 message. Invalid DB configuration exhausted three migration attempts and exited 1 before serving. |
| Repository checks | Locked Composer install, strict validation, full and production-only locked audits, Pint, Larastan level 6, B-017 unused-code and staged diff review passed. Both audits reported zero advisories. Redocly validated OpenAPI with its four existing warnings. |

**Question for the release owner.** Which ingress gate and drain evidence will establish a single serving revision, and can historical ownership of outstanding reset links be established for this deployment? Record the restore rehearsal and the chosen reset-window treatment with Q25 and QA-009 before promotion.

### 2026-11-21: B-039 backend staging integration and API contract verification

- **Branch:** `feat/B-039-backend-staging-verification` into `v2-rebuild` at `1188595d4aa0b3c5ab2638b4ee6db0d2829640e7`.
- **Evidence:** The production image applied all 16 migrations. Actual HTTP confirmed credential lifecycles, two-account isolation, planner and import flows, feedback mail capture, successful account deletion and rate limits. SQL verified removal of owned planner data and bearers after deletion. Existing Pest covers pending reset-row removal and a forced deletion 500 with rollback. Deep health returned 503 during interruption, authenticated HTTP returned a generic 500, and reconnection restored deep health to 200 while preserving the migrated schema and witness row. The synthetic Google-only recovery sequence used the existing API, preserved the account, and required a separate deletion request.
- **Verification:** Focused PostgreSQL Pest 153 passed (957 assertions), PostgreSQL concurrency 24 passed (179 assertions), full PostgreSQL 448 passed (2,143 assertions), SQLite 424 passed (1,964 assertions, 24 PostgreSQL cases skipped). Pint, Larastan, scoped unused-code review, strict Composer validation, both locked audits and Redocly passed. Redocly reported four existing warnings. No app or contract changes were needed for this audit.
- **Contract:** Frontend snapshot at `98a9b79c155a9c2bb23330245687bad4a6b859b7` omits logout 429 and deletion 429/500 and has stale descriptions. Synchronize it from the verified backend OpenAPI revision. The [integration matrix](B-039-backend-integration-matrix.md) records the exact differences, test details and owner checklist.
- **Questions:** Q23 needs the assurance and launch-scope decision. Q25 and QA-009 need owner evidence for the approved paired deployment. The guest-import transaction boundary needs the clarification under Open questions.

### 2026-11-21 B-040 backend release audit and R1 handoff

- **Base and scope.** Confirmed the B-037 PR #40 merge at `1188595d4aa0b3c5ab2638b4ee6db0d2829640e7`. Corrected its stale review status. B-038 landed in PR #41 at `2ce5deac64f14189b53fa16751d82ba1ba2da353`. B-039 landed in PR #42 at `6df3ed9a6610d915a9d9128d5359eaed08691b3f`. The [B-040 release audit](B-040-backend-release-readiness.md) records scope, evidence and the integrated branch verification.
- **Verification.** PHP 8.3.37 on disposable PostgreSQL 16.16 passed 448 tests with 2,143 assertions, including 24 concurrency cases. SQLite passed 424 tests with 1,964 assertions and 24 PostgreSQL-specific skips. Pint, Larastan, locked Composer validation and both audits, Redocly with four baseline warnings, and Git hygiene passed. The disposable production image applied all 16 migrations, passed deep health and a synthetic reset/revocation/deletion flow, refused an invalid database and emitted a sanitized 500 during an isolated outage before recovering.
- **Security finding.** The local Apache access log emitted an inert query marker. The report tracks path-only logging and redacted validation across collection layers under Q25. Hosted logging behavior and access remain unverified. The established B-037 request-entry policy applies to admitted ordinary operations. Provider callbacks that have yet to resolve a Loomora identity remain a separate planner question.
- **Release status.** NO-GO. Public read-only health and sampled SPA routes returned 200. Q23, Q25, QA-009, and cutover/rollback approval remain open. B-040 merged in [PR #43](https://github.com/danishsary8/loomora_back/pull/43) at `7ff0b4c66985a8eb4f94292ebe2941eea7fc00da`. Before approving any owner merge, verify that the target branch cannot trigger an unauthorized production deployment. Preserve all three independent task entries and outstanding questions during integration.

### 2026-11-21 B-041 sensitive access-log redaction

- **Baseline.** Built the original production image from the verified B-040 merge. Apache 2.4.71 defined `vhost_combined`, `combined`, `common`, `referer` and `agent`. The enabled default site used `CustomLog access.log combined`. Debian's enabled server fallback used `CustomLog other_vhosts_access.log vhost_combined`, inherited by servers without a local sink. Both paths pointed to stdout. Server and virtual-host `ErrorLog` pointed to stderr through `error.log`, with `LogLevel warn` and the default Referer suffix.
- **RED.** The regression returned exit 1 against the original image. Synthetic health and rejected-request queries, OAuth `code` and `state`, and Referer markers appeared on stdout. The Apache 403 diagnostic also emitted its synthetic Referer on stderr. Authorization and cookie markers were absent in the sampled baseline logs.
- **GREEN.** The repaired image returned exit 0 using the same probes. One enabled `GlobalLog` writes `%t %m %U %>s %B` to stdout. The inherited format aliases remain available and have no enabled sink. The regression covers 200, 302, 400, 401 and 403 responses, checks for a duplicate 403 access record, and scans stdout, stderr and regular Apache and Laravel log files. The 403 diagnostic remained visible on stderr. A separate disposable database outage returned 503, logged the access status and a Laravel database error without the synthetic request markers, and recovered to deep health 200.
- **Verification.** On PHP 8.3.37, the full PostgreSQL 16.16 Pest suite passed 448 tests (2,143 assertions), the dedicated PostgreSQL concurrency suite passed 24 tests (179 assertions), and in-memory SQLite passed 424 tests (1,964 assertions, 24 PostgreSQL cases skipped). Pint, level-6 Larastan, the B-017 unused-code review, strict Composer validation, both locked Composer audits, Bash syntax and `git diff --check` passed. Both audits reported zero advisories. Redocly passed with the four existing OpenAPI warnings. Both Docker builds succeeded. The repaired image passed `apache2ctl configtest` and deep database health, and refused invalid database startup after three migration attempts with exit 1. The syntax check emitted Apache's existing unset-server-name warning.
- **Boundary.** URL path contents remain visible. Apache error message bodies and application diagnostics retain their original data, which can include request details. Production remains NO-GO pending Q23, Q25, QA-009 and cutover and rollback approval. The Q25 owner must verify Render, proxy and other collected streams, their access permissions and retention.

### 2026-11-22 B-042 Google-only account deletion

- **Provider capability.** Google's OpenID Connect documentation defines how to request essential signed auth_time in an ID token. Google requires the OAuth app to be published and verified with Session age claims enabled. Google documents that apps cannot force Google Account reauthentication. Loomora's exact client setup and the authorization-code response are still unverified. A staged capability check must confirm that a stale Google session is rejected and a deliberately refreshed session returns a signed authentication time within five minutes for the linked subject. [Google OpenID Connect](https://developers.google.com/identity/openid-connect/openid-connect) · [Google Security Bundle](https://developers.google.com/identity/siwg/security-bundle)
- **Plan and implementation.** Verify provider documentation, exercise the new endpoints with failing Pest tests, then implement challenge reservation, signed verification and final consumption. Bind the UUID to the user, original Sanctum token, Google subject, tab verifier and purpose. Store only challenge digests and encrypted transient PKCE material. Consume state and remove stored PKCE material before exchanging the code outside database locks. Verify RS256 via Google's JWKS and require nonce, issuer, audience, authorized party when present, subject and time claims. The verified proof expires at the earliest of challenge expiry, 120 seconds after verification, five minutes after Google authentication and ID token expiry.
- **Deletion and rollout.** Consume confirmation and run B-037 cleanup in one transaction under the existing account lock, followed by bearer and proof row locks. A failed cleanup restores the proof and credentials. Keep GOOGLE_DELETION_ENABLED=false until the paired frontend, dedicated callback and real provider capability are verified in staging. Before enablement, confirm Q25 ingress/IP and shared rate-limit storage, and run Laravel's scheduler to prune expired challenges hourly. B-037's existing policy for pre-resolution login callbacks is outside the deletion challenge.
- **RED.** The two initial request tests expected 503 when disabled and 201 when enabled and received 404 on the original implementation. Both passed after wiring the feature. The additional regression suite uses synthetic accounts and locally signed OIDC responses.

- **GREEN.** GitHub CI on implementation commit 87d6576 passed all 496 PostgreSQL tests (2,734 assertions). The separate PostgreSQL concurrency suite passed all 34 cases (280 assertions). SQLite passed 462 tests (2,454 assertions) with the 34 PostgreSQL-only cases skipped. The new cases cover signed claim failures, competing verifications, replacement and credential changes during exchange, concurrent final submits, and shared rate-limit admission. The provider fixtures and accounts are synthetic. [GitHub Actions run](https://github.com/danishsary8/loomora_back/actions/runs/44959113131)
- **Other checks.** Pint, level-6 Larastan, B-017's scoped unused-code review, Git diff checks, strict Composer validation, and both locked Composer audits passed. Both audits reported zero advisories. Redocly passed with the four baseline warnings. CI built the production image and passed migration startup, Apache syntax, access-log redaction, and refusal to start with an invalid database. A disposable PostgreSQL 16 production-style smoke passed deep health, returned 503 for all three Google operations with the gate off, and confirmed password deletion and bearer revocation.
- **Planner handoff.** The draft targets v2-rebuild. The paired frontend, callback registration, live signed claim checks, and launch sign-off are pending. Keep the Google deletion gate off until those checks are complete. [Draft PR #45](https://github.com/danishsary8/loomora_back/pull/45)

### 2026-11-23: B-043 R3 Focus session API contract (design proposal)
- **Branch / PR:** `feat/B-043-focus-sessions` from `v2-rebuild` at `c9a7acf0e03a0a3ee5f60cc38198634fd0f58e3d`, docs-only PR to `v2-rebuild`.
- **What changed:** Added [B-043-focus-session-design.md](B-043-focus-session-design.md). It covers approaches, the proposed `/focus-sessions` contract, the `focus_sessions` table (Laravel's `sessions` table already exists), units (integer ms), idempotency, links, errors, import implications and the frontend handoff. Added B-043 to `TASKS.md` as blocked and listed Q-B043-0 to Q-B043-6 under Open questions. No code, migration, route or `openapi.yaml` change, because no authoritative doc defines timer endpoints (docs/09 defers them) and research is not approved policy.
- **How it was verified:** `git diff --check`. No PHP or API changes, so Pest, Pint, PHPStan and Redocly have nothing new to check; CI on the PR runs them against the unchanged code.
- **Problems:** The frontend repo has a provisional, conflicting "B-043" (R2 import capacity); the planner proposes renumbering it B-044.
- **Questions:** Q-B043-0 to Q-B043-6 above.

### 2026-11-23: B-043 R3 Focus session API (implementation)
- **Branch / PR:** first committed as `d607ca7` on `feat/B-043-focus-sessions`, after [PR #46](https://github.com/danishsary8/loomora_back/pull/46) had already merged as docs-only. Shipped in [PR #47](https://github.com/danishsary8/loomora_back/pull/47) (see the integration correction below).
- **What changed:**
  - `focus_sessions` migration with PostgreSQL check constraints: allowed `mode` and `end_reason`, `ended_at >= started_at`, `focus_ms > 0`, non-negative break and paused time, at most one link.
  - `FocusSession` model and `User::focusSessions()`.
  - `FocusSessionPayload`, which normalises a request to UTC milliseconds and fingerprints it.
  - `StoreFocusSessionRequest` (shape and consistency) and `FocusSessionDayRequest`.
  - `FocusSessionService` (replay check, link ownership `FOR SHARE`, `INSERT … ON CONFLICT DO NOTHING`), `FocusSessionResource` and `FocusSessionController`.
  - Routes `GET/POST /focus-sessions` and `GET /focus-sessions/{focusSession}`, messages in `lang/en/focus.php`, and `docs/openapi.yaml` (Focus tag, three operations, four schemas).
  - `POST /import` is unchanged (Q-B043-5).
- **How it was verified:**
  - **New tests:** `FocusSessionTest` covers countdown cycles, stopwatch laps, an early finish of 1.234 s, zero Focus time, pause and break accounting, identical and reformatted replays, changed payloads, another account's UUID, ignored `user_id`, 404 isolation, the day list, 401, midnight and time zones, links (soft-deleted to-do, deleted schedule item, unknown or foreign link, both links), 29 validation cases, account deletion, rollback and PostgreSQL constraints. `FocusSessionConcurrencyTest` runs two real PostgreSQL races: an identical retry gives 200 and one row; a changed payload gives 409 and the winner is kept.
  - **New-test results:** PostgreSQL 16 passed 65 (272 assertions). SQLite passed 58 (254 assertions) with 7 PostgreSQL-only cases skipped.
  - **Full suites:** PostgreSQL passed 561 tests (3,007 assertions). SQLite passed 520 (2,709 assertions) with 41 skipped.
  - **Mutation checks:** removing the fingerprint compare, checking links before the replay, or using a plain insert each made the tests fail.
  - **Other checks:** Pint passed. PHPStan reported no errors. `composer validate --strict` passed. `composer audit --locked` (with and without dev packages) reported no advisories. Redocly reported the file valid with the 4 existing warnings. `git diff --check` was clean. The unused-code pass removed an unused `FocusSession::user()` relation.
  - Docker was not built locally; CI's `docker` job runs it.
- **Problems:** `composer install` cannot download GitHub zipballs here (403 from api.github.com). Packages were installed with `--prefer-source`, and `phpstan/phpstan` came from a zip built from its locked commit with `git archive`. No lock or manifest change.
- **Questions:** Planner review of the strict `active_ms` rule (no 1 s tolerance) and the kept payload bounds (200 segments, 1000 laps, 120-character label), all from the approved proposal.

### 2026-11-23: B-043 integration correction
- **Branch / PR:** PR #46 merged as docs-only (`33338a0`). The implementation commit `d607ca7` was cherry-picked cleanly onto `v2-rebuild` as `fb4aa35` on `feat/B-043-focus-sessions-implementation`, in [PR #47](https://github.com/danishsary8/loomora_back/pull/47). The merged design proposal was preserved; no documentation is duplicated.
- **What changed:**
  - **Clock policy:** removed the 5-minute future-`ended_at` rule (`MAX_CLOCK_SKEW_MS`, `focus.end_in_future`) so a fast device clock can never make a finished offline session fail. Sessions are validated for internal consistency only, like every other client timestamp ([Clock policy](B-043-focus-session-design.md#clock-policy-planner-correction-2026-11-23)).
  - **Tests:** a session two hours ahead of the server clock and one queued offline for over a year are both saved. Exact bounds are tested: 200 segments, 1000 laps and a 120-character label accepted unchanged, one more gives a 422 with an explicit message. Active time equal to the segment is accepted and 1 ms more is rejected. Replay after the linked schedule item or to-do is deleted returns 200 with the stored session, and dropping the link on a stored session gives 409. A pending session with a deleted schedule item gets 422, then recovers with the same id and a null link (201), then replays (200).
- **How it was verified:** PostgreSQL 567 passed; SQLite 526 passed, 41 skipped. Pint, PHPStan, Redocly, the Composer audit and GitHub CI (`test` and `docker`) passed.
- **Questions:** none. The planner approved removing the server-clock limit and enforcing exact segment durations (2026-11-23).

### 2026-11-24: B-044 Lossless guest import investigation
- **Branch / PR:** `feat/B-044-lossless-guest-import` from `origin/v2-rebuild` at `2dfc976` (B-043 PR #47 merged). No PR yet; the task is blocked before implementation.
- **What changed:** Docs only: the B-044 task entry and this investigation. No code changed.
- **Root cause:**
  1. `ImportRequest` limits `todos` to `max:500` (`Todo::MAX_PER_USER`) per request.
  2. `ImportRequest::checkLimits()` rejects an import if the user's live to-dos plus the new rows exceed 500.
  3. Neither check knows which rows were made by a repeat. A guest who reaches 500 and then checks off a repeating to-do has 501 or more rows (DECISIONS I5 lets the device pass 500). Every save then returns 422 and cannot succeed. Splitting into chunks only gets past (1); (2) still blocks the rest. The frontend keeps the guest copy on 422 (QA-023), so no data is lost, but the plan can never move to the account.
- **Current behavior vs the approved docs:**
  - docs/08 rule 11 says at most 500 to-dos per user (R1 limit). DECISIONS I5 / Q17 say a repeat check-off may go past 500. Neither says whether import may go past 500.
  - docs/08 rule 9 says one import call in one transaction. The frontend sends ordered chunks, each committed separately, and safely retried by UUID. This is still open as the B-039 question above.
  - **Already met:** client UUIDs are kept, and every to-do field is imported. Repeat and subtask links must exist already or be in the same request. Ids that already exist (including the user's own deleted ones) are skipped, so retries do not duplicate. Another user's id gives a 422. Each request runs in one transaction. The `ImportTest` suite covers these.
  - **Small mismatch found:** `checkLimits()` counts the user's matching ids from live to-dos only. The service skips deleted ones too (I8). So a retry that includes an id the user has deleted counts as new, and can wrongly hit the limit. Fixing this follows I8 and can ship with B-044.
- **How it was verified:** Read `ImportRequest`, `ImportService`, `StoreTodoRequest`, docs/08 rules 9 and 11, DECISIONS I5 and I8, Q17, and the frontend QA-023 evidence (read-only, `loomora-front-QA-023`). QA-023 reproduced the issue on a disposable backend: 501 rows gave 422 with no writes; 499 rows were accepted, a second 2-row chunk got 422, and a retry of the 499 skipped them all.
- **Questions for the planner (implementation stops until answered):**
  - **Q-B044-1, which rows count toward 500 on import?**
    - **(A, recommended)** Same as I5: rows created by a repeat are exempt. That is a to-do another row points to with `next_todo_id` (in the payload or the account), plus its subtasks. Manual rows still count, and manual creation stays at 500.
    - **(B)** Import is never limited by the 500 cap; the cap only applies to manual creation.
    - **(C)** Keep the cap. Import up to capacity and report the rest, leaving them on the device. This is not lossless.
  - **Q-B044-2, request size cap?** With A or B, `todos` needs a new per-request maximum instead of 500, for example 5000 (same as `exceptions`). The frontend already splits arrays into chunks.
  - **Q-B044-3, multi-request atomicity?**
    - **(A, recommended)** Keep the current behavior: each request is all-or-nothing. A chunk that already succeeded stays, and a retry with the same UUIDs skips it. The guest copy is cleared only after every chunk succeeds. Update docs/08 rule 9 to say so (this also answers the B-039 question).
    - **(B)** Whole-plan atomicity using an import session id with server-side staging. This means new endpoints, a table, and expiry rules.
  - **Q-B044-4, do soft-deleted account rows count?** Confirm I8 for import: deleted rows do not count toward the cap, and their ids are skipped (fixing the mismatch above).
- **Problems:** `gh` is not logged in on this machine, so a PR needs `gh auth login` first.

### 2026-11-24: B-044 Lossless guest import implementation
- **Branch / PR:** `feat/B-044-lossless-guest-import` (one PR into `v2-rebuild`).
- **Planner decisions (2026-11-24):**
  - **Q-B044-1:** Verified repeat successors and their generated subtasks are exempt from the 500 limit; a `repeat_rule` alone exempts nothing.
  - **Q-B044-2:** The request cap stays at 500 to-dos.
  - **Q-B044-3:** Each request is all-or-nothing; chunks that already succeeded stay committed, retries are idempotent, and the frontend keeps the whole guest plan until every chunk succeeds.
  - **Q-B044-4:** Deleted to-dos never count, and a deleted id is skipped on replay.
- **What changed:**
  - `ImportRequest::manualTodoCount()` replaces the total count. A to-do is a successor only if another to-do of the same user points at it with `next_todo_id`: an account row (deleted ones included) or a new payload row. The planner asked that provenance come from existing relationships. A payload row the user already has is skipped, so its links do not count. Every subtask of a successor is exempt. The check is the user's live manual to-dos plus the new manual rows, at most 500. `ImportService` and `POST /todos` are unchanged.
  - Fixed Q-B044-4: a re-sent id of the user's own deleted to-do used to count as new.
  - DECISIONS I9, docs/08 rules 9 (one transaction per request, chunks, guest copy kept until every chunk succeeds) and 11, and the `POST /import` description in `openapi.yaml`. The schema is unchanged.
- **Reconciliation:**
  - I5 / Q17 (repeats may pass 500 at check-off) now apply to import too.
  - I8 (deleted rows do not count, and import skips them) is now enforced in validation as well.
  - QA-023's blocked row is covered on the backend: a guest plan of 500 manual rows plus generated rows imports completely in chunks of 500. The current frontend does not chunk to-dos yet (see the final review follow-up below).
  - The B-039 rule 9 question is answered by Q-B044-3.
- **Subtask provenance (approved by the planner as a schema limitation, 2026-11-24; no new column in B-044):** the schema cannot tell a subtask copied at check-off from one added to the successor later; there is no column or link for it. All subtasks of a successor are therefore exempt.
  - This never lets a real guest or account plan pass 500 manual rows. A manual row can only be created while the total is under 500, so the true manual count never passes 500. Exempting the extra subtasks only removes rows from a count that was already within the limit.
  - A forged payload can exempt rows this way. The same is already possible with forged successor chains (pointers are the only provenance the schema has), so nothing new is exposed.
  - Exact separation would need a data-model change (for example a `generated_from` column). It is not made here.
- **Other residual edges:**
  - A successor sent in an earlier request than its predecessor counts as manual for that request, and so do its subtasks. The final review follow-up below gives the corrected chunk order.
  - A deleted successor that is restored after its pointer was cleared (I8) counts as manual. Restores already skip the limit check, so such an account could be refused near 500.
- **How it was verified:**
  - **TDD:** `tests/Feature/ImportCapacityTest.php` (24 tests) was written first. 13 failed with the expected 422, and all 24 passed after the change.
  - **What the new tests cover:**
    - Request sizes of 499, 500 and 501 rows.
    - 500 manual rows plus 1, 499, 500, 501 and 600 generated successors, each with a subtask, sent in chunks of 500, with every field and link checked.
    - Successor and subtask provenance. A manual to-do with a `repeat_rule` still counts, and so does a successor sent without its predecessor.
    - Links on a skipped row are ignored, the account's own successors are exempt, and a link from another account is ignored.
    - A re-sent deleted id is skipped, deleted to-dos do not count, and a successor stays exempt after its predecessor is deleted.
    - A later chunk refused after an earlier one succeeded, the lost-response retry, a full chunked replay, rollback of a failed chunk, and another account's successor id.
  - **Mutation checks:** five mutations each failed a test: counting owned ids without deleted rows, ignoring deleted predecessors, taking links from all accounts, taking links from skipped rows, and counting successor subtasks.
  - **Full suites:** PostgreSQL 17.4 (a disposable local cluster) passed 591 tests (50,055 assertions). SQLite passed 550 with 41 skipped (49,757 assertions).
  - **Static checks:** Pint passed and PHPStan reported no errors. `composer validate --strict` passed. `composer audit --locked`, with and without dev packages, found no advisories.
  - **Contract and diff:** Redocly reported the file valid with the 4 existing warnings, and `git diff --check` was clean.
  - **Unused code:** the review removed the old total-count code; every new helper is used.
  - **Docker:** not run locally (Docker Desktop was off), so CI's `docker` job covers it.
- **Problems:** The first local runs had 30 `GoogleDeletionTest` failures because `openssl_pkey_new()` on Windows PHP needs `OPENSSL_CONF`. They passed once it pointed at PHP's `extras/ssl/openssl.cnf`. The first PostgreSQL run also had 9 further failures while both suites ran at the same time; the rerun was fully green. `vendor/` was copied from the B-042 worktree, whose `composer.lock` is identical.
- **Questions:** Planner review of the subtask-provenance limit above (answered: approved as a schema limitation).

### 2026-11-24: B-044 final review follow-up
- **Branch / PR:** same branch, [PR #48](https://github.com/danishsary8/loomora_back/pull/48). Not merged.
- **Ordering contract, corrected:** the earlier advice ("a successor with its predecessor or in an earlier chunk, subtasks with or after their parent") was valid for references but could fail near capacity. A successor sent before its predecessor counts as manual for that request, and its subtasks did too when they were sent right after it. A new test reproduced this: an account with 301 manual to-dos and a guest plan with 199 manual rows first got a 422 even though the final count is exactly 500. The contract is now in `openapi.yaml` (`POST /import`) and DECISIONS I9:
  1. **References (422 otherwise):** `parent_id` and `next_todo_id` must point at a row already on the account or in the same request. So a successor goes with its predecessor or earlier, and a subtask with its parent or later.
  2. **Capacity:** a successor counts as generated only once its predecessor is on the account or in the same request. Until then the successor and its subtasks count as manual for that request.
  3. **Safe order:**
     - Each repeat chain runs from the newest successor down to the original.
     - Each successor's subtasks go right after that successor's predecessor.
     - Other to-dos can go anywhere, each with its subtasks after it.
     - Cut the result into consecutive requests of at most 500.
  4. **Why the safe order never hits a false 422:** each chain has at most one successor waiting for its predecessor, and it is sent without its subtasks. That chain's original, a manual row, has not been sent yet. So the count during the import never exceeds the final manual count.
- **Real frontend (read-only, `loomora_front_v2` `origin/v2-rebuild` at `d18ca7d`, `src/lib/storage/saveGuestPlan.ts`):**
  - `toImportBody` sends top-level to-dos before subtasks, otherwise in IndexedDB id order, and drops `next_todo_id` links to deleted occurrences.
  - `chunkImportBody` puts **every to-do in the first request**; only exceptions, check-ins and intentions are split.
  - So a plan of 500 manual rows plus any generated rows exceeds the 500-row request cap (Q-B044-2) and gets a 422 with nothing written. The guest copy is kept, so nothing is lost, but the plan cannot move.
  - A plan of at most 500 to-dos works with the current frontend, even into an account that is almost full, because every predecessor is in the same request.
- **Frontend follow-up required:** split to-dos into requests of at most 500 in the safe order above. Keep schedule items in the first request as today, and clean up only after every request succeeds (unchanged). No backend change is needed for it.
- **Regression tests added:**
  - `ImportCapacityTest` reproduces the frontend request (`frontendRequest()`: one call, id order, top-level first).
  - A 500-row plan (50 manual + 150 successors with 2 subtasks each) imports into an account with 450 manual to-dos. Its replay skips all 500 rows, with no duplicates and no broken `parent_id` or `next_todo_id`. One more account row gives a 422.
  - A plan with 500 manual + 3 successors with subtasks is refused in the frontend's single request with nothing written. The same plan then imports in contract chunks, twice, without duplicates or broken references.
  - The near-capacity contract-order case: 301 account rows, and 199 guest manual rows plus 600 successors with 2 subtasks each, sent manual rows first.
  - The test plan helper now builds the contract order.
- **Residual edge (documented, no schema change):** a guest successor whose predecessor was deleted on the device has no pointer in the payload (deleted to-dos are not imported). It therefore counts as manual. This can only matter after deleting a checked-off occurrence while near the limit.
- **Subtask provenance:** approved by the planner as a schema limitation. All subtasks of a verified successor are exempt, and no column is added in B-044.
- **How it was verified:**
  - The new near-capacity test failed with a 422 under the old helper order and passed under the corrected order.
  - `ImportCapacityTest` passes 28 tests.
  - **Full suites:** PostgreSQL 17.4 (a disposable local cluster) passed 595 (51,081 assertions). SQLite passed 554 with 41 skipped (50,783 assertions).
  - **Static checks:** Pint passed and PHPStan reported no errors. `composer validate --strict` passed. `composer audit --locked`, with and without dev packages, found no advisories.
  - **Contract and diff:** Redocly reported the file valid with the 4 existing warnings, and `git diff --check` was clean.
  - **CI on `08745a7`:** both PR #48 jobs passed, `test` and `docker` ([run 45241621800](https://github.com/danishsary8/loomora_back/actions/runs/45241621800)).
- **Unused code:** no production code changed in this follow-up. The test helper `brokenReferences()` and `frontendRequest()` are used, and the old grouping code in `guestPlan()` was removed.

### 2026-11-25: Task board reconciliation with merged PRs

- **Scope:** documentation only, `docs/TASKS.md` and `docs/PROGRESS.md`. Branch `docs/board-sync-20261125` from `origin/v2-rebuild` at `13c64ff` (fetched 2026-11-25). Owner-approved: reconcile through a separate docs PR and keep genuinely open items open.
- **Merge evidence:** for each PR, the head and the merge commit are ancestors of `origin/v2-rebuild`, the merge commit message names the PR and branch, and the GitHub API reports the PR merged.
- **Status changes (`review` to `done`):**
  - B-041: PR #44, merged 2026-11-21 at `f87bf1b`.
  - B-042: PR #45 (no longer a draft), merged 2026-11-22 at `c9a7acf`.
  - B-043: PR #47, merged 2026-11-23 at `2dfc976`. The design proposal PR #46 merged at `33338a0`.
  - B-044: PR #48, merged 2026-11-24 at `13c64ff`.
  - The release gates on B-041 and B-042 (Q23, Q25, QA-009 and owner log evidence) are unchanged and still open, as for B-040.
- **"Done when" boxes ticked, with evidence:**
  - B-003 (workflow green on the PR): `test` passed on the PR #3 head `0be480a` and on the merge `dae9d90`.
  - B-004 (`docker build .` succeeds): `docker` passed on the PR #7 head `36329a2` and on the merge `6813143`.
  - B-011, B-012, B-013 (tests and Pint pass): the `test` job runs Pint and `php artisan test`. It passed on PR heads `3af5b6c` (#13), `646acff` (#14) and `bb7a226` (#15), and on the merges `476b882` and `c09e65a`. The B-011 merge `7427521` has no CI run of its own.
  - B-022 (named tests): `TodoRestoreTest` covers hiding from lists, restoring the same id, 410 after 8 days, 404 for another user and an unknown id, and account deletion removing every row. `test` passed on the merge `ab5fe86`.
  - B-023 (valid and invalid values and every fixture case): `PreferencesTest` rejects `time_format: 'x'` and `week_starts_on: 8` with 422 (merge `12cfb61`, `test` passed). The fixture cases moved to B-027 (Q20). `LocalDateTest` reads `tests/Fixtures/local-date-cases.json` and passed on the B-027 merge `e5be131`.
  - B-024 (named tests): `DailyIntentionTest` covers put then get, a second put updating the same row, empty text deleting the row, 422 for a bad date, another user's isolation and a repeated import leaving one row. `test` passed on the merge `1a5105b`.
  - B-025 (email true, Google-only false): `HasPasswordTest`. `test` passed on the merge `717f275`.
  - B-026 (the next `remind_at` keeps its distance in UTC): the reminder cases in `RepeatTodoTest`. `test` passed on the merge `e167963`.
  - B-027 (fixture cases pass and no inline local-date code): `LocalDateTest` passed on the merge `e5be131`. A search of `app/` on `13c64ff` finds no `CarbonImmutable::now($user->timezone)` or other timezone-based date code outside `App\Support\LocalDate`.
  - B-043 and B-044 (planner review of PR #47 and #48): GitHub has no review records on either PR. The planner approved B-043 on 2026-11-23 (Open questions above: Q-B043-0 to 6 answered, with Q-B043-3 amended and Q-B043-5 deferred) and B-044 on 2026-11-24 (Q-B044-1 to 4 and subtask provenance; DECISIONS I9). The owner merged both PRs (`2dfc976`, `13c64ff`).
- **Left open on purpose:** the lint boxes of B-022 to B-027 (lines 245, 256, 267, 276, 286 and 297) include Redocly lint, which is not part of backend CI, and those sessions record that Redocly was not run. They stay unticked. Pint, PHPStan and tests did pass in CI.
- **Checks:** `npx @redocly/cli lint docs/openapi.yaml` (unchanged, valid) and `git diff --check`. No code changed, so the PHP checks were not run.

### 2026-11-25: B-045 Focus session label up to 200 characters

- **Why:** the owner decided (2026-11-25, spec S1 / D1) that Focus History keeps full to-do and schedule item titles, which can be 200 characters. The session `label` stopped at 120, so the frontend F-R3-10 snapshot was refused. Nothing may be truncated.
- **Changed:**
  - `FocusSession::MAX_LABEL_LENGTH` goes from 120 to 200. Validation (`max:` counts characters) and the error message follow it.
  - The original `create_focus_sessions_table` migration now states its length as the literal `120` instead of the constant, so a fresh database still builds the B-043 history before this change.
  - The new migration `2026_11_25_000000_widen_focus_session_label` widens `focus_sessions.label` to `varchar(200)`. Its `down()` refuses with a `RuntimeException` naming how many labels are longer than 120, so a rollback can never truncate. When every label fits, it narrows back to 120.
  - Contract: `docs/openapi.yaml` (`label` `maxLength: 200` and the bound text) and `docs/B-043-focus-session-design.md` (three places, marked "amended by B-045"). `docs/08-data-model.md` does not state the label length. Request and response shapes are unchanged, and existing labels are unchanged.
- **Tests (RED, then GREEN):** new cases in `FocusSessionTest` cover a 200-character label with two-byte and emoji characters at the boundary stored and read back exactly, a 201-character label being a 422 on `label` with nothing stored, an identical retry of a 200-character label returning 200, and a 120-character session staying readable through show and list. The existing bound message is now 200. The new `FocusSessionLabelMigrationTest` covers the column being 200 on PostgreSQL, rollback refusing with a 150-character label (label and column unchanged), and rollback then re-migration with a 120-character label. Before the implementation, the new tests failed: SQLite 6 failed, PostgreSQL 7 failed. After it, they pass.
- **Verified (Windows, PHP 8.4, local PostgreSQL 17 on port 55432; CI uses 16):**
  - Full Pest: SQLite 560 passed and 42 skipped (PostgreSQL-only), PostgreSQL 602 passed.
  - Pint `--test`, PHPStan (no errors), Redocly (valid, 4 existing warnings), `composer audit` (no advisories) and `git diff --check` all passed.
  - On a fresh PostgreSQL database, `migrate` gave a 200 column, `migrate:rollback --step=1` gave 120, and `migrate` again gave 200.
  - With a seeded 150-character label, `migrate:rollback --step=1` exited 1 with "Cannot roll back B-045: 1 focus session label(s) are longer than 120 characters." The column stayed 200, the label stayed 150 characters, and the migration stayed recorded.
  - Local environment notes, not repository changes: this PHP build has `pdo_sqlite` disabled, so the SQLite runs used `php -d extension=pdo_sqlite -d extension=sqlite3`. The Google deletion tests need `OPENSSL_CONF` pointing at PHP's `openssl.cnf` to generate test keys.
- **Not done here:** the production migration and deploy are an owner step. The frontend F-R3-10 follows after this merges.

### 2026-11-25: B-046 Focus History delete and restore

- Continued the saved Claude RED commit d71edbd and implemented D3-D5. The authenticated delete endpoint is idempotent and active history reads hide deleted sessions. Restore returns the same session until seven days have elapsed, then returns 410.
- Recording replay looks up deleted rows by the same client UUID and preserves their deletion state. Other accounts still receive 404 on history mutations and 409 on an ID collision at recording.
- Added millisecond deleted_at. Rollback locks the PostgreSQL table before confirming there is no deleted state to lose. Regression tests exercise both allowed and refused rollback paths.
- Full SQLite Pest passed 574 tests with 42 PostgreSQL-only skips. PostgreSQL passed 616. Pint, PHPStan, Redocly (four existing warnings), strict Composer validation, both audits and the diff check passed.
- Frontend F-R3-14 follows the backend migration and OpenAPI. The owner approves production deployment.
- Refresh after PR #55: merged v2-rebuild at 67f4aef and preserved both task entries. SQLite passed 574 tests (42 PostgreSQL-only skips), and PostgreSQL passed 616. Pint, PHPStan, Redocly (four existing warnings), and the locked Composer audit passed.

### 2026-11-25: B-050 Google deletion regression clock

- The invalid assertion dataset builds future claims one second past the accepted clock window. A live clock can move before verification and turn the intended invalid fixture into a valid one. Freeze the clock for that dataset, including the request and JWT preparation.
- The Google deletion feature suite passed all 38 tests on both SQLite and PostgreSQL. Pint and the diff check passed. This is a test-only change with no deployment or OpenAPI dependency.

### 2026-11-25: B-049 Guest Focus history import

- POST /import now accepts up to 500 finished Focus sessions per request. The optional focus_sessions result reports created and skipped counts. Missing links and invalid payloads return indexed validation errors. Changed replays and IDs belonging to another account return 409. The entire request rolls back on failure.
- Reuses the B-043 recording rules and canonical payload. Linked planner rows must be in the account or earlier in the same import request. Deleted guest sessions are excluded under D4.
- Full Pest passed on SQLite (565 passed, 42 PostgreSQL-only skips) and PostgreSQL (607 passed). Final focused tests passed on both databases (6 each). Pint, PHPStan, locked Composer checks, Redocly (four existing warnings) and the diff check passed.
- F-R3-15 follows this contract and keeps local data until every batch succeeds. No migration is needed. Roll out the import client before relying on Analytics for converted guests.

### 2026-11-25: B-047 Analytics and Plan vs Reality summary

- Added authenticated GET /api/v1/stats/summary with up to 92 inclusive dates, zero-filled daily rows, combined totals, and focus milliseconds split by timer mode. Focus uses stored local dates; to-do completions use the account time zone.
- The existing schedule occurrence service supplies planned minutes and check-ins after overrides and skips. Streak remains available through GET /streak. No schema change is required.
- Verified on PHP 8.4 with full SQLite Pest (568 passed, 42 PostgreSQL-only skips) and disposable PostgreSQL 17.4 (610 passed). Pint, PHPStan, Composer strict validation, both locked security audits, and git diff --check passed. Redocly validated with four baseline warnings.
- Frontend F-R4-01 can sync this OpenAPI contract and the shared stats-summary-cases.json fixture. Deploy the backend before the frontend uses the new endpoint. B-049 and F-R3-15 are needed for converted guests' imported sessions to appear in Analytics.

- Follow-up verification covers year zero rejection and safe iteration across the first and last supported calendar dates. The Stats and Schedule feature subset passed 54 tests on SQLite and PostgreSQL.

### 2026-11-25: B-048 Notes and guest import

- Added standalone and schedule-block notes (D8 and D9), optionally associated with an occurrence date. The API supports reading, paging, editing, soft deletion, and seven-day Undo. Deleting a schedule block keeps its notes as standalone notes.
- POST /import accepts optional notes, preserves provided timestamps and skips existing owned IDs including deleted notes. Send referenced blocks before their notes or in the same request. Each request is atomic.
- Full SQLite baseline with Notes passed 566 tests, with 42 PostgreSQL-only skips. Final Notes subset passed 7 tests each on SQLite and PostgreSQL. The full PostgreSQL run passed 607 tests and hit one existing Google-deletion clock-boundary failure. PostgreSQL migrate, empty rollback and re-migrate passed, and the populated rollback test preserved the note.
- Pint, PHPStan, Composer locked checks, Redocly (four existing warnings) and the diff check passed. Deploy the Notes migration before the Notes client calls the API.

### 2026-11-26: B-048 integration refresh

- Integrated the B-047 base with B-046 Focus History and B-049 guest Focus import. Notes and Focus retain their optional import result sections.
- Added a mixed-import regression covering to-dos, schedule items, Notes, linked Focus sessions, replay and rollback after a Focus collision.
- Verified the Notes migration, empty rollback, re-apply and schema on disposable SQLite and PostgreSQL. The overnight handoff records suite and GitHub results.

### 2026-11-26: B-051 historical streak policy

The planner approved reconstructing history from existing qualifying records using the current streak rules, with no permanent snapshots. Extend the 92-day summary with an opening value and daily values, without changing GET /streak. StreakService looks back 400 days, counts checked-off to-dos in the user's time zone and schedule check-ins, skips unplanned days and breaks on planned days without a completion. Deleted to-dos are excluded by the model scope.

Proposed additive representation: each streak value includes a boolean indicating whether a preceding break was found within the supported lookback. A true value denotes an incomplete positive lower bound when no break is visible. Zero always returns false under the planner clarification. Historical dates should be treated as completed days; only the actual local current date gets the current-day exception. Future dates and the first representable calendar date require explicit handling without fabricating earlier data.

- B-051 adds opening_streak and opening_streak_may_be_longer at the summary root, and streak and streak_may_be_longer on each daily row. True means a positive value is a lower bound because no missed planned day or supported calendar beginning establishes its start within 400 preceding days. Zero always has a false flag, including when earlier completions lie outside the lookback. Reconstruct from current live data, including deleted-record exclusion, and keep the current-day exception only for the actual local today.
- Focused analytics verification passed 16 tests and 80 assertions on SQLite. Pint, PHPStan, locked Composer audits and Redocly passed, with four existing Redocly warnings. The corrected PostgreSQL suite passed 648 tests (51,403 assertions). The separately tested merged baseline passed 644 PostgreSQL tests (51,383 assertions) and 602 SQLite tests (42 skips, 51,080 assertions). CI is pending.

### 2026-11-26: B-051 completeness review

- Planner clarified that a zero streak must have a false completeness flag. Positive values retain the 400-day lower-bound indicator. Regression cases cover empty history, a completion just outside the window, and a positive completion at its boundary.

- Completeness correction verified on PHP 8.3: PostgreSQL 650 tests (51,413 assertions), SQLite 608 tests (51,110 assertions) with 42 PostgreSQL-only skips. Pint, PHPStan, Composer validation and locked audits, Redocly (four existing warnings), Docker build, deep health, Apache syntax and access-log checks passed.

### 2026-11-26: B-052 Safe Notes import conflict diagnostics

- **Branch / PR:** `feat/B-052-notes-import-diagnostics` from `origin/v2-rebuild` (`fdb595a`), worktree `loomora-back-B-052`. PR targets `v2-rebuild`.
- **Source of truth:** The main checkout (`loomora_back_v2`, on `v2-rebuild` at `ab5fe86`, 2026-11-19) shows `docs/TASKS.md` and `docs/PROGRESS.md` deleted with untracked `docs/Backend_TASKS.md` and `docs/Backend_PROGRESS.md`. Both untracked files are byte-identical to the tracked files at that stale commit, so they are an uncommitted local rename of old copies. `origin/v2-rebuild` holds the current board and is authoritative. The main checkout was left untouched. B-052 was unused in TASKS, PROGRESS, the local copies, remote branches and commit messages. B-048 was still `review` although [PR #52](https://github.com/danishsary8/loomora_back/pull/52) merged at `6f1dfe4`; marked `done`.
- **What changed:** The `notes` section of the `POST /import` result adds `skipped_details`: one `{id, status}` per skipped note in request order, with the stored lowercase UUID. `deleted` when the account note is soft-deleted; otherwise `identical` or `different` by comparing title, body, schedule block (case-insensitive) and occurrence date as `NoteResource` shows them (no date without a block). Submitted timestamps are ignored. The diagnostic reuses the row the import already loads, so there is no extra query and no write. Cross-account ids stay a 422; transactions, chunking, `created` and `skipped` are unchanged. `openapi.yaml` adds `NoteImportResult` with examples and backward compatibility (a client facing an older server without `skipped_details` must treat skipped notes as unverified), plus docs/09.
- **How it was verified:** New `NotesImportDiagnosticsTest` (19 tests) was red before the change (16 failing for the missing field; the omitted-section, cross-account and rollback guards already passed) and green after. Full SQLite: 597 passed, 42 PostgreSQL-only skipped, 30 failed. Full PostgreSQL 17 (disposable cluster): 630 passed, 39 failed. The failures are `GoogleDeletionTest` (30; `openssl_pkey_get_details()` gets `false` because this Windows PHP 8.4 cannot generate the test RSA key) and `CredentialConcurrencyTest` (9, PostgreSQL child-process lock timing). The same files fail identically on an unmodified `origin/v2-rebuild` checkout (30 SQLite, 39 PostgreSQL), so they are environmental; CI is authoritative. Pint, PHPStan (no errors), `composer validate --strict`, `composer audit --locked` (no advisories), Redocly (valid, four existing warnings) and `git diff --check` passed.
- **Problems:** The local PHP has `pdo_sqlite` disabled in `php.ini`; SQLite runs used `php -d extension=pdo_sqlite` without changing the global config.
- **Questions:** The B-048 entries cite decisions "D8 and D9" for Notes, but in this repo those ids are schedule-grid decisions (`docs/01-product-brief.md`), and `DECISIONS.md` has no Notes decision. `docs/08-data-model.md` has no `notes` or `focus_sessions` entity, and rule 9 does not list notes, Focus sessions or daily intentions among imported data. Should the planner record the Notes decisions and extend docs/08?

### 2026-11-26: Correction to the Notes decision references (B-048)

- The B-048 entries (2026-11-25 above and TASKS) cite "D8 and D9" for Notes. In this repository D8 and D9 are schedule-grid decisions in `docs/01-product-brief.md`. The documented approval for Notes is `docs/02-feature-list.md` (Notes, standalone and attached to items, Must). The owner's R3/R4 decision specification (S1, S2, D1 to D12) has not been supplied, so no decision record is created for it.
- B-048's TASKS scope now cites docs/02. Historical PROGRESS entries stay as written.
- Unresolved references kept for later reconciliation, since their meaning cannot be verified here: S1/D1 (B-045), S2/D3 to D5 (B-046), D6 and D4 (B-049), D7 and D12 (B-047), and the earlier D8 and D9 text. docs/08 no longer cites "D3-D5" in its Focus rule.

### 2026-11-26: B-053 planner decisions (approved, not implemented)

The owner approved these rules for B-053 revision-aware Notes. None of this is implemented: there is no `notes.revision` column, `expected_revision` parameter or create-replay change today, and `openapi.yaml` does not describe them.

1. Unsupported R3/R4 decision references are removed unless the original specification is supplied.
2. An account note is never replaced by its guest copy. The account copy is kept; the user may explicitly save the guest copy as a separate new note.
3. Conditional writes protect both `PATCH` and `DELETE` on notes.
4. `expected_revision` stays optional at the API boundary for backward compatibility. New frontend writes should send it. Making it required needs separate approval.
5. An identical retry of `POST /notes` with the same UUID returns 200 with the existing note. Changed content remains a conflict, and a deleted note is not restored.
6. Conflicts are resolved one note at a time. No bulk "save all" action.
7. B-054 includes the verified missing `todos` and `users` columns.

### 2026-11-26: B-054 Backend documentation reconciliation

- **Branch / PR:** `docs/B-054-backend-documentation-reconciliation` from `origin/v2-rebuild` (`259cf90`), worktree `loomora-back-B-054`.
- **What changed:** TASKS marks B-045 (#50), B-046 (#54), B-047 (#51), B-049 (#53), B-050 (#55), B-051 (#56) and B-052 (#57) done with full merge SHAs, and B-048 cites docs/02 instead of D8 and D9. docs/08 adds `users.time_format`, `week_starts_on` and the Google exchange-grant columns (and notes that `has_password` is derived), the R2 `todos` columns (`next_todo_id`, `remind_dismissed_at`, `deleted_at`, limits and defaults), the `daily_intentions`, `focus_sessions` and `notes` tables, a rewritten rule 9, and rules 13 to 15 (Focus sessions, notes, account deletion).
- **How it was verified:** Each PR confirmed merged with `gh pr view` and each merge commit confirmed an ancestor of `origin/v2-rebuild`. Every docs/08 column checked against `database/migrations`, model constants, request rules and the import code; cross-account handling checked in `ImportRequest::checkOwnership`, `NoteService` and the B-049 OpenAPI (409 for Focus). `git diff --check` passed. `npx @redocly/cli lint docs/openapi.yaml` is valid with the four existing warnings (`openapi.yaml` unchanged). No Markdown linter is configured in this repository, so none was run.
- **Problems:** None.
- **Questions:** `google_deletion_challenges`, Laravel's `sessions`, `cache` and `jobs` tables, and `password_reset_tokens` details are still not described in docs/08; they are internal and were left out. Should the R3/R4 owner specification be supplied so the remaining decision references can be resolved?

### 2026-11-26: B-053 Revision-aware Notes and conditional writes

- **Branch / PR:** `feat/B-053-notes-revisions` from `origin/v2-rebuild` (`c2a09c2`, B-054 included), worktree `loomora-back-B-053`. PR targets `v2-rebuild`.
- **What changed:** Implements the approved B-053 planner decisions above. Migration `2026_11_28_000000_add_revision_to_notes_table` adds `notes.revision` (integer, default 1, so existing rows read 1; PostgreSQL CHECK `revision >= 1`); rollback drops only the counter. The model defaults it to 1, casts it and keeps it out of `$fillable`, so create, import and edit ignore a client value. `NoteService` owns every note write under the existing row lock: an edit or delete with a stale `expected_revision` is a 409 before anything is written; a real edit, a delete and a restore of a deleted note add one; an edit that changes nothing keeps the revision; deleting an already deleted note is still 204 without a check. `ScheduleItemController::destroy` now detaches the block's notes (deleted ones included: block and occurrence date cleared, revision and `updated_at` bumped) in the same transaction before deleting the block; the foreign key's set-null remains. `POST /notes` returns 200 with the stored note for an identical replay of an active note (same visible fields as B-052) and 409 for changed content, a deleted note (never restored) or another account's UUID. `revision` is in every Note response. Import and the B-052 diagnostics are unchanged. `openapi.yaml`, docs/08 (`notes.revision`, rule 16) and TASKS updated; B-054 marked done (PR #58, `c2a09c2`). The PostgreSQL race plumbing moved from the Focus race test into `tests/Support/RowLockRace.php`, now shared by both race tests.
- **How it was verified:** `NotesRevisionTest` (26 tests, 31 cases with datasets) and `NotesRevisionConcurrencyTest` (2, PostgreSQL) were written first: 30 runnable cases failed on SQLite before the change (the PostgreSQL-only CHECK case skipped), all pass after. On PostgreSQL 17 (disposable cluster) two PATCHes, or a PATCH and a DELETE, with the same revision give one success and one 409, with the second request confirmed waiting on the row lock. Full PostgreSQL: 663 passed, 39 failed. Full SQLite: 627 passed, 45 PostgreSQL-only skipped, 30 failed. The failures are the same environmental `GoogleDeletionTest` (30) and `CredentialConcurrencyTest` (9, PostgreSQL) failures that an unmodified base shows on this machine (B-052 entry); no other test fails. Pint, PHPStan (no errors), `composer validate --strict`, Redocly (valid, four existing warnings) and `git diff --check` passed. Docker is not running on this machine; the CI `docker` job covers the image smoke test.
- **Problems:** The first race-test run failed in teardown: `DatabaseMigrations` rolls back after each test and the B-048 migration refuses while notes exist. The race test now deletes its notes after each case; the guard is unchanged.
- **Questions:** `composer audit --locked` and `--no-dev` both report 9 advisories in runtime Symfony packages published 2026-11-25 (`symfony/http-client` 4, `symfony/routing` 2, `symfony/mailer` 2, `symfony/http-kernel` 1). `composer.lock` is unchanged by B-053, and CI runs no audit. A separate dependency-patch task is needed; it was not done here.

### 2026-11-26: B-055 Dependency advisories and CI audit gate

- **Branch:** `claude/happy-faraday-y2jsqe` from `origin/v2-rebuild` (`2c95ed6`).
- **What changed:** `composer update 'symfony/*' --with-dependencies` moved `http-client`, `routing`, `mailer`, `http-kernel` and related Symfony packages to 7.4.24 (patch releases within the existing `^7.4` constraints; `composer.json` unchanged, no major upgrade needed). CI now runs `composer audit --locked` after install. B-053 marked done (PR #59, `2c95ed6`).
- **How it was verified:** `composer audit --locked`: 9 advisories before, none after. `composer validate --strict` passed. The sandbox could not download packages (its proxy refuses Composer's GitHub downloads), so tests, Pint and PHPStan were not run locally; CI is authoritative for them.

### 2026-11-26: B-056 Note pin, color and tags

- **Branch:** `claude/happy-faraday-y2jsqe` from `origin/v2-rebuild` (`65f7475`).
- **What changed:** See TASKS B-056. The import reuses `NoteRequest::fields`, so imported guest notes get the same rules. `NoteService::prepare` normalizes tags before every create, edit and import row, so dirty checks and replay comparisons see the stored form.
- **How it was verified:** `php -l` on every changed PHP file; Redocly valid with the four existing warnings. New `NotesOrganizeTest` covers defaults, normalization, validation, list order, revision bumps, identical/changed replays and import diagnostics. The sandbox cannot install Composer packages (its proxy refuses Composer's GitHub downloads), so Pest, Pint and PHPStan run in CI.
- **Questions:** None.

### 2026-11-26: B-057 Google sign-in or sign-up from either button

- **Why:** On the live site, "Sign in with Google" with a new address returned `account_not_found`. The owner asked for one button that signs in existing users and creates accounts for new ones.
- **How it was verified:** `php -l` on changed files; Redocly. Pest, Pint and PHPStan run in CI (the sandbox cannot install Composer packages).

### 2026-11-27: Live API reference at /docs

- **Why:** The owner asked for clean, live API docs.
- **What changed:** `GET /docs` renders `docs/openapi.yaml` with Scalar 1.78.0 (pinned on jsDelivr, SRI hash, Loomora colours, light only, no developer toolbar or AI agent); `GET /docs/openapi.yaml` serves the contract. `SecurityHeaders` sends a CSP scoped to the docs page (pinned Scalar path, inline styles, same-origin requests); every other response keeps `default-src 'none'`. `.dockerignore` now lets `docs/openapi.yaml` into the image. The spec lists the production server (`https://loomora-api.onrender.com/api/v1`) first.
- **How it was verified:** `php -l` on changed files; the spec parses (OpenAPI 3.1.0, 41 paths, 56 operations). The page was rendered in Chromium at 1440 and 375 px under the exact CSP, with the npm 1.78.0 bundle: no console errors, no CSP violations. Pest (`tests/Feature/ApiDocsTest.php`), Pint and PHPStan run in CI (the sandbox cannot install Composer packages). Redocly was not run (not pinned in the repo, and an unpinned `npx` fetch was not allowed).

### 2026-11-28: B-058 Ask Loomora AI chat design and help guide
- **Branch / PR:** `claude/trusting-wright-6llqvj` (docs only, for owner review).
- **What changed:** New `docs/B-058-ai-assistant-design.md` (suggest-and-confirm chat for signed-in users, stateless `POST /assistant/messages`, context and privacy rules, actions reusing `TodoInput` / `ScheduleItemInput`, limits, provider interface, screens, tests, tasks) and `docs/B-058-assistant-help-guide.md` (support knowledge with the exact UI labels from the frontend `en.json`, a "Not available yet" list, feedback hand-off rules and 20 sample questions). `docs/openapi.yaml`: tag `Assistant`, path `/assistant/messages` (marked planned), schemas `AssistantMessage`, `AssistantReply`, `AssistantAction`. Feature list section, DECISIONS I10, tasks B-058 (review) and B-059 (blocked on Q-AI-1).
- **How it was verified:** `npx @redocly/cli@1.34.5 lint docs/openapi.yaml`: valid, 4 warnings, the same 4 as before this change (localhost server, `/health` 4xx, two Google redirects 2xx). Help-guide labels checked against `Loomora_front/src/i18n/en.json`.
- **Problems:** none.
- **Questions:** Q-AI-1 (provider) in Open questions.

### 2026-11-28: B-059 Ask Loomora endpoint
- **Branch / PR:** `claude/trusting-wright-6llqvj` (the session's only push branch, so it follows B-058 on the same branch).
- **Plan:**
  1. Config and empty `.env.example` values; the help guide moves to `resources/assistant/` (shipped in the Docker image, unlike `docs/`) next to new `instructions.md`.
  2. `AssistantClient` interface with `GeminiClient` (`generateContent`, `x-goog-api-key`, 20 s timeout, one retry on 5xx, no retry on 429, no message text in logs).
  3. `AssistantContext` (own to-dos, 7-day schedule, intention, streak, 7-day totals; no email or notes) and `AssistantActions` (function declarations, and each suggestion checked by running `StoreTodoRequest` / `StoreScheduleItemRequest` as if the app had sent it).
  4. `AssistantMessageRequest`, `AssistantController`, route under `auth:sanctum` with limiter `assistant` (6/min and 30/day per user, 400/day app-wide).
  5. Pest tests with a faked Gemini.
- **What changed:** `config/assistant.php`, `.env.example` (`ASSISTANT_API_KEY`, `ASSISTANT_MODEL`), `resources/assistant/{instructions.md,help-guide.en.md}`, `app/Services/Assistant/*`, `app/Http/Requests/Assistant/AssistantMessageRequest.php`, `app/Http/Controllers/Api/V1/AssistantController.php`, `lang/en/assistant.php`, `routes/api.php`, `app/Providers/AppServiceProvider.php` (binding and limiter), `tests/Feature/AssistantTest.php`. `openapi.yaml`: no longer marked planned; limits stated; `create_todo` has no `notes` and `create_schedule_item` lists only the fields returned. `ASSISTANT_PROVIDER` was dropped from the design: there is one provider, and the interface keeps a second one cheap.
- **How it was verified:** `php -l` on every new and changed PHP file: no errors. `npx @redocly/cli@1.34.5 lint docs/openapi.yaml`: valid, the same 4 older warnings. Pest, Pint and PHPStan were **not** run here: `composer install` fails because package downloads from GitHub are refused in this sandbox (HTTP 403), so they must run in CI.
- **Problems:** Gemini function calling on `gemini-3.5-flash-lite` is assumed from the API docs and must be confirmed with the real key (send "Add Gym tomorrow at 6pm" and check a `create_todo` action comes back).
- **Questions:** none.
- **Follow-up (2026-11-29):** CI first failed on Pint (an extra blank line in `AssistantTest.php`); fixed, and the `test` and `docker` jobs then passed. The help guide gained an "Ask Loomora (this assistant)" section describing the frontend chat (UX-034) and what is sent to Gemini.

### 2026-11-29: Help guide sync with the frontend usability round (UX-036 to UX-039)
- **What changed:** `resources/assistant/help-guide.en.md` only: the pinned Daily intention, the priority color strip, the AM/PM clock picker for reminders and schedule times, the "Ask" button in the top bar, and the split of Ask Loomora into the offline App guide and this AI planner (frontend DEC-006). No code or API change.
- **How it was verified:** read through against the frontend strings in `Loomora_front/src/i18n/en.json`; no tests read this file.
- **Questions:** none.

### 2026-11-29: B-060 Several daily intentions per day
- **Branch / PR:** `feat/B-060-multiple-intentions` (owner asked for one branch per big task).
- **Plan:** see B-060 in TASKS.
- **What changed:** migration adds `position` and moves the unique key to (user, day, position) without touching existing rows; `DailyIntentionService` reads and replaces a day's ordered list in one transaction; new `GET`/`PUT /days/{date}/intentions`; the old `/intention` pair now reads and writes the first item so installed apps that have not updated keep working; import accepts several rows per day (up to 5, in order, the server copy still wins); the assistant context lists `intentions_today`. `openapi.yaml` and `08-data-model.md` updated.
- **How it was verified:** `php -l` on every changed file; `npx @redocly/cli@1.34.5 lint docs/openapi.yaml`: valid, the same 4 older warnings. Pest, Pint and PHPStan were not run here (`composer install` cannot download packages in this sandbox), so CI runs them.
- **Questions:** none.

### 2026-11-29: B-061 Web Push for to-do reminders

- **Branch:** `feat/B-061-push-notifications` into `v2-rebuild`.
- **What changed:** Added bearer-bound device subscriptions, VAPID-encrypted reminder delivery, and a rate-limited scheduler route. Push checks session and reminder eligibility before sending to each device. Snoozing re-arms a reminder, and revoking a token removes that device. Password resets and account deletion revoke all device registrations.
- **Verification:** The focused SQLite suite passed 45 tests and 222 assertions, including snooze and sign-out during delivery, stale provider responses, and the encrypted provider request. Redocly validated the API contract with four pre-existing warnings.
- **Open:** Render VAPID values, the one-minute scheduler, and end-to-end browser delivery are part of the deployment and frontend verification. A provider failure can skip a claimed push. The in-app reminder remains available.

### 2026-11-30 fix: say why Web Push is off in the logs

- **What changed:** when the VAPID setup is rejected, `WebPushSender` logs the library's reason (for example a wrong key length or subject format) with the key lengths and the subject's scheme, never a key. `GET /push/public-key` logs which `VAPID_*` variables are missing. Asked by the owner: the app said "push keys are missing" on Render after the keys were added.
- **How it was verified:** `php -l`; Pest, Pint and PHPStan run in CI (`composer install` is blocked in this sandbox).

### 2026-11-30 fix: GMP extension in the Docker image for Web Push

- **Problem:** on Render, `GET /push/public-key` returned 503 with valid VAPID keys. The new log showed the push library warning "install the GMP or BCMath extension"; Laravel turns that warning into an exception, so `WebPushSender::available()` failed.
- **What changed:** `Dockerfile` installs `libgmp-dev` and the `gmp` PHP extension.
- **How it was verified:** CI `docker` job builds the image; the owner checks the toggle on Render after deploy.

### 2026-11-30 chore: GitHub Actions calls the reminder scheduler

- **What changed:** `.github/workflows/reminder-scheduler.yml` POSTs `/api/v1/internal/run-scheduler` with `X-Scheduler-Token` every 5 minutes (and on demand), so push reminders are sent without an outside cron service. Needs the `SCHEDULER_TOKEN` repository secret (same value as on Render, 32+ characters); `LOOMORA_API_URL` variable is optional. Reminders can be up to about 5–10 minutes late because GitHub may delay scheduled runs.
- **How it was verified:** YAML reviewed; the first manual run (Actions → Reminder scheduler → Run workflow) shows the API's status.

### 2026-11-30 chore: pause the 5-minute reminder schedule; Cloud Run guide

- **Why:** the 5-minute schedule kept `loomora-api-sg` awake all month; with the owner's other free services the Render workspace ran out of its 750 free hours and every free service was suspended. The owner wants every service kept, at no cost.
- **What changed:** `reminder-scheduler.yml` runs only on demand. New `docs/DEPLOY-cloud-run.md`: move the API to Cloud Run (scales to zero, request-based billing) with a Cloud Scheduler job every minute, then point the frontend at it.
- **Open:** the owner creates the Google Cloud project and service; then a frontend PR switches `VITE_API_URL` and the CSP.

### 2026-12-12 fix: a repeating reminder keeps its local time across daylight saving

- **What changed:** `RepeatTodoService::createNext()` moves `remind_at` by the due-date distance in whole days in the user's time zone, so "remind me at 09:00" stays 09:00 local after a daylight-saving change (it was a fixed UTC distance, so it moved by an hour). DECISIONS I7 and the check-off text in `docs/openapi.yaml` updated.
- **Decision:** the owner approved this on 2026-12-12; it replaces the Q22 answer (keep the UTC distance). The frontend guest repeat does the same on its matching branch.
- **How it was verified:** new `RepeatTodoTest` case (Los Angeles, due 2026-10-30, weekly, reminder 16:00Z gives 2026-11-06 17:00Z) failed before the fix and passes; Pest 766 passed; Pint, PHPStan and the OpenAPI lint pass.

### 2026-12-15 feat: daily trackers and habits API (B-062)

- **What changed:** new `day_logs` table with `GET`/`PUT /days/{date}/log` (water glasses 0–20, mood heavy to bright, energy 1–5); new `habits` and `habit_checks` tables with `GET /habits?date=`, `PUT /habits` (ordered list, max 10) and `PUT`/`DELETE /habits/{id}/checks/{date}`. OpenAPI, data model, feature list and B-062 updated.
- **Decision:** owner request from a life-dashboard reference; skin routine left out by the owner. Groceries, money and month calendar not included.
- **Open:** guest-to-account import does not carry trackers yet.
- **How it was verified:** new `DayLogTest` (15) and `HabitTest` (11) failed before the code and pass; Pest 820 passed; Pint, PHPStan and the OpenAPI lint pass.

### 2026-12-15 B-063: import guest trackers and habits (branch `claude/tracker-import`)

- **What changed:** `POST /import` takes `day_logs`, `habits` and `habit_checks`. Rows the account already has are skipped, never overwritten. New habits go after the account's own. The counts come back only for lists that were sent, so older clients see the same reply as before.
- **How it was verified:** the 14 new tests failed before the code (13 red, one "nothing sent" case already passing) and pass after; Pint, PHPStan, Pest 833 passed; Redocly valid (same 4 warnings as `v2-rebuild`).
- **Problems / Questions:** none.

### 2026-12-15 docs: close merged review tasks

- **What changed:** B-057, B-059, B-060, B-062 and B-063 moved from `review` to `done`. Their open boxes were CI and lint checks, now proven: CI on `v2-rebuild` head `f2da895` is green (Pint, PHPStan, Pest on PostgreSQL, Docker); Pest on SQLite locally: 788 passed, 45 skipped (PostgreSQL-only concurrency and migration tests); `npx @redocly/cli@1.34.5 lint docs/openapi.yaml` valid (4 known warnings).
- **Still in review:** B-061 (Web Push). Done needs the owner to configure VAPID and the scheduler on Render, then a live delivery check.

### 2026-12-15 docs: README "How the API works" and a published API reference

- **What changed:** the README states the v2 status, explains the five rules every endpoint follows (auth, response shape, local days, safe guest import, rate limits), maps the endpoint areas, and lists every setting in `.env.example`. A new `API docs` workflow builds `docs/openapi.yaml` into a Redocly page on GitHub Pages; CI gains a `contract` job that lints the contract on every pull request (the repo rules required it, CI did not run it).
- **How it was verified:** both workflow files parse as YAML; `redocly build-docs` builds the page locally and it renders in Chromium (14 groups). `redocly@1.34.5 lint` valid. Every `.env.example` key appears in the README.
- **Owner step:** Settings → Pages → Source: GitHub Actions, once. Until then the API docs workflow cannot deploy and the README link shows 404.

### 2026-12-15 B-064: tracker history for Insights (branch `claude/trackers-chart`)

- **What changed:** `GET /api/v1/stats/trackers?from=&to=` returns `{data: {from, to, habits_total, days: [{date, water_glasses, mood, energy, habits_done}]}}`, one row for every day in the range (untracked days have 0 glasses and no mood or energy). It uses the same range rules as `/stats/summary` (dates required, `to` not before `from`, at most 92 days). `habits_done` counts only ticks of habits the user still has. Contract and README updated. Frontend F-064 draws it on Insights.
- **How it was verified:** the new `TrackerStatsTest.php` (7) failed first, then passed; Pint, PHPStan; Pest on PostgreSQL 840 passed, and on SQLite; `npx @redocly/cli@1.34.5 lint docs/openapi.yaml` valid (4 known warnings).
- **Owner steps:** collected in the frontend repo's `docs/OWNER-STEPS.md` (merge this before the frontend PR).
- **Problems / Questions:** none.

### 2026-12-15 docs: B-064 done after the deployment check

- **What changed:** B-064 moved to `done`. PR #79 merged with CI green, and the endpoint is live on Render.
- **How it was verified:** `/up` answers 200; `GET /api/v1/stats/trackers` answers 401 without a token while an unknown route answers 404, so the new route is deployed. The frontend shows it on Insights (checked live as a guest; see the frontend PROGRESS note).
- **Problems / Questions:** the `API docs` workflow's `publish` job fails with "Ensure GitHub Pages has been enabled". This is the owner step in the frontend repo's `docs/OWNER-STEPS.md` (step 3); no code change is needed.

### 2026-12-15 fix: a missing item answers "Not found." (branch `claude/bughunt-not-found`)

- **Bug:** every 404 on the API (another user's habit, a missing to-do or schedule item, an unknown route) answered with Laravel's internal text, such as `No query results for model [App\Models\Habit] <id>`, even with `APP_DEBUG=false`. That names internal classes and echoes the id, and it breaks the contract's `NotFound` example (`{"message": "Not found."}`).
- **Fix:** `bootstrap/app.php` renders every API 404 as `{"message": __('http.not_found')}` (new `lang/en/http.php`). Web routes keep Laravel's own page. The frontend reads only the status, so nothing changes there.
- **Also checked, all correct:** another user's habit cannot be ticked, unticked or reused (404 / 422); day logs reject bad dates, water outside 0 to 20, decimals, unknown moods, energy above 5 and missing fields; habits reject long or blank titles, more than 10, duplicate and non-UUID ids; tracker stats reject reversed and over-92-day ranges and need a token; ticks are idempotent and limited to 366 days from today.
- **How it was verified:** the new `NotFoundResponseTest.php` (4) failed first, then passed; Pint, PHPStan; Pest on PostgreSQL 844 passed. `docs/openapi.yaml` is unchanged, because it already promised this shape.
- **Problems / Questions:** none.


### 2026-12-16 feat: Web Push when a Focus countdown phase ends (B-065, branch `feat/focus-end-push`)

- **What changed:** new `focus_alarms` table and `PUT /focus-alarm`. While a countdown phase runs, the frontend sends the time left. The server stores the end from its own clock, and clears it on pause, waiting or finish. `reminders:push-due` now also pushes phases that ended in the last 10 minutes (`type: focus_end`, title and body from `lang/en/push.php`, `url: /focus`). The device loop is shared with to-do reminders, so gone devices and sign-outs during delivery are handled the same way.
- **Ordering:** each update carries the timer's session id and revision. A lower revision from the same session, a repeat of an already pushed revision, and a clear from another session change nothing, so a late request cannot bring back an alarm or cancel a newer session.
- **How it was verified:** `FocusAlarmTest.php` (17) failed first, then passed; `PushReminderTest.php` still passes on the shared delivery code; Pint, PHPStan; Pest on PostgreSQL 861 passed; Redocly lint valid (the same 4 warnings as `v2-rebuild`).
- **Problems / Questions:** delivery needs the owner's Web Push setup and a scheduler that runs every minute. Today the scheduler only runs by hand (paused 2026-11-30 to save Render hours; `docs/DEPLOY-cloud-run.md` adds a one-minute Cloud Scheduler job). With a one-minute job a notification can arrive up to a minute after the phase ends.

### 2026-12-16 chore: composer patch and minor updates (branch `chore/composer-minor-updates`)

- **What changed:** `composer.lock` only, inside the existing version limits: sanctum 4.3.3 → 4.5.0, socialite 5.31 → 5.33, php-jwt 7.2.1 → 7.3.1, symfony/http-client 7.4.24 → 7.4.26, and dev tools larastan 3.14, pail 1.3, pint 1.33, sail 1.72. `minishlink/web-push` stays pinned at 11.0.0 as chosen when Web Push was added. Laravel stays on 12.
- **Security follow-up:** advisories published on 2026-12-17 (33 across Guzzle and Symfony, several high, including http-foundation, http-kernel and mime) failed CI's `composer audit`. Guzzle 7.18.0 → 7.19.1, psr7 2.13.8 and Symfony 7.4.26 → 7.4.27 fix them all.
- **How it was verified:** `composer audit --locked` reported 33 advisories before and none after; Pint, PHPStan and Pest (861 passed) pass.
- **Problems / Questions:** Laravel 12 no longer gets bug fixes and its security fixes end around February 2027; the move to Laravel 13 should be its own task.

### 2026-12-18 feat: download my data (B-066, branch `feat/data-export`)

- **What changed:** `GET /me/export` returns everything the account holds as one file (`{data: DataExport}`), read in one transaction: account, to-dos and subtasks, schedule items, exceptions, check-ins, Focus sessions, notes, intentions, day logs, habits, habit ticks and the account's feedback. Each list uses the row shape of `POST /import`, so the guest file the front end builds matches. Deleted rows, the password, sign-in tokens and push keys are left out. 5 downloads per hour per account; `Cache-Control: no-store`.
- **How it was verified:** `AccountExportTest.php` (6): auth, a round trip that imports one row of every kind and gets the same rows back, feedback, deleted rows and another account left out, no password, token or push key anywhere in the body, and the hourly limit. Pint, PHPStan, Pest (867 passed) and Redocly lint pass. A one-off timing with 500 to-dos, 100 schedule items and 10,000 check-ins: 289 ms, a 1.7 MB file, about 5 MB of extra memory.
- **Problems / Questions:** found while testing, fixed separately: `POST /import` rejects two schedule items, or two weekly to-dos, that share a weekday (`distinct` on a nested wildcard compares across rows).

### 2026-12-18 fix: the bare server address answers (B-067, branch `fix/root-status`)

- **Bug:** UptimeRobot reported the API down for 8 hours, with 91% uptime over 7 days. The live API was up: `/api/v1/health` returned 200 throughout. The monitor checks `https://loomora-api-sg.onrender.com/`, and that address had no route, so every check got a 404, which counts as down. The other incidents come from Render's free plan: it sleeps after 15 minutes idle, the monitor checked every 17 minutes, and the wake-up took about 20 s, so slow checks failed.
- **Fix:** `GET /` now answers like the cheap health check (`{"status":"ok"}`). The owner step points the monitor at `/api/v1/health`.
- **How it was verified:** the new `HealthTest` case failed with a 404 before the route and passes now. Pint, PHPStan, Pest.
- **Problems / Questions:** none.

### 2026-12-18 fix: import schedule items and weekly to-dos that share a weekday (B-068, branch `fix/import-shared-weekdays`)

- **Bug:** signing up with a guest plan that had two schedule items on the same weekday (for example two Monday classes), or two weekly to-dos on the same day, failed with 422, so the plan stayed on the device.
- **Cause:** `distinct` on `schedule_items.*.days.*` and `todos.*.repeat_rule.days.*` compared the days of all rows together.
- **Fix:** a new rule, `DistinctInOwnList`, compares a day only with its own list. A day listed twice in one item is still rejected, with the same error key as before.
- **How it was verified:** `ImportSharedWeekdaysTest` (4) failed before the fix and passes now. The existing import, schedule item and repeat tests still pass. Pint, PHPStan, Pest.
- **Problems / Questions:** none.

### 2026-12-18 docs: correct the uptime monitor advice (branch `docs/uptime-monitor-correction`)

- **What was wrong:** the B-067 owner step said to check every 5 minutes to keep the free Render service awake. That is what used up the workspace's 750 free hours on 2026-11-30 (see the reminder scheduler note above), so it must not be done again.
- **What is true now:** the monitor checks `/api/v1/health`. On the free plan the service sleeps after 15 minutes, and the first request wakes it (about 20 to 60 s, sometimes a quick 503 from Render while it starts). A check that lands on a sleeping service reads Down, though the app works. Measured on 2026-12-18 22:52 UTC: the first request got 503, then 20 requests in a row got 200 in 0.3 to 1 s.
- **Owner step:** front `docs/OWNER-STEPS.md` step 5 now says to check every 30 minutes or less often, to read Down as asleep, and that a monitor that is green all day needs the Cloud Run move (`docs/DEPLOY-cloud-run.md`) or a paid plan.
- **Problems / Questions:** none.

### 2026-12-22 fix: backend reliability and speed audit (B-069, branch `claude/confident-davinci-h39pxa`)

- **Plan:** record a baseline of every check; measure the slow paths; look for writes that two devices can make at once; reproduce each suspicion with a failing test; fix; compare old and new output.
- **What changed:**
  - Streak: 25 daily blocks over 300 days took 7.5 s of CPU and now takes about 0.02 to 0.06 s. 30-day stats for the same user went from 7.8 s to about 0.09 s. This runs on every check-off and app open.
  - Repeating to-dos: the check-off reads the row again under a lock, so a second device sees the first one's next to-do.
  - Habits and intentions: a list save locks the user row (`User::lockForWrites()`, also used by the Focus alarm). Before, two overlapping habit saves answered 500 and two intention saves mixed both lists.
  - `league/commonmark` updated for a security advisory.
- **How it was verified:** old and new streak code gave the same output for random users in four time zones. The race tests run two real processes on PostgreSQL and failed before the fixes. Full suite on PostgreSQL: 877 passed. Pint and PHPStan pass. No endpoint, request or response changed, so `docs/openapi.yaml` is unchanged.
- **Problems:** web push tests need the PHP `gmp` or `bcmath` extension locally; the production image already has `gmp`.
- **Questions:** Q-B069 above.

### 2026-12-23 feat: count only open to-dos in the 500 limit (B-070, branch `claude/confident-davinci-h39pxa`)

- **Plan:** write failing tests; count open rows when adding and importing; keep the import exemption for repeats (I9); update the contract and docs.
- **What changed:** finished to-dos no longer count toward the 500, in `POST /todos` and `POST /import`. The message says "open to-dos". Every request accepted before is still accepted. No migration and no change to request or response shapes.
- **How it was verified:** the new tests failed before the change. Pest, Pint, PHPStan and Redocly pass.
- **Problems:** when an import is split into calls, one open repeat can count for one call before its finished original arrives. The app now sends repeat chains first, so this only matters if the account already holds 500 open to-dos; the guest plan is then kept on the device.
- **Questions:** none. Q-B069 is answered. Merge this before the front's F-068.
