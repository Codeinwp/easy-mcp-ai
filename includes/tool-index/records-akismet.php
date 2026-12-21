<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Akismet\\Get_Comment_Verdicts' => array(
        'name' => 'wp_akismet_get_comment_verdicts',
        'category' => 'akismet',
        'annotations' => array(
            'title' => 'Akismet: Get Comment Verdicts',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'moderate_comments',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Akismet\\Check_Pending_Comments' => array(
        'name' => 'wp_akismet_check_pending_comments',
        'category' => 'akismet',
        'annotations' => array(
            'title' => 'Akismet: Check Pending Comments',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'moderate_comments',
        'requires' => array(),
        'static' => false,
    ),
);
