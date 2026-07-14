#!/usr/bin/env bash
# Build a WordPress-installable ACB Site Connector ZIP for live basename replacement.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SOURCE_SLUG="acb-site-connector"
EXPECTED_VERSION="${CONNECTOR_VERSION:-1.2.0}"
BUILD_DIR="$ROOT/build"
ARTIFACT_NAME="acb-site-connector-live-replacement-${EXPECTED_VERSION}.zip"
ARTIFACT="$BUILD_DIR/$ARTIFACT_NAME"
SOURCE_DIR="$ROOT/$SOURCE_SLUG"

ACTIVE_LIVE_BASENAME="acb-site-connector-1.1.0/acb-site-connector.php"
INACTIVE_DUPLICATE_BASENAME="acb-site-connector/acb-site-connector.php"
TARGET_BASENAME="${ACB_TARGET_PLUGIN_BASENAME:-$ACTIVE_LIVE_BASENAME}"

TARGET_DIR="${TARGET_BASENAME%%/*}"
PRIMARY_FILE="${TARGET_BASENAME#*/}"
TARGET_PRIMARY_FILE="${TARGET_DIR}/${PRIMARY_FILE}"
SOURCE_PRIMARY_PATH="$SOURCE_DIR/$PRIMARY_FILE"

REQUIRED_VALIDATOR_FILES=(
  "includes/class-connector-publication-validator.php"
  "includes/class-connector-publisher.php"
)

die() {
  echo "validation_status=FAIL" >&2
  echo "error: $*" >&2
  exit 1
}

read_plugin_version() {
  local file="$1"
  local header_version
  header_version="$(grep -E '^[[:space:]]*\*[[:space:]]*Version:' "$file" \
    | head -1 \
    | sed -E 's/^[[:space:]]*\*[[:space:]]*Version:[[:space:]]*//; s/[[:space:]]+$//')"
  printf '%s' "$header_version"
}

count_plugin_headers() {
  local file="$1"
  grep -cE '^[[:space:]]*\*[[:space:]]*Plugin Name:[[:space:]]*ACB Site Connector[[:space:]]*$' "$file" \
    || true
}

validate_basename() {
  [[ "$TARGET_BASENAME" == */*.php ]] \
    || die "ACB_TARGET_PLUGIN_BASENAME must be <directory>/<file>.php, got: $TARGET_BASENAME"
  [[ "$PRIMARY_FILE" == *.php ]] \
    || die "primary plugin file must end with .php: $PRIMARY_FILE"
  [[ "$TARGET_DIR" != "$PRIMARY_FILE" ]] \
    || die "invalid basename (missing directory): $TARGET_BASENAME"
}

validate_source() {
  [[ -d "$SOURCE_DIR" ]] || die "source directory missing: $SOURCE_DIR"
  [[ -f "$SOURCE_PRIMARY_PATH" ]] || die "primary plugin file missing: $SOURCE_PRIMARY_PATH"

  local header_count
  header_count="$(count_plugin_headers "$SOURCE_PRIMARY_PATH")"
  [[ "$header_count" == "1" ]] \
    || die "expected exactly one ACB Site Connector plugin header, found $header_count"

  local header_version
  header_version="$(read_plugin_version "$SOURCE_PRIMARY_PATH")"
  [[ -n "$header_version" ]] || die "plugin header Version not found in $SOURCE_PRIMARY_PATH"
  [[ "$header_version" == "$EXPECTED_VERSION" ]] \
    || die "plugin header version is '$header_version', expected '$EXPECTED_VERSION'"

  local rel_file
  for rel_file in "${REQUIRED_VALIDATOR_FILES[@]}"; do
    [[ -f "$SOURCE_DIR/$rel_file" ]] \
      || die "required connector validator file missing in source: $rel_file"
  done

  local php_file
  while IFS= read -r -d '' php_file; do
    php -l "$php_file" >/dev/null \
      || die "PHP syntax validation failed: $php_file"
  done < <(find "$SOURCE_DIR" -type f -name '*.php' -print0)
}

build_zip() {
  local stage_dir
  stage_dir="$(mktemp -d)"
  trap 'rm -rf "$stage_dir"' RETURN

  mkdir -p "$BUILD_DIR"
  rm -f "$ARTIFACT"

  cp -a "$SOURCE_DIR/." "$stage_dir/$TARGET_DIR/"
  (
    cd "$stage_dir"
    zip -qr "$ARTIFACT" "$TARGET_DIR/" \
      -x "*.git*" \
      -x "*.DS_Store" \
      -x "*__pycache__/*"
  )
}

validate_zip() {
  [[ -f "$ARTIFACT" ]] || die "artifact missing: $ARTIFACT"

  mapfile -t top_level_dirs < <(
    zipinfo -1 "$ARTIFACT" \
      | awk -F/ 'NF > 1 && $1 != "" { print $1 }' \
      | sort -u
  )

  ((${#top_level_dirs[@]} == 1)) \
    || die "expected exactly one top-level directory, found: ${top_level_dirs[*]:-none}"

  local top_level="${top_level_dirs[0]}"
  [[ "$top_level" == "$TARGET_DIR" ]] \
    || die "top-level directory is '$top_level', expected '$TARGET_DIR'"

  zipinfo -1 "$ARTIFACT" | grep -Fxq "$TARGET_PRIMARY_FILE" \
    || die "primary plugin file missing in archive: $TARGET_PRIMARY_FILE"

  if zipinfo -1 "$ARTIFACT" | grep -q "^${TARGET_DIR}/${SOURCE_SLUG}/"; then
    die "nested ${SOURCE_SLUG}/ directory found inside ${TARGET_DIR}/"
  fi

  local rel_file
  for rel_file in "${REQUIRED_VALIDATOR_FILES[@]}"; do
    zipinfo -1 "$ARTIFACT" | grep -Fxq "${TARGET_DIR}/${rel_file}" \
      || die "required connector validator file missing in archive: ${TARGET_DIR}/${rel_file}"
  done

  local tmp_dir
  tmp_dir="$(mktemp -d)"
  trap 'rm -rf "$tmp_dir"' RETURN

  unzip -oq "$ARTIFACT" "$TARGET_PRIMARY_FILE" -d "$tmp_dir"
  local extracted_primary="$tmp_dir/$TARGET_PRIMARY_FILE"

  local header_count
  header_count="$(count_plugin_headers "$extracted_primary")"
  [[ "$header_count" == "1" ]] \
    || die "archived plugin has $header_count ACB Site Connector headers, expected 1"

  local header_version
  header_version="$(read_plugin_version "$extracted_primary")"
  [[ "$header_version" == "$EXPECTED_VERSION" ]] \
    || die "archived plugin header version is '$header_version', expected '$EXPECTED_VERSION'"

  local php_entry
  while IFS= read -r php_entry; do
    unzip -oq "$ARTIFACT" "$php_entry" -d "$tmp_dir"
    php -l "$tmp_dir/$php_entry" >/dev/null \
      || die "PHP syntax validation failed in archive: $php_entry"
  done < <(zipinfo -1 "$ARTIFACT" | grep '\.php$')
}

print_validation_report() {
  local sha256
  sha256="$(sha256sum "$ARTIFACT" | awk '{print $1}')"
  sha256sum "$ARTIFACT" | tee "$BUILD_DIR/${ARTIFACT_NAME%.zip}.sha256" >/dev/null

  echo "active_live_basename=$ACTIVE_LIVE_BASENAME"
  echo "inactive_duplicate_basename=$INACTIVE_DUPLICATE_BASENAME"
  echo "target_directory=${TARGET_DIR}/"
  echo "target_primary_file=$TARGET_PRIMARY_FILE"
  echo "plugin_header_version=$EXPECTED_VERSION"
  echo "artifact_path=$ARTIFACT"
  echo "sha256=$sha256"
  echo "validation_status=PASS"
}

validate_basename
validate_source
build_zip
validate_zip
print_validation_report
