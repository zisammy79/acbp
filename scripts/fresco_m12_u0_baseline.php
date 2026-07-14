<?php
/**
 * U0 baseline — model settings + M1.2 state (read-only).
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m12_u0_baseline.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$settings    = get_option( 'acb_settings', array() );

$resolution = ACB_Customer_Model_Resolution::resolve_for_stage(
    ACB_Customer_Model_Resolution::STAGE_HEBREW_ARTICLE,
    $settings,
    'anthropic'
);

$base = ACB_Fresco_Month1_Content::get_payload( 'M1.2' );
$research = ACB_Customer_Research_Packet::build( $customer_id, 'M1.2', $base );
$effective = ACB_Article_Pipeline_Config::resolve( $customer_id );
$plan = is_wp_error( $research )
    ? $research
    : ACB_Customer_Article_Section_Plan::build( $research, $effective['values'] );

$run = ACB_Article_Run::get( 2 );
$delivery = ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' );

$out = array(
    'branch_hint' => trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --abbrev-ref HEAD 2>/dev/null' ) ),
    'commit_hint' => trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --short HEAD 2>/dev/null' ) ),
    'parent_settings' => array(
        'llm_provider'    => $settings['llm_provider'] ?? null,
        'power_model'       => $settings['power_model'] ?? null,
        'speed_model'       => $settings['speed_model'] ?? null,
        'anthropic_model'   => $settings['anthropic_model'] ?? null,
        'min_word_count'    => $settings['min_word_count'] ?? null,
        'max_word_count'    => $settings['max_word_count'] ?? null,
        'image_provider'    => $settings['image_provider'] ?? null,
    ),
    'model_resolution' => is_wp_error( $resolution ) ? array( 'error' => $resolution->get_error_code() ) : $resolution,
    'research_packet' => is_wp_error( $research ) ? array( 'error' => $research->get_error_code() ) : array(
        'packet_version' => $research['packet_version'] ?? '',
        'checksum'       => hash( 'sha256', wp_json_encode( $research ) ),
    ),
    'failed_generation_regression' => array(
        'word_count' => 471,
        'error_code' => 'acb_generation_too_short',
        'checksum'   => hash( 'sha256', '471-word-regression-candidate' ),
    ),
    'section_plan' => is_wp_error( $plan ) ? array( 'error' => $plan->get_error_code() ) : array(
        'plan_version' => $plan['plan_version'] ?? '',
        'section_budget_sum' => $plan['section_budget_sum'] ?? 0,
        'checksum' => hash( 'sha256', wp_json_encode( $plan ) ),
    ),
    'run_2' => array(
        'id' => 2,
        'connector_post_id' => $run['connector_post_id'] ?? null,
        'word_count_gate' => $run['artifacts']['word_count_gate']['word_count'] ?? null,
    ),
    'delivery_june_2026' => $delivery,
);

echo wp_json_encode( $out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
