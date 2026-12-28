<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Field_Group extends Base_Tool {

    use Acf_Definition_Tool;

    const CHOICES = array(
        'position'              => array( 'acf_after_title', 'normal', 'side' ),
        'style'                 => array( 'default', 'seamless' ),
        'label_placement'       => array( 'top', 'left' ),
        'instruction_placement' => array( 'label', 'field' ),
    );

    const SCREEN_PARTS = array( 'permalink', 'the_content', 'excerpt', 'discussion', 'comments', 'revisions', 'slug', 'author', 'format', 'page_attributes', 'featured_image', 'categories', 'tags', 'send-trackbacks' );

    const LISTED_PARAMETERS = array( 'post_type', 'taxonomy', 'user_role', 'current_user', 'current_user_role', 'user_form', 'options_page', 'page_type', 'post_status', 'post_format', 'comment', 'block' );

    public function get_name() {
        return 'wp_acf_update_field_group';
    }

    public function get_description() {
        return 'Changes an ACF (or Secure Custom Fields) field group: its `title`, `description`, whether it is `active`, the `location` rules that decide where its fields appear, whether its values are in the REST API (`show_in_rest`), and how it is shown on the edit screen. Only what is sent changes. Dry run by default: it returns `changes` with each setting\'s old and new value; send `dry_run` false to save. `location` replaces every rule: a list of alternatives, each a list of rules that must all match, e.g. [[{ "param": "post_type", "operator": "==", "value": "page" }]]. The group\'s JSON file is updated as ACF does it. Refused for a group defined in PHP, one that exists only in a JSON file, and one whose JSON file differs from the database. Stored values are never touched, and its fields are not changed. To undo a change, send the `from` values back: the change history records it but cannot restore it. Returns { changed, dry_run, group: { key, id, title, active }, changes, stored_differently, warnings, notice }.';
    }

    public function get_input_schema() {
        $properties = array(
            'group'        => array(
                'type'        => 'string',
                'description' => 'The field group\'s key (group_…) or post ID.',
            ),
            'title'        => array(
                'type'        => 'string',
                'description' => 'The new title.',
            ),
            'description'  => array(
                'type'        => 'string',
                'description' => 'The new description, shown in the list of field groups.',
            ),
            'active'       => array(
                'type'        => 'boolean',
                'description' => 'false hides the group\'s fields everywhere and keeps their values.',
            ),
            'location'     => array(
                'type'        => 'array',
                'items'       => array(
                    'type'  => 'array',
                    'items' => array(
                        'type'       => 'object',
                        'properties' => array(
                            'param'    => array( 'type' => 'string', 'description' => 'e.g. post_type, page_template, taxonomy, user_role, options_page' ),
                            'operator' => array( 'type' => 'string', 'description' => '== or !=' ),
                            'value'    => array( 'type' => 'string', 'description' => 'e.g. the post type\'s name' ),
                        ),
                    ),
                ),
                'description' => 'Every location rule of the group, replacing the ones it has. An empty list shows the group nowhere.',
            ),
            'show_in_rest' => array(
                'type'        => 'boolean',
                'description' => 'true puts the group\'s values in the REST API, where anyone who may read the post reads them.',
            ),
            'menu_order'   => array(
                'type'        => 'integer',
                'description' => 'The order of the group on the edit screen, lowest first.',
            ),
        );
        foreach ( self::CHOICES as $name => $values ) {
            $properties[ $name ] = array(
                'type'        => 'string',
                'enum'        => $values,
                'description' => 'On the edit screen.',
            );
        }
        $properties['hide_on_screen'] = array(
            'type'        => 'array',
            'items'       => array( 'type' => 'string', 'enum' => self::SCREEN_PARTS ),
            'description' => 'The parts of the edit screen to hide, replacing the present list. An empty list hides none.',
        );
        $properties['dry_run']        = self::dry_run_schema();
        return array(
            'type'       => 'object',
            'properties' => $properties,
            'required'   => array( 'group' ),
        );
    }

    public function execute( array $arguments ) {
        Acf_Definitions::require_access();
        $this->validate_required( $arguments, array( 'group' ) );
        $dry_run = self::boolean_arg( $arguments, 'dry_run', true, 'Nothing was changed.' );
        $group   = Acf_Definitions::groups()[ Acf_Definitions::find_group( self::selector_arg( $arguments, 'group' ) ) ];
        Acf_Definitions::require_editable( $group );

        $sent = self::sent( $arguments, $group['settings'] );
        if ( array() === $sent ) {
            throw Acf_Definitions::refusal( 'Send at least one setting to change.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $before                   = acf_validate_field_group( $group['settings'] );
        $before['hide_on_screen'] = empty( $before['hide_on_screen'] ) ? array() : $before['hide_on_screen'];
        $changes                  = self::differences( array_intersect_key( $before, $sent ), $sent );
        $reply                    = array(
            'changed' => false,
            'dry_run' => $dry_run,
            'group'   => array( 'key' => $group['key'], 'id' => $group['id'], 'title' => $group['title'], 'active' => $group['active'] ),
        );
        if ( array() === $changes ) {
            return $reply + array( 'notice' => 'The field group already has every value sent, so nothing was changed.' );
        }
        $reply['changes'] = $changes;
        $warnings = ! empty( $changes['show_in_rest']['to'] ) ? array( 'With show_in_rest on, the group\'s values are in the REST API, where anyone who may read the object reads them.' ) : array();
        if ( isset( $changes['location'] ) && array() === $changes['location']['to'] ) {
            $warnings[] = 'Without a location rule the field group appears nowhere.';
        }
        if ( ! $dry_run ) {
            $warnings         = array_merge( $warnings, Acf_Definitions::save( array(), array( $group['id'] => array_intersect_key( $sent, $changes ) ) ) );
            $stored           = acf_get_raw_field_group( $group['id'] );
            $reply['changed'] = array() !== self::differences( array_intersect_key( $before, $changes ), array_intersect_key( $stored, $changes ) );
            $reply['group']   = array( 'key' => $group['key'], 'id' => $group['id'], 'title' => $stored['title'], 'active' => $stored['active'] );
            $different        = self::stored_differently( $changes, $stored );
            if ( array() !== $different ) {
                $reply['stored_differently'] = $different;
            }
        }
        if ( array() !== $warnings ) {
            $reply['warnings'] = $warnings;
        }
        return $reply;
    }

    private static function sent( array $arguments, array $current ): array {
        $sent = array();
        foreach ( array( 'title', 'description' ) as $name ) {
            if ( isset( $arguments[ $name ] ) ) {
                $sent[ $name ] = self::markup_arg( $arguments, $name );
            }
        }
        if ( isset( $sent['title'] ) && '' === trim( $sent['title'] ) ) {
            throw Acf_Definitions::refusal( 'title cannot be empty.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( array( 'active', 'show_in_rest' ) as $name ) {
            if ( isset( $arguments[ $name ] ) ) {
                $sent[ $name ] = self::boolean_arg( $arguments, $name, false, 'Nothing was changed.' );
            }
        }
        if ( isset( $arguments['menu_order'] ) ) {
            $sent['menu_order'] = self::whole_number_arg( $arguments['menu_order'], 'menu_order', 'a whole number' );
        }
        foreach ( self::CHOICES as $name => $values ) {
            if ( isset( $arguments[ $name ] ) ) {
                $sent[ $name ] = self::one_of( $arguments[ $name ], $name, $values );
            }
        }
        if ( isset( $arguments['hide_on_screen'] ) ) {
            $sent['hide_on_screen'] = array();
            foreach ( self::list_of( $arguments['hide_on_screen'], 'hide_on_screen' ) as $part ) {
                $sent['hide_on_screen'][] = self::one_of( $part, 'hide_on_screen', self::SCREEN_PARTS );
            }
        }
        if ( isset( $arguments['location'] ) ) {
            $sent['location'] = self::location( $arguments['location'], (array) ( $current['location'] ?? array() ) );
        }
        return $sent;
    }

    private static function location( $sent, array $current ): array {
        $types     = array_merge( array(), ...array_values( array_map( 'array_keys', acf_get_location_rule_types() ) ) );
        $known     = array_merge( array(), ...array_values( array_filter( $current, 'is_array' ) ) );
        $locations = array();
        foreach ( self::list_of( $sent, 'location' ) as $alternative ) {
            $rules = array();
            foreach ( self::list_of( $alternative, 'location' ) as $rule ) {
                if ( ! is_array( $rule ) || ! is_string( $rule['param'] ?? null ) || ! is_string( $rule['operator'] ?? null ) || ! is_scalar( $rule['value'] ?? null ) ) {
                    throw Acf_Definitions::refusal( 'Each location rule needs param, operator and value.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $rule = array( 'param' => $rule['param'], 'operator' => $rule['operator'], 'value' => (string) $rule['value'] );
                if ( ! in_array( $rule, $known, false ) ) { // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- a stored value may be a number, and the order of a rule's members does not matter.
                    self::check_rule( $rule, $types );
                }
                $rules[] = $rule;
            }
            if ( array() === $rules ) {
                throw Acf_Definitions::refusal( 'Each alternative in location needs at least one rule.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $locations[] = $rules;
        }
        return $locations;
    }

    private static function check_rule( array $rule, array $types ): void {
        self::one_of( $rule['param'], 'The param of a location rule', $types );
        self::one_of( $rule['operator'], 'The operator of a location rule', array_map( 'strval', array_keys( acf_get_location_rule_operators( $rule ) ) ) );
        if ( in_array( $rule['param'], self::LISTED_PARAMETERS, true ) ) {
            self::one_of( $rule['value'], sprintf( 'The value of a %s rule', $rule['param'] ), array_map( 'strval', array_keys( acf_get_location_rule_values( $rule ) ) ) );
        }
    }

    private static function one_of( $value, string $name, array $values ): string {
        if ( ! is_string( $value ) || ! in_array( $value, $values, true ) ) {
            throw Acf_Definitions::refusal( sprintf( '%1$s cannot be %3$s: it must be one of %2$s.', $name, implode( ', ', $values ), (string) wp_json_encode( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    private static function list_of( $value, string $name ): array {
        if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
            throw Acf_Definitions::refusal( sprintf( '%s must be a list.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }
}
