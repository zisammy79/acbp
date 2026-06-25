# BEFORE / AFTER — Fresco Header Navigation & Article Archive

## Header navigation (applied 2026-06-25)

| Field | Before | After |
|-------|--------|-------|
| Menu item ID | 10362 | 10362 |
| Label | גידול וקטיף קפה | **מאמרים** |
| Target | page 9987 | category 97 archive |
| Public header | has_gidul=true | has_maamarim=true |

## Category archive מאמרים

| Field | Before nav fix | After archive gate | After post 10940 publish |
|-------|----------------|--------------------|--------------------------|
| Category ID | 97 | 97 | 97 |
| Published posts | 0 | 0 | **1** |
| Description | empty | intro + link to 9987 | unchanged |
| Public archive | empty list | intro only | lists **מארז קפה** (`maraz-cafe`) |

## Post 10940 (published 2026-06-25)

| Field | Before | After |
|-------|--------|-------|
| Status | draft | **publish** |
| Title | מארז קפה | מארז קפה (unchanged) |
| Slug | maraz-cafe | maraz-cafe (unchanged) |
| Categories | [97] | [97] |
| Content chars | 12,991 | 12,991 (unchanged) |
| Public URL | preview only | https://fresco.cafe/maraz-cafe/ |

Evidence: `evidence/post_10940_before.json`, `evidence/post_10940_after.json`

## Post 10939 (gated — not published)

| Field | State |
|-------|-------|
| Status | trash |
| Gate package | `evidence/fresco_m1_1_publication_gate.md` |
| Action | restore + approval required |

## Unchanged

- Page 9987 published at original URL (HTTP 200).
- Header menu not modified in publication slice.
- ACBP publishing target: category `97` / `articles`.
