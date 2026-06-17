<?php
/**
 * Remote publish wrapper for customer connector publishes.
 *
 * Reads JSON from STDIN, validates it, optionally extracts
 * `connector_publish_payload` from a full artifact payload, and invokes
 * `ACB_Remote_Connector::call_publish()` for the provided customer ID.
 *
 * Environment variables:
 * - ACB_CUSTOMER_ID        required integer customer ID
 * - ACB_VALIDATE_ONLY      optional "1" to validate only without publishing
 * - ACB_RUN_ID             required for publish (Parent article run ID)
 * - ACB_PUBLICATION_TOKEN  required for publish (one-time auth from Parent run)
 * - ACB_EMERGENCY_REASON   required with ACB_EMERGENCY=1
 * - ACB_OPERATOR           required with ACB_EMERGENCY=1
 * - ACB_EMERGENCY          optional "1" for logged emergency recovery only
 *
 * EMERGENCY-ONLY: routine connector publishing must go through Parent article runs.
 */

$customer_id = (int) getenv( 'ACB_CUSTOMER_ID' );
$validate_only = getenv( 'ACB_VALIDATE_ONLY' ) === '1';
$emergency = getenv( 'ACB_EMERGENCY' ) === '1';
$run_id = (int) getenv( 'ACB_RUN_ID' );
$publication_token = (string) getenv( 'ACB_PUBLICATION_TOKEN' );
$emergency_reason = (string) getenv( 'ACB_EMERGENCY_REASON' );
$operator = (string) getenv( 'ACB_OPERATOR' );

if ( $customer_id <= 0 ) {
    echo wp_json_encode(
        array(
            'success' => false,
            'stage'   => 'bootstrap',
            'error'   => array(
                'code'    => 'missing_customer_id',
                'message' => 'ACB_CUSTOMER_ID is required.',
            ),
        ),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    ) . PHP_EOL;
    exit( 1 );
}

$raw = file_get_contents( 'php://stdin' );
if ( ! is_string( $raw ) || trim( $raw ) === '' ) {
    echo wp_json_encode(
        array(
            'success' => false,
            'stage'   => 'read_stdin',
            'error'   => array(
                'code'    => 'empty_stdin',
                'message' => 'Expected JSON on STDIN.',
            ),
        ),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    ) . PHP_EOL;
    exit( 1 );
}

$decoded = json_decode( $raw, true );
if ( ! is_array( $decoded ) ) {
    echo wp_json_encode(
        array(
            'success' => false,
            'stage'   => 'decode_json',
            'error'   => array(
                'code'    => 'invalid_json',
                'message' => function_exists( 'json_last_error_msg' ) ? json_last_error_msg() : 'JSON decode failed.',
            ),
        ),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    ) . PHP_EOL;
    exit( 1 );
}

$input_kind = 'publish_payload';
$article_data = $decoded;
if ( isset( $decoded['connector_publish_payload'] ) && is_array( $decoded['connector_publish_payload'] ) ) {
    $input_kind = 'artifact_payload';
    $article_data = $decoded['connector_publish_payload'];
}

$title = sanitize_text_field( $article_data['title'] ?? '' );
$content = $article_data['content'] ?? '';
$meta = $article_data['meta'] ?? array();

if ( $title === '' || trim( (string) $content ) === '' ) {
    echo wp_json_encode(
        array(
            'success' => false,
            'stage'   => 'validate_payload',
            'error'   => array(
                'code'    => 'invalid_payload',
                'message' => 'Payload must include non-empty title and content.',
            ),
        ),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    ) . PHP_EOL;
    exit( 1 );
}

if ( $validate_only ) {
    echo wp_json_encode(
        array(
            'success'    => true,
            'mode'       => 'validate_only',
            'input_kind' => $input_kind,
            'customer_id'=> $customer_id,
            'title'      => $title,
            'has_meta'   => is_array( $meta ) && ! empty( $meta ),
            'content_len'=> strlen( (string) $content ),
            'emergency'  => $emergency,
            'run_id'     => $run_id,
        ),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    ) . PHP_EOL;
    exit( 0 );
}

if ( $run_id <= 0 || $publication_token === '' ) {
    echo wp_json_encode(
        array(
            'success' => false,
            'stage'   => 'authorization',
            'error'   => array(
                'code'    => 'missing_parent_run',
                'message' => 'Routine publish requires ACB_RUN_ID and ACB_PUBLICATION_TOKEN from an approved Parent article run.',
            ),
        ),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    ) . PHP_EOL;
    exit( 1 );
}

if ( ! is_array( $meta ) ) {
    $meta = array();
}
$meta['acb_run_id'] = $run_id;
$meta['acb_publication_auth'] = $publication_token;
$article_data['meta'] = $meta;

if ( $emergency ) {
    $emergency_check = ACB_Publication_Gate::validate_emergency( $customer_id, $run_id, $publication_token, $emergency_reason, $operator );
    if ( is_wp_error( $emergency_check ) ) {
        echo wp_json_encode(
            array(
                'success' => false,
                'stage'   => 'emergency_gate',
                'error'   => array(
                    'code'    => $emergency_check->get_error_code(),
                    'message' => $emergency_check->get_error_message(),
                ),
            ),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        ) . PHP_EOL;
        exit( 1 );
    }
}

$result = ACB_Remote_Connector::call_publish( $customer_id, $article_data );
if ( is_wp_error( $result ) ) {
    $error_data = $result->get_error_data();
    echo wp_json_encode(
        array(
            'success'    => false,
            'stage'      => 'call_publish',
            'input_kind' => $input_kind,
            'customer_id'=> $customer_id,
            'error'      => array(
                'code'    => $result->get_error_code(),
                'message' => $result->get_error_message(),
                'status'  => is_array( $error_data ) ? ( $error_data['status'] ?? null ) : null,
            ),
        ),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    ) . PHP_EOL;
    exit( 1 );
}

echo wp_json_encode(
    array(
        'success'     => true,
        'input_kind'  => $input_kind,
        'customer_id' => $customer_id,
        'post_id'     => isset( $result['post_id'] ) ? (int) $result['post_id'] : 0,
        'status'      => (string) ( $result['post_status'] ?? '' ),
        'edit_url'    => (string) ( $result['edit_url'] ?? '' ),
        'created_at'  => (string) ( $result['created_at'] ?? '' ),
    ),
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
) . PHP_EOL;
exit( 0 );
