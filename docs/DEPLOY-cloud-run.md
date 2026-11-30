# Moving the API to Google Cloud Run (free tier)

Why: Render's free plan shares 750 hours a month across every free service in a workspace. Cloud Run
scales to zero and bills only while a request runs, so Loomora's API, and a reminder job every minute,
fit in its free tier without using Render hours.

The image needs no change: `docker/entrypoint.sh` already listens on `$PORT` (Cloud Run sets 8080)
and the database is Neon, which Cloud Run reaches over the internet.

## 1. Create the service (Google Cloud Console, no command line)

1. console.cloud.google.com → create a project (for example `loomora`) and link a billing account.
   The free tier covers this app's traffic; you can add a budget alert of $1 under Billing → Budgets.
2. Cloud Run → **Deploy container** → **Service** → **Continuously deploy from a repository**.
   Connect GitHub, pick `danishsary8/loomora_back`, branch `^v2-rebuild$`, build type **Dockerfile**.
3. Settings:
   - Region: `asia-southeast1` (Singapore).
   - Authentication: **Allow unauthenticated invocations** (it is a public API; Sanctum protects routes).
   - Billing: **Request-based**. Minimum instances: **0**. Maximum instances: **1**.
   - Memory 512 MiB, CPU 1, request timeout 60 s.
4. **Variables & secrets**: copy every environment variable from Render's `loomora-api-sg`
   (APP_KEY, APP_URL, DB_URL, GOOGLE_*, ASSISTANT_*, VAPID_*, SCHEDULER_TOKEN, mail settings, and
   `LOG_CHANNEL=stderr`). Change `APP_URL` and `GOOGLE_REDIRECT_URI` to the new Cloud Run address
   once it is shown (step 5). Do not set `PORT`.
5. Create. Copy the service URL (`https://loomora-api-…-as.a.run.app`) and check
   `<url>/api/v1/health` answers `{"status":"ok"}`.

## 2. Reminder job (Cloud Scheduler, 3 jobs free)

Cloud Scheduler → **Create job**:
- Frequency: `* * * * *` (every minute), time zone UTC.
- Target: **HTTP**, URL `<cloud-run-url>/api/v1/internal/run-scheduler`, method **POST**.
- Headers: `X-Scheduler-Token` = the same `SCHEDULER_TOKEN` value.
Run it once with **Force run**; the job log should show status 204.

## 3. Point the app at the new API

These are code changes in `Loomora_front` (one PR):
- `VITE_API_URL` on Vercel → `<cloud-run-url>/api/v1`.
- `vercel.json` Content-Security-Policy `connect-src` → the Cloud Run origin instead of
  `https://loomora-api-sg.onrender.com`.
- Google Cloud Console → OAuth client → add `<cloud-run-url>/api/v1/auth/google/callback` as an
  authorized redirect URI.

## 4. After a week with no problems

Suspend the Render services `loomora-api-sg` and `loomora-api`, so they stop using free hours.
Every device must turn Notifications on again only if the VAPID keys change; copying them keeps
existing devices working.
