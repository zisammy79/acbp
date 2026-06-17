# NOTES

## G0 baseline (verified)

| Item | Result | Classification |
|------|--------|----------------|
| Live Parent version | 2.1.0 | verified |
| Local/live `autonomous-content-bot.php` SHA-256 | `0678cbcdc269f3272ed0c63a6996cda072629ab7de3632ae99cf9c30a51f3eec` match | verified |
| Fresco customer | ID 6 active, `https://fresco.cafe`, connector 1.1.0 | verified |
| Stale row | ID 5 pending, null site_url | verified operational issue |
| `NO_ROWS` prior | pre-onboarding; rows exist now | verified |
| `/acb/v1/ping` unauthenticated | 401 | intended auth |
| `/acb-connector/v1/status` unauthenticated | 403/401 | auth enforced |
| Post 10938 | prior draft from ad hoc run | previous evidence |
| Post 10939 | new Parent-run draft | verified this run |

## Decisions

- Parent-side publication gate is authoritative; child connector meta check added in repo but not deployed to Fresco during this run.
- Gold article uses approved Fresco payload artifact, not post 10938 polish.
- M1.2–M1.4 seeded as `pending_content` with brief artifacts only.
- Performance endpoints return explicit `unavailable` readiness states.

## Incident

Partial `scp` during first deploy uploaded `autonomous-content-bot.php` without new class files → live 500. Resolved via full `rsync` deploy.

## Deviations

- Month 1 sprint not complete (1/4 quality-approved drafts).
- Fresco child connector publisher enforcement not live-deployed.
- Client portal not user-acceptance tested with Fresco login.
