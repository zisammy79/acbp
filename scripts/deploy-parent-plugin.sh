#!/usr/bin/env bash
# Atomic Parent ACBP plugin deployment (merge, never --delete).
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
BACKUP="${REMOTE_PATH}.backup-$(date +%Y%m%d%H%M%S)"
COMMIT="$(git -C "$ROOT" rev-parse --short HEAD 2>/dev/null || echo unknown)"
ARTIFACT="$ROOT/build/acbp-parent-${COMMIT}.tar.gz"

echo "==> Preflight"
php -l "$ROOT/autonomous-content-bot.php" >/dev/null
mkdir -p "$ROOT/build"

echo "==> Build plugin artifact ${COMMIT}"
if [[ -d "$ROOT/assets" ]]; then
  tar -czf "$ARTIFACT" -C "$ROOT" autonomous-content-bot.php acb-error-detector.php includes assets scripts
else
  tar -czf "$ARTIFACT" -C "$ROOT" autonomous-content-bot.php acb-error-detector.php includes scripts
fi

sha256sum "$ARTIFACT" | tee "$ROOT/build/acbp-parent-${COMMIT}.sha256"

if [[ "$DRY_RUN" -eq 1 ]]; then
  echo "DRY_RUN ok"; tar -tzf "$ARTIFACT" | wc -l; exit 0
fi

echo "==> Backup + deploy"
ssh "$REMOTE_HOST" "test -d '$REMOTE_PATH' && cp -a '$REMOTE_PATH' '$BACKUP' || true"
scp -q "$ARTIFACT" "${REMOTE_HOST}:/tmp/acbp-parent-deploy.tar.gz"
ssh "$REMOTE_HOST" "STAGING='${REMOTE_PATH}.staging-$(date +%Y%m%d%H%M%S)' && mkdir -p \"\$STAGING\" && tar -xzf /tmp/acbp-parent-deploy.tar.gz -C \"\$STAGING\" && php -l \"\$STAGING/autonomous-content-bot.php\" && rsync -a \"\$STAGING/\" '${REMOTE_PATH}/' && wp --path=/var/www/html --allow-root eval-file '${REMOTE_PATH}/scripts/fresco_tenant_setup.php' 2>/dev/null || true"
ssh "$REMOTE_HOST" "wp --path=/var/www/html --allow-root eval 'ACB_Article_Run_DB::create_tables(); ACB_Article_Run_DB::update_table_version(); ACB_Client_Roles::register(); echo \"migrated\";' 2>&1 | tail -1"
CODE=$(curl -s -o /dev/null -w "%{http_code}" https://po-m.site/wp-json/acb/v1/ping)
if [[ "$CODE" != "401" ]]; then
  echo "Health failed ping=$CODE; rolling back" >&2
  ssh "$REMOTE_HOST" "rsync -a '${BACKUP}/' '${REMOTE_PATH}/'"
  exit 1
fi
echo "Deploy OK backup=$BACKUP ping=$CODE"
