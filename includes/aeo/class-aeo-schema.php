<?php
/**
 * AEO - Schema Management
 *
 * @package    Autonomous_Content_Bot
 * @subpackage Autonomous_Content_Bot/includes/aeo
 * @author     Autonomous Content Bot Team
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACB_AEO_Schema {

    /**
     * The single instance of the class.
     * @var ACB_AEO_Schema
     */
    protected static $_instance = null;

    /**
     * Cached schema toggles.
     * @var array|null
     */
    private $toggles = null;

    /**
     * Detected conflicting plugins.
     * @var array
     */
    private $conflicts = array();

    /**
     * Main instance
     *
     * @return ACB_AEO_Schema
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
        add_action( 'wp_head', array( $this, 'inject_schema_markup' ) );
        add_action( 'admin_notices', array( $this, 'show_conflict_notice' ) );
        $this->detect_schema_conflicts();
    }

    /**
     * Get schema toggle settings with defaults.
     *
     * @return array
     */
    public function get_schema_toggles(): array {
        if ( null !== $this->toggles ) {
            return $this->toggles;
        }

        $options = get_option( 'acb_aeo_settings', array() );
        $defaults = array(
            'enable_organization' => true,
            'enable_website'      => true,
            'enable_person'       => true,
            'enable_faq'          => true,
            'enable_product'      => true,
            'enable_howto'        => true,
            'enable_article'      => true,
            'enable_breadcrumb'   => true,
        );

        $this->toggles = wp_parse_args( $options['schema_toggles'] ?? array(), $defaults );
        return $this->toggles;
    }

    /**
     * Check if a specific schema type is enabled.
     *
     * @param string $type Schema type key (e.g., 'organization', 'article').
     * @return bool
     */
    public function is_schema_enabled( string $type ): bool {
        $toggles = $this->get_schema_toggles();
        $key = 'enable_' . $type;

        // Check toggle
        if ( isset( $toggles[ $key ] ) && ! $toggles[ $key ] ) {
            return false;
        }

        // Check for conflicts
        if ( isset( $this->conflicts[ $type ] ) ) {
            return false;
        }

        return true;
    }

    /**
     * Detect conflicting SEO plugins that output schema.
     */
    private function detect_schema_conflicts() {
        // Yoast SEO
        if ( defined( 'WPSEO_VERSION' ) ) {
            $yoast_options = get_option( 'wpseo_titles', array() );
            // Yoast outputs Organization/Person and Article schema by default
            if ( ! isset( $yoast_options['disable-organization'] ) || ! $yoast_options['disable-organization'] ) {
                $this->conflicts['organization'] = 'Yoast SEO';
            }
            $this->conflicts['article'] = 'Yoast SEO';
            $this->conflicts['breadcrumb'] = 'Yoast SEO';
        }

        // Rank Math
        if ( class_exists( 'RankMath' ) ) {
            $this->conflicts['organization'] = 'Rank Math';
            $this->conflicts['article'] = 'Rank Math';
            $this->conflicts['breadcrumb'] = 'Rank Math';
        }

        // All in One SEO
        if ( defined( 'AIOSEO_VERSION' ) ) {
            $this->conflicts['organization'] = 'All in One SEO';
            $this->conflicts['article'] = 'All in One SEO';
        }

        // Allow filtering for custom conflict rules
        $this->conflicts = apply_filters( 'acb_aeo_schema_conflicts', $this->conflicts );
    }

    /**
     * Get detected schema conflicts.
     *
     * @return array
     */
    public function get_conflicts(): array {
        return $this->conflicts;
    }

    /**
     * Show admin notice about schema conflicts.
     */
    public function show_conflict_notice() {
        if ( empty( $this->conflicts ) ) {
            return;
        }

        $screen = get_current_screen();
        if ( ! $screen || strpos( $screen->id, 'acb-aeo' ) === false ) {
            return;
        }

        $plugins = array_unique( array_values( $this->conflicts ) );
        $types = array_keys( $this->conflicts );

        printf(
            '<div class="notice notice-warning"><p><strong>%s</strong> %s</p><p>%s: %s</p></div>',
            esc_html__( 'ACB AEO Schema Conflict Detected:', 'autonomous-content-bot' ),
            sprintf(
                esc_html__( '%s is outputting schema markup. ACB has disabled conflicting schema types to prevent duplicates.', 'autonomous-content-bot' ),
                esc_html( implode( ', ', $plugins ) )
            ),
            esc_html__( 'Disabled types', 'autonomous-content-bot' ),
            esc_html( implode( ', ', $types ) )
        );
    }

    /**
     * Injects all relevant schema markup into the wp_head.
     */
    public function inject_schema_markup() {
        $schemas = array();

        // WebSite schema (front page only)
        if ( ( is_front_page() || is_home() ) && $this->is_schema_enabled( 'website' ) ) {
            $schemas[] = $this->get_website_schema();
        }

        // Organization schema (sitewide)
        if ( $this->is_schema_enabled( 'organization' ) ) {
            $schemas[] = $this->get_organization_schema();
        }

        if ( is_singular() ) {
            // Person/Author schema
            if ( $this->is_schema_enabled( 'person' ) ) {
                $schemas[] = $this->get_person_schema();
            }

            // Article/BlogPosting schema (posts only, not products)
            $is_product = class_exists( 'WooCommerce' ) && is_product();
            if ( ! $is_product && is_singular( 'post' ) && $this->is_schema_enabled( 'article' ) ) {
                $schemas[] = $this->get_article_schema();
            }

            // BreadcrumbList schema
            if ( $this->is_schema_enabled( 'breadcrumb' ) ) {
                $schemas[] = $this->get_breadcrumb_schema();
            }

            // HowTo schema (detect step-like content)
            if ( $this->is_schema_enabled( 'howto' ) ) {
                $howto = $this->get_howto_schema();
                if ( $howto ) {
                    $schemas[] = $howto;
                }
            }

            // FAQPage schema (only when FAQs exist)
            if ( $this->is_schema_enabled( 'faq' ) && class_exists( 'ACB_AEO_FAQ' ) ) {
                $faq_items = ACB_AEO_FAQ::get_post_faq_items( get_the_ID() );
                if ( ! empty( $faq_items ) ) {
                    $schemas[] = $this->get_faq_page_schema( $faq_items );
                }
            }
        }

        // Product schema (WooCommerce only)
        if ( class_exists( 'WooCommerce' ) && is_product() && $this->is_schema_enabled( 'product' ) ) {
            $schemas[] = $this->get_product_schema();
        }

        $schemas = array_filter( $schemas );

        if ( empty( $schemas ) ) {
            return;
        }

        // Use @graph wrapper for multiple schemas
        $output = array(
            '@context' => 'https://schema.org',
            '@graph'   => $schemas,
        );

        $json = wp_json_encode( $output, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
        if ( false === $json ) {
            error_log( 'ACB AEO: JSON-LD encoding failed' );
            return;
        }

        echo '<script type="application/ld+json" class="acb-aeo-schema">' . "\n";
        echo $json . "\n";
        echo '</script>' . "\n";
    }

    /**
     * Validate schema has required fields.
     *
     * @param array  $schema Schema array.
     * @param string $type   Schema type for logging.
     * @return bool
     */
    private function validate_schema( array $schema, string $type ): bool {
        $required = array( '@type' );

        if ( in_array( $type, array( 'Organization', 'LocalBusiness', 'Person' ), true ) ) {
            $required[] = 'name';
        }
        if ( 'Product' === $type ) {
            $required[] = 'name';
        }

        foreach ( $required as $field ) {
            if ( empty( $schema[ $field ] ) ) {
                error_log( sprintf( 'ACB AEO: %s schema missing required field: %s', $type, $field ) );
                return false;
            }
        }
        return true;
    }

    /**
     * Get the FAQPage schema.
     *
     * @param array $faq_items Array of FAQ question/answer pairs.
     * @return array
     */
    private function get_faq_page_schema( array $faq_items ) {
        $main_entity = array();
        foreach ( $faq_items as $item ) {
            $main_entity[] = array(
                '@type'          => 'Question',
                'name'           => $item['question'],
                'acceptedAnswer' => array(
                    '@type' => 'Answer',
                    'text'  => $item['answer'],
                ),
            );
        }

        return array(
            '@type'      => 'FAQPage',
            'mainEntity' => $main_entity,
        );
    }

    /**
     * Get the Organization schema.
     *
     * Uses language-specific organization details when multilingual plugin is active.
     *
     * @return array
     */
    private function get_organization_schema() {
        $options = get_option( 'acb_aeo_settings', array() );
        $use_local_business = ! empty( $options['use_local_business'] );

        // Use multilingual helper for language-aware organization details
        if ( class_exists( 'ACB_AEO_Multilingual' ) ) {
            $multilingual = ACB_AEO_Multilingual::instance();
            $details = $multilingual->get_organization_details(); // Auto-detects current language
        } else {
            $details = $options['organization_details'] ?? array();
            $defaults = array(
                'name'          => get_bloginfo( 'name' ),
                'legal_name'    => '',
                'description'   => get_bloginfo( 'description' ),
                'logo'          => get_site_icon_url() ?: '',
                'phone'         => '',
                'email'         => '',
                'address'       => '',
                'hours'         => '',
                'service_areas' => '',
                'founding_date' => '',
                'price_range'   => '',
            );
            $details = wp_parse_args( $details, $defaults );
        }

        // Ensure URL is set
        $details['url'] = home_url( '/' );

        // Validate required name
        if ( empty( $details['name'] ) ) {
            return null;
        }

        $schema_type = $use_local_business ? 'LocalBusiness' : 'Organization';
        $schema = array(
            '@type' => $schema_type,
            '@id'   => home_url( '/#organization' ),
            'name'  => $details['name'],
            'url'   => $details['url'],
        );

        // Legal name if different from brand name
        if ( ! empty( $details['legal_name'] ) ) {
            $schema['legalName'] = $details['legal_name'];
        }

        if ( ! empty( $details['description'] ) ) {
            $schema['description'] = $details['description'];
        }

        // Founding date
        if ( ! empty( $details['founding_date'] ) && is_numeric( $details['founding_date'] ) ) {
            $schema['foundingDate'] = $details['founding_date'];
        }

        if ( ! empty( $details['logo'] ) ) {
            $schema['logo'] = array(
                '@type'      => 'ImageObject',
                'url'        => $details['logo'],
                'contentUrl' => $details['logo'],
            );
        }

        if ( ! empty( $details['phone'] ) ) {
            $schema['telephone'] = $details['phone'];
        }

        if ( ! empty( $details['email'] ) ) {
            $schema['email'] = $details['email'];
        }

        if ( ! empty( $details['address'] ) ) {
            $schema['address'] = array(
                '@type'         => 'PostalAddress',
                'streetAddress' => $details['address'],
            );
        }

        // ContactPoint for customer service
        if ( ! empty( $details['phone'] ) || ! empty( $details['email'] ) ) {
            $contact_point = array(
                '@type'       => 'ContactPoint',
                'contactType' => 'customer service',
            );
            if ( ! empty( $details['phone'] ) ) {
                $contact_point['telephone'] = $details['phone'];
            }
            if ( ! empty( $details['email'] ) ) {
                $contact_point['email'] = $details['email'];
            }
            $schema['contactPoint'] = $contact_point;
        }

        $social_profiles = array_filter( array(
            $details['facebook'] ?? '',
            $details['twitter'] ?? '',
            $details['linkedin'] ?? '',
            $details['instagram'] ?? '',
            $details['youtube'] ?? '',
        ) );

        if ( ! empty( $social_profiles ) ) {
            $schema['sameAs'] = array_values( $social_profiles );
        }

        // LocalBusiness-specific fields
        if ( $use_local_business ) {
            // Price range
            if ( ! empty( $details['price_range'] ) ) {
                $schema['priceRange'] = $details['price_range'];
            }

            // Opening hours (simplified text format)
            if ( ! empty( $details['hours'] ) ) {
                $schema['openingHours'] = $details['hours'];
            }

            // Service/area served
            if ( ! empty( $details['service_areas'] ) ) {
                $areas = array_map( 'trim', explode( ',', $details['service_areas'] ) );
                if ( count( $areas ) === 1 ) {
                    $schema['areaServed'] = $areas[0];
                } else {
                    $schema['areaServed'] = $areas;
                }
            }
        }

        $this->validate_schema( $schema, $schema_type );
        return $schema;
    }

    /**
     * Get the WebSite schema.
     *
     * @return array
     */
    private function get_website_schema() {
        return array(
            '@type'       => 'WebSite',
            '@id'         => home_url( '/#website' ),
            'url'         => home_url( '/' ),
            'name'        => get_bloginfo( 'name' ),
            'description' => get_bloginfo( 'description' ),
            'publisher'   => array(
                '@id' => home_url( '/#organization' ),
            ),
            'inLanguage'  => get_bloginfo( 'language' ),
        );
    }
    
    /**
     * Get the Person (author) schema for a post.
     *
     * Enhanced with user meta: bio, social links, image, job title.
     *
     * @return array|null
     */
    private function get_person_schema() {
        $post = get_post();
        if ( ! $post ) {
            return null;
        }

        $author_id = $post->post_author;
        $display_name = get_the_author_meta( 'display_name', $author_id );

        if ( empty( $display_name ) ) {
            return null;
        }

        $schema = array(
            '@type' => 'Person',
            '@id'   => get_author_posts_url( $author_id ) . '#person',
            'name'  => $display_name,
            'url'   => get_author_posts_url( $author_id ),
        );

        // Description/bio
        $bio = get_the_author_meta( 'description', $author_id );
        if ( ! empty( $bio ) ) {
            $schema['description'] = wp_strip_all_tags( $bio );
        }

        // Avatar/image
        $avatar_url = get_avatar_url( $author_id, array( 'size' => 256 ) );
        if ( ! empty( $avatar_url ) && strpos( $avatar_url, 'gravatar.com/avatar/?d=' ) === false ) {
            $schema['image'] = array(
                '@type' => 'ImageObject',
                'url'   => $avatar_url,
            );
        }

        // Job title (custom user meta)
        $job_title = get_user_meta( $author_id, 'acb_job_title', true );
        if ( empty( $job_title ) ) {
            $job_title = get_user_meta( $author_id, 'job_title', true ); // Common meta key
        }
        if ( ! empty( $job_title ) ) {
            $schema['jobTitle'] = $job_title;
        }

        // Social profiles from user meta
        $social_urls = array();

        // Check common social meta keys
        $social_meta_keys = array(
            'twitter'   => array( 'twitter', 'acb_twitter', 'twitter_url' ),
            'facebook'  => array( 'facebook', 'acb_facebook', 'facebook_url' ),
            'linkedin'  => array( 'linkedin', 'acb_linkedin', 'linkedin_url' ),
            'instagram' => array( 'instagram', 'acb_instagram', 'instagram_url' ),
            'youtube'   => array( 'youtube', 'acb_youtube', 'youtube_url' ),
            'github'    => array( 'github', 'acb_github', 'github_url' ),
        );

        foreach ( $social_meta_keys as $platform => $meta_keys ) {
            foreach ( $meta_keys as $key ) {
                $value = get_user_meta( $author_id, $key, true );
                if ( ! empty( $value ) ) {
                    // Normalize to full URL
                    if ( strpos( $value, 'http' ) !== 0 ) {
                        $value = $this->normalize_social_url( $platform, $value );
                    }
                    if ( ! empty( $value ) ) {
                        $social_urls[] = $value;
                    }
                    break;
                }
            }
        }

        // Also check user's website URL
        $user_url = get_the_author_meta( 'user_url', $author_id );
        if ( ! empty( $user_url ) && ! in_array( $user_url, $social_urls, true ) ) {
            $social_urls[] = $user_url;
        }

        if ( ! empty( $social_urls ) ) {
            $schema['sameAs'] = array_values( array_unique( $social_urls ) );
        }

        // Email (only if user has opted in via meta)
        $show_email = get_user_meta( $author_id, 'acb_show_email', true );
        if ( $show_email ) {
            $email = get_the_author_meta( 'user_email', $author_id );
            if ( ! empty( $email ) ) {
                $schema['email'] = $email;
            }
        }

        // Works for organization
        $schema['worksFor'] = array(
            '@id' => home_url( '/#organization' ),
        );

        $this->validate_schema( $schema, 'Person' );
        return $schema;
    }

    /**
     * Normalize social media handle/URL to full URL.
     *
     * @param string $platform Platform name.
     * @param string $value    Handle or URL.
     * @return string Full URL or empty.
     */
    private function normalize_social_url( string $platform, string $value ): string {
        $value = trim( $value, '@ ' );

        $base_urls = array(
            'twitter'   => 'https://twitter.com/',
            'facebook'  => 'https://facebook.com/',
            'linkedin'  => 'https://linkedin.com/in/',
            'instagram' => 'https://instagram.com/',
            'youtube'   => 'https://youtube.com/@',
            'github'    => 'https://github.com/',
        );

        if ( isset( $base_urls[ $platform ] ) && ! empty( $value ) ) {
            return $base_urls[ $platform ] . $value;
        }

        return '';
    }

    /**
     * Get enhanced Person schema for a specific user.
     *
     * @param int $user_id User ID.
     * @return array|null
     */
    public function get_user_person_schema( int $user_id ) {
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return null;
        }

        // Temporarily set up post context
        $temp_post = (object) array( 'post_author' => $user_id );
        $GLOBALS['post'] = $temp_post;

        $schema = $this->get_person_schema();

        unset( $GLOBALS['post'] );

        return $schema;
    }

    /**
     * Get the Product schema for a WooCommerce product.
     *
     * @return array|null
     */
    private function get_product_schema() {
        global $product;
        if ( ! is_a( $product, 'WC_Product' ) ) {
            return null;
        }

        $name = $product->get_name();
        if ( empty( $name ) ) {
            return null;
        }

        $schema = array(
            '@type'       => 'Product',
            '@id'         => $product->get_permalink() . '#product',
            'name'        => $name,
            'description' => $product->get_short_description() ?: $product->get_description(),
            'url'         => $product->get_permalink(),
        );

        $sku = $product->get_sku();
        if ( ! empty( $sku ) ) {
            $schema['sku'] = $sku;
        }

        // Offer
        $price = $product->get_price();
        if ( '' !== $price ) {
            $schema['offers'] = array(
                '@type'           => 'Offer',
                'price'           => $price,
                'priceCurrency'   => get_woocommerce_currency(),
                'availability'    => 'https://schema.org/' . ( $product->is_in_stock() ? 'InStock' : 'OutOfStock' ),
                'url'             => $product->get_permalink(),
                'priceValidUntil' => gmdate( 'Y-m-d', strtotime( '+1 year' ) ),
            );
        }

        $image_id = $product->get_image_id();
        if ( $image_id ) {
            $schema['image'] = wp_get_attachment_image_url( $image_id, 'full' );
        }

        // Brand from attribute or global
        $brand = $product->get_attribute( 'brand' );
        if ( ! empty( $brand ) ) {
            $schema['brand'] = array(
                '@type' => 'Brand',
                'name'  => $brand,
            );
        }

        $this->validate_schema( $schema, 'Product' );
        return $schema;
    }

    /**
     * Get the Article/BlogPosting schema for a post.
     *
     * @return array|null
     */
    private function get_article_schema() {
        $post = get_post();
        if ( ! $post || 'post' !== $post->post_type ) {
            return null;
        }

        $content = wp_strip_all_tags( $post->post_content );
        $description = ! empty( $post->post_excerpt )
            ? wp_trim_words( $post->post_excerpt, 30, '...' )
            : wp_trim_words( $content, 30, '...' );

        $schema = array(
            '@type'            => 'Article',
            '@id'              => get_permalink( $post->ID ) . '#article',
            'headline'         => get_the_title( $post->ID ),
            'description'      => $description,
            'datePublished'    => get_the_date( 'c', $post->ID ),
            'dateModified'     => get_the_modified_date( 'c', $post->ID ),
            'mainEntityOfPage' => array(
                '@type' => 'WebPage',
                '@id'   => get_permalink( $post->ID ),
            ),
            'author'           => array(
                '@id' => get_author_posts_url( $post->post_author ) . '#person',
            ),
            'publisher'        => array(
                '@id' => home_url( '/#organization' ),
            ),
            'isPartOf'         => array(
                '@id' => home_url( '/#website' ),
            ),
            'inLanguage'       => get_bloginfo( 'language' ),
            'wordCount'        => str_word_count( $content ),
        );

        // Featured image
        $image_id = get_post_thumbnail_id( $post->ID );
        if ( $image_id ) {
            $image_data = wp_get_attachment_image_src( $image_id, 'full' );
            if ( $image_data ) {
                $schema['image'] = array(
                    '@type'  => 'ImageObject',
                    'url'    => $image_data[0],
                    'width'  => $image_data[1],
                    'height' => $image_data[2],
                );
            }
        }

        // Keywords from post tags
        $tags = get_the_tags( $post->ID );
        if ( $tags && ! is_wp_error( $tags ) ) {
            $keywords = wp_list_pluck( $tags, 'name' );
            $schema['keywords'] = implode( ', ', array_slice( $keywords, 0, 10 ) );
        }

        // Article section from primary category
        $categories = get_the_category( $post->ID );
        if ( ! empty( $categories ) ) {
            $schema['articleSection'] = $categories[0]->name;
        }

        // Citations from ACB Sources (if enabled and sources exist)
        if ( class_exists( 'ACB_AEO_Sources' ) ) {
            $sources_schema_enabled = get_post_meta( $post->ID, '_acb_sources_schema', true );
            if ( $sources_schema_enabled ) {
                $sources = ACB_AEO_Sources::get_sources( $post->ID );
                if ( ! empty( $sources ) ) {
                    $citations = array();
                    foreach ( $sources as $source ) {
                        $citations[] = array(
                            '@type' => 'CreativeWork',
                            'name'  => $source['label'],
                            'url'   => $source['url'],
                        );
                    }
                    $schema['citation'] = $citations;
                }
            }
        }

        $this->validate_schema( $schema, 'Article' );
        return $schema;
    }

    /**
     * Get the BreadcrumbList schema.
     *
     * @return array|null
     */
    private function get_breadcrumb_schema() {
        $post = get_post();
        if ( ! $post ) {
            return null;
        }

        $items = array();
        $position = 1;

        // Home
        $items[] = array(
            '@type'    => 'ListItem',
            'position' => $position++,
            'name'     => __( 'Home', 'autonomous-content-bot' ),
            'item'     => home_url( '/' ),
        );

        // For posts: add category
        if ( 'post' === $post->post_type ) {
            $categories = get_the_category( $post->ID );
            if ( ! empty( $categories ) ) {
                // Use primary/first category
                $cat = $categories[0];

                // Add parent categories if any
                $ancestors = get_ancestors( $cat->term_id, 'category' );
                $ancestors = array_reverse( $ancestors );
                foreach ( $ancestors as $ancestor_id ) {
                    $ancestor = get_term( $ancestor_id, 'category' );
                    if ( $ancestor && ! is_wp_error( $ancestor ) ) {
                        $items[] = array(
                            '@type'    => 'ListItem',
                            'position' => $position++,
                            'name'     => $ancestor->name,
                            'item'     => get_category_link( $ancestor_id ),
                        );
                    }
                }

                $items[] = array(
                    '@type'    => 'ListItem',
                    'position' => $position++,
                    'name'     => $cat->name,
                    'item'     => get_category_link( $cat->term_id ),
                );
            }
        }

        // For pages: add ancestors
        if ( 'page' === $post->post_type ) {
            $ancestors = get_post_ancestors( $post->ID );
            $ancestors = array_reverse( $ancestors );
            foreach ( $ancestors as $ancestor_id ) {
                $items[] = array(
                    '@type'    => 'ListItem',
                    'position' => $position++,
                    'name'     => get_the_title( $ancestor_id ),
                    'item'     => get_permalink( $ancestor_id ),
                );
            }
        }

        // Current page (without item URL per Google guidelines)
        $items[] = array(
            '@type'    => 'ListItem',
            'position' => $position,
            'name'     => get_the_title( $post->ID ),
        );

        return array(
            '@type'           => 'BreadcrumbList',
            '@id'             => get_permalink( $post->ID ) . '#breadcrumb',
            'itemListElement' => $items,
        );
    }

    /**
     * Get the HowTo schema if content contains step-like patterns.
     *
     * @return array|null
     */
    private function get_howto_schema() {
        $post = get_post();
        if ( ! $post ) {
            return null;
        }

        $content = $post->post_content;
        $title = get_the_title( $post->ID );

        // Check if title or content indicates a how-to
        $howto_indicators = array( 'how to', 'guide', 'tutorial', 'steps to', 'step-by-step' );
        $title_lower = strtolower( $title );
        $is_howto_title = false;
        foreach ( $howto_indicators as $indicator ) {
            if ( strpos( $title_lower, $indicator ) !== false ) {
                $is_howto_title = true;
                break;
            }
        }

        // Try to extract steps from ordered lists
        $steps = $this->extract_steps_from_content( $content );

        // Only output HowTo schema if we have steps AND title indicates how-to
        if ( empty( $steps ) || ( ! $is_howto_title && count( $steps ) < 3 ) ) {
            return null;
        }

        $schema = array(
            '@type'       => 'HowTo',
            '@id'         => get_permalink( $post->ID ) . '#howto',
            'name'        => $title,
            'description' => ! empty( $post->post_excerpt )
                ? wp_strip_all_tags( $post->post_excerpt )
                : wp_trim_words( wp_strip_all_tags( $content ), 50, '...' ),
            'step'        => array(),
        );

        foreach ( $steps as $index => $step_text ) {
            $schema['step'][] = array(
                '@type' => 'HowToStep',
                'name'  => wp_trim_words( $step_text, 10, '...' ),
                'text'  => $step_text,
                'url'   => get_permalink( $post->ID ) . '#step-' . ( $index + 1 ),
            );
        }

        // Add image if available
        $image_id = get_post_thumbnail_id( $post->ID );
        if ( $image_id ) {
            $image_url = wp_get_attachment_image_url( $image_id, 'full' );
            if ( $image_url ) {
                $schema['image'] = $image_url;
            }
        }

        // Estimate total time based on step count (rough heuristic)
        $step_count = count( $steps );
        if ( $step_count > 0 ) {
            $minutes = max( 5, $step_count * 2 ); // Minimum 5 minutes, 2 min per step
            $schema['totalTime'] = 'PT' . $minutes . 'M';
        }

        $this->validate_schema( $schema, 'HowTo' );
        return $schema;
    }

    /**
     * Extract steps from content (ordered lists or numbered headings).
     *
     * @param string $content Post content.
     * @return array Array of step text strings.
     */
    private function extract_steps_from_content( string $content ): array {
        $steps = array();

        // Method 1: Extract from <ol><li> elements
        if ( preg_match_all( '/<ol[^>]*>(.*?)<\/ol>/is', $content, $ol_matches ) ) {
            foreach ( $ol_matches[1] as $ol_content ) {
                if ( preg_match_all( '/<li[^>]*>(.*?)<\/li>/is', $ol_content, $li_matches ) ) {
                    foreach ( $li_matches[1] as $li ) {
                        $text = wp_strip_all_tags( $li );
                        $text = trim( $text );
                        if ( strlen( $text ) > 10 ) { // Minimum meaningful step
                            $steps[] = $text;
                        }
                    }
                }
            }
        }

        // If we found steps from ol/li, return them
        if ( count( $steps ) >= 2 ) {
            return array_slice( $steps, 0, 20 ); // Cap at 20 steps
        }

        // Method 2: Look for numbered headings (Step 1:, Step 2:, etc.)
        if ( preg_match_all( '/<h[2-4][^>]*>.*?(?:step\s*)?(\d+)[:\.\)]\s*(.*?)<\/h[2-4]>/is', $content, $heading_matches, PREG_SET_ORDER ) ) {
            $numbered_steps = array();
            foreach ( $heading_matches as $match ) {
                $num = intval( $match[1] );
                $text = wp_strip_all_tags( $match[2] );
                $text = trim( $text );
                if ( $num > 0 && $num <= 50 && strlen( $text ) > 5 ) {
                    $numbered_steps[ $num ] = $text;
                }
            }
            ksort( $numbered_steps );
            if ( count( $numbered_steps ) >= 2 ) {
                return array_values( array_slice( $numbered_steps, 0, 20 ) );
            }
        }

        // Method 3: wp:list blocks with ordered attribute
        if ( preg_match_all( '/<!-- wp:list \{"ordered":true\} -->\s*<ol[^>]*>(.*?)<\/ol>/is', $content, $block_matches ) ) {
            foreach ( $block_matches[1] as $ol_content ) {
                if ( preg_match_all( '/<li[^>]*>(.*?)<\/li>/is', $ol_content, $li_matches ) ) {
                    foreach ( $li_matches[1] as $li ) {
                        $text = wp_strip_all_tags( $li );
                        $text = trim( $text );
                        if ( strlen( $text ) > 10 ) {
                            $steps[] = $text;
                        }
                    }
                }
            }
        }

        return array_slice( $steps, 0, 20 );
    }

    /**
     * Self-test: validate JSON-LD generation.
     *
     * @return array Test results with 'pass' and 'errors' keys.
     */
    public function self_test(): array {
        $results = array(
            'pass'   => true,
            'errors' => array(),
        );

        // Test Organization schema
        $org = $this->get_organization_schema();
        if ( null === $org ) {
            $results['errors'][] = 'Organization schema: missing required name';
            $results['pass'] = false;
        } elseif ( empty( $org['@type'] ) || empty( $org['name'] ) ) {
            $results['errors'][] = 'Organization schema: invalid structure';
            $results['pass'] = false;
        }

        // Test JSON encoding
        $test_data = array(
            '@context' => 'https://schema.org',
            '@graph'   => array( $org ),
        );
        $json = wp_json_encode( $test_data, JSON_UNESCAPED_SLASHES );
        if ( false === $json ) {
            $results['errors'][] = 'JSON encoding failed';
            $results['pass'] = false;
        }

        // Test FAQPage schema structure
        $test_faq = array(
            array( 'question' => 'Test?', 'answer' => 'Yes' ),
        );
        $faq_schema = $this->get_faq_page_schema( $test_faq );
        if ( empty( $faq_schema['@type'] ) || 'FAQPage' !== $faq_schema['@type'] ) {
            $results['errors'][] = 'FAQPage schema: invalid structure';
            $results['pass'] = false;
        }
        if ( empty( $faq_schema['mainEntity'] ) || ! is_array( $faq_schema['mainEntity'] ) ) {
            $results['errors'][] = 'FAQPage schema: missing mainEntity';
            $results['pass'] = false;
        }

        // Test WebSite schema
        $website = $this->get_website_schema();
        if ( empty( $website['@type'] ) || 'WebSite' !== $website['@type'] ) {
            $results['errors'][] = 'WebSite schema: invalid structure';
            $results['pass'] = false;
        }

        return $results;
    }

    /**
     * Get schema status for dashboard display.
     *
     * @return array Status information for each schema type.
     */
    public function get_schema_status(): array {
        $toggles = $this->get_schema_toggles();
        $conflicts = $this->get_conflicts();

        $types = array(
            'organization' => __( 'Organization', 'autonomous-content-bot' ),
            'website'      => __( 'WebSite', 'autonomous-content-bot' ),
            'person'       => __( 'Person/Author', 'autonomous-content-bot' ),
            'article'      => __( 'Article', 'autonomous-content-bot' ),
            'breadcrumb'   => __( 'Breadcrumb', 'autonomous-content-bot' ),
            'howto'        => __( 'HowTo', 'autonomous-content-bot' ),
            'faq'          => __( 'FAQPage', 'autonomous-content-bot' ),
            'product'      => __( 'Product', 'autonomous-content-bot' ),
        );

        $status = array();
        foreach ( $types as $key => $label ) {
            $enabled = $this->is_schema_enabled( $key );
            $toggle_key = 'enable_' . $key;
            $toggled_off = isset( $toggles[ $toggle_key ] ) && ! $toggles[ $toggle_key ];
            $conflicted = isset( $conflicts[ $key ] );

            $status[ $key ] = array(
                'label'      => $label,
                'enabled'    => $enabled,
                'toggled'    => ! $toggled_off,
                'conflict'   => $conflicted ? $conflicts[ $key ] : null,
                'status_msg' => $enabled
                    ? __( 'Active', 'autonomous-content-bot' )
                    : ( $conflicted
                        ? sprintf( __( 'Disabled (conflict: %s)', 'autonomous-content-bot' ), $conflicts[ $key ] )
                        : __( 'Disabled', 'autonomous-content-bot' )
                    ),
            );
        }

        return $status;
    }
}
