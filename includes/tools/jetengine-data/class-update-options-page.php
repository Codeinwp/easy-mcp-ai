<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Options_Page extends Options_Page_Tool {

    public function get_name() {
        return 'wp_jetengine_update_options_page';
    }

    public function get_description() {
        return 'Changes values of a JetEngine options page, saved by JetEngine itself through each field\'s own sanitizer, as its screen saves them. Required: `page` (the page\'s slug), `values`: field names and new values, e.g. { "phone": "+33 1 23 45", "show_banner": "true" }; fields not sent keep their values. A checkbox field takes the list of its ticked option keys. An unknown field name is refused. Returns { updated, page, changed, values, stored_differently? }: values holds each sent field read back, changed names the fields whose stored value changed, updated is false and nothing is saved when every value sent is already stored, and stored_differently lists any field JetEngine saved as another value. Requires JetEngine and the page\'s own capability (manage_options unless the page names another).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'page'   => array(
                    'type'        => 'string',
                    'description' => 'The options page\'s slug.',
                ),
                'values' => array(
                    'type'        => 'object',
                    'description' => 'Field names and new values. A checkbox takes the list of its ticked option keys; a repeater a list of objects.',
                ),
            ),
            'required'   => array( 'page', 'values' ),
        );
    }

    public function execute( array $arguments ) {
        $page   = self::page( $arguments );
        $fields = self::fields( $page );
        $sent   = $arguments['values'] ?? null;
        if ( ! is_array( $sent ) || array() === $sent || array_keys( $sent ) === range( 0, count( $sent ) - 1 ) ) {
            throw Detailed_Runtime_Error::for_validation( 'values must be an object of field names and values, with at least one field. Nothing was changed.' );
        }
        $unknown = array_diff( array_map( 'strval', array_keys( $sent ) ), array_keys( $fields ) );
        if ( array() !== $unknown ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%1$s %2$s not a field of JetEngine options page "%3$s" (its fields: %4$s). Nothing was changed.', implode( ', ', $unknown ), 1 === count( $unknown ) ? 'is' : 'are', (string) $page->slug, implode( ', ', array_keys( $fields ) ) ) );
        }

        return $this->while_locked( fn() => $this->save( $page, $fields, $sent ) );
    }

    private function save( object $page, array $fields, array $sent ): array {
        $names  = array_map( 'strval', array_keys( $sent ) );
        $before = self::values( $page, $names );
        $expected = array();
        foreach ( $sent as $name => $value ) {
            $expected[ $name ] = self::stored_form( $fields[ $name ], $value );
        }
        if ( self::all_same( $expected, $before ) ) {
            return array(
                'updated' => false,
                'page'    => (string) $page->slug,
                'changed' => array(),
                'values'  => $before,
                'notice'  => 'Every value sent is already stored, so nothing was saved.',
            );
        }

        $form = array();
        foreach ( $sent as $name => $value ) {
            $form[ $name ] = self::as_form( $fields[ $name ], $value );
        }
        $this->keep_lock();
        $page->update_options( \wp_slash( $form ), false );

        $after   = self::values( $page, $names );
        $changed = array();
        foreach ( $names as $name ) {
            if ( ! Field_Value::same( $before[ $name ], $after[ $name ] ) ) {
                $changed[] = $name;
            }
        }
        $result = array(
            'updated' => array() !== $changed,
            'page'    => (string) $page->slug,
            'changed' => $changed,
            'values'  => $after,
        );
        $differ = array();
        foreach ( $expected as $name => $value ) {
            if ( ! Field_Value::same( $value, $after[ $name ] ) ) {
                $differ[ $name ] = $after[ $name ];
            }
        }
        if ( array() !== $differ ) {
            $result['stored_differently'] = $differ;
        }
        if ( array() === $changed ) {
            $result['notice'] = 'JetEngine saved the page, but every value it stored was already stored.';
        }
        return $result;
    }

    private static function as_form( array $field, $value ) {
        if ( ! in_array( $field['type'] ?? '', array( 'checkbox', 'checkbox-raw' ), true ) || ! is_array( $value ) || ( array() !== $value && array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) ) {
            return $value;
        }
        $ticked = array_map( 'strval', $value );
        $form   = array();
        foreach ( array_unique( array_merge( array_map( 'strval', array_keys( is_array( $field['options'] ?? null ) ? $field['options'] : array() ) ), $ticked ) ) as $key ) {
            $form[ $key ] = in_array( $key, $ticked, true ) ? 'true' : 'false';
        }
        return $form;
    }

    private static function stored_form( array $field, $value ) {
        $form = self::as_form( $field, $value );
        if ( $form === $value || empty( $field['is_array'] ) ) {
            return $form;
        }
        return array_values( array_map( 'strval', $value ) );
    }

    private static function all_same( array $sent, array $stored ): bool {
        foreach ( $sent as $name => $value ) {
            if ( ! Field_Value::same( $value, $stored[ $name ] ?? null ) ) {
                return false;
            }
        }
        return true;
    }
}
