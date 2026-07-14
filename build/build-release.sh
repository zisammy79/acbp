#!/usr/bin/env bash
# build-release.sh — canonical, reproducible release builder for the
# Autonomous Content Bot parent plugin and the ACB Site Connector.
#
# Product-owned tooling. Self-contained: bash + git + zip + sha256sum.
#
# Guarantees:
#   * Refuses to build from a dirty working tree (override requires an
#     explicit audited reason: --allow-dirty-audited "<reason>").
#   * Builds strictly from the COMMITTED tree (git archive of HEAD) —
#     never from loose working-tree files, never from .env* or any file
#     outside build/manifest-parent.txt / build/manifest-connector.txt.
#   * Byte-reproducible zips: normalized mtimes (commit timestamp),
#     sorted entry order, no extra zip metadata (-X), TZ=UTC.
#   * Emits SHA256 sidecar files into build/dist/.
#
# Usage: build/build-release.sh [--allow-dirty-audited "<reason>"] [--out <dir>]
set -euo pipefail

ALLOW_DIRTY_REASON=""
OUT_DIR=""
while [ $# -gt 0 ]; do
  case "$1" in
    --allow-dirty-audited)
      shift
      [ $# -gt 0 ] && [ -n "${1:-}" ] || { echo "ERROR: --allow-dirty-audited requires a non-empty reason" >&2; exit 2; }
      ALLOW_DIRTY_REASON="$1"
      ;;
    --out)
      shift
      [ $# -gt 0 ] || { echo "ERROR: --out requires a directory" >&2; exit 2; }
      OUT_DIR="$1"
      ;;
    *)
      echo "ERROR: unknown argument: $1" >&2
      echo "Usage: build/build-release.sh [--allow-dirty-audited \"<reason>\"] [--out <dir>]" >&2
      exit 2
      ;;
  esac
  shift
done

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$REPO_ROOT"
[ -n "$OUT_DIR" ] || OUT_DIR="$REPO_ROOT/build/dist"

MANIFEST_PARENT="$REPO_ROOT/build/manifest-parent.txt"
MANIFEST_CONNECTOR="$REPO_ROOT/build/manifest-connector.txt"
[ -f "$MANIFEST_PARENT" ] || { echo "ERROR: missing $MANIFEST_PARENT" >&2; exit 1; }
[ -f "$MANIFEST_CONNECTOR" ] || { echo "ERROR: missing $MANIFEST_CONNECTOR" >&2; exit 1; }

for tool in git zip sha256sum; do
  command -v "$tool" >/dev/null 2>&1 || { echo "ERROR: required tool not found: $tool" >&2; exit 1; }
done

# ---- dirty-tree gate -------------------------------------------------------
DIRTY="$(git status --porcelain)"
if [ -n "$DIRTY" ]; then
  if [ -z "$ALLOW_DIRTY_REASON" ]; then
    echo "ERROR: working tree is dirty; refusing to build a release." >&2
    echo "Dirty paths:" >&2
    printf '%s\n' "$DIRTY" | head -20 >&2
    echo "(Build artifacts must come from committed code. If you must," >&2
    echo " re-run with --allow-dirty-audited \"<reason>\" — the build still" >&2
    echo " uses only COMMITTED content, the flag only acknowledges the state.)" >&2
    exit 1
  fi
  echo "WARNING: dirty tree build ALLOWED by audit reason: $ALLOW_DIRTY_REASON" >&2
  echo "NOTE: artifact content still comes exclusively from committed HEAD." >&2
fi

HEAD_SHA="$(git rev-parse HEAD)"
SOURCE_DATE_EPOCH="$(git log -1 --format=%ct HEAD)"
export TZ=UTC

# ---- version extraction (from plugin headers, committed content) -----------
plugin_version() { # $1 = path in HEAD
  git show "HEAD:$1" | sed -n 's/^[[:space:]*]*Version:[[:space:]]*\([0-9][0-9a-zA-Z.-]*\).*/\1/p' | head -1
}
PARENT_VERSION="$(plugin_version autonomous-content-bot.php)"
CONNECTOR_VERSION="$(plugin_version acb-site-connector/acb-site-connector.php)"
[ -n "$PARENT_VERSION" ] || { echo "ERROR: could not parse parent plugin Version header" >&2; exit 1; }
[ -n "$CONNECTOR_VERSION" ] || { echo "ERROR: could not parse connector Version header" >&2; exit 1; }

# ---- clean export of committed tree ----------------------------------------
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
mkdir -p "$TMP/src"
git archive --format=tar HEAD | tar -x -C "$TMP/src"

# ---- manifest validation + staging ----------------------------------------
stage_from_manifest() { # $1 = manifest, $2 = stage root, $3 = zip top prefix ('' if manifest paths already carry it)
  local manifest="$1" stage="$2" prefix="$3" entry dest missing=0
  while IFS= read -r entry; do
    [ -n "$entry" ] || continue
    case "$entry" in \#*) continue ;; esac
    case "$entry" in
      /*|*..*) echo "ERROR: illegal manifest entry: $entry" >&2; exit 1 ;;
    esac
    if [ ! -f "$TMP/src/$entry" ]; then
      echo "ERROR: manifest entry not present in committed tree: $entry" >&2
      missing=1
      continue
    fi
    dest="$stage/${prefix}${entry}"
    mkdir -p "$(dirname "$dest")"
    cp -p "$TMP/src/$entry" "$dest"
  done < "$manifest"
  [ "$missing" -eq 0 ] || exit 1
}

stage_from_manifest "$MANIFEST_PARENT" "$TMP/stage-parent" "autonomous-content-bot/"
stage_from_manifest "$MANIFEST_CONNECTOR" "$TMP/stage-connector" ""

# ---- deterministic zip ------------------------------------------------------
make_zip() { # $1 = stage dir, $2 = output zip
  local stage="$1" out="$2"
  find "$stage" -exec touch -h -d "@$SOURCE_DATE_EPOCH" {} +
  ( cd "$stage" && find . -type f | sed 's|^\./||' | LC_ALL=C sort | zip -X -q "$out" -@ )
}

mkdir -p "$OUT_DIR"
PARENT_ZIP="$OUT_DIR/autonomous-content-bot-${PARENT_VERSION}.zip"
CONNECTOR_ZIP="$OUT_DIR/acb-site-connector-${CONNECTOR_VERSION}.zip"
rm -f "$PARENT_ZIP" "$CONNECTOR_ZIP" "$PARENT_ZIP.sha256" "$CONNECTOR_ZIP.sha256"

make_zip "$TMP/stage-parent" "$PARENT_ZIP"
make_zip "$TMP/stage-connector" "$CONNECTOR_ZIP"

( cd "$OUT_DIR" && sha256sum "$(basename "$PARENT_ZIP")" > "$(basename "$PARENT_ZIP").sha256" )
( cd "$OUT_DIR" && sha256sum "$(basename "$CONNECTOR_ZIP")" > "$(basename "$CONNECTOR_ZIP").sha256" )

echo "BUILD OK"
echo "  head:      $HEAD_SHA"
echo "  epoch:     $SOURCE_DATE_EPOCH"
echo "  parent:    $PARENT_ZIP"
echo "  connector: $CONNECTOR_ZIP"
cat "$PARENT_ZIP.sha256" "$CONNECTOR_ZIP.sha256" | sed 's/^/  sha256: /'
