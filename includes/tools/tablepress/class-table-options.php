<?php

namespace Easy_MCP_AI\Tools\Tablepress;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Table_Options {

    const WRITABLE = array(
        'table_head'                  => array( 0, 9 ),
        'table_foot'                  => array( 0, 9 ),
        'alternating_row_colors'      => 'boolean',
        'row_hover'                   => 'boolean',
        'print_name'                  => 'boolean',
        'print_name_position'         => array( 'above', 'below' ),
        'print_description'           => 'boolean',
        'print_description_position'  => array( 'above', 'below' ),
        'extra_css_classes'           => 'classes',
        'use_datatables'              => 'boolean',
        'datatables_sort'             => 'boolean',
        'datatables_filter'           => 'boolean',
        'datatables_paginate'         => 'boolean',
        'datatables_lengthchange'     => 'boolean',
        'datatables_paginate_entries' => array( 1, null ),
        'datatables_info'             => 'boolean',
        'datatables_scrollx'          => 'boolean',
    );

    const INTERNAL = 'last_editor';

    const CODE = 'datatables_custom_commands';

    public static function shown( array $stored ): array {
        $template = Tablepress_Store::model()->get_table_template()['options'];
        $shown    = array_merge( $template, array_intersect_key( $stored, $template ) );
        unset( $shown[ self::INTERNAL ] );
        return $shown;
    }

    public static function checked( $sent ): array {
        if ( ! is_array( $sent ) || ( array() !== $sent && array_values( $sent ) === $sent ) ) {
            throw Tablepress_Store::refusal( '`options` must be an object of option names to values.' );
        }
        $checked = array();
        foreach ( $sent as $name => $value ) {
            $name = (string) $name;
            if ( self::CODE === $name ) {
                throw Tablepress_Store::refusal( sprintf( '%s is JavaScript that runs on every page showing the table, so this tool does not write it. A person sets it in TablePress.', $name ) );
            }
            if ( ! isset( self::WRITABLE[ $name ] ) ) {
                throw Tablepress_Store::refusal( sprintf( 'This tool sets no table option "%s". It sets %s.', Tablepress_Store::as_sent( $name ), implode( ', ', array_keys( self::WRITABLE ) ) ) );
            }
            $checked[ $name ] = self::value( $name, $value );
        }
        return $checked;
    }

    private static function value( string $name, $value ) {
        $takes = self::WRITABLE[ $name ];
        if ( 'boolean' === $takes ) {
            if ( ! \rest_is_boolean( $value ) ) {
                throw Tablepress_Store::refusal( sprintf( 'Option %s must be true or false.', $name ) );
            }
            return \rest_sanitize_boolean( $value );
        }
        if ( 'classes' === $takes ) {
            return self::classes( $name, $value );
        }
        if ( is_string( $takes[0] ) ) {
            if ( ! in_array( $value, $takes, true ) ) {
                throw Tablepress_Store::refusal( sprintf( 'Option %s must be %s.', $name, implode( ' or ', $takes ) ) );
            }
            return $value;
        }
        $number = is_int( $value ) || ( is_string( $value ) && 1 === preg_match( '/^[0-9]{1,9}\z/', $value ) ) ? (int) $value : null;
        if ( null === $number || $number < $takes[0] || ( null !== $takes[1] && $number > $takes[1] ) ) {
            throw Tablepress_Store::refusal( sprintf( 'Option %s must be a whole number %s.', $name, null === $takes[1] ? sprintf( 'of at least %d', $takes[0] ) : sprintf( 'from %d to %d', $takes[0], $takes[1] ) ) );
        }
        return $number;
    }

    private static function classes( string $name, $value ): string {
        if ( ! is_string( $value ) ) {
            throw Tablepress_Store::refusal( sprintf( 'Option %s must be text: CSS classes separated by spaces.', $name ) );
        }
        $classes = array_filter( explode( ' ', $value ), 'strlen' );
        foreach ( $classes as $class ) {
            if ( \TablePress::sanitize_css_class( $class ) !== $class ) {
                throw Tablepress_Store::refusal( sprintf( 'Option %s: "%s" is not a CSS class TablePress stores; use letters, digits, ":", "_" and "-".', $name, Tablepress_Store::as_sent( $class ) ) );
            }
        }
        return implode( ' ', array_unique( $classes ) );
    }
}
