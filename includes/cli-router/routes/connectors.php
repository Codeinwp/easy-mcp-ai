<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'connectors get' => array( 'route' => 'refuse', 'reason' => 'Connector settings hold the site\'s AI provider API keys.' ),
    'connectors list' => array( 'route' => 'refuse', 'reason' => 'Connector settings hold the site\'s AI provider API keys.' ),
);
