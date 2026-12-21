<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Definition extends Definition_Tool {

    const CONTENT = array(
        'post_type'    => array(
            'keep'   => 'none',
            'move'   => 'reattach',
            'delete' => 'delete',
        ),
        'taxonomy'     => array(
            'keep'   => 'none',
            'delete' => 'delete',
        ),
        'options_page' => array(
            'keep'   => 'none',
            'delete' => 'delete',
        ),
    );

    public function get_name() {
        return 'wp_jetengine_delete_definition';
    }

    public function get_description() {
        return 'Deletes a JetEngine definition (a post type, taxonomy, meta box, options page, relation, query, Custom Content Type, admin page or glossary) through JetEngine\'s own route; for built_in_post_type and built_in_taxonomy it removes JetEngine\'s changes and the type stays. Content is kept unless content says otherwise: a post type\'s posts stay in the database (content: move moves them to move_to, delete deletes them for good), a taxonomy\'s terms and an options page\'s values stay (content: delete deletes them). A Custom Content Type is always deleted with its table, and a meta box with delete_metadata on with its values, so either is refused while it holds any, naming how many, unless content is delete. A move or delete is refused while the type holds trashed posts JetEngine would not reach, and a move when WordPress would not save a post under move_to (no title, content or excerpt). Returns { deleted, kind, id, settings, content, notice }; settings is the definition as it was, and deleted is false for a built-in type JetEngine holds no changes to. Requires JetEngine and manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'kind'    => self::kind_property( array_keys( self::KINDS ) ),
                'id'      => self::id_property(),
                'content' => array(
                    'type'        => 'string',
                    'enum'        => array( 'keep', 'move', 'delete' ),
                    'description' => 'What happens to what the definition holds. keep (default); move (post_type only, to move_to); delete (post_type: its posts, and its custom table; taxonomy: its terms; options_page: its values; content_type: its items; meta_box: its stored values while its delete_metadata is on).',
                ),
                'move_to' => array(
                    'type'        => 'string',
                    'description' => 'With content: move, the registered post type the posts move to.',
                ),
            ),
            'required'   => array( 'kind', 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $kind = self::kind( $arguments, array_keys( self::KINDS ) );
        return $this->while_locked(
            function () use ( $kind, $arguments ): array {
                self::clear_caches();
                return $this->delete( $kind, $arguments );
            }
        );
    }

    private function delete( string $kind, array $arguments ): array {
        $id      = self::require_definition( $kind, $arguments['id'] ?? null );
        $content = self::content( $kind, $arguments );
        $before  = $this->read( $kind, $id );
        $slug    = 'built_in_post_type' === $kind || 'built_in_taxonomy' === $kind ? $id : (string) ( $before['general_settings']['slug'] ?? '' );
        if ( ! empty( self::KINDS[ $kind ]['by_slug'] ) && ! self::still_stored( $kind, $id ) ) {
            return array(
                'deleted'  => false,
                'kind'     => $kind,
                'id'       => $id,
                'settings' => $before,
                'content'  => $content,
                'notice'   => sprintf( 'JetEngine holds no changes to "%s", so there was nothing to remove.', $slug ),
            );
        }
        $params = self::route_params( $kind, $content, $slug, $arguments );
        self::require_content_choice( $kind, $content, $before );
        if ( 'post_type' === $kind && 'keep' !== $content ) {
            self::require_reachable( $slug, $content );
        }
        if ( 'move' === $content ) {
            self::require_movable( $slug, $params['to_post_type'] );
        }
        if ( 'post_type' === $kind ) {
            self::require_strict_allows( $slug, null );
        }
        $this->keep_lock();
        if ( 'glossary' === $kind ) {
            self::glossary_reply(
                self::GLOSSARY_DELETE,
                array(
                    'action'  => self::GLOSSARY_DELETE,
                    'nonce'   => \wp_create_nonce( self::GLOSSARY_NONCE ),
                    'item_id' => $id,
                )
            );
        } else {
            $this->call( 'DELETE', self::route( $kind, 'delete' ) . '/' . rawurlencode( $id ), $params );
        }
        self::clear_caches();
        if ( self::still_stored( $kind, $id ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine answered that it deleted the %1$s, but it is still stored.', self::KINDS[ $kind ]['label'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $left = 'post_type' === $kind && 'keep' !== $content ? self::stored_posts( $slug ) : array();
        if ( null === $left ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine deleted post type "%1$s", but its posts could not be read again (the database answered an error), so whether it %2$s them all is unknown.', $slug, 'move' === $content ? 'moved' : 'deleted' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $left = array_keys( $left );
        if ( array() !== $left ) {
            $what = 'move' === $content ? sprintf( 'move %1$d of its posts (%2$s) to "%3$s"', count( $left ), self::id_list( $left ), $params['to_post_type'] ) : sprintf( 'delete %1$d of its posts (%2$s)', count( $left ), self::id_list( $left ) );
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine deleted post type "%1$s" but did not %2$s: they stay in the database under "%1$s".', $slug, $what ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'deleted'  => true,
            'kind'     => $kind,
            'id'       => $id,
            'settings' => $before,
            'content'  => $content,
            'notice'   => self::notice( $kind, $content, $slug, $params, $before ),
        );
    }

    private static function content( string $kind, array $arguments ): string {
        $content = $arguments['content'] ?? 'keep';
        $allowed = array_keys( self::CONTENT[ $kind ] ?? array( 'keep' => '' ) );
        if ( 'content_type' === $kind || 'meta_box' === $kind ) {
            $allowed[] = 'delete';
        }
        if ( ! is_string( $content ) || ! in_array( $content, $allowed, true ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'content for a %1$s must be %2$s. Nothing was changed.', self::KINDS[ $kind ]['label'], implode( ' or ', $allowed ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $content;
    }

    private static function route_params( string $kind, string $content, string $slug, array $arguments ): array {
        if ( ! isset( self::CONTENT[ $kind ] ) ) {
            return array();
        }
        $params = array( 'action' => self::CONTENT[ $kind ][ $content ] );
        if ( 'move' === $content ) {
            $to = $arguments['move_to'] ?? '';
            if ( ! is_string( $to ) || ! \post_type_exists( $to ) || $to === $slug ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( 'move_to must name another registered post type to move the posts of "%s" to. Nothing was changed.', $slug ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $params['to_post_type'] = $to;
        }
        return $params;
    }

    private static function posts_of( string $slug ): array {
        $ids = \get_posts(
            array(
                'post_type'      => $slug,
                'post_status'    => 'any',
                'posts_per_page' => -1,
                'fields'         => 'ids',
            )
        );
        return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
    }

    private static function stored_posts( string $slug ): ?array {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_status FROM {$wpdb->posts} WHERE post_type = %s AND post_status <> 'auto-draft'", $slug ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if ( ! is_array( $rows ) || '' !== (string) ( $wpdb->last_error ?? '' ) ) {
            return null;
        }
        $posts = array();
        foreach ( $rows as $row ) {
            $posts[ (int) $row->ID ] = (string) $row->post_status;
        }
        return $posts;
    }

    private static function require_reachable( string $slug, string $content ): void {
        $stored = self::stored_posts( $slug );
        if ( null === $stored ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'The posts of "%s" could not be read (the database answered an error), so whether JetEngine would reach them all is unknown. Nothing was changed. Try again.', $slug ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $missed = array_diff_key( $stored, array_flip( self::posts_of( $slug ) ) );
        if ( array() === $missed ) {
            return;
        }
        throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine %1$s only the posts of "%2$s" that WordPress\'s "any" status reads, so %3$d in status %4$s (%5$s) would stay in the database under "%2$s". Restore them or delete them permanently first. Nothing was changed.', 'move' === $content ? 'moves' : 'deletes', $slug, count( $missed ), implode( ', ', array_unique( $missed ) ), self::id_list( array_keys( $missed ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function require_movable( string $slug, string $to ): void {
        if ( 'attachment' === $to || ! ( \post_type_supports( $to, 'editor' ) && \post_type_supports( $to, 'title' ) && \post_type_supports( $to, 'excerpt' ) ) ) {
            return;
        }
        $empty = array();
        foreach ( self::posts_of( $slug ) as $id ) {
            $post = \get_post( $id );
            if ( null !== $post && ! $post->post_content && ! $post->post_title && ! $post->post_excerpt ) {
                $empty[] = $id;
            }
        }
        if ( array() !== $empty ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'WordPress refuses to save a post with no title, content or excerpt as a "%1$s", so JetEngine would leave %2$d of the posts of "%3$s" behind (%4$s). Give them a title, move them to another post type, or send content: keep or delete. Nothing was changed.', $to, count( $empty ), $slug, self::id_list( $empty ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function id_list( array $ids ): string {
        $shown = 'ids ' . implode( ', ', array_slice( $ids, 0, 10 ) );
        return count( $ids ) > 10 ? sprintf( '%1$s and %2$d more', $shown, count( $ids ) - 10 ) : $shown;
    }

    private static function require_content_choice( string $kind, string $content, array $before ): void {
        if ( 'delete' === $content || ( 'content_type' !== $kind && 'meta_box' !== $kind ) ) {
            return;
        }
        if ( 'content_type' === $kind ) {
            global $wpdb;
            $table = $wpdb->prefix . 'jet_cct_' . (string) ( $before['general_settings']['slug'] ?? '' );
            $found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            if ( '' !== (string) ( $wpdb->last_error ?? '' ) ) {
                $held = null;
            } else {
                $held = $table === $found ? self::count( 'SELECT COUNT(*) AS n FROM `' . str_replace( '`', '``', $table ) . '`', array() ) : 0;
            }
            $what  = 'its table and every item in it';
        } else {
            $held = self::values_held( $kind, $before, $before, self::field_names( $kind, $before ) );
            $what = 'the values its fields hold, as its delete_metadata setting is on';
        }
        if ( 0 !== $held ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine deletes %1$s with this %2$s (%3$s). Send content: delete to delete them with it. Nothing was changed.', $what, self::KINDS[ $kind ]['label'], null === $held ? 'they could not be counted' : sprintf( '%d stored', $held ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function still_stored( string $kind, string $id ): bool {
        if ( isset( self::KINDS[ $kind ]['option'] ) ) {
            \wp_cache_delete( self::KINDS[ $kind ]['option'], 'options' );
            $boxes = \get_option( self::KINDS[ $kind ]['option'], array() );
            return is_array( $boxes ) && isset( $boxes[ $id ] );
        }
        if ( ! empty( self::KINDS[ $kind ]['by_slug'] ) ) {
            $rows = self::jet_engine()->db->query(
                (string) self::KINDS[ $kind ]['table'],
                array(
                    'slug'   => $id,
                    'status' => 'built-in',
                ),
                null,
                false
            );
            return is_array( $rows ) && array() !== $rows;
        }
        return null !== self::row( (string) self::KINDS[ $kind ]['table'], (int) $id );
    }

    private static function notice( string $kind, string $content, string $slug, array $params, array $before ): string {
        $notice = 'JetEngine stops registering it from the next request.';
        if ( 'built_in_post_type' === $kind || 'built_in_taxonomy' === $kind ) {
            return sprintf( 'JetEngine\'s changes to "%s" are removed; the type keeps what registers it from the next request.', $slug );
        }
        if ( 'post_type' === $kind && 'keep' === $content ) {
            $notice .= sprintf( ' Its posts stay in the database under "%s", out of reach until a post type of that slug is registered again.', $slug );
        } elseif ( 'post_type' === $kind && 'move' === $content ) {
            $notice .= sprintf( ' Its posts were moved to "%s".', $params['to_post_type'] ?? '' );
        } elseif ( 'taxonomy' === $kind && 'keep' === $content ) {
            $notice .= sprintf( ' Its terms stay in the database under "%s".', $slug );
        } elseif ( 'meta_box' === $kind && 'delete' === $content && empty( $before['general_settings']['delete_metadata'] ) ) {
            $notice .= ' Its delete_metadata setting is off, so JetEngine deleted none of the values its fields hold.';
        } elseif ( 'relation' === $kind ) {
            $notice .= ' The connections it stored stay in JetEngine\'s relations table.';
        }
        return $notice;
    }
}
