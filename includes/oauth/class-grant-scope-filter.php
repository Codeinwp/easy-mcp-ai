<?php
namespace Easy_MCP_AI\OAuth;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Grant_Scope_Filter {

    public const HOOK = 'easy_mcp_ai_oauth_grant_scopes';

    public const APPROVAL = 'approval';

    public const REMEMBERED = 'remembered';

    public const TOKEN = 'token';

    public static function apply( string $scope, string $client_id, int $user_id, string $context ): string {
        $scopes = array_values( array_filter( array_map( 'trim', explode( ' ', $scope ) ) ) );
        if ( array() === $scopes || ! has_filter( self::HOOK ) ) {
            return $scope;
        }
        try {
            $kept = apply_filters( self::HOOK, $scopes, $client_id, $user_id, $context );
        } catch ( \Throwable $e ) {
            self::log( $e->getMessage() );
            return $scope;
        }
        if ( ! is_array( $kept ) ) {
            self::log( 'a callback returned ' . gettype( $kept ) . ', not an array' );
            return $scope;
        }
        return implode( ' ', self::held_among( array_values( array_filter( $kept, array( self::class, 'is_token' ) ) ), $scopes ) );
    }

    private static function is_token( $value ): bool {
        return is_string( $value ) && 1 === preg_match( '/\A[A-Za-z0-9:_\/-]+\z/', $value );
    }

    private static function held_among( array $kept, array $given ): array {
        $held = in_array( 'mcp', $given, true )
            ? array_merge( array( 'mcp' ), Scope_Map::valid_among( $kept ) )
            : array_merge( $given, Scope_Map::expand_category_scopes( Scope_Map::apply_legacy_scope_upgrades( $given ) ) );
        $out  = array();
        foreach ( $kept as $scope ) {
            if ( ! in_array( $scope, $out, true ) && Scope_Map::holds( $held, $scope ) ) {
                $out[] = $scope;
            }
        }
        return $out;
    }

    private static function log( string $what ): void {
        error_log( sprintf( 'Easy MCP AI: the %s filter was ignored: %s', self::HOOK, $what ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional debug logging
    }
}
