<?php

namespace Easy_MCP_AI\Tools\Newsletter;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Lists extends Base_Tool {

    use Newsletter_Tool;

    public function get_name() {
        return 'wp_newsletter_list_lists';
    }

    public function get_description() {
        return 'Lists the subscriber lists of The Newsletter Plugin with how many confirmed subscribers each has. Returns { lists: [{ id, name, public, subscribers }], subscribers, test_subscribers }: `public` lists are the ones visitors can choose, `subscribers` beside the lists is every confirmed subscriber, and `test_subscribers` how many are marked to receive tests. No names or email addresses are returned. Requires manage_options.';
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
            'properties' => new \stdClass(),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        Newsletter_Store::require_access();
        $lists  = array_values( Newsletter_Store::plugin()->get_lists() );
        $counts = array( 'COUNT(*) AS everyone' );
        foreach ( $lists as $list ) {
            $counts[] = sprintf( 'COUNT(CASE WHEN list_%1$d = 1 THEN 1 END) AS list_%1$d', $list->id );
        }
        $counted = Newsletter_Store::read( 'SELECT ' . implode( ', ', $counts ) . ' FROM ' . NEWSLETTER_USERS_TABLE . " WHERE status = 'C'" )[0];
        return array(
            'lists'            => array_map(
                static function ( object $list ) use ( $counted ): array {
                    return array(
                        'id'          => (int) $list->id,
                        'name'        => (string) $list->name,
                        'public'      => (bool) $list->is_public(),
                        'subscribers' => (int) $counted->{'list_' . (int) $list->id},
                    );
                },
                $lists
            ),
            'subscribers'      => (int) $counted->everyone,
            'test_subscribers' => count( Newsletter_Store::test_users() ),
        );
    }
}
