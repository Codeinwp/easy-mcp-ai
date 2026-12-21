<?php

namespace Easy_MCP_AI\Tools\Estatik;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Property extends Base_Tool {

    use Estatik_Tool;

    public function get_name() {
        return 'wp_estatik_get_property';
    }

    public function get_description() {
        return 'Reads an Estatik real estate property\'s own fields (price, area, bedrooms, address, features, gallery …) as Estatik reads them. Required: `post_id`. Optional: `fields` (names; default every writable field that holds a value). Returns { post_id, title, status, link, fields: { name: { value, formatted?, terms?, term_id? } } }: `value` is in the form the update takes (term IDs for a taxonomy field with their names in `terms`, attachment IDs for a media field, true/false for a switch, the place name for a location field with its Estatik location term in `term_id`); `formatted` is the text the site shows where it differs (a price with its currency). Requires Estatik active and permission to edit the property.';
    }

    public function get_annotations() {
        return $this->estatik_annotations( 'read' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'post_id' => array(
                    'type'        => 'integer',
                    'description' => 'The property\'s post ID.',
                ),
                'fields'  => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Field names to read, empty ones included; default every writable field that holds a value.',
                ),
            ),
            'required'   => array( 'post_id' ),
        );
    }

    public function execute( array $arguments ) {
        Property_Fields::require_available();
        $post_id = $this->parse_required_id( $arguments['post_id'] ?? null, 'post_id' );
        $post    = Property_Fields::property( $post_id );
        $fields  = array_filter(
            Property_Fields::fields(),
            static function ( $info, $name ) {
                return Property_Fields::writable( Property_Fields::kind( (string) $name, $info ) );
            },
            ARRAY_FILTER_USE_BOTH
        );
        $named   = isset( $arguments['fields'] );
        if ( $named ) {
            $fields = self::requested( $arguments['fields'], $fields );
        }
        return array(
            'post_id' => $post_id,
            'title'   => get_the_title( $post ),
            'status'  => (string) $post->post_status,
            'link'    => (string) get_permalink( $post ),
            'fields'  => Property_Fields::read( $post_id, $fields, $named ),
        );
    }

    private static function requested( $names, array $fields ): array {
        if ( ! is_array( $names ) || array() === $names ) {
            throw new \InvalidArgumentException( 'fields must be a list of field names.' );
        }
        $picked  = array();
        $unknown = array();
        foreach ( $names as $name ) {
            if ( ! is_string( $name ) ) {
                throw new \InvalidArgumentException( 'fields must be a list of field names.' );
            }
            if ( isset( $fields[ $name ] ) ) {
                $picked[ $name ] = $fields[ $name ];
            } else {
                $unknown[] = $name;
            }
        }
        if ( array() !== $unknown ) {
            throw new Detailed_Tool_Error( Refusal_Text::fit( 'Estatik has no property field %s that is read here.', array( implode( ', ', $unknown ) ) ), 'The title, description and status are the post\'s own: read them with the custom post type tools. Fields: ' . implode( ', ', array_keys( $fields ) ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $picked;
    }
}
