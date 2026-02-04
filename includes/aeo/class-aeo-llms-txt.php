<?php
/**
 * AEO - llms.txt Generator
 *
 * Generates and serves llms.txt for AI/LLM crawlers.
 *
 * @package    Autonomous_Content_Bot
 * @subpackage Autonomous_Content_Bot/includes/aeo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_AEO_LLMS_TXT
 *
 * Handles llms.txt generation, storage, and serving.
 */
class ACB_AEO_LLMS_TXT {

    /**
     * Singleton instance.
     *
     * @var ACB_AEO_LLMS_TXT|null
     */
    protected static $_instance = null;

    /**
     * Option key for storing llms.txt content.
     *
     * @var string
     */
    const OPTION_KEY = 'acb_llms_txt_content';

    /**
     * Get singleton instance.
     *
     * @return ACB_AEO_LLMS_TXT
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
        // Serve virtual llms.txt if physical file doesn't exist
        add_action( 'template_redirect', array( $this, 'serve_virtual_llms_txt' ), 1 );
        add_action( 'init', array( $this, 'add_rewrite_rules' ) );
        add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
    }

    /**
     * Add rewrite rules for virtual llms.txt.
     */
    public function add_rewrite_rules() {
        add_rewrite_rule( '^llms\.txt$', 'index.php?acb_llms_txt=1', 'top' );
    }

    /**
     * Add query vars.
     *
     * @param array $vars Query vars.
     * @return array
     */
    public function add_query_vars( $vars ) {
        $vars[] = 'acb_llms_txt';
        return $vars;
    }

    /**
     * Serve virtual llms.txt content.
     */
    public function serve_virtual_llms_txt() {
        // Check if this is a request for llms.txt
        $is_llms_request = get_query_var( 'acb_llms_txt' ) ||
                          ( isset( $_SERVER['REQUEST_URI'] ) && preg_match( '#/llms\.txt$#i', $_SERVER['REQUEST_URI'] ) );

        if ( ! $is_llms_request ) {
            return;
        }

        // Check if physical file exists - let server handle it
        $physical_path = $this->get_physical_path();
        if ( file_exists( $physical_path ) ) {
            return; // Let the server serve the physical file
        }

        // Serve virtual content
        $content = $this->get_content();

        if ( empty( $content ) ) {
            // Generate default content if none exists
            $content = $this->generate_content();
        }

        // Set headers and output
        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'X-Robots-Tag: noindex' );
        header( 'Cache-Control: public, max-age=86400' ); // Cache for 1 day
        echo $content;
        exit;
    }

    /**
     * Get the physical file path for llms.txt.
     *
     * @return string
     */
    public function get_physical_path(): string {
        return trailingslashit( get_home_path() ) . 'llms.txt';
    }

    /**
     * Check if physical llms.txt file exists.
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
     * Get stored llms.txt content.
     *
     * @return string
     */
    public function get_content(): string {
        return get_option( self::OPTION_KEY, '' );
    }

    /**
     * Save llms.txt content to option.
     *
     * @param string $content Content to save.
     * @return bool
     */
    public function save_content( string $content ): bool {
        return update_option( self::OPTION_KEY, $content );
    }

    /**
     * Save llms.txt to physical file.
     *
     * @param string $content Content to save.
     * @return bool|WP_Error True on success, WP_Error on failure.
     */
    public function save_to_file( string $content ) {
        $path = $this->get_physical_path();

        if ( ! $this->can_write_to_root() ) {
            return new WP_Error( 'not_writable', __( 'Root directory is not writable. Using virtual endpoint instead.', 'autonomous-content-bot' ) );
        }

        // Use WP_Filesystem for safety
        global $wp_filesystem;
        if ( empty( $wp_filesystem ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        if ( ! $wp_filesystem ) {
            // Fallback to direct file write
            $result = @file_put_contents( $path, $content );
            return $result !== false;
        }

        return $wp_filesystem->put_contents( $path, $content, FS_CHMOD_FILE );
    }

    /**
     * Delete physical llms.txt file.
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
     * Generate llms.txt content from site data.
     *
     * @return string
     */
    public function generate_content(): string {
        $lines = array();
        $site_name = get_bloginfo( 'name' );
        $site_url = home_url( '/' );
        $aeo_options = get_option( 'acb_aeo_settings', array() );
        $org_details = $aeo_options['organization_details'] ?? array();

        // Header
        $lines[] = '# ' . $site_name . ' - llms.txt';
        $lines[] = '# This file helps AI systems understand our website.';
        $lines[] = '# Generated by Autonomous Content Bot (ACB)';
        $lines[] = '# Last updated: ' . current_time( 'Y-m-d H:i:s' );
        $lines[] = '';

        // Organization info
        $lines[] = '## About Us';
        if ( ! empty( $org_details['description'] ) ) {
            $lines[] = '> ' . $org_details['description'];
            $lines[] = '';
        }

        // About/LLM page (Truth Pack)
        $about_page_id = absint( $aeo_options['about_page_id'] ?? 0 );
        if ( $about_page_id && 'publish' === get_post_status( $about_page_id ) ) {
            $lines[] = '- About Us: ' . get_permalink( $about_page_id );
        }

        // Homepage
        $lines[] = '- Homepage: ' . $site_url;

        // Contact info
        if ( ! empty( $org_details['email'] ) ) {
            $lines[] = '- Contact: ' . $org_details['email'];
        }
        if ( ! empty( $org_details['phone'] ) ) {
            $lines[] = '- Phone: ' . $org_details['phone'];
        }

        $lines[] = '';

        // Key Pages Section
        $lines[] = '## Key Pages';

        // Cornerstone pages
        $cornerstone_ids = $aeo_options['cornerstone_pages'] ?? array();
        if ( ! empty( $cornerstone_ids ) ) {
            foreach ( $cornerstone_ids as $page_id ) {
                $page_id = absint( $page_id );
                if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
                    $lines[] = '- ' . get_the_title( $page_id ) . ': ' . get_permalink( $page_id );
                }
            }
        }

        // Auto-detect common policy pages
        $policy_pages = $this->find_policy_pages();
        foreach ( $policy_pages as $policy ) {
            $lines[] = '- ' . $policy['title'] . ': ' . $policy['url'];
        }

        $lines[] = '';

        // Services/Products section
        $services = $this->find_service_pages();
        if ( ! empty( $services ) ) {
            $lines[] = '## Services & Products';
            foreach ( $services as $service ) {
                $lines[] = '- ' . $service['title'] . ': ' . $service['url'];
            }
            $lines[] = '';
        }

        // FAQ section
        $faq_sets = $aeo_options['faq_sets'] ?? array();
        if ( ! empty( $faq_sets ) ) {
            $lines[] = '## Frequently Asked Questions';
            foreach ( $faq_sets as $set ) {
                if ( ! empty( $set['items'] ) ) {
                    foreach ( array_slice( $set['items'], 0, 5 ) as $item ) {
                        $lines[] = '- Q: ' . $item['question'];
                        $lines[] = '  A: ' . $this->truncate_text( $item['answer'], 200 );
                    }
                }
                break; // Only use first FAQ set
            }
            $lines[] = '';
        }

        // Top content/guides
        $top_posts = $this->find_top_posts();
        if ( ! empty( $top_posts ) ) {
            $lines[] = '## Popular Guides & Articles';
            foreach ( $top_posts as $post ) {
                $lines[] = '- ' . $post['title'] . ': ' . $post['url'];
            }
            $lines[] = '';
        }

        // Social profiles
        $social_urls = array_filter( array(
            $org_details['facebook'] ?? '',
            $org_details['twitter'] ?? '',
            $org_details['linkedin'] ?? '',
            $org_details['instagram'] ?? '',
            $org_details['youtube'] ?? '',
        ) );
        if ( ! empty( $social_urls ) ) {
            $lines[] = '## Social Media';
            foreach ( $social_urls as $url ) {
                $lines[] = '- ' . $url;
            }
            $lines[] = '';
        }

        // Service areas
        if ( ! empty( $org_details['service_areas'] ) ) {
            $lines[] = '## Service Areas';
            $lines[] = $org_details['service_areas'];
            $lines[] = '';
        }

        // Footer
        $lines[] = '---';
        $lines[] = '# For more information, visit: ' . $site_url;
        $lines[] = '# This file follows the llms.txt specification.';

        return implode( "\n", $lines );
    }

    /**
     * Find policy pages (privacy, terms, etc.).
     *
     * @return array
     */
    private function find_policy_pages(): array {
        $pages = array();
        $policy_slugs = array(
            'privacy-policy'    => __( 'Privacy Policy', 'autonomous-content-bot' ),
            'privacy'           => __( 'Privacy Policy', 'autonomous-content-bot' ),
            'terms-of-service'  => __( 'Terms of Service', 'autonomous-content-bot' ),
            'terms'             => __( 'Terms of Service', 'autonomous-content-bot' ),
            'terms-and-conditions' => __( 'Terms & Conditions', 'autonomous-content-bot' ),
            'cookie-policy'     => __( 'Cookie Policy', 'autonomous-content-bot' ),
            'disclaimer'        => __( 'Disclaimer', 'autonomous-content-bot' ),
            'refund-policy'     => __( 'Refund Policy', 'autonomous-content-bot' ),
        );

        $found_slugs = array();
        foreach ( $policy_slugs as $slug => $title ) {
            // Avoid duplicates (e.g., 'privacy-policy' and 'privacy')
            $base_slug = explode( '-', $slug )[0];
            if ( isset( $found_slugs[ $base_slug ] ) ) {
                continue;
            }

            $page = get_page_by_path( $slug );
            if ( $page && 'publish' === $page->post_status ) {
                $pages[] = array(
                    'title' => $page->post_title,
                    'url'   => get_permalink( $page->ID ),
                );
                $found_slugs[ $base_slug ] = true;
            }
        }

        // Also check WordPress privacy policy page
        $privacy_page_id = (int) get_option( 'wp_page_for_privacy_policy' );
        if ( $privacy_page_id && 'publish' === get_post_status( $privacy_page_id ) ) {
            $already_found = false;
            foreach ( $pages as $p ) {
                if ( strpos( $p['url'], get_permalink( $privacy_page_id ) ) !== false ) {
                    $already_found = true;
                    break;
                }
            }
            if ( ! $already_found ) {
                $pages[] = array(
                    'title' => get_the_title( $privacy_page_id ),
                    'url'   => get_permalink( $privacy_page_id ),
                );
            }
        }

        return $pages;
    }

    /**
     * Find service/product pages.
     *
     * @return array
     */
    private function find_service_pages(): array {
        $pages = array();

        // Check for common service page slugs
        $service_slugs = array( 'services', 'products', 'solutions', 'offerings', 'what-we-do' );

        foreach ( $service_slugs as $slug ) {
            $page = get_page_by_path( $slug );
            if ( $page && 'publish' === $page->post_status ) {
                $pages[] = array(
                    'title' => $page->post_title,
                    'url'   => get_permalink( $page->ID ),
                );

                // Get child pages (individual services)
                $children = get_children( array(
                    'post_parent' => $page->ID,
                    'post_type'   => 'page',
                    'post_status' => 'publish',
                    'numberposts' => 5,
                ) );
                foreach ( $children as $child ) {
                    $pages[] = array(
                        'title' => $child->post_title,
                        'url'   => get_permalink( $child->ID ),
                    );
                }
                break;
            }
        }

        // Check for WooCommerce products
        if ( class_exists( 'WooCommerce' ) ) {
            $shop_page_id = wc_get_page_id( 'shop' );
            if ( $shop_page_id > 0 ) {
                $pages[] = array(
                    'title' => __( 'Shop', 'autonomous-content-bot' ),
                    'url'   => get_permalink( $shop_page_id ),
                );
            }

            // Get top products
            $products = wc_get_products( array(
                'status'  => 'publish',
                'limit'   => 5,
                'orderby' => 'popularity',
            ) );
            foreach ( $products as $product ) {
                $pages[] = array(
                    'title' => $product->get_name(),
                    'url'   => $product->get_permalink(),
                );
            }
        }

        return array_slice( $pages, 0, 10 ); // Max 10 service pages
    }

    /**
     * Find top/popular posts.
     *
     * @return array
     */
    private function find_top_posts(): array {
        $posts = array();

        // Get recent popular posts (by comment count as proxy for popularity)
        $query = new WP_Query( array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 10,
            'orderby'        => 'comment_count',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        ) );

        // If no comments, fall back to recent posts
        if ( $query->post_count === 0 || ( $query->posts[0]->comment_count ?? 0 ) === 0 ) {
            $query = new WP_Query( array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 10,
                'orderby'        => 'date',
                'order'          => 'DESC',
                'no_found_rows'  => true,
            ) );
        }

        foreach ( $query->posts as $post ) {
            $posts[] = array(
                'title' => $post->post_title,
                'url'   => get_permalink( $post->ID ),
            );
        }

        return $posts;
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
        if ( strlen( $text ) <= $length ) {
            return $text;
        }
        $text = substr( $text, 0, $length );
        $last_space = strrpos( $text, ' ' );
        if ( $last_space !== false ) {
            $text = substr( $text, 0, $last_space );
        }
        return $text . '...';
    }

    /**
     * Get the URL where llms.txt is served.
     *
     * @return string
     */
    public function get_llms_txt_url(): string {
        return home_url( '/llms.txt' );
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
                'message' => __( 'Physical llms.txt file exists and is being served.', 'autonomous-content-bot' ),
            );
        }

        $content = $this->get_content();
        if ( ! empty( $content ) ) {
            return array(
                'type'    => 'virtual',
                'status'  => 'good',
                'message' => __( 'Using virtual endpoint. llms.txt is served dynamically.', 'autonomous-content-bot' ),
            );
        }

        return array(
            'type'    => 'none',
            'status'  => 'warn',
            'message' => __( 'No llms.txt content generated yet.', 'autonomous-content-bot' ),
        );
    }

    /**
     * Flush rewrite rules (call after activation or settings change).
     */
    public static function flush_rewrite_rules() {
        $instance = self::instance();
        $instance->add_rewrite_rules();
        flush_rewrite_rules();
    }
}
