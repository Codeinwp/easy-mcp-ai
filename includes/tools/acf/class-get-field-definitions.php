<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Field_Definitions extends Base_Tool {

    use Acf_Definition_Tool;

    public function get_name() {
        return 'wp_acf_get_field_definitions';
    }

    public function get_description() {
        return 'Reads how ACF (or Secure Custom Fields) field groups and fields are defined, and reports what is wrong with them. Without arguments: every field group with where it is defined (`source`: database, json or php) and whether its JSON file matches the database, plus the `problems` of the whole site: two fields or groups with one key, a key that is not field_…, a field with no name, two fields of one parent with the same name, an unknown field type, a rule or clone that names a field that does not exist, a field whose group is gone. With `group`: its settings, location rules and its fields as a tree. With `field`: every setting of that field. `check_values` adds, for each field, how many stored values carry its key (`linked`) and how many have lost it (`missing_key`, `unknown_key`), which is why get_field() returns raw values; it does not check values inside ACF blocks. Returns { field_groups, problems } or { group, problems } or { field, problems }.';
    }

    public function get_annotations() {
        return array( 'title' => $this->get_title(), 'readOnlyHint' => true, 'destructiveHint' => false, 'openWorldHint' => false );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'group'        => array(
                    'type'        => 'string',
                    'description' => 'The key (group_…) or post ID of a field group.',
                ),
                'field'        => array(
                    'type'        => 'string',
                    'description' => 'Instead of `group`: the key (field_…) or post ID of a field.',
                ),
                'check_values' => array(
                    'type'        => 'boolean',
                    'description' => 'With `group` or `field`: also count the stored values that carry each field\'s key and those that lost it. Default false.',
                    'default'     => false,
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Acf_Definitions::require_access();
        $group = self::selector_arg( $arguments, 'group' );
        $field = self::selector_arg( $arguments, 'field' );
        $check = self::boolean_arg( $arguments, 'check_values', false, '' );
        $until = $check ? microtime( true ) + Acf_Field_References::MAX_SECONDS : null;
        if ( '' !== $group && '' !== $field ) {
            throw new \InvalidArgumentException( 'Send `group` or `field`, not both.' );
        }
        if ( '' === $group && '' === $field ) {
            if ( $check ) {
                throw new \InvalidArgumentException( 'check_values needs `group` or `field`.' );
            }
            return array(
                'field_groups' => array_map( array( self::class, 'shown_group' ), array_keys( Acf_Definitions::groups() ) ),
                'problems'     => Acf_Definition_Problems::find(),
            );
        }
        if ( '' !== $field ) {
            $position = Acf_Definitions::find_field( $field );
            $item     = Acf_Definitions::fields()[ $position ];
            $shown    = self::shown_field( $position, $until );
            return array(
                'field'    => $shown + array( 'group' => Acf_Definitions::groups()[ $item['group'] ]['key'], 'settings' => self::settings( $item ) ),
                'problems' => Acf_Definition_Problems::find( array( $position ) ),
            );
        }
        $position = Acf_Definitions::find_group( $group );
        $settings = array_diff_key( Acf_Definitions::groups()[ $position ]['settings'], array_flip( array( 'ID', 'key', 'title', 'active', 'fields', 'local', 'local_file', 'modified', '_valid' ) ) );
        $fields   = array_keys( array_column( Acf_Definitions::fields(), 'group' ), $position, true );
        return array(
            'group'    => self::shown_group( $position ) + array( 'settings' => $settings, 'fields' => self::tree( $fields, null, $until ) ),
            'problems' => Acf_Definition_Problems::find( $fields, $position ),
        );
    }

    private static function shown_group( int $position ): array {
        $group = Acf_Definitions::groups()[ $position ];
        $shown = array(
            'key'         => $group['key'],
            'title'       => $group['title'],
            'id'          => $group['id'],
            'active'      => $group['active'],
            'source'      => $group['source'],
            'field_count' => count( array_keys( array_column( Acf_Definitions::fields(), 'group' ), $position, true ) ),
        );
        if ( Acf_Definitions::JSON === $group['source'] ) {
            $shown['json_file'] = $group['file'];
            $shown['in_sync']   = $group['in_sync'];
        }
        return $shown;
    }

    private static function tree( array $fields, ?int $parent, ?float $until ): array {
        $tree = array();
        foreach ( $fields as $position ) {
            if ( Acf_Definitions::fields()[ $position ]['parent'] !== $parent ) {
                continue;
            }
            $shown = self::shown_field( $position, $until );
            $below = self::tree( $fields, $position, $until );
            if ( array() !== $below ) {
                $shown['sub_fields'] = $below;
            }
            $tree[] = $shown;
        }
        return $tree;
    }

    private static function shown_field( int $position, ?float $until ): array {
        $field = Acf_Definitions::fields()[ $position ];
        $shown = array(
            'key'      => $field['key'],
            'id'       => $field['id'],
            'name'     => $field['name'],
            'label'    => $field['label'],
            'type'     => $field['type'],
            'required' => ! empty( $field['settings']['required'] ),
        );
        if ( '' !== $field['layout'] ) {
            $shown['layout'] = $field['layout'];
        }
        if ( null === $until || '' === $field['name'] ) {
            return $shown;
        }
        $linked = Acf_Field_References::count_of( $field['key'], $until );
        if ( null === $linked ) {
            $shown['values'] = array( 'incomplete' => true );
        } else {
            $outcome         = ( new Acf_Field_References( false, $until ) )->repair( array( $position ) );
            $shown['values'] = array(
                'linked'      => $linked,
                'missing_key' => $outcome['missing_key'],
                'unknown_key' => $outcome['unknown_key'],
            );
            if ( $outcome['more'] ) {
                $shown['values']['incomplete'] = true;
            }
        }
        return $shown;
    }

    private static function settings( array $field ): array {
        $settings = array_diff_key( $field['settings'], array_flip( array( 'ID', 'key', 'name', 'label', 'type', 'required', 'parent', 'sub_fields', '_name', '_valid', 'prefix', 'value' ) ) );
        return self::without_password( $settings, $field['type'] );
    }
}
