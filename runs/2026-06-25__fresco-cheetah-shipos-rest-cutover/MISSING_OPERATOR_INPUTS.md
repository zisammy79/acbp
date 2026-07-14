# MISSING_OPERATOR_INPUTS

**Status:** `BLOCKED_NEEDS_OPERATOR_INPUTS`

## Current blocked status

This cutover cannot proceed past preflight until the items below are resolved. Blocked state: **BLOCKED_NEEDS_OPERATOR_INPUTS**.

## Environment file missing

Copy the committed template to a local gitignored file:

```bash
cp .env.production.example .env.production
chmod 600 .env.production
```

## Missing values

### Missing: `WP_ADMIN_USER`

**Why needed:** WordPress admin REST authentication when WP-CLI/SSH is unavailable.

Please insert the value into:

`.env.production`

Line:

```text
WP_ADMIN_USER=<wordpress admin username>
```

Do not paste secret values into Cursor chat, markdown reports, Git commits, screenshots, or terminal output.
Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`).

### Missing: `WP_APP_PASSWORD`

**Why needed:** Application Password for WordPress admin REST write path.

Please insert the value into:

`.env.production`

Line:

```text
WP_APP_PASSWORD=<application password>
```

Do not paste secret values into Cursor chat, markdown reports, Git commits, screenshots, or terminal output.
Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`).

### Missing: `SHIPOS_LICENSE_KEY`

**Why needed:** ShipOS plugin license activation before carrier configuration.

Please insert the value into:

`.env.production`

Line:

```text
SHIPOS_LICENSE_KEY=<paste value here>
```

Do not paste secret values into Cursor chat, markdown reports, Git commits, screenshots, or terminal output.
Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`).

### Missing: `CHEETAH_CUSTOMER_NUMBER`

**Why needed:** Cheetah carrier customer number in ShipOS connected shipping company setup.

Please insert the value into:

`.env.production`

Line:

```text
CHEETAH_CUSTOMER_NUMBER=<paste value here>
```

Do not paste secret values into Cursor chat, markdown reports, Git commits, screenshots, or terminal output.
Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`).

### Missing: `CHEETAH_TOKEN`

**Why needed:** Cheetah API token — mandatory for Cheetah carrier connection.

Please insert the value into:

`.env.production`

Line:

```text
CHEETAH_TOKEN=<paste value here>
```

Do not paste secret values into Cursor chat, markdown reports, Git commits, screenshots, or terminal output.
Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`).

### Missing: `MANUAL_BACKUP_CONFIRMED`

**Why needed:** Confirms a full site backup exists before any production write.

Please insert the value into:

`.env.production`

Line:

```text
MANUAL_BACKUP_CONFIRMED=true
```

Do not paste secret values into Cursor chat, markdown reports, Git commits, screenshots, or terminal output.
Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`).

### Missing: `WRITE_APPROVED`

**Why needed:** Master gate for any production WordPress write.

Please insert the value into:

`.env.production`

Line:

```text
WRITE_APPROVED=true
```

Do not paste secret values into Cursor chat, markdown reports, Git commits, screenshots, or terminal output.
Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`).

### Missing: `INSTALL_PLUGIN_APPROVED`

**Why needed:** Allows ShipOS plugin install/activate via REST or wp-admin.

Please insert the value into:

`.env.production`

Line:

```text
INSTALL_PLUGIN_APPROVED=true
```

Do not paste secret values into Cursor chat, markdown reports, Git commits, screenshots, or terminal output.
Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`).

### Missing: `CONFIGURE_PLUGIN_APPROVED`

**Why needed:** Allows ShipOS license and Cheetah carrier configuration.

Please insert the value into:

`.env.production`

Line:

```text
CONFIGURE_PLUGIN_APPROVED=true
```

Do not paste secret values into Cursor chat, markdown reports, Git commits, screenshots, or terminal output.
Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`).

## Copy/paste-safe `.env.production` template

Fill real values only in your local gitignored `.env.production` — not in reports or chat.

```env
PROD_SITE_URL=https://fresco.cafe

# WordPress admin REST credentials
# Required only if WP-CLI/SSH is unavailable and REST write path is used.
WP_ADMIN_USER=
WP_APP_PASSWORD=

# ShipOS / carrier configuration
SHIPOS_LICENSE_KEY=
CHEETAH_CUSTOMER_NUMBER=
CHEETAH_TOKEN=

# Optional; required only if ShipOS pickup map/list uses Google Maps.
GOOGLE_MAPS_API_KEY=

# Approval gates. Keep false unless explicitly approved.
MANUAL_BACKUP_CONFIRMED=false
WRITE_APPROVED=false
INSTALL_PLUGIN_APPROVED=false
CONFIGURE_PLUGIN_APPROVED=false
UPDATE_PLUGIN_APPROVED=false
DEACTIVATE_PLUGIN_APPROVED=false
DELETE_PLUGIN_APPROVED=false
SHIPOS_LIVE_TEST_APPROVED=false
```

## Next command after filling values

```bash
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py check-inputs \
  --site fresco \
  --run-dir runs/2026-06-25__fresco-cheetah-shipos-rest-cutover \
  --env-file .env.production
```

Expected when ready: stdout prints `INPUT_CHECK_PASS` only.

## Safety reminder

Do not paste secret values into Cursor chat, markdown reports, Git commits, screenshots, or terminal output.
Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`).

## Policy

If credentials or approvals are missing, fill `.env.production` locally. The system will not request secret values in reports, chat, or git.
