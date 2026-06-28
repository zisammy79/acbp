# ACBP Post-Publish Article Success Reviewer

Executable post-publication checker for ACBP customer articles.

Checks a published article against SEO, AEO, reader/persona, technical render,
and measurement requirements. Produces a structured JSON report.

Part of the ACBP repeatable client-growth engine.
Customer: Fresco Cafe (first validation case).

---

## Usage

### Dry-run (no network, uses fixture HTML)

```bash
python3 tools/acbp_post_publish_review/post_publish_review.py \
  --input tools/acbp_post_publish_review/fixtures/sample_article_input.json \
  --output /tmp/fresco_m11_post_publish_report.json
```

### Live (fetches real URL — requires network)

```bash
python3 tools/acbp_post_publish_review/post_publish_review.py \
  --input tools/acbp_post_publish_review/fixtures/sample_article_input.json \
  --output /tmp/fresco_m11_post_publish_report.json \
  --live
```

### Pipe report to stdout

```bash
python3 tools/acbp_post_publish_review/post_publish_review.py \
  --input tools/acbp_post_publish_review/fixtures/sample_article_input.json \
  --output -
```

---

## Input format

See `fixtures/sample_article_input.json`.

Required fields in `article`:
- `url` — public article URL
- `title` — article title
- `focus_keyphrase` — primary SEO/AEO keyphrase
- `language` — ISO code (`he` for Hebrew)
- `site_url` — base site URL for internal link detection

Optional:
- `meta_description` — expected meta description
- `category_slug`, `category_id`
- `publish_date_utc`
- `expected_cta_urls` — list of CTA link URLs to verify
- `expected_internal_link_patterns` — list of URL patterns to match
- `month_slot`, `post_id`, `connector_version`, `customer`

Set `"dry_run": true` in input to use fixture mode (overrides `--live`).

---

## Output format

JSON report with:

```json
{
  "tool": "acbp_post_publish_review",
  "version": "1.0.0",
  "generated_at": "...",
  "dry_run": true,
  "html_source": "fixture:sample_wp_public_render.html",
  "article_url": "https://fresco.cafe/maraz-cafe/",
  "focus_keyphrase": "מארז טעימות קפה",
  "summary": {
    "overall": "PASS_WITH_LIMITATIONS",
    "counts": { "PASS": N, "WARN": N, "FAIL": 0, "BLOCKED": 0, "NOT_CHECKED": N }
  },
  "checks": {
    "publication": [...],
    "seo": [...],
    "aeo": [...],
    "reader": [...],
    "technical_render": [...],
    "measurement": [...],
    "improvement_recommendations": [...]
  }
}
```

Each check item:
```json
{ "check": "check_name", "status": "PASS|WARN|FAIL|BLOCKED|NOT_CHECKED", "detail": "...", "evidence": "..." }
```

---

## Check statuses

| Status | Meaning |
|--------|---------|
| `PASS` | Check passed deterministically |
| `WARN` | Check has a concern but not blocking |
| `FAIL` | Check failed — action required |
| `BLOCKED` | Cannot check without credentials/access |
| `NOT_CHECKED` | Requires human or live verification |

---

## Exit codes

| Code | Meaning |
|------|---------|
| `0` | Tool ran successfully (inspect report for PASS/WARN/FAIL) |
| `1` | Malformed or missing input |
| `2` | Unexpected tool execution error |

Content warnings and FAILs in the report do **not** cause a non-zero exit.

---

## Tests

```bash
bash tools/acbp_post_publish_review/tests/test_dry_run.sh
```

12 test cases. No network required.

---

## Status

**SCAFFOLDED** — dry-run executable and tested locally.

Live HTTP verification (`--live`) requires network access.
GSC/GA4/WooCommerce measurement checks are always `NOT_CHECKED` until operator credentials are provided.

See `runs/2026-06-28__acbp-post-publish-success-review/` for run artifacts.
