# TRACE_INDEX

## Final commit / tree

| Item | Value |
|------|-------|
| Commit | `5774db0e40d11d62214accd69fb69e5e20a8e4b6` |
| Tree | `c7b66a52c924606a82252f973eb20594844995ad` |
| Tags | `fresco-lighthouse-v1`, `fresco-lighthouse-v1.1` |

## Deployment artifacts

| Artifact | SHA-256 |
|----------|---------|
| `build/acbp-parent-5774db0.tar.gz` | `c2a470f90710eb84e7818d7fc1f15b3ae54b6f99d3e0950b90a5f41b25003f4f` |
| `build/acbp-connector-5774db0.tar.gz` | `a82ca30119fd816c8abc7a2939c42b15237cda6be613b61849a7651bf071bb98` |
| `build/acb-site-connector-live-replacement-1.2.0.zip` (WP upload) | `ead430f89eeeaa88b771b50512d968cf894bda924919417c453657e2d1d06364` |
| ~~`build/acb-site-connector-1.2.0-replacement.zip`~~ (superseded; wrong live basename) | `867887544f404ad8d9436f0d5cf1e336a972acbef082998894cd2884a3fc1b86` |
| ~~`build/acb-site-connector-1.2.0.zip`~~ (superseded; flat archive) | `fa73e6ed095175cccfd291505441f48dd585379166ee7cf08a3dde38ba7dc3aa` |

## Evidence files (blocker closure)

| Purpose | Path |
|---------|------|
| SSH diagnosis | `evidence/ssh_diagnosis.json` |
| `/status` 5-probe | `evidence/status_probe_final.json`, `evidence/status_probe_{1..5}.*` |
| Live enforcement probe | `evidence/connector_enforcement_live.json` |
| Operator upload steps | `evidence/operator_connector_upload.md` |

| Purpose | Path |
|---------|------|
| Deploy checksums / match proof | `evidence/deploy_checksums.json` |
| Gold run (prior) | `evidence/gold_run_live.json` |
| Month 1 live runs | `evidence/month1_live_runs.json` |
| Tenant UAT | `evidence/tenant_uat_live.json` |
| Editorial 10939 | `evidence/editorial_10939.json` |
| QA matrix final | `evidence/qa_matrix_final.json` |
| QA matrix (prior) | `evidence/qa_matrix_local.json` |

## Rollback

Parent backup: `/var/www/html/wp-content/plugins/autonomous-content-bot.backup-20260618020626` on `po-m.site`

```bash
ssh root@po-m.site 'BACKUP=/var/www/html/wp-content/plugins/autonomous-content-bot.backup-20260618020626; rsync -a "$BACKUP/" /var/www/html/wp-content/plugins/autonomous-content-bot/'
```

## External references

- Fresco payload: `/home/media/Downloads/fresco/acbp/output/fresco_seo_aeo_12_month_research/fresco_m1_1_marez-teimot-cafe_payload.json`
- Prior audit: `/home/media/Downloads/acbp-parent-audit-2026-06-18/EXECUTIVE_SUMMARY.md`
