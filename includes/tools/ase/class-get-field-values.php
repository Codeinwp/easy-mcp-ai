<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Field_Values extends Base_Tool {

    use Ase_Tool;

    public function get_name() {
        return 'wp_ase_get_field_values';
    }

    public function get_description() {
        return 'Reads the custom field values Admin and Site Enhancements (ASE) Pro shows on a post, a taxonomy term or one of its options pages, as ASE reads them. Send exactly one of `post_id`, `term_id` and `options_page` (its menu slug). Optional: `fields`, the names to read. Returns { post_id | term_id | options_page, values: { name: value }, fields: [{ name, label, type, choices?, post_types?, taxonomies?, multiple?, required?, sub_fields?, writable }] }: relationship, term, user, file and gallery fields hold IDs, a repeater a list of rows, null means no value. Requires ASE Pro with Custom Content Types on, edit_posts, and permission to edit the post or term, or the options page\'s own capability.';
    }

    public function get_required_capability() {
        return 'edit_posts';
    }

    public function get_annotations() {
        return $this->ase_annotations( 'read' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => self::target_properties() + array(
                'fields' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Field names to read. Default every field.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Ase::require_available();
        Ase::forget();
        $target = $this->target( $arguments );
        $fields = $target->fields();
        $names  = array_map( 'strval', array_keys( $fields ) );
        if ( isset( $arguments['fields'] ) ) {
            $asked   = is_array( $arguments['fields'] ) ? array_filter( $arguments['fields'], 'is_scalar' ) : array();
            $asked   = array_map( 'strval', $asked );
            $unknown = array_diff( $asked, $names );
            if ( array() !== $unknown || array() === $asked ) {
                throw Definitions::refused( sprintf( 'No ASE field "%1$s" here. The fields are %2$s.', implode( '", "', $unknown ), array() === $names ? 'none' : implode( ', ', $names ) ) );
            }
            $names = array_values( $asked );
        }
        $described = array();
        foreach ( $names as $name ) {
            $described[] = self::described( $fields[ $name ], $target->all_fields() );
        }
        return $target->named() + array(
            'values' => (object) $target->shown( $target->raw_values(), $names ),
            'fields' => $described,
        );
    }

    private static function described( array $field, array $all ): array {
        $options = is_array( $field['options'] ) ? $field['options'] : array();
        $shown   = array(
            'name'  => (string) $field['name'],
            'label' => (string) $field['label'],
            'type'  => (string) $field['type'],
        );
        if ( isset( $options['choices'] ) ) {
            $shown['choices'] = Field_Groups::choice_list( $options['choices'] );
        }
        foreach ( array( 'post_types', 'taxonomies', 'limit_min', 'limit_max', 'min', 'max' ) as $name ) {
            if ( ! empty( $options[ $name ] ) ) {
                $shown[ $name ] = $options[ $name ];
            }
        }
        foreach ( array( 'multiple', 'required', 'year_only' ) as $name ) {
            if ( ! empty( $options[ $name ] ) ) {
                $shown[ $name ] = true;
            }
        }
        if ( 'repeater' === $field['type'] ) {
            foreach ( Value_Codec::children( $field, $all ) as $sub ) {
                $shown['sub_fields'][] = self::described( $sub, $all );
            }
        }
        $shown['writable'] = in_array( $field['type'], Value_Codec::WRITTEN, true ) && ( 0 === (int) $field['parent_id'] || 'value' !== $field['name'] );
        return $shown;
    }
}
