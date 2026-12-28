<?php

namespace Easy_MCP_AI\Rest_Routes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Route_Gate {

    const OWN_NAMESPACES = Own_Namespaces::ALL;

    const ENDS_REQUEST_ROUTES = array(
        '/wp-rocket/v1/options/export' => array( 'GET', 'HEAD' ),
        '/wp-block-editor/v1/export'   => array( 'GET', 'HEAD' ),
    );

    const RUNS_CODE_NAMESPACES = array(
        '#^code-snippets/v\d+$#' => 'Code Snippets',
        '#^fluent-snippets$#'    => 'FluentSnippets',
        '#^code-engine/v\d+$#'   => 'Code Engine',
    );

    const LEAVES_CODE_ROUTES = array(
        '#^/code-snippets/v\d+/snippets/\{id\}/deactivate$#',
        '#^/fluent-snippets/snippets/delete_snippet$#',
        '#^/code-engine/v\d+/snippets/(delete|delete_duplicates)$#',
        '#^/code-engine/v\d+/run/lint$#',
    );

    const MAX_ROUTE_LENGTH = 2048;

    const CALL_TOOL_METHODS = array(
        'wp_rest_read'   => 'GET',
        'wp_rest_write'  => 'POST',
        'wp_rest_delete' => 'DELETE',
    );

    public static function request_summary( string $tool_name, array $arguments ): ?string {
        if ( ! isset( self::CALL_TOOL_METHODS[ $tool_name ] ) ) {
            return null;
        }
        try {
            $path = self::normalize_path( $arguments['route'] ?? null );
        } catch ( \InvalidArgumentException $e ) {
            return null;
        }
        $method = self::CALL_TOOL_METHODS[ $tool_name ];
        if ( 'POST' === $method && isset( $arguments['method'] ) && is_string( $arguments['method'] ) && in_array( strtoupper( $arguments['method'] ), array( 'PUT', 'PATCH' ), true ) ) {
            $method = strtoupper( $arguments['method'] );
        }
        return $method . ' ' . $path;
    }

    public static function normalize_path( $route ): string {
        if ( ! is_string( $route ) || '' === trim( $route, ' ' ) ) {
            throw new \InvalidArgumentException( 'route is required: a REST path such as /redirection/v1/redirect.' );
        }
        $route = trim( $route, ' ' );
        if ( strlen( $route ) > self::MAX_ROUTE_LENGTH ) {
            throw new \InvalidArgumentException( 'route is longer than ' . self::MAX_ROUTE_LENGTH . ' characters.' );
        }
        if ( '/' !== $route[0] ) {
            throw new \InvalidArgumentException( 'route must start with /, e.g. /redirection/v1/redirect (not a full URL).' );
        }
        if ( preg_match( '/[?#\s\x00-\x1F\x7F]/', $route ) ) {
            throw new \InvalidArgumentException( 'route must be a path only: put query parameters in `query`, not after a ?.' );
        }
        $route = (string) preg_replace( '#/{2,}#', '/', $route );
        $route = rtrim( $route, '/' );
        return '' === $route ? '/' : $route;
    }

    public static function resolve( $server, string $method, string $path ): array {
        $routes  = self::candidate_routes( $server, $path );
        $allowed = array();
        foreach ( $routes as $route => $handlers ) {
            if ( ! preg_match( '@^' . $route . '$@i', $path, $matches ) ) {
                continue;
            }
            foreach ( (array) $handlers as $handler ) {
                $methods = isset( $handler['methods'] ) && is_array( $handler['methods'] ) ? $handler['methods'] : array();
                if ( empty( $methods[ $method ] ) ) {
                    $allowed = array_merge( $allowed, array_keys( array_filter( $methods ) ) );
                    continue;
                }
                $params = array();
                foreach ( $matches as $name => $value ) {
                    if ( ! is_int( $name ) ) {
                        $params[ $name ] = $value;
                    }
                }
                return array(
                    'route'      => (string) $route,
                    'namespace'  => self::namespace_of( $server, (string) $route ),
                    'handler'    => $handler,
                    'url_params' => $params,
                );
            }
        }
        if ( ! empty( $allowed ) ) {
            $allowed = array_values( array_unique( $allowed ) );
            sort( $allowed );
            throw new \RuntimeException( sprintf( '%s is not accepted on %s; this route accepts %s.', $method, $path, implode( ', ', $allowed ) ) );
        }
        throw new \RuntimeException( sprintf( 'No REST route matches %s. Use wp_rest_routes to list the routes of a namespace.', $path ) );
    }

    public static function as_registered( string $route, string $path ): string {
        $fixed = substr( $route, 0, strcspn( $route, '([\\?*+{|' ) );
        return 0 === strncasecmp( $path, $fixed, strlen( $fixed ) ) ? $fixed . substr( $path, strlen( $fixed ) ) : $path;
    }

    public static function resolve_loading( $server, string $method, string $path ): array {
        if ( ! self::matches_path( $server, $path ) ) {
            self::load_routes_for( $server, $path );
        }
        return self::resolve( $server, $method, $path );
    }

    public static function load_routes_for( $server, string $path ): void {
        $refuse = static function ( $result ) {
            return null !== $result ? $result : new \WP_Error( 'easy_mcp_ai_route_lookup_dispatch', 'A request dispatched while REST routes were being looked up was not run.', array( 'status' => 403 ) );
        };
        \add_filter( 'rest_dispatch_request', $refuse, PHP_INT_MIN );
        try {
            \apply_filters( 'rest_pre_dispatch', null, $server, new \WP_REST_Request( 'OPTIONS', $path ) );
        } finally {
            \remove_filter( 'rest_dispatch_request', $refuse, PHP_INT_MIN );
        }
    }

    public static function namespace_of( $server, string $route ): string {
        $options = $server->get_route_options( $route );
        return is_array( $options ) && isset( $options['namespace'] ) && is_string( $options['namespace'] ) ? $options['namespace'] : '';
    }

    private static function matches_path( $server, string $path ): bool {
        foreach ( array_keys( self::candidate_routes( $server, $path ) ) as $route ) {
            if ( preg_match( '@^' . $route . '$@i', $path ) ) {
                return true;
            }
        }
        return false;
    }

    private static function candidate_routes( $server, string $path ): array {
        $prefix = rtrim( ltrim( $path, '/' ), '/' ) . '/';
        $sets   = array();
        foreach ( (array) $server->get_namespaces() as $namespace ) {
            if ( '' !== $namespace && 0 === strpos( $prefix, (string) $namespace ) ) {
                $sets[] = (array) $server->get_routes( $namespace );
            }
        }
        return empty( $sets ) ? (array) $server->get_routes() : array_merge( ...$sets );
    }

    public static function parameter_conflict( array $url_params, array $params ): ?string {
        foreach ( $url_params as $name => $value ) {
            if ( ! array_key_exists( $name, $params ) ) {
                continue;
            }
            $sent = $params[ $name ];
            if ( ! is_scalar( $sent ) || (string) $sent !== (string) $value ) {
                return sprintf( '%1$s is set by the route itself (%2$s); remove %1$s from query and body, or change it in the route.', $name, $value );
            }
        }
        return null;
    }

    public static function refusal( string $method, array $resolved, array $params ): ?string {
        $namespace = Namespace_State::normalize( $resolved['namespace'] );
        $route     = strtolower( $resolved['route'] );
        if ( '' === $namespace ) {
            return 'This route belongs to no namespace (the REST index or the batch route), so it cannot be called through these tools.';
        }
        if ( in_array( $namespace, self::OWN_NAMESPACES, true ) ) {
            return 'Easy MCP AI\'s own REST routes cannot be called through these tools.';
        }
        if ( in_array( $method, array( 'GET', 'HEAD' ), true ) && 1 === preg_match( '#^/code-engine/v\d+/snippets/import/?$#', $route ) ) {
            return 'Code Engine\'s snippet import saves code although it is a GET: it copies every Code Snippets snippet into Code Engine and keeps them active, so it cannot be called through these tools.';
        }
        if ( 'wp-abilities/v1' === $namespace && preg_match( '#/run$#', $route ) ) {
            return 'Abilities run through their own wp_ability_* tools, which apply the site\'s ability switches; the abilities run route cannot be called here.';
        }
        if ( isset( self::ENDS_REQUEST_ROUTES[ $route ] ) && in_array( $method, self::ENDS_REQUEST_ROUTES[ $route ], true ) ) {
            return 'This route sends a file download and ends the request, so no reply can come back.' . self::ends_request_pointer( $route );
        }
        if ( 'wp/v2' === $namespace && false !== strpos( $route, '/application-passwords' ) ) {
            return 'Application Password routes cannot be called through these tools: a new password would outlive this key and bypass its tool list.';
        }
        if ( 'wp/v2' === $namespace && 'GET' !== $method && '/wp/v2/settings' === $route ) {
            $blocked = array_values( array_intersect( array( 'url', 'email' ), array_keys( $params ) ) );
            if ( ! empty( $blocked ) ) {
                return sprintf( 'The site address (url) and admin email (email) cannot be changed through these tools; remove %s from the request.', implode( ' and ', $blocked ) );
            }
            return self::credential_setting_refusal( $params );
        }
        if ( 'akismet/v1' === $namespace && 'GET' !== $method && '/akismet/v1/key' === rtrim( $route, '/' ) ) {
            return \Easy_MCP_AI\Credential_Options::refusal( \Easy_MCP_AI\Credential_Options::AKISMET_OPTION );
        }
        return \Easy_MCP_AI\Compat\Elementor_Abilities::proxy_refusal( $method, $route, $params );
    }

    public static function runs_code( string $method, string $namespace, string $route ): ?string {
        if ( ! in_array( $method, array( 'POST', 'PUT', 'PATCH' ), true ) ) {
            return null;
        }
        $plugin = null;
        foreach ( self::RUNS_CODE_NAMESPACES as $pattern => $name ) {
            if ( 1 === preg_match( $pattern, Namespace_State::normalize( $namespace ) ) ) {
                $plugin = $name;
                break;
            }
        }
        if ( null === $plugin ) {
            return null;
        }
        $displayed = strtolower( rtrim( Route_Catalogue::display( $route ), '/' ) );
        foreach ( self::LEAVES_CODE_ROUTES as $pattern ) {
            if ( 1 === preg_match( $pattern, $displayed ) ) {
                return null;
            }
        }
        return $plugin;
    }

    private static function credential_setting_refusal( array $params ): ?string {
        $credentials = \Easy_MCP_AI\Credential_Options::rest_settings();
        foreach ( array_keys( $params ) as $name ) {
            if ( isset( $credentials[ (string) $name ] ) ) {
                return \Easy_MCP_AI\Credential_Options::refusal( $credentials[ (string) $name ]['name'] );
            }
        }
        return null;
    }

    private static function ends_request_pointer( string $route ): string {
        if ( '/wp-rocket/v1/options/export' === $route ) {
            $cli_read = ! \is_multisite() || ( \is_super_admin() && \current_user_can( 'manage_network_options' ) );
            if ( $cli_read && \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_cli_run' ) ) {
                return ' Its data is the wp_rocket_settings option; read it with wp_cli_run: option get wp_rocket_settings --format=json';
            }
            return ' Its data is the wp_rocket_settings option.';
        }
        $tools = \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::reachable_list( array( 'wp_list_templates', 'wp_get_template' ) );
        return '' === $tools ? '' : sprintf( ' The theme\'s templates and template parts can be read with %s.', $tools );
    }
}
