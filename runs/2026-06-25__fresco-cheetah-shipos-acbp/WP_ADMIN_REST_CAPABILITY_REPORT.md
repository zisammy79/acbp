# WP_ADMIN_REST_CAPABILITY_REPORT

**Date:** 2026-06-25  
**Site:** https://fresco.cafe

## Authentication

| Check | Result |
|-------|--------|
| `GET /wp/v2/users/me` | **PASS** — authenticated |
| Super admin | **yes** |
| Capabilities | plugin management via REST |

## Plugin endpoints

| Check | Result |
|-------|--------|
| `GET /wp/v2/plugins?context=edit` | **PASS** |
| Cheetah listed | active v0.0.102 |
| ShipOS listed | absent |
| Per-plugin `targetHints` | GET/POST/PUT/PATCH/DELETE on many plugins |

## Install / activate / delete via REST

| Capability | Assessment |
|------------|------------|
| List plugins | yes |
| Install from wordpress.org slug | **likely** via `POST /wp/v2/plugins` — requires write approvals + backup |
| Activate/deactivate | **likely** via plugin endpoint |
| Delete plugin | **possible** — gated by `DELETE_PLUGIN_APPROVED` only in cleanup phase |
| Cheetah settings via REST | **no** dedicated route |
| ShipOS settings via REST | **not until installed**; local staging showed `/wc/v3/shipos_*` post-install |

## Interesting routes (subset)

See `wp-admin-rest-routes-interesting.txt` — includes `/wp/v2/plugins`, `/wc/v3/settings/*`, `/wc-admin/plugins/install`, shipping zone routes.

## Settings endpoint

`GET /wp/v2/settings` — site-level only; no Cheetah carrier fields.

## Conclusion

| Question | Answer |
|----------|--------|
| Admin REST authenticates? | yes |
| Administrator/plugin caps? | yes |
| REST list plugins? | yes |
| `/wp/v2/plugins` usable? | yes |
| Install/activate exposed? | yes (with approvals) |
| Plugin settings migration via REST? | **no** for Cheetah; ShipOS partial post-install |
| ShipOS install possible via REST? | **yes when approved** |
| Plugin delete possible? | **yes when separately approved** |

## Safety

No write requests sent this run.
