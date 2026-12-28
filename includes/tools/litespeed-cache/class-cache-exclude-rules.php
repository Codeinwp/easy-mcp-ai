<?php

namespace Easy_MCP_AI\Tools\LiteSpeed_Cache;

use Easy_MCP_AI\Cache\LiteSpeed_Uri_Matcher;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Cache_Exclude_Rules {

    const URIS = 'cache-exc';

    const PATTERN = '~
        \*|\.\+|[|\\\\]                          # any number of characters, alternatives, an escape
        |\.(?:/|\$$)                             # any one character: /./ and .$
        |\[\^|\][+?{]                            # a class: [^/], [abc]+
        |\[(?:[_.\-]*\w-\w)+[_.\-/%]*\](?!=)     # a class of ranges: [a-z0-9_-]
        |\(\?|\)\+(?:/|\$?$)|\)\?(?![^/]+=)      # a group: (?:new), (new)+, (new)?
        |\{\d+(?:,\d*)?\}                        # a count: {4}, {2,}
        |(?<!\.php)\?/|\?\$$                     # an optional character: /products?/, /shop/?$
    ~x';

    public static function problem( string $id, string $entry, string $stored ): ?string {
        if ( '0' === $entry ) {
            return 'is dropped by LiteSpeed, which reads 0 as an empty line';
        }
        return self::URIS === $id ? self::uri_problem( $entry, $stored ) : self::parameter_problem( $entry );
    }

    private static function uri_problem( string $entry, string $rule ): ?string {
        $home = (string) \wp_parse_url( \home_url( '/' ), PHP_URL_PATH );
        if ( '' === $rule || ( LiteSpeed_Uri_Matcher::hits( $rule, $home ) && LiteSpeed_Uri_Matcher::hits( $rule, $home . 'easy-mcp-ai-any-page/' ) ) ) {
            return sprintf( 'matches every page, so LiteSpeed would cache nothing (^%s$ is the home page alone)', $home );
        }
        if ( preg_match( '#^\^?(https?:)?//#i', $entry ) && ! preg_match( '#^/(?!/)#', $rule ) ) {
            return 'is a full address LiteSpeed does not turn into a path of this site; send the path, e.g. /shop/';
        }
        if ( preg_match( '#^\**\^(?!/)#', $rule ) ) {
            return 'never matches, as ^ stands for the start of the path, which begins with /';
        }
        if ( '' === trim( $rule, '*^$' ) || preg_match( self::PATTERN, trim( $rule, '*' ) ) || preg_match( '#\.\*$#', $rule ) ) {
            return 'never matches, as LiteSpeed compares plain text, not wildcards or regular expressions (part of the path is enough; ^ at the start and $ at the end anchor it)';
        }
        return null;
    }

    private static function parameter_problem( string $name ): ?string {
        parse_str( rawurlencode( $name ) . '=1', $read );
        if ( preg_match( '#[=&?*^|\\\\]|^/|\$$#', $name ) || array( $name ) !== array_map( 'strval', array_keys( $read ) ) ) {
            return 'never matches; send the parameter\'s name alone, as PHP reads it: utm_source for ?utm_source=x, a_b for a.b, list for list[]';
        }
        return null;
    }
}
