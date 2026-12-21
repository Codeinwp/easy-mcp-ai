<?php

namespace Easy_MCP_AI\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Root_Discovery_Owners {

    const PATHS = array( '.well-known/oauth-protected-resource', '.well-known/oauth-authorization-server' );

    const EARLY_HOOKS = array( 'plugins_loaded', 'setup_theme', 'after_setup_theme', 'init', 'wp_loaded', 'do_parse_request', 'request', 'parse_request' );

    const QUERY_HOOKS = array( 'query_vars', 'request', 'parse_request', 'wp', 'template_redirect' );

    const CORE_ADDED_QUERY_VARS = array( 'post_format', 'rest_route', 'sitemap', 'sitemap-subtype' );

    const MAX_FILE_BYTES = 2097152;

    const OTHER_PATHS = array(
        '.well-known/other',
        '.well-known/apple-developer-merchantid-domain-association',
        '.well-known/openid-configuration',
        '.well-known/security.txt',
        '.well-known/acme-challenge/token',
        '.well-known/xxxxxxxxxxxxxxxxxxxxxxxx',
        '.well-known/xxxxxxxxxxxxxxxxxxxxxxxxxx',
    );

    public static function find( ?array $roots = null ): array {
        $roots  = $roots ?? self::roots();
        $rules  = self::rule_query_vars( \get_option( 'rewrite_rules' ), self::core_query_vars() );
        $vars   = array_map( 'strval', array_keys( $rules ) );
        $facts  = array();
        $owners = array();
        $unread = array();
        $named  = array();

        foreach ( array() === $vars ? array() : self::callbacks( self::QUERY_HOOKS ) as $entry ) {
            $owner = self::owner_of_callback( $entry['callback'], $roots );
            if ( null === $owner ) {
                continue;
            }
            $facts[ $owner['file'] ] = $facts[ $owner['file'] ] ?? self::file_facts( $owner['file'], $vars );
            $fact                    = $facts[ $owner['file'] ];
            if ( ! $fact['read'] ) {
                $unread = self::add_unread( $unread, $owner, $roots );
                continue;
            }
            $routed = array_values(
                array_filter(
                    $fact['vars'],
                    static function ( $var ) use ( $rules, $fact ) {
                        return $rules[ $var ] || $fact['root'];
                    }
                )
            );
            if ( array() !== $routed ) {
                $named  = array_merge( $named, $routed );
                $owners = self::merge( $owners, $owner, 'rewrite', false, $roots );
            }
        }

        foreach ( self::callbacks( self::EARLY_HOOKS ) as $entry ) {
            $owner = self::owner_of_callback( $entry['callback'], $roots );
            if ( null === $owner ) {
                continue;
            }
            $facts[ $owner['file'] ] = $facts[ $owner['file'] ] ?? self::file_facts( $owner['file'], $vars );
            $fact                    = $facts[ $owner['file'] ];
            if ( ! $fact['read'] ) {
                $unread = self::add_unread( $unread, $owner, $roots );
            } elseif ( $fact['root'] && ! $fact['rewrite'] ) {
                $owners = self::merge( $owners, $owner, 'hook', self::may_run_before_ours( $entry['hook'], $entry['priority'] ), $roots );
            }
        }

        return array(
            'owners'       => array_values( $owners ),
            'unattributed' => array_values( array_diff( $vars, $named ) ),
            'unread'       => array_values( $unread ),
        );
    }

    public static function rule_query_vars( $rules, array $core_vars = array() ): array {
        if ( ! is_array( $rules ) ) {
            return array();
        }
        $vars = array();
        foreach ( $rules as $pattern => $target ) {
            $pattern = (string) $pattern;
            if ( false === stripos( $pattern, 'well-known' ) || ! self::matches_a_path( $pattern ) ) {
                continue;
            }
            $only_ours = true;
            foreach ( self::OTHER_PATHS as $other ) {
                $only_ours = $only_ours && ! self::matches( $pattern, $other );
            }
            $query     = (string) strstr( (string) $target, '?' );
            foreach ( explode( '&', ltrim( $query, '?' ) ) as $pair ) {
                $name = strstr( $pair, '=', true );
                $name = false === $name ? $pair : $name;
                if ( '' !== $name && ! in_array( $name, $core_vars, true ) ) {
                    $vars[ $name ] = ( $vars[ $name ] ?? false ) || $only_ours;
                }
            }
        }
        return $vars;
    }

    public static function names_root_path( string $source ): bool {
        $source = str_replace( '\\/', '/', $source );
        foreach ( self::PATHS as $path ) {
            if ( 1 === preg_match( '/' . preg_quote( $path, '/' ) . '(?![\w-]|\\\\?\.\w)/', $source ) ) {
                return true;
            }
        }
        return false;
    }

    public static function registers_rewrite( string $source ): bool {
        return false !== strpos( $source, 'add_rewrite_rule' );
    }

    public static function names_query_var( string $source, string $var ): bool {
        return 1 === preg_match( '/[\'"]' . preg_quote( $var, '/' ) . '[\'"]/', $source );
    }

    public static function may_run_before_ours( string $hook, int $priority ): bool {
        $order = array_search( $hook, self::EARLY_HOOKS, true );
        $init  = array_search( 'init', self::EARLY_HOOKS, true );
        if ( false === $order ) {
            return false;
        }
        return $order < $init || ( $order === $init && $priority <= 0 );
    }

    public static function owner_of_file( string $file, array $roots ): ?array {
        $file = self::normalize( $file );
        foreach ( $roots['linked_files'] as $real => $loaded ) {
            if ( self::normalize( (string) $real ) === $file ) {
                $loaded = self::normalize( $loaded );
                return self::is_own( $loaded, $roots ) ? null : self::owner_at( $loaded, $roots )['owner'];
            }
        }
        $paths  = array( array( $file, 2 ) );
        $linked = self::loaded_path( $file, $roots['linked'] );
        if ( $linked !== $file ) {
            $paths[] = array( $linked, 0 );
        }
        foreach ( $roots['linked_roots'] as $loaded => $real ) {
            $real = self::normalize_dir( $real );
            if ( '/' !== $real && 0 === strpos( $file, $real ) ) {
                $paths[] = array( self::normalize_dir( (string) $loaded ) . substr( $file, strlen( $real ) ), 3 );
            }
        }
        $best = array(
            'owner' => null,
            'below' => PHP_INT_MAX,
        );
        $rank = PHP_INT_MAX;
        foreach ( $paths as list( $path, $tie ) ) {
            if ( self::is_own( $path, $roots ) ) {
                return null;
            }
            $found = self::owner_at( $path, $roots );
            if ( 0 !== $tie && null !== $found['owner'] && 'themes' === $found['owner']['type'] ) {
                $tie = 1;
            }
            if ( $found['below'] < $best['below'] || ( $found['below'] === $best['below'] && $tie < $rank ) ) {
                $best = $found;
                $rank = $tie;
            }
        }
        return $best['owner'];
    }

    private static function is_own( string $path, array $roots ): bool {
        return '' !== $roots['own'] && 0 === strpos( $path, self::normalize_dir( $roots['own'] ) );
    }

    private static function owner_at( string $file, array $roots ): array {
        $owner = null;
        $depth = 0;
        $top   = 0;
        foreach ( array( 'mu_plugins', 'plugins' ) as $type ) {
            $dir = self::normalize_dir( $roots[ $type ] );
            if ( '/' === $dir || 0 !== strpos( $file, $dir ) || strlen( $dir ) <= $depth ) {
                continue;
            }
            $rest = substr( $file, strlen( $dir ) );
            $slug = false === strpos( $rest, '/' ) ? $rest : substr( $rest, 0, strpos( $rest, '/' ) );
            if ( '' !== $slug ) {
                $depth = strlen( $dir );
                $top   = $slug === $rest ? $depth : $depth + strlen( $slug ) + 1;
                $owner = array(
                    'type' => $type,
                    'slug' => $slug,
                );
            }
        }
        foreach ( $roots['themes'] as $dir => $stylesheet ) {
            $dir = self::normalize_dir( (string) $dir );
            if ( '/' !== $dir && 0 === strpos( $file, $dir ) && strlen( $dir ) > $depth ) {
                $depth = strlen( $dir );
                $top   = $depth;
                $owner = array(
                    'type' => 'themes',
                    'slug' => (string) $stylesheet,
                );
            }
        }
        return array(
            'owner' => $owner,
            'below' => null === $owner ? PHP_INT_MAX : strlen( $file ) - $top,
        );
    }

    private static function roots(): array {
        global $wp_plugin_paths;
        $themes = array();
        if ( function_exists( 'get_stylesheet_directory' ) && function_exists( 'get_template_directory' ) ) {
            $themes[ (string) \get_template_directory() ]   = (string) \get_template();
            $themes[ (string) \get_stylesheet_directory() ] = (string) \get_stylesheet();
        }
        $linked = array();
        foreach ( is_array( $wp_plugin_paths ) ? $wp_plugin_paths : array() as $loaded => $real ) {
            if ( is_string( $real ) && (string) $loaded !== $real ) {
                $linked[ $real ] = (string) $loaded;
            }
        }
        $files = function_exists( 'wp_get_mu_plugins' ) ? \wp_get_mu_plugins() : array();
        if ( function_exists( 'is_multisite' ) && \is_multisite() && function_exists( 'wp_get_active_network_plugins' ) ) {
            $files = array_merge( $files, \wp_get_active_network_plugins() );
        }
        if ( function_exists( 'wp_get_active_and_valid_plugins' ) ) {
            $files = array_merge( $files, \wp_get_active_and_valid_plugins() );
        }
        return self::with_links(
            array(
                'own'          => defined( 'EASY_MCP_AI_PLUGIN_DIR' ) ? (string) EASY_MCP_AI_PLUGIN_DIR : '',
                'plugins'      => defined( 'WP_PLUGIN_DIR' ) ? (string) WP_PLUGIN_DIR : '',
                'mu_plugins'   => defined( 'WPMU_PLUGIN_DIR' ) ? (string) WPMU_PLUGIN_DIR : '',
                'themes'       => $themes,
                'linked'       => $linked,
                'linked_roots' => array(),
                'linked_files' => array(),
            ),
            $files
        );
    }

    public static function with_links( array $roots, array $files ): array {
        $folders = array_merge( array( $roots['own'], $roots['plugins'], $roots['mu_plugins'] ), array_map( 'strval', array_keys( $roots['themes'] ) ) );
        foreach ( $folders as $folder ) {
            $real = self::real_path( $folder );
            $path = rtrim( self::normalize( $folder ), '/' );
            if ( '' !== $real && $real !== $path ) {
                $roots['linked_roots'][ $path ] = $real;
            }
        }
        foreach ( $files as $file ) {
            $real = self::real_path( $file );
            if ( '' !== $real && ! isset( $roots['linked_files'][ $real ] ) ) {
                $roots['linked_files'][ $real ] = self::normalize( $file );
            }
        }
        return $roots;
    }

    private static function real_path( string $path ): string {
        $real = '' === $path ? false : realpath( $path );
        return false === $real ? '' : rtrim( self::normalize( $real ), '/' );
    }

    private static function loaded_path( string $file, array $linked ): string {
        $from = '';
        $to   = '';
        foreach ( $linked as $real => $loaded ) {
            $real = self::normalize_dir( (string) $real );
            if ( '/' !== $real && 0 === strpos( $file, $real ) && strlen( $real ) > strlen( $from ) ) {
                $from = $real;
                $to   = self::normalize_dir( $loaded );
            }
        }
        return '' === $from ? $file : $to . substr( $file, strlen( $from ) );
    }

    private static function core_query_vars(): array {
        $defaults = class_exists( 'WP', false ) ? get_class_vars( 'WP' ) : array();
        $declared = isset( $defaults['public_query_vars'] ) && is_array( $defaults['public_query_vars'] ) ? array_map( 'strval', $defaults['public_query_vars'] ) : array();
        return array_values( array_merge( $declared, self::CORE_ADDED_QUERY_VARS ) );
    }

    private static function matches_a_path( string $pattern ): bool {
        foreach ( self::PATHS as $path ) {
            if ( self::matches( $pattern, $path ) ) {
                return true;
            }
        }
        return false;
    }

    private static function matches( string $pattern, string $path ): bool {
        return 1 === @preg_match( '#^' . $pattern . '#', $path );
    }

    private static function callbacks( array $hooks ): array {
        global $wp_filter;
        $out = array();
        foreach ( $hooks as $hook ) {
            if ( ! isset( $wp_filter[ $hook ]->callbacks ) || ! is_array( $wp_filter[ $hook ]->callbacks ) ) {
                continue;
            }
            foreach ( $wp_filter[ $hook ]->callbacks as $priority => $group ) {
                foreach ( (array) $group as $entry ) {
                    if ( isset( $entry['function'] ) ) {
                        $out[] = array(
                            'hook'     => $hook,
                            'priority' => (int) $priority,
                            'callback' => $entry['function'],
                        );
                    }
                }
            }
        }
        return $out;
    }

    private static function owner_of_callback( $callback, array $roots ): ?array {
        $file = self::declaring_file( $callback );
        if ( null === $file ) {
            return null;
        }
        $owner = self::owner_of_file( $file, $roots );
        return null === $owner ? null : $owner + array( 'file' => $file );
    }

    private static function declaring_file( $callback ): ?string {
        if ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
            $callback = explode( '::', $callback, 2 );
        }
        try {
            if ( $callback instanceof \Closure ) {
                $ref = new \ReflectionFunction( $callback );
            } elseif ( is_array( $callback ) && isset( $callback[0], $callback[1] ) && is_string( $callback[1] ) && ( is_object( $callback[0] ) || ( is_string( $callback[0] ) && class_exists( $callback[0], false ) ) ) ) {
                $ref = new \ReflectionMethod( $callback[0], $callback[1] );
            } elseif ( is_string( $callback ) && function_exists( $callback ) ) {
                $ref = new \ReflectionFunction( $callback );
            } elseif ( is_object( $callback ) && method_exists( $callback, '__invoke' ) ) {
                $ref = new \ReflectionMethod( $callback, '__invoke' );
            } else {
                return null;
            }
        } catch ( \ReflectionException $e ) {
            return null;
        }
        $file = $ref->getFileName();
        return is_string( $file ) && '' !== $file ? $file : null;
    }

    private static function file_facts( string $file, array $vars ): array {
        $size   = is_readable( $file ) ? @filesize( $file ) : false;
        $source = false !== $size && $size <= self::MAX_FILE_BYTES ? @file_get_contents( $file ) : false;
        $read   = is_string( $source );
        $source = $read ? $source : '';
        return array(
            'read'    => $read,
            'root'    => self::names_root_path( $source ),
            'rewrite' => self::registers_rewrite( $source ),
            'vars'    => array_values(
                array_filter(
                    $vars,
                    static function ( $var ) use ( $source ) {
                        return self::names_query_var( $source, $var );
                    }
                )
            ),
        );
    }

    private static function merge( array $owners, array $owner, string $via, bool $before_ours, array $roots ): array {
        $key = $owner['type'] . ':' . $owner['slug'];
        if ( ! isset( $owners[ $key ] ) ) {
            $owners[ $key ] = array(
                'name'        => self::display_name( $owner['type'], $owner['slug'], $roots ),
                'slug'        => $owner['slug'],
                'type'        => $owner['type'],
                'via'         => array(),
                'before_ours' => false,
            );
        }
        if ( ! in_array( $via, $owners[ $key ]['via'], true ) ) {
            $owners[ $key ]['via'][] = $via;
        }
        $owners[ $key ]['before_ours'] = $owners[ $key ]['before_ours'] || $before_ours;
        return $owners;
    }

    private static function add_unread( array $unread, array $owner, array $roots ): array {
        $key            = $owner['type'] . ':' . $owner['slug'];
        $unread[ $key ] = $unread[ $key ] ?? array(
            'name' => self::display_name( $owner['type'], $owner['slug'], $roots ),
            'slug' => $owner['slug'],
            'type' => $owner['type'],
        );
        return $unread;
    }

    private static function display_name( string $type, string $slug, array $roots ): string {
        if ( 'themes' === $type && function_exists( 'wp_get_theme' ) ) {
            $name = (string) \wp_get_theme( $slug )->get( 'Name' );
            return '' !== $name ? $name : $slug;
        }
        if ( 'mu_plugins' === $type ) {
            return '.php' === substr( $slug, -4 ) ? self::header_name( self::normalize_dir( $roots['mu_plugins'] ) . $slug, $slug ) : $slug;
        }
        $active = \get_option( 'active_plugins', array() );
        $active = is_array( $active ) ? $active : array();
        if ( function_exists( 'is_multisite' ) && \is_multisite() ) {
            $network = \get_site_option( 'active_sitewide_plugins', array() );
            $active  = array_merge( $active, is_array( $network ) ? array_keys( $network ) : array() );
        }
        foreach ( $active as $path ) {
            $path = (string) $path;
            if ( $path === $slug || 0 === strpos( $path, $slug . '/' ) ) {
                return self::header_name( self::normalize_dir( $roots['plugins'] ) . $path, $slug );
            }
        }
        return $slug;
    }

    private static function header_name( string $file, string $fallback ): string {
        if ( ! is_readable( $file ) ) {
            return $fallback;
        }
        $data = \get_file_data( $file, array( 'Name' => 'Plugin Name' ) );
        return isset( $data['Name'] ) && '' !== $data['Name'] ? (string) $data['Name'] : $fallback;
    }

    private static function normalize( string $path ): string {
        return function_exists( 'wp_normalize_path' ) ? \wp_normalize_path( $path ) : str_replace( '\\', '/', $path );
    }

    private static function normalize_dir( string $dir ): string {
        return \trailingslashit( self::normalize( $dir ) );
    }
}
