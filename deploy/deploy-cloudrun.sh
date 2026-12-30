#!/usr/bin/env bash
set -euo pipefail

# HelpKiwi — Google Cloud Run Deployment Script
# DRY-RUN BY DEFAULT! Set APPLY=1 to execute Cloud Build and Cloud Run deployment.
#
# Example dry-run:
#   PROJECT_ID=my-gcp-project REGION=us-central1 ./deploy/deploy-cloudrun.sh
#
# Example live deploy (after explicit confirmation):
#   APPLY=1 PROJECT_ID=my-gcp-project REGION=us-central1 ./deploy/deploy-cloudrun.sh

PROJECT_ID="${PROJECT_ID:-gitserver-1146}"
REGION="${REGION:-us-central1}"
SERVICE_NAME="${SERVICE_NAME:-helpkiwi-web}"
REPO_NAME="${REPO_NAME:-helpkiwi}"
IMAGE_TAG="${IMAGE_TAG:-$(git rev-parse --short HEAD 2>/dev/null || date +%Y%m%d%H%M%S)}"
APPLY="${APPLY:-0}"
SERVICE_ACCOUNT="${SERVICE_ACCOUNT:-helpkiwi-prod@${PROJECT_ID}.iam.gserviceaccount.com}"
CLOUDSQL_INSTANCE="${CLOUDSQL_INSTANCE:-gitserver-1146:us-central1:wia-db}"
APP_KEY_SECRET="${APP_KEY_SECRET:-helpkiwi-prod-app-key:latest}"
DB_PASSWORD_SECRET="${DB_PASSWORD_SECRET:-helpkiwi-prod-db-password:latest}"
LLM_API_KEY_SECRET="${LLM_API_KEY_SECRET:-helpkiwi-prod-llm-api-key:latest}"
MAIL_PASSWORD_SECRET="${MAIL_PASSWORD_SECRET:-helpkiwi-prod-mail-password:latest}"
RUN_MIGRATIONS="${RUN_MIGRATIONS:-false}"

if [ -z "$PROJECT_ID" ]; then
    echo "ERROR: Set PROJECT_ID (e.g. PROJECT_ID=my-gcp-project ./deploy/deploy-cloudrun.sh)" >&2
    exit 1
fi

IMAGE_URI="${REGION}-docker.pkg.dev/${PROJECT_ID}/${REPO_NAME}/${SERVICE_NAME}:${IMAGE_TAG}"

BUILD_CMD=(
    gcloud builds submit
    --project "$PROJECT_ID"
    --region "$REGION"
    --tag "$IMAGE_URI"
    .
)

DEPLOY_CMD=(
    gcloud run deploy "$SERVICE_NAME"
    --project "$PROJECT_ID"
    --region "$REGION"
    --image "$IMAGE_URI"
    --service-account "$SERVICE_ACCOUNT"
    --platform managed
    --allow-unauthenticated
    --port 8080
    --cpu 1
    --memory 512Mi
    --min-instances 0
    --max-instances 10
    --concurrency 80
    --timeout 60
    --set-env-vars "APP_NAME=HelpKiwi,APP_ENV=production,APP_DEBUG=false,APP_URL=https://helpkiwi.com,APP_MODE=web,LOG_CHANNEL=stderr,DB_CONNECTION=mysql,DB_DATABASE=helpkiwi,DB_USERNAME=helpkiwi_app,DB_SOCKET=/cloudsql/${CLOUDSQL_INSTANCE},SESSION_DRIVER=database,SESSION_SECURE_COOKIE=true,CACHE_STORE=database,QUEUE_CONNECTION=database,LLM_BASE_URL=https://api.openai.com/v1,LLM_MODEL=gpt-6-luna,LLM_API_MODE=responses,LLM_PROMPT_CACHING=true,CRAWLER_ALLOW_LOCAL=false,MAIL_MAILER=smtp,MAIL_HOST=smtp-relay.gmail.com,MAIL_PORT=587,MAIL_SCHEME=smtp,MAIL_USERNAME=admin@helpkiwi.com,MAIL_FROM_ADDRESS=notifications@helpkiwi.com,MAIL_FROM_NAME=HelpKiwi,SUPPORT_EMAIL=support@helpkiwi.com,RUN_MIGRATIONS=${RUN_MIGRATIONS}"
    --set-secrets "APP_KEY=${APP_KEY_SECRET},DB_PASSWORD=${DB_PASSWORD_SECRET},LLM_API_KEY=${LLM_API_KEY_SECRET},MAIL_PASSWORD=${MAIL_PASSWORD_SECRET}"
)

if [ -n "$CLOUDSQL_INSTANCE" ]; then
    DEPLOY_CMD+=(--add-cloudsql-instances "$CLOUDSQL_INSTANCE")
fi

echo "============================================================"
echo "HelpKiwi Cloud Run Deployment Plan"
echo "  Project:  $PROJECT_ID"
echo "  Region:   $REGION"
echo "  Service:  $SERVICE_NAME"
echo "  Image:    $IMAGE_URI"
echo "  Mode:     $([ "$APPLY" = "1" ] && echo "LIVE APPLY" || echo "DRY-RUN (no changes)")"
echo "============================================================"
echo ""
echo "[1/2] Build command:"
printf '  %q' "${BUILD_CMD[@]}"; echo ""
echo ""
echo "[2/2] Deploy command:"
printf '  %q' "${DEPLOY_CMD[@]}"; echo ""
echo ""

if [ "$APPLY" != "1" ]; then
    echo "DRY-RUN complete. Re-run with APPLY=1 when ready to build and deploy."
    exit 0
fi

"${BUILD_CMD[@]}"
"${DEPLOY_CMD[@]}"

echo ""
echo "Deployment complete. Verify health check:"
SERVICE_URL=$(gcloud run services describe "$SERVICE_NAME" --project "$PROJECT_ID" --region "$REGION" --format 'value(status.url)')
echo "  curl -fsS ${SERVICE_URL}/health"
