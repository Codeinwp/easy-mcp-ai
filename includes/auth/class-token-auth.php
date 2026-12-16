<?php
namespace Easy_MCP_AI\Auth;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Token_Auth {
    private $token_manager;

    public function __construct( Token_Manager $token_manager ) {
        $this->token_manager = $token_manager;
    }

    public function authenticate( \WP_REST_Request $request ) {
        $auth_header = $request->get_header( 'authorization' );
        if ( empty( $auth_header ) ) {
            return new \WP_Error( 'no_auth', __( 'Missing Authorization header.', 'easy-mcp-ai' ) );
        }
        if ( 0 !== stripos( $auth_header, 'Bearer ' ) ) {
            return new \WP_Error( 'invalid_auth', __( 'Authorization header must use Bearer scheme.', 'easy-mcp-ai' ) );
        }
        $raw_token = substr( $auth_header, 7 );
        if ( empty( $raw_token ) ) {
            return new \WP_Error( 'empty_token', __( 'Bearer token is empty.', 'easy-mcp-ai' ) );
        }
        $token = $this->token_manager->validate_token( $raw_token );
        if ( false === $token ) {
            $reason = $this->token_manager->get_last_validation_error();
            if ( \is_wp_error( $reason ) && in_array( $reason->get_error_code(), array( Token_Manager::ERROR_SITE_MISMATCH, Token_Manager::ERROR_UNREADABLE ), true ) ) {
                return $reason;
            }
            return new \WP_Error( 'invalid_token', __( 'Invalid or expired token.', 'easy-mcp-ai' ) );
        }
        if ( ! Connect_Policy::owner_may_use( (int) $token['wp_user_id'], Token_Manager::issuing_channels( $token ) ) ) {
            return new \WP_Error( 'invalid_token', __( 'The account this key acts as may no longer connect AI clients to this site.', 'easy-mcp-ai' ) );
        }
        return array( 'token_id' => (int) $token['id'], 'wp_user_id' => (int) $token['wp_user_id'] );
    }

    public function check_ip_allowed( $ip = null ) {
        return $this->is_ip_allowed( $ip );
    }

    private function is_ip_allowed( $ip = null ) {
        $whitelist_raw = \Easy_MCP_AI\Config::get( 'easy_mcp_ai_ip_whitelist', '' );
        if ( empty( trim( $whitelist_raw ) ) ) {
            return true;
        }
        $cache_key = 'ip_wl_' . substr( md5( $whitelist_raw ), 0, 12 );
        $entries   = \wp_cache_get( $cache_key, 'easy_mcp_ai' );
        if ( false === $entries ) {
            $entries = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $whitelist_raw ) ) );
            \wp_cache_set( $cache_key, $entries, 'easy_mcp_ai', 300 );
        }
        if ( null === $ip ) {
            $ip = (string) \Easy_MCP_AI\Client_IP::get();
        }
        if ( \Easy_MCP_AI\Client_IP::matches_any( (string) $ip, $entries ) ) {
            return true;
        }
        return true === \Easy_MCP_AI\Config::get( 'ip_whitelist_allow_providers' )
            && array() !== array_filter( $entries, array( \Easy_MCP_AI\Client_IP::class, 'is_ip_or_cidr' ) )
            && \Easy_MCP_AI\Provider_IPs\Ranges::matches( (string) $ip );
    }
}
