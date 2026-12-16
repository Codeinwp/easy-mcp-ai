<?php
namespace Easy_MCP_AI\Tools\CPT;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Readable_Rows {

    const CHUNK = 100;

    public static function filter( string $context ): callable {
        $memo = array();
        return static function ( $clauses, $query = null ) use ( $context, &$memo ) {
            if ( ! is_array( $clauses ) || ! isset( $clauses['where'] ) || ! is_string( $clauses['where'] ) || ! is_object( $query ) || ! method_exists( $query, 'get' ) || ! $query->get( Id_Tiebreak::QUERY_VAR ) ) {
                return $clauses;
            }
            $post_type = $query->get( 'post_type' );
            if ( ! is_string( $post_type ) ) {
                return $clauses;
            }
            $join = isset( $clauses['join'] ) && is_string( $clauses['join'] ) ? $clauses['join'] : '';
            $key  = md5( serialize( array( $post_type, $query->get( 'post_status' ), $join, $clauses['where'] ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- a cache key only.
            if ( ! isset( $memo[ $key ] ) ) {
                $memo[ $key ] = self::where( $post_type, $context, $query->get( 'post_status' ), $join, $clauses['where'] );
            }
            $clauses['where'] .= $memo[ $key ];
            return $clauses;
        };
    }

    public static function where( string $post_type, string $context, $asked = 'any', string $join = '', string $matched = '' ): string {
        if ( '' === $post_type ) {
            return '';
        }
        $media = 'attachment' === $post_type && 'edit' !== $context;
        $rows  = $media ? self::media_out_of_reach( $asked ) : self::rows_out_of_reach( $post_type, $context, $asked );
        if ( '' === $rows ) {
            return '';
        }
        $granted = self::granted_ids( $rows, $media ? self::media_read_check() : self::capability_check( $context ), $join, $matched );
        if ( null === $granted ) {
            return '';
        }
        global $wpdb;
        $sql = ' AND NOT ( ' . $rows;
        if ( $granted ) {
            $sql .= " AND {$wpdb->posts}.ID NOT IN ( " . implode( ', ', array_map( 'intval', $granted ) ) . ' )';
        }
        return $sql . ' )';
    }

    private static function rows_out_of_reach( string $post_type, string $context, $asked ): string {
        global $wpdb;
        list( $others, $own ) = self::out_of_reach_statuses( $post_type, $context );
        $others               = self::asked_among( $asked, $others );
        $own                  = self::asked_among( $asked, $own );
        $parts                = array();
        if ( $others || $own ) {
            $parts[] = self::out_of_reach_rows( get_current_user_id(), $others, $own );
        }
        $privacy = (int) get_option( 'wp_page_for_privacy_policy' );
        if ( $privacy > 0 && get_post_type( $privacy ) === $post_type && ! current_user_can( 'manage_privacy_options' ) ) {
            $parts[] = $wpdb->prepare( "{$wpdb->posts}.ID = %d", array( $privacy ) );
        }
        return 1 < count( $parts ) ? '( ' . implode( ' OR ', $parts ) . ' )' : implode( '', $parts );
    }

    private static function media_out_of_reach( $asked ): string {
        $parts = array_values( array_filter( array( self::rows_out_of_reach( 'attachment', 'view', $asked ), self::attachments_of_hidden_parents() ), 'strlen' ) );
        return 1 < count( $parts ) ? '( ( ' . implode( ' ) OR ( ', $parts ) . ' ) )' : implode( '', $parts );
    }

    private static function attachments_of_hidden_parents(): string {
        global $wpdb;
        $user   = get_current_user_id();
        $public = array_values( array_filter( (array) get_post_stati( array( 'public' => true ) ), 'is_string' ) );
        $public = $public ? $public : array( 'publish' );
        $in     = implode( ', ', array_fill( 0, count( $public ), '%s' ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery -- $in holds one placeholder per status.
        $pairs = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT parent.post_type, parent.post_status FROM {$wpdb->posts} AS media INNER JOIN {$wpdb->posts} AS parent ON parent.ID = media.post_parent WHERE media.post_type = 'attachment' AND media.post_parent > 0 AND parent.post_author <> %d AND parent.post_status NOT IN ( {$in} )", array_merge( array( $user ), $public ) ), ARRAY_A );
        if ( '' !== (string) $wpdb->last_error || ! is_array( $pairs ) ) {
            return '';
        }
        $hidden = array();
        $parts  = array();
        foreach ( $pairs as $pair ) {
            $type   = (string) ( $pair['post_type'] ?? '' );
            $status = (string) ( $pair['post_status'] ?? '' );
            if ( ! isset( $hidden[ $type ] ) ) {
                $hidden[ $type ] = self::out_of_reach_statuses( $type, 'view' )[0];
            }
            if ( ! in_array( $status, $hidden[ $type ], true ) ) {
                continue;
            }
            $parts[] = $wpdb->prepare( 'hidden_parent.post_type = %s AND hidden_parent.post_status = %s', array( $type, $status ) );
        }
        if ( ! $parts ) {
            return '';
        }
        return "{$wpdb->posts}.post_parent IN ( SELECT hidden_parent.ID FROM {$wpdb->posts} AS hidden_parent WHERE hidden_parent.post_author <> " . (int) $user . ' AND ( ( ' . implode( ' ) OR ( ', $parts ) . ' ) ) )';
    }

    private static function media_read_check(): callable {
        $type       = get_post_type_object( 'attachment' );
        $controller = is_object( $type ) && method_exists( $type, 'get_rest_controller' ) ? $type->get_rest_controller() : null;
        return static function ( int $id ) use ( $controller ): bool {
            $post = get_post( $id );
            return is_object( $controller ) && is_object( $post ) && (bool) $controller->check_read_permission( $post );
        };
    }

    private static function capability_check( string $context ): callable {
        $check = 'edit' === $context ? 'edit_post' : 'read_post';
        return static function ( int $id ) use ( $check ): bool {
            return current_user_can( $check, $id );
        };
    }

    private static function out_of_reach_rows( int $user, array $others, array $own ): string {
        global $wpdb;
        $parts = array();
        if ( $others ) {
            $in = implode( ', ', array_fill( 0, count( $others ), '%s' ) );
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $in holds one placeholder per status.
            $parts[] = $wpdb->prepare( "{$wpdb->posts}.post_author <> %d AND {$wpdb->posts}.post_status IN ( {$in} )", array_merge( array( $user ), $others ) );
        }
        if ( $own ) {
            $in = implode( ', ', array_fill( 0, count( $own ), '%s' ) );
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $in holds one placeholder per status.
            $parts[] = $wpdb->prepare( "{$wpdb->posts}.post_status IN ( {$in} )", $own );
        }
        return 1 === count( $parts ) ? $parts[0] : '( ( ' . implode( ' ) OR ( ', $parts ) . ' ) )';
    }

    private static function asked_among( $asked, array $unreadable ): array {
        $named = is_string( $asked ) ? preg_split( '/[,\s]+/', $asked, -1, PREG_SPLIT_NO_EMPTY ) : ( is_array( $asked ) ? array_filter( $asked, 'is_string' ) : array() );
        if ( ! $named || in_array( 'any', $named, true ) ) {
            return $unreadable;
        }
        return array_values( array_intersect( $unreadable, $named ) );
    }

    private static function out_of_reach_statuses( string $post_type, string $context ): array {
        list( $edit_others, $read_private, $edit_published ) = self::other_authors_capabilities( $post_type );
        $type   = get_post_type_object( $post_type );
        $cap    = is_object( $type ) && isset( $type->cap ) ? (object) $type->cap : (object) array();
        $others = array();
        $own    = array();
        foreach ( (array) get_post_stati() as $status ) {
            if ( ! is_string( $status ) || ( 'inherit' === $status && ! ( 'attachment' === $post_type && 'edit' === $context ) ) ) {
                continue;
            }
            $needed = 'edit' === $context
                ? self::capabilities_to_edit_others_in( $status, $cap )
                : self::capabilities_to_read_others_in( $status, $edit_others, $read_private, $edit_published );
            if ( ! self::holds_all( $needed ) ) {
                $others[] = $status;
            }
            if ( 'edit' === $context && in_array( $status, array( 'publish', 'future', 'trash' ), true ) && ! current_user_can( $edit_published ) ) {
                $own[] = $status;
            }
        }
        return array( $others, $own );
    }

    private static function holds_all( array $capabilities ): bool {
        foreach ( $capabilities as $one ) {
            if ( ! current_user_can( $one ) ) {
                return false;
            }
        }
        return true;
    }

    private static function capabilities_to_edit_others_in( string $status, $cap ): array {
        $edit_others    = isset( $cap->edit_others_posts ) ? (string) $cap->edit_others_posts : 'edit_others_posts';
        $edit_published = isset( $cap->edit_published_posts ) ? (string) $cap->edit_published_posts : 'edit_published_posts';
        $edit_private   = isset( $cap->edit_private_posts ) ? (string) $cap->edit_private_posts : 'edit_private_posts';
        if ( 'publish' === $status || 'future' === $status ) {
            return array( $edit_others, $edit_published );
        }
        if ( 'private' === $status ) {
            return array( $edit_others, $edit_private );
        }
        return array( $edit_others );
    }

    private static function granted_ids( string $rows, callable $check, string $join, string $matched ): ?array {
        global $wpdb;
        $granted = array();
        $after   = 0;
        do {
            $chunk = $wpdb->get_col( "SELECT DISTINCT {$wpdb->posts}.ID FROM {$wpdb->posts} {$join} WHERE 1=1 {$matched} AND {$rows} AND {$wpdb->posts}.ID > {$after} ORDER BY {$wpdb->posts}.ID ASC LIMIT " . self::CHUNK ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- WP_Query's own JOIN and WHERE, $rows prepared, $after an integer.
            if ( '' !== (string) $wpdb->last_error || ! is_array( $chunk ) ) {
                return null;
            }
            $chunk = array_map( 'intval', $chunk );
            _prime_post_caches( $chunk, false, false );
            foreach ( $chunk as $id ) {
                if ( $check( $id ) ) {
                    $granted[] = $id;
                }
                wp_cache_delete( $id, 'posts' );
                wp_cache_delete( $id, 'post_meta' );
                $after = $id;
            }
        } while ( self::CHUNK === count( $chunk ) );
        return $granted;
    }

    public static function other_authors_capabilities( string $post_type ): array {
        $type = get_post_type_object( $post_type );
        $cap  = is_object( $type ) && isset( $type->cap ) ? (object) $type->cap : (object) array();
        return array(
            isset( $cap->edit_others_posts ) ? (string) $cap->edit_others_posts : 'edit_others_posts',
            isset( $cap->read_private_posts ) ? (string) $cap->read_private_posts : 'read_private_posts',
            isset( $cap->edit_published_posts ) ? (string) $cap->edit_published_posts : 'edit_published_posts',
        );
    }

    public static function capabilities_to_read_others_in( string $one, string $edit_others, string $read_private, string $edit_published = 'edit_published_posts' ): array {
        $object = function_exists( 'get_post_status_object' ) ? get_post_status_object( $one ) : null;
        if ( 'publish' === $one || ( is_object( $object ) && ! empty( $object->public ) ) ) {
            return array();
        }
        if ( 'any' === $one ) {
            return array( $edit_others, $read_private, $edit_published );
        }
        if ( 'private' === $one || ( is_object( $object ) && ! empty( $object->private ) ) ) {
            return array( $read_private );
        }
        return 'future' === $one ? array( $edit_others, $edit_published ) : array( $edit_others );
    }
}
