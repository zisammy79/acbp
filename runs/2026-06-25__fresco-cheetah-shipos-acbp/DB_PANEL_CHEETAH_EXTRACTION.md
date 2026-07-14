# DB_PANEL_CHEETAH_EXTRACTION

**Read-only SQL — do not UPDATE/DELETE**

## 1. Identify table prefix

If not `wp_`, check `wp-config.php` for `$table_prefix`.

## 2. Options query

```sql
SELECT option_name, option_value
FROM wp_options
WHERE option_name LIKE '%cheetah%'
   OR option_name LIKE '%chita%'
   OR option_name LIKE '%datalogics%'
   OR option_name LIKE '%buzz%'
   OR option_name LIKE '%rgb%'
   OR option_name LIKE '%delivery%'
   OR option_name LIKE '%shipping%';
```

Export matching rows securely. Do not paste raw values into markdown.

## 3. Order meta keys (inventory)

```sql
SELECT meta_key, COUNT(*) AS c
FROM wp_postmeta
WHERE meta_key REGEXP 'cheetah|chita|shipment|tracking|delivery|pickup'
GROUP BY meta_key
ORDER BY c DESC;
```

## 4. Decode locally

```bash
php tools/acbp_wp_site_ops/decode_wp_option.php --redact exported-option-value.txt
```

## 5. Store secrets

Copy redacted-verified values to `.env.production` only.

Expected Cheetah keys (from local schema review):

- `rgbc_cheetah_setting_customer_number`
- `rgbc_cheetah_setting_customer_token`
- `rgbc_cheetah_setting_google_map_key`
- `rgbc_cheetah_setting_license_number`

## Policy

- No manual edits to serialized `option_value` in DB
- No commits of exports
