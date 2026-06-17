<?php
/**
 * Run a Month 1 Fresco article (M1.2–M1.4) through Parent pipeline.
 *
 * ACB_ROADMAP_SLOT=M1.2 ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_month1_article_run.php
 */

$slot        = (string) ( getenv( 'ACB_ROADMAP_SLOT' ) ?: '' );
$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$dry_run     = getenv( 'ACB_DRY_RUN' ) === '1';

if ( ! preg_match( '/^M1\.[2-4]$/', $slot ) ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'ACB_ROADMAP_SLOT must be M1.2, M1.3, or M1.4' ) ) . PHP_EOL;
    exit( 1 );
}

$payload = ACB_Fresco_Month1_Content::get_payload( $slot );
if ( ! $payload ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'Payload not found for slot.' ) ) . PHP_EOL;
    exit( 1 );
}

$existing = ACB_Article_Run::get_for_customer( $customer_id, $slot );
$run_id   = ! empty( $existing ) ? (int) $existing[0]['id'] : 0;

if ( $run_id > 0 ) {
    $run = ACB_Article_Run::get( $run_id );
    if (
        $run
        && (string) $run['brief_checksum'] !== (string) $payload['brief_checksum']
        && in_array( (string) ( $run['workflow_status'] ?? '' ), array( 'pending_content', 'seeded' ), true )
    ) {
        ACB_Article_Run::update( $run_id, array( 'brief_checksum' => (string) $payload['brief_checksum'] ) );
    }
}

if ( $run_id <= 0 ) {
    $article = $payload['connector_publish_payload'];
    $run_id  = ACB_Article_Run::create(
        array(
            'customer_id'    => $customer_id,
            'roadmap_slot'   => $slot,
            'article_number' => (int) preg_replace( '/\D/', '', $slot ),
            'brief_checksum' => (string) $payload['brief_checksum'],
            'title'          => (string) $article['title'],
            'slug'           => (string) $payload['slug'],
        )
    );
    if ( is_wp_error( $run_id ) ) {
        echo wp_json_encode( array( 'success' => false, 'error' => $run_id->get_error_message() ) ) . PHP_EOL;
        exit( 1 );
    }
}

$article   = $payload['connector_publish_payload'];
$processed = ACB_Article_Pipeline::process_run(
    (int) $run_id,
    array(
        'title'              => $article['title'],
        'content'            => $article['content'],
        'meta'               => $article['meta'],
        'seo'                => $payload['seo'],
        'brief'              => array( 'roadmap_slot' => $slot, 'brief_checksum' => $payload['brief_checksum'] ),
        'claim_ledger'       => $payload['claim_ledger'] ?? array(),
        'min_internal_links' => 4,
    )
);

if ( is_wp_error( $processed ) ) {
    echo wp_json_encode( array( 'success' => false, 'run_id' => $run_id, 'error' => $processed->get_error_message() ) ) . PHP_EOL;
    exit( 1 );
}

$approved = ACB_Article_Run::approve( (int) $run_id, 0 );
if ( is_wp_error( $approved ) ) {
    echo wp_json_encode( array( 'success' => false, 'run_id' => $run_id, 'error' => $approved->get_error_message() ) ) . PHP_EOL;
    exit( 1 );
}

$auth = ACB_Article_Run::issue_publication_auth( (int) $run_id, 7200 );
if ( is_wp_error( $auth ) ) {
    echo wp_json_encode( array( 'success' => false, 'run_id' => $run_id, 'error' => $auth->get_error_message() ) ) . PHP_EOL;
    exit( 1 );
}

if ( $dry_run ) {
    echo wp_json_encode( array( 'success' => true, 'mode' => 'dry_run', 'run_id' => (int) $run_id, 'roadmap_slot' => $slot ) ) . PHP_EOL;
    exit( 0 );
}

$publish_payload = array(
    'title'      => $processed['title'],
    'content'    => $processed['content'],
    'excerpt'    => $article['excerpt'] ?? '',
    'categories' => $article['categories'] ?? array( 'מאמרים' ),
    'meta'       => array_merge(
        $processed['meta'],
        array(
            'acb_run_id'           => (int) $run_id,
            'acb_publication_auth' => $auth['token'],
            'acb_roadmap_slot'     => $slot,
            'acb_brief_checksum'   => $payload['brief_checksum'],
            'acb_article_slug'     => $payload['slug'],
        )
    ),
);

$result = ACB_Remote_Connector::call_publish( $customer_id, $publish_payload );
if ( is_wp_error( $result ) ) {
    echo wp_json_encode( array( 'success' => false, 'run_id' => $run_id, 'error' => $result->get_error_message() ) ) . PHP_EOL;
    exit( 1 );
}

echo wp_json_encode(
    array(
        'success'      => true,
        'roadmap_slot' => $slot,
        'run_id'       => (int) $run_id,
        'customer_id'  => $customer_id,
        'post_id'      => (int) ( $result['post_id'] ?? 0 ),
        'status'       => (string) ( $result['post_status'] ?? 'draft' ),
        'content_hash' => $auth['content_hash'],
        'edit_url'     => (string) ( $result['edit_url'] ?? '' ),
    ),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
) . PHP_EOL;
exit( 0 );
