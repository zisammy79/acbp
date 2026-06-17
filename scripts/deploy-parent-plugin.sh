#!/usr/bin/env bash
# Atomic Parent ACBP plugin deployment.
# Usage: ./scripts/deploy-parent-plugin.sh [--dry-run] [user@host:/path/to/wp-content/plugins/autonomous-content-bot]
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DRY_RUN=0
TARGET="${DEPLOY_TARGET:-root@po-m.site:/var/www/html/wp-content/plugins/autonomous-content-bot}"

for arg in "$@"; do
  case "$arg" in
    --dry-run) DRY_RUN=1 ;;
    *@*:*|*:*/*) TARGET="$arg" ;;
  esac
done

REMOTE_HOST="${TARGET%%:*}"
REMOTE_PATH="${TARGET#*:}"
STAGING="${REMOTE_PATH}.staging-$(date +%Y%m%d%H%M%S)"
BACKUP="${REMOTE_PATH}.backup-$(date +%Y%m%d%H%M%S)"
COMMIT="$(git -C "$ROOT" rev-parse --short HEAD 2>/dev/null || echo unknown)"
ARTIFACT="$ROOT/build/acbp-parent-${COMMIT}.tar.gz"

echo "==> Preflight"
php -l "$ROOT/autonomous-content-bot.php" >/dev/null
find "$ROOT/includes/customers" -name '*.php' -exec php -l {} \; >/dev/null
mkdir -p "$ROOT/build"

echo "==> Build artifact from commit ${COMMIT}"
tar -czf "$ARTIFACT" \
  -C "$ROOT" \
  autonomous-content-bot.php \
  includes/ \
  scripts/customer_publish_via_stdin.php \
  scripts/fresco_lighthouse_article_run.php \
  scripts/fresco_month1_seed.php \
  scripts/fresco_month1_article_run.php \
  .qa/fixtures/

sha256sum "$ARTIFACT" | tee "$ROOT/build/acbp-parent-${COMMIT}.sha256"

if [[ "$DRY_RUN" -eq 1 ]]; then
  echo "DRY_RUN ok: artifact $ARTIFACT"
  tar -tzf "$ARTIFACT" | head -20
  exit 0
fi

echo "==> Upload artifact"
scp -q "$ARTIFACT" "${REMOTE_HOST}:/tmp/acbp-parent-deploy.tar.gz"

echo "==> Remote atomic swap"
ssh "$REMOTE_HOST" bash -s <<EOF
set -euo pipefail
mkdir -p "$STAGING"
tar -xzf /tmp/acbp-parent-deploy.tar.gz -C "$STAGING"
php -l "$STAGING/autonomous-content-bot.php"
if [[ -d "$REMOTE_PATH" ]]; then
  cp -a "$REMOTE_PATH" "$BACKUP"
fi
rsync -a --delete "$STAGING/" "$REMOTE_PATH/"
wp --path=/var/www/html --allow-root eval 'if (class_exists("ACB_Article_Run_DB")) { ACB_Article_Run_DB::create_tables(); ACB_Article_Run_DB::update_table_version(); ACB_Client_Roles::register(); echo "migrated\n"; }' || true
CODE=\$(curl -s -o /dev/null -w "%{http_code}" https://po-m.site/wp-json/acb/v1/ping)
if [[ "\$CODE" != "401" ]]; then
  echo "Health check failed: /ping returned \$CODE" >&2
  if [[ -d "$BACKUP" ]]; then
    rsync -a --delete "$BACKUP/" "$REMOTE_PATH/"
    echo "Rolled back to $BACKUP" >&2
  fi
  exit 1
fi
echo "Deploy OK. Backup: $BACKUP"
EOF

echo "==> Post-deploy checks"
curl -s -o /dev/null -w "ping=%{http_code}\n" https://po-m.site/wp-json/acb/v1/ping
echo "Artifact: $ARTIFACT"
