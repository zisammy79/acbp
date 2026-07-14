# QA_REPORT.md — Fresco M1.1 Pairing Resume

## Classification

`PASS_WITH_LIMITATIONS`

## Prior Readiness Evidence Reused

- Corrected brief confirmed: `/home/media/Downloads/fresco/acbp/output/fresco_seo_aeo_12_month_research/fresco_first_month_execution_briefs_corrected.csv`
- Native WordPress REST auth located: `/home/media/Downloads/fresco/acbp/.env`
- Parent connector publish path located: `includes/customers/class-acb-remote-connector.php`
- Child connector contract located: `acb-site-connector/includes/class-connector-rest.php`
- Existing canonical article artifact reused without regeneration: `/home/media/Downloads/fresco/acbp/output/fresco_seo_aeo_12_month_research/fresco_m1_1_marez-teimot-cafe_article.md`
- Existing canonical payload artifact reused without regeneration: `/home/media/Downloads/fresco/acbp/output/fresco_seo_aeo_12_month_research/fresco_m1_1_marez-teimot-cafe_payload.json`

## Source Contract Confirmed

- Parent onboarding route: `POST /wp-json/acb/v1/pair`
- Child pairing entrypoint: `ACB_Connector_Pairing::do_pair()` in `acb-site-connector/includes/class-connector-pairing.php`
- Child credentials storage: `ACB_Connector_Auth::store_credentials()` in `acb-site-connector/includes/class-connector-auth.php`
- Parent secret generation/storage: `ACB_Pairing_Manager::exchange_token()` and `ACB_Pairing_Manager::store_api_key_secret()` in `includes/customers/class-acb-pairing-manager.php`
- Health route after pairing: `GET /wp-json/acb-connector/v1/status`
- Draft route after pairing: `POST /wp-json/acb-connector/v1/publish`
- Auth header name: `Authorization: Bearer <api_key>`
- Child publish behavior: `ACB_Connector_Publisher::create_draft()` always creates `post_type=post`, `post_status=draft`, assigns category names from `categories[]`, and stores `meta[]`
- Child read-back surface from source: no dedicated post read route exists; only `status` exposes connector-level pairing metadata

## Final Resume Result

- Parent lookup rerun on `po-m.site` returned `NO_ROWS` for `site_url in (https://fresco.cafe, https://www.fresco.cafe)` and `name=fresco`
- `NO_ROWS` was handled as the expected create condition
- Created exactly one parent customer row through `ACB_Customer_Manager::create()`
- New non-secret connection ID: `5`
- Current parent-side status: `pending`
- Canonical site URL target for the pairing: `https://fresco.cafe`
- Generated one pairing token through `ACB_Pairing_Manager::generate_pairing_token()` and staged it in the existing transient `acb_customers_pairing_token_5` without printing the secret
- Child-side supported pairing remains admin-only: `wp-admin/admin-post.php?action=acb_connector_pair` guarded by `current_user_can( 'manage_options' )` and `check_admin_referer( 'acb_connector_pair' )`
- Stored Fresco credential allowed native REST access, but a read-only probe to `https://fresco.cafe/wp-admin/options-general.php?page=acb-site-connector` redirected to `/404/`, so the admin pairing form is not remotely usable from the current credential path
- One-shot SSH probe to `root@fresco.cafe` failed with `Network is unreachable`
- Result: parent onboarding is prepared, but child-side configuration still requires one supported manual admin submission

## Post-Submission Verification

- Exact requested connection lookup result for `id=5`:
  - `status=pending`
  - `site_url=null`
  - `connector_version=null`
  - API key hash absent
  - pairing token hash still present
- Additional targeted Fresco lookup result:
  - connection `6`
  - `status=active`
  - `site_url=https://fresco.cafe`
  - `connector_version=1.1.0`
  - API key hash present
- This creates a conflicting multi-row Fresco state on the parent, so the authorized target connection `5` is not the active connection
- Operator then explicitly authorized use of active connection `6` for authenticated status and publish, while leaving stale connection `5` untouched for later cleanup

## Article Artifact Reuse Result

- Corrected brief source: `/home/media/Downloads/fresco/acbp/output/fresco_seo_aeo_12_month_research/fresco_first_month_execution_briefs_corrected.csv`
- Selected row: `article_number=1` → roadmap slot `M1.1` → `מדריך: מארז טעימות קפה`
- Brief checksum: `739eec8aa32086b53852a158fa94eb0afae8dc35549725fd069e94ace0517da9`
- Canonical article artifact: `/home/media/Downloads/fresco/acbp/output/fresco_seo_aeo_12_month_research/fresco_m1_1_marez-teimot-cafe_article.md`
- Canonical connector payload artifact: `/home/media/Downloads/fresco/acbp/output/fresco_seo_aeo_12_month_research/fresco_m1_1_marez-teimot-cafe_payload.json`
- Approved slug recorded for connector publish identity: `marez-teimot-cafe`
- SEO metadata included in payload: `_yoast_wpseo_title`, `_yoast_wpseo_metadesc`, `rank_math_title`, `rank_math_description`

## Targeted Publish Fix

- Root cause confirmed: the failing boundary was the ad hoc remote wrapper, not `ACB_Remote_Connector::call_publish()`
- Exact failure mode:
  - attempt 1 passed a local payload path into a remote execution context that could not open `/home/media/...`
  - attempt 2 did not return machine-readable publish output, so success/failure could not be classified deterministically
- Selected payload transport: JSON over STDIN to a repo-native remote wrapper
- Changed implementation path: `scripts/customer_publish_via_stdin.php`
- Wrapper behavior:
  - reads JSON from STDIN
  - validates JSON deterministically
  - accepts either the full artifact payload or `connector_publish_payload`
  - invokes `ACB_Remote_Connector::call_publish()` with structured payload data
  - emits machine-readable JSON on success/failure
  - exits non-zero on failure

## Executed Checks

| case | command | expected result | actual result | mutation count | status |
| --- | --- | --- | --- | --- | --- |
| Parent Fresco lookup | `ssh root@po-m.site 'wp --path=/var/www/html --allow-root eval-file /tmp/fresco_lookup.php'` | Existing Fresco row or none | `NO_ROWS` | 0 | passed |
| Parent Fresco create | `ssh root@po-m.site 'wp --path=/var/www/html --allow-root eval-file /tmp/fresco_create.php'` | Create exactly one pending customer row and stage pairing token without printing secret | `CREATED`, `id=5`, `status=pending` | 1 parent customer row + 1 transient | passed |
| Child status route (unauthenticated) | `GET https://fresco.cafe/wp-json/acb-connector/v1/status` | Route exists and enforces auth | `401 acb_unauthorized` | 0 | passed |
| Category verify | `GET https://fresco.cafe/wp-json/wp/v2/categories/97` | `id=97`, `name=מאמרים`, `slug=articles` | `97`, `מאמרים`, `articles` | 0 | passed |
| Payload parse | `python json parse of fresco_m1_1_marez-teimot-cafe_payload.json` | Existing payload parses and required fields are present | `payload_parse=ok`, content non-empty, SEO meta present | 0 | passed |
| Child admin pairing probe | `GET https://fresco.cafe/wp-admin/options-general.php?page=acb-site-connector` with stored WP credential | Reach supported pairing form or equivalent admin access | `302` redirect to `/404/` | 0 | failed |
| Child SSH probe | `ssh -o BatchMode=yes -o ConnectTimeout=8 root@fresco.cafe 'echo ok'` | Reach child for supported wp-cli pairing path | `Network is unreachable` | 0 | failed |
| Connection `5` authenticated status | `ssh root@po-m.site 'wp --path=/var/www/html --allow-root eval-file /tmp/fresco_status.php'` | `STATUS_OK` on connection `5` | `acb_customer_invalid` / `Customer not paired.` | 0 | failed |
| Parent row inspection | `ssh root@po-m.site 'wp --path=/var/www/html --allow-root eval-file /tmp/fresco_inspect.php'` | Connection `5` active and unique | `5=pending`, `6=active`, duplicate Fresco rows present | 0 | failed |
| Existing draft lookup | `GET /wp-json/wp/v2/posts?status=draft&slug=marez-teimot-cafe` | Zero or one matching draft | `[]` | 0 | passed |
| Existing published lookup | `GET /wp-json/wp/v2/posts?status=publish&slug=marez-teimot-cafe` | Zero matching published posts | `[]` | 0 | passed |
| Connection `6` authenticated status | `ssh root@po-m.site 'wp --path=/var/www/html --allow-root eval-file /tmp/fresco_conn6_status.php'` | `STATUS_OK`, active Fresco connection | `STATUS_OK`, `id=6`, `site_url=https://fresco.cafe`, `status=active`, `paired=true`, `connector_version=1.1.0` | 0 | passed |
| Valid payload over STDIN | `payload.json | ssh ... ACB_VALIDATE_ONLY=1 wp eval-file /tmp/customer_publish_via_stdin.php` | Structured validation success; JSON content crosses boundary | `{"success":true,"mode":"validate_only","input_kind":"artifact_payload",...}` | 0 | passed |
| Invalid JSON over STDIN | `printf "{invalid" | ssh ... ACB_VALIDATE_ONLY=1 wp eval-file /tmp/customer_publish_via_stdin.php` | Deterministic structured failure, non-zero exit | `{"success":false,"stage":"decode_json","error":{"code":"invalid_json",...}}` | 0 | passed |
| Connection `6` corrected publish | `payload.json | ssh ... ACB_CUSTOMER_ID=6 wp eval-file /tmp/customer_publish_via_stdin.php` | Structured publish success and single draft created | `{"success":true,"customer_id":6,"post_id":10938,"status":"draft","edit_url":"https://fresco.cafe/wp-admin/post.php?post=10938&action=edit",...}` | 1 remote draft | passed |
| Draft read-back by ID | `GET /wp-json/wp/v2/posts/10938?context=edit&_fields=id,slug,status,categories,link,content,meta,title` | Draft exists with category `97` and non-empty body | `id=10938`, `status=draft`, `categories=[97]`, non-empty `content.raw`, title match | 0 | passed |
| SEO read-back | `GET /wp-json/wp/v2/posts/10938?context=edit&_fields=id,yoast_head_json` | Stored SEO title/description visible | `yoast_head_json.title` and `yoast_head_json.description` present and match payload intent | 0 | passed |

## Minimal Check Matrix

| check | result | evidence |
| --- | --- | --- |
| Connector route exists | PASS | Unauthenticated `GET /wp-json/acb-connector/v1/status` → `401 acb_unauthorized` |
| Connection `5` is paired and active | FAIL | `ACB_Remote_Connector::call_status(5)` returned `acb_customer_invalid` |
| Exactly one Fresco parent connection exists | FAIL | Parent inspection shows `5=pending` and `6=active` |
| Authenticated connector status succeeds | PASS | Authorized active connection `6` returned `paired=true`, `connector_version=1.1.0` |
| Category ID `97` still exists | PASS | Native REST `GET /wp-json/wp/v2/categories/97` returned `97 / מאמרים / articles` |
| Existing article and payload parse | PASS | Existing article artifact reused; payload parse `ok` |
| Exactly one matching draft exists before publish | PASS | Native REST draft lookup returned zero existing matches |
| Valid local payload crosses boundary | PASS | STDIN wrapper reported `input_kind=artifact_payload`; no local path was passed remotely |
| Invalid JSON fails deterministically | PASS | STDIN wrapper returned `error.code=invalid_json` and non-zero exit |
| Wrapper result is structured | PASS | Validation and publish both returned machine-readable JSON |
| Draft status is `draft` | PASS | Publish response + read-back show `draft` |
| Draft assigned to category `97` | PASS | Read-back categories include `97` |
| Draft body non-empty | PASS | Read-back `content.raw` is non-empty |
| Supported SEO metadata present | PASS | Existing payload contains Yoast + Rank Math keys |
| SEO metadata reflected on draft | PASS_WITH_LIMITATIONS | `yoast_head_json.title` and `description` present; generic REST `meta` field does not expose the private plugin keys directly |
| No publication occurred | PASS | Created post `10938` remains `draft` |
| No unrelated customer or WordPress object changed | PASS_WITH_LIMITATIONS | Category unchanged; stale duplicate `5` unchanged; exactly one draft created through connection `6` |
| No unrelated repository files changed | PASS_WITH_LIMITATIONS | This run updates `runs/2026-06-17__fresco-m1a1-urgent/NOTES.md` and `runs/2026-06-17__fresco-m1a1-urgent/QA_REPORT.md` only |

## Remaining Blocker

- None for draft creation itself.
- Limitation: the live child connector does not persist the approved slug as a non-empty draft slug in read-back; the draft is identified by post ID, title, category, body, and payload/meta identity instead.

## Next Gate

- Optional later cleanup only:
  - reconcile stale pending connection `5`
