<?php
/**
 * Draft disposition for Fresco lighthouse drafts.
 *
 * ACB_DRAFT_ID=10938 ACB_ACTION=trash wp eval-file scripts/fresco_draft_disposition.php
 * Run on Fresco via remote wrapper with WP loaded.
 */

$draft_id = (int) ( getenv( 'ACB_DRAFT_ID' ) ?: 0 );
$action   = (string) ( getenv( 'ACB_ACTION' ) ?: 'mark_superseded' );

if ( $draft_id <= 0 ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'ACB_DRAFT_ID required' ) ) . PHP_EOL;
    exit( 1 );
}

$post = get_post( $draft_id );
if ( ! $post ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'Post not found' ) ) . PHP_EOL;
    exit( 1 );
}

if ( $action === 'trash' ) {
    $result = wp_trash_post( $draft_id );
    echo wp_json_encode( array( 'success' => (bool) $result, 'draft_id' => $draft_id, 'action' => 'trash' ) ) . PHP_EOL;
    exit( $result ? 0 : 1 );
}

update_post_meta( $draft_id, 'acb_superseded', 1 );
update_post_meta( $draft_id, 'acb_superseded_by_run', 1 );
update_post_meta( $draft_id, 'acb_superseded_reason', 'connector_only_adhoc_publish' );

echo wp_json_encode(
    array(
        'success'  => true,
        'draft_id' => $draft_id,
        'action'   => 'mark_superseded',
        'status'   => get_post_status( $draft_id ),
    )
) . PHP_EOL;
exit( 0 );
