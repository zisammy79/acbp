ACB_Customer_DB::create_tables();
$customer_id = ACB_Customer_Manager::create( array( 'name' => 'Slice2D Test Customer' ) );
if ( is_wp_error( $customer_id ) ) {
    echo 'CREATE_FAILED:' . $customer_id->get_error_code() . "\n";
    return;
}
$api_key = bin2hex( random_bytes( 32 ) );
$stored = ACB_Pairing_Manager::store_api_key_secret( $customer_id, $api_key );
if ( is_wp_error( $stored ) ) {
    echo 'STORE_SECRET_FAILED:' . $stored->get_error_code() . "\n";
    return;
}
update_option( 'acb_slice2d_test_customer_id', (int) $customer_id );
$hash = hash( 'sha256', $api_key );
global $wpdb;
$table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
$wpdb->update(
    $table,
    array(
        'api_key_hash' => $hash,
        'status'       => 'active',
        'site_url'     => 'http://example.test',
        'updated_at'   => current_time( 'mysql' ),
    ),
    array( 'id' => (int) $customer_id ),
    array( '%s', '%s', '%s', '%s' ),
    array( '%d' )
);
echo "created_customer_id={$customer_id}\n";
echo "status=active\n";
echo "has_api_key_hash=yes\n";
echo "has_secret=yes\n";
