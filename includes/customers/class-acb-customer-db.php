<?php
/**
 * Customer DB schema utilities.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_DB {

    const TABLE_CUSTOMERS   = 'acb_customers';
    const TABLE_USAGE_LOG   = 'acb_usage_log';
    const TABLE_SCANS       = 'acb_customer_scans';
    const TABLE_SUGGESTIONS = 'acb_customer_suggestions';

    const DB_VERSION = '1.1';
    const OPTION_DB_VERSION = 'acb_customers_db_version';

    /**
     * Create or upgrade customer tables.
     */
    public static function create_tables(): void {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $customers_table = $wpdb->prefix . self::TABLE_CUSTOMERS;
        $usage_table     = $wpdb->prefix . self::TABLE_USAGE_LOG;
        $scans_table     = $wpdb->prefix . self::TABLE_SCANS;
        $suggestions_table = $wpdb->prefix . self::TABLE_SUGGESTIONS;

        $sql_customers = "CREATE TABLE {$customers_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  site_url VARCHAR(500) DEFAULT NULL,
  api_key_hash VARCHAR(64) DEFAULT NULL,
  pairing_token_hash VARCHAR(64) DEFAULT NULL,
  pairing_token_expires DATETIME DEFAULT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  monthly_limit INT UNSIGNED DEFAULT NULL,
  connector_version VARCHAR(20) DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY  (id)
) {$charset_collate};";

        $sql_usage = "CREATE TABLE {$usage_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  `year_month` CHAR(7) NOT NULL,
  articles_generated INT UNSIGNED NOT NULL DEFAULT 0,
  last_updated DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY customer_month (customer_id, `year_month`)
) {$charset_collate};";

        $sql_scans = "CREATE TABLE {$scans_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  scanned_at DATETIME NOT NULL,
  post_count INT UNSIGNED DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  scan_payload LONGTEXT DEFAULT NULL,
  PRIMARY KEY  (id)
) {$charset_collate};";

        $sql_suggestions = "CREATE TABLE {$suggestions_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  scan_id BIGINT UNSIGNED DEFAULT NULL,
  title VARCHAR(255) NOT NULL,
  summary TEXT DEFAULT NULL,
  source_payload LONGTEXT DEFAULT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'suggested',
  connector_post_id BIGINT UNSIGNED DEFAULT NULL,
  connector_edit_url VARCHAR(500) DEFAULT NULL,
  connector_published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY  (id)
) {$charset_collate};";

        dbDelta( $sql_customers );
        dbDelta( $sql_usage );
        dbDelta( $sql_scans );
        dbDelta( $sql_suggestions );
    }

    /**
     * Get current DB version.
     */
    public static function get_table_version(): string {
        return (string) get_option( self::OPTION_DB_VERSION, '' );
    }

    /**
     * Update stored DB version.
     */
    public static function update_table_version(): void {
        update_option( self::OPTION_DB_VERSION, self::DB_VERSION );
    }
}
