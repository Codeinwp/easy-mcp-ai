<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Repair_Field_Keys extends Base_Tool {

    use Acf_Definition_Tool;

    public function get_name() {
        return 'wp_acf_repair_field_keys';
    }

    public function get_description() {
        return 'Repairs stored ACF values that have lost their field. ACF keeps the key of a value\'s field beside the value (`_hero` = `field_…` beside `hero`); when that key is missing or no field has it, get_field() returns an image as its ID, a repeater as its number of rows and a group as nothing. This tool writes the field\'s key there and never changes a value. Send `field` (its sub fields are included) or `group`. Dry run by default; send `dry_run` false to write. It covers posts, their revisions, terms, users, comments and options pages, for definitions in the database, JSON files and PHP alike. A value is repaired only where the field\'s group appears on that object and no other field could own it; the rest are counted in `left` with the reason. When a field\'s key was changed, send the previous key as `old_key` to move every value that still carries it. A call writes up to 500 keys; repeat it while `more` is true. Values inside ACF blocks are not checked. Returns { changed, dry_run, unknown_key, missing_key, examples: [{ on, name, was }], left: [{ count, reason }], more, notice }.';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'field'   => array(
                    'type'        => 'string',
                    'description' => 'The key (field_…) or post ID of the field whose values are repaired, sub fields included.',
                ),
                'group'   => array(
                    'type'        => 'string',
                    'description' => 'Instead of `field`: the key (group_…) or post ID of a field group, for every field in it.',
                ),
                'old_key' => array(
                    'type'        => 'string',
                    'description' => 'With `field`: a key no field has any more. Every value that carries it under this field\'s name is given to this field.',
                ),
                'dry_run' => self::dry_run_schema(),
            ),
        );
    }

    public function execute( array $arguments ) {
        Acf_Definitions::require_access();
        $dry_run = self::boolean_arg( $arguments, 'dry_run', true, 'Nothing was changed.' );
        $field   = self::selector_arg( $arguments, 'field' );
        $group   = self::selector_arg( $arguments, 'group' );
        $old_key = self::selector_arg( $arguments, 'old_key' );
        if ( ( '' === $field ) === ( '' === $group ) ) {
            throw Acf_Definitions::refusal( 'Send `field` or `group`, one of them.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $references = new Acf_Field_References( ! $dry_run );
        if ( '' !== $old_key ) {
            $position = self::carried_field( $field, $old_key );
            $outcome  = $references->carry( $position, $old_key, Acf_Definitions::fields()[ $position ]['key'] );
        } else {
            $outcome = $references->repair( '' !== $field ? Acf_Definitions::with_sub_fields( Acf_Definitions::find_field( $field ) ) : self::group_fields( $group ) );
        }
        $found = $outcome['unknown_key'] + $outcome['missing_key'];
        $reply = array( 'changed' => ! $dry_run && $found > 0, 'dry_run' => $dry_run ) + self::shown_outcome( $outcome );
        if ( $outcome['more'] ) {
            $reply['notice'] = 0 === $found
                ? 'The call ran out of time before it found a value to repair. Send one field at a time.'
                : ( $dry_run ? 'The call ran out of time, so there may be more values than counted.' : 'There are more values to repair: send the same call again.' );
        } elseif ( 0 === $found && array() !== $outcome['left'] ) {
            $reply['notice'] = 'No value could be repaired, so nothing was changed. `left` says why.';
        } elseif ( 0 === $found ) {
            $reply['notice'] = '' === $old_key ? 'Every stored value already has the right key, so nothing was changed.' : sprintf( 'No stored value carries the key %s, so nothing was changed.', $old_key );
        }
        return $reply;
    }

    private static function carried_field( string $field, string $old_key ): int {
        if ( '' === $field ) {
            throw Acf_Definitions::refusal( '`old_key` needs `field`: the field that takes over its values.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 1 !== preg_match( '/^field_\S+\z/', $old_key ) ) {
            throw Acf_Definitions::refusal( '`old_key` must be a field key: field_ and what follows it.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( in_array( $old_key, array_column( Acf_Definitions::fields(), 'key' ), true ) ) {
            throw Acf_Definitions::refusal( sprintf( 'A field still has the key %s, so its values are that field\'s.', $old_key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return Acf_Definitions::find_field( $field );
    }

    private static function group_fields( string $group ): array {
        return array_keys( array_column( Acf_Definitions::fields(), 'group' ), Acf_Definitions::find_group( $group ), true );
    }
}
