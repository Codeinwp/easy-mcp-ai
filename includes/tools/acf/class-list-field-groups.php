<?php
namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Field_Groups extends Base_Tool {

    public function get_name() {
        return 'wp_acf_list_field_groups';
    }

    public function get_description() {
        $next = array_values( array_filter( array( 'wp_acf_get_fields', 'wp_acf_update_fields' ), array( Post_Type_Tool_Hint::class, 'may_describe' ) ) );
        $use  = array() === $next
            ? ' Use this to discover which fields are available.'
            : sprintf( ' Use this to discover which fields are available before calling %1$s; pass an options page\'s slug to %2$s as `options_page`.', implode( ' or ', $next ), 1 === count( $next ) ? 'it' : 'them' );
        return 'Lists all registered ACF field groups with their field keys, names, labels, and types (the sub-fields of a Group, Repeater or Clone under `sub_fields`, a Flexible Content field\'s layouts under `layouts`), and the ACF options pages you can open (`options_pages`: slug, title and the keys of the field groups on each).' . $use;
    }

    public function get_category() {
        return 'acf';
    }

    public function get_required_capability() {
        return 'edit_posts';
    }

    public function get_annotations() {
        return array( 'title' => $this->get_title(), 'readOnlyHint' => true, 'destructiveHint' => false, 'openWorldHint' => false );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => new \stdClass(),
        );
    }

    public function execute( array $arguments ) {
        if ( ! class_exists( 'ACF' ) ) {
            throw new \RuntimeException( 'Advanced Custom Fields (ACF) is not active on this site. Note: Secure Custom Fields (SCF) uses the same ACF class name so this check covers both.' );
        }
        if ( ! function_exists( 'acf_get_field_groups' ) ) {
            throw new \RuntimeException( 'ACF function acf_get_field_groups() is not available.' );
        }
        $groups = acf_get_field_groups();
        $result = array();
        foreach ( $groups as $group ) {
            $fields      = function_exists( 'acf_get_fields' ) ? acf_get_fields( $group['key'] ) : array();
            $field_list  = array();
            if ( is_array( $fields ) ) {
                foreach ( $fields as $field ) {
                    $field_list[] = self::described( $field, 'name' );
                }
            }
            $result[] = array(
                'key'      => $group['key'],
                'title'    => $group['title'],
                'active'   => $group['active'] ?? true,
                'location' => $group['location'] ?? array(),
                'fields'   => $field_list,
            );
        }
        return array(
            'field_groups'  => $result,
            'options_pages' => Acf_Options_Page::listing(),
        );
    }

    private static function described( array $field, string $sent_by ): array {
        $shown = array(
            'key'   => $field['key'],
            'name'  => $field[ $sent_by ] ?? $field['name'],
            'label' => $field['label'],
            'type'  => $field['type'],
        );
        $below = static function ( array $parent ) use ( $field ): array {
            $list = array();
            foreach ( Acf_Sent_Fields::sub_fields( $parent ) as $sub_field ) {
                $list[] = self::described( $sub_field, Acf_Sent_Fields::sent_by( $field ) );
            }
            return $list;
        };
        $sub_fields = $below( $field );
        if ( array() !== $sub_fields ) {
            $shown['sub_fields'] = $sub_fields;
        }
        foreach ( Acf_Sent_Fields::layouts( $field ) as $layout ) {
            $shown['layouts'][] = array(
                'name'       => $layout['name'],
                'label'      => $layout['label'],
                'sub_fields' => $below( $layout ),
            );
        }
        return $shown;
    }
}
