<?php

namespace Easy_MCP_AI\Tools\Tablepress;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Posts\Text_Matcher;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Tables extends Base_Tool {

    use Tablepress_Tool;

    const MAX_PER_PAGE = 100;

    const MAX_CELLS = 20;

    public function get_name() {
        return 'wp_tablepress_list_tables';
    }

    public function get_description() {
        return 'Lists the TablePress tables of the site: ID, name, description, size, shortcode and last change. `search` keeps the tables whose ID, name, description or cells contain the text, in any case, and names the matching cells, e.g. ["B3"]. Returns { tables: [{ id, name, rows, columns, shortcode, description, last_modified, matching_cells?, matching_cell_count? }], total, page, per_page }. A corrupted table is listed with `corrupted: true` and no size.' . ( Post_Type_Tool_Hint::may_describe( 'wp_tablepress_get_table' ) ? ' Read one with wp_tablepress_get_table.' : '' ) . ' Requires TablePress\'s capability to list tables; cells are searched only in tables the account may edit.';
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
        return 'tablepress_list_tables';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'search'   => array(
                    'type'        => 'string',
                    'description' => 'Text to find in IDs, names, descriptions and cells.',
                ),
                'page'     => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'Page of results, from 1.',
                ),
                'per_page' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_PER_PAGE,
                    'description' => 'Tables a page. Default 20.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        Tablepress_Store::require_access( 'tablepress_list_tables' );
        $search   = self::text_argument( $arguments, 'search', '' );
        $page     = isset( $arguments['page'] ) ? $this->parse_required_id( $arguments['page'], 'page' ) : 1;
        $per_page = isset( $arguments['per_page'] ) ? min( self::MAX_PER_PAGE, $this->parse_required_id( $arguments['per_page'], 'per_page' ) ) : 20;
        $found    = array();
        foreach ( Tablepress_Store::model()->load_all() as $id ) {
            $cells = '' === $search ? array() : self::match( (string) $id, $search );
            if ( null !== $cells ) {
                $found[ (string) $id ] = $cells;
            }
        }
        $tables = array();
        foreach ( array_slice( $found, ( $page - 1 ) * $per_page, $per_page, true ) as $id => $cells ) {
            $tables[] = self::row( (string) $id, $cells );
        }
        return array(
            'tables'   => $tables,
            'total'    => count( $found ),
            'page'     => $page,
            'per_page' => $per_page,
        );
    }

    private static function match( string $id, string $search ): ?array {
        $table = Tablepress_Store::model()->load( $id, true, false );
        $cells = array();
        if ( ! Tablepress_Store::is_corrupted( $table ) && \current_user_can( 'tablepress_edit_table', $id ) ) {
            foreach ( $table['data'] as $row => $contents ) {
                foreach ( $contents as $column => $content ) {
                    if ( Text_Matcher::contains( (string) $content, $search ) ) {
                        $cells[] = Cell_Address::of( (int) $row, (int) $column );
                    }
                }
            }
        }
        foreach ( array( $id, $table['name'], $table['description'] ) as $text ) {
            if ( Text_Matcher::contains( (string) $text, $search ) ) {
                return $cells;
            }
        }
        return array() === $cells ? null : $cells;
    }

    private static function row( string $id, array $cells ): array {
        $table = Tablepress_Store::model()->load( $id, true, false );
        $row   = Tablepress_Store::is_corrupted( $table )
            ? array(
                'id'        => $id,
                'name'      => $table['name'],
                'shortcode' => self::shortcode( $id ),
                'corrupted' => true,
            )
            : self::summary( $table );
        $row['description']   = $table['description'];
        $row['last_modified'] = $table['last_modified'];
        if ( array() !== $cells ) {
            $row['matching_cells']      = array_slice( $cells, 0, self::MAX_CELLS );
            $row['matching_cell_count'] = count( $cells );
        }
        return $row;
    }
}
