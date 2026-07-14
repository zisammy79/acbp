#!/usr/bin/env bash
# Deploy ACB Site Connector to Fresco child atomically.
# WordPress manual upload ZIP: ./scripts/build-connector-wp-zip.sh
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
TARGET="${CONNECTOR_DEPLOY_TARGET:-root@fresco.cafe:/var/www/html/wp-content/plugins/acb-site-connector}"
DRY_RUN=0
SSH_OPTS=()
if [[ -n "${ACB_SSH_OPTIONS:-}" ]]; then
  # shellcheck disable=SC2206
  SSH_OPTS=( ${ACB_SSH_OPTIONS} )
fi
[[ "${1:-}" == "--dry-run" ]] && DRY_RUN=1

COMMIT="$(git -C "$ROOT" rev-parse --short HEAD 2>/dev/null || echo unknown)"
ARTIFACT="$ROOT/build/acbp-connector-${COMMIT}.tar.gz"
mkdir -p "$ROOT/build"

tar -czf "$ARTIFACT" -C "$ROOT/acb-site-connector" .
sha256sum "$ARTIFACT" | tee "$ROOT/build/acbp-connector-${COMMIT}.sha256"

if [[ "$DRY_RUN" -eq 1 ]]; then
  echo "DRY_RUN ok: $ARTIFACT"
  exit 0
fi

REMOTE_HOST="${TARGET%%:*}"
REMOTE_PATH="${TARGET#*:}"
BACKUP="${REMOTE_PATH}.backup-$(date +%Y%m%d%H%M%S)"
STAGING="${REMOTE_PATH}.staging-$(date +%Y%m%d%H%M%S)"

scp "${SSH_OPTS[@]}" -q "$ARTIFACT" "${REMOTE_HOST}:/tmp/acbp-connector-deploy.tar.gz"
ssh "${SSH_OPTS[@]}" "$REMOTE_HOST" bash -s <<EOF
set -euo pipefail
mkdir -p "$STAGING"
tar -xzf /tmp/acbp-connector-deploy.tar.gz -C "$STAGING"
php -l "$STAGING/acb-site-connector.php"
cp -a "$REMOTE_PATH" "$BACKUP" 2>/dev/null || true
rsync -a --delete "$STAGING/" "$REMOTE_PATH/"
CODE=\$(curl -s -o /dev/null -w "%{http_code}" https://fresco.cafe/wp-json/acb-connector/v1/status)
if [[ "\$CODE" != "401" && "\$CODE" != "403" ]]; then
  echo "Health failed: status=\$CODE" >&2
  [[ -d "$BACKUP" ]] && rsync -a --delete "$BACKUP/" "$REMOTE_PATH/"
  exit 1
fi
echo "Connector deploy OK backup=$BACKUP"
EOF
