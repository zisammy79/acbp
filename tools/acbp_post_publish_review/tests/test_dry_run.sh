#!/usr/bin/env bash
# Dry-run verification matrix for acbp_post_publish_review (no network required).
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
FIX_INPUT="$ROOT/fixtures/sample_article_input.json"
FIX_HTML="$ROOT/fixtures/sample_wp_public_render.html"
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
    echo "FAIL $name  expected=[$expect]  actual=[$actual]"
    FAIL=$((FAIL + 1))
  fi
}

# 1. Syntax check
python3 -m py_compile "$ROOT/post_publish_review.py" && echo "PASS syntax" && PASS=$((PASS+1)) || { echo "FAIL syntax"; FAIL=$((FAIL+1)); }

# 2. Dry-run produces JSON report
python3 "$ROOT/post_publish_review.py" \
  --input "$FIX_INPUT" \
  --fixture-html "$FIX_HTML" \
  --output "$TMP/report.json" 2>/dev/null
assert report_created 'test -f "$TMP/report.json" && echo ok' ok

# 3. Report has expected top-level keys
assert report_has_summary 'python3 -c "import json,sys; d=json.load(open(\"$TMP/report.json\")); print(\"ok\" if \"summary\" in d else \"missing\")"' ok
assert report_has_checks  'python3 -c "import json,sys; d=json.load(open(\"$TMP/report.json\")); print(\"ok\" if \"checks\" in d else \"missing\")"' ok
assert report_dry_run_true 'python3 -c "import json; d=json.load(open(\"$TMP/report.json\")); print(\"ok\" if d[\"dry_run\"] else \"no\")"' ok

# 4. All expected check groups present
for group in publication seo aeo reader technical_render measurement improvement_recommendations; do
  assert "group_${group}" \
    "python3 -c \"import json; d=json.load(open('$TMP/report.json')); print('ok' if '$group' in d['checks'] else 'missing')\"" \
    ok
done

# 5. Overall status is not empty
assert overall_status_set \
  "python3 -c \"import json; d=json.load(open('$TMP/report.json')); print('ok' if d['summary']['overall'] else 'empty')\"" \
  ok

# 6. PASS or PASS_WITH_WARNINGS/LIMITATIONS on the fixture (fixture is well-formed)
assert fixture_not_fail \
  "python3 -c \"import json; d=json.load(open('$TMP/report.json')); print('ok' if d['summary']['overall'] != 'FAIL' else 'fail')\"" \
  ok

# 7. Malformed input exits 1
echo '{"bad":"json"}' > "$TMP/bad_input.json"
exit_code=0
python3 "$ROOT/post_publish_review.py" --input "$TMP/bad_input.json" --output "$TMP/bad.json" 2>/dev/null || exit_code=$?
assert malformed_input_exits_1 "echo $exit_code" 1

# 8. Missing input file exits 1
exit_code2=0
python3 "$ROOT/post_publish_review.py" --input "$TMP/nonexistent.json" --output "$TMP/ne.json" 2>/dev/null || exit_code2=$?
assert missing_input_exits_1 "echo $exit_code2" 1

# 9. H1 check passes on fixture
assert h1_pass \
  "python3 -c \"import json; d=json.load(open('$TMP/report.json')); seo=[c for c in d['checks']['seo'] if c['check']=='single_h1']; print('ok' if seo and seo[0]['status']=='PASS' else 'fail')\"" \
  ok

# 10. Hebrew content detected on fixture
assert hebrew_present \
  "python3 -c \"import json; d=json.load(open('$TMP/report.json')); r=[c for c in d['checks']['reader'] if c['check']=='hebrew_content_present']; print('ok' if r and r[0]['status']=='PASS' else 'fail')\"" \
  ok

# 11. Internal links check runs (PASS on fixture)
assert internal_links_checked \
  "python3 -c \"import json; d=json.load(open('$TMP/report.json')); seo=[c for c in d['checks']['seo'] if c['check']=='internal_links']; print('ok' if seo else 'missing')\"" \
  ok

# 12. Sample report JSON from fixture matches expected structure
assert sample_report_structure \
  "python3 -c \"import json; d=json.load(open('$TMP/report.json')); print('ok' if 'tool' in d and d['tool']=='acbp_post_publish_review' else 'fail')\"" \
  ok

echo ""
echo "SUMMARY pass=$PASS fail=$FAIL"
[[ "$FAIL" -eq 0 ]]
