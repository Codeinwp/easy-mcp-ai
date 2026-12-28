<?php

namespace Easy_MCP_AI\Tools\Mailster;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Lists extends Base_Tool {

    use Mailster_Tool;

    public function get_name() {
        return 'wp_mailster_list_lists';
    }

    public function get_description() {
        return 'Lists the subscriber lists of Mailster with how many subscribed people each has. Returns { lists: [{ id, name, parent_id, subscribers }] }; `parent_id` is 0 for a list of its own. No names or email addresses of subscribers are returned. Requires edit_newsletters.';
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
        Mailster_Store::require_available();
        return array(
            'lists' => array_map(
                static function ( object $row ): array {
                    return array(
                        'id'          => (int) $row->ID,
                        'name'        => (string) $row->name,
                        'parent_id'   => (int) $row->parent_id,
                        'subscribers' => (int) $row->subscribers,
                    );
                },
                array_values( (array) \mailster( 'lists' )->get( null, null, true ) )
            ),
        );
    }
}
