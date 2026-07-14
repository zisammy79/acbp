# QA_REPORT

## Status

`BLOCKED`

Connector v1.2.0 is not live on Fresco. `/status` is now consistently protected (401), but connector-side publication metadata enforcement fails on live 1.1.0. Draft 10938 not superseded.

## Blocker closure session (2026-06-18)

| Check | Result |
|-------|--------|
| SSH diagnosis | `SSH_TIMEOUT` (IPv4 Cloudflare edge, port 22) |
| `/status` 5-probe matrix | **PASS** (401 all; no tenant leak) |
| Live connector version | **1.1.0** (authenticated Parent probe) |
| Connector v1.2.0 deploy | **BLOCKED** (SSH/SCP timeout) |
| Publication enforcement (live) | **FAIL** (missing meta accepted; posts 10943–10948) |
| Draft 10938 disposition | **BLOCKED** (SSH timeout) |

## Tests (affected rows only)

- Passed: 2 (`/status` matrix, source 1.2.0 static gate)
- Failed: 1 (live connector metadata enforcement)
- Blocked: 2 (connector deploy, 10938 disposition)

## Live writes (blocker closure)

1. Fresco drafts **10943–10948** (enforcement probe side-effect on 1.1.0) — **trash required**
2. No other live mutations

## Residual blockers

1. Upload connector v1.2.0 via `build/acb-site-connector-live-replacement-1.2.0.zip` (see `evidence/operator_connector_upload.md`; targets active basename `acb-site-connector-1.1.0/acb-site-connector.php`)
2. Trash probe drafts 10943–10948
3. Supersede draft 10938
4. Re-run enforcement probe; expect rejects except valid authorized case

## Next operator action

Follow `evidence/operator_connector_upload.md`, then verify:

```bash
ACB_SSH_OPTIONS="-4" ./scripts/deploy-connector-plugin.sh   # when SSH works
# or manual ZIP upload per operator doc
curl -sS -o /dev/null -w "%{http_code}\n" "https://fresco.cafe/wp-json/acb-connector/v1/status?acb_probe=$(date +%s)"
```
