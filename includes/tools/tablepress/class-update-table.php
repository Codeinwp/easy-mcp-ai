<?php

namespace Easy_MCP_AI\Tools\Tablepress;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Table extends Base_Tool {

    use Tablepress_Tool;

    const OPERATIONS = array(
        'set_cells'      => array( 'cells' ),
        'insert_rows'    => array( 'data', 'before', 'after' ),
        'delete_rows'    => array( 'rows' ),
        'move_rows'      => array( 'rows', 'before', 'after' ),
        'insert_columns' => array( 'data', 'before', 'after' ),
        'delete_columns' => array( 'columns' ),
        'move_columns'   => array( 'columns', 'before', 'after' ),
        'hide'           => array( 'rows', 'columns' ),
        'show'           => array( 'rows', 'columns' ),
        'replace_data'   => array( 'data' ),
    );

    const MAX_CELLS = 100;

    public function get_name() {
        return 'wp_tablepress_update_table';
    }

    public function get_description() {
        return 'Changes a TablePress table in one save; every page showing it changes at once. Required: `id` and `version`' . ( Post_Type_Tool_Hint::may_describe( 'wp_tablepress_get_table' ) ? ' (from wp_tablepress_get_table)' : '' ) . '. Send only what changes: `name`, `description`, `options`, or `operations`, a list applied in order: { op: "set_cells", cells: { "B3": "New" } }; { op: "insert_rows", data: [["a", "b"]], after: "3" } (one list a new row, [] for an empty one; `before` or `after` a row, else at the end); { op: "delete_rows", rows: [4] }; { op: "move_rows", rows: [5], before: "2" }; insert_columns, delete_columns and move_columns the same with column letters (`data` one list a new column, top to bottom); { op: "hide", rows: [2], columns: ["C"] } and show; { op: "replace_data", data: [[...]] } replaces every cell and must be alone. Every row number, column letter and address, in formulas you send too, means the table as you read it, whatever earlier operations did. Formulas elsewhere follow their cells; a range such as B2:B5 grows only when a row is inserted inside it. `dry_run`: true returns the result and saves nothing. Anything that does not fit the table refuses the whole call. Returns { updated, id, name, rows, columns, shortcode, version, changed, cells: [{ cell, before, after }], cell_count, hidden_rows?, hidden_columns?, check_formulas?, stored_differently? }: `check_formulas` names formulas with a reference whose cells this call removed or separated, that reference left as it was, `stored_differently` what WordPress stored in another form than sent. Refused while Draft mode is Strict. Requires TablePress\'s permission to edit the table.';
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

    public function get_required_capability() {
        return 'tablepress_edit_tables';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id'          => self::id_property(),
                'version'     => array(
                    'type'        => 'string',
                    'description' => 'The version of the table you read' . ( Post_Type_Tool_Hint::may_describe( 'wp_tablepress_get_table' ) ? ', from wp_tablepress_get_table' : '' ) . '.',
                ),
                'name'        => array(
                    'type'        => 'string',
                    'description' => 'New name.',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'New description; "" empties it.',
                ),
                'options'     => self::options_property(),
                'operations'  => array(
                    'type'        => 'array',
                    'description' => 'Changes to cells, rows and columns.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'op'      => array(
                                'type' => 'string',
                                'enum' => array_keys( self::OPERATIONS ),
                            ),
                            'cells'   => array(
                                'type'        => 'object',
                                'description' => 'set_cells: address => new text.',
                            ),
                            'rows'    => array(
                                'type'        => 'array',
                                'items'       => array( 'type' => 'integer' ),
                                'description' => 'Row numbers, from 1.',
                            ),
                            'columns' => array(
                                'type'        => 'array',
                                'items'       => array( 'type' => 'string' ),
                                'description' => 'Column letters.',
                            ),
                            'data'    => array(
                                'type'        => 'array',
                                'items'       => array(
                                    'type'  => 'array',
                                    'items' => array( 'type' => 'string' ),
                                ),
                                'description' => 'insert_rows, insert_columns, replace_data: lists of cells.',
                            ),
                            'before'  => array(
                                'type'        => 'string',
                                'description' => 'Row number or column letter to place before.',
                            ),
                            'after'   => array(
                                'type'        => 'string',
                                'description' => 'Row number or column letter to place after.',
                            ),
                        ),
                        'required'   => array( 'op' ),
                    ),
                ),
                'dry_run'     => array(
                    'type'        => 'boolean',
                    'description' => 'true returns what would change and saves nothing.',
                ),
            ),
            'required'   => array( 'id', 'version' ),
        );
    }

    public function describe( array $arguments ) {
        $sent = self::generic_description( $this, $arguments );
        try {
            $plan = $this->plan( $arguments, false );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return $sent;
        }
        return sprintf( '%s. Changes %s of %s.', $sent, array() === $plan['changed'] ? 'nothing' : implode( ', ', $plan['changed'] ), self::label( $plan['table'] ) );
    }

    public function approval_details( array $arguments ): ?array {
        return self::generic_details( $this, $arguments );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments, false );
    }

    public function execute( array $arguments ) {
        $dry_run = self::boolean_arg( $arguments, 'dry_run', false, Tablepress_Store::NOTHING_CHANGED );
        $plan    = $this->plan( $arguments, false );
        if ( $dry_run || array() === $plan['changed'] ) {
            $shown = array_merge( $plan['table'], $plan['after'] );
            $reply = array( 'updated' => false ) + self::summary( $shown ) + array( 'version' => Tablepress_Store::version( $plan['table'] ) ) + self::changes( $plan, $shown['visibility'], $plan['rewritten'] );
            if ( $dry_run ) {
                $reply['dry_run'] = true;
            }
            return $reply;
        }
        return Tablepress_Store::with_table_lock(
            $plan['table']['id'],
            function ( string $lock ) use ( $arguments ): array {
                $plan = $this->plan( $arguments, true );
                Tablepress_Store::save( $plan['table'], $plan['after'], $lock );
                $stored  = Tablepress_Store::require_table( $plan['table']['id'], true );
                $version = Tablepress_Store::version( $stored );
                $plan    = self::as_stored( $plan, $stored );
                return array( 'updated' => Tablepress_Store::version( $plan['table'] ) !== $version ) + self::summary( $stored ) + array( 'version' => $version ) + self::changes( $plan, $stored['visibility'], self::stored_differently( $plan['after'], $stored ) );
            }
        );
    }

    private function plan( array $arguments, bool $fresh ): array {
        $id = $this->id_argument( $arguments );
        Tablepress_Store::require_access( 'tablepress_edit_tables' );
        Tablepress_Store::refuse_under_strict();
        $table = Tablepress_Store::require_table( $id, $fresh );
        Tablepress_Store::require_access( 'tablepress_edit_table', $id );
        $this->validate_required( $arguments, array( 'version' ) );
        Tablepress_Store::require_version( $table, $arguments['version'] );
        if ( ! isset( $arguments['name'] ) && ! isset( $arguments['description'] ) && empty( $arguments['options'] ) && empty( $arguments['operations'] ) ) {
            throw Tablepress_Store::refusal( 'Send what to change: `name`, `description`, `options` or `operations`.' );
        }
        $grid = new Table_Grid( $table['data'], $table['visibility'] );
        $grid->apply( $arguments['operations'] ?? array() );
        $after     = array(
            'name'        => self::text_argument( $arguments, 'name', $table['name'] ),
            'description' => self::text_argument( $arguments, 'description', $table['description'] ),
            'data'        => $grid->data(),
            'visibility'  => $grid->visibility(),
            'options'     => isset( $arguments['options'] ) ? Table_Options::checked( $arguments['options'] ) : array(),
        );
        $read      = $grid->cells_as_read();
        $changed   = array_keys(
            array_filter(
                array(
                    'name'           => $after['name'] !== $table['name'],
                    'description'    => $after['description'] !== $table['description'],
                    'options'        => array() !== array_diff_assoc( array_map( 'wp_json_encode', $after['options'] ), array_map( 'wp_json_encode', $table['options'] ) ),
                    'cells'          => $after['data'] !== $table['data'],
                    'hidden_rows'    => $grid->hides_other_lines( 'rows' ),
                    'hidden_columns' => $grid->hides_other_lines( 'columns' ),
                )
            )
        );
        $rewritten = array() === $changed ? array() : Tablepress_Store::refuse_lost_html( $after['name'], $after['description'], $after['data'] );
        return array(
            'table'     => $table,
            'after'     => $after,
            'changed'   => $changed,
            'read'      => $read,
            'cells'     => self::changed_cells( $after['data'], $read ),
            'lost'      => $grid->lost_references(),
            'rewritten' => $rewritten,
        );
    }

    private static function as_stored( array $plan, array $stored ): array {
        $table   = $plan['table'];
        $planned = $plan['changed'];
        $changed = array(
            'name'        => $stored['name'] !== $table['name'],
            'description' => $stored['description'] !== $table['description'],
            'options'     => Tablepress_Store::version( array( 'options' => $stored['options'] ) + $table ) !== Tablepress_Store::version( $table ),
            'cells'       => $stored['data'] !== $table['data'],
        );
        foreach ( array( 'rows', 'columns' ) as $kind ) {
            $hidden             = 'hidden_' . $kind;
            $changed[ $hidden ] = ! $changed['cells'] || in_array( $hidden, $planned, true )
                ? $stored['visibility'][ $kind ] !== $table['visibility'][ $kind ]
                : self::hidden( $stored['visibility'] )[ $hidden ] !== self::hidden( $plan['after']['visibility'] )[ $hidden ];
        }
        $plan['changed'] = array_keys( array_filter( $changed ) );
        $plan['cells']   = $changed['cells'] ? self::changed_cells( $stored['data'], $plan['read'] ) : array();
        $plan['lost']    = $changed['cells'] ? $plan['lost'] : array();
        return $plan;
    }

    private static function changed_cells( array $data, array $before ): array {
        $cells = array();
        foreach ( $data as $row => $contents ) {
            foreach ( $contents as $column => $content ) {
                $address = Cell_Address::of( $row, $column );
                $held    = $before[ $address ] ?? null;
                if ( $held !== $content ) {
                    $cells[] = array(
                        'cell'   => $address,
                        'before' => $held,
                        'after'  => $content,
                    );
                }
            }
        }
        return $cells;
    }

    private static function changes( array $plan, array $visibility, array $differently ): array {
        $reply = array(
            'changed'    => $plan['changed'],
            'cells'      => array_slice( $plan['cells'], 0, self::MAX_CELLS ),
            'cell_count' => count( $plan['cells'] ),
        ) + array_filter( self::hidden( $visibility ) );
        if ( array() !== $plan['lost'] ) {
            $reply['check_formulas'] = $plan['lost'];
        }
        if ( array() !== $differently ) {
            $reply['stored_differently'] = $differently;
        }
        return $reply;
    }
}
