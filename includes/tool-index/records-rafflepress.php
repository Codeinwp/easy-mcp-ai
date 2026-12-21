<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\RafflePress\\List_Giveaways' => array(
        'name' => 'wp_rafflepress_list_giveaways',
        'category' => 'rafflepress',
        'annotations' => array(
            'title' => 'RafflePress: List Giveaways',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\RafflePress\\Duplicate_Giveaway' => array(
        'name' => 'wp_rafflepress_duplicate_giveaway',
        'category' => 'rafflepress',
        'annotations' => array(
            'title' => 'RafflePress: Duplicate Giveaway',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
);
