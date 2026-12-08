<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'ability can-run' => array( 'route' => 'refuse', 'reason' => 'wp_cli_run does not run abilities directly: each ability an administrator switched on is a tool of its own (wp_ability_…), with its own switch and approval.' ),
    'ability category exists' => array( 'route' => 'unimplemented', 'instead' => null ),
    'ability category get' => array( 'route' => 'unimplemented', 'instead' => null ),
    'ability category list' => array( 'route' => 'unimplemented', 'instead' => null ),
    'ability exists' => array( 'route' => 'unimplemented', 'instead' => null ),
    'ability get' => array( 'route' => 'unimplemented', 'instead' => null ),
    'ability list' => array( 'route' => 'unimplemented', 'instead' => null ),
    'ability run' => array( 'route' => 'refuse', 'reason' => 'wp_cli_run does not run abilities directly: each ability an administrator switched on is a tool of its own (wp_ability_…), with its own switch and approval.' ),
    'ability validate' => array( 'route' => 'refuse', 'reason' => 'wp_cli_run does not run abilities directly: each ability an administrator switched on is a tool of its own (wp_ability_…), with its own switch and approval.' ),
);
