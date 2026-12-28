<?php

namespace Easy_MCP_AI\Tools\Tablepress;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Table extends Base_Tool {

    use Tablepress_Tool;

    public function get_name() {
        return 'wp_tablepress_get_table';
    }

    public function get_description() {
        return 'Reads one TablePress table. Required: `id`. Optional `first_row` and `last_row` read only those rows of a long table. Rows count from 1 and columns are letters, as in TablePress\'s editor, so the second cell of row 3 is B3. Returns { id, name, rows, columns, shortcode, description, first_row, last_row, data, computed, hidden_rows, hidden_columns, options, last_modified, version }: `data` holds the rows from first_row, each a list of cells as stored (HTML and shortcodes included; "#rowspan#" and "#colspan#" join a cell to its neighbour), `computed` the value each formula cell (one starting with "=") shows, by address. ' . ( Post_Type_Tool_Hint::may_describe( 'wp_tablepress_update_table' ) ? '`version` is what wp_tablepress_update_table needs. ' : '' ) . 'Requires TablePress\'s permission to edit the table.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_required_capability() {
        return 'tablepress_edit_tables';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id'        => self::id_property(),
                'first_row' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'First row to read. Default 1.',
                ),
                'last_row'  => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'Last row to read. Default the last.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $id = $this->id_argument( $arguments );
        Tablepress_Store::require_access( 'tablepress_edit_tables' );
        $table = Tablepress_Store::require_table( $id );
        Tablepress_Store::require_access( 'tablepress_edit_table', $id );
        $count = count( $table['data'] );
        $first = isset( $arguments['first_row'] ) ? $this->parse_required_id( $arguments['first_row'], 'first_row' ) : 1;
        $last  = isset( $arguments['last_row'] ) ? min( $count, $this->parse_required_id( $arguments['last_row'], 'last_row' ) ) : $count;
        if ( $first > $last ) {
            throw Tablepress_Store::refusal( sprintf( 'Table %s has rows 1 to %d, so it has none from first_row %d to last_row %d.', $id, $count, $first, $last ) );
        }
        return self::summary( $table ) + array(
            'description' => $table['description'],
            'first_row'   => $first,
            'last_row'    => $last,
            'data'        => array_slice( $table['data'], $first - 1, $last - $first + 1 ),
            'computed'    => (object) self::computed( $table, $first, $last ),
        ) + self::hidden( $table['visibility'] ) + array(
            'options'       => Table_Options::shown( $table['options'] ),
            'last_modified' => $table['last_modified'],
            'version'       => Tablepress_Store::version( $table ),
        );
    }

    private static function computed( array $table, int $first, int $last ): array {
        $formulas = array();
        foreach ( array_slice( $table['data'], $first - 1, $last - $first + 1, true ) as $row => $cells ) {
            foreach ( $cells as $column => $cell ) {
                if ( Formula_References::is_formula( $cell ) ) {
                    $formulas[] = array( $row, $column );
                }
            }
        }
        if ( array() === $formulas ) {
            return array();
        }
        $data   = \TablePress::load_class( 'TablePress_Evaluate', 'class-evaluate.php', 'classes' )->evaluate_table_data( $table['data'], $table['id'] );
        $values = array();
        foreach ( $formulas as list( $row, $column ) ) {
            $values[ Cell_Address::of( $row, $column ) ] = (string) ( $data[ $row ][ $column ] ?? $data[0][0] );
        }
        return $values;
    }
}
