<?php

namespace Easy_MCP_AI\Preview;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Yoast_Permalink_Cleanup {

    const ALLOWLIST_FILTER = 'Yoast\WP\SEO\allowlist_permalink_vars';

    public static function keep_this_url(): void {
        \add_filter( self::ALLOWLIST_FILTER, array( __CLASS__, 'allow_request_vars' ) );
    }

    public static function allow_request_vars( $vars ): array {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only the parameters' names are read.
        return array_merge( (array) $vars, array_map( 'strval', array_keys( $_GET ) ) );
    }
}
