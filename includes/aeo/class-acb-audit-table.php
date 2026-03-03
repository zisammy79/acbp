<?php
/**
 * ACB Audit Table utility.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Audit_Table {

    const TABLE_NAME   = 'acb_aeo_audits';
    const DB_VERSION   = '1.0';

    public static function create_table(): void {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table = $wpdb->prefix . self::TABLE_NAME;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  post_id         BIGINT UNSIGNED NOT NULL,
  aeo_score       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  target_keyword  VARCHAR(255) NOT NULL DEFAULT '',
  schema_present  TINYINT(1) NOT NULL DEFAULT 0,
  keyword_in_headings TINYINT(1) NOT NULL DEFAULT 0,
  keyword_in_intro TINYINT(1) NOT NULL DEFAULT 0,
  ae_format_score SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  last_scanned    DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
  raw_data        LONGTEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY post_keyword (post_id, target_keyword(191)),
  KEY idx_aeo_score (aeo_score),
  KEY idx_last_scanned (last_scanned)
) {$charset_collate};";

        dbDelta( $sql );
    }

    public static function upsert( int $post_id, string $keyword, array $data ): void {
        global $wpdb;

        $table = $wpdb->prefix . self::TABLE_NAME;
        $row = array_merge(
            array(
                'post_id'        => $post_id,
                'target_keyword' => $keyword,
            ),
            $data
        );

        $wpdb->query(
            $wpdb->prepare(
                "INSERT INTO {$table}
                (post_id, target_keyword, aeo_score, schema_present, keyword_in_headings, keyword_in_intro, ae_format_score, last_scanned, raw_data)
                VALUES (%d, %s, %d, %d, %d, %d, %d, %s, %s)
                ON DUPLICATE KEY UPDATE
                aeo_score = VALUES(aeo_score),
                schema_present = VALUES(schema_present),
                keyword_in_headings = VALUES(keyword_in_headings),
                keyword_in_intro = VALUES(keyword_in_intro),
                ae_format_score = VALUES(ae_format_score),
                last_scanned = VALUES(last_scanned),
                raw_data = VALUES(raw_data)",
                $row['post_id'],
                $row['target_keyword'],
                (int) ( $row['aeo_score'] ?? 0 ),
                (int) ( $row['schema_present'] ?? 0 ),
                (int) ( $row['keyword_in_headings'] ?? 0 ),
                (int) ( $row['keyword_in_intro'] ?? 0 ),
                (int) ( $row['ae_format_score'] ?? 0 ),
                $row['last_scanned'] ?? current_time( 'mysql' ),
                $row['raw_data'] ?? null
            )
        );
    }

    public static function get_by_post( int $post_id ): array {
        global $wpdb;

        $table = $wpdb->prefix . self::TABLE_NAME;
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE post_id = %d",
                $post_id
            ),
            ARRAY_A
        );
    }

    public static function get_by_keyword( string $keyword ): array {
        global $wpdb;

        $table = $wpdb->prefix . self::TABLE_NAME;
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE target_keyword = %s",
                $keyword
            ),
            ARRAY_A
        );
    }

    public static function delete_by_post( int $post_id ): void {
        global $wpdb;

        $table = $wpdb->prefix . self::TABLE_NAME;
        $wpdb->delete( $table, array( 'post_id' => $post_id ), array( '%d' ) );
    }

    public static function get_low_score_posts( int $threshold = 60, int $limit = 50 ): array {
        global $wpdb;

        $table = $wpdb->prefix . self::TABLE_NAME;
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT post_id, aeo_score FROM {$table}
                 WHERE aeo_score < %d AND target_keyword = ''
                 ORDER BY aeo_score ASC LIMIT %d",
                $threshold,
                $limit
            ),
            ARRAY_A
        );
    }

    public static function table_exists(): bool {
        global $wpdb;

        $table = $wpdb->prefix . self::TABLE_NAME;
        $found = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table ) );
        return $found === $table;
    }
}
