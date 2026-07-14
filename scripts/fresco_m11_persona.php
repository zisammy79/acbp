<?php
/**
 * M1.1 persona / soul layer (S1–S7).
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m11_persona.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$run_dir     = dirname( __DIR__ ) . '/runs/2026-06-19__acbp-m11-persona-seo-aeo-final';

$result = ACB_Customer_M11_Persona_Pipeline::execute( $customer_id );

$branch = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --abbrev-ref HEAD 2>/dev/null' ) );
$commit = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --short HEAD 2>/dev/null' ) );

$output = array(
    'gate'          => 'S1-S7',
    'success'       => ! is_wp_error( $result ),
    'branch'        => $branch,
    'commit'        => $commit,
    'customer_id'   => $customer_id,
    'draft_post_id' => ACB_Customer_M11_Persona_Pipeline::DRAFT_POST_ID,
    'error_code'    => is_wp_error( $result ) ? $result->get_error_code() : null,
    'error_message' => is_wp_error( $result ) ? $result->get_error_message() : null,
    'result'        => is_wp_error( $result ) ? $result->get_error_data() : $result,
);

if ( is_dir( $run_dir ) ) {
    wp_mkdir_p( $run_dir . '/evidence' );
    $evidence = array(
        'm11_seo_aeo_reader_confirmation.json' => is_wp_error( $result ) ? null : ( $result['seo_aeo_reader_after'] ?? null ),
        'persona_diagnosis_before.json'        => is_wp_error( $result ) ? null : ( $result['persona_diagnosis_before'] ?? null ),
        'persona_diff.json'                      => is_wp_error( $result ) ? null : ( $result['persona_diff'] ?? null ),
        'persona_gate_result.json'               => is_wp_error( $result ) ? null : ( $result['persona_gate'] ?? null ),
    );
    foreach ( $evidence as $name => $payload ) {
        if ( $payload !== null ) {
            file_put_contents(
                $run_dir . '/evidence/' . $name,
                wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )
            );
        }
    }
    file_put_contents(
        $run_dir . '/evidence/m11_persona_live.json',
        wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )
    );
}

echo wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
exit( is_wp_error( $result ) ? 1 : 0 );
