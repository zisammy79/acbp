# Operator: Deploy ACB Site Connector v1.2.1 (articles archive grid CSS)

SSH to `fresco.cafe` is unreachable. Upload via WP Admin.

## Artifact

- ZIP: `build/acb-site-connector-live-replacement-1.2.1.zip`
- SHA-256: `f7b589dc22adc7a2f7263ab6afd4d2c4133e719e9ed3d7c3ac83acddf0f44524`
- Target basename: `acb-site-connector-1.1.0/acb-site-connector.php` (active row)
- Adds: `includes/class-fresco-articles-presentation.php` (`wp_head` scoped CSS, archive title, gidul loop card)

## Steps

1. Backup `/var/www/html/wp-content/plugins/acb-site-connector-1.1.0/`
2. WP Admin → Plugins → upload/replace active **ACB Site Connector** (`acb-site-connector-1.1.0`)
3. Verify: `curl -sS -o /dev/null -w "%{http_code}\n" https://fresco.cafe/wp-json/acb-connector/v1/status` → `401`
4. Public archive: no raw CSS text; `<style id="acb-fresco-articles-archive">` in `<head>`; `.page-content` grid with post(s)
5. Purge Elementor/site cache

## Rollback

Restore backup directory or prior connector ZIP.
