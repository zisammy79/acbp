<?php
/**
 * Pipeline Configuration Manager
 *
 * Provides a granular UI for customizing the content generation pipeline.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Pipeline_Config
 *
 * Manages pipeline stage configuration and provides visualization.
 */
class ACB_Pipeline_Config {

    /**
     * Singleton instance.
     *
     * @var ACB_Pipeline_Config
     */
    protected static $_instance = null;

    /**
     * Pipeline stages definition.
     *
     * @var array
     */
    private $stages;

    /**
     * Get singleton instance.
     *
     * @return ACB_Pipeline_Config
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
        $this->define_stages();
    }

    /**
     * Define all pipeline stages with metadata.
     */
    private function define_stages() {
        $this->stages = array(
            // Pre-generation analysis
            'analytics' => array(
                'name'        => __( 'Analytics Analysis', 'autonomous-content-bot' ),
                'description' => __( 'Fetches Google Analytics/Search Console data to inform content strategy.', 'autonomous-content-bot' ),
                'phase'       => 0,
                'category'    => 'analysis',
                'option_key'  => 'enable_analytics',
                'required'    => false,
                'depends_on'  => array(),
                'icon'        => 'chart-bar',
                'settings'    => array(
                    'ga_property_id' => array(
                        'label' => __( 'GA Property ID', 'autonomous-content-bot' ),
                        'type'  => 'text',
                    ),
                ),
            ),
            'content_refresh' => array(
                'name'        => __( 'Content Refresh Analysis', 'autonomous-content-bot' ),
                'description' => __( 'Identifies underperforming content that could benefit from updates.', 'autonomous-content-bot' ),
                'phase'       => 0,
                'category'    => 'analysis',
                'option_key'  => 'enable_content_refresh',
                'required'    => false,
                'depends_on'  => array( 'analytics' ),
                'icon'        => 'update',
            ),
            'content_analysis' => array(
                'name'        => __( 'Content Analysis', 'autonomous-content-bot' ),
                'description' => __( 'Analyzes source content to extract themes, keywords, and structure.', 'autonomous-content-bot' ),
                'phase'       => 1,
                'category'    => 'core',
                'option_key'  => null, // Always enabled
                'required'    => true,
                'depends_on'  => array(),
                'icon'        => 'search',
            ),
            'topic_selection' => array(
                'name'        => __( 'Topic Selection', 'autonomous-content-bot' ),
                'description' => __( 'Generates and filters topic ideas, avoiding duplicates.', 'autonomous-content-bot' ),
                'phase'       => 2,
                'category'    => 'core',
                'option_key'  => null, // Always enabled
                'required'    => true,
                'depends_on'  => array( 'content_analysis' ),
                'icon'        => 'lightbulb',
            ),
            'seo_analysis' => array(
                'name'        => __( 'SEO Analysis', 'autonomous-content-bot' ),
                'description' => __( 'Generates keywords, related questions, and SEO recommendations.', 'autonomous-content-bot' ),
                'phase'       => 3,
                'category'    => 'core',
                'option_key'  => null, // Always enabled
                'required'    => true,
                'depends_on'  => array( 'topic_selection' ),
                'icon'        => 'admin-site',
            ),
            'content_brief' => array(
                'name'        => __( 'Content Brief Generation', 'autonomous-content-bot' ),
                'description' => __( 'Creates detailed content outline with structure and key points.', 'autonomous-content-bot' ),
                'phase'       => 3,
                'category'    => 'enhancement',
                'option_key'  => 'enable_content_brief',
                'required'    => false,
                'depends_on'  => array( 'seo_analysis' ),
                'icon'        => 'media-document',
            ),
            'competitor_analysis' => array(
                'name'        => __( 'Competitor Analysis', 'autonomous-content-bot' ),
                'description' => __( 'Analyzes competitor content to identify gaps and opportunities.', 'autonomous-content-bot' ),
                'phase'       => 3,
                'category'    => 'enhancement',
                'option_key'  => 'enable_competitor_analysis',
                'required'    => false,
                'depends_on'  => array( 'seo_analysis' ),
                'icon'        => 'groups',
                'settings'    => array(
                    'competitor_urls' => array(
                        'label' => __( 'Competitor URLs', 'autonomous-content-bot' ),
                        'type'  => 'textarea',
                    ),
                ),
            ),
            'serp_strategy' => array(
                'name'        => __( 'SERP Strategy', 'autonomous-content-bot' ),
                'description' => __( 'Generates featured snippet-ready structures (lists, tables, FAQ).', 'autonomous-content-bot' ),
                'phase'       => 3,
                'category'    => 'enhancement',
                'option_key'  => 'enable_serp_strategy',
                'required'    => false,
                'depends_on'  => array( 'seo_analysis' ),
                'icon'        => 'awards',
            ),
            'article_generation' => array(
                'name'        => __( 'Article Generation', 'autonomous-content-bot' ),
                'description' => __( 'Generates the full article content using LLM.', 'autonomous-content-bot' ),
                'phase'       => 4,
                'category'    => 'core',
                'option_key'  => null, // Always enabled
                'required'    => true,
                'depends_on'  => array( 'seo_analysis' ),
                'icon'        => 'edit',
                'settings'    => array(
                    'min_word_count' => array(
                        'label'   => __( 'Min Words', 'autonomous-content-bot' ),
                        'type'    => 'number',
                        'min'     => 300,
                        'max'     => 3000,
                        'default' => 800,
                    ),
                    'max_word_count' => array(
                        'label'   => __( 'Max Words', 'autonomous-content-bot' ),
                        'type'    => 'number',
                        'min'     => 500,
                        'max'     => 5000,
                        'default' => 1500,
                    ),
                ),
            ),
            'fact_checking' => array(
                'name'        => __( 'Fact Checking & Citations', 'autonomous-content-bot' ),
                'description' => __( 'Verifies facts and adds source citations to the content.', 'autonomous-content-bot' ),
                'phase'       => 4,
                'category'    => 'quality',
                'option_key'  => 'enable_fact_checking',
                'required'    => false,
                'depends_on'  => array( 'article_generation' ),
                'icon'        => 'yes-alt',
            ),
            'value_gate' => array(
                'name'        => __( 'Quality Gate', 'autonomous-content-bot' ),
                'description' => __( 'Evaluates content quality, structure, and originality.', 'autonomous-content-bot' ),
                'phase'       => 4,
                'category'    => 'quality',
                'option_key'  => 'enable_value_gate',
                'required'    => false,
                'depends_on'  => array( 'article_generation' ),
                'icon'        => 'shield',
            ),
            'image_prompt' => array(
                'name'        => __( 'Image Prompt Generation', 'autonomous-content-bot' ),
                'description' => __( 'Creates AI image prompts based on article sections.', 'autonomous-content-bot' ),
                'phase'       => 5,
                'category'    => 'media',
                'option_key'  => null, // Always enabled (but images optional)
                'required'    => true,
                'depends_on'  => array( 'article_generation' ),
                'icon'        => 'format-image',
                'settings'    => array(
                    'images_per_post' => array(
                        'label'   => __( 'Images Per Post', 'autonomous-content-bot' ),
                        'type'    => 'number',
                        'min'     => 0,
                        'max'     => 10,
                        'default' => 3,
                    ),
                ),
            ),
            'image_generation' => array(
                'name'        => __( 'Image Generation', 'autonomous-content-bot' ),
                'description' => __( 'Generates or fetches images using AI or stock photo APIs.', 'autonomous-content-bot' ),
                'phase'       => 6,
                'category'    => 'media',
                'option_key'  => null, // Always enabled
                'required'    => true,
                'depends_on'  => array( 'image_prompt' ),
                'icon'        => 'images-alt2',
                'settings'    => array(
                    'image_provider' => array(
                        'label'   => __( 'Image Provider', 'autonomous-content-bot' ),
                        'type'    => 'select',
                        'options' => array(
                            'openai'    => 'DALL-E (OpenAI)',
                            'stability' => 'Stability AI',
                            'pexels'    => 'Pexels (Stock)',
                            'unsplash'  => 'Unsplash (Stock)',
                        ),
                    ),
                    'prefer_stock_photos' => array(
                        'label' => __( 'Prefer Stock Photos', 'autonomous-content-bot' ),
                        'type'  => 'checkbox',
                    ),
                ),
            ),
            'internal_linking' => array(
                'name'        => __( 'Internal Linking', 'autonomous-content-bot' ),
                'description' => __( 'Automatically adds relevant internal links to existing content.', 'autonomous-content-bot' ),
                'phase'       => 7,
                'category'    => 'seo',
                'option_key'  => 'enable_internal_linking',
                'required'    => false,
                'depends_on'  => array( 'article_generation' ),
                'icon'        => 'admin-links',
            ),
            'wordpress_publisher' => array(
                'name'        => __( 'WordPress Publisher', 'autonomous-content-bot' ),
                'description' => __( 'Creates the WordPress post with images and metadata.', 'autonomous-content-bot' ),
                'phase'       => 8,
                'category'    => 'core',
                'option_key'  => null, // Always enabled
                'required'    => true,
                'depends_on'  => array( 'article_generation', 'image_generation' ),
                'icon'        => 'wordpress',
            ),
            'readability_check' => array(
                'name'        => __( 'Readability & Accessibility', 'autonomous-content-bot' ),
                'description' => __( 'Analyzes reading level and accessibility compliance.', 'autonomous-content-bot' ),
                'phase'       => 8,
                'category'    => 'quality',
                'option_key'  => null, // Always runs if class exists
                'required'    => false,
                'depends_on'  => array( 'wordpress_publisher' ),
                'icon'        => 'visibility',
            ),
            'review_workflow' => array(
                'name'        => __( 'Human Review', 'autonomous-content-bot' ),
                'description' => __( 'Holds content for human approval before publishing.', 'autonomous-content-bot' ),
                'phase'       => 8,
                'category'    => 'quality',
                'option_key'  => 'enable_review_workflow',
                'required'    => false,
                'depends_on'  => array( 'wordpress_publisher' ),
                'icon'        => 'businessman',
                'aeo_setting' => true, // Stored in acb_aeo_settings
            ),
            'social_promotion' => array(
                'name'        => __( 'Social Promotion', 'autonomous-content-bot' ),
                'description' => __( 'Automatically shares content on Twitter/LinkedIn.', 'autonomous-content-bot' ),
                'phase'       => 9,
                'category'    => 'distribution',
                'option_key'  => 'enable_social_promotion',
                'required'    => false,
                'depends_on'  => array( 'wordpress_publisher' ),
                'icon'        => 'share',
                'settings'    => array(
                    'enable_twitter_promotion' => array(
                        'label' => __( 'Twitter/X', 'autonomous-content-bot' ),
                        'type'  => 'checkbox',
                    ),
                    'enable_linkedin_promotion' => array(
                        'label' => __( 'LinkedIn', 'autonomous-content-bot' ),
                        'type'  => 'checkbox',
                    ),
                ),
            ),
        );
    }

    /**
     * Get all pipeline stages.
     *
     * @return array
     */
    public function get_stages(): array {
        return $this->stages;
    }

    /**
     * Get stages grouped by category.
     *
     * @return array
     */
    public function get_stages_by_category(): array {
        $categories = array(
            'core'         => array( 'label' => __( 'Core Pipeline', 'autonomous-content-bot' ), 'stages' => array() ),
            'analysis'     => array( 'label' => __( 'Pre-Generation Analysis', 'autonomous-content-bot' ), 'stages' => array() ),
            'enhancement'  => array( 'label' => __( 'Content Enhancement', 'autonomous-content-bot' ), 'stages' => array() ),
            'quality'      => array( 'label' => __( 'Quality Assurance', 'autonomous-content-bot' ), 'stages' => array() ),
            'media'        => array( 'label' => __( 'Media Generation', 'autonomous-content-bot' ), 'stages' => array() ),
            'seo'          => array( 'label' => __( 'SEO Optimization', 'autonomous-content-bot' ), 'stages' => array() ),
            'distribution' => array( 'label' => __( 'Content Distribution', 'autonomous-content-bot' ), 'stages' => array() ),
        );

        foreach ( $this->stages as $key => $stage ) {
            $cat = $stage['category'];
            if ( isset( $categories[ $cat ] ) ) {
                $categories[ $cat ]['stages'][ $key ] = $stage;
            }
        }

        return $categories;
    }

    /**
     * Get stages grouped by phase.
     *
     * @return array
     */
    public function get_stages_by_phase(): array {
        $phases = array();

        foreach ( $this->stages as $key => $stage ) {
            $phase = $stage['phase'];
            if ( ! isset( $phases[ $phase ] ) ) {
                $phases[ $phase ] = array();
            }
            $phases[ $phase ][ $key ] = $stage;
        }

        ksort( $phases );
        return $phases;
    }

    /**
     * Check if a stage is enabled.
     *
     * @param string $stage_key Stage key.
     * @return bool
     */
    public function is_stage_enabled( string $stage_key ): bool {
        if ( ! isset( $this->stages[ $stage_key ] ) ) {
            return false;
        }

        $stage = $this->stages[ $stage_key ];

        // Required stages are always enabled
        if ( $stage['required'] ) {
            return true;
        }

        // Check option
        $option_key = $stage['option_key'];
        if ( ! $option_key ) {
            return true;
        }

        // Check if it's an AEO setting
        if ( ! empty( $stage['aeo_setting'] ) ) {
            $aeo_options = get_option( 'acb_aeo_settings', array() );
            $workflow_settings = $aeo_options['review_workflow'] ?? array();
            return ! empty( $workflow_settings[ $option_key ] );
        }

        $options = get_option( 'acb_settings', array() );
        return ! empty( $options[ $option_key ] );
    }

    /**
     * Get stage setting value.
     *
     * @param string $stage_key   Stage key.
     * @param string $setting_key Setting key.
     * @return mixed
     */
    public function get_stage_setting( string $stage_key, string $setting_key ) {
        $options = get_option( 'acb_settings', array() );
        return $options[ $setting_key ] ?? null;
    }

    /**
     * Get phase labels.
     *
     * @return array
     */
    public function get_phase_labels(): array {
        return array(
            0 => __( 'Phase 0: Pre-Analysis', 'autonomous-content-bot' ),
            1 => __( 'Phase 1: Content Analysis', 'autonomous-content-bot' ),
            2 => __( 'Phase 2: Topic Selection', 'autonomous-content-bot' ),
            3 => __( 'Phase 3: SEO & Research', 'autonomous-content-bot' ),
            4 => __( 'Phase 4: Content Generation', 'autonomous-content-bot' ),
            5 => __( 'Phase 5: Image Prompts', 'autonomous-content-bot' ),
            6 => __( 'Phase 6: Image Generation', 'autonomous-content-bot' ),
            7 => __( 'Phase 7: Link Building', 'autonomous-content-bot' ),
            8 => __( 'Phase 8: Publishing', 'autonomous-content-bot' ),
            9 => __( 'Phase 9: Distribution', 'autonomous-content-bot' ),
        );
    }

    /**
     * Get pipeline summary for display.
     *
     * @return array
     */
    public function get_pipeline_summary(): array {
        $total = count( $this->stages );
        $enabled = 0;
        $required = 0;
        $optional_enabled = 0;

        foreach ( $this->stages as $key => $stage ) {
            if ( $stage['required'] ) {
                $required++;
                $enabled++;
            } elseif ( $this->is_stage_enabled( $key ) ) {
                $enabled++;
                $optional_enabled++;
            }
        }

        return array(
            'total'            => $total,
            'enabled'          => $enabled,
            'required'         => $required,
            'optional'         => $total - $required,
            'optional_enabled' => $optional_enabled,
        );
    }

    /**
     * Export current pipeline configuration.
     *
     * @return array
     */
    public function export_config(): array {
        $config = array();
        $options = get_option( 'acb_settings', array() );

        foreach ( $this->stages as $key => $stage ) {
            $config[ $key ] = array(
                'enabled'  => $this->is_stage_enabled( $key ),
                'settings' => array(),
            );

            if ( ! empty( $stage['settings'] ) ) {
                foreach ( $stage['settings'] as $setting_key => $setting_def ) {
                    $config[ $key ]['settings'][ $setting_key ] = $options[ $setting_key ] ?? ( $setting_def['default'] ?? null );
                }
            }
        }

        return $config;
    }

    /**
     * Get presets for common pipeline configurations.
     *
     * @return array
     */
    public function get_presets(): array {
        return array(
            'minimal' => array(
                'name'        => __( 'Minimal (Fast)', 'autonomous-content-bot' ),
                'description' => __( 'Core pipeline only - fastest generation with basic quality.', 'autonomous-content-bot' ),
                'stages'      => array(),
            ),
            'balanced' => array(
                'name'        => __( 'Balanced (Recommended)', 'autonomous-content-bot' ),
                'description' => __( 'Core + quality checks + content brief - good balance of speed and quality.', 'autonomous-content-bot' ),
                'stages'      => array(
                    'enable_content_brief' => true,
                    'enable_value_gate'    => true,
                ),
            ),
            'comprehensive' => array(
                'name'        => __( 'Comprehensive', 'autonomous-content-bot' ),
                'description' => __( 'All enhancement features enabled - highest quality, slower generation.', 'autonomous-content-bot' ),
                'stages'      => array(
                    'enable_content_brief'       => true,
                    'enable_competitor_analysis' => true,
                    'enable_serp_strategy'       => true,
                    'enable_fact_checking'       => true,
                    'enable_value_gate'          => true,
                    'enable_internal_linking'    => true,
                ),
            ),
            'seo_focused' => array(
                'name'        => __( 'SEO Focused', 'autonomous-content-bot' ),
                'description' => __( 'Optimized for search engine visibility with all SEO features.', 'autonomous-content-bot' ),
                'stages'      => array(
                    'enable_content_brief'       => true,
                    'enable_competitor_analysis' => true,
                    'enable_serp_strategy'       => true,
                    'enable_internal_linking'    => true,
                    'enable_value_gate'          => true,
                ),
            ),
            'quality_first' => array(
                'name'        => __( 'Quality First', 'autonomous-content-bot' ),
                'description' => __( 'Maximum quality checks with human review workflow.', 'autonomous-content-bot' ),
                'stages'      => array(
                    'enable_content_brief'    => true,
                    'enable_fact_checking'    => true,
                    'enable_value_gate'       => true,
                    'enable_review_workflow'  => true,
                ),
            ),
        );
    }
}
