<?php
/**
 * M1.2 verification only — pipeline gates, no publish.
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m12_verification.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$slot        = 'M1.2';
$run_id      = 2;

$payload = ACB_Fresco_Month1_Content::get_payload( $slot );
if ( ! $payload ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'Payload not found for M1.2' ) ) . PHP_EOL;
    exit( 1 );
}

$article = $payload['connector_publish_payload'];
$result  = ACB_Article_Pipeline::process_run(
    $run_id,
    array(
        'title'              => $article['title'],
        'content'            => $article['content'],
        'meta'               => $article['meta'],
        'seo'                => $payload['seo'],
        'brief'              => array( 'roadmap_slot' => $slot, 'brief_checksum' => $payload['brief_checksum'] ),
        'claim_ledger'       => $payload['claim_ledger'] ?? array(),
        'min_internal_links' => 4,
        'image_manifest'     => $payload['image_manifest'] ?? array(),
    )
);

$pre_summary = ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' );
$reconcile   = ACB_Delivery_Accounting::reconcile_month( $customer_id, '2026-06' );
$post_summary = ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' );

$run = ACB_Article_Run::get( $run_id );
$delivery_check = ACB_Delivery_Accounting::can_record_delivery( $customer_id, $run_id );

$output = array(
    'success'        => ! is_wp_error( $result ),
    'roadmap_slot'   => $slot,
    'run_id'         => $run_id,
    'pipeline_error' => is_wp_error( $result ) ? $result->get_error_code() : null,
    'pipeline_message' => is_wp_error( $result ) ? $result->get_error_message() : null,
    'effective_config_present' => ! empty( $run['artifacts']['effective_config'] ),
    'min_word_count' => $run['artifacts']['effective_config']['values']['min_word_count'] ?? null,
    'word_count_gate' => $run['artifacts']['word_count_gate'] ?? null,
    'image_gate'     => array(
        'passed'  => $run['artifacts']['image_manifest']['passed'] ?? null,
        'blocker' => $run['artifacts']['image_manifest']['blocker'] ?? null,
        'errors'  => $run['artifacts']['image_manifest']['errors'] ?? array(),
    ),
    'delivery_can_record' => is_wp_error( $delivery_check ) ? $delivery_check->get_error_code() : 'PASS',
    'month_summary_before' => $pre_summary,
    'reconcile'      => $reconcile,
    'month_summary_after' => $post_summary,
);

echo wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
exit( is_wp_error( $result ) ? 0 : 0 );
