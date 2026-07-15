#!/usr/bin/env bash
# run-tests.sh — product php-cli compat harness (no WordPress install, no
# network). Fixture A': fresco-configured upgrade compat contract with the
# customer packs installed (load-set equivalence under the oldpath->packpath
# mapping + swept-literal output equivalence).
# Fixture B: unconfigured install loads zero customer-module classes.
# Fixture C: fresco-configured install WITHOUT the pack — module surfaced
# as unavailable, never fatal.
# fixture-runs-data / fixture-runs-actions (ACBP-UX1): Delivery Runs admin
# screen — list/filter/detail/empty-state render, state-badge mapping,
# action-handler nonce+capability auth, and pipeline call-map evidence.
# fixture-sec1-crypto / fixture-sec1-ratelimit (ACBP-SEC1): provider-API-key
# encryption at rest (round trip, legacy-plaintext migration-on-save,
# decrypt-on-use), connector-key path zero-behavior-change after the
# crypto-helper extraction, and the /acb/v1/pair failed-exchange rate limit.
# fixture-sec2-crypto / fixture-sec2-google-ads / fixture-sec2-social-promotion
# (ACBP-SEC2): the 7 remaining Google Ads / Twitter / LinkedIn / Facebook
# secret fields encrypted at rest (round trip, legacy-plaintext
# migration-on-save, no second write path), reusing the same
# ACB_Crypto_Helper envelope, plus decrypt-on-use at both real consumption
# choke points (ACB_Google_Ads_Client, ACB_Social_Promotion_Agent).
# fixture-sec3-analytics (ACBP-SEC3): ga_credentials_json (GCP
# service-account JSON) encrypted at rest (round trip, legacy-plaintext
# migration-on-save via the new dedicated render_ga_credentials_field()
# callback, render_textarea_field() itself provably untouched), plus
# decrypt-on-use at ACB_Analytics_Agent::get_access_token()'s real
# consumption choke point.
# fixture-ux2-onboarding-notice (ACBP-UX2): onboarding wizard step 4
# ("Google Integrations") now displays a visible notice-warning callout
# explaining that a service-account JSON credential is also required on
# the Settings page and is not collected here, linking to the real
# Settings page URL; ajax_save_step() case 4 and the two fields it
# saves are provably unchanged (zero behavior change, UX-honesty fix
# only).
# Exit 0 when every fixture passes, 1 otherwise.
set -u

TESTS_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
command -v php >/dev/null 2>&1 || { echo "ERROR: php-cli is required" >&2; exit 1; }

FAIL=0
for fixture in fixture-a-parent fixture-a-connector fixture-b-parent fixture-b-connector fixture-c-parent fixture-c-connector fixture-runs-data fixture-runs-actions fixture-sec1-crypto fixture-sec1-ratelimit fixture-sec2-crypto fixture-sec2-google-ads fixture-sec2-social-promotion fixture-sec3-analytics fixture-ux2-onboarding-notice; do
  echo "==== $fixture ===="
  php -d display_errors=1 -d error_log=/dev/null \
    "$TESTS_DIR/$fixture.php"
  rc=$?
  if [ "$rc" -ne 0 ]; then
    echo "==== $fixture: FAILED (exit $rc) ===="
    FAIL=1
  else
    echo "==== $fixture: OK ===="
  fi
done

if [ "$FAIL" -ne 0 ]; then
  echo "TESTS FAILED"
  exit 1
fi
echo "ALL TESTS PASSED"
exit 0
