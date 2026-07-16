<?php
/**
 * AEO Module - Loader
 *
 * @package    Autonomous_Content_Bot
 * @subpackage Autonomous_Content_Bot/includes/aeo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ACB_AEO_Module
 *
 * Loads all AEO submodules.
 */
class ACB_AEO_Module {

	protected static $_instance = null;

	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	private function __construct() {
		$this->load_dependencies();
		$this->init_modules();
		$this->init_virtual_robots_txt();
	}

	/**
	 * Initialize virtual robots.txt filter.
	 * Only applies when no physical robots.txt exists.
	 */
	private function init_virtual_robots_txt() {
		add_filter( 'robots_txt', array( $this, 'filter_robots_txt' ), 10, 2 );
	}

	/**
	 * Filter WordPress virtual robots.txt to add AI bot rules.
	 *
	 * @param string $output  The robots.txt output.
	 * @param bool   $public  Whether the site is public.
	 * @return string Modified robots.txt output.
	 */
	public function filter_robots_txt( string $output, bool $public ): string {
		// Only modify if site is public
		if ( ! $public ) {
			return $output;
		}

		// Check if physical robots.txt exists - if so, don't modify
		$robots_txt_path = ABSPATH . 'robots.txt';
		if ( file_exists( $robots_txt_path ) ) {
			return $output;
		}

		$options = get_option( 'acb_aeo_settings', array() );
		$virtual_robots = $options['virtual_robots_txt'] ?? array();

		// Check if virtual robots.txt is enabled
		if ( empty( $virtual_robots['enabled'] ) ) {
			return $output;
		}

		$bot_rules = $virtual_robots['bot_rules'] ?? array();
		if ( empty( $bot_rules ) ) {
			return $output;
		}

		// Build additional rules
		$additional_rules = array();
		foreach ( $bot_rules as $bot => $rule ) {
			if ( 'none' === $rule ) {
				continue;
			}
			$additional_rules[] = '';
			$additional_rules[] = '# ACB AEO - AI Bot Rule';
			$additional_rules[] = 'User-agent: ' . $bot;
			$additional_rules[] = ( 'allow' === $rule ) ? 'Allow: /' : 'Disallow: /';
		}

		if ( ! empty( $additional_rules ) ) {
			$output .= "\n" . implode( "\n", $additional_rules ) . "\n";
		}

		return $output;
	}

	private function load_dependencies() {
		$aeo_dir = plugin_dir_path( __FILE__ );
		require_once $aeo_dir . 'class-aeo-multilingual.php'; // Load first - used by others
		require_once $aeo_dir . 'class-aeo-schema.php';
		require_once $aeo_dir . 'class-aeo-faq.php';
		require_once $aeo_dir . 'class-aeo-sources.php';
		require_once $aeo_dir . 'class-acb-audit-table.php';
		require_once $aeo_dir . 'class-acb-lifecycle.php';
		require_once $aeo_dir . 'class-acb-background-crawler.php';
		require_once $aeo_dir . 'class-acb-discovery-dashboard.php';
		require_once $aeo_dir . 'class-acb-scan-suggestions.php';
		require_once $aeo_dir . 'class-acb-promotion-pack.php';
		require_once $aeo_dir . 'class-aeo-admin.php';
		require_once $aeo_dir . 'class-value-gate.php';
		require_once $aeo_dir . 'class-readability-checker.php';
		require_once $aeo_dir . 'class-aeo-llms-txt.php';
		require_once $aeo_dir . 'class-aeo-humans-txt.php';
		require_once $aeo_dir . 'class-content-gap-analyzer.php';
		require_once $aeo_dir . 'class-originality-checker.php';
		require_once $aeo_dir . 'class-review-workflow.php';
		require_once $aeo_dir . 'class-pipeline-config.php';
		require_once $aeo_dir . 'class-content-refresh-manager.php';
	}

	private function init_modules() {
		ACB_AEO_Multilingual::instance(); // Init first for language detection
		ACB_AEO_Schema::instance();
		ACB_AEO_FAQ::instance();
		ACB_AEO_Sources::instance();    // Sources/Citations block
		ACB_Background_Crawler::instance();
		ACB_Scan_Suggestions::instance();
		ACB_Promotion_Pack::instance();
		add_action( 'transition_post_status', array( $this, 'on_post_status_transition' ), 5, 3 );
		ACB_AEO_LLMS_TXT::instance();   // Serves virtual llms.txt
		ACB_AEO_HUMANS_TXT::instance(); // Serves virtual humans.txt
		ACB_Review_Workflow::instance(); // Human review workflow
		if ( is_admin() ) {
			ACB_AEO_Admin::instance();
		}
	}

	public function on_post_status_transition( string $new_status, string $old_status, WP_Post $post ): void {
		if ( $new_status !== 'publish' || $old_status === 'publish' ) {
			return;
		}
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			return;
		}
		ACB_Lifecycle::set_stage( $post->ID, ACB_Lifecycle::STAGE_PUBLISHED );
	}
}
