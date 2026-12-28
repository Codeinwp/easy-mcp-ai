<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\Drafts\Draft_Mode;
use Easy_MCP_AI\Drafts\Strict_Refusal;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Registration_Slug;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Field_Groups {

    const PLACEMENTS = array(
        'posts'          => array( 'post_types', 'post_formats', 'user_roles', 'post_ids', 'term_ids', 'page_templates' ),
        'options-pages'  => array( 'options_pages' ),
        'taxonomy-terms' => array( 'taxonomies' ),
    );

    const CHOICE_TYPES = array( 'select', 'radio', 'checkbox' );

    const SWITCHES = array( 'required', 'multiple', 'year_only' );

    public static function settings( int $id ): array {
        return array(
            'title'  => (string) \get_post_field( 'post_title', $id, 'raw' ),
            'fields' => array_map( array( self::class, 'shown' ), self::meta( $id, 'fields' ) ),
            'rules'  => self::shown_rules( self::meta( $id, 'rules' ) ),
            'extras' => self::meta( $id, 'extras' ),
        );
    }

    public static function choice_list( $choices ): array {
        $list = array();
        foreach ( is_array( $choices ) ? $choices : array() as $value => $label ) {
            $list[] = array(
                'value' => (string) $value,
                'label' => (string) $label,
            );
        }
        return $list;
    }

    public static function create( array $sent, string $status, callable $keep ): array {
        self::require_known( $sent );
        $title = self::title( $sent['title'] ?? '' );
        if ( ! isset( $sent['rules'] ) ) {
            throw Definitions::refused( 'A new field group needs rules, which say where its fields appear, such as {"placement":"posts","post_types":["page"]}.' );
        }
        $fields = self::planned_fields( array(), $sent['fields'] ?? array(), array() );
        $rules  = self::planned_rules( $sent['rules'] );
        $extras = self::planned_extras( array(), $sent['extras'] ?? array(), $rules['placement'] );
        $keep();
        $id = \wp_insert_post(
            \wp_slash(
                array(
                    'post_type'   => Definitions::KINDS['field_group']['type'],
                    'post_title'  => $title,
                    'post_status' => $status,
                )
            ),
            true
        );
        if ( \is_wp_error( $id ) ) {
            throw Detailed_Runtime_Error::fitted( 'WordPress did not create the field group: ' . $id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        try {
            $keep( 'so the new field group was not completed.' );
            self::save( (int) $id, $fields, $rules, $extras );
        } catch ( \Throwable $error ) {
            if ( ! \wp_delete_post( (int) $id, true ) ) {
                throw Detailed_Runtime_Error::fitted( sprintf( 'Field group %1$d was created but not completely saved, and WordPress did not delete it again, so read it before using it. What went wrong first: %2$s', $id, Detailed_Runtime_Error::whole_text( $error ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            throw $error;
        }
        return array( \get_post( (int) $id ), self::handed( $title, $fields, $rules, $extras ) );
    }

    public static function update( \WP_Post $post, array $sent, array $remove, bool $delete_values, string $status, callable $keep ): ?array {
        self::require_known( $sent );
        $stored  = self::meta( $post->ID, 'fields' );
        $rules   = self::meta( $post->ID, 'rules' );
        $extras  = self::meta( $post->ID, 'extras' );
        $removed = self::with_descendants( $stored, $remove );
        self::require_removable( $removed, $delete_values );

        $fields     = self::planned_fields( $stored, $sent['fields'] ?? array(), $removed );
        $new_rules  = isset( $sent['rules'] ) ? self::planned_rules( $sent['rules'] ) : self::shown_rules( $rules );
        $new_extras = self::planned_extras( $extras, $sent['extras'] ?? array(), (string) ( $new_rules['placement'] ?? 'posts' ) );
        $title      = array_key_exists( 'title', $sent ) ? self::title( $sent['title'] ) : $post->post_title;
        $resave     = $fields !== $stored || self::shown_rules( $rules ) !== $new_rules || $extras !== $new_extras;
        $repost     = $title !== $post->post_title || $status !== $post->post_status;
        if ( ! $resave && ! $repost ) {
            return null;
        }
        self::require_renamable( $stored, $fields );
        if ( $resave ) {
            $keep();
            self::save( $post->ID, $fields, $new_rules, $new_extras );
        }
        if ( $repost ) {
            $keep( $resave ? 'so the title and status were not saved. The fields, rules and extras were saved before that.' : 'so nothing was saved.' );
            $answer = \wp_update_post(
                \wp_slash(
                    array(
                        'ID'          => $post->ID,
                        'post_title'  => $title,
                        'post_status' => $status,
                    )
                ),
                true
            );
            if ( \is_wp_error( $answer ) ) {
                throw Detailed_Runtime_Error::fitted( sprintf( '%1$sWordPress did not save the title or status: %2$s', $resave ? 'The fields, rules and extras were saved, but ' : '', $answer->get_error_message() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        return self::handed( $title, $fields, $new_rules, $new_extras );
    }

    private static function handed( string $title, array $fields, array $rules, array $extras ): array {
        return array(
            'title'  => $title,
            'fields' => array_map( array( self::class, 'shown' ), $fields ),
            'rules'  => $rules,
            'extras' => $extras,
        );
    }

    public static function meta( int $id, string $name ): array {
        $stored = \get_post_meta( $id, 'cfgroup_' . $name, true );
        return is_array( $stored ) ? $stored : array();
    }

    public static function post_id_rule( int $id ): array {
        return self::shown_rules( self::meta( $id, 'rules' ) )['post_ids'] ?? array(
            'operator' => '',
            'values'   => array(),
        );
    }

    public static function is_on_posts( int $id ): bool {
        return 'posts' === ( self::shown_rules( self::meta( $id, 'rules' ) )['placement'] ?? '' );
    }

    private static function save( int $id, array $fields, array $rules, array $extras ): void {
        $known = array_column( self::meta( $id, 'fields' ), 'id' );
        $input = array();
        foreach ( $fields as $field ) {
            if ( ! in_array( $field['id'], $known, true ) ) {
                $field['id'] = 0;
            }
            if ( in_array( $field['type'], self::CHOICE_TYPES, true ) ) {
                $field['options']['choices'] = self::choice_lines( $field['options']['choices'] ?? array() );
            }
            $field['conditional_logic'] = Ase::slash( $field['conditional_logic'] ?? array() );
            $input[]                    = Ase::slash( $field, 2 );
        }
        $rule_input = array( 'operator' => array( 'placement' => '==' ) );
        foreach ( $rules as $name => $rule ) {
            if ( 'placement' === $name ) {
                $rule_input['placement'] = $rule;
                continue;
            }
            $rule_input['operator'][ $name ] = array( $rule['operator'] );
            $rule_input[ $name ]             = 'post_ids' === $name ? implode( ',', $rule['values'] ) : $rule['values'];
        }
        Ase::cfg()->field_group->save(
            array(
                'post_id' => $id,
                'fields'  => $input,
                'rules'   => Ase::slash( $rule_input ),
                'extras'  => Ase::slash( $extras ),
            )
        );
        Ase::forget();
        \clean_post_cache( $id );
        if ( array_column( self::meta( $id, 'fields' ), 'name', 'id' ) !== array_column( $fields, 'name', 'id' ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'ASE saved field group %d, but its fields read back other than sent. Read the group before changing it again.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function planned_fields( array $stored, $sent, array $removed ): array {
        if ( ! is_array( $sent ) || array_filter( $sent, 'is_array' ) !== $sent ) {
            throw Definitions::refused( 'settings.fields must be a list of objects.' );
        }
        $planned = array();
        foreach ( $stored as $field ) {
            if ( in_array( (int) $field['id'], $removed, true ) ) {
                continue;
            }
            if ( ! isset( Ase::cfg()->fields[ $field['type'] ] ) ) {
                throw Definitions::refused( sprintf( 'Field "%1$s" is of type "%2$s", which ASE does not have now, and ASE\'s save would drop the field with its values.', $field['name'], $field['type'] ) );
            }
            $planned[ (int) $field['id'] ] = $field;
        }
        $changes = array();
        $next    = null;
        foreach ( $sent as $change ) {
            $id = $change['id'] ?? null;
            if ( null === $id ) {
                $next           = $next ?? self::next_field_id();
                $planned[ $next ] = self::new_field( $next, $change );
                $id             = $next++;
            } elseif ( ! is_int( $id ) || ! isset( $planned[ $id ] ) ) {
                throw Definitions::refused( sprintf( 'This group has no field with ID %s. A new field is sent without an id.', is_scalar( $id ) ? $id : 'of another type' ) );
            }
            if ( isset( $changes[ $id ] ) ) {
                throw Definitions::refused( sprintf( 'Field %d is sent twice. Send one object with all its changes.', $id ) );
            }
            $changes[ $id ] = $change;
        }
        foreach ( $changes as $id => $change ) {
            $planned[ $id ] = self::merged_field( $planned[ $id ], $change, $planned );
        }
        foreach ( $changes as $id => $change ) {
            if ( array_key_exists( 'conditional_logic', $change ) ) {
                $planned[ $id ]['conditional_logic'] = self::planned_logic( $planned[ $id ], $change['conditional_logic'], $planned );
            }
        }
        self::require_sound( $planned, array_keys( $changes ), $removed );
        return array_values( $planned );
    }

    private static function next_field_id(): int {
        $extra = \get_option( Ase::COUNTER_OPTION, array() );
        $next  = (int) ( is_array( $extra ) ? $extra['cfgroup_next_field_id'] ?? 0 : 0 );
        $used  = array( 0 );
        foreach ( Definitions::posts( 'field_group' ) as $group ) {
            $used = array_merge( $used, array_map( 'intval', array_column( self::meta( $group->ID, 'fields' ), 'id' ) ) );
        }
        if ( $next <= max( $used ) ) {
            throw Definitions::refused( sprintf( 'ASE\'s field ID counter reads %1$d while field %2$d exists, so a new field would share an existing field\'s values.', $next, max( $used ) ) );
        }
        return $next;
    }

    private static function new_field( int $id, array $change ): array {
        $types = array_keys( Ase::cfg()->fields );
        if ( ! in_array( $change['type'] ?? null, $types, true ) ) {
            throw Definitions::refused( sprintf( 'A new field needs a type: %s.', implode( ', ', $types ) ) );
        }
        if ( ! isset( $change['name'] ) || ! is_string( $change['name'] ) ) {
            throw Definitions::refused( 'A new field needs a name.' );
        }
        return array(
            'id'                => $id,
            'name'              => $change['name'],
            'label'             => $change['name'],
            'type'              => $change['type'],
            'notes'             => '',
            'parent_id'         => 0,
            'options'           => array(),
            'column_width'      => 'full',
            'conditional_logic' => array(),
        );
    }

    private static function merged_field( array $field, array $change, array $planned ): array {
        $new     = ! array_key_exists( 'id', $change );
        $allowed = array( 'id', 'name', 'label', 'type', 'notes', 'parent_id', 'parent', 'options', 'column_width', 'conditional_logic' );
        foreach ( array_diff( array_keys( $change ), $allowed ) as $unknown ) {
            throw Definitions::refused( sprintf( 'A field has no "%1$s". It takes %2$s.', $unknown, implode( ', ', $allowed ) ) );
        }
        if ( isset( $change['type'] ) && $change['type'] !== $field['type'] ) {
            throw Definitions::refused( sprintf( 'Field "%1$s" is of type %2$s, and its stored values are in that type\'s form, so the type is not changed. Add a new field instead.', $field['name'], $field['type'] ) );
        }
        $parent = self::parent_of( $change, (int) $field['parent_id'], $planned );
        if ( ! $new && $parent !== (int) $field['parent_id'] ) {
            throw Definitions::refused( sprintf( 'Field "%s" keeps its parent: its stored values are bound to it. Add a new field instead.', $field['name'] ) );
        }
        $field['parent_id'] = $parent;
        foreach ( array( 'name', 'label', 'notes', 'column_width' ) as $part ) {
            if ( ! array_key_exists( $part, $change ) ) {
                continue;
            }
            if ( ! is_string( $change[ $part ] ) ) {
                throw Definitions::refused( sprintf( 'A field\'s %s must be text.', $part ) );
            }
            $field[ $part ] = 'label' === $part ? \sanitize_text_field( $change[ $part ] ) : ( 'notes' === $part ? \wp_kses_post( $change[ $part ] ) : $change[ $part ] );
        }
        $widths = function_exists( 'cfgroup_get_column_width_choices' ) ? array_keys( \cfgroup_get_column_width_choices() ) : array();
        if ( isset( $change['column_width'] ) && ! in_array( $change['column_width'], $widths, true ) ) {
            throw Definitions::refused( sprintf( 'column_width must be one of %s.', implode( ', ', $widths ) ) );
        }
        if ( isset( $change['options'] ) ) {
            $field['options'] = self::merged_options( $field, $change['options'] );
        }
        return $field;
    }

    private static function parent_of( array $change, int $stored, array $planned ): int {
        if ( ! isset( $change['parent'] ) && ! isset( $change['parent_id'] ) ) {
            return $stored;
        }
        if ( 0 === ( $change['parent_id'] ?? null ) ) {
            return 0;
        }
        $repeaters = array();
        foreach ( $planned as $id => $field ) {
            if ( 'repeater' === $field['type'] && ( isset( $change['parent_id'] ) ? $change['parent_id'] === $id : $change['parent'] === $field['name'] ) ) {
                $repeaters[] = $id;
            }
        }
        if ( 1 !== count( $repeaters ) ) {
            throw Definitions::refused( sprintf( 'parent must name one repeater of this group, or parent_id be its ID; %d match.', count( $repeaters ) ) );
        }
        return $repeaters[0];
    }

    private static function merged_options( array $field, $sent ): array {
        if ( ! is_array( $sent ) ) {
            throw Definitions::refused( 'A field\'s options must be an object.' );
        }
        $options = is_array( $field['options'] ) ? $field['options'] : array();
        $known   = self::known_options( (string) $field['type'] );
        foreach ( $sent as $name => $value ) {
            if ( null !== $known && ! isset( $known[ $name ] ) && ! array_key_exists( $name, $options ) ) {
                throw Definitions::refused( sprintf( 'A %1$s field has no option "%2$s". ASE\'s options for it are %3$s.', $field['type'], $name, array() === $known ? 'none' : implode( ', ', array_keys( $known ) ) ) );
            }
            if ( 'choices' === $name ) {
                $value = self::choice_map( $value );
            } elseif ( is_bool( $value ) || ( $known[ $name ] ?? in_array( $name, self::SWITCHES, true ) ) ) {
                $value = Definitions::flag( 'Option ' . $name, $value ) ? 1 : 0;
            } elseif ( is_scalar( $value ) || null === $value ) {
                $value = \current_user_can( 'unfiltered_html' ) ? (string) $value : \wp_kses_post( (string) $value );
            } elseif ( ! is_array( $value ) || array_filter( $value, 'is_scalar' ) !== $value ) {
                throw Definitions::refused( sprintf( 'Option %s must be text, a number, true or false, or a list of them.', $name ) );
            } else {
                $value = array_map( 'sanitize_text_field', array_map( 'strval', $value ) );
            }
            $options[ $name ] = $value;
        }
        return $options;
    }

    private static function known_options( string $type ): ?array {
        $level = ob_get_level();
        ob_start();
        try {
            Ase::cfg()->fields[ $type ]->options_html(
                0,
                (object) array(
                    'type'    => $type,
                    'options' => array(),
                )
            );
            $form = (string) ob_get_clean();
        } catch ( \Throwable $error ) {
            while ( ob_get_level() > $level ) {
                ob_end_clean();
            }
            return null;
        }
        preg_match_all( '/\[options\]\[(\w+)\]/', $form, $found );
        preg_match_all( '/<input(?=[^>]*\bclass="(?:[^"]* )?true_false[ "])[^>]*\[options\]\[(\w+)\]"/', $form, $switches );
        return array_fill_keys( $switches[1], true ) + array_fill_keys( $found[1], false );
    }

    private static function choice_map( $sent ): array {
        $map = array();
        foreach ( is_array( $sent ) ? $sent : array( null ) as $choice ) {
            $value = is_array( $choice ) ? $choice['value'] ?? null : $choice;
            $label = is_array( $choice ) ? $choice['label'] ?? $value : $choice;
            if ( ! is_scalar( $value ) || ! is_scalar( $label ) || is_bool( $value ) ) {
                throw Definitions::refused( 'choices must be a list of {"value": "...", "label": "..."} objects, or of texts that are both.' );
            }
            $value = (string) $value;
            if ( isset( $map[ $value ] ) ) {
                throw Definitions::refused( sprintf( 'Two choices have the value "%s".', $value ) );
            }
            $map[ $value ] = \current_user_can( 'unfiltered_html' ) ? (string) $label : \wp_kses_post( (string) $label );
        }
        self::choice_lines( $map );
        return $map;
    }

    private static function choice_lines( $map ): string {
        $lines = array();
        foreach ( is_array( $map ) ? $map : array() as $value => $label ) {
            $line = $value . ' : ' . $label;
            if ( trim( $line ) !== $line || preg_match( '/[\r\n]/', $line ) || strpos( $line, ' : ' ) !== strlen( (string) $value ) || '' === (string) $value ) {
                throw Definitions::refused( sprintf( 'ASE cannot keep the choice "%s": a value may not be empty or hold " : ", and neither value nor label may start or end with a space or hold a line break.', $line ) );
            }
            $lines[] = $line;
        }
        return implode( "\n", $lines );
    }

    private static function planned_logic( array $field, $sent, array $planned ): array {
        $groups = is_array( $sent ) ? $sent['groups'] ?? array() : array();
        if ( array() === $groups || ! Definitions::flag( 'conditional_logic.enabled', $sent['enabled'] ?? true ) ) {
            return array(
                'enabled' => 0,
                'groups'  => array(),
            );
        }
        $logic = array();
        foreach ( is_array( $groups ) ? $groups : array( null ) as $rules ) {
            $all = array();
            foreach ( is_array( $rules ) ? $rules : array( null ) as $rule ) {
                $all[] = self::planned_rule( $field, $rule, $planned );
            }
            $logic[] = $all;
        }
        if ( count( $logic ) > \cfgroup_conditional_logic::MAX_OR_GROUPS || max( array_map( 'count', $logic ) ) > \cfgroup_conditional_logic::MAX_AND_RULES ) {
            throw Definitions::refused( sprintf( 'ASE keeps at most %1$d groups of %2$d conditional rules.', \cfgroup_conditional_logic::MAX_OR_GROUPS, \cfgroup_conditional_logic::MAX_AND_RULES ) );
        }
        return array(
            'enabled' => 1,
            'groups'  => $logic,
        );
    }

    private static function planned_rule( array $field, $rule, array $planned ): array {
        if ( ! is_array( $rule ) || ( ! isset( $rule['field_id'] ) && ! isset( $rule['field'] ) ) ) {
            throw Definitions::refused( 'conditional_logic.groups must be a list of lists of {"field": "name", "operator": "==", "value": "..."} rules.' );
        }
        foreach ( $planned as $id => $other ) {
            $named = isset( $rule['field_id'] ) ? $rule['field_id'] === $id : $rule['field'] === $other['name'];
            if ( ! $named || $id === (int) $field['id'] || (int) $other['parent_id'] !== (int) $field['parent_id'] || \cfgroup_conditional_logic::is_layout_type( $other['type'] ) ) {
                continue;
            }
            $operators = \cfgroup_conditional_logic::operators_for_type( $other['type'] );
            $operator  = $rule['operator'] ?? '==';
            if ( ! in_array( $operator, $operators, true ) ) {
                throw Definitions::refused( sprintf( 'A rule about a %1$s field takes the operators %2$s.', $other['type'], implode( ', ', $operators ) ) );
            }
            return array(
                'field_id' => $id,
                'operator' => $operator,
                'value'    => $rule['value'] ?? '',
            );
        }
        throw Definitions::refused( sprintf( 'The conditional rule of "%1$s" names "%2$s", which is no other field at its level that holds a value.', $field['name'], (string) ( $rule['field_id'] ?? $rule['field'] ) ) );
    }

    private static function require_sound( array $planned, array $changed, array $removed ): void {
        $names = array();
        foreach ( $planned as $id => $field ) {
            $names[ strtolower( (string) $field['name'] ) ][] = $id;
            foreach ( $field['conditional_logic']['groups'] ?? array() as $rules ) {
                foreach ( array_intersect( array_map( 'intval', array_column( $rules, 'field_id' ) ), $removed ) as $gone ) {
                    throw Definitions::refused( sprintf( 'Field "%1$s" is shown or hidden by field %2$d, which this call removes. Send its conditional_logic too.', $field['name'], $gone ) );
                }
            }
        }
        foreach ( $changed as $id ) {
            $name = (string) $planned[ $id ]['name'];
            $seen = array();
            for ( $at = $id; isset( $planned[ $at ] ); $at = (int) $planned[ $at ]['parent_id'] ) {
                if ( isset( $seen[ $at ] ) ) {
                    throw Definitions::refused( sprintf( 'Repeater "%s" would be inside itself.', $name ) );
                }
                $seen[ $at ] = true;
            }
            if ( ! preg_match( '/^[A-Za-z0-9][A-Za-z0-9_-]*\z/', $name ) || ctype_digit( $name ) || 'value' === strtolower( $name ) ) {
                throw Definitions::refused( sprintf( '"%s" cannot be a field name: use letters, digits, underscores or hyphens, starting with a letter or digit, not a number alone and not "value", which ASE\'s save reads as something else.', $name ) );
            }
            if ( count( $names[ strtolower( $name ) ] ) > 1 ) {
                throw Definitions::refused( sprintf( 'Two fields of the group would be named "%s". ASE keeps values under the name, so saving one would delete the other\'s.', $name ) );
            }
        }
    }

    private static function require_renamable( array $stored, array $fields ): void {
        $names = array_column( $fields, 'name', 'id' );
        foreach ( $stored as $field ) {
            $name = $names[ $field['id'] ] ?? $field['name'];
            if ( $name !== $field['name'] && 0 !== Ase::count_rows( Ase::TERM_VALUES, 'field_id = %d', array( (int) $field['id'] ) ) ) {
                throw Definitions::refused( sprintf( 'Field "%1$s" holds term values (or they could not be counted), and ASE does not move those to the new name "%2$s".', $field['name'], $name ) );
            }
        }
    }

    private static function require_removable( array $removed, bool $delete_values ): void {
        $held = Ase::values_held( $removed );
        if ( 0 === $held ) {
            return;
        }
        $values = null === $held ? 'the values they hold (they could not be counted)' : sprintf( 'the %d values they hold', $held );
        if ( ! $delete_values ) {
            throw Definitions::refused( sprintf( 'Removing field(s) %1$s makes ASE delete %2$s. Send delete_values: true to remove them with their values.', implode( ', ', $removed ), $values ) );
        }
        if ( Draft_Mode::strict() ) {
            throw new Strict_Refusal(
                Strict_Refusal::LEAD . ' A person removes the fields in ASE. Nothing was changed.',
                sprintf( 'Removing field(s) %1$s would delete %2$s, those of published content included. %3$s', implode( ', ', $removed ), $values, Strict_Refusal::SCOPE ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
    }

    private static function with_descendants( array $stored, array $remove ): array {
        $unknown = array_diff( $remove, array_map( 'intval', array_column( $stored, 'id' ) ) );
        if ( array() !== $unknown ) {
            throw Definitions::refused( sprintf( 'This group has no field with ID %s.', implode( ', ', $unknown ) ) );
        }
        do {
            $count = count( $remove );
            foreach ( $stored as $field ) {
                if ( in_array( (int) $field['parent_id'], $remove, true ) && ! in_array( (int) $field['id'], $remove, true ) ) {
                    $remove[] = (int) $field['id'];
                }
            }
        } while ( count( $remove ) > $count );
        return $remove;
    }

    private static function planned_rules( $sent ): array {
        $placement = is_array( $sent ) ? $sent['placement'] ?? 'posts' : null;
        if ( ! is_string( $placement ) || ! isset( self::PLACEMENTS[ $placement ] ) ) {
            throw Definitions::refused( sprintf( 'settings.rules must be an object whose placement is one of %s.', implode( ', ', array_keys( self::PLACEMENTS ) ) ) );
        }
        unset( $sent['placement'] );
        $rules = array();
        foreach ( $sent as $name => $rule ) {
            if ( ! in_array( $name, self::PLACEMENTS[ $placement ], true ) ) {
                throw Definitions::refused( sprintf( 'ASE reads no rule "%1$s" for the placement %2$s. It reads %3$s.', $name, $placement, implode( ', ', self::PLACEMENTS[ $placement ] ) ) );
            }
            $operator = is_array( $rule ) ? $rule['operator'] ?? '==' : null;
            $values   = is_array( $rule ) ? $rule['values'] ?? ( isset( $rule['operator'] ) ? null : $rule ) : null;
            if ( ! in_array( $operator, array( '==', '!=' ), true ) || ! is_array( $values ) || array() === $values || array_filter( $values, 'is_scalar' ) !== $values ) {
                throw Definitions::refused( sprintf( 'Rule %s must be a list of values, or {"operator": "==" or "!=", "values": [...]}.', $name ) );
            }
            $values = array_values( array_map( 'strval', $values ) );
            foreach ( $values as $value ) {
                if ( ! self::exists( $name, $value ) ) {
                    throw Definitions::refused( sprintf( 'Rule %1$s names "%2$s", which this site does not have.', $name, $value ) );
                }
            }
            $rules[ $name ] = array(
                'operator' => $operator,
                'values'   => $values,
            );
        }
        if ( array() === $rules ) {
            throw Definitions::refused( sprintf( 'ASE shows a group nowhere without a rule. For the placement %1$s send one of %2$s.', $placement, implode( ', ', self::PLACEMENTS[ $placement ] ) ) );
        }
        return array( 'placement' => $placement ) + $rules;
    }

    private static function exists( string $rule, string $value ): bool {
        switch ( $rule ) {
            case 'post_types':
                return Registration_Slug::is_registered( 'post_type', $value );
            case 'taxonomies':
                return Registration_Slug::is_registered( 'taxonomy', $value );
            case 'user_roles':
                return null !== \get_role( $value );
            case 'post_ids':
                return ctype_digit( $value ) && null !== \get_post( (int) $value );
            case 'term_ids':
                return ctype_digit( $value ) && \get_term( (int) $value ) instanceof \WP_Term;
            case 'options_pages':
                return null !== Definitions::options_page_screen( $value );
            case 'post_formats':
                return 'standard' === $value || array_key_exists( $value, \get_post_format_strings() );
        }
        return '' !== $value;
    }

    private static function shown_rules( array $stored ): array {
        $rules = array();
        foreach ( $stored as $name => $rule ) {
            $values = (array) ( $rule['values'] ?? array() );
            if ( 'placement' === $name ) {
                $rules[ $name ] = (string) reset( $values );
                continue;
            }
            $operator       = (array) ( $rule['operator'] ?? '==' );
            $rules[ $name ] = array(
                'operator' => (string) reset( $operator ),
                'values'   => array_values( array_map( 'strval', $values ) ),
            );
        }
        return $rules;
    }

    private static function planned_extras( array $stored, $sent, string $placement ): array {
        if ( ! is_array( $sent ) ) {
            throw Definitions::refused( 'settings.extras must be an object.' );
        }
        $choices = array(
            'context'    => array( 'normal', 'side' ),
            'tab_layout' => array( 'horizontal', 'vertical' ),
        );
        foreach ( $sent as $name => $value ) {
            if ( isset( $choices[ $name ] ) ) {
                $valid = in_array( $value, $choices[ $name ], true );
            } elseif ( 'order' === $name ) {
                $valid = is_int( $value );
            } elseif ( 'hide_editor' === $name || 'show_in_rest_api' === $name ) {
                $value = Definitions::flag( 'Extra ' . $name, $value ) ? 1 : 0;
                $valid = true;
            } else {
                throw Definitions::refused( sprintf( 'ASE has no extra "%s". It has order, context, tab_layout, hide_editor and show_in_rest_api.', $name ) );
            }
            if ( ! $valid ) {
                throw Definitions::refused( sprintf( 'Extra %1$s must be %2$s.', $name, isset( $choices[ $name ] ) ? implode( ' or ', $choices[ $name ] ) : 'a whole number' ) );
            }
            $stored[ $name ] = $value;
        }
        if ( isset( $sent['show_in_rest_api'] ) && 1 === $stored['show_in_rest_api'] && 'options-pages' === $placement ) {
            throw Definitions::refused( 'ASE gives options page fields no REST API output, so show_in_rest_api cannot be on.' );
        }
        return $stored;
    }

    private static function shown( array $field ): array {
        $shown = array(
            'id'           => (int) $field['id'],
            'name'         => (string) $field['name'],
            'label'        => (string) $field['label'],
            'type'         => (string) $field['type'],
            'parent_id'    => (int) ( $field['parent_id'] ?? 0 ),
            'notes'        => (string) ( $field['notes'] ?? '' ),
            'column_width' => (string) ( $field['column_width'] ?? '' ),
        );
        if ( ! empty( $field['options'] ) && is_array( $field['options'] ) ) {
            $shown['options'] = $field['options'];
            if ( isset( $field['options']['choices'] ) ) {
                $shown['options']['choices'] = self::choice_list( $field['options']['choices'] );
            }
        }
        if ( ! empty( $field['conditional_logic']['enabled'] ) ) {
            $shown['conditional_logic'] = $field['conditional_logic'];
        }
        return $shown;
    }

    private static function title( $title ): string {
        $title = is_string( $title ) ? \sanitize_text_field( $title ) : '';
        if ( '' === $title ) {
            throw Definitions::refused( 'A field group needs a title.' );
        }
        return $title;
    }

    private static function require_known( array $sent ): void {
        foreach ( array_diff( array_keys( $sent ), array( 'title', 'fields', 'rules', 'extras' ) ) as $unknown ) {
            throw Definitions::refused( sprintf( 'A field group has no setting "%s". It has title, fields, rules and extras.', $unknown ) );
        }
    }
}
