<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\Builders\Elementor_Adapter;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Classic_Widgets {

    const NOT_SUPPORTED = 'elementor_v3_not_supported';

    const UNKNOWN_TYPE = 'elementor_unknown_type';

    const PARSER = '\\Elementor\\Modules\\Mcp\\Abilities\\Build_Composition\\Xml_Parser';

    const RESOLVER = '\\Elementor\\Modules\\Mcp\\Abilities\\Build_Composition\\Widget_Type_Resolver';

    const COMPOSITION = 'elementor/build-composition';

    const SCHEMAS = 'elementor/get-widget-schemas';

    const SCHEMA_LIST = 'elementor/list-widget-schemas';

    public static function refusal( string $slug, $input, \WP_Error $error ): ?Detailed_Runtime_Error {
        if ( self::COMPOSITION !== $slug || ! in_array( self::UNKNOWN_TYPE, $error->get_error_codes(), true ) || ! is_array( $input ) || ! is_string( $input['xml_structure'] ?? null ) || Elementor_Adapter::is_component( (int) ( $input['post_id'] ?? 0 ) ) ) {
            return null;
        }
        $types = array_values( array_filter( self::types_in( $input['xml_structure'] ), array( __CLASS__, 'is_refused' ) ) );
        if ( array() === $types ) {
            return null;
        }
        $said = self::not_taken( $types );
        if ( Post_Type_Tool_Hint::may_reach( 'wp_update_page_layout' ) ) {
            $said .= ' wp_update_page_layout adds them: build the rest here without them, publish that first if the reply says `staged: true` (Elementor keeps it as a draft copy), then insert each with `parent` set to the id of its container.';
        }
        return Detailed_Runtime_Error::fitted( $said . self::listing_hint() . ' Elementor said: ' . $error->get_error_message() );
    }

    public static function reply( string $slug, $input, $result ) {
        if ( ! is_array( $result ) ) {
            return $result;
        }
        if ( self::SCHEMAS === $slug ) {
            return self::schemas_reply( $result );
        }
        $note = '';
        if ( self::SCHEMA_LIST === $slug ) {
            $note = isset( $result['widgets'] ) && Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' )
                ? 'These are the widgets Elementor\'s own abilities take. wp_list_layout_elements lists every classic widget of this site, those of add-ons included.'
                : '';
        } elseif ( isset( $result['results'] ) && is_array( $result['results'] ) ) {
            $note = self::elements_hint( $input, $result['results'] );
        }
        return '' === $note ? $result : $result + array( 'note' => $note );
    }

    public static function elements_hint( $input, array $rows ): string {
        $operations = is_array( $input ) && is_array( $input['operations'] ?? null ) ? $input['operations'] : array();
        $refused    = array();
        foreach ( $rows as $row ) {
            $id = is_array( $row ) && self::NOT_SUPPORTED === ( $row['code'] ?? '' ) ? ( $operations[ $row['index'] ?? '' ]['element_id'] ?? null ) : null;
            if ( is_string( $id ) ) {
                $refused[] = $id;
            }
        }
        if ( array() === $refused || ! Post_Type_Tool_Hint::may_reach( 'wp_update_page_layout' ) ) {
            return '';
        }
        $classic = ( new Elementor_Adapter() )->classic_elements( (int) ( $input['post_id'] ?? 0 ), $refused );
        return array() === $classic ? '' : sprintf( 'wp_update_page_layout edits and removes the classic elements refused here (%s), and moves and copies them outside an Elementor component.', implode( ', ', $classic ) );
    }

    private static function schemas_reply( array $result ): array {
        foreach ( isset( $result['errors'] ) && is_array( $result['errors'] ) ? $result['errors'] : array() as $type => $error ) {
            if ( ! is_array( $error ) || ! self::is_refused( (string) $type ) ) {
                continue;
            }
            $said = self::not_taken( array( (string) $type ) );
            if ( Post_Type_Tool_Hint::may_reach( 'wp_update_page_layout' ) ) {
                $said .= ' wp_update_page_layout adds and edits it.';
            }
            $result['errors'][ $type ] = array(
                'code'    => self::NOT_SUPPORTED,
                'message' => $said . self::listing_hint(),
            );
        }
        return $result;
    }

    private static function not_taken( array $types ): string {
        return sprintf( 'Elementor\'s own abilities do not take %s (classic, from Elementor or an add-on).', implode( ', ', $types ) );
    }

    private static function listing_hint(): string {
        return Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? ' wp_list_layout_elements lists a widget\'s fields by `type`.' : '';
    }

    private static function types_in( string $xml ): array {
        $types = array();
        try {
            $class  = self::PARSER;
            $parser = class_exists( $class ) ? new $class() : null;
            $dom    = null !== $parser ? $parser->parse( $xml ) : null;
            foreach ( $dom instanceof \DOMDocument ? $parser->iterate_all_descendants( $dom ) : array() as $node ) {
                $types[] = (string) $parser->get_tag_name( $node );
            }
        } catch ( \Throwable $e ) {
            return array();
        }
        return array_values( array_unique( $types ) );
    }

    private static function is_refused( string $type ): bool {
        $resolver = self::RESOLVER;
        $parser   = self::PARSER;
        try {
            $answer = class_exists( $resolver ) && class_exists( $parser ) ? ( new $resolver( new $parser() ) )->resolve_type_config( $type ) : null;
        } catch ( \Throwable $e ) {
            return false;
        }
        return $answer instanceof \WP_Error && self::NOT_SUPPORTED === $answer->get_error_code();
    }
}
