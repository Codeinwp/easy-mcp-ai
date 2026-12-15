<?php
namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\Database_Read;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Created_Objects {

    const LIMIT = 10;

    const INCIDENTAL_POST_TYPES = array( 'revision', 'customize_changeset' );

    const INSERT = '/^\s*insert\s+(?:(?:low_priority|delayed|high_priority|ignore)\s+)*(?:into\s+)?`?([^`\s(]+)`?/i';

    private static $open = 0;

    const ON_DUPLICATE = '/\bon\s+duplicate\s+key\s+update\b/i';

    private static $rows = array();

    private static $pending = null;

    private static $origins = array();

    public static function start(): int {
        if ( 0 === self::$open ) {
            \add_filter( 'query', array( self::class, 'note' ), PHP_INT_MAX );
        }
        ++self::$open;
        self::$origins[] = (int) \get_current_blog_id();
        self::settle();
        return count( self::$rows );
    }

    public static function stop(): void {
        if ( self::$open <= 0 ) {
            return;
        }
        --self::$open;
        array_pop( self::$origins );
        if ( 0 === self::$open ) {
            \remove_filter( 'query', array( self::class, 'note' ), PHP_INT_MAX );
            self::$rows    = array();
            self::$pending = null;
        }
    }

    public static function note( $query ) {
        self::settle();
        if ( is_string( $query ) && preg_match( self::INSERT, $query, $m ) ) {
            $kind          = self::table_kind( $m[1] );
            self::$pending = null === $kind ? null : $kind + array(
                'query'  => $query,
                'upsert' => 1 === preg_match( self::ON_DUPLICATE, $query ),
            );
        }
        return $query;
    }

    public static function since( int $mark ): array {
        self::settle();
        $origin = (int) ( end( self::$origins ) ?: \get_current_blog_id() );
        $found  = array();
        $seen   = array();
        foreach ( array_slice( self::$rows, $mark ) as $row ) {
            $key = $row['kind'] . ':' . $row['table'] . ':' . $row['id'];
            if ( isset( $seen[ $key ] ) ) {
                continue;
            }
            $seen[ $key ] = true;
            $object       = self::read( $row );
            if ( null !== $object ) {
                $found[] = self::readable( $object, $row ) ? $object + array( 'origin' => $origin ) : self::unnamed( $object['kind'], $origin );
            }
        }
        $named = array_filter(
            $found,
            static function ( array $object ): bool {
                return $object['id'] > 0;
            }
        );
        return array_merge( array_values( $named ), array_values( array_diff_key( $found, $named ) ) );
    }

    public static function stored_post( int $id ): bool {
        global $wpdb;
        self::settle();
        $table = is_object( $wpdb ) ? (string) ( $wpdb->posts ?? '' ) : '';
        foreach ( self::$rows as $row ) {
            if ( 'post' === $row['kind'] && $id === $row['id'] && $table === $row['table'] ) {
                return true;
            }
        }
        return false;
    }

    public static function describe( array $objects ): string {
        $shown = array_values(
            array_filter(
                $objects,
                static function ( array $object ): bool {
                    return $object['id'] > 0;
                }
            )
        );
        $names = array();
        foreach ( array_slice( $shown, 0, self::LIMIT ) as $object ) {
            $names[] = self::name( $object );
        }
        $more = count( $objects ) - count( $names );
        if ( $more > 0 ) {
            $names[] = array() !== $names ? sprintf( '%d more', $more ) : ( 1 === $more ? 'an object you cannot read' : sprintf( '%d objects you cannot read', $more ) );
        }
        if ( count( $names ) < 2 ) {
            return (string) ( $names[0] ?? '' );
        }
        $last = array_pop( $names );
        return implode( ', ', $names ) . ' and ' . $last;
    }

    public static function name( array $object ): string {
        if ( $object['id'] < 1 ) {
            return 'an object you cannot read';
        }
        $about = array_values( array_filter( array( $object['type'], $object['status'] ), 'strlen' ) );
        $name  = $object['kind'] . ' ' . $object['id'] . ( $about ? ' (' . implode( ', ', $about ) . ')' : '' );
        return $object['site'] !== $object['origin'] ? sprintf( '%1$s on site %2$d', $name, $object['site'] ) : $name;
    }

    private static function settle(): void {
        global $wpdb;
        $row = self::$pending;
        if ( null === $row || ! is_object( $wpdb ) || ( $wpdb->last_query ?? null ) !== $row['query'] ) {
            return;
        }
        self::$pending = null;
        if ( '' !== (string) ( $wpdb->last_error ?? '' ) || ( $row['upsert'] && 1 !== (int) ( $wpdb->rows_affected ?? 0 ) ) ) {
            return;
        }
        $id = self::last_insert_id();
        if ( $id > 0 ) {
            self::$rows[] = array(
                'kind'       => $row['kind'],
                'id'         => $id,
                'table'      => $row['table'],
                'taxonomies' => $row['taxonomies'],
                'site'       => $row['site'],
            );
        }
    }

    private static function last_insert_id(): int {
        global $wpdb;
        $connection = $wpdb->dbh ?? null;
        if ( $connection instanceof \mysqli ) {
            return (int) \mysqli_insert_id( $connection );
        }
        return (int) ( $wpdb->insert_id ?? 0 );
    }

    private static function table_kind( string $table ): ?array {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return null;
        }
        $kinds = array(
            'post'    => 'posts',
            'term'    => 'terms',
            'comment' => 'comments',
            'user'    => 'users',
        );
        foreach ( $kinds as $kind => $property ) {
            if ( isset( $wpdb->$property ) && $table === $wpdb->$property ) {
                return array(
                    'kind'       => $kind,
                    'table'      => $table,
                    'taxonomies' => (string) ( $wpdb->term_taxonomy ?? '' ),
                    'site'       => (int) \get_current_blog_id(),
                );
            }
        }
        return null;
    }

    private static function read( array $row ): ?array {
        global $wpdb;
        $object = array(
            'kind'   => $row['kind'],
            'id'     => $row['id'],
            'type'   => '',
            'status' => '',
            'site'   => $row['site'],
        );
        $read   = new Database_Read( $wpdb );
        $stored = $wpdb->get_row( self::statement( $row ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- statement() prepares it; the stored row is the answer, past every cache.
        if ( $read->failed() ) {
            return $object;
        }
        if ( ! is_object( $stored ) ) {
            return null;
        }
        $object['type']   = (string) ( $stored->type ?? '' );
        $object['status'] = (string) ( $stored->status ?? '' );
        if ( 'post' === $row['kind'] && in_array( $object['type'], self::INCIDENTAL_POST_TYPES, true ) ) {
            return null;
        }
        return $object;
    }

    private static function readable( array $object, array $row ): bool {
        $switch = $row['site'] !== (int) \get_current_blog_id() && function_exists( 'switch_to_blog' );
        if ( $switch ) {
            \switch_to_blog( $row['site'] );
        }
        try {
            switch ( $object['kind'] ) {
                case 'post':
                    return \current_user_can( 'read_post', $object['id'] );
                case 'term':
                    return \current_user_can( 'edit_term', $object['id'] ) || ( '' !== $object['type'] && \taxonomy_exists( $object['type'] ) && \is_taxonomy_viewable( $object['type'] ) );
                case 'comment':
                    return \current_user_can( 'edit_comment', $object['id'] );
                default:
                    return \get_current_user_id() === $object['id'] || \current_user_can( 'list_users' );
            }
        } finally {
            if ( $switch ) {
                \restore_current_blog();
            }
        }
    }

    private static function unnamed( string $kind, int $origin ): array {
        return array(
            'kind'   => $kind,
            'id'     => 0,
            'type'   => '',
            'status' => '',
            'site'   => $origin,
            'origin' => $origin,
        );
    }

    private static function statement( array $row ) {
        global $wpdb;
        $table = '`' . str_replace( '`', '', $row['table'] ) . '`';
        switch ( $row['kind'] ) {
            case 'post':
                return $wpdb->prepare( "SELECT post_type AS type, post_status AS status FROM {$table} WHERE ID = %d", $row['id'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name $wpdb gave the INSERT.
            case 'term':
                $taxonomies = '`' . str_replace( '`', '', $row['taxonomies'] ) . '`';
                return $wpdb->prepare( "SELECT t.term_id, MIN(tt.taxonomy) AS type FROM {$table} t LEFT JOIN {$taxonomies} tt ON tt.term_id = t.term_id WHERE t.term_id = %d GROUP BY t.term_id", $row['id'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table names $wpdb gave the INSERT.
            case 'comment':
                return $wpdb->prepare( "SELECT comment_ID FROM {$table} WHERE comment_ID = %d", $row['id'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name $wpdb gave the INSERT.
            default:
                return $wpdb->prepare( "SELECT ID FROM {$table} WHERE ID = %d", $row['id'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name $wpdb gave the INSERT.
        }
    }
}
