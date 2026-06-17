<?php
/**
 * Tenant-scoped client roles and capabilities.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Client_Roles {

    const ROLE_OWNER    = 'acbp_client_owner';
    const ROLE_EDITOR   = 'acbp_client_editor';
    const ROLE_VIEWER   = 'acbp_client_viewer';
    const ROLE_AM       = 'acbp_account_manager';
    const ROLE_PLATFORM = 'acbp_editor';
    const ROLE_ADMIN    = 'acbp_platform_admin';

    public static function register(): void {
        $client_caps = array(
            'read'                    => true,
            'acb_client_access'       => true,
            'acb_client_view_overview'=> true,
            'acb_client_view_sprint'  => true,
            'acb_client_view_articles'=> true,
            'acb_client_approve'      => false,
            'acb_client_edit_knowledge'=> false,
        );

        add_role( self::ROLE_VIEWER, 'ACBP Client Viewer', $client_caps );

        $editor_caps = $client_caps;
        $editor_caps['acb_client_edit_knowledge'] = true;
        add_role( self::ROLE_EDITOR, 'ACBP Client Editor', $editor_caps );

        $owner_caps = $editor_caps;
        $owner_caps['acb_client_approve'] = true;
        add_role( self::ROLE_OWNER, 'ACBP Client Owner', $owner_caps );

        $am_caps = array(
            'read'                         => true,
            'acb_account_manager'          => true,
            'acb_client_view_overview'     => true,
            'acb_client_view_sprint'       => true,
            'acb_client_view_articles'     => true,
            'acb_client_approve'           => true,
            'acb_client_edit_knowledge'    => true,
        );
        add_role( self::ROLE_AM, 'ACBP Account Manager', $am_caps );

        $platform_caps = array(
            'read'              => true,
            'acb_platform_ops'  => true,
            'edit_posts'        => true,
            'edit_others_posts' => true,
        );
        add_role( self::ROLE_PLATFORM, 'ACBP Editor', $platform_caps );
        add_role( self::ROLE_ADMIN, 'ACBP Platform Admin', array_merge( $platform_caps, array( 'manage_options' => false, 'acb_platform_admin' => true ) ) );
    }

    public static function assign_member( int $user_id, int $customer_id, string $role_slug ): true|WP_Error {
        if ( ! get_userdata( $user_id ) ) {
            return new WP_Error( 'acb_user_missing', 'User not found.' );
        }

        global $wpdb;
        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_MEMBERS;
        $now   = current_time( 'mysql' );

        $wpdb->replace(
            $table,
            array(
                'user_id'     => $user_id,
                'customer_id' => $customer_id,
                'role_slug'   => sanitize_key( $role_slug ),
                'created_at'  => $now,
            ),
            array( '%d', '%d', '%s', '%s' )
        );

        $user = get_userdata( $user_id );
        if ( $user && ! in_array( $role_slug, (array) $user->roles, true ) ) {
            $user->add_role( $role_slug );
        }

        return true;
    }

    public static function get_customer_ids_for_user( int $user_id ): array {
        if ( user_can( $user_id, 'manage_options' ) || user_can( $user_id, 'acb_platform_admin' ) ) {
            return array(); // Platform admins use explicit customer param with elevated checks.
        }

        global $wpdb;
        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_MEMBERS;
        $ids   = $wpdb->get_col( $wpdb->prepare( "SELECT customer_id FROM {$table} WHERE user_id = %d", $user_id ) );
        return array_map( 'intval', $ids ?: array() );
    }

    public static function user_can_access_customer( int $user_id, int $customer_id, string $capability = 'acb_client_access' ): bool {
        if ( user_can( $user_id, 'manage_options' ) || user_can( $user_id, 'acb_account_manager' ) || user_can( $user_id, 'acb_platform_admin' ) ) {
            return true;
        }

        $customer_ids = self::get_customer_ids_for_user( $user_id );
        if ( ! in_array( $customer_id, $customer_ids, true ) ) {
            return false;
        }

        return user_can( $user_id, $capability );
    }
}
