# Deploying HelpKiwi to Google Cloud Run (`helpkiwi.com`)

HelpKiwi uses a **cost-staged Google Cloud Run architecture**: start lean and near-$0/mo for launch, then scale cleanly to millions of widget loads with zero code rewrite.

---

## 1. Architecture Overview (3 Cost Stages)

1. **Stage 1 — Beta Mode (Option 2 — Now, ~$0–$2/mo extra):**
   - Single stateless **Cloud Run** service (`helpkiwi-web`) in `gitserver-1146` (`us-central1`) running Nginx + PHP 8.4 FPM under `supervisord` (`min-instances=0`, scales to zero when idle).
   - Connects privately via **Direct VPC Egress** (`--network=default --subnet=default --vpc-egress=private-ranges-only`, zero VPC Connector fee) to an isolated `helpkiwi` database + dedicated user on our existing shared `gitserver-1146` VM's MariaDB (port `3306` restricted strictly to internal VPC traffic).
   - Outgoing email uses Google Workspace SMTP Relay (`smtp-relay.gmail.com:587`) with `helpkiwi-prod-mail-password` from GCP Secret Manager.
   - `GET /health` serves Cloud Run readiness/liveness probes.
2. **Stage 2 — Growing Traffic:**
   - Put **Cloud CDN** (or Cloudflare) in front of `helpkiwi.com` — `/widget.js` (`max-age=3600`) and `GET /api/widget/{siteKey}/config` (`s-maxage=60, Vary: Origin`) are served straight from the edge.
3. **Stage 3 — Full Release High Scale (Zero Code Rewrite):**
   - Migrate DB to **Cloud SQL** (`CLOUDSQL_INSTANCE=...`) and swap `CACHE_STORE` / `QUEUE_CONNECTION` to Redis.
   - Deploy the exact same container image in multiple modes (`APP_MODE=web|api|worker`) and bind `AnalyticsEventRecorder` to **Pub/Sub → ClickHouse**.

---

## 2. One-Time Google Cloud Setup

1. Create or select a GCP project (e.g. `helpkiwi-prod`) and enable billing.
2. Enable required APIs:
   ```bash
   gcloud services enable run.googleapis.com cloudbuild.googleapis.com artifactregistry.googleapis.com secretmanager.googleapis.com
   ```
3. Create an Artifact Registry Docker repository:
   ```bash
   gcloud artifacts repositories create helpkiwi \
     --repository-format=docker \
     --location=us-central1
   ```
4. Store production secrets in **Google Secret Manager** (see `deploy/env.production.example`):
   - `APP_KEY`
   - `DB_PASSWORD`
   - `LLM_API_KEY`
   - `MAIL_PASSWORD` (Google Workspace App Password)

---

## 3. Deploy (Dry-Run First!)

Preview the exact build & deploy commands without touching GCP:

```bash
PROJECT_ID=helpkiwi-prod REGION=us-central1 ./deploy/deploy-cloudrun.sh
```

When ready to execute Cloud Build and deploy to Cloud Run:

```bash
APPLY=1 PROJECT_ID=helpkiwi-prod REGION=us-central1 ./deploy/deploy-cloudrun.sh
```

---

## 4. Custom Domain (`helpkiwi.com`) & DNS

1. In Cloud Run → **Manage Custom Domains** → map `helpkiwi.com` and `www.helpkiwi.com` to `helpkiwi-web`.
2. Add the DNS records provided by Google Cloud at your domain registrar.
3. Google Cloud automatically provisions and renews managed HTTPS SSL certificates.

---

## 5. Post-Deploy Verification

```bash
curl -fsS https://helpkiwi.com/health
curl -fsSI https://helpkiwi.com/widget.js
```

Run database migrations cleanly via a Cloud Run Job (or temporarily with `RUN_MIGRATIONS=true` on first deploy, then set back to `false`).
