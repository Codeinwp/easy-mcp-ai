<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'font collection get' => array( 'route' => 'refuse', 'reason' => 'The Font Library is not available through wp_cli_run.' ),
    'font collection is-registered' => array( 'route' => 'refuse', 'reason' => 'The Font Library is not available through wp_cli_run.' ),
    'font collection list' => array( 'route' => 'refuse', 'reason' => 'The Font Library is not available through wp_cli_run.' ),
    'font collection list-categories' => array( 'route' => 'refuse', 'reason' => 'The Font Library is not available through wp_cli_run.' ),
    'font collection list-families' => array( 'route' => 'refuse', 'reason' => 'The Font Library is not available through wp_cli_run.' ),
    'font face install' => array( 'route' => 'refuse', 'reason' => 'It downloads font files onto the server; the Font Library is not available through wp_cli_run.' ),
    'font family install' => array( 'route' => 'refuse', 'reason' => 'It downloads font files onto the server; the Font Library is not available through wp_cli_run.' ),
);
