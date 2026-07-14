#!/usr/bin/env bash
# Dry-run verification matrix for acbp_wp_site_ops (no production access).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
REPO="$(cd "$ROOT/../.." && pwd)"
FIX="$ROOT/fixtures/fresco-cheetah-shipos.scan.sample.json"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
PASS=0
FAIL=0

assert() {
  local name="$1" cmd="$2" expect="$3"
  local actual
  actual="$(eval "$cmd" 2>&1)" || actual="ERROR:$?"
  if [[ "$actual" == *"$expect"* ]]; then
    echo "PASS $name"
    PASS=$((PASS + 1))
  else
    echo "FAIL $name expected=[$expect] actual=[$actual]"
    FAIL=$((FAIL + 1))
  fi
}

# 1 redactor
echo '{"customer_token":"eyJhbGciOiJIUzI1NiJ9.abc.def","name":"ok"}' | python3 "$ROOT/redact_secrets.py" > "$TMP/red.json"
assert redact_jwt 'grep -q "present length" "$TMP/red.json" && echo ok' ok
assert redact_no_raw_secret '! grep -q "eyJhbGci" "$TMP/red.json" && echo ok' ok

# 2 decoder
php "$ROOT/decode_wp_option.php" --redact <<< 'a:1:{s:12:"secret_token";s:8:"abc12345";}' > "$TMP/dec.json"
assert decode_redact 'grep -q "present length" "$TMP/dec.json" && echo ok' ok

# 3 scan fixture
python3 "$ROOT/acbp_wp_site_ops.py" scan --fixture "$FIX" --output "$TMP/scan.json" >/dev/null
assert scan_load 'grep -q cheetah-integration-wp "$TMP/scan.json" && echo ok' ok

# 4 recommend
python3 "$ROOT/acbp_wp_site_ops.py" recommend --fixture "$FIX" --output "$TMP/rec.json" >/dev/null
assert recommend_install 'grep -q install_plugin "$TMP/rec.json" && echo ok' ok

# 5 map migration
python3 "$ROOT/acbp_wp_site_ops.py" map-migration --fixture "$FIX" --output "$TMP/map.json" >/dev/null
assert field_map 'grep -q rgbc_cheetah_setting_customer_number "$TMP/map.json" && echo ok' ok

# 6 dry-run default
python3 "$ROOT/acbp_wp_site_ops.py" execute --fixture "$FIX" --output "$TMP/ex.json" >/dev/null
assert dry_run 'grep -q dry_run_default "$TMP/ex.json" && echo ok' ok

# 7 delete gate
DELETE_PLUGIN_APPROVED=false WRITE_APPROVED=true MANUAL_BACKUP_CONFIRMED=true INSTALL_PLUGIN_APPROVED=true \
  python3 "$ROOT/acbp_wp_site_ops.py" execute --fixture "$FIX" --apply --output "$TMP/ex2.json" >/dev/null
assert delete_blocked 'grep -q DELETE_PLUGIN_APPROVED=false "$TMP/ex2.json" && echo ok' ok

# 8 syntax
php -l "$ROOT/decode_wp_option.php" >/dev/null && echo PASS php_syntax && PASS=$((PASS+1))

# 9 missing .env.production creates MISSING_OPERATOR_INPUTS.md
RUN_TMP="$TMP/check_inputs_run"
mkdir -p "$RUN_TMP"
rm -f "$TMP/missing.env"
python3 "$ROOT/acbp_wp_site_ops.py" check-inputs \
  --site fresco --run-dir "$RUN_TMP" --env-file "$TMP/nonexistent.env" \
  --repo-root "$REPO" 2>/dev/null || true
assert missing_env_prompt 'test -f "$RUN_TMP/MISSING_OPERATOR_INPUTS.md" && grep -q BLOCKED_NEEDS_OPERATOR_INPUTS "$RUN_TMP/MISSING_OPERATOR_INPUTS.md" && echo ok' ok

# 10 partial env — missing SHIPOS_LICENSE_KEY by name only
cat > "$TMP/partial.env" <<'EOF'
PROD_SITE_URL=https://fresco.cafe
WP_ADMIN_USER=user
WP_APP_PASSWORD=pass
CHEETAH_CUSTOMER_NUMBER=123
CHEETAH_TOKEN=token
MANUAL_BACKUP_CONFIRMED=true
WRITE_APPROVED=true
INSTALL_PLUGIN_APPROVED=true
CONFIGURE_PLUGIN_APPROVED=true
EOF
RUN_TMP2="$TMP/check_inputs_run2"
mkdir -p "$RUN_TMP2"
out="$(python3 "$ROOT/acbp_wp_site_ops.py" check-inputs --site fresco --run-dir "$RUN_TMP2" --env-file "$TMP/partial.env" --repo-root "$REPO" 2>&1 || true)"
assert missing_shipos_license 'echo "$out" | grep -q "missing=SHIPOS_LICENSE_KEY" && echo ok' ok
assert no_secret_echo '! echo "$out" | grep -q "token=token" && echo ok' ok

# 11 missing CHEETAH_TOKEN
cat > "$TMP/no_token.env" <<'EOF'
PROD_SITE_URL=https://fresco.cafe
WP_ADMIN_USER=user
WP_APP_PASSWORD=pass
SHIPOS_LICENSE_KEY=lic
CHEETAH_CUSTOMER_NUMBER=123
MANUAL_BACKUP_CONFIRMED=true
WRITE_APPROVED=true
INSTALL_PLUGIN_APPROVED=true
CONFIGURE_PLUGIN_APPROVED=true
EOF
RUN_TMP3="$TMP/check_inputs_run3"
mkdir -p "$RUN_TMP3"
out2="$(python3 "$ROOT/acbp_wp_site_ops.py" check-inputs --site fresco --run-dir "$RUN_TMP3" --env-file "$TMP/no_token.env" --repo-root "$REPO" 2>&1 || true)"
assert missing_cheetah_token 'echo "$out2" | grep -q "missing=CHEETAH_TOKEN" && echo ok' ok

# 12 missing WP_APP_PASSWORD when REST required
cat > "$TMP/no_wp_pass.env" <<'EOF'
PROD_SITE_URL=https://fresco.cafe
WP_ADMIN_USER=user
SHIPOS_LICENSE_KEY=lic
CHEETAH_CUSTOMER_NUMBER=123
CHEETAH_TOKEN=token
MANUAL_BACKUP_CONFIRMED=true
WRITE_APPROVED=true
INSTALL_PLUGIN_APPROVED=true
CONFIGURE_PLUGIN_APPROVED=true
EOF
RUN_TMP4="$TMP/check_inputs_run4"
mkdir -p "$RUN_TMP4"
out3="$(python3 "$ROOT/acbp_wp_site_ops.py" check-inputs --site fresco --run-dir "$RUN_TMP4" --env-file "$TMP/no_wp_pass.env" --repo-root "$REPO" 2>&1 || true)"
assert missing_wp_app_password 'echo "$out3" | grep -q "missing=WP_APP_PASSWORD" && echo ok' ok

# 13 approval flags default false block
cat > "$TMP/secrets_only.env" <<'EOF'
PROD_SITE_URL=https://fresco.cafe
WP_ADMIN_USER=user
WP_APP_PASSWORD=pass
SHIPOS_LICENSE_KEY=lic
CHEETAH_CUSTOMER_NUMBER=123
CHEETAH_TOKEN=token
EOF
RUN_TMP5="$TMP/check_inputs_run5"
mkdir -p "$RUN_TMP5"
out4="$(python3 "$ROOT/acbp_wp_site_ops.py" check-inputs --site fresco --run-dir "$RUN_TMP5" --env-file "$TMP/secrets_only.env" --repo-root "$REPO" 2>&1 || true)"
assert approvals_block 'echo "$out4" | grep -q "missing=MANUAL_BACKUP_CONFIRMED" && echo ok' ok

# 14 .env.production.example committed, .env.production ignored
assert example_committed 'test -f "$REPO/.env.production.example" && echo ok' ok
assert production_ignored 'cd "$REPO" && git check-ignore -q .env.production 2>/dev/null && echo ok' ok

echo "SUMMARY pass=$PASS fail=$FAIL"
[[ "$FAIL" -eq 0 ]]
