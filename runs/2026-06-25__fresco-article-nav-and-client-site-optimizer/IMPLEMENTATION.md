# IMPLEMENTATION

## Production regression: visible CSS on articles archive

**Root cause:** `scripts/fresco_articles_presentation_apply.php` wrote `<style>` and grid HTML into category `97` description. WordPress did not execute the styles; CSS appeared as plain text in `archive-description`.

**Fix:**
1. `scripts/fresco_articles_archive_css_cleanup.php apply` — REST cleanup of category description (intro + gidul link only).
2. `acb-site-connector/includes/class-fresco-articles-presentation.php` — scoped `wp_head` CSS for grid, H1 title, menu highlight; `loop_end` gidul page card.
3. Deprecated CSS-in-description path in `fresco_articles_presentation_apply.php`.
4. Built `build/acb-site-connector-live-replacement-1.2.1.zip` for operator upload (`evidence/operator_connector_upload_1_2_1.md`).

**Live REST executed:**
```text
POST /wp/v2/categories/97
{"description":"<p>מאמרים של Fresco — ...</p><p>...<a href=\"...9987...\">גידול וקטיף קפה</a>.</p>"}
```

**Not changed:** post `10940` body, page `9987`, menu `10362`, post `10939`.

## Prior slices

Nav fix, post `10940` publish, menu dropdown — see earlier sections in git history.
