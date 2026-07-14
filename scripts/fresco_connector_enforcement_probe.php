<?php
/**
 * Live Fresco connector publish enforcement probe (Parent-side).
 * Returns error codes only; never prints API keys.
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_connector_enforcement_probe.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$customer    = ACB_Customer_Manager::get( $customer_id );
if ( ! $customer || empty( $customer['site_url'] ) ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'customer_missing' ) ) . PHP_EOL;
    exit( 1 );
}

$api_key = ACB_Pairing_Manager::get_api_key_secret( $customer_id );
if ( is_wp_error( $api_key ) ) {
    echo wp_json_encode( array( 'success' => false, 'error' => $api_key->get_error_code() ) ) . PHP_EOL;
    exit( 1 );
}

$endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/acb-connector/v1/publish';
$base     = array(
    'title'   => 'ACB probe draft',
    'content' => '<p>probe</p>',
    'meta'    => array(),
);

$cases = array(
    'missing_run_id'        => $base,
    'unknown_run_id'        => array_merge( $base, array( 'meta' => array( 'acb_run_id' => 99999, 'acb_publication_auth' => 'bad' ) ) ),
    'missing_token'         => array_merge( $base, array( 'meta' => array( 'acb_run_id' => 1 ) ) ),
    'invalid_token'         => array_merge( $base, array( 'meta' => array( 'acb_run_id' => 1, 'acb_publication_auth' => 'invalid-token' ) ) ),
    'hash_mismatch'           => null,
    'wrong_customer'          => null,
    'valid_authorized_draft'  => null,
);

$auth = ACB_Article_Run::issue_publication_auth( 1, 300 );
if ( ! is_wp_error( $auth ) ) {
    $run = ACB_Article_Run::get( 1 );
    $cases['hash_mismatch'] = array(
        'title'   => 'ACB probe mismatch',
        'content' => '<p>different content than approved</p>',
        'meta'    => array(
            'acb_run_id'           => 1,
            'acb_publication_auth' => $auth['token'],
            'acb_brief_checksum'   => (string) ( $run['brief_checksum'] ?? '' ),
        ),
    );
    $cases['valid_authorized_draft'] = array(
        'title'   => 'ACB probe authorized',
        'content' => (string) ( $run['artifacts']['article_revision']['content_hash'] ?? '<p>probe authorized</p>' ),
        'meta'    => array(
            'acb_run_id'           => 1,
            'acb_publication_auth' => $auth['token'],
            'acb_brief_checksum'   => (string) ( $run['brief_checksum'] ?? '' ),
        ),
    );
}

$rows = array();
foreach ( $cases as $name => $payload ) {
    if ( $payload === null ) {
        $rows[] = array( 'case' => $name, 'skipped' => true );
        continue;
    }

    if ( $name === 'public_no_auth' ) {
        $response = wp_remote_post( $endpoint, array( 'timeout' => 15, 'headers' => array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( $payload ) ) );
    } else {
        $response = wp_remote_post(
            $endpoint,
            array(
                'timeout' => 15,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $api_key,
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode( $payload ),
            )
        );
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    $rows[] = array(
        'case'        => $name,
        'http_code'   => $code,
        'error_code'  => is_array( $body ) ? ( $body['code'] ?? null ) : null,
        'post_id'     => is_array( $body ) ? ( $body['post_id'] ?? null ) : null,
    );
}

// Public unauthenticated publish probe.
$response = wp_remote_post( $endpoint, array( 'timeout' => 15, 'headers' => array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( $base ) ) );
$body     = json_decode( wp_remote_retrieve_body( $response ), true );
$rows[]   = array(
    'case'       => 'public_no_auth',
    'http_code'  => wp_remote_retrieve_response_code( $response ),
    'error_code' => is_array( $body ) ? ( $body['code'] ?? null ) : null,
);

echo wp_json_encode( array( 'customer_id' => $customer_id, 'rows' => $rows ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;
exit( 0 );
