<?php

namespace Easy_MCP_AI\Tools\RafflePress;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Giveaways extends Base_Tool {

    use RafflePress_Tool;

    public function get_name() {
        return 'wp_rafflepress_list_giveaways';
    }

    public function get_description() {
        return 'Lists RafflePress giveaways as the RafflePress dashboard does: ten a page, newest first, in one of its views (`view`: all, the default, which leaves out archived giveaways; running; upcoming; ended; needs_winners; archived). Optional: `page` (from 1). Returns { giveaways: [ { id, name, type, status, next_step, starts, ends, active, contestants, entries, created_at } ], total, pages, page, views } with RafflePress\'s own wording and date format; `views` counts the giveaways in each view.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_rafflepress_duplicate_giveaway' ) ? ' Use an id with wp_rafflepress_duplicate_giveaway.' : '' ) . ' Requires the capability RafflePress requires to open its dashboard (edit_others_posts by default).';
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

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'view' => array(
                    'type'        => 'string',
                    'enum'        => RafflePress_Store::VIEWS,
                    'description' => 'The dashboard view. Default: all, which leaves out archived giveaways.',
                ),
                'page' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'The page, from 1; ten giveaways a page. Default: 1.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        RafflePress_Store::require_access( array( RafflePress_Store::MENU ) );
        $view = $arguments['view'] ?? 'all';
        if ( ! in_array( $view, RafflePress_Store::VIEWS, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'view must be one of %s.', implode( ', ', RafflePress_Store::VIEWS ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $page  = isset( $arguments['page'] ) ? $this->parse_required_id( $arguments['page'], 'page' ) : 1;
        $reply = RafflePress_Store::list_page( $view, $page );
        return array(
            'giveaways' => array_map( array( self::class, 'row' ), array_values( $reply['rows'] ) ),
            'total'     => (int) ( $reply['totalitems'] ?? 0 ),
            'pages'     => (int) ( $reply['totalpages'] ?? 0 ),
            'page'      => (int) ( $reply['currentpage'] ?? $page ),
            'views'     => $reply['views'] ?? array(),
        );
    }

    private static function row( $row ): array {
        $row    = is_array( $row ) ? $row : array();
        $status = explode( '|', (string) ( $row['status'] ?? '' ), 2 );
        return array(
            'id'          => (int) ( $row['id'] ?? 0 ),
            'name'        => (string) ( $row['name'] ?? '' ),
            'type'        => (string) ( $row['type'] ?? '' ),
            'status'      => rtrim( $status[0], ' -' ),
            'next_step'   => isset( $status[1] ) && '' !== $status[1] ? $status[1] : null,
            'starts'      => (string) ( $row['starts'] ?? '' ),
            'ends'        => (string) ( $row['ends'] ?? '' ),
            'active'      => ! empty( $row['active'] ),
            'contestants' => (int) ( $row['contestants'] ?? 0 ),
            'entries'     => (int) ( $row['entries'] ?? 0 ),
            'created_at'  => (string) ( $row['created_at'] ?? '' ),
        );
    }
}
