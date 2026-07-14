#!/usr/bin/env bash
# verify-release.sh — release artifact verification for the Autonomous
# Content Bot parent plugin, the ACB Site Connector, and the Fresco
# customer pack plugins.
#
# Product-owned tooling. Self-contained: bash + git + unzip + sha256sum
# (+ php for lint when available).
#
# Asserts (all four artifacts unless noted):
#   1. Zip <-> manifest exact bidirectional match (every zip entry is a
#      manifest entry and vice versa).
#   2. Zero factory / ops / debug / customer-ops paths inside the zips.
#   3. Zero secret-shaped strings inside the zip contents.
#   4. Reproducibility: two consecutive clean builds are byte-identical
#      (skip with --no-repro).
#   5. php -l on every .php inside the zips, when php is available.
#   6. Runtime require resolution for every literal path-constant require.
#   7. PRODUCT zips only (hard gate since ACBP-S3): zero case-insensitive
#      customer strings (fresco / fresco.cafe) in entry names or file
#      contents. Customer pack zips are customer-specific by definition
#      and are exempt from this single check.
#   8. WARN-only, new in ACBP-REL1 (not a hard gate): each customer pack's
#      declared compatibility floor (`Requires Product Version:` /
#      `Requires Connector Version:` header) is compared against the
#      actually-built parent/connector version; a floor higher than the
#      built version prints a WARN line but does not fail the build.
#      Skipped (not failed) when php is unavailable, matching the php -l
#      lint check's SKIP convention.
#
# Usage: build/verify-release.sh [--dist <dir>] [--no-repro]
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$REPO_ROOT"
DIST="$REPO_ROOT/build/dist"
DO_REPRO=1
while [ $# -gt 0 ]; do
  case "$1" in
    --dist) shift; DIST="$1" ;;
    --no-repro) DO_REPRO=0 ;;
    *) echo "ERROR: unknown argument: $1" >&2; exit 2 ;;
  esac
  shift
done

for tool in git unzip sha256sum; do
  command -v "$tool" >/dev/null 2>&1 || { echo "ERROR: required tool not found: $tool" >&2; exit 1; }
done

plugin_version() {
  git show "HEAD:$1" | sed -n 's/^[[:space:]*]*Version:[[:space:]]*\([0-9][0-9a-zA-Z.-]*\).*/\1/p' | head -1
}
# Reads a pack's declared compatibility-floor header line, e.g.:
#   pack_header_field acb-customer-pack-fresco/acb-customer-pack-fresco.php "Requires Product Version"
pack_header_field() {
  local path="$1" field="$2"
  git show "HEAD:$path" | sed -n "s/^[[:space:]*]*${field}:[[:space:]]*\\([0-9][0-9a-zA-Z.-]*\\).*/\\1/p" | head -1
}
PARENT_VERSION="$(plugin_version autonomous-content-bot.php)"
CONNECTOR_VERSION="$(plugin_version acb-site-connector/acb-site-connector.php)"
PACK_FRESCO_VERSION="$(plugin_version acb-customer-pack-fresco/acb-customer-pack-fresco.php)"
CONNECTOR_PACK_FRESCO_VERSION="$(plugin_version acb-connector-pack-fresco/acb-connector-pack-fresco.php)"
PARENT_ZIP="$DIST/autonomous-content-bot-${PARENT_VERSION}.zip"
CONNECTOR_ZIP="$DIST/acb-site-connector-${CONNECTOR_VERSION}.zip"
PACK_FRESCO_ZIP="$DIST/acb-customer-pack-fresco-${PACK_FRESCO_VERSION}.zip"
CONNECTOR_PACK_FRESCO_ZIP="$DIST/acb-connector-pack-fresco-${CONNECTOR_PACK_FRESCO_VERSION}.zip"
[ -f "$PARENT_ZIP" ] || { echo "ERROR: missing $PARENT_ZIP (run build/build-release.sh first)" >&2; exit 1; }
[ -f "$CONNECTOR_ZIP" ] || { echo "ERROR: missing $CONNECTOR_ZIP" >&2; exit 1; }
[ -f "$PACK_FRESCO_ZIP" ] || { echo "ERROR: missing $PACK_FRESCO_ZIP" >&2; exit 1; }
[ -f "$CONNECTOR_PACK_FRESCO_ZIP" ] || { echo "ERROR: missing $CONNECTOR_PACK_FRESCO_ZIP" >&2; exit 1; }

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
FAIL=0

# Paths that must never appear inside a shipped zip (all four artifacts).
# The former recorded exception for hyphenated Fresco class files is GONE:
# since ACBP-S3 those classes live only in the customer pack artifacts and
# the product zips are additionally held to the hard customer-string gate
# below (check 7).
# acb-error-detector.php is intentionally NOT excluded: it is
# loader-required product runtime code (autonomous-content-bot.php:160);
# the S1 manifest miscategorized it as a debug variant, which made the
# packaged parent plugin fatal on install (ACBP-S2 verification W4).
EXCLUDE_RE='(^|/)(scripts/|runs/|tools/|docs/|\.env|\.qa|\.claude|\.codex|\.cursor|\.githooks|\.agents|AGENTS\.md|AI_CONSTITUTION|CLAUDE\.md|GEMINI\.md|PROTOCOL\.md|CURSOR_EFFICIENCY|autonomous-content-bot-debug\.php|autonomous-content-bot-minimal\.php|check-requirements\.php|publish_content\.php|fresco_[a-z0-9_]*\.(php|sh|json)|deploy-[a-z-]*\.sh|\.sql|\.sql\.gz)'

# Secret shapes that must never appear inside shipped zip contents.
SECRET_RES=(
  'AKIA[0-9A-Z]{16}'
  'ASIA[0-9A-Z]{16}'
  'gh[pousr]_[A-Za-z0-9]{20,}'
  'github_pat_[A-Za-z0-9_]{20,}'
  'sk-[A-Za-z0-9_-]{20,}'
  'AIza[0-9A-Za-z_-]{35}'
  'xox[baprs]-[A-Za-z0-9-]{10,}'
  'BEGIN [A-Z ]*PRIVATE KEY'
)

check_zip() { # $1 zip, $2 manifest, $3 zip prefix to strip ('' if none), $4 label
  local zipf="$1" manifest="$2" prefix="$3" label="$4"
  local exdir="$TMP/$label" listing="$TMP/$label.entries" expected="$TMP/$label.expected"

  unzip -q "$zipf" -d "$exdir"
  unzip -Z1 "$zipf" | grep -v '/$' | LC_ALL=C sort > "$listing.raw"
  if [ -n "$prefix" ]; then
    sed "s|^$prefix||" "$listing.raw" | LC_ALL=C sort > "$listing"
  else
    cp "$listing.raw" "$listing"
  fi
  grep -vE '^\s*(#|$)' "$manifest" | LC_ALL=C sort > "$expected"

  # 1. bidirectional manifest match
  local only_zip only_manifest
  only_zip="$(comm -23 "$listing" "$expected" || true)"
  only_manifest="$(comm -13 "$listing" "$expected" || true)"
  if [ -n "$only_zip" ] || [ -n "$only_manifest" ]; then
    FAIL=1
    [ -z "$only_zip" ] || { echo "FAIL [$label] entries in zip but not in manifest:"; printf '  %s\n' $only_zip; }
    [ -z "$only_manifest" ] || { echo "FAIL [$label] manifest entries missing from zip:"; printf '  %s\n' $only_manifest; }
  else
    echo "PASS [$label] zip <-> manifest exact match ($(wc -l < "$expected") entries)"
  fi

  # 2. excluded path patterns
  local bad
  bad="$(grep -E "$EXCLUDE_RE" "$listing.raw" || true)"
  if [ -n "$bad" ]; then
    FAIL=1
    echo "FAIL [$label] factory/ops/debug/customer-ops paths inside zip:"
    printf '  %s\n' $bad
  else
    echo "PASS [$label] zero factory/ops/debug/customer-ops paths"
  fi

  # 3. secret shapes in contents
  local hits=""
  for re in "${SECRET_RES[@]}"; do
    h="$(grep -RInE -e "$re" "$exdir" || true)"
    [ -z "$h" ] || hits="$hits$h"$'\n'
  done
  if [ -n "${hits//[$'\n ']/}" ]; then
    FAIL=1
    echo "FAIL [$label] secret-shaped strings inside zip contents:"
    printf '%s\n' "$hits" | head -10
  else
    echo "PASS [$label] zero secret-shaped strings"
  fi

  # 5. php lint
  if command -v php >/dev/null 2>&1; then
    local lint_fail=0 f
    while IFS= read -r -d '' f; do
      php -l "$f" >/dev/null 2>&1 || { lint_fail=1; echo "FAIL [$label] php -l: $f"; }
    done < <(find "$exdir" -name '*.php' -print0)
    if [ "$lint_fail" -eq 0 ]; then
      echo "PASS [$label] php -l clean on all $(find "$exdir" -name '*.php' | wc -l) php files ($(php -v | head -1 | cut -d' ' -f1-2))"
    else
      FAIL=1
    fi
  else
    echo "SKIP [$label] php not available — lint not run"
  fi
}

check_zip "$PARENT_ZIP" "$REPO_ROOT/build/manifest-parent.txt" "autonomous-content-bot/" parent
check_zip "$CONNECTOR_ZIP" "$REPO_ROOT/build/manifest-connector.txt" "" connector
check_zip "$PACK_FRESCO_ZIP" "$REPO_ROOT/build/manifest-pack-fresco.txt" "" pack-fresco
check_zip "$CONNECTOR_PACK_FRESCO_ZIP" "$REPO_ROOT/build/manifest-connector-pack-fresco.txt" "" connector-pack-fresco

# 7. customer-string gate — PRODUCT zips only (flipped from the former
#    allowlist to a hard FAIL by ACBP-S3): zero case-insensitive matches
#    of the customer string (fresco, which subsumes fresco.cafe) in either
#    entry names or extracted file contents. Pack zips are exempt from
#    this single check (they are the customer artifact) but are subject
#    to every other gate above and below.
check_customer_strings() { # $1 label (extraction dir + listing already exist)
  local label="$1" exdir="$TMP/$1" listing="$TMP/$1.entries.raw"
  local name_hits content_hits
  name_hits="$(grep -iE 'fresco' "$listing" || true)"
  content_hits="$(grep -RIliE 'fresco' "$exdir" || true)"
  if [ -n "$name_hits" ] || [ -n "$content_hits" ]; then
    FAIL=1
    echo "FAIL [$label] customer strings found inside PRODUCT zip (hard gate):"
    [ -z "$name_hits" ] || printf '  entry name: %s\n' $name_hits
    [ -z "$content_hits" ] || printf '  content:    %s\n' $content_hits
  else
    echo "PASS [$label] zero customer strings (fresco|fresco.cafe, case-insensitive) in entries and contents"
  fi
}
check_customer_strings parent
check_customer_strings connector

# 8. compatibility-floor check (ACBP-REL1, new discipline — WARN, not FAIL).
# Each pack declares the minimum product/connector version it assumes.
# If that declared floor is higher than what is actually being built,
# warn (this is an authoring-mistake signal, not a safety/provenance
# gate like check 7, so it must never fail the build by itself).
check_compat_floor() { # $1 pack path, $2 field name, $3 built version, $4 label
  local pack_path="$1" field="$2" built="$3" label="$4"
  if ! command -v php >/dev/null 2>&1; then
    echo "SKIP [$label] php not available — compatibility-floor check not run"
    return
  fi
  local floor
  floor="$(pack_header_field "$pack_path" "$field")"
  if [ -z "$floor" ]; then
    echo "SKIP [$label] no '$field:' header declared — compatibility-floor check not applicable"
    return
  fi
  if php -r 'exit(version_compare($argv[1], $argv[2], ">") ? 0 : 1);' "$floor" "$built"; then
    echo "WARN [$label] declared floor $floor ($field) is above the built version $built — pack may assume capability this build does not have"
  else
    echo "PASS [$label] declared floor $floor ($field) is satisfied by the built version $built"
  fi
}
check_compat_floor "acb-customer-pack-fresco/acb-customer-pack-fresco.php" "Requires Product Version" "$PARENT_VERSION" pack-fresco
check_compat_floor "acb-connector-pack-fresco/acb-connector-pack-fresco.php" "Requires Connector Version" "$CONNECTOR_VERSION" connector-pack-fresco

# 9. parent-side minimum-connector-version self-consistency (ACBP-REL1
#    verification finding Z2 — hard gate, unlike check 8 above). The
#    parent hardcodes ACB_Remote_Connector::MIN_CONNECTOR_VERSION and
#    refuses pairing/scan/publish from any connector reporting a lower
#    ACB_CONNECTOR_VERSION (see includes/customers/class-acb-remote-connector.php).
#    If a future connector version bump ever drops CONNECTOR_VERSION
#    below the parent's own floor, this build would silently ship two
#    artifacts that refuse to talk to each other. That is a real
#    provenance/safety defect, not an authoring-mistake warning, so it
#    FAILS the build.
check_min_connector_version() {
  local guard="$REPO_ROOT/includes/customers/class-acb-remote-connector.php"
  if [ ! -f "$guard" ]; then
    FAIL=1
    echo "FAIL [min-connector-version] $guard not found — cannot verify the parent's connector-version floor"
    return
  fi
  local floor
  floor="$(grep -oE "MIN_CONNECTOR_VERSION[[:space:]]*=[[:space:]]*'[^']+'" "$guard" | grep -oE "'[^']+'" | tr -d "'")"
  if [ -z "$floor" ]; then
    FAIL=1
    echo "FAIL [min-connector-version] could not extract MIN_CONNECTOR_VERSION from $guard"
    return
  fi
  if ! command -v php >/dev/null 2>&1; then
    echo "SKIP [min-connector-version] php not available — cannot compare $floor against $CONNECTOR_VERSION"
    return
  fi
  if php -r 'exit(version_compare($argv[1], $argv[2], ">=") ? 0 : 1);' "$CONNECTOR_VERSION" "$floor"; then
    echo "PASS [min-connector-version] built connector $CONNECTOR_VERSION satisfies the parent's own MIN_CONNECTOR_VERSION floor ($floor)"
  else
    FAIL=1
    echo "FAIL [min-connector-version] built connector $CONNECTOR_VERSION is BELOW the parent's own MIN_CONNECTOR_VERSION floor ($floor) — the parent would refuse to pair with this connector build"
  fi
}
check_min_connector_version

# 6. runtime require resolution (added after ACBP-S2 verification W4, which
#    found the packaged parent plugin fataling on a require the manifest
#    omitted): every literal `require/require_once/include/include_once
#    <PATH_CONST> . '<relative>'` target in the shipped php files must
#    resolve to a file inside the zip. Dynamic targets (variable-based,
#    typically is_readable/file_exists-guarded, e.g. the customer-module
#    registries and the AEO module loop) are exempt from resolution but
#    counted and reported. Any unresolved literal target fails the verify.
check_requires() { # $1 extracted plugin root dir, $2 path constant, $3 label
  local root="$1" const="$2" label="$3"
  local resolved=0 unresolved=0 dynamic=0 f target n
  while IFS= read -r -d '' f; do
    while IFS= read -r target; do
      [ -n "$target" ] || continue
      if [ -f "$root/$target" ]; then
        resolved=$((resolved + 1))
      else
        unresolved=$((unresolved + 1))
        echo "FAIL [$label] unresolved require target: $target (in ${f#"$root"/})"
      fi
    done < <(grep -hoE "(require|include)(_once)?[[:space:](]*${const}[[:space:]]*\.[[:space:]]*'[^']+'" "$f" 2>/dev/null | sed -E "s/.*'([^']+)'\$/\1/")
    n="$(grep -cE "(require|include)(_once)?[[:space:](]*\\\$[A-Za-z_]" "$f" 2>/dev/null || true)"
    dynamic=$((dynamic + n))
  done < <(find "$root" -name '*.php' -print0)
  if [ "$unresolved" -eq 0 ]; then
    echo "PASS [$label] all $resolved literal ${const}-relative require targets resolve inside the zip ($dynamic dynamic/guarded requires exempt)"
  else
    FAIL=1
  fi
}
check_requires "$TMP/parent/autonomous-content-bot" "ACB_PLUGIN_DIR" parent
check_requires "$TMP/connector/acb-site-connector" "ACB_CONNECTOR_DIR" connector
check_requires "$TMP/pack-fresco/acb-customer-pack-fresco" "ACB_CUSTOMER_PACK_FRESCO_DIR" pack-fresco
check_requires "$TMP/connector-pack-fresco/acb-connector-pack-fresco" "ACB_CONNECTOR_PACK_FRESCO_DIR" connector-pack-fresco

# 4. reproducibility: two fresh consecutive builds must be byte-identical
if [ "$DO_REPRO" -eq 1 ]; then
  "$REPO_ROOT/build/build-release.sh" --out "$TMP/repro1" >/dev/null
  "$REPO_ROOT/build/build-release.sh" --out "$TMP/repro2" >/dev/null
  R_OK=1
  for z in "autonomous-content-bot-${PARENT_VERSION}.zip" "acb-site-connector-${CONNECTOR_VERSION}.zip" "acb-customer-pack-fresco-${PACK_FRESCO_VERSION}.zip" "acb-connector-pack-fresco-${CONNECTOR_PACK_FRESCO_VERSION}.zip"; do
    h1="$(sha256sum "$TMP/repro1/$z" | cut -d' ' -f1)"
    h2="$(sha256sum "$TMP/repro2/$z" | cut -d' ' -f1)"
    hd="$(sha256sum "$DIST/$z" | cut -d' ' -f1)"
    if [ "$h1" = "$h2" ] && [ "$h1" = "$hd" ]; then
      echo "PASS [repro] $z byte-identical across dist + 2 rebuilds ($h1)"
    else
      FAIL=1
      echo "FAIL [repro] $z hashes differ: dist=$hd rebuild1=$h1 rebuild2=$h2"
    fi
  done
fi

if [ "$FAIL" -ne 0 ]; then
  echo "VERIFY FAILED"
  exit 1
fi
echo "VERIFY OK"
