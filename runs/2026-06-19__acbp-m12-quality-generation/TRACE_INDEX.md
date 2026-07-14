# TRACE_INDEX — M1.2 Quality Generation

## Run

`runs/2026-06-19__acbp-m12-quality-generation/`

## Evidence

| Path | Description |
|------|-------------|
| `evidence/q0_baseline_live.json` | Q0 read-only baseline (customer 6, run 2, draft 10940) |
| `evidence/customer_site_guard_live.json` | Live `customer_site_guard` artifact (guard-only PASS) |
| `evidence/m12_generation_dry_run.json` | Dry-run pipeline after guard (generation blocked) |

## Customer-site guard artifact (summary)

```json
{
  "customer_id": 6,
  "expected_customer_host": "fresco.cafe",
  "scan_base_url": "https://fresco.cafe",
  "publication_target": "https://fresco.cafe",
  "parent_control_plane_url": "https://po-m.site",
  "connector_target_url": "https://fresco.cafe/wp-json/acb-connector/v1/status",
  "internal_link_hosts": ["fresco.cafe"],
  "passed": true
}
```

Full payload: `evidence/customer_site_guard_live.json`

## Code

| Component | Path |
|-----------|------|
| Site guard | `includes/customers/class-acb-customer-site-guard.php` |
| M1.2 pipeline | `includes/customers/class-acb-customer-m12-pipeline.php` |
| Guard tests | `scripts/test_customer_site_guard.php` |
| Orchestration | `scripts/fresco_m12_quality_generation.php` |

## Deploy

Parent deployed via `scripts/deploy-parent-plugin.sh` to `root@po-m.site`.
