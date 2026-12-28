<?php

namespace Easy_MCP_AI\Rest_Routes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Route_Nonces {

    public static function add_to( \WP_REST_Request $request, string $route ): void {
        $request->set_header( 'X-WP-Nonce', \wp_create_nonce( 'wp_rest' ) );
        $divi = Divi_Template_Routes::nonce( $route );
        if ( null !== $divi ) {
            $request->set_header( 'X-ET-Nonce', $divi );
        }
    }

    public static function hint( string $code, string $message ): string {
        if ( false === stripos( $code . ' ' . $message, 'nonce' ) ) {
            return '';
        }
        return ' The request already carried WordPress\'s REST nonce for this user, so the route wants a nonce of its own or a logged-in browser session. No argument can supply either: a nonce copied from a browser works only in that browser\'s session. A person can do this step in the plugin\'s own screen.';
    }
}
