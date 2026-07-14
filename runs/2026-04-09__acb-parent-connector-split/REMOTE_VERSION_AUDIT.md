# REMOTE VERSION AUDIT — Slice 1

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11

## Status
- Parent remote audit: **PENDING** (SSH details not provided: `<SSH_USER>`, `<SSH_HOST>`, `<WP_PATH>`)
- Connector remote audit: **NOT STARTED** (out of scope in this phase)

## Required Inputs
- SSH user for po-m.site
- SSH host for po-m.site
- WordPress path on server for po-m.site

## Planned Commands (pending)
- `ssh <user>@<host> "wp plugin get autonomous-content-bot --format=json --path=<wp_path>"`
- `ssh <user>@<host> "wp db query 'SHOW TABLES LIKE \"%acb_%\"' --path=<wp_path>"`
- `curl -s https://po-m.site/wp-json/ | python3 -m json.tool | grep -E 'acb|namespace'`
