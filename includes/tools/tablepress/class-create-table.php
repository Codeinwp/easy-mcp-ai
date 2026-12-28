<?php

namespace Easy_MCP_AI\Tools\Tablepress;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Table extends Base_Tool {

    use Tablepress_Tool;

    public function get_name() {
        return 'wp_tablepress_create_table';
    }

    public function get_description() {
        return 'Creates a TablePress table. Required: `name` and `data`, the rows from the top, each a list of cells, e.g. [["Plan", "Price"], ["Basic", "10"]]; every row needs the same number of cells. The first row is the table\'s header unless `options` sets table_head to 0. A cell is text and may hold HTML, a shortcode or a formula such as "=SUM(B2:B4)". Optional: `description`, `options`. The table shows on no page until its shortcode is placed in one. Returns { created, id, name, rows, columns, shortcode, version, stored_differently? }: `stored_differently` names the cells and fields WordPress stored in another form than sent. HTML this account may not save is refused. Requires the tablepress_add_tables capability.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_required_capability() {
        return 'tablepress_add_tables';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'name'        => array(
                    'type'        => 'string',
                    'description' => 'The table\'s name.',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'The table\'s description.',
                ),
                'data'        => array(
                    'type'        => 'array',
                    'description' => 'The rows, each a list of cells.',
                    'items'       => array(
                        'type'  => 'array',
                        'items' => array( 'type' => 'string' ),
                    ),
                ),
                'options'     => self::options_property(),
            ),
            'required'   => array( 'name', 'data' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $new    = $this->plan( $arguments );
        $table  = Tablepress_Store::require_table( Tablepress_Store::add( $new ), true );
        $reply  = array( 'created' => true ) + self::summary( $table ) + array( 'version' => Tablepress_Store::version( $table ) );
        $places = self::stored_differently( $new, $table );
        if ( array() !== $places ) {
            $reply['stored_differently'] = $places;
        }
        return $reply;
    }

    private function plan( array $arguments ): array {
        Tablepress_Store::require_access( 'tablepress_add_tables' );
        $this->validate_required( $arguments, array( 'name', 'data' ) );
        $new = array(
            'name'        => self::text_argument( $arguments, 'name', '' ),
            'description' => self::text_argument( $arguments, 'description', '' ),
            'data'        => Table_Grid::rectangle( $arguments['data'], '`data`' ),
            'options'     => isset( $arguments['options'] ) ? Table_Options::checked( $arguments['options'] ) : array(),
        );
        Tablepress_Store::refuse_lost_html( $new['name'], $new['description'], $new['data'] );
        return $new;
    }
}
