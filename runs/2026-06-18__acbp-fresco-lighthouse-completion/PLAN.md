# PLAN — Fresco Lighthouse Completion

## Branch

`feature/fresco-lighthouse-completion` (from `feature/aeo-lifecycle-close-gaps`)

## Changed paths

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
includes/admin/class-acb-client-portal.php
includes/agents/class-hebrew-editorial-agent.php
acb-site-connector/includes/class-connector-publisher.php
scripts/customer_publish_via_stdin.php
scripts/fresco_lighthouse_article_run.php
scripts/fresco_month1_seed.php
.qa/fixtures/lighthouse-gate-check.php
/home/media/Downloads/fresco/acbp/tests/qa_lighthouse_matrix.py
```

## Ordered work

1. Preflight + audit reuse + G0 probes
2. Article run schema + publication gate + pipeline
3. Client roles/REST/portal
4. Deploy to live Parent + DB migrate
5. Gold article live run (draft only)
6. Month 1 seed M1.2–M1.4
7. Disposable + static verification
8. Handoff artifacts

## Verification ladder

1. `php -l` / `./scripts/sf smoke`
2. Docker disposable: `lighthouse-gate-check.php`
3. Docker dry-run: `fresco_lighthouse_article_run.php`
4. Live: publication bypass probe
5. Live: gold article publish + draft ID
6. Fresco folder: `qa_lighthouse_matrix.py`

## Isolation

Disposable tests use `.qa/docker-compose.yml` on port 8088. Live Fresco mutation limited to draft post creation for run ID 1.

## Rollback

```bash
# Parent: restore pre-deploy plugin tree from git
git checkout 0b4ff94 -- autonomous-content-bot.php includes/
rsync -avz includes/ autonomous-content-bot.php root@po-m.site:/var/www/html/wp-content/plugins/autonomous-content-bot/

# DB: article run tables are additive; optional drop
wp db query "DROP TABLE IF EXISTS wp_acb_article_runs, wp_acb_article_delivery, wp_acb_client_members, wp_acb_customer_knowledge"

# Fresco draft: leave 10939 as draft or trash via wp-admin if operator chooses
```

## Stop conditions

- SSH unavailable after failed partial deploy → complete deploy or revert (resolved)
- Same root cause twice → escalate
