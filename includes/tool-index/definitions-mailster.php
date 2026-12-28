<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Mailster\\List_Lists' => array(
        'description' => 'Lists the subscriber lists of Mailster with how many subscribed people each has. Returns { lists: [{ id, name, parent_id, subscribers }] }; `parent_id` is 0 for a list of its own. No names or email addresses of subscribers are returned. Requires edit_newsletters.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
);
