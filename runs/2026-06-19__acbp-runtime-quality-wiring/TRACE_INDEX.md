# TRACE_INDEX

## Changed paths

| Path | Change |
|------|--------|
| `includes/customers/class-acb-article-pipeline-config.php` | new — settings resolver + gates |
| `includes/customers/class-acb-connector-readback.php` | new — read-back verification |
| `includes/customers/class-acb-article-pipeline.php` | patch — snapshot + gates |
| `includes/customers/class-acb-delivery-accounting.php` | patch — policy enforcement + reconcile |
| `includes/customers/class-acb-publication-gate.php` | patch — delivery error handling |
| `autonomous-content-bot.php` | patch — require new classes |
| `scripts/test_article_pipeline_gates.php` | new — unit fixtures |
| `scripts/fresco_m12_verification.php` | new — M1.2 live verification |

## Evidence

| File | Purpose |
|------|---------|
| `evidence/m12_verification_live.json` | Live M1.2 + reconcile output |

## References

- Delta audit: `/home/media/Downloads/acbp-parent-audit-2026-06-18/live-parent-delta/VERIFIED_GAPS.md`
- Prior run: `runs/2026-06-18__acbp-fresco-lighthouse-completion/`
