<?php
/**
 * AEO - humans.txt Generator
 *
 * Generates and serves humans.txt for site credits and team info.
 *
 * @package    Autonomous_Content_Bot
 * @subpackage Autonomous_Content_Bot/includes/aeo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_AEO_HUMANS_TXT
 *
 * Handles humans.txt generation, storage, and serving.
 */
class ACB_AEO_HUMANS_TXT {

    /**
     * Singleton instance.
     *
     * @var ACB_AEO_HUMANS_TXT|null
     */
    protected static $_instance = null;

    /**
     * Option key for storing humans.txt content.
     *
     * @var string
     */
    const OPTION_KEY = 'acb_humans_txt_content';

    /**
     * Get singleton instance.
     *
     * @return ACB_AEO_HUMANS_TXT
     */
    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        add_action( 'template_redirect', array( $this, 'serve_virtual_humans_txt' ), 1 );
        add_action( 'init', array( $this, 'add_rewrite_rules' ) );
        add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
    }

    /**
     * Add rewrite rules for virtual humans.txt.
     */
    public function add_rewrite_rules() {
        add_rewrite_rule( '^humans\.txt$', 'index.php?acb_humans_txt=1', 'top' );
    }

    /**
     * Add query vars.
     *
     * @param array $vars Query vars.
     * @return array
     */
    public function add_query_vars( $vars ) {
        $vars[] = 'acb_humans_txt';
        return $vars;
    }

    /**
     * Serve virtual humans.txt content.
     */
    public function serve_virtual_humans_txt() {
        $is_humans_request = get_query_var( 'acb_humans_txt' ) ||
                            ( isset( $_SERVER['REQUEST_URI'] ) && preg_match( '#/humans\.txt$#i', $_SERVER['REQUEST_URI'] ) );

        if ( ! $is_humans_request ) {
            return;
        }

        // Check if physical file exists
        $physical_path = $this->get_physical_path();
        if ( file_exists( $physical_path ) ) {
            return;
        }

        // Serve virtual content
        $content = $this->get_content();

        if ( empty( $content ) ) {
            $content = $this->generate_content();
        }

        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'X-Robots-Tag: noindex' );
        header( 'Cache-Control: public, max-age=86400' );
        echo $content;
        exit;
    }

    /**
     * Get the physical file path for humans.txt.
     *
     * @return string
     */
    public function get_physical_path(): string {
        return trailingslashit( get_home_path() ) . 'humans.txt';
    }

    /**
     * Check if physical humans.txt file exists.
     *
     * @return bool
     */
    public function physical_file_exists(): bool {
        return file_exists( $this->get_physical_path() );
    }

    /**
     * Check if we can write to the root directory.
     *
     * @return bool
     */
    public function can_write_to_root(): bool {
        $root_path = get_home_path();
        return is_writable( $root_path );
    }

    /**
     * Get stored humans.txt content.
     *
     * @return string
     */
    public function get_content(): string {
        return get_option( self::OPTION_KEY, '' );
    }

    /**
     * Save humans.txt content to option.
     *
     * @param string $content Content to save.
     * @return bool
     */
    public function save_content( string $content ): bool {
        return update_option( self::OPTION_KEY, $content );
    }

    /**
     * Save humans.txt to physical file.
     *
     * @param string $content Content to save.
     * @return bool|WP_Error True on success, WP_Error on failure.
     */
    public function save_to_file( string $content ) {
        $path = $this->get_physical_path();

        if ( ! $this->can_write_to_root() ) {
            return new WP_Error( 'not_writable', __( 'Root directory is not writable.', 'autonomous-content-bot' ) );
        }

        global $wp_filesystem;
        if ( empty( $wp_filesystem ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        if ( ! $wp_filesystem ) {
            $result = @file_put_contents( $path, $content );
            return $result !== false;
        }

        return $wp_filesystem->put_contents( $path, $content, FS_CHMOD_FILE );
    }

    /**
     * Delete physical humans.txt file.
     *
     * @return bool
     */
    public function delete_file(): bool {
        $path = $this->get_physical_path();
        if ( file_exists( $path ) ) {
            return @unlink( $path );
        }
        return true;
    }

    /**
     * Generate humans.txt content from site/user data.
     *
     * @return string
     */
    public function generate_content(): string {
        $lines = array();
        $aeo_options = get_option( 'acb_aeo_settings', array() );
        $org_details = $aeo_options['organization_details'] ?? array();
        $site_name = $org_details['name'] ?? get_bloginfo( 'name' );

        // Header
        $lines[] = '/* TEAM */';
        $lines[] = '';

        // Get authors who have published posts
        $authors = $this->get_site_authors();

        if ( ! empty( $authors ) ) {
            foreach ( $authors as $author ) {
                $lines[] = $this->format_author_entry( $author );
                $lines[] = '';
            }
        } else {
            // Fallback to site admin
            $admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
            if ( ! empty( $admin ) ) {
                $lines[] = $this->format_author_entry( $admin[0] );
                $lines[] = '';
            }
        }

        // Site section
        $lines[] = '/* SITE */';
        $lines[] = '';
        $lines[] = 'Name: ' . $site_name;
        $lines[] = 'URL: ' . home_url( '/' );

        if ( ! empty( $org_details['description'] ) ) {
            $lines[] = 'Description: ' . $this->truncate_text( $org_details['description'], 150 );
        }

        // Standards
        $lines[] = 'Standards: HTML5, CSS3, JavaScript, PHP';
        $lines[] = 'Platform: WordPress ' . get_bloginfo( 'version' );
        $lines[] = 'Language: ' . get_bloginfo( 'language' );

        // Components/plugins
        $lines[] = 'Components: Autonomous Content Bot (ACB)';

        $lines[] = '';

        // Thanks section
        $lines[] = '/* THANKS */';
        $lines[] = '';
        $lines[] = 'WordPress - https://wordpress.org';
        $lines[] = 'Autonomous Content Bot - https://autonomouscontentbot.com';

        $lines[] = '';
        $lines[] = '/* Generated: ' . current_time( 'Y-m-d' ) . ' */';

        return implode( "\n", $lines );
    }

    /**
     * Get authors who have published content.
     *
     * @return array Array of WP_User objects.
     */
    private function get_site_authors(): array {
        $aeo_options = get_option( 'acb_aeo_settings', array() );
        $include_in_humans = $aeo_options['humans_txt_authors'] ?? array();

        // If specific authors selected, use those
        if ( ! empty( $include_in_humans ) ) {
            $users = get_users( array(
                'include' => array_map( 'absint', $include_in_humans ),
                'orderby' => 'display_name',
            ) );
            return $users;
        }

        // Default: get users who have published posts
        $args = array(
            'has_published_posts' => array( 'post', 'page' ),
            'orderby'             => 'post_count',
            'order'               => 'DESC',
            'number'              => 10, // Limit to 10 authors
        );

        return get_users( $args );
    }

    /**
     * Format a single author entry for humans.txt.
     *
     * @param WP_User $user User object.
     * @return string Formatted entry.
     */
    private function format_author_entry( WP_User $user ): string {
        $lines = array();

        // Name
        $lines[] = 'Name: ' . $user->display_name;

        // Role/Title
        $job_title = get_user_meta( $user->ID, 'acb_job_title', true );
        if ( empty( $job_title ) ) {
            $job_title = get_user_meta( $user->ID, 'job_title', true );
        }
        if ( empty( $job_title ) ) {
            // Use WordPress role
            $roles = array_map( 'ucfirst', $user->roles );
            $job_title = implode( ', ', $roles );
        }
        if ( ! empty( $job_title ) ) {
            $lines[] = 'Role: ' . $job_title;
        }

        // Location (optional meta)
        $location = get_user_meta( $user->ID, 'acb_location', true );
        if ( empty( $location ) ) {
            $location = get_user_meta( $user->ID, 'location', true );
        }
        if ( ! empty( $location ) ) {
            $lines[] = 'Location: ' . $location;
        }

        // Website
        if ( ! empty( $user->user_url ) ) {
            $lines[] = 'Site: ' . $user->user_url;
        }

        // Social links
        $social_meta = array(
            'Twitter'  => array( 'twitter', 'acb_twitter' ),
            'LinkedIn' => array( 'linkedin', 'acb_linkedin' ),
            'GitHub'   => array( 'github', 'acb_github' ),
        );

        foreach ( $social_meta as $platform => $keys ) {
            foreach ( $keys as $key ) {
                $value = get_user_meta( $user->ID, $key, true );
                if ( ! empty( $value ) ) {
                    // Format handle or URL
                    if ( strpos( $value, 'http' ) === 0 ) {
                        $lines[] = $platform . ': ' . $value;
                    } else {
                        $lines[] = $platform . ': @' . ltrim( $value, '@' );
                    }
                    break;
                }
            }
        }

        return implode( "\n", $lines );
    }

    /**
     * Truncate text to specified length.
     *
     * @param string $text   Text to truncate.
     * @param int    $length Max length.
     * @return string
     */
    private function truncate_text( string $text, int $length ): string {
        $text = wp_strip_all_tags( $text );
        $text = preg_replace( '/\s+/', ' ', $text );
        if ( strlen( $text ) <= $length ) {
            return trim( $text );
        }
        $text = substr( $text, 0, $length );
        $last_space = strrpos( $text, ' ' );
        if ( $last_space !== false ) {
            $text = substr( $text, 0, $last_space );
        }
        return trim( $text ) . '...';
    }

    /**
     * Get the URL where humans.txt is served.
     *
     * @return string
     */
    public function get_humans_txt_url(): string {
        return home_url( '/humans.txt' );
    }

    /**
     * Get serving status.
     *
     * @return array Status info with 'type' and 'message'.
     */
    public function get_status(): array {
        if ( $this->physical_file_exists() ) {
            return array(
                'type'    => 'file',
                'status'  => 'good',
                'message' => __( 'Physical humans.txt file exists.', 'autonomous-content-bot' ),
            );
        }

        $content = $this->get_content();
        if ( ! empty( $content ) ) {
            return array(
                'type'    => 'virtual',
                'status'  => 'good',
                'message' => __( 'Using virtual endpoint.', 'autonomous-content-bot' ),
            );
        }

        return array(
            'type'    => 'none',
            'status'  => 'warn',
            'message' => __( 'No humans.txt content generated yet.', 'autonomous-content-bot' ),
        );
    }

    /**
     * Flush rewrite rules.
     */
    public static function flush_rewrite_rules() {
        $instance = self::instance();
        $instance->add_rewrite_rules();
        flush_rewrite_rules();
    }
}
