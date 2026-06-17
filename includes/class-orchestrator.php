<?php
/**
 * Orchestrator Class
 *
 * Central controller that manages the content generation workflow.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Orchestrator
 *
 * Manages the agent pipeline, passing Content_State between agents.
 */
class ACB_Orchestrator {

    /**
     * Plugin options
     *
     * @var array
     */
    private $options;

    /**
     * LLM Client instance
     *
     * @var ACB_LLM_Client
     */
    private $llm_client;

    /**
     * Agent instances
     *
     * @var array
     */
    private $agents = array();

    /**
     * Constructor
     *
     * @param array $options Plugin options
     */
    public function __construct( array $options ) {
        $this->options = $options;
        $this->llm_client = new ACB_LLM_Client( $options );
        $this->initialize_agents();
    }

    /**
     * Initialize all agent instances
     */
    private function initialize_agents() {
        $this->agents = array(
            'content_analysis'    => new ACB_Content_Analysis_Agent( $this->llm_client, $this->options ),
            'topic_selection'     => new ACB_Topic_Selection_Agent( $this->llm_client, $this->options ),
            'seo_analysis'        => new ACB_SEO_Analysis_Agent( $this->llm_client, $this->options ),
            'content_brief'       => new ACB_Content_Brief_Agent( $this->llm_client, $this->options ),
            'competitor_analysis' => new ACB_Competitor_Analysis_Agent( $this->llm_client, $this->options ),
            'serp_strategy'       => new ACB_SERP_Strategy_Agent( $this->llm_client, $this->options ),
            'article_generation'  => new ACB_Article_Generation_Agent( $this->llm_client, $this->options ),
            'content_critique'    => new ACB_Content_Critique_Agent( $this->llm_client, $this->options ),
            'fact_checking'       => new ACB_Fact_Checking_Agent( $this->llm_client, $this->options ),
            'image_prompt'        => new ACB_Image_Prompt_Agent( $this->llm_client, $this->options ),
            'image_generation'    => new ACB_Image_Generation_Agent( $this->llm_client, $this->options ),
            'internal_linking'    => new ACB_Internal_Linking_Agent( $this->llm_client, $this->options ),
            'table_of_contents'   => new ACB_Table_Of_Contents_Agent( $this->llm_client, $this->options ),
            'wordpress_publisher' => new ACB_WordPress_Publisher_Agent( $this->llm_client, $this->options ),
            'analytics'           => new ACB_Analytics_Agent( $this->llm_client, $this->options ),
            'content_refresh'     => new ACB_Content_Refresh_Agent( $this->llm_client, $this->options ),
            'social_promotion'    => new ACB_Social_Promotion_Agent( $this->llm_client, $this->options ),
        );
    }

    /**
     * Run a full content generation cycle
     *
     * @param WP_Post $source_post Source post for inspiration
     * @return array Result array with 'success', 'message', and additional data
     */
    public function run_generation_cycle( WP_Post $source_post, array $customer_context = array() ) {
        acb_log( 'info', '========== Starting Generation Cycle ==========' );
        acb_log( 'info', sprintf( 'Source post: "%s" (ID: %d)', $source_post->post_title, $source_post->ID ) );

        $customer_id = isset( $customer_context['customer_id'] ) ? absint( $customer_context['customer_id'] ) : 0;
        $suggestion_id = isset( $customer_context['suggestion_id'] ) ? absint( $customer_context['suggestion_id'] ) : 0;
        $is_customer = $customer_id > 0;

        // Set initial status for UI feedback
        $this->update_run_status( __( 'Initializing content generation...', 'autonomous-content-bot' ), 'running', 'init', '' );

        // Initialize content state
        $state = new ACB_Content_State();
        $state->init_from_post( $source_post );
        $state->load_existing_titles();
        $state->is_dry_run = ! empty( $this->options['dry_run'] );

        // Propagate content language setting to state for use by all agents
        $state->content_language = $this->options['content_language'] ?? 'English';

        if ( $is_customer ) {
            $quota_check = ACB_Quota_Manager::check( $customer_id );
            if ( is_wp_error( $quota_check ) ) {
                if ( $suggestion_id > 0 ) {
                    ACB_Customer_Suggestions::update_status( $suggestion_id, ACB_Customer_Suggestions::STATUS_BLOCKED );
                }

                return array(
                    'success' => false,
                    'message' => $quota_check->get_error_message(),
                    'error'   => $quota_check->get_error_code(),
                    'blocked' => true,
                );
            }
        }

        try {
            // Phase 0: Analytics (if enabled)
            if ( ! empty( $this->options['enable_analytics'] ) ) {
                $state = $this->run_agent( 'analytics', $state );

                // Phase 0b: Content Refresh Analysis (if enabled)
                if ( ! empty( $this->options['enable_content_refresh'] ) ) {
                    $state = $this->run_agent( 'content_refresh', $state );
                }
            }

            // Phase 1: Content Analysis
            $state = $this->run_agent( 'content_analysis', $state );

            // Phase 2: Topic Selection
            $state = $this->run_agent( 'topic_selection', $state );

            // If dry run, stop here and send email
            if ( $state->is_dry_run ) {
                return $this->handle_dry_run( $state );
            }

            // Phase 3: SEO Analysis
            $state = $this->run_agent( 'seo_analysis', $state );

            // Phase 3b: Content Brief Generation (if enabled)
            if ( ! empty( $this->options['enable_content_brief'] ) ) {
                $state = $this->run_agent( 'content_brief', $state );
            }

            // Phase 3c: Competitor Analysis (if enabled)
            if ( ! empty( $this->options['enable_competitor_analysis'] ) ) {
                $state = $this->run_agent( 'competitor_analysis', $state );
            }

            // Phase 3d: SERP Feature Strategy (if enabled)
            if ( ! empty( $this->options['enable_serp_strategy'] ) ) {
                $state = $this->run_agent( 'serp_strategy', $state );
            }

            // Phase 4: Article Generation
            $state = $this->run_agent( 'article_generation', $state );

            // Phase 4a: Critique (pipeline only)
            $state = $this->run_agent( 'content_critique', $state );

            // Phase 4b: Fact-Checking & Citations (if enabled)
            if ( ! empty( $this->options['enable_fact_checking'] ) ) {
                $state = $this->run_agent( 'fact_checking', $state );
            }

            // Phase 4c: Value Gate (Quality Scanner)
            $state = $this->run_value_gate( $state );

            // Phase 5: Image Prompt Generation
            $state = $this->run_agent( 'image_prompt', $state );

            // Phase 6: Image Generation
            $state = $this->run_agent( 'image_generation', $state );

            // Phase 7: Internal Linking (if enabled)
            if ( ! empty( $this->options['enable_internal_linking'] ) ) {
                $state = $this->run_agent( 'internal_linking', $state );
            }

            // Phase 7b: Table of Contents Generation
            $state = $this->run_agent( 'table_of_contents', $state );

            if ( $is_customer ) {
                $publish_result = $this->publish_to_customer( $state, $customer_id, $suggestion_id );
                if ( is_wp_error( $publish_result ) ) {
                    throw new Exception( $publish_result->get_error_message() );
                }
            } else {
                // Phase 8: WordPress Publishing
                $state = $this->run_agent( 'wordpress_publisher', $state );

                // Phase 8b: Readability & Accessibility Analysis (save to post meta)
                $state = $this->run_readability_check( $state );

                // Phase 8c: Human Review Workflow (if enabled)
                $state = $this->check_review_workflow( $state );
            }

            // Phase 9: Social Promotion (if enabled, quality gate passed, and not pending review)
            if ( ! $is_customer ) {
                $pending_review = ! empty( $state->pending_human_review );
                if ( ! empty( $this->options['enable_social_promotion'] ) && $state->quality_gate_passed && ! $pending_review ) {
                    $state = $this->run_agent( 'social_promotion', $state );
                } elseif ( ! empty( $this->options['enable_social_promotion'] ) && ! $state->quality_gate_passed ) {
                    acb_log( 'info', 'Social promotion skipped: content did not pass quality gate' );
                } elseif ( ! empty( $this->options['enable_social_promotion'] ) && $pending_review ) {
                    acb_log( 'info', 'Social promotion skipped: content pending human review' );
                }
            }

            // Complete
            $state->complete( 'success' );

            // Update status for UI feedback
            $this->update_run_status( sprintf(
                __( 'Complete! Post "%s" created successfully.', 'autonomous-content-bot' ),
                $state->article_title
            ), 'complete', 'publish', '' );

            acb_log( 'info', '========== Generation Cycle Complete ==========' );
            acb_log( 'info', sprintf(
                'Result: Post ID %d created (%d seconds, %d total tokens)',
                $state->published_post_id,
                $state->get_duration(),
                $state->get_total_token_usage()['total_tokens']
            ) );

            return array(
                'success'     => true,
                'message'     => sprintf( 'Article "%s" created successfully', $state->article_title ),
                'post_id'     => $state->published_post_id,
                'post_url'    => $state->published_post_url,
                'token_usage' => $state->get_total_token_usage(),
                'duration'    => $state->get_duration(),
                'state'       => $state->to_array(),
            );

        } catch ( ACB_Stop_Pipeline_Exception $e ) {
            // Graceful stop - not an error
            $state->complete( 'stopped' );

            // Update status for UI feedback
            $this->update_run_status( __( 'Generation stopped: ', 'autonomous-content-bot' ) . $e->reason, 'stopped', '', '' );

            acb_log( 'info', 'Pipeline stopped gracefully: ' . $e->reason );

            return array(
                'success' => true,
                'message' => 'Generation stopped: ' . $e->reason,
                'stopped' => true,
                'reason'  => $e->reason,
                'state'   => $state->to_array(),
            );

        } catch ( Exception $e ) {
            // Error occurred
            $state->complete( 'error' );
            $state->add_error( 'orchestrator', $e->getMessage() );

            if ( $is_customer && $suggestion_id > 0 ) {
                ACB_Customer_Suggestions::update_status( $suggestion_id, ACB_Customer_Suggestions::STATUS_FAILED );
            }

            // Update status for UI feedback
            $this->update_run_status( __( 'Error: ', 'autonomous-content-bot' ) . $e->getMessage(), 'error', '', '' );

            acb_log( 'error', 'Generation cycle failed: ' . $e->getMessage() );

            return array(
                'success' => false,
                'message' => 'Generation failed: ' . $e->getMessage(),
                'error'   => $e->getMessage(),
                'state'   => $state->to_array(),
            );
        }
    }

    /**
     * Publish generated article to customer connector.
     */
    private function publish_to_customer( ACB_Content_State $state, int $customer_id, int $suggestion_id ) {
        if ( empty( $state->article_title ) || empty( $state->generated_article_html ) ) {
            return new WP_Error( 'acb_publish_invalid', 'Generated article content missing.' );
        }

        $meta = array(
            'acb_generated'    => true,
            'acb_customer_id'  => $customer_id,
            'acb_generated_at' => gmdate( 'c' ),
        );

        $run_id = absint( $state->article_run_id ?? 0 );
        $publication_token = (string) ( $state->publication_auth_token ?? '' );
        if ( $run_id > 0 && $publication_token !== '' ) {
            $meta['acb_run_id'] = $run_id;
            $meta['acb_publication_auth'] = $publication_token;
        }

        $article_data = array(
            'title'   => $state->article_title,
            'content' => $state->generated_article_html,
            'excerpt' => $state->article_excerpt,
            'meta'    => $meta,
        );

        $publish_result = ACB_Remote_Connector::call_publish( $customer_id, $article_data );
        if ( is_wp_error( $publish_result ) ) {
            if ( $suggestion_id > 0 ) {
                ACB_Customer_Suggestions::update_status( $suggestion_id, ACB_Customer_Suggestions::STATUS_FAILED );
            }
            return $publish_result;
        }

        ACB_Quota_Manager::increment( $customer_id );

        $connector_post_id      = (int) ( $publish_result['post_id'] ?? 0 );
        $connector_edit_url     = (string) ( $publish_result['edit_url'] ?? '' );
        $connector_published_at = (string) ( $publish_result['created_at'] ?? '' );

        if ( $suggestion_id > 0 ) {
            ACB_Customer_Suggestions::update_status( $suggestion_id, ACB_Customer_Suggestions::STATUS_GENERATED );
            ACB_Customer_Suggestions::update_connector_result(
                $suggestion_id,
                $connector_post_id,
                $connector_edit_url,
                $connector_published_at
            );
        }

        $state->published_post_url = $connector_edit_url;
        $state->published_post_id  = $connector_post_id;
        return $publish_result;
    }

    /**
     * Run a specific agent
     *
     * @param string            $agent_name Agent identifier
     * @param ACB_Content_State $state      Current state
     * @return ACB_Content_State Updated state
     * @throws Exception On agent failure
     */
    private function run_agent( string $agent_name, ACB_Content_State $state ): ACB_Content_State {
        if ( ! isset( $this->agents[ $agent_name ] ) ) {
            throw new Exception( sprintf( 'Unknown agent: %s', $agent_name ) );
        }

        $agent = $this->agents[ $agent_name ];

        // Update status for UI feedback
        $this->update_run_status( sprintf(
            /* translators: %s: Agent name */
            __( 'Running: %s...', 'autonomous-content-bot' ),
            $agent->get_name()
        ), 'running', $agent_name, $agent->get_name() );

        acb_log( 'info', sprintf( '--- Running %s ---', $agent->get_name() ) );

        try {
            $start_time = microtime( true );

            $state = $agent->execute( $state );

            $duration = round( microtime( true ) - $start_time, 2 );
            acb_log( 'debug', sprintf( '%s completed in %.2fs', $agent->get_name(), $duration ) );

            return $state;

        } catch ( ACB_Stop_Pipeline_Exception $e ) {
            // Re-throw to allow graceful handling
            throw $e;

        } catch ( Exception $e ) {
            acb_log( 'error', sprintf( '%s failed: %s', $agent->get_name(), $e->getMessage() ) );

            // Add context to the exception
            throw new Exception( sprintf(
                '%s failed: %s',
                $agent->get_name(),
                $e->getMessage()
            ), 0, $e );
        }
    }

    /**
     * Run the Value Gate quality scanner.
     *
     * @param ACB_Content_State $state Current state.
     * @return ACB_Content_State Updated state with quality results.
     */
    private function run_value_gate( ACB_Content_State $state ): ACB_Content_State {
        // Skip if disabled
        if ( empty( $this->options['enable_value_gate'] ) ) {
            $state->quality_gate_passed = true;
            return $state;
        }

        $this->update_run_status( __( 'Running: Quality Gate...', 'autonomous-content-bot' ), 'running', 'quality_gate', 'Quality Gate' );
        acb_log( 'info', '--- Running Value Gate (Quality Scanner) ---' );

        try {
            $value_gate = new ACB_Value_Gate( $this->options, $this->llm_client );
            $result = $value_gate->evaluate( $state );

            $state->quality_gate_result = $result;
            $state->quality_gate_passed = $result['passed'];

            // Log the result
            $value_gate->log_result( $result );

            if ( ! $result['passed'] ) {
                acb_log( 'warning', sprintf(
                    'Content did not pass quality gate (score: %d%%). Will create as draft without social promotion.',
                    $result['score_percent']
                ) );

                // Update status
                $this->update_run_status( sprintf(
                    __( 'Quality gate: %d%% (draft only, no social)', 'autonomous-content-bot' ),
                    $result['score_percent']
                ), 'running', 'quality_gate', 'Quality Gate' );
            } else {
                acb_log( 'info', sprintf( 'Quality gate passed with score: %d%%', $result['score_percent'] ) );
            }

            return $state;

        } catch ( Exception $e ) {
            acb_log( 'error', 'Value Gate error: ' . $e->getMessage() );
            // Don't fail the pipeline on quality gate errors
            $state->quality_gate_passed = true;
            return $state;
        }
    }

    /**
     * Run readability and accessibility checks, save results to post meta.
     *
     * @param ACB_Content_State $state Current state with published post.
     * @return ACB_Content_State Updated state with readability results.
     */
    private function run_readability_check( ACB_Content_State $state ): ACB_Content_State {
        // Skip if no post was published
        if ( empty( $state->published_post_id ) ) {
            return $state;
        }

        // Check if readability checker exists
        if ( ! class_exists( 'ACB_Readability_Checker' ) ) {
            return $state;
        }

        try {
            $content = $state->generated_article_html ?? '';
            if ( empty( $content ) ) {
                return $state;
            }

            acb_log( 'info', '--- Running Readability & Accessibility Check ---' );

            $checker = ACB_Readability_Checker::instance();
            $results = $checker->analyze_and_save( $state->published_post_id, $content );

            // Log results
            $checker->log_results( $results );

            // Store in state for reference
            $state->readability_results = $results;

            // Check strict mode (may affect post status)
            $aeo_options = get_option( 'acb_aeo_settings', array() );
            $gate_settings = $aeo_options['value_gate'] ?? array();

            if ( ! empty( $gate_settings['readability_strict_mode'] ) ) {
                if ( ! $checker->passes_strict_mode( $results ) ) {
                    acb_log( 'warning', 'Readability strict mode: Content failed checks, reverting to draft.' );

                    // Revert published post to draft
                    wp_update_post( array(
                        'ID'          => $state->published_post_id,
                        'post_status' => 'draft',
                    ) );

                    // Mark quality gate as failed
                    $state->quality_gate_passed = false;
                    update_post_meta( $state->published_post_id, '_acb_quality_passed', 0 );
                    update_post_meta( $state->published_post_id, '_acb_readability_failed', 1 );
                }
            }

            return $state;

        } catch ( Exception $e ) {
            acb_log( 'error', 'Readability check error: ' . $e->getMessage() );
            // Don't fail pipeline on readability errors
            return $state;
        }
    }

    /**
     * Check if content needs human review and submit if required.
     *
     * @param ACB_Content_State $state Current state with published post.
     * @return ACB_Content_State Updated state with review status.
     */
    private function check_review_workflow( ACB_Content_State $state ): ACB_Content_State {
        // Skip if no post was published
        if ( empty( $state->published_post_id ) ) {
            return $state;
        }

        // Check if review workflow is available
        if ( ! class_exists( 'ACB_Review_Workflow' ) ) {
            return $state;
        }

        try {
            $workflow = ACB_Review_Workflow::instance();

            // Check if review is required
            $quality_result = $state->quality_gate_result ?? array();
            if ( $workflow->requires_review( $state->published_post_id, $quality_result ) ) {
                acb_log( 'info', '--- Submitting to Human Review Queue ---' );

                $workflow->submit_for_review( $state->published_post_id, $quality_result );

                $state->pending_human_review = true;

                $this->update_run_status( sprintf(
                    __( 'Content submitted for human review: "%s"', 'autonomous-content-bot' ),
                    $state->article_title
                ), 'running', 'review_workflow', 'Review Workflow' );

                acb_log( 'info', sprintf( 'Post %d submitted for human review', $state->published_post_id ) );
            } else {
                $state->pending_human_review = false;
            }

            return $state;

        } catch ( Exception $e ) {
            acb_log( 'error', 'Review workflow error: ' . $e->getMessage() );
            // Don't fail pipeline on review errors
            $state->pending_human_review = false;
            return $state;
        }
    }

    /**
     * Handle dry run mode
     *
     * @param ACB_Content_State $state Current state
     * @return array Result array
     */
    private function handle_dry_run( ACB_Content_State $state ) {
        acb_log( 'info', 'Dry run mode - sending email with topics' );

        $state->complete( 'dry_run_complete' );

        // Send email to admin
        $this->send_dry_run_email( $state );

        return array(
            'success'  => true,
            'message'  => 'Dry run completed - email sent with topic suggestions',
            'dry_run'  => true,
            'topics'   => array_map( function( $t ) {
                return is_array( $t ) ? $t['topic'] : $t;
            }, $state->filtered_topics ),
            'chosen'   => $state->chosen_topic,
            'state'    => $state->to_array(),
        );
    }

    /**
     * Send dry run email with topic suggestions
     *
     * @param ACB_Content_State $state Current state
     */
    private function send_dry_run_email( ACB_Content_State $state ) {
        $admin_email = $this->options['admin_email'] ?? get_option( 'admin_email' );
        $site_name = get_bloginfo( 'name' );

        $subject = sprintf( '[%s] Content Bot - Topic Suggestions', $site_name );

        $body = "Autonomous Content Bot - Topic Suggestions\n";
        $body .= str_repeat( '=', 50 ) . "\n\n";

        $body .= "Source Inspiration:\n";
        $body .= sprintf( "- Title: %s\n", $state->source_post_title );
        $body .= sprintf( "- Word Count: %d words\n\n", $state->source_word_count );

        $body .= "Selected Topic:\n";
        $body .= sprintf( "  >> %s\n\n", $state->chosen_topic );

        $body .= "Other Approved Topics:\n";
        foreach ( $state->filtered_topics as $index => $topic ) {
            $topic_text = is_array( $topic ) ? $topic['topic'] : $topic;
            if ( $topic_text !== $state->chosen_topic ) {
                $body .= sprintf( "  %d. %s\n", $index + 1, $topic_text );
            }
        }

        $body .= "\n" . str_repeat( '-', 50 ) . "\n";
        $body .= "This is a dry run. To generate full articles, disable 'Dry Run Mode' in plugin settings.\n";
        $body .= sprintf( "Settings: %s\n", admin_url( 'admin.php?page=autonomous-content-bot' ) );

        wp_mail( $admin_email, $subject, $body );

        acb_log( 'info', sprintf( 'Dry run email sent to %s', $admin_email ) );
    }

    /**
     * Run only topic analysis (for testing)
     *
     * @param WP_Post $source_post Source post
     * @return array Result with candidate topics
     */
    public function run_topic_analysis( WP_Post $source_post ) {
        $state = new ACB_Content_State();
        $state->init_from_post( $source_post );
        $state->load_existing_titles();

        try {
            $state = $this->run_agent( 'content_analysis', $state );

            return array(
                'success'    => true,
                'topics'     => $state->candidate_topics,
                'word_count' => $state->source_word_count,
                'summary'    => $state->source_summary,
            );

        } catch ( Exception $e ) {
            return array(
                'success' => false,
                'message' => $e->getMessage(),
            );
        }
    }

    /**
     * Get LLM client (for testing)
     *
     * @return ACB_LLM_Client
     */
    public function get_llm_client(): ACB_LLM_Client {
        return $this->llm_client;
    }

    /**
     * Get agent by name (for testing)
     *
     * @param string $name Agent name
     * @return ACB_Base_Agent|null
     */
    public function get_agent( string $name ) {
        return $this->agents[ $name ] ?? null;
    }

    /**
     * Update the run status transient for UI feedback
     *
     * @param string $message Status message to display
     * @param string $status  Status type: 'running', 'complete', 'error', 'stopped'
     */
    private function update_run_status( string $message, string $status = 'running', string $stage_id = '', string $agent_name = '' ) {
        $status_data = array(
            'message'    => $message,
            'status'     => $status,
            'timestamp'  => time(),
            'stage_id'   => $stage_id,
            'agent_name' => $agent_name,
            'updated_at' => current_time( 'mysql' ),
        );
        set_transient( 'acb_run_status', $status_data, 600 ); // 10 minutes expiry
    }

    /**
     * Run content gap analysis on a competitor URL
     *
     * Chains Competitor_Analysis_Agent + SEO_Analysis_Agent to identify
     * missing keywords and topic opportunities.
     *
     * @param string $competitor_url URL to analyze
     * @return array Result with 'success', 'topics', 'keywords'
     */
    public function run_gap_analysis( string $competitor_url ): array {
        acb_log( 'info', 'Starting gap analysis for: ' . $competitor_url );

        try {
            // Initialize minimal state for analysis
            $state = new ACB_Content_State();
            $state->content_language = $this->options['content_language'] ?? 'English';

            // Fetch competitor content
            $response = wp_remote_get( $competitor_url, array(
                'timeout'    => 30,
                'user-agent' => 'Mozilla/5.0 (compatible; ACB Gap Analyzer)',
            ) );

            if ( is_wp_error( $response ) ) {
                return array(
                    'success' => false,
                    'message' => $response->get_error_message(),
                );
            }

            $html = wp_remote_retrieve_body( $response );
            if ( empty( $html ) ) {
                return array(
                    'success' => false,
                    'message' => __( 'Could not retrieve content from URL.', 'autonomous-content-bot' ),
                );
            }

            // Extract text content
            $competitor_text = wp_strip_all_tags( $html );
            $competitor_text = preg_replace( '/\s+/', ' ', $competitor_text );
            $competitor_text = substr( $competitor_text, 0, 10000 ); // Limit for API

            // Get our existing content topics
            $our_posts = get_posts( array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 50,
                'fields'         => 'ids',
            ) );

            $our_topics = array();
            foreach ( $our_posts as $post_id ) {
                $our_topics[] = get_the_title( $post_id );
            }

            // Use LLM to analyze gaps
            $system_prompt = 'You are a content strategy analyst. Analyze competitor content and identify gaps.';

            $user_prompt = sprintf(
                "Analyze this competitor content and identify content opportunities we're missing.\n\n" .
                "COMPETITOR CONTENT:\n%s\n\n" .
                "OUR EXISTING TOPICS:\n%s\n\n" .
                "Respond in JSON format:\n" .
                "{\n" .
                "  \"topics\": [\"topic 1\", \"topic 2\", ...],\n" .
                "  \"keywords\": [\"keyword 1\", \"keyword 2\", ...]\n" .
                "}\n\n" .
                "Provide 5-10 specific topic ideas and 10-15 keywords they cover that we don't.",
                $competitor_text,
                implode( "\n", array_slice( $our_topics, 0, 20 ) )
            );

            $response = $this->llm_client->chat( $system_prompt, $user_prompt );

            // Parse JSON response
            $json_match = preg_match( '/\{[\s\S]*\}/', $response, $matches );
            if ( ! $json_match ) {
                return array(
                    'success' => false,
                    'message' => __( 'Could not parse analysis results.', 'autonomous-content-bot' ),
                );
            }

            $result = json_decode( $matches[0], true );
            if ( ! $result ) {
                return array(
                    'success' => false,
                    'message' => __( 'Invalid analysis response.', 'autonomous-content-bot' ),
                );
            }

            acb_log( 'info', sprintf( 'Gap analysis found %d topics and %d keywords',
                count( $result['topics'] ?? array() ),
                count( $result['keywords'] ?? array() )
            ) );

            return array(
                'success'  => true,
                'topics'   => $result['topics'] ?? array(),
                'keywords' => $result['keywords'] ?? array(),
            );

        } catch ( Exception $e ) {
            acb_log( 'error', 'Gap analysis failed: ' . $e->getMessage() );
            return array(
                'success' => false,
                'message' => $e->getMessage(),
            );
        }
    }
}
