# INTAKE — ACBP SEO/AEO Generation Engine

**Run:** `runs/2026-05-19__acbp-seo-aeo-generation-engine`
**Date:** 2026-05-19
**Stage:** 0 (Intake) + B (Plan shape)
**Status:** PENDING HUMAN APPROVAL

---

## 1. Mission Brief

Move ACBP from a working infrastructure foundation into a live SEO/AEO content generation product. The parent-connector transport layer is complete and proven (Slices 1–5). The next phase wires the existing agents, analyzers, and scan machinery into a continuous per-customer loop: scan the client site → identify content gaps → generate SEO/AEO-optimized articles → publish as drafts → enable client-side approval.

The parent remains the generation brain. The connector remains the local executor. No LLM keys or generation logic should move to the connector side.

---

## 2. In-Scope / Out-of-Scope

### In-scope for this run

- Wiring `call_scan()` to a parent admin action (closes the "zero callers" gap from Slice 5)
- Connecting scan output to `ACB_Content_Gap_Analyzer::analyze_external_site()` for per-customer gap analysis
- Populating `acb_customer_suggestions` from gap analysis results
- Parent admin UI: per-customer suggestion triage (approve / dismiss)
- Customer-aware generation loop in `run_scheduled_generation()`
- Connector-initiated generation request (new parent REST endpoint + connector admin button)
- PROTOCOL.md updates for new endpoints

### Out-of-scope for this run (deferrable)

- Quota SQL warning fix → `runs/2026-04-13__quota-year-month-sql-fix`
- Products/WooCommerce post type support in scanner → Slice 9
- Connector draft approval UI (local publish/reject on connector side) → Slice 9
- Multi-language generation targeting → later
- Google Search Console keyword import → later (hook exists in gap analyzer)
- Analytics and reporting dashboard → later
- Image generation for articles → already exists in pipeline; opt-in per customer is later
- Review workflow integration for customer articles → later
- Content refresh for customer articles → later
- Customer id 3 cleanup → operator action, not code scope

---

## 3. Current Baseline (from prior run)

### What exists and is confirmed working

| Layer | Component | State |
|---|---|---|
| Transport | Parent ↔ connector REST (status, scan, publish, disconnect) | PASS live |
| Auth | Bearer token + `api_key_hash`, pairing, rotate, revoke | PASS live |
| Version gate | `MIN_CONNECTOR_VERSION = 1.1.0`, hard block on mismatch | PASS live |
| Traceability | `connector_post_id`, `connector_edit_url`, `connector_published_at` in suggestions | PASS live |
| Delivery | `edit_url` required, `acb_edit_url_missing` on missing | PASS live |
| Pairing | Customer id 4 active, connector 1.1.0 at `asi2000s.com` | Confirmed |
| Orchestrator | `run_generation_cycle(WP_Post, customer_context)` — customer path working | Tested in Slice 3/4 |
| DB schema | `acb_customers`, `acb_customer_suggestions`, `acb_customer_scans`, `acb_usage_log` at v1.1 | Confirmed |

### What exists but is unconnected (discovered during Slice 5 review)

| Component | Location | Gap |
|---|---|---|
| `ACB_Remote_Connector::call_scan()` | `class-acb-remote-connector.php:33` | Zero callers in codebase — defined, not wired |
| `ACB_Content_Gap_Analyzer::analyze_external_site()` | `includes/aeo/class-content-gap-analyzer.php:64` | Designed for external site analysis; no customer pipeline integration |
| `ACB_Customer_Scan_Adapter::to_site_data()` | `includes/customers/class-acb-customer-scan-adapter.php:17` | Transforms scan payload to gap-analyzer shape — adaptor is ready, not called |
| `run_scheduled_generation()` | `autonomous-content-bot.php:2156` | Only generates for parent's own posts; no customer iteration |
| Connector admin settings page | `acb-site-connector/admin/class-connector-settings-page.php` | Shows connection status only — no "generate article" UI |
| Parent REST `acb/v1` | `class-acb-customers-rest.php` | Only has `/pair` and `/ping` — no generation-request endpoint |
| Suggestion statuses | `ACB_Customer_Suggestions::STATUS_*` | `suggested`, `approved`, `dismissed`, `blocked`, `generated`, `failed` — statuses exist, no parent admin UI to triage them |

### Critical architectural note on `run_generation_cycle()`

The method signature is `run_generation_cycle( WP_Post $source_post, array $customer_context )`. The `$source_post` is a post from the **parent site** used as inspiration. In customer mode, this is a random post from the parent — not the customer's own content. For proper per-customer generation, the topic should come from the customer's scan-based suggestion. The `acb_override_chosen_topic` filter already exists to inject a specific topic, but using a parent post as context for a customer article is architecturally weak. This is an **unknown to resolve before Slice 7 design**.

---

## 4. Proposed Roadmap

### Slice 6 — Scan pipeline + suggestion triage (parent-side only)

**Goal:** Close the scan gap. Make the parent admin able to scan a customer site, analyze it for SEO/AEO opportunities, and produce a triage list of suggestions.

**Changes (parent only, no connector changes):**
- Wire `call_scan()` to a parent admin action ("Run Scan" button on customer provision page)
- Chain scan output: `scan_payload → ACB_Customer_Scan_Adapter::to_site_data() → ACB_Content_Gap_Analyzer::analyze_external_site() → create suggestions`
- Parent admin: per-customer suggestion list (status, title, summary, approve/dismiss actions)
- Suggestion creation from gap analysis: store LLM-suggested topics as `STATUS_SUGGESTED` records
- DB version check: no schema change needed (columns already exist)

**Why first:** Everything else depends on having suggestions to act on. Slice 7 (generation loop) needs approved suggestions. Slice 8 (connector request) also creates suggestions. Without this slice, both later slices have nothing to process.

**Risk:** `ACB_Content_Gap_Analyzer::analyze_external_site()` makes an LLM call. This requires parent LLM keys to be configured. If keys are absent, gap analysis falls back to rule-based suggestions (already implemented in the analyzer). Risk is low.

---

### Slice 7 — Customer generation loop (parent cron → connector publish)

**Goal:** Close the generation gap. The parent cron iterates active customers, picks their approved suggestions, runs the full generation pipeline, and publishes to the connector.

**Changes (parent only, no new REST):**
- Extend `run_scheduled_generation()`: after content-planner check, sweep active customers with approved suggestions
- For each eligible customer: pick oldest approved suggestion, run `run_generation_cycle()` with `customer_context`
- Resolve the source-post architecture question: use a synthetic `WP_Post`-like object sourced from the suggestion title/summary, OR add a customer-scan-aware mode to the orchestrator
- Per-customer quota enforcement (already handled in orchestrator customer path)
- Suggestion lifecycle: `approved → generated` on success, `failed` on failure
- Admin visibility: suggestion status updates visible in parent admin list

**Dependency:** Slice 6 must be PASS (approved suggestions must exist).

**Risk:** The `run_generation_cycle()` source-post dependency is the highest-risk design question. Needs a resolution before Slice 7 implementation begins. Two options:
1. Synthetic `WP_Post` from suggestion data (minimal orchestrator change)
2. New `run_generation_cycle_for_customer()` method that bypasses content-analysis phase and uses suggestion data directly (more invasive but cleaner)

---

### Slice 8 — Connector-initiated generation request

**Goal:** Allow the connector admin to request an article generation from the parent. The operator on `asi2000s.com` clicks "Generate article" and the parent queues the request.

**Changes (parent REST + connector admin):**
- New parent REST endpoint: `POST acb/v1/request-generation` (authenticated via connector bearer token — same auth path as `/ping`)
- Endpoint creates or promotes a `STATUS_SUGGESTED` suggestion for the requesting customer; parent queues/schedules generation
- Connector admin: "Request article generation" button (topic field optional)
- PROTOCOL.md: new endpoint, request/response schema, error codes
- Connector version bump: `1.2.0`

**Architecture note:** This inverts the usual pull direction for one operation. The connector calls the parent with its own bearer token. The parent's existing `validate_customer_request` middleware already handles this (it was designed for `/ping`). No new auth mechanism needed.

**Dependency:** Slice 7 must be PASS (the request creates a suggestion; the cron consumes it).

---

### Slice 9 — Connector draft visibility + product scanning

**Goal:** Give the connector operator visibility into articles generated by ACB on their site, and extend scanning to WooCommerce products.

**Changes (connector only + scanner):**
- Connector admin: query local drafts with `_acb_generated` meta → display list with publish/edit links
- Scanner: add `product` post type when WooCommerce is active
- Optional: scan-on-demand button in connector admin (triggers a scan request to parent, or calls local scan endpoint)
- No new parent-side changes required

**Dependency:** Slice 7 must be PASS (there must be ACB-generated drafts to show).

---

## 5. Recommended Next Slice

**Slice 6 only.** Do not begin Slice 7, 8, or 9.

Rationale:
- Slice 6 is entirely parent-side. No connector changes, no new REST endpoints, no PROTOCOL.md changes.
- It closes the most concrete known gap: `call_scan()` has zero callers and the gap analyzer has no customer pipeline integration.
- It produces the suggestion records that all later slices depend on.
- It is the smallest useful step that delivers observable value: the operator can scan a customer site and see SEO/AEO opportunity list in the parent admin.
- Slice 7 has an open design question (source-post architecture) that should be resolved during Slice 6 execution, not before it.

---

## 6. Unknowns

| ID | Unknown | Blocking | Resolution path |
|---|---|---|---|
| U1 | `ACB_Content_Gap_Analyzer::analyze_external_site()` — does it actually produce topics in the format `ACB_Customer_Suggestions::create()` expects, or does it require mapping? | Slice 6 design | Gemini discovery: read the full gap analyzer and suggestions schema and map the fields |
| U2 | `ACB_Customer_Scans::generate_suggestions_from_scan()` — what does this currently do? Is it an empty stub, or does it produce suggestions that would conflict with gap-analysis-derived suggestions? | Slice 6 design | Read the method directly — critical before writing Slice 6 code |
| U3 | Source-post architecture for customer generation: is a synthetic `WP_Post` viable, or does the orchestrator need a new entry point? | Slice 7 design | Not blocking Slice 6 — resolve during Slice 6 execution window |
| U4 | Does `ACB_Content_Gap_Analyzer::analyze_external_site()` require any configuration beyond the site_data array (e.g., LLM model selection, prompt settings)? | Slice 6 implementation | Gemini discovery |
| U5 | Connector admin "Request generation" UX — should the topic field be free-text, or should it come from a pre-populated category/keyword list from the last scan? | Slice 8 design | Not blocking Slices 6/7 |
| U6 | Are there concurrency guards needed when the cron tries to run generation for multiple customers simultaneously? Does the existing quota check protect against double-generation? | Slice 7 design | Not blocking Slice 6 |
| U7 | What is the current `acb_connector_version_blocked` (pre-fix) vs `acb_version_mismatch` (post-fix) state in the live PROTOCOL.md? Implementation report records a two-phase delivery. | Slice 6 docs | Confirm PROTOCOL.md is clean before writing to it |

---

## 7. Acceptance Criteria

### Slice 6 specific

| ID | Criterion |
|---|---|
| AC6-1 | Parent admin customer provision page has a "Run Scan" button that triggers `call_scan()` for that customer |
| AC6-2 | Successful scan result is passed through `ACB_Customer_Scan_Adapter::to_site_data()` and then `ACB_Content_Gap_Analyzer::analyze_external_site()` |
| AC6-3 | Gap analysis suggestions are stored as `acb_customer_suggestions` rows with `STATUS_SUGGESTED` |
| AC6-4 | No duplicate suggestions are created if the same scan is reprocessed (idempotency check on title+customer_id, or scan_id guard) |
| AC6-5 | Parent admin customer edit/provision view lists suggestions for the selected customer with status, title, and summary |
| AC6-6 | Admin can approve or dismiss individual suggestions (status transitions: `suggested → approved` or `suggested → dismissed`) |
| AC6-7 | PHP lint passes on all modified files |
| AC6-8 | Version gate still fires correctly on customer id 3 (no regression) |
| AC6-9 | Live `call_scan()` via admin action on customer id 4 produces a scan record in `acb_customer_scans` |
| AC6-10 | Suggestions appear in parent admin for customer id 4 after scan |

---

## 8. Definition of Done

A slice is Done only when:

- [ ] All acceptance criteria for that slice are met with log-level evidence
- [ ] PHP lint passes on all modified files
- [ ] No regression on Slices 1–5 confirmed behaviors (version gate, publish, status)
- [ ] No secrets in any artifact
- [ ] `QA_REPORT.md`, `NOTES.md`, `metrics.json`, and the slice-specific verdict file are updated with evidence
- [ ] PROTOCOL.md updated if the slice introduces new REST endpoints or error codes
- [ ] Quota SQL warning is not touched

---

## 9. Recommended Gemini Discovery Packet

Before Slice 6 Codex implementation, Gemini should produce a read-only discovery pass. This is Stage A work.

**Target files (read fully):**

1. `includes/aeo/class-content-gap-analyzer.php` — full read
2. `includes/customers/class-acb-customer-scans.php` — full read, specifically `generate_suggestions_from_scan()`
3. `includes/customers/class-acb-customer-suggestions.php` — full read, specifically `create()` and field schema
4. `includes/customers/class-acb-customer-scan-adapter.php` — full read
5. `includes/admin/class-acb-customers-page.php` — full read (current provision/edit UI to know where to add scan button and suggestion list)
6. `includes/customers/class-acb-remote-connector.php` — lines 33–77 only (`call_scan()` and the version gate)

**Questions to answer:**

1. **U1 — Gap analyzer output shape:** What fields does `ACB_Content_Gap_Analyzer::analyze_external_site()` return for each suggestion? Map each field to the parameters of `ACB_Customer_Suggestions::create()`. Identify any missing or incompatible fields.

2. **U2 — `generate_suggestions_from_scan()` behavior:** What does this method currently do? Does it create suggestion records, or is it a stub/empty method? If it creates suggestions, would a separate gap-analysis pass on the same scan create duplicates?

3. **Gap analyzer method dependencies:** Does `analyze_external_site()` call the LLM directly, or does it use a fallback rule-based path? What is the fallback return shape? Is the LLM path configurable (model, prompt)?

4. **Scan admin action path:** Where in `class-acb-customers-page.php` should the "Run Scan" button be added (which view: list, edit, or provision)? What action name should it use (following existing `acb_customers_action` pattern)?

5. **Suggestion duplicate guard:** Does `ACB_Customer_Suggestions::create()` have any duplicate guard, or would re-scanning a customer create duplicate suggestion titles?

6. **Full `acb_customer_suggestions` table schema:** List every column with type and nullable status (derive from `class-acb-customer-db.php` SQL). This becomes the definitive mapping for Slice 6 suggestion insertion.

**Output format:** Codex-ready discovery facts with `file:line` references, field mapping tables, and a flag list of anything that would block Slice 6 implementation.

---

## 10. Approval Checkpoint

**STOP. This is a planning document only. Do not begin implementation.**

Before Slice 6 implementation begins, human must confirm:

- [ ] Slice 6 scope is correct (scan → gap analysis → suggestion triage)
- [ ] Slices 7–9 roadmap is directionally correct (may be refined later)
- [ ] Gemini discovery should run before Codex begins Slice 6
- [ ] U2 (`generate_suggestions_from_scan()` behavior) must be resolved before implementation — it determines whether the existing method is reused, replaced, or extended
- [ ] U1 (gap analyzer output shape) must be mapped before implementation
- [ ] Quota SQL warning remains separate (not touched in this run)
- [ ] Connector version bump to `1.2.0` is deferred to Slice 8 (Slice 6 and 7 are parent-only)

---

## Appendix: Architecture Summary

```
CURRENT STATE (after Slices 1–5):
  Parent admin
    └─ Provision page → Generate pairing token → [manual] check connection
  Parent cron
    └─ run_scheduled_generation() → uses parent's OWN posts as source
                                  → NO customer sweep
  Parent REST acb/v1
    └─ POST /pair
    └─ GET  /ping
  Connector REST acb-connector/v1
    └─ GET  /status
    └─ POST /scan      ← defined, no live callers in parent admin
    └─ POST /publish
    └─ POST /disconnect
  ACB_Content_Gap_Analyzer::analyze_external_site()
    └─ designed for external site data
    └─ NO integration with customer scan pipeline

TARGET STATE (after Slices 6–8):
  Parent admin
    └─ Provision page → Run Scan → view suggestions → approve/dismiss
  Parent cron
    └─ run_scheduled_generation()
         └─ sweep active customers with approved suggestions
         └─ run_generation_cycle(source, customer_context) → publish to connector
  Parent REST acb/v1
    └─ POST /pair
    └─ GET  /ping
    └─ POST /request-generation  ← NEW (Slice 8)
  Connector REST acb-connector/v1
    └─ GET  /status
    └─ POST /scan
    └─ POST /publish
    └─ POST /disconnect
  Connector admin
    └─ Settings (connect/disconnect) — existing
    └─ "Request generation" button — NEW (Slice 8)
    └─ Articles list (ACB-generated drafts) — NEW (Slice 9)
  ACB_Content_Gap_Analyzer::analyze_external_site()
    └─ called after every scan for each customer
    └─ results stored as acb_customer_suggestions
```
