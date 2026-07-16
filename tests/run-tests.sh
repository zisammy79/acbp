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
# fixture-d-parent / fixture-d-connector (ACBP-CUST1): a second,
# synthetic customer ("democo") alone (fresco absent) loads correctly,
# its pin is active, zero fresco strings/classes/pins present anywhere.
# fixture-e-parent / fixture-e-connector (ACBP-CUST1/CUST2):
# fresco+democo co-existence — both load, each site-guard pin/provider
# resolves to the correct customer, neither leaks into the other's
# config/content (parent side requires the ACBP-CUST2 migration-merge
# fix to pass in full).
# fixture-f-parent / fixture-f-connector (ACBP-CUST1): democo enabled
# but its pack absent — degrades safely (module unavailable, never
# fatal), proving the safe-degradation contract is customer-agnostic.
# fixture-g-parent (ACBP-CUST2): sequential onboarding — democo detected
# in a LATER request, after fresco's migration already settled in an
# earlier one. Proves the per-module migration-tracking fix: the second
# customer is now detected and seeded without disturbing the first
# customer's already-settled data, and a third call with nothing new is
# a true no-op.
# fixture-journey1-notice-scope (ACBP-JOURNEY1 issue 5): ACB_Notice_Scope
# suppresses foreign admin_notices/all_admin_notices callbacks on ACBP's
# own screens while keeping ACBP's own (ACB_-class) notices intact, and
# never touches non-ACBP screens.
# fixture-journey1-connection-test (ACBP-JOURNEY1 issue 1): the wizard's
# ajax_test_api() surfaces the real provider-named failure message (not
# a generic fallback) on a stubbed 401/404 HTTP response, decrypt-before-
# use holds for a stored SEC1-3-encrypted key at the connection-test
# path, and a stubbed 200 succeeds.
# fixture-journey1-live-models (ACBP-JOURNEY1 issue 2): each provider's
# fetch_available_models() parses the real /models response shape
# (Anthropic/Google/OpenAI) against a stubbed HTTP layer; a successful
# ajax_test_api() caches the live list and get_configured_providers_with_models()
# serves it (models_source=live); an untested key falls back to the
# documented static catalog (models_source=static), never empty.
# fixture-journey1-promotion-clarity (ACBP-JOURNEY1 issue 6): the shared
# ACB_Promotion_Pack::get_connection_status()/render_prerequisites_panel()
# state the purpose, list all four platforms' configured/missing status
# (not just configured ones), and show exactly one next-step CTA
# matching the real blocking prerequisite; the Cockpit widget delegates
# to the same panel rather than re-implementing its own status logic.
# fixture-journey1-discovery-cta (ACBP-JOURNEY1 issue 4): the wizard-
# completion redirect (?first_scan=1) shows a prominent "Setup complete"
# banner naming the concrete next action; the Scan Now control (and its
# acbGapNonce) is present on the documented 'gaps' route so the existing
# auto-scan-on-first_scan JS trigger has something to click; the
# "Choose Your Next Step" branching CTA is present and correctly linked.
# fixture-journey1-scan-suggestions (ACBP-JOURNEY1 issue 3): the pure
# generate_from_signals() deterministically derives brand/keywords/
# voice/organization suggestions from site + scanned-content signals
# (category/tag/title-term frequency, prose-shape tone heuristics);
# has_completed_scan() gates on the real crawler status; apply() writes
# the expected acb_settings/acb_aeo_settings options per field, never
# automatically; ajax_apply() is permission+nonce gated; the Discovery
# Hub panel shows a "scan first" placeholder before a scan and all four
# accept-able suggestion rows after one.
# (Further fixture-journey1-* entries are appended, one per remediated
# issue, alongside that issue's own commit — see BUILD_REPORT.md for the
# per-issue index.)
# fixture-journey2-idempotent-crypto (ACBP-JOURNEY2): ACB_Crypto_Helper's
# encrypt_versioned()/encrypt_or_empty() idempotency guard — fixes
# JOURNEY1's headline finding (wizard API-key double-encryption).
# encrypt(encrypt(x)) === encrypt(x); a plaintext still gets exactly one
# enc:v1: layer; empty stays empty; fail-open-to-plaintext on
# crypto-unavailable unchanged (real child-process openssl_encrypt
# disable); and the exact release-blocker scenario through the real
# ACB_Onboarding_Wizard::ajax_save_step() + Autonomous_Content_Bot::
# sanitize_settings() code paths — single decrypt_or_plaintext()
# recovers the original key across repeated re-saves, no accumulation.
# Exit 0 when every fixture passes, 1 otherwise.
set -u

TESTS_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
command -v php >/dev/null 2>&1 || { echo "ERROR: php-cli is required" >&2; exit 1; }

FAIL=0
for fixture in fixture-a-parent fixture-a-connector fixture-b-parent fixture-b-connector fixture-c-parent fixture-c-connector fixture-runs-data fixture-runs-actions fixture-sec1-crypto fixture-sec1-ratelimit fixture-sec2-crypto fixture-sec2-google-ads fixture-sec2-social-promotion fixture-sec3-analytics fixture-ux2-onboarding-notice fixture-d-parent fixture-d-connector fixture-e-parent fixture-e-connector fixture-f-parent fixture-f-connector fixture-g-parent fixture-journey1-notice-scope fixture-journey1-connection-test fixture-journey1-live-models fixture-journey1-promotion-clarity fixture-journey1-discovery-cta fixture-journey1-scan-suggestions fixture-journey2-idempotent-crypto; do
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
