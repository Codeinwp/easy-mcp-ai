<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$emai_site_health = static function ( string $method, array $params, array $extra = array() ): array {
    return array_merge(
        array(
            'route'     => 'own',
            'handler'   => 'Site_Health_Handler',
            'method'    => $method,
            'cap'       => 'view_site_health_checks',
            'network'   => null,
            'write'     => false,
            'params'    => $params,
            'preflight' => 'preflight',
        ),
        $extra
    );
};

return array(
    'site-health check'              => $emai_site_health( 'check', array( 'fields', 'format' ), array( 'generic' => true ) ),
    'site-health info'               => $emai_site_health(
        'info',
        array( 'section', 'all', 'fields', 'format' ),
        array(
            'refused_params' => array(
                'private' => 'it prints the fields WordPress marks private and leaves out of its own "Copy site info to clipboard" text: the database user name, host and name, the table prefix, the home and site URLs, ABSPATH, and whatever a plugin marked private. Run the command without --private',
            ),
        )
    ),
    'site-health list-info-sections' => $emai_site_health( 'list_info_sections', array( 'fields', 'format' ) ),
    'site-health status'             => $emai_site_health( 'status', array() ),
);
