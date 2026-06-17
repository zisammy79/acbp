<?php
/**
 * Configure Fresco client owner membership on Parent.
 *
 * ACB_FRESCO_WP_USER=login ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_tenant_setup.php
 */

$login       = sanitize_user( (string) ( getenv( 'ACB_FRESCO_WP_USER' ) ?: '' ) );
$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );

if ( $login === '' ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'ACB_FRESCO_WP_USER required' ) ) . PHP_EOL;
    exit( 1 );
}

$user = get_user_by( 'login', $login );
if ( ! $user ) {
    echo wp_json_encode( array( 'success' => false, 'error' => 'User not found' ) ) . PHP_EOL;
    exit( 1 );
}

ACB_Client_Roles::register();
ACB_Client_Roles::assign_member( (int) $user->ID, $customer_id, ACB_Client_Roles::ROLE_OWNER );

echo wp_json_encode(
    array(
        'success'     => true,
        'user_id'     => (int) $user->ID,
        'customer_id' => $customer_id,
        'role'        => ACB_Client_Roles::ROLE_OWNER,
        'has_manage_options' => user_can( $user->ID, 'manage_options' ),
    )
) . PHP_EOL;
exit( 0 );
