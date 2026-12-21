<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Definition extends Definition_Tool {

    public function get_name() {
        return 'wp_jetengine_update_definition';
    }

    public function get_description() {
        return 'Changes a JetEngine definition (a post type, taxonomy, meta box, options page, relation, query, Custom Content Type, admin page or glossary, or JetEngine\'s changes to a type it did not register) through JetEngine\'s own route. Send in `settings` only what changes, with JetEngine\'s own keys'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_get_definition' ) ? ' as wp_jetengine_get_definition returns them' : '' )
            . ': an object is changed key by key, a list (meta_fields, fields, supports) is replaced whole, so send the whole list to change one field. Removing a field whose values JetEngine would delete (every Custom Content Type field, a custom-storage post type\'s, and a post type\'s, taxonomy\'s or meta box\'s while its delete_metadata is on) is refused, naming how many values, unless delete_field_values is true. Changing a post type\'s slug leaves its posts under the old slug unless update_posts is true (a taxonomy: update_terms), as JetEngine\'s screen does. An SQL query, or a query whose REST endpoint no role or capability restricts, is refused. The change is registered from the next request. Returns { updated, kind, id, changed, settings, adjusted, notice }; updated is false when everything sent was already stored. Requires JetEngine and manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'kind'                => self::kind_property( array_keys( self::KINDS ) ),
                'id'                  => self::id_property(),
                'settings'            => array(
                    'type'        => 'object',
                    'description' => 'Only what changes, with JetEngine\'s own keys.',
                ),
                'delete_field_values' => array(
                    'type'        => 'boolean',
                    'description' => 'Allow removing fields whose stored values JetEngine then deletes. Default false.',
                ),
                'update_posts'        => array(
                    'type'        => 'boolean',
                    'description' => 'post_type only: when the slug changes, move its posts to the new slug, as the checkbox on JetEngine\'s screen does. Default false.',
                ),
                'update_terms'        => array(
                    'type'        => 'boolean',
                    'description' => 'taxonomy only: when the slug changes, move its terms to the new slug. Default false.',
                ),
            ),
            'required'   => array( 'kind', 'id', 'settings' ),
        );
    }

    public function execute( array $arguments ) {
        $kind = self::kind( $arguments, array_keys( self::KINDS ) );
        $sent = self::settings_argument( $arguments, true );
        return $this->while_locked(
            function () use ( $kind, $sent, $arguments ): array {
                self::clear_caches();
                return $this->update( $kind, self::require_definition( $kind, $arguments['id'] ?? null ), $sent, $arguments );
            }
        );
    }

    private function update( string $kind, string $id, array $sent, array $arguments ): array {
        $before = $this->read( $kind, $id );
        $merged = self::merge( $before, $sent );
        if ( self::same( $merged, $before ) ) {
            return array(
                'updated'  => false,
                'kind'     => $kind,
                'id'       => $id,
                'changed'  => array(),
                'settings' => $before,
                'adjusted' => array(),
                'notice'   => 'Every value sent was already stored. Nothing was changed.',
            );
        }
        $removed = array_values( array_diff( self::field_names( $kind, $before ), self::field_names( $kind, $merged ) ) );
        if ( array() !== $removed && true !== self::boolean_arg( $arguments, 'delete_field_values', false, 'Nothing was changed.' ) ) {
            $held = self::values_held( $kind, $merged, $before, $removed );
            if ( 0 !== $held ) {
                throw Detailed_Runtime_Error::fitted( sprintf( 'Removing %1$s would make JetEngine delete %2$s. Send delete_field_values: true to remove them with their values. Nothing was changed.', implode( ', ', $removed ), null === $held ? 'the values they hold (they could not be counted)' : sprintf( 'the %d values they hold', $held ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( 'query' === $kind ) {
            self::require_safe_query( $merged );
        }
        if ( 'post_type' === $kind || 'built_in_post_type' === $kind ) {
            $slug = 'post_type' === $kind ? (string) ( $before['general_settings']['slug'] ?? '' ) : $id;
            self::require_strict_allows( $slug, is_array( $merged['advanced_settings'] ?? null ) ? $merged['advanced_settings'] : array() );
        }
        $this->save( $kind, $id, $before, $merged, $arguments );
        $after   = $this->read( $kind, $id );
        $changed = self::changed_paths( $before, $after );
        if ( array() === $changed ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine answered that it saved the %1$s, but nothing reads back changed.%2$s', self::KINDS[ $kind ]['label'], Post_Type_Tool_Hint::may_reach( 'wp_jetengine_get_definition' ) ? ' Read it again with wp_jetengine_get_definition.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'updated'  => true,
            'kind'     => $kind,
            'id'       => $id,
            'changed'  => $changed,
            'settings' => $after,
            'adjusted' => self::adjusted( $sent, $after ),
            'notice'   => self::notice( $kind, $before, $after, $arguments ),
        );
    }

    private function save( string $kind, string $id, array $before, array $merged, array $arguments ): void {
        $this->keep_lock();
        if ( 'glossary' === $kind ) {
            self::save_glossary( $merged, $id );
            return;
        }
        $payload = self::to_payload( $kind, $merged );
        if ( 'post_type' === $kind || 'taxonomy' === $kind ) {
            $payload['initial_slug'] = (string) ( $before['general_settings']['slug'] ?? '' );
            $flag                    = 'post_type' === $kind ? 'update_posts' : 'update_terms';
            $payload[ $flag ]        = self::boolean_arg( $arguments, $flag, false, 'Nothing was changed.' );
        }
        $this->call( 'POST', self::route( $kind, 'edit' ) . '/' . rawurlencode( $id ), $payload );
    }

    private static function notice( string $kind, array $before, array $after, array $arguments ): string {
        $notice = 'JetEngine registers the change from the next request.';
        $was    = (string) ( $before['general_settings']['slug'] ?? '' );
        $now    = (string) ( $after['general_settings']['slug'] ?? '' );
        if ( ( 'post_type' === $kind || 'taxonomy' === $kind ) && '' !== $was && $was !== $now && true !== ( $arguments[ 'post_type' === $kind ? 'update_posts' : 'update_terms' ] ?? false ) ) {
            $notice .= sprintf( ' Its %1$s stay under the old slug "%2$s".', 'post_type' === $kind ? 'posts' : 'terms', $was );
        }
        return $notice;
    }
}
