<?php
namespace Easy_MCP_AI\OAuth;

use Easy_MCP_AI\Tools\Dynamic_Tool_Registrar;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ability_Scopes {

    public const ALL = 'mcp:abilities';

    private const PLUGIN_START = 'mcp:abilities:';

    private const SINGLE_START = 'mcp:ability:';

    public const READ = 'read';

    public const WRITE = 'write';

    public static function abilities(): array {
        return function_exists( 'wp_get_abilities' ) ? \Easy_MCP_AI\Tools\Excluded_Abilities::without( (array) \wp_get_abilities() ) : array();
    }

    public static function index(): array {
        $index = array();
        $uses  = array();
        foreach ( self::abilities() as $ability ) {
            $name = is_object( $ability ) && method_exists( $ability, 'get_name' )
                ? (string) $ability->get_name()
                : (string) ( is_string( $ability ) ? $ability : '' );
            if ( '' === $name ) {
                continue;
            }
            $tool          = Dynamic_Tool_Registrar::build_tool_name( $name );
            $uses[ $tool ] = ( $uses[ $tool ] ?? 0 ) + 1;
            $parts         = explode( '/', $name, 2 );
            $plugin        = count( $parts ) > 1 ? Dynamic_Tool_Registrar::normalize_identifier( $parts[0] ) : 'core';
            if ( '' === $plugin ) {
                continue;
            }
            $label = is_object( $ability ) && method_exists( $ability, 'get_label' ) ? (string) $ability->get_label() : '';
            $index[]       = array(
                'name'   => $name,
                'tool'   => $tool,
                'plugin' => $plugin,
                'read'   => is_object( $ability ) && Dynamic_Tool_Registrar::is_declared_read( $ability ),
                'label'  => '' !== $label ? $label : $name,
            );
        }
        foreach ( $index as $at => $entry ) {
            if ( $uses[ $entry['tool'] ] > 1 ) {
                $index[ $at ]['tool'] = '';
            }
        }
        return $index;
    }

    public static function parse( string $scope ): ?array {
        if ( self::ALL === $scope ) {
            return array( 'kind' => 'all' );
        }
        if ( 0 === strpos( $scope, self::SINGLE_START ) ) {
            $name = substr( $scope, strlen( self::SINGLE_START ) );
            return '' === $name ? null : array( 'kind' => 'single', 'name' => $name );
        }
        if ( 0 !== strpos( $scope, self::PLUGIN_START ) ) {
            return null;
        }
        $rest  = substr( $scope, strlen( self::PLUGIN_START ) );
        $colon = strrpos( $rest, ':' );
        $leaf  = false === $colon ? '' : substr( $rest, $colon + 1 );
        if ( false !== $colon && $colon > 0 && in_array( $leaf, array( self::READ, self::WRITE ), true ) ) {
            $plugin = Dynamic_Tool_Registrar::normalize_identifier( substr( $rest, 0, $colon ) );
            return '' === $plugin ? null : array( 'kind' => 'leaf', 'plugin' => $plugin, 'leaf' => $leaf );
        }
        $plugin = Dynamic_Tool_Registrar::normalize_identifier( $rest );
        return '' === $plugin ? null : array( 'kind' => 'plugin', 'plugin' => $plugin );
    }

    public static function is_ability_scope( string $scope ): bool {
        return null !== self::parse( $scope );
    }

    public static function plugin_scope( string $plugin ): string {
        return self::PLUGIN_START . $plugin;
    }

    public static function leaf_scope( string $plugin, string $leaf ): string {
        return self::PLUGIN_START . $plugin . ':' . $leaf;
    }

    public static function single_scope( string $name ): string {
        return self::SINGLE_START . $name;
    }

    public static function registered(): array {
        $plugins = array();
        foreach ( self::index() as $entry ) {
            $plugins[ $entry['plugin'] ] = true;
        }
        if ( array() === $plugins ) {
            return array();
        }
        $scopes = array( self::ALL );
        foreach ( array_keys( $plugins ) as $plugin ) {
            $plugin   = (string) $plugin;
            $scopes[] = self::plugin_scope( $plugin );
            $scopes[] = self::leaf_scope( $plugin, self::READ );
            $scopes[] = self::leaf_scope( $plugin, self::WRITE );
        }
        return $scopes;
    }

    public static function is_valid( string $scope ): bool {
        $parsed = self::parse( $scope );
        if ( null === $parsed ) {
            return false;
        }
        if ( 'single' === $parsed['kind'] ) {
            $entry = self::entry( $parsed['name'] );
            return null !== $entry && '' !== $entry['tool'];
        }
        return in_array( $scope, self::registered(), true );
    }

    public static function read_leaves(): array {
        return array_values( array_filter( array_column( self::rows(), self::READ ) ) );
    }

    public static function tools_for( array $scopes ): array {
        $tools = array();
        $index = null;
        foreach ( $scopes as $scope ) {
            $parsed = self::parse( (string) $scope );
            if ( null === $parsed ) {
                continue;
            }
            if ( 'all' === $parsed['kind'] ) {
                $tools[] = 'wp_ability_*';
                continue;
            }
            $index = $index ?? self::index();
            foreach ( $index as $entry ) {
                if ( '' !== $entry['tool'] && self::scope_names( $parsed, $entry ) ) {
                    $tools[] = $entry['tool'];
                }
            }
        }
        return array_values( array_unique( $tools ) );
    }

    public static function leaves_by_tool(): array {
        $out = array();
        foreach ( self::index() as $entry ) {
            if ( '' !== $entry['tool'] ) {
                $out[ $entry['tool'] ] = self::leaf_of( $entry );
            }
        }
        return $out;
    }

    public static function holds( array $held, string $scope ): bool {
        $index = null;
        return self::holds_in( $held, $scope, $index );
    }

    private static function holds_in( array $held, string $scope, ?array &$index ): bool {
        $parsed = self::parse( $scope );
        if ( null === $parsed ) {
            return false;
        }
        $held = array_map( array( self::class, 'canonical' ), $held );
        if ( in_array( self::canonical( $scope ), $held, true ) || in_array( self::ALL, $held, true ) ) {
            return true;
        }
        if ( 'all' === $parsed['kind'] ) {
            return false;
        }
        if ( 'single' === $parsed['kind'] ) {
            $rows = array_filter(
                $held,
                static function ( string $one ): bool {
                    return 0 === strpos( $one, self::PLUGIN_START );
                }
            );
            if ( array() === $rows ) {
                return false;
            }
            $index = $index ?? self::index();
            $entry = self::entry_in( $index, $parsed['name'] );
            return null !== $entry && '' !== $entry['tool']
                && ( in_array( self::plugin_scope( $entry['plugin'] ), $held, true ) || in_array( self::leaf_of( $entry ), $held, true ) );
        }
        if ( 'leaf' === $parsed['kind'] ) {
            return in_array( self::plugin_scope( $parsed['plugin'] ), $held, true );
        }
        return in_array( self::leaf_scope( $parsed['plugin'], self::READ ), $held, true )
            && in_array( self::leaf_scope( $parsed['plugin'], self::WRITE ), $held, true );
    }

    public static function expand( array $scopes ): array {
        $rows   = null;
        $result = array();
        foreach ( $scopes as $scope ) {
            $scope  = (string) $scope;
            $parsed = self::parse( $scope );
            $leaves = array();
            if ( null !== $parsed && 'plugin' === $parsed['kind'] ) {
                $rows   = $rows ?? self::rows();
                $leaves = isset( $rows[ $parsed['plugin'] ] ) ? array_values( array_filter( $rows[ $parsed['plugin'] ] ) ) : array();
            }
            foreach ( array() === $leaves ? array( $scope ) : $leaves as $kept ) {
                if ( ! in_array( $kept, $result, true ) ) {
                    $result[] = $kept;
                }
            }
        }
        return $result;
    }

    public static function rows(): array {
        $rows = array();
        foreach ( self::index() as $entry ) {
            $plugin                   = $entry['plugin'];
            $leaf                     = $entry['read'] ? self::READ : self::WRITE;
            $rows[ $plugin ]          = $rows[ $plugin ] ?? array( self::READ => '', self::WRITE => '' );
            $rows[ $plugin ][ $leaf ] = self::leaf_scope( $plugin, $leaf );
        }
        return $rows;
    }

    public static function listed( ?\Easy_MCP_AI\Tools\Tool_Registry $registry ): array {
        $listed = array();
        if ( null === $registry ) {
            return $listed;
        }
        foreach ( self::index() as $entry ) {
            $tool = '' === $entry['tool'] ? null : $registry->get_tool( $entry['tool'] );
            if ( ! $tool || ! \Easy_MCP_AI\Tools\Tool_State::is_enabled( $tool ) ) {
                continue;
            }
            $listed[ $entry['plugin'] ][] = array(
                'scope' => self::single_scope( $entry['name'] ),
                'label' => $entry['label'],
                'read'  => $entry['read'],
                'leaf'  => self::leaf_of( $entry ),
            );
        }
        return $listed;
    }

    public static function without_covered( array $scopes ): array {
        $kept  = array();
        $left  = array_values( array_unique( array_map( 'strval', $scopes ) ) );
        $index = null;
        while ( array() !== $left ) {
            $scope = array_shift( $left );
            if ( ! self::held_by_one( array_merge( $kept, $left ), $scope, $index ) ) {
                $kept[] = $scope;
            }
        }
        return $kept;
    }

    private static function held_by_one( array $others, string $scope, ?array &$index ): bool {
        foreach ( $others as $other ) {
            if ( self::holds_in( array( $other ), $scope, $index ) ) {
                return true;
            }
        }
        return false;
    }

    private static function canonical( string $scope ): string {
        $parsed = self::parse( $scope );
        if ( null !== $parsed && 'plugin' === $parsed['kind'] ) {
            return self::plugin_scope( $parsed['plugin'] );
        }
        if ( null !== $parsed && 'leaf' === $parsed['kind'] ) {
            return self::leaf_scope( $parsed['plugin'], $parsed['leaf'] );
        }
        return $scope;
    }

    public static function label( string $scope ): string {
        $parsed = self::parse( $scope );
        if ( null === $parsed ) {
            return $scope;
        }
        if ( 'all' === $parsed['kind'] ) {
            return __( 'All abilities', 'easy-mcp-ai' );
        }
        if ( 'single' === $parsed['kind'] ) {
            $entry = self::entry( $parsed['name'] );
            return null === $entry ? $parsed['name'] : $entry['label'];
        }
        /* translators: %s: the plugin behind an ability prefix (e.g. "Core", "WPForms") */
        $row = sprintf( __( 'Abilities — %s', 'easy-mcp-ai' ), $parsed['plugin'] );
        if ( 'plugin' === $parsed['kind'] ) {
            return $row;
        }
        return self::READ === $parsed['leaf']
            /* translators: %s: permission category, e.g. "Posts & pages" */
            ? sprintf( __( '%s (read)', 'easy-mcp-ai' ), $row )
            /* translators: %s: permission category, e.g. "Posts & pages" */
            : sprintf( __( '%s (write)', 'easy-mcp-ai' ), $row );
    }

    public static function only_reads( array $scopes ): bool {
        foreach ( $scopes as $scope ) {
            $parsed = self::parse( (string) $scope );
            if ( null === $parsed ) {
                continue;
            }
            $entry = 'single' === $parsed['kind'] ? self::entry( $parsed['name'] ) : null;
            $reads = 'leaf' === $parsed['kind'] ? self::READ === $parsed['leaf'] : ( null !== $entry && $entry['read'] );
            if ( ! $reads ) {
                return false;
            }
        }
        return true;
    }

    private static function entry( string $name ): ?array {
        return self::entry_in( self::index(), $name );
    }

    private static function entry_in( array $index, string $name ): ?array {
        foreach ( $index as $entry ) {
            if ( $entry['name'] === $name ) {
                return $entry;
            }
        }
        return null;
    }

    private static function leaf_of( array $entry ): string {
        return self::leaf_scope( $entry['plugin'], $entry['read'] ? self::READ : self::WRITE );
    }

    private static function scope_names( array $parsed, array $entry ): bool {
        if ( 'single' === $parsed['kind'] ) {
            return $entry['name'] === $parsed['name'];
        }
        if ( $entry['plugin'] !== $parsed['plugin'] ) {
            return false;
        }
        return 'plugin' === $parsed['kind'] || ( self::READ === $parsed['leaf'] ) === $entry['read'];
    }
}
