<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'sidebar exists' => array(
        'route'   => 'delegate',
        'adapter' => 'Sidebar_Adapter',
        'method'  => 'exists',
        'tools'   => array( 'wp_list_sidebars' ),
        'write'   => false,
        'answer'  => true,
        'params'  => array( 'id' ),
    ),
    'sidebar get'    => array(
        'route'   => 'delegate',
        'adapter' => 'Sidebar_Adapter',
        'method'  => 'get',
        'tools'   => array( 'wp_list_sidebars' ),
        'write'   => false,
        'params'  => array( 'id', 'fields', 'format' ),
    ),
    'sidebar list'   => array(
        'route'          => 'delegate',
        'adapter'        => 'Sidebar_Adapter',
        'method'         => 'list_sidebars',
        'tools'          => array( 'wp_list_sidebars' ),
        'write'          => false,
        'params'         => array( 'fields', 'format' ),
        'refused_params' => array(
            'inactive' => 'it lists widget areas the theme no longer registers, read from the stored widget placements; wp_list_sidebars lists only registered widget areas',
        ),
    ),
);
