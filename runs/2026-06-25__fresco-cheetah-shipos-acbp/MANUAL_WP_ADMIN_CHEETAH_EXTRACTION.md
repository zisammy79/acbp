# MANUAL_WP_ADMIN_CHEETAH_EXTRACTION

**Production:** https://fresco.cafe  
**Do not change settings — read only**

1. Log into production wp-admin (WPS Hide Login URL).
2. Open WooCommerce → Settings or the Cheetah/Chita plugin settings page.
3. Look for:
   - מספר לקוח / customer number
   - token / API token / מפתח API
   - sender details (name, phone, address)
   - pickup settings
   - Google Maps key
4. If token is visible, copy to `.env.production` as `CHEETAH_TOKEN=` (gitignored).
5. If token is masked:
   - Open DevTools → Network
   - Save settings **without changing values**
   - Inspect request payload for real token vs masked placeholder
6. If only masked token in payload → status `TOKEN_NOT_RECOVERABLE_FROM_ADMIN_UI` → request fresh token from provider.
7. Copy customer number to `CHEETAH_CUSTOMER_NUMBER=`.
8. Do **not** modify any settings during extraction.

Store file: `.env.production` or `.secrets/fresco-shipos.env` with `chmod 600`.
