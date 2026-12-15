<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Approvals\\Approve_Operation' => array(
        'description' => 'Approve a paused destructive operation from the approval card. Requires the approval id and the card secret from the paused result. Not for models: the operation itself runs when the original tool is called again.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'string',
                    'description' => 'The approval id from the paused result.',
                ),
                'secret' => array(
                    'type' => 'string',
                    'description' => 'The card secret from the paused result.',
                ),
            ),
            'required' => array(
                'id',
                'secret',
            ),
        ),
        'ui' => array(
            'visibility' => array(
                'app',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Approvals\\Deny_Operation' => array(
        'description' => 'Deny a paused destructive operation from the approval card. Requires the approval id and the card secret from the paused result. Not for models.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'string',
                    'description' => 'The approval id from the paused result.',
                ),
                'secret' => array(
                    'type' => 'string',
                    'description' => 'The card secret from the paused result.',
                ),
            ),
            'required' => array(
                'id',
                'secret',
            ),
        ),
        'ui' => array(
            'visibility' => array(
                'app',
            ),
        ),
    ),
);
