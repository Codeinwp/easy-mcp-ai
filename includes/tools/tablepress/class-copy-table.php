<?php

namespace Easy_MCP_AI\Tools\Tablepress;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Copy_Table extends Base_Tool {

    use Tablepress_Tool;

    public function get_name() {
        return 'wp_tablepress_copy_table';
    }

    public function get_description() {
        return 'Copies a TablePress table with its cells, options and hidden rows, as TablePress\'s Copy link does. Required: `id`. The copy is named "Copy of ..." and shows on no page until its shortcode is placed in one' . ( Post_Type_Tool_Hint::may_describe( 'wp_tablepress_update_table' ) ? '; change it with wp_tablepress_update_table' : '' ) . '. Returns { created, copied_from, id, name, rows, columns, shortcode, version }. Requires TablePress\'s permission to copy the table.';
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
        return 'tablepress_copy_tables';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array( 'id' => self::id_property() ),
            'required'   => array( 'id' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            return 'Copy ' . self::label( $this->plan( $arguments ) );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return self::generic_description( $this, $arguments );
        }
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $id   = $this->plan( $arguments )['id'];
        $copy = Tablepress_Store::require_table( Tablepress_Store::copy( $id ), true );
        return array(
            'created'     => true,
            'copied_from' => $id,
        ) + self::summary( $copy ) + array( 'version' => Tablepress_Store::version( $copy ) );
    }

    private function plan( array $arguments ): array {
        $id = $this->id_argument( $arguments );
        Tablepress_Store::require_access( 'tablepress_copy_tables' );
        $table = Tablepress_Store::require_table( $id );
        Tablepress_Store::require_access( 'tablepress_copy_table', $id );
        Tablepress_Store::refuse_lost_html( $table['name'], $table['description'], $table['data'] );
        return $table;
    }
}
