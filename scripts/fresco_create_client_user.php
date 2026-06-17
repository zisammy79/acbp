<?php
/**
 * Create Parent-side Fresco client owner (no manage_options).
 *
 * ACB_CLIENT_LOGIN=fresco_owner ACB_CLIENT_EMAIL=owner@example.invalid wp eval-file scripts/fresco_create_client_user.php
 */

$login = sanitize_user( (string) ( getenv( 'ACB_CLIENT_LOGIN' ) ?: 'fresco_owner' ) );
$email = sanitize_email( (string) ( getenv( 'ACB_CLIENT_EMAIL' ) ?: 'fresco-owner@clients.invalid' ) );
$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );

$user = get_user_by( 'login', $login );
if ( ! $user ) {
    $user_id = wp_insert_user(
        array(
            'user_login' => $login,
            'user_pass'  => wp_generate_password( 24, true, true ),
            'user_email' => $email,
            'role'       => ACB_Client_Roles::ROLE_OWNER,
        )
    );
    if ( is_wp_error( $user_id ) ) {
        echo wp_json_encode( array( 'success' => false, 'error' => $user_id->get_error_message() ) ) . PHP_EOL;
        exit( 1 );
    }
} else {
    $user_id = (int) $user->ID;
    $user->set_role( ACB_Client_Roles::ROLE_OWNER );
}

ACB_Client_Roles::register();
ACB_Client_Roles::assign_member( $user_id, $customer_id, ACB_Client_Roles::ROLE_OWNER );

echo wp_json_encode(
    array(
        'success'     => true,
        'user_id'     => $user_id,
        'login'       => $login,
        'customer_id' => $customer_id,
        'role'        => ACB_Client_Roles::ROLE_OWNER,
        'has_manage_options' => user_can( $user_id, 'manage_options' ),
    )
) . PHP_EOL;
exit( 0 );
