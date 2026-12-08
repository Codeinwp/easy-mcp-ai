<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$emai_site_status = array(
    'route'     => 'own',
    'handler'   => 'Site_Handler',
    'method'    => 'status',
    'cap'       => 'manage_options',
    'network'   => 'manage_sites',
    'write'     => true,
    'params'    => array( 'id', 'slug' ),
    'bulk'      => 50,
    'preflight' => 'preflight_multisite',
    'describe'  => 'describe_status',
);

$emai_site_list_one    = 'wp_cli_run lists sites by --site__in, --site_user and one value per column (--blog_id, --domain, --public, --archived, --mature, --spam, --deleted, --lang_id, --registered, --last_updated)';
$emai_site_list_cache  = 'it only tunes how WP_Site_Query counts and caches, and changes no row of the list. Leave it out';
$emai_site_list_meta   = 'wp_cli_run does not filter sites by site meta. Read a site\'s meta with `site meta list <id>`';
$emai_site_list_page   = 'site list prints every matching site, up to 1000, ordered by blog_id or as --site__in names them. Narrow it with --site__in or a column filter';
$emai_site_list_refuse = array(
    'site__not_in'           => 'name the sites to list with --site__in=<ids> instead',
    'site-path'              => 'filter by --domain or --site__in, and read the path column with --fields=blog_id,path',
    'path__in'               => 'filter by --domain or --site__in, and read the path column with --fields=blog_id,path',
    'path__not_in'           => 'filter by --domain or --site__in, and read the path column with --fields=blog_id,path',
    'network__in'            => 'wp_cli_run lists only the network this MCP connection belongs to. Leave it out, or pass --network=<this network>',
    'network__not_in'        => 'wp_cli_run lists only the network this MCP connection belongs to. Leave it out',
    'domain__in'             => $emai_site_list_one . '. Run one --domain=<domain> per call',
    'domain__not_in'         => $emai_site_list_one,
    'lang__in'               => $emai_site_list_one . '. Run one --lang_id=<id> per call',
    'lang__not_in'           => $emai_site_list_one,
    'search'                 => $emai_site_list_one . '. For a search, list --fields=blog_id,domain,path and match the rows',
    'search_columns'         => $emai_site_list_one . '. For a search, list --fields=blog_id,domain,path and match the rows',
    'meta_key'               => $emai_site_list_meta,
    'meta_value'             => $emai_site_list_meta,
    'meta_compare'           => $emai_site_list_meta,
    'meta_type'              => $emai_site_list_meta,
    'meta_query'             => $emai_site_list_meta,
    'date_query'             => 'use --registered=<date> or --last_updated=<date>: a date (YYYY-MM-DD) matches that whole day, a full timestamp that second',
    'number'                 => $emai_site_list_page,
    'offset'                 => $emai_site_list_page,
    'no_found_rows'          => $emai_site_list_cache,
    'update_site_cache'      => $emai_site_list_cache,
    'update_site_meta_cache' => $emai_site_list_cache,
    'orderby'                => $emai_site_list_page,
    'order'                  => $emai_site_list_page,
);

$emai_site_meta = static function ( string $method, bool $write, array $params, array $extra = array() ): array {
    $route = array(
        'route'     => 'own',
        'handler'   => 'Site_Meta_Handler',
        'method'    => $method,
        'cap'       => 'manage_options',
        'network'   => 'manage_sites',
        'write'     => $write,
        'params'    => $params,
        'preflight' => 'preflight',
    );
    if ( $write ) {
        $route['describe'] = 'describe';
    }
    return array_merge( $route, $extra );
};

$emai_site_option = static function ( string $method, bool $write, array $params ): array {
    $route = array(
        'route'     => 'own',
        'handler'   => 'Site_Option_Handler',
        'method'    => $method,
        'cap'       => 'manage_options',
        'network'   => 'manage_network_options',
        'write'     => $write,
        'params'    => $params,
        'preflight' => 'preflight',
    );
    if ( $write ) {
        $route['describe'] = 'describe';
    }
    return $route;
};

return array(
    'site activate'        => $emai_site_status,
    'site archive'         => $emai_site_status,
    'site create'          => array(
        'route'     => 'own',
        'handler'   => 'Site_Handler',
        'method'    => 'create',
        'cap'       => 'manage_options',
        'network'   => 'create_sites',
        'write'     => true,
        'params'         => array( 'slug', 'title', 'email', 'network_id', 'private', 'porcelain' ),
        'refused_params' => array(
            'site-url' => 'wp_cli_run creates a site only at the address the network gives its slug. Pass --slug=<slug> (letters, numbers and dashes)',
        ),
        'preflight'      => 'preflight_multisite',
        'describe'       => 'describe_create',
    ),
    'site deactivate'      => $emai_site_status,
    'site delete'          => array(
        'route'     => 'own',
        'handler'   => 'Site_Handler',
        'method'    => 'delete',
        'cap'       => 'manage_options',
        'network'   => 'delete_sites',
        'write'     => true,
        'params'         => array( 'site-id', 'slug', 'yes', 'keep-tables' ),
        'refused_params' => array(
            'delete-tables-with-prefix' => 'it drops every database table whose name starts with the site\'s prefix, tables of other plugins among them. Without it the site\'s own tables are dropped, as WordPress does',
        ),
        'preflight'      => 'preflight_delete',
        'describe'       => 'describe_delete',
    ),
    'site empty'           => array(
        'route'          => 'own',
        'handler'        => 'Site_Handler',
        'method'         => 'empty_',
        'cap'            => 'manage_options',
        'network'        => 'manage_sites',
        'write'          => true,
        'params'         => array( 'yes' ),
        'refused_params' => array(
            'uploads' => "it deletes every file in this site's uploads directory on the server, outside WordPress's media library (plan Q27). Delete attachments with `post delete` instead",
        ),
        'preflight'      => 'preflight_empty',
        'describe'       => 'describe_empty',
    ),
    'site generate'        => array( 'route' => 'refuse', 'reason' => 'Dummy-content generator.' ),
    'site get'             => array(
        'route'     => 'own',
        'handler'   => 'Site_Handler',
        'method'    => 'get',
        'cap'       => 'manage_options',
        'network'   => 'manage_sites',
        'write'     => false,
        'params'    => array( 'site', 'field', 'fields', 'format' ),
        'preflight' => 'preflight_multisite',
    ),
    'site list'            => array(
        'route'          => 'own',
        'handler'        => 'Site_Handler',
        'method'         => 'list_',
        'cap'            => 'manage_options',
        'network'        => 'manage_sites',
        'write'          => false,
        'params'         => array( 'network', 'site__in', 'site_user', 'blog_id', 'domain', 'registered', 'last_updated', 'public', 'archived', 'mature', 'spam', 'deleted', 'lang_id', 'field', 'fields', 'format' ),
        'refused_params' => $emai_site_list_refuse,
        'generic'        => true,
        'preflight'      => 'preflight_list',
    ),
    'site mature'          => $emai_site_status,
    'site meta add'        => $emai_site_meta( 'add', true, array( 'id', 'key', 'value', 'format' ) ),
    'site meta delete'     => $emai_site_meta( 'delete', true, array( 'id', 'key', 'value', 'all' ) ),
    'site meta get'        => $emai_site_meta( 'get', false, array( 'id', 'key', 'single', 'format' ) ),
    'site meta list'       => $emai_site_meta( 'list_', false, array( 'id', 'keys', 'fields', 'format', 'orderby', 'order', 'unserialize' ) ),
    'site meta patch'      => $emai_site_meta( 'patch', true, array( 'action', 'id', 'key', 'key-path', 'value', 'format' ) ),
    'site meta pluck'      => $emai_site_meta( 'pluck', false, array( 'id', 'key', 'key-path', 'format' ) ),
    'site meta update'     => $emai_site_meta( 'update', true, array( 'id', 'key', 'value', 'format' ) ),
    'site option add'      => $emai_site_option( 'add', true, array( 'key', 'value', 'format' ) ),
    'site option delete'   => $emai_site_option( 'delete', true, array( 'key' ) ),
    'site option get'      => $emai_site_option( 'get', false, array( 'key', 'format' ) ),
    'site option list'     => $emai_site_option( 'list_', false, array( 'search', 'site_id', 'field', 'fields', 'format' ) ),
    'site option patch'    => $emai_site_option( 'patch', true, array( 'action', 'key', 'key-path', 'value', 'format' ) ),
    'site option pluck'    => $emai_site_option( 'pluck', false, array( 'key', 'key-path', 'format' ) ),
    'site option update'   => $emai_site_option( 'update', true, array( 'key', 'value', 'format' ) ),
    'site private'         => $emai_site_status,
    'site public'          => $emai_site_status,
    'site spam'            => $emai_site_status,
    'site switch-language' => array(
        'route'   => 'delegate',
        'adapter' => 'Site_Adapter',
        'method'  => 'switch_language',
        'tools'   => array( 'wp_update_site_settings' ),
        'write'   => true,
        'params'  => array( 'language' ),
    ),
    'site unarchive'       => $emai_site_status,
    'site unmature'        => $emai_site_status,
    'site unspam'          => $emai_site_status,
);
