<?php

namespace Easy_MCP_AI\Tools\Tablepress;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Table extends Base_Tool {

    use Tablepress_Tool;

    public function get_name() {
        return 'wp_tablepress_delete_table';
    }

    public function get_description() {
        return 'Deletes a TablePress table for good: TablePress has no trash, and a page that holds the table\'s shortcode shows TablePress\'s "table not found" message in its place. Required: `id`. Returns { deleted, id, name }. Refused while Draft mode is Strict. Requires TablePress\'s permission to delete the table.' . ( Post_Type_Tool_Hint::may_describe( 'wp_tablepress_copy_table' ) ? ' To keep its content, copy it first with wp_tablepress_copy_table.' : '' );
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_required_capability() {
        return 'tablepress_delete_tables';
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
            return 'Permanently delete ' . self::label( $this->plan( $arguments ) );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return self::generic_description( $this, $arguments );
        }
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $table = $this->plan( $arguments );
        Tablepress_Store::with_table_lock(
            $table['id'],
            static function ( string $lock ) use ( $table ): void {
                Tablepress_Store::delete( $table['id'], $lock );
            }
        );
        return array(
            'deleted' => true,
            'id'      => $table['id'],
            'name'    => $table['name'],
        );
    }

    private function plan( array $arguments ): array {
        $id = $this->id_argument( $arguments );
        Tablepress_Store::require_access( 'tablepress_delete_tables' );
        Tablepress_Store::refuse_under_strict();
        $table = Tablepress_Store::require_table( $id );
        Tablepress_Store::require_access( 'tablepress_delete_table', $id );
        return $table;
    }
}
