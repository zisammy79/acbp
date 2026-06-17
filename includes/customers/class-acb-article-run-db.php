<?php
/**
 * Article run and delivery schema.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Article_Run_DB {

    const TABLE_RUNS      = 'acb_article_runs';
    const TABLE_DELIVERY  = 'acb_article_delivery';
    const TABLE_MEMBERS   = 'acb_client_members';
    const TABLE_KNOWLEDGE = 'acb_customer_knowledge';

    const DB_VERSION        = '2.0';
    const OPTION_DB_VERSION = 'acb_article_runs_db_version';

    public static function create_tables(): void {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();
        $runs_table      = $wpdb->prefix . self::TABLE_RUNS;
        $delivery_table  = $wpdb->prefix . self::TABLE_DELIVERY;
        $members_table   = $wpdb->prefix . self::TABLE_MEMBERS;
        $knowledge_table = $wpdb->prefix . self::TABLE_KNOWLEDGE;

        $sql_runs = "CREATE TABLE {$runs_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  roadmap_slot VARCHAR(20) NOT NULL,
  article_number TINYINT UNSIGNED DEFAULT NULL,
  brief_checksum VARCHAR(64) NOT NULL,
  title VARCHAR(500) NOT NULL,
  slug VARCHAR(200) DEFAULT NULL,
  pipeline_status VARCHAR(40) NOT NULL DEFAULT 'brief',
  workflow_status VARCHAR(30) NOT NULL DEFAULT 'running',
  content_hash VARCHAR(64) DEFAULT NULL,
  revision_hash VARCHAR(64) DEFAULT NULL,
  approval_state VARCHAR(20) NOT NULL DEFAULT 'pending',
  publication_auth_hash VARCHAR(64) DEFAULT NULL,
  publication_auth_expires DATETIME DEFAULT NULL,
  connector_post_id BIGINT UNSIGNED DEFAULT NULL,
  readback_hash VARCHAR(64) DEFAULT NULL,
  artifacts_json LONGTEXT DEFAULT NULL,
  quality_report_json LONGTEXT DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY customer_slot (customer_id, roadmap_slot)
) {$charset_collate};";

        $sql_delivery = "CREATE TABLE {$delivery_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  `year_month` CHAR(7) NOT NULL,
  article_run_id BIGINT UNSIGNED DEFAULT NULL,
  delivery_type VARCHAR(30) NOT NULL DEFAULT 'article',
  status VARCHAR(20) NOT NULL DEFAULT 'proposed',
  counted TINYINT(1) NOT NULL DEFAULT 0,
  notes TEXT DEFAULT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY customer_month (customer_id, `year_month`)
) {$charset_collate};";

        $sql_members = "CREATE TABLE {$members_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  role_slug VARCHAR(40) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_customer (user_id, customer_id)
) {$charset_collate};";

        $sql_knowledge = "CREATE TABLE {$knowledge_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  category VARCHAR(50) NOT NULL DEFAULT 'general',
  item_key VARCHAR(120) NOT NULL,
  value_json LONGTEXT NOT NULL,
  updated_by BIGINT UNSIGNED DEFAULT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY customer_item (customer_id, category, item_key)
) {$charset_collate};";

        dbDelta( $sql_runs );
        dbDelta( $sql_delivery );
        dbDelta( $sql_members );
        dbDelta( $sql_knowledge );
    }

    public static function get_table_version(): string {
        return (string) get_option( self::OPTION_DB_VERSION, '' );
    }

    public static function update_table_version(): void {
        update_option( self::OPTION_DB_VERSION, self::DB_VERSION );
    }
}
