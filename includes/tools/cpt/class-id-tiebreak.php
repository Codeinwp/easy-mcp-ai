<?php
namespace Easy_MCP_AI\Tools\CPT;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Id_Tiebreak {

    const QUERY_VAR = 'easy_mcp_ai_id_tiebreak';

    public static function mark( array $args ): array {
        $args[ self::QUERY_VAR ] = true;
        return $args;
    }

    public static function clauses( $clauses, $query = null ) {
        if ( ! is_array( $clauses ) || ! isset( $clauses['orderby'] ) || ! is_string( $clauses['orderby'] ) || ! is_object( $query ) || ! method_exists( $query, 'get' ) || ! $query->get( self::QUERY_VAR ) ) {
            return $clauses;
        }
        $clauses['orderby'] = self::order_by( $clauses['orderby'] );
        return $clauses;
    }

    public static function order_by( string $orderby ): string {
        $clause = trim( $orderby );
        $posts  = isset( $GLOBALS['wpdb']->posts ) && is_string( $GLOBALS['wpdb']->posts ) ? $GLOBALS['wpdb']->posts : 'wp_posts';
        $id     = $posts . '.ID';
        $bare   = (string) preg_replace( "/'(?:[^'\\\\]|\\\\.)*'/s", "''", $clause );
        if ( '' === $clause || false !== stripos( $bare, 'RAND(' ) || preg_match( '/(^|[^A-Za-z0-9_])' . preg_quote( $id, '/' ) . '(?![A-Za-z0-9_])/i', $bare ) ) {
            return $orderby;
        }
        $direction = preg_match( '/\s(ASC|DESC)\s*\z/i', $clause, $m ) ? strtoupper( $m[1] ) : 'ASC';
        return $clause . ', ' . $id . ' ' . $direction;
    }
}
