<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Newsletter\\List_Lists' => array(
        'description' => 'Lists the subscriber lists of The Newsletter Plugin with how many confirmed subscribers each has. Returns { lists: [{ id, name, public, subscribers }], subscribers, test_subscribers }: `public` lists are the ones visitors can choose, `subscribers` beside the lists is every confirmed subscriber, and `test_subscribers` how many are marked to receive tests. No names or email addresses are returned. Requires manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
);
