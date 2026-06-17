<?php
/**
 * Fresco lighthouse article run executor.
 *
 * Usage (on Parent WP via wp eval-file):
 *   ACB_FRESCO_PAYLOAD=/path/to/payload.json wp eval-file scripts/fresco_lighthouse_article_run.php
 *
 * Environment:
 *   ACB_FRESCO_PAYLOAD  path to canonical Fresco payload JSON
 *   ACB_CUSTOMER_ID     Fresco customer ID (default 6)
 *   ACB_DRY_RUN         set to 1 to process gates without publishing
 */

$payload_path = getenv( 'ACB_FRESCO_PAYLOAD' );
$customer_id  = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$dry_run      = getenv( 'ACB_DRY_RUN' ) === '1';

if ( ! $payload_path || ! is_readable( $payload_path ) ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'ACB_FRESCO_PAYLOAD missing or unreadable.' ) ) . PHP_EOL;
    exit( 1 );
}

$raw     = file_get_contents( $payload_path );
$payload = json_decode( $raw, true );
if ( ! is_array( $payload ) ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'Invalid payload JSON.' ) ) . PHP_EOL;
    exit( 1 );
}

$article = $payload['connector_publish_payload'] ?? null;
if ( ! is_array( $article ) ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'Missing connector_publish_payload.' ) ) . PHP_EOL;
    exit( 1 );
}

$roadmap_slot    = (string) ( $payload['roadmap_slot'] ?? 'M1.1' );
$brief_checksum  = (string) ( $payload['brief_checksum'] ?? '' );
$article_number  = (int) preg_replace( '/\D/', '', $roadmap_slot );

$run_id = ACB_Article_Run::create(
    array(
        'customer_id'    => $customer_id,
        'roadmap_slot'   => $roadmap_slot,
        'article_number' => $article_number,
        'brief_checksum' => $brief_checksum,
        'title'          => (string) ( $article['title'] ?? $payload['title'] ?? '' ),
        'slug'           => (string) ( $payload['slug'] ?? '' ),
        'artifacts'      => array(
            'article_brief' => array(
                'roadmap_slot'   => $roadmap_slot,
                'brief_checksum' => $brief_checksum,
                'source'         => basename( $payload_path ),
            ),
        ),
    )
);

if ( is_wp_error( $run_id ) ) {
    echo wp_json_encode( array( 'success' => false, 'error' => $run_id->get_error_message() ) ) . PHP_EOL;
    exit( 1 );
}

$pipeline_input = array(
    'title'   => $article['title'],
    'content' => $article['content'],
    'meta'    => $article['meta'] ?? array(),
    'seo'     => $payload['seo'] ?? array(),
    'brief'   => array( 'roadmap_slot' => $roadmap_slot, 'brief_checksum' => $brief_checksum ),
    'min_internal_links' => 4,
);

$processed = ACB_Article_Pipeline::process_run( (int) $run_id, $pipeline_input );
if ( is_wp_error( $processed ) ) {
    echo wp_json_encode(
        array(
            'success' => false,
            'run_id'  => $run_id,
            'stage'   => 'pipeline',
            'error'   => $processed->get_error_message(),
        ),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) . PHP_EOL;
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
    echo wp_json_encode(
        array(
            'success' => true,
            'mode'    => 'dry_run',
            'run_id'  => $run_id,
            'content_hash' => $auth['content_hash'],
        ),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) . PHP_EOL;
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
            'acb_run_id'             => (int) $run_id,
            'acb_publication_auth'   => $auth['token'],
            'acb_roadmap_slot'       => $roadmap_slot,
            'acb_brief_checksum'     => $brief_checksum,
            'acb_article_slug'       => (string) ( $payload['slug'] ?? '' ),
        )
    ),
);

$result = ACB_Remote_Connector::call_publish( $customer_id, $publish_payload );
if ( is_wp_error( $result ) ) {
    echo wp_json_encode(
        array(
            'success' => false,
            'run_id'  => $run_id,
            'stage'   => 'publish',
            'error'   => $result->get_error_message(),
        ),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) . PHP_EOL;
    exit( 1 );
}

echo wp_json_encode(
    array(
        'success'      => true,
        'run_id'       => $run_id,
        'customer_id'  => $customer_id,
        'post_id'      => (int) ( $result['post_id'] ?? 0 ),
        'status'       => (string) ( $result['post_status'] ?? 'draft' ),
        'edit_url'     => (string) ( $result['edit_url'] ?? '' ),
        'content_hash' => $auth['content_hash'],
        'title'        => $processed['title'],
    ),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
) . PHP_EOL;
exit( 0 );
