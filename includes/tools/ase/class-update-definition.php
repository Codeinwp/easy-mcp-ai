<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Definition extends Base_Tool {

    use Ase_Tool;

    public function get_name() {
        return 'wp_ase_update_definition';
    }

    public function get_description() {
        return 'Changes a field group, custom post type, custom taxonomy or options page of Admin and Site Enhancements (ASE) Pro. Required: `id`. Send in `settings` only what changes, with ASE\'s own names'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_ase_get_definition' ) ? ' as wp_ase_get_definition returns them' : '' )
            . '; the rest is kept. In a field group, a field sent with its id is changed (options are merged), one without an id is added after the others, and one is removed only when `remove_fields` names its id. A field\'s type and parent do not change, nor does the slug of a post type, taxonomy or options page. Renaming a field moves its stored values with it. Removing a field that holds values is refused, naming how many, unless `delete_values` is true: ASE deletes them for good. rules is replaced whole, extras is merged. Returns { updated, id, kind, title, status, settings, changed, stored_differently?, notice? }; updated is false when everything sent was already stored. Requires ASE Pro 9.5 with Custom Content Types on, and manage_options.';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return $this->ase_annotations( 'delete' );
    }

    public function get_approval_policy( array $arguments ) {
        return empty( $arguments['delete_values'] ) ? parent::get_approval_policy( $arguments ) : 'always';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id'            => array(
                    'type'        => 'integer',
                    'description' => 'The definition\'s ID.',
                ),
                'settings'      => array(
                    'type'        => 'object',
                    'description' => 'Only what changes, with ASE\'s own names.',
                ),
                'status'        => array(
                    'type'        => 'string',
                    'enum'        => array( 'publish', 'draft' ),
                    'description' => 'draft stops ASE registering it. Default: as it is.',
                ),
                'remove_fields' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'integer' ),
                    'description' => 'Field group only: IDs of the fields to remove. A repeater goes with its sub-fields.',
                ),
                'delete_values' => array(
                    'type'        => 'boolean',
                    'description' => 'Allow removing fields that hold values, which ASE then deletes for good. Default false.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        Ase::require_writable();
        $id     = $this->parse_required_id( $arguments['id'] ?? null, 'id' );
        $sent   = self::settings_of( $arguments );
        $remove = self::whole_number_list( $arguments['remove_fields'] ?? array(), 'remove_fields', 'a field ID', 1 );
        $values = self::boolean_arg( $arguments, 'delete_values', false, 'Nothing was changed.' );
        return $this->while_locked(
            static function ( callable $keep ) use ( $id, $sent, $remove, $values, $arguments ): array {
                list( $kind, $post ) = Definitions::find( $id );
                if ( array() !== $remove && 'field_group' !== $kind ) {
                    throw Definitions::refused( 'remove_fields is for a field group.' );
                }
                $status = self::status_of( $arguments, $post->post_status );
                $before = Definitions::read( $kind, $post );
                $handed = 'field_group' === $kind
                    ? Field_Groups::update( $post, $sent, $remove, $values, $status, $keep )
                    : Definitions::update( $kind, $post, $sent, $status, $keep );
                if ( null === $handed ) {
                    return array( 'updated' => false ) + $before + array(
                        'changed' => array(),
                        'notice'  => 'Everything sent was already stored. Nothing was changed.',
                    );
                }
                return self::reply( $before, Definitions::read( $kind, Definitions::find( $id )[1] ), $handed );
            }
        );
    }

    private static function reply( array $before, array $after, array $handed ): array {
        $changed = Definitions::changed( $before['settings'], $after['settings'] );
        foreach ( array( 'title', 'status' ) as $part ) {
            if ( $before[ $part ] !== $after[ $part ] && ! in_array( $part, $changed, true ) ) {
                $changed[] = $part;
            }
        }
        if ( array() === $changed ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'ASE answered that it saved the %s, but nothing reads back changed.', Definitions::KINDS[ $after['kind'] ]['label'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $reply  = array( 'updated' => true ) + $after + array( 'changed' => $changed );
        $differ = Definitions::stored_differently( $handed, $after['settings'] );
        if ( array() !== $differ ) {
            $reply['stored_differently'] = $differ;
        }
        if ( 'field_group' !== $after['kind'] ) {
            $reply['notice'] = 'ASE registers the change from the next request.';
            return $reply;
        }
        $removed = array_values( array_diff( array_column( $before['settings']['fields'], 'id' ), array_column( $after['settings']['fields'], 'id' ) ) );
        if ( array() !== $removed && 0 !== Ase::count_rows( Ase::TERM_VALUES, 'field_id IN (' . implode( ',', array_fill( 0, count( $removed ), '%d' ) ) . ')', $removed ) ) {
            $reply['notice'] = 'ASE deleted the removed fields\' values of posts and options pages. The ones terms hold stay in the database, where ASE no longer reads them.';
        }
        return $reply;
    }
}
