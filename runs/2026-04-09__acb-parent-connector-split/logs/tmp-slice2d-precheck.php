global $wpdb;
$table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
$customer = $wpdb->get_row("SELECT id, status, api_key_hash FROM {$table} WHERE api_key_hash IS NOT NULL AND api_key_hash != '' LIMIT 1", ARRAY_A);
if ( ! $customer ) {
    echo "NO_CUSTOMER\n";
    return;
}
$keys = get_option( ACB_Pairing_Manager::OPTION_API_KEYS, array() );
$has_secret = isset( $keys[ $customer["id"] ] );
echo "customer_id={$customer["id"]}\n";
echo "status={$customer["status"]}\n";
echo "has_api_key_hash=" . ( ! empty( $customer["api_key_hash"] ) ? "yes" : "no" ) . "\n";
echo "has_secret=" . ( $has_secret ? "yes" : "no" ) . "\n";
