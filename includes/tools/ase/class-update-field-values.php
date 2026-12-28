<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Field_Values extends Base_Tool {

    use Ase_Tool;

    public function get_name() {
        return 'wp_ase_update_field_values';
    }

    public function get_description() {
        return 'Writes custom field values of Admin and Site Enhancements (ASE) Pro on a post, a taxonomy term or one of its options pages, through ASE, so ASE reads them'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_update_post_meta' ) ? '; use this rather than wp_update_post_meta for ASE fields' : '' )
            . '. Send exactly one of `post_id`, `term_id` and `options_page` (its menu slug), and `values`: field names and values, in the form '
            . ( Post_Type_Tool_Hint::may_describe( 'wp_ase_get_field_values' ) ? 'wp_ase_get_field_values returns' : 'ASE stores' )
            . '. Fields not sent keep their values. null clears a field. A list and a repeater\'s rows are replaced whole. Dates are YYYY-MM-DD, times HH:MM, both YYYY-MM-DD HH:MM; a link is {"url","text","target"}; files and images are attachment IDs. A value the field does not take is refused before anything is saved. Returns { updated, values, previous, stored_differently?, dropped_meta?, notice? }: change history cannot undo this write, so keep `previous`, the values as they were, to send them back. Requires ASE Pro 9.5 with Custom Content Types on, edit_posts, and permission to edit the post or term, or the options page\'s own capability.';
    }

    public function get_required_capability() {
        return 'edit_posts';
    }

    public function get_annotations() {
        return $this->ase_annotations( 'write' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => self::target_properties() + array(
                'values' => array(
                    'type'        => 'object',
                    'description' => 'Field name => value.',
                ),
            ),
            'required'   => array( 'values' ),
        );
    }

    public function execute( array $arguments ) {
        Ase::require_writable();
        $values = $arguments['values'] ?? null;
        if ( ! is_array( $values ) || array() === $values ) {
            throw Definitions::refused( 'values must be an object of field names and values.' );
        }
        return $this->while_locked(
            function ( callable $keep ) use ( $arguments, $values ): array {
                return $this->write( $this->target( $arguments ), $values, $keep );
            }
        );
    }

    private function write( Values_Target $target, array $values, callable $keep ): array {
        $fields = $target->fields();
        $raw    = array();
        foreach ( $values as $name => $value ) {
            if ( ! isset( $fields[ $name ] ) ) {
                throw Definitions::refused( sprintf( 'No ASE field "%1$s" here. The fields are %2$s.', $name, array() === $fields ? 'none' : implode( ', ', array_keys( $fields ) ) ) );
            }
            $raw[ $name ] = Value_Codec::raw( $fields[ $name ], $value, $target->all_fields(), (string) $name );
        }
        $every    = array_map( 'strval', array_keys( $fields ) );
        $sent     = array_flip( array_map( 'strval', array_keys( $raw ) ) );
        $stored   = $target->raw_values();
        $before   = $target->shown( $stored, $every );
        $previous = array_intersect_key( $before, $sent );
        $handed   = $target->shown( $raw, array_keys( $raw ) );
        if ( $handed === $previous ) {
            return array( 'updated' => false ) + $target->named() + array(
                'values'   => $previous,
                'previous' => $previous,
                'notice'   => 'Every field sent already holds that value, so nothing was saved.',
            );
        }
        $dropped = $target->save( $raw, $stored, $keep );
        if ( $target->post_id() > 0 ) {
            $this->clear_page_cache( array( $target->post_id() ) );
        }
        $after = $target->shown( $target->raw_values(), $every );
        $lost  = array_keys( array_filter( array_diff_key( $before, $sent ), static function ( $value, $name ) use ( $after ): bool {
            return $value !== $after[ $name ];
        }, ARRAY_FILTER_USE_BOTH ) );
        $now    = array_intersect_key( $after, $sent );
        $differ = array_filter(
            $handed,
            static function ( $value, $name ) use ( $now ): bool {
                return $value !== $now[ $name ];
            },
            ARRAY_FILTER_USE_BOTH
        );
        $missing = array_filter(
            array_intersect_key( $now, $differ ),
            static function ( $value ): bool {
                return null === $value || array() === $value;
            }
        );
        $wrong = array();
        if ( $now === $previous ) {
            $wrong[] = 'every field sent reads back as it was';
        } elseif ( array() !== $missing ) {
            $other   = array_keys( array_diff_key( $differ, $missing ) );
            $wrong[] = sprintf( 'it stored none for %1$s%2$s', implode( ', ', array_keys( $missing ) ), array() === $other ? '' : ', and stored other than sent ' . implode( ', ', $other ) );
        }
        if ( array() !== $lost ) {
            $wrong[] = sprintf( 'its save also changed %s, which this call did not send', implode( ', ', $lost ) );
        }
        if ( array() !== $wrong ) {
            throw self::failed( implode( '; ', $wrong ), array_intersect_key( $before, $sent + array_flip( $lost ) ), $dropped );
        }
        $reply   = array( 'updated' => true ) + $target->named() + array(
            'values'   => $now,
            'previous' => $previous,
        );
        $notices = array();
        if ( array() !== $differ ) {
            $reply['stored_differently'] = array_keys( $differ );
            $notices[]                   = 'ASE stored the fields in stored_differently other than sent; values holds what it stored.';
        }
        if ( array() !== $dropped ) {
            $reply['dropped_meta'] = $dropped;
            $notices[]             = 'ASE\'s save deletes every meta row named like a field it writes. dropped_meta holds the ones that were no ASE value, so ASE never showed them.';
        }
        return array() === $notices ? $reply : $reply + array( 'notice' => implode( ' ', $notices ) );
    }

    private static function failed( string $what, array $held, array $dropped ): Detailed_Runtime_Error {
        $rows = array() === $dropped ? '' : ' The save also deleted plain meta rows of the same names, which held: ' . \wp_json_encode( $dropped );
        return Detailed_Runtime_Error::fitted( sprintf( 'ASE answered that it saved the values, but %1$s. Before the call they held: %2$s%3$s', $what, \wp_json_encode( $held ), $rows ) );
    }
}
