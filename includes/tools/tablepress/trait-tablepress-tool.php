<?php

namespace Easy_MCP_AI\Tools\Tablepress;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Tablepress_Tool {

    public function get_category() {
        return 'tablepress';
    }

    protected static function id_property(): array {
        return array(
            'type'        => 'string',
            'description' => 'The table\'s ID, as in its shortcode [table id=1 /]' . ( Post_Type_Tool_Hint::may_describe( 'wp_tablepress_list_tables' ) ? '; wp_tablepress_list_tables lists them' : '' ) . '.',
        );
    }

    protected static function options_property(): array {
        return array(
            'type'        => 'object',
            'description' => 'Table options to set, the others left as they are. table_head and table_foot: how many rows are header and footer (0 to 9). true or false: alternating_row_colors, row_hover, print_name, print_description, use_datatables (sorting, search and pages for visitors), datatables_sort, datatables_filter, datatables_paginate, datatables_lengthchange, datatables_info, datatables_scrollx. print_name_position and print_description_position: above or below. datatables_paginate_entries: rows a page. extra_css_classes: CSS classes separated by spaces.',
        );
    }

    protected function id_argument( array $arguments ): string {
        $this->validate_required( $arguments, array( 'id' ) );
        if ( ! is_string( $arguments['id'] ) && ! is_int( $arguments['id'] ) ) {
            throw Tablepress_Store::refusal( '`id` must be a table ID, e.g. "1".' );
        }
        return (string) $arguments['id'];
    }

    protected static function text_argument( array $arguments, string $key, string $default ): string {
        if ( ! isset( $arguments[ $key ] ) ) {
            return $default;
        }
        if ( ! is_string( $arguments[ $key ] ) ) {
            throw Tablepress_Store::refusal( sprintf( '`%s` must be text.', $key ) );
        }
        return 'name' === $key ? trim( $arguments[ $key ] ) : $arguments[ $key ];
    }

    protected static function summary( array $table ): array {
        return array(
            'id'        => $table['id'],
            'name'      => $table['name'],
            'rows'      => count( $table['data'] ),
            'columns'   => count( $table['data'][0] ),
            'shortcode' => self::shortcode( $table['id'] ),
        );
    }

    protected static function shortcode( string $id ): string {
        return sprintf( '[%s id=%s /]', (string) \TablePress::$shortcode, $id );
    }

    protected static function hidden( array $visibility ): array {
        return array(
            'hidden_rows'    => array_map(
                static function ( int $row ): int {
                    return $row + 1;
                },
                array_keys( $visibility['rows'], 0, true )
            ),
            'hidden_columns' => array_map( array( Cell_Address::class, 'letters' ), array_keys( $visibility['columns'], 0, true ) ),
        );
    }

    protected static function label( array $table ): string {
        return sprintf( 'TablePress table %s "%s" (%d rows, %d columns)', $table['id'], $table['name'], count( $table['data'] ), count( $table['data'][0] ) );
    }

    protected static function stored_differently( array $sent, array $stored ): array {
        $places = array();
        foreach ( array( 'name', 'description' ) as $field ) {
            if ( $sent[ $field ] !== $stored[ $field ] ) {
                $places[] = $field;
            }
        }
        $hidden = self::hidden( $stored['visibility'] );
        foreach ( self::hidden( $sent['visibility'] ?? $stored['visibility'] ) as $kind => $lines ) {
            if ( $lines !== $hidden[ $kind ] ) {
                $places[] = $kind;
            }
        }
        foreach ( $sent['options'] as $name => $value ) {
            if ( ( $stored['options'][ $name ] ?? null ) !== $value ) {
                $places[] = $name;
            }
        }
        $rows    = max( count( $sent['data'] ), count( $stored['data'] ) );
        $columns = max( count( $sent['data'][0] ), count( $stored['data'][0] ) );
        for ( $row = 0; $row < $rows; $row++ ) {
            for ( $column = 0; $column < $columns; $column++ ) {
                if ( ( $stored['data'][ $row ][ $column ] ?? null ) !== ( $sent['data'][ $row ][ $column ] ?? null ) ) {
                    $places[] = Cell_Address::of( $row, $column );
                }
            }
        }
        return $places;
    }
}
