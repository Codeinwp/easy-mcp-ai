<?php
namespace Easy_MCP_AI\Meta;

use Easy_MCP_AI\Database_Read;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Meta_Key_Rule {

    const RULE_DENIES = 'A plugin or theme set its own rule for the %1$s meta key "%2$s", and it does not let this account change it on %1$s %3$d. Nothing was changed.';

    const WORDPRESS_DENIES = 'WordPress does not let this account change the %1$s meta key "%2$s" on %1$s %3$d (%4$s). Nothing was changed.';

    const RULE_DENIES_LOOKALIKE = 'The database reads this key as the %1$s meta key "%2$s", and a plugin or theme set its own rule for that key that does not let this account change it on %1$s %3$d. Nothing was changed.';

    const WORDPRESS_DENIES_LOOKALIKE = 'The database reads this key as the %1$s meta key "%2$s", and WordPress does not let this account change that key on %1$s %3$d (%4$s). Nothing was changed.';

    const PROTECTED_LOOKALIKE = 'The database reads this key as the %1$s meta key "%2$s", a protected key nothing registers, which only an administrator may change on %1$s %3$d. Nothing was changed.';

    const PROTECTED_LOOKALIKE_ALLOWLIST = 'The database reads this key as the %1$s meta key "%2$s", a protected key nothing registers, which only an administrator may change on %1$s %3$d, once allowlisted. Nothing was changed.';

    const LOOKALIKES_UNANSWERED = 'The database could not be asked which stored %1$s meta keys it reads "%2$s" as, so the key cannot be checked against their rules on %1$s %3$d. Nothing was changed.';

    const MAX_PASSES = 8;

    const BRAND_HOLD = "\x1A";

    const SCRUBBED_KEY = '"%2$s" (partly hidden)';

    const SCRUBBED_NOTE = 'The key is shown as every error message is: file paths and internal addresses are replaced, and a stack trace is removed with all that follows it. As sent, the key is %d characters long.';

    public static function refusal( string $format, array $parts ): \RuntimeException {
        $parts   = array_map( 'strval', $parts );
        $sent    = $parts[1];
        $shown   = self::scrubbed( $sent );
        $message = vsprintf( $format, $parts );
        if ( $shown === $sent && self::is_stable( $message ) ) {
            if ( \Easy_MCP_AI\MCP\Refusal_Text::fits( $message ) ) {
                return new \RuntimeException( $message );
            }
            return new \Easy_MCP_AI\MCP\Detailed_Runtime_Error( \Easy_MCP_AI\MCP\Refusal_Text::fit( $format, $parts, 1 ), $message );
        }
        $format   = str_replace( '"%2$s"', self::SCRUBBED_KEY, $format );
        $parts[1] = $shown;
        if ( ! self::is_stable( vsprintf( $format, $parts ) ) ) {
            $parts[1] = '…';
        }
        $message = vsprintf( $format, $parts );
        $short   = \Easy_MCP_AI\MCP\Refusal_Text::fits( $message ) ? $message : \Easy_MCP_AI\MCP\Refusal_Text::fit( $format, $parts, 1 );
        return new \Easy_MCP_AI\MCP\Detailed_Runtime_Error( $short, $message . ' ' . sprintf( self::SCRUBBED_NOTE, mb_strlen( $sent, 'UTF-8' ) ) );
    }

    private static function scrubbed( string $key ): string {
        if ( false !== strpos( $key, self::BRAND_HOLD ) ) {
            return '…';
        }
        $text = $key;
        for ( $pass = 0; $pass < self::MAX_PASSES; $pass++ ) {
            $held = str_replace( 'Easy MCP AI', self::BRAND_HOLD, $text );
            try {
                $quoted = (string) \Easy_MCP_AI\MCP\Server::sanitize_error_message( '"' . $held . '"', PHP_INT_MAX );
            } catch ( \Throwable $e ) {
                return '…';
            }
            if ( '' === $quoted || '"' !== $quoted[0] ) {
                return '…';
            }
            $next = substr( $quoted, 1 );
            $next = '"' === substr( $next, -1 ) ? substr( $next, 0, -1 ) : $next;
            if ( $next === $held ) {
                return str_replace( self::BRAND_HOLD, 'Easy MCP AI', $next );
            }
            $text = $next;
        }
        return '…';
    }

    private static function is_stable( string $text ): bool {
        try {
            return \Easy_MCP_AI\MCP\Server::sanitize_error_message( $text, PHP_INT_MAX ) === \Easy_MCP_AI\Config::brand( $text );
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    public static function denial( string $type, int $id, string $key, string $cap, bool $claimed, bool $lookalike = false ): \RuntimeException {
        if ( $claimed && current_user_can( "edit_{$type}", $id ) ) {
            return self::refusal( $lookalike ? self::RULE_DENIES_LOOKALIKE : self::RULE_DENIES, array( $type, $key, $id ) );
        }
        return self::refusal( $lookalike ? self::WORDPRESS_DENIES_LOOKALIKE : self::WORDPRESS_DENIES, array( $type, $key, $id, $cap ) );
    }

    public static function lookalike_denial( string $type, string $subtype, int $id, string $key, string $cap, ?callable $unclaimed_protected = null ): ?\RuntimeException {
        $lookalikes = self::lookalikes( $type, $subtype, $id, $key, $cap );
        if ( null === $lookalikes ) {
            return self::refusal( self::LOOKALIKES_UNANSWERED, array( $type, $key, $id ) );
        }
        foreach ( $lookalikes as $other ) {
            if ( null !== $unclaimed_protected && ! self::is_claimed( $type, $subtype, $other ) && is_protected_meta( $other, $type ) ) {
                $refusal = $unclaimed_protected( $other );
                if ( null === $refusal ) {
                    continue;
                }
                return $refusal;
            }
            if ( current_user_can( $cap, $id, $other ) ) {
                continue;
            }
            $claimed = self::is_claimed( $type, $subtype, $other );
            if ( ! $claimed && is_protected_meta( $other, $type ) ) {
                $refusal = self::admin_only( $type, $id, $other );
                if ( null === $refusal ) {
                    continue;
                }
                return $refusal;
            }
            return self::denial( $type, $id, $other, $cap, $claimed, true );
        }
        return null;
    }

    private static function admin_only( string $type, int $id, string $other ): ?\RuntimeException {
        return current_user_can( 'manage_options' ) ? null : self::refusal( self::PROTECTED_LOOKALIKE, array( $type, $other, $id ) );
    }

    public static function lookalikes( string $type, string $subtype, int $id, string $key, ?string $cap = null ): ?array {
        $claimed = array();
        if ( function_exists( 'get_registered_meta_keys' ) ) {
            foreach ( array( $subtype, '' ) as $registered_for ) {
                foreach ( array_keys( (array) get_registered_meta_keys( $type, $registered_for ) ) as $name ) {
                    $claimed[] = (string) $name;
                }
            }
        }
        $claimed = array_merge( $claimed, self::filtered_keys( $type, $subtype, 'auth' ) );
        $table   = Meta_Key_Fold::table( $type );
        $asked   = false;
        $rows    = self::rows_matching( $type, $id, $key, $asked );
        if ( null === $rows ) {
            return null;
        }
        if ( $asked ) {
            $claimed = array_values( array_diff( array_unique( $claimed ), $rows ) );
            if ( null !== $cap ) {
                $ascii   = Meta_Key_Fold::is_ascii( $key );
                $claimed = array_values(
                    array_filter(
                        $claimed,
                        static function ( string $name ) use ( $ascii, $cap, $id ): bool {
                            return ( $ascii && Meta_Key_Fold::is_ascii( $name ) ) || ! current_user_can( $cap, $id, $name );
                        }
                    )
                );
            }
            $found = Meta_Key_Fold::strictly_folded_onto( $key, $claimed, $table );
            if ( null === $found ) {
                return null;
            }
        } else {
            $known = $claimed;
            if ( function_exists( 'get_metadata' ) ) {
                $stored = get_metadata( $type, $id );
                foreach ( is_array( $stored ) ? array_keys( $stored ) : array() as $name ) {
                    $known[] = (string) $name;
                }
            }
            $found = Meta_Key_Fold::all_folded_onto( $key, array_values( array_unique( $known ) ), $table );
        }
        foreach ( $rows as $row ) {
            if ( $row !== $key && ! in_array( $row, $found, true ) ) {
                $found[] = $row;
            }
        }
        return $found;
    }

    public static function delete_refusal( int $post_id, string $type, string $key, callable $refusal ): ?string {
        $lookalikes = self::lookalikes( 'post', $type, $post_id, $key, 'delete_post_meta' );
        if ( null === $lookalikes ) {
            return sprintf( '"%s" was not deleted: the database did not answer which of the post\'s keys it matches.', $key );
        }
        foreach ( array_merge( array( $key ), $lookalikes ) as $name ) {
            $refused = $refusal( $type, $name, true );
            if ( null !== $refused ) {
                return $refused;
            }
        }
        return null;
    }

    public static function filtered_keys( string $type, string $subtype, string $family ): array {
        $keys     = array();
        $prefixes = array( "{$family}_{$type}_meta_" );
        if ( 'auth' === $family ) {
            $prefixes[] = "auth_{$type}_{$subtype}_meta_";
        }
        $suffix   = "_for_{$subtype}";
        foreach ( array_keys( (array) ( $GLOBALS['wp_filter'] ?? array() ) ) as $hook ) {
            $hook = (string) $hook;
            foreach ( $prefixes as $prefix ) {
                if ( 0 !== strpos( $hook, $prefix ) || strlen( $hook ) === strlen( $prefix ) || ! has_filter( $hook ) ) {
                    continue;
                }
                $name   = substr( $hook, strlen( $prefix ) );
                $keys[] = $name;
                if ( strlen( $name ) > strlen( $suffix ) && substr( $name, -strlen( $suffix ) ) === $suffix ) {
                    $keys[] = substr( $name, 0, -strlen( $suffix ) );
                }
            }
        }
        return $keys;
    }

    private static function rows_matching( string $type, int $id, string $key, bool &$asked = false ): ?array {
        global $wpdb;
        $table = Meta_Key_Fold::table( $type );
        $asked = '' !== $table && is_object( $wpdb ) && method_exists( $wpdb, 'prepare' ) && method_exists( $wpdb, 'get_col' );
        if ( ! $asked ) {
            return array();
        }
        $column = 'user' === $type ? 'user_id' : $type . '_id';
        $quiet  = method_exists( $wpdb, 'suppress_errors' ) ? $wpdb->suppress_errors( true ) : null;
        $read   = new Database_Read( $wpdb );
        try {
            $rows = $wpdb->get_col( $wpdb->prepare( "SELECT meta_key FROM {$table} WHERE {$column} = %d AND meta_key = %s", $id, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table's own comparison is the point; $table and $column are wpdb's own names.
        } finally {
            if ( null !== $quiet ) {
                $wpdb->suppress_errors( $quiet );
            }
        }
        if ( $read->failed() || ! is_array( $rows ) ) {
            return null;
        }
        return array_values( array_map( 'strval', $rows ) );
    }

    public static function subtype_of( string $object_type, int $object_id, string $fallback ): string {
        return function_exists( 'get_object_subtype' ) ? (string) get_object_subtype( $object_type, $object_id ) : $fallback;
    }

    public static function is_claimed( string $object_type, string $subtype, string $key ): bool {
        if ( function_exists( 'get_registered_meta_keys' ) ) {
            foreach ( array( $subtype, '' ) as $registered_for ) {
                if ( isset( get_registered_meta_keys( $object_type, $registered_for )[ $key ] ) ) {
                    return true;
                }
            }
        }
        $hooks = array(
            "auth_{$object_type}_meta_{$key}_for_{$subtype}",
            "auth_{$object_type}_meta_{$key}",
            "auth_{$object_type}_{$subtype}_meta_{$key}",
        );
        foreach ( $hooks as $hook ) {
            if ( has_filter( $hook ) ) {
                return true;
            }
        }
        return false;
    }
}
