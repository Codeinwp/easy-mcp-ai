<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'ai check' => array( 'route' => 'refuse', 'reason' => 'The site\'s AI client is not available through wp_cli_run: it calls the site\'s AI provider at the site owner\'s cost.' ),
    'ai generate' => array( 'route' => 'refuse', 'reason' => 'The site\'s AI client is not available through wp_cli_run: it calls the site\'s AI provider at the site owner\'s cost.' ),
    'ai is-supported' => array( 'route' => 'refuse', 'reason' => 'The site\'s AI client is not available through wp_cli_run: it calls the site\'s AI provider at the site owner\'s cost.' ),
    'ai status' => array( 'route' => 'refuse', 'reason' => 'The site\'s AI client is not available through wp_cli_run: it calls the site\'s AI provider at the site owner\'s cost.' ),
);
