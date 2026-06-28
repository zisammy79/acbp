# IMPLEMENTATION

## Reconcile slice (2026-06-25)

Live public verification confirmed nav apply, post 10940 publish, CSS cleanup, and connector v1.2.1 grid are **already live**. Updated stale artifacts that still reported manual-package-pending / 0 posts / visible CSS.

Evidence added: `evidence/reconcile_*`, `evidence/reconcile_live_state_summary.json`

No WordPress writes in this slice.

## Connector v1.2.1 deploy verification (2026-06-28)

**Deploy path:** verify-only — live site already on `acb-site-connector` **v1.2.1** before this slice (`connector_before_plugins.json`). SSH remains blocked; no automated upload executed.

**Package verified locally:**
- `build/acb-site-connector-live-replacement-1.2.1.zip`
- SHA-256: `f7b589dc22adc7a2f7263ab6afd4d2c4133e719e9ed3d7c3ac83acddf0f44524` (matches artifact file)

**Public archive behavior (post-verification):**
- `<style id="acb-fresco-articles-archive">` in `<head>` (~1291 chars)
- Scoped grid CSS on `body.category-articles .page-content` (3 / 2 / 1 columns)
- No raw CSS in body text
- Post `10940` / `מארז קפה` in native archive loop
- Gidul featured page card via `loop_end` (`acb-archive-page-card`)
- Yoast/document title: `מאמרים - Fresco`

**Cache purge:** Elementor, LiteSpeed, and generic WP flush REST endpoints returned 404; public HTML reflects current connector output.

**Not changed:** post `10940` body, page `9987`, menu `10362`, post `10939`, category description (no CSS reintroduced).

Manual upload steps preserved: `evidence/operator_connector_upload_1_2_1.md`.

## Production regression: visible CSS on articles archive

**Root cause:** `scripts/fresco_articles_presentation_apply.php` wrote `<style>` and grid HTML into category `97` description. WordPress did not execute the styles; CSS appeared as plain text in `archive-description`.

**Fix:**
1. `scripts/fresco_articles_archive_css_cleanup.php apply` — REST cleanup of category description (intro + gidul link only).
2. `acb-site-connector/includes/class-fresco-articles-presentation.php` — scoped `wp_head` CSS for grid, H1 title, menu highlight; `loop_end` gidul page card.
3. Deprecated CSS-in-description path in `fresco_articles_presentation_apply.php`.
4. Built `build/acb-site-connector-live-replacement-1.2.1.zip` for operator upload.

## Prior slices

Nav fix, post `10940` publish, menu dropdown — see earlier sections in git history.
