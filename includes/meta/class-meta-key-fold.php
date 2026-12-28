<?php
namespace Easy_MCP_AI\Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Meta_Key_Fold {

    private static $columns = array();

    private static $ascii_rules = array();

    private static $unanswered = array();

    public static function folded_onto( string $key, array $known, string $table ): ?string {
        return self::matches( $key, $known, $table, true, false )[0] ?? null;
    }

    public static function all_folded_onto( string $key, array $known, string $table ): array {
        return (array) self::matches( $key, $known, $table, false, false );
    }

    public static function strictly_folded_onto( string $key, array $known, string $table ): ?array {
        return self::matches( $key, $known, $table, false, true );
    }

    public static function begins_with( string $key, string $prefix, string $table ): bool {
        $head = mb_substr( (string) preg_replace( '/[\p{M}\p{C}]+/u', '', $key ), 0, strlen( $prefix ), 'UTF-8' );
        return $head === $prefix || null !== self::folded_onto( $head, array( $prefix ), $table );
    }

    public static function reset_request_state(): void {
        self::$columns     = array();
        self::$ascii_rules = array();
        self::$unanswered  = array();
    }

    private static function matches( string $key, array $known, string $table, bool $first, bool $strict ): ?array {
        $folded  = self::fold( $key );
        $ascii   = self::is_ascii( $key );
        $others  = array();
        $matches = array();
        foreach ( $known as $name ) {
            $name = (string) $name;
            if ( $name === $key || in_array( $name, $matches, true ) ) {
                continue;
            }
            if ( ! $ascii || ! self::is_ascii( $name ) ) {
                $others[ $name ] = $name;
            } elseif ( self::fold( $name ) === $folded ) {
                $rules = self::ascii_rules( $table );
                if ( $strict && $rules['unanswered'] ) {
                    return null;
                }
                if ( self::ascii_equal( $key, $name, $rules ) ) {
                    $matches[] = $name;
                    if ( $first ) {
                        return $matches;
                    }
                }
            }
        }
        if ( array() === $others ) {
            return $matches;
        }
        $others  = array_values( $others );
        $asked   = false;
        $matched = self::table_matches( $key, $others, $table, $asked );
        if ( null !== $matched ) {
            return array_merge( $matches, $matched );
        }
        if ( $strict && $asked ) {
            return null;
        }
        $rough = self::rough_fold( $key );
        foreach ( $others as $name ) {
            if ( self::rough_fold( $name ) === $rough ) {
                $matches[] = $name;
            }
        }
        return $matches;
    }

    private static function ascii_equal( string $a, string $b, array $rules ): bool {
        return self::by_rules( $a, $rules ) === self::by_rules( $b, $rules );
    }

    private static function by_rules( string $key, array $rules ): string {
        if ( $rules['pad'] ) {
            $key = rtrim( $key, ' ' );
        }
        return $rules['case'] ? \Easy_MCP_AI\Ascii::lower( $key ) : $key;
    }

    private static function ascii_rules( string $table ): array {
        $slot = self::slot( $table );
        if ( isset( self::$ascii_rules[ $slot ] ) ) {
            return self::$ascii_rules[ $slot ];
        }
        $asked                      = false;
        $matched                    = self::table_matches( 'a', array( 'A', 'a ' ), $table, $asked );
        self::$ascii_rules[ $slot ] = array(
            'case'       => null === $matched || in_array( 'A', $matched, true ),
            'pad'        => null === $matched || in_array( 'a ', $matched, true ),
            'unanswered' => null === $matched && $asked,
        );
        return self::$ascii_rules[ $slot ];
    }

    private static function slot( string $table ): string {
        global $wpdb;
        return ( is_object( $wpdb ) ? (string) spl_object_id( $wpdb ) : '-' ) . '|' . $table;
    }

    public static function table( string $object_type ): string {
        global $wpdb;
        $tables   = array(
            'post'    => 'postmeta',
            'comment' => 'commentmeta',
            'user'    => 'usermeta',
            'term'    => 'termmeta',
        );
        $property = $tables[ $object_type ] ?? 'postmeta';
        return is_object( $wpdb ) && ! empty( $wpdb->$property ) ? (string) $wpdb->$property : '';
    }

    public static function is_ascii( string $key ): bool {
        return 1 === preg_match( '/^[\x20-\x7E]*$/', $key );
    }

    public static function fold( string $key ): string {
        return \Easy_MCP_AI\Ascii::lower( rtrim( $key, ' ' ) );
    }

    private static function rough_fold( string $key ): string {
        if ( function_exists( 'remove_accents' ) ) {
            $key = remove_accents( $key );
        }
        return self::fold( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $key ) );
    }

    private static function table_matches( string $key, array $names, string $table, bool &$asked = false ): ?array {
        global $wpdb;
        $asked = '' !== $table && is_object( $wpdb ) && method_exists( $wpdb, 'prepare' ) && method_exists( $wpdb, 'get_row' );
        if ( ! $asked ) {
            return null;
        }
        $slot = self::slot( $table );
        if ( isset( self::$unanswered[ $slot ] ) ) {
            return null;
        }
        $column = self::column( $table );
        if ( null === $column ) {
            self::$unanswered[ $slot ] = true;
            return null;
        }
        $quiet = method_exists( $wpdb, 'suppress_errors' ) ? $wpdb->suppress_errors( true ) : null;
        try {
            $as      = "USING {$column[0]} ) COLLATE {$column[1]}";
            $params  = array();
            $columns = array();
            foreach ( array_values( $names ) as $i => $name ) {
                array_push( $params, $name, $key );
                $columns[] = "CONVERT( %s {$as} = CONVERT( %s {$as} AS m{$i}";
            }
            $select = implode( ', ', $columns );
            $flags  = $wpdb->get_row( $wpdb->prepare( "SELECT {$select}", $params ), ARRAY_N ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- two placeholders per name; the collation is the column's own, checked in column().
        } finally {
            if ( null !== $quiet ) {
                $wpdb->suppress_errors( $quiet );
            }
        }
        if ( ! is_array( $flags ) || count( $flags ) !== count( $names ) ) {
            self::$unanswered[ $slot ] = true;
            return null;
        }
        $matched = array();
        foreach ( array_values( $names ) as $i => $name ) {
            if ( '1' === (string) $flags[ $i ] ) {
                $matched[] = $name;
            }
        }
        return $matched;
    }

    private static function column( string $table ): ?array {
        global $wpdb;
        $slot = self::slot( $table );
        if ( isset( self::$columns[ $slot ] ) ) {
            return self::$columns[ $slot ];
        }
        $quiet = method_exists( $wpdb, 'suppress_errors' ) ? $wpdb->suppress_errors( true ) : null;
        try {
            $column = $wpdb->get_row( "SHOW FULL COLUMNS FROM {$table} WHERE Field = 'meta_key'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the column's collation as it is now, kept for this request only; $table is one of wpdb's own table names.
        } finally {
            if ( null !== $quiet ) {
                $wpdb->suppress_errors( $quiet );
            }
        }
        $collation = is_object( $column ) && isset( $column->Collation ) ? (string) $column->Collation : '';
        if ( 1 !== preg_match( '/^([a-z0-9]+)_[a-z0-9_]+$/i', $collation, $charset ) ) {
            return null;
        }
        self::$columns[ $slot ] = array( $charset[1], $collation );
        return self::$columns[ $slot ];
    }
}
