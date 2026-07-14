# SPEC — Runtime quality wiring (Fresco customer pipeline)

## Goal

Bind existing Parent `acb_settings` / `acb_aeo_settings` to `ACB_Article_Pipeline::process_run`, enforce word-count and image policy gates, and gate delivery accounting on policy + connector read-back.

## Scope

- Effective settings resolver + per-run snapshot
- Word-count gate (`min_word_count` authoritative at 800 live)
- Image manifest gate (no empty auto-pass when images required)
- Delivery accounting validation + June 2026 reconcile
- Connector read-back verification helper
- M1.2 verification only (no publish, no M1.1/M1.3/M1.4 regen)

## Non-scope

- Full orchestrator rewrite
- New image provider implementation
- Public publish
- Connector packaging changes
