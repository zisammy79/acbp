<?php
/**
 * Seed Month 1 Fresco article runs from corrected briefs CSV.
 *
 * ACB_FRESCO_BRIEFS_CSV=/path/to/csv ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_month1_seed.php
 */

$csv_path = getenv( 'ACB_FRESCO_BRIEFS_CSV' );
$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );

if ( ! $csv_path || ! is_readable( $csv_path ) ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'ACB_FRESCO_BRIEFS_CSV missing' ) ) . PHP_EOL;
    exit( 1 );
}

$rows = array();
if ( ( $fh = fopen( $csv_path, 'r' ) ) !== false ) {
    $headers = fgetcsv( $fh );
    while ( ( $data = fgetcsv( $fh ) ) !== false ) {
        $rows[] = array_combine( $headers, $data );
    }
    fclose( $fh );
}

$slots = array( 1 => 'M1.1', 2 => 'M1.2', 3 => 'M1.3', 4 => 'M1.4' );
$created = array();

foreach ( $rows as $row ) {
    $num = (int) ( $row['article_number'] ?? 0 );
    if ( $num < 1 || $num > 4 ) {
        continue;
    }

    $slot = $slots[ $num ];
    $existing = ACB_Article_Run::get_for_customer( $customer_id, $slot );
    if ( ! empty( $existing ) ) {
        $created[] = array( 'roadmap_slot' => $slot, 'run_id' => (int) $existing[0]['id'], 'status' => 'exists' );
        continue;
    }

    $title = (string) ( $row['article_title'] ?? '' );
    $checksum = hash( 'sha256', wp_json_encode( $row ) );
    $run_id = ACB_Article_Run::create(
        array(
            'customer_id'    => $customer_id,
            'roadmap_slot'   => $slot,
            'article_number' => $num,
            'brief_checksum' => $checksum,
            'title'          => $title,
            'slug'           => sanitize_title( $title ),
            'artifacts'      => array(
                'article_brief' => $row,
                'research_packet' => array( 'status' => 'seeded_from_brief' ),
            ),
        )
    );

    if ( is_wp_error( $run_id ) ) {
        $created[] = array( 'roadmap_slot' => $slot, 'error' => $run_id->get_error_message() );
        continue;
    }

    if ( $num > 1 ) {
        ACB_Article_Run::update(
            (int) $run_id,
            array(
                'pipeline_status' => ACB_Article_Run::STAGE_BRIEF,
                'workflow_status' => 'pending_content',
            )
        );
    }

    $created[] = array( 'roadmap_slot' => $slot, 'run_id' => (int) $run_id, 'status' => 'created' );
}

echo wp_json_encode( array( 'success' => true, 'customer_id' => $customer_id, 'runs' => $created ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;
exit( 0 );
