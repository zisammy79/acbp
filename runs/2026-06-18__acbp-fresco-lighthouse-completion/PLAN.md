# PLAN — Fresco Lighthouse Completion (Finalization)

## Branch / commits

- Branch: `feature/fresco-lighthouse-completion`
- Baseline: `0b4ff94`
- Implementation: `0e2e6cd` (tag `fresco-lighthouse-v1`)
- Finalization: `ba97335`, `4d7b571`, `5774db0` (tag `fresco-lighthouse-v1.1`)

## Changed paths (production)

```
autonomous-content-bot.php
includes/class-orchestrator.php
includes/class-content-state.php
includes/customers/class-acb-article-run-db.php
includes/customers/class-acb-article-run.php
includes/customers/class-acb-publication-gate.php
includes/customers/class-acb-delivery-accounting.php
includes/customers/class-acb-client-roles.php
includes/customers/class-acb-article-pipeline.php
includes/customers/class-acb-client-rest.php
includes/customers/class-acb-remote-connector.php
includes/customers/class-acb-customers-rest.php
includes/customers/class-acb-fresco-month1-content.php
includes/admin/class-acb-client-portal.php
includes/agents/class-hebrew-editorial-agent.php
acb-site-connector/ (v1.2.0)
scripts/customer_publish_via_stdin.php
scripts/fresco_lighthouse_article_run.php
scripts/fresco_month1_seed.php
scripts/fresco_month1_article_run.php
scripts/fresco_create_client_user.php
scripts/fresco_tenant_uat.php
scripts/fresco_draft_disposition.php
scripts/deploy-parent-plugin.sh
scripts/deploy-connector-plugin.sh
```

## Gate execution (finalization)

| Gate | Status | Evidence |
|------|--------|----------|
| F0 Repository matches live | PASS | `evidence/deploy_checksums.json` |
| F1 Atomic deployment | PASS | `scripts/deploy-parent-plugin.sh` dry-run + live deploy |
| F2 Connector enforcement live | BLOCKED | Fresco SSH unreachable; child still 1.1.0 |
| F3 Tenant UAT | PASS | `evidence/tenant_uat_live.json` |
| F4 Gold editorial | PASS | `evidence/editorial_10939.json` |
| F4 Draft 10938 disposition | BLOCKED | SSH to Fresco unavailable |
| F5 Month 1 complete | PASS | `evidence/month1_live_runs.json` |
| F6 Independent verify | PARTIAL | disposable PASS; connector deploy blocked |

## Deployment

Canonical Parent deploy:

```bash
./scripts/deploy-parent-plugin.sh
```

Canonical connector deploy (when Fresco SSH available):

```bash
./scripts/deploy-connector-plugin.sh
```

Preflight: artifact checksum, `php -l`, staging extract, merge-only `rsync` (never `--delete` on Parent).

Post-deploy: Parent `/ping` must return 401; connector `/status` must return 401/403 after v1.2.0 deploy.

## Rollback

```bash
# Parent: restore last backup on server
ssh root@po-m.site 'BACKUP=$(ls -dt /var/www/html/wp-content/plugins/autonomous-content-bot.backup-* | head -1); rsync -a "$BACKUP/" /var/www/html/wp-content/plugins/autonomous-content-bot/'

# Or redeploy prior artifact
git checkout fresco-lighthouse-v1
./scripts/deploy-parent-plugin.sh

# Connector (Fresco): restore backup after failed deploy
ssh root@fresco.cafe 'BACKUP=$(ls -dt /var/www/html/wp-content/plugins/acb-site-connector.backup-* | head -1); rsync -a --delete "$BACKUP/" /var/www/html/wp-content/plugins/acb-site-connector/'
```

## Next operator action

1. When `ssh root@fresco.cafe` is reachable: `./scripts/deploy-connector-plugin.sh`
2. Mark draft 10938 superseded: `ACB_DRAFT_ID=10938 ACB_ACTION=mark_superseded wp eval-file scripts/fresco_draft_disposition.php` on Fresco
3. Re-probe `/acb-connector/v1/status` unauthenticated (expect 401/403 on v1.2.0)
