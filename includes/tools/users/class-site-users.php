<?php
namespace Easy_MCP_AI\Tools\Users;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Site_Users {

    public static function in_reach( int $user_id ): bool {
        if ( ! is_multisite() || get_current_user_id() === $user_id ) {
            return true;
        }
        return is_user_member_of_blog( $user_id, get_current_blog_id() )
            || current_user_can( 'manage_network_users' )
            || current_user_can( 'edit_user', $user_id );
    }

    public static function reachable( $user ) {
        return $user && self::in_reach( (int) $user->ID ) ? $user : false;
    }
}
