# MISSING_OPERATOR_INPUTS (pointer)

**Authoritative prompt:** `runs/2026-06-25__fresco-cheetah-shipos-rest-cutover/MISSING_OPERATOR_INPUTS.md`

Regenerate anytime:

```bash
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py check-inputs \
  --site fresco \
  --run-dir runs/2026-06-25__fresco-cheetah-shipos-rest-cutover \
  --env-file .env.production
```

If credentials or approvals are missing, fill `.env.production` locally. The system will not request secrets in reports or chat.
