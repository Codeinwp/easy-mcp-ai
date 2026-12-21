<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Bricks_Abilities extends Vendor_Abilities {

    const MANAGER_CLASS = 'Bricks\\Abilities\\Manager';

    const DATABASE_CLASS = 'Bricks\\Database';

    const SETTINGS_OPTION = 'bricks_mcp_settings';

    const GLOBAL_SETTINGS_OPTION = 'bricks_global_settings';

    const SETTING_KEY = 'abilitiesApi';

    const KILL_CONSTANT = 'BRICKS_DISABLE_MCP';

    const SERVER_FILTER = 'mcp_adapter_default_server_config';

    const OFF_BY_DEFAULT = array(
        'bricks/list-builder-permissions',
        'bricks/upsert-builder-capability',
        'bricks/set-builder-role-access',
        'bricks/delete-builder-capability',
    );

    const ALWAYS_ON = array(
        'bricks/list-ability-status',
        'bricks/get-mcp-version',
        'bricks/start-here',
    );

    const NEVER_HERE = 'bricks/execute-php';

    const PREFIX = 'bricks/';

    const VENDOR = 'Bricks';

    const SETTLED_IN = 8;

    private static $answer = null;

    private static $names = array();

    private static $asked = false;

    public static function register_abilities( string $manager = self::MANAGER_CLASS, string $database = self::DATABASE_CLASS ): void {
        if ( ! self::active() || ! self::settled() || null !== self::$answer || ! self::shaped( $manager, $database ) ) {
            return;
        }
        if ( call_user_func( array( $manager, 'is_disabled_by_constant' ) ) ) {
            return;
        }
        self::run(
            static function () use ( $manager, $database ) {
                try {
                    self::start_answering( $manager );
                    $instance = self::hooked_instance( $manager ) ?? self::build( $manager, $database );
                    self::$names = self::names_of( $instance->get_ability_registry() );
                    call_user_func( array( $manager, 'reset_settings_cache' ) );
                } catch ( \Throwable $e ) {
                    self::finish( $manager );
                    throw $e;
                }
            },
            $manager . ' registration'
        );
    }

    public static function finish( string $manager = self::MANAGER_CLASS ): void {
        if ( null === self::$answer ) {
            return;
        }
        remove_filter( 'pre_option_' . self::SETTINGS_OPTION, self::$answer, PHP_INT_MAX );
        remove_filter( 'wp_register_ability_args', array( self::class, 'keep_private' ), PHP_INT_MAX );
        self::$answer = null;
        self::$names  = array();
        if ( is_callable( array( $manager, 'reset_settings_cache' ) ) ) {
            call_user_func( array( $manager, 'reset_settings_cache' ) );
        }
    }

    public static function keep_private( array $args, string $name ): array {
        return 0 === strpos( $name, self::PREFIX ) ? self::not_public( $args ) : $args;
    }

    public static function settings( array $enabled, array $disabled = array() ): array {
        return array(
            'enabled'           => true,
            'disabledAbilities' => $disabled,
            'enabledAbilities'  => $enabled,
        );
    }

    public static function call_settings( callable $may_use ): array {
        $enabled  = array();
        $disabled = array();
        foreach ( (array) wp_get_abilities() as $ability ) {
            $name = is_object( $ability ) && method_exists( $ability, 'get_name' ) ? (string) $ability->get_name() : '';
            if ( 0 !== strpos( $name, self::PREFIX ) ) {
                continue;
            }
            if ( true === $may_use( \Easy_MCP_AI\Tools\Dynamic_Tool_Registrar::build_tool_name( $name ) ) ) {
                $enabled[] = $name;
            } else {
                $disabled[] = $name;
            }
        }
        return self::settings( $enabled, $disabled );
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::MANAGER_CLASS );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        if ( defined( self::KILL_CONSTANT ) && constant( self::KILL_CONSTANT ) ) {
            return false;
        }
        $global = \get_option( self::GLOBAL_SETTINGS_OPTION, array() );
        if ( ! is_array( $global ) || empty( $global[ self::SETTING_KEY ] ) ) {
            return false;
        }
        $stored   = \get_option( self::SETTINGS_OPTION, array() );
        $stored   = is_array( $stored ) ? $stored : array();
        $disabled = isset( $stored['disabledAbilities'] ) && is_array( $stored['disabledAbilities'] ) ? array_map( 'strval', $stored['disabledAbilities'] ) : array();
        $enabled  = isset( $stored['enabledAbilities'] ) && is_array( $stored['enabledAbilities'] ) ? array_map( 'strval', $stored['enabledAbilities'] ) : array();
        if ( isset( $stored['enabled'] ) && ! $stored['enabled'] ) {
            return false;
        }
        if ( self::NEVER_HERE === $slug ) {
            return false;
        }
        if ( in_array( $slug, self::ALWAYS_ON, true ) ) {
            return true;
        }
        if ( in_array( $slug, $disabled, true ) ) {
            return false;
        }
        return ! in_array( $slug, self::OFF_BY_DEFAULT, true ) || in_array( $slug, $enabled, true );
    }

    private static function start_answering( string $manager ): void {
        self::$asked  = false;
        self::$answer = static function (): array {
            self::$asked = true;
            return self::settings( self::$names );
        };
        add_filter( 'pre_option_' . self::SETTINGS_OPTION, self::$answer, PHP_INT_MAX );
        add_filter( 'wp_register_ability_args', array( self::class, 'keep_private' ), PHP_INT_MAX, 2 );
        call_user_func( array( $manager, 'reset_settings_cache' ) );
    }

    private static function build( string $manager, string $database ): object {
        $had   = array_key_exists( self::SETTING_KEY, $database::$global_settings );
        $prior = $had ? $database::$global_settings[ self::SETTING_KEY ] : null;
        $database::$global_settings[ self::SETTING_KEY ] = true;
        try {
            $instance = new $manager();
        } finally {
            if ( $had ) {
                $database::$global_settings[ self::SETTING_KEY ] = $prior;
            } else {
                unset( $database::$global_settings[ self::SETTING_KEY ] );
            }
            remove_filter( self::SERVER_FILTER, array( $manager, 'append_named_tools_to_default_server' ) );
        }
        if ( ! self::$asked ) {
            throw new \RuntimeException( sprintf( 'its constructor no longer reads the %s option', self::SETTINGS_OPTION ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- written to the error log only.
        }
        return $instance;
    }

    private static function hooked_instance( string $manager ): ?object {
        $hook = $GLOBALS['wp_filter']['wp_abilities_api_init'] ?? null;
        $all  = is_object( $hook ) && isset( $hook->callbacks ) && is_array( $hook->callbacks ) ? $hook->callbacks : array();
        foreach ( $all as $callbacks ) {
            foreach ( (array) $callbacks as $callback ) {
                $function = is_array( $callback ) ? ( $callback['function'] ?? null ) : null;
                if ( is_array( $function ) && ( $function[0] ?? null ) instanceof $manager && 'register_abilities' === ( $function[1] ?? null ) ) {
                    return $function[0];
                }
            }
        }
        return null;
    }

    private static function names_of( $registry ): array {
        if ( ! is_array( $registry ) ) {
            throw new \RuntimeException( 'its ability registry is not a list' );
        }
        $names = array();
        foreach ( $registry as $row ) {
            $name = is_array( $row ) ? ( $row['name'] ?? null ) : null;
            if ( is_string( $name ) && 0 === strpos( $name, self::PREFIX ) ) {
                $names[] = $name;
            }
        }
        return $names;
    }

    private static function shaped( string $manager, string $database ): bool {
        if ( ! self::has_method( $manager, 'get_ability_registry', false ) || ! self::has_method( $manager, 'is_disabled_by_constant', true ) || ! self::has_method( $manager, 'reset_settings_cache', true ) ) {
            return false;
        }
        $constructor = ( new \ReflectionClass( $manager ) )->getConstructor();
        if ( null !== $constructor && ( ! $constructor->isPublic() || 0 !== $constructor->getNumberOfRequiredParameters() ) ) {
            return false;
        }
        if ( ! class_exists( $database ) || ! property_exists( $database, 'global_settings' ) ) {
            return false;
        }
        $property = new \ReflectionProperty( $database, 'global_settings' );
        return $property->isPublic() && $property->isStatic() && is_array( $database::$global_settings );
    }
}
