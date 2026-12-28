<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Vendor_Abilities {

    const PREFIX = '';

    const VENDOR = '';

    const CAPABILITY = '';

    const CLASSES = array( Learnpress_Abilities::class, Elementor_Abilities::class, Breakdance_Abilities::class, Latepoint_Abilities::class, Fluentform_Abilities::class, Formidable_Abilities::class, Sureforms_Abilities::class, Spectra_Blocks_Abilities::class, Gravityforms_Abilities::class, Bricks_Abilities::class, Oxygen_Abilities::class, Wpcode_Abilities::class, Suredonation_Abilities::class, Surerank_Abilities::class, Siteseo_Abilities::class, Mailpoet_Abilities::class, Fluentcrm_Abilities::class, Acpt_Abilities::class );

    const PREFIXES = array(
        'learnpress/'       => Learnpress_Abilities::class,
        'elementor/'        => Elementor_Abilities::class,
        'breakdance/'       => Breakdance_Abilities::class,
        'latepoint/'        => Latepoint_Abilities::class,
        'fluentform/'       => Fluentform_Abilities::class,
        'formidable-forms/' => Formidable_Abilities::class,
        'sureforms/'        => Sureforms_Abilities::class,
        'spectra-blocks/'   => Spectra_Blocks_Abilities::class,
        'gravityforms/'     => Gravityforms_Abilities::class,
        'bricks/'           => Bricks_Abilities::class,
        'oxygen/'           => Oxygen_Abilities::class,
        'wpcode/'           => Wpcode_Abilities::class,
        'suredonation/'     => Suredonation_Abilities::class,
        'surerank/'         => Surerank_Abilities::class,
        'siteseo-posts/'    => Siteseo_Abilities::class,
        'siteseo-settings/' => Siteseo_Abilities::class,
        'siteseo-audit/'    => Siteseo_Abilities::class,
        'siteseo-sitemap/'  => Siteseo_Abilities::class,
        'mailpoet/'         => Mailpoet_Abilities::class,
        'fluent-crm/'       => Fluentcrm_Abilities::class,
        'acpt/'             => Acpt_Abilities::class,
        'wp-recipe-maker/'  => Wprm_Abilities::class,
    );

    const NEEDS = array(
        'learnpress'     => array( 'class', 'LearnPress\\MCP\\Abilities' ),
        'elementor'      => array( 'class', 'Elementor\\Modules\\Mcp\\Module' ),
        'breakdance'     => array( 'breakdance', 'BREAKDANCE_MODE' ),
        'latepoint_file' => array( 'constant', 'LATEPOINT_ABSPATH' ),
        'latepoint'      => array( 'class', 'LatePointAbilities' ),
        'fluentform'     => array( 'class', 'FluentForm\\App\\Modules\\MCP\\MCPInit' ),
        'formidable'     => array( 'class', 'FrmAbilitiesFormsController' ),
        'sureforms'      => array( 'class', 'SRFM\\Inc\\Abilities\\Abilities_Registrar' ),
        'spectra_blocks' => array( 'class', 'SpectraBlocks\\AbilitiesManager' ),
        'gravityforms'   => array( 'class', 'Gravity_Forms\\Gravity_Forms\\Abilities\\GF_Abilities_Service_Provider' ),
        'bricks'         => array( 'class', 'Bricks\\Abilities\\Manager' ),
        'oxygen'         => array( 'oxygen', 'BREAKDANCE_MODE' ),
        'wpcode'         => array( 'class', 'WPCode_Abilities_API' ),
        'suredonation'   => array( 'class', 'SureDonation\\Inc\\Abilities\\Runtime' ),
        'surerank'       => array( 'class', 'SureRank\\Inc\\Abilities\\Abilities_Registrar' ),
        'siteseo'        => array( 'class', 'SiteSEO\\AbilitiesRegister' ),
        'mailpoet'       => array( 'class', 'MailPoet\\Abilities\\CreateNewsletterDraftAbility' ),
        'fluentcrm'      => array( 'class', 'FluentCrm\\App\\Modules\\MCP\\MCPInit' ),
        'acpt'           => array( 'class', 'ACPT\\Integrations\\AbilitiesAPI\\ACPT_AbilitiesAPI' ),
    );

    const TICKS_SETTLED_OPTION = 'easy_mcp_ai_vendor_ability_ticks_settled';

    const TICKS_SETTLED_VERSION = 17;

    const SETTLED_IN = 1;

    const ALWAYS_REGISTERED = array();

    private static $ours = false;

    private static $failed = array();

    public static function serve( bool $ours = true ): void {
        self::$ours = $ours;
        \remove_filter( 'wp_register_ability_args', array( self::class, 'readable_schemas' ), PHP_INT_MAX );
        if ( $ours ) {
            \add_filter( 'wp_register_ability_args', array( self::class, 'readable_schemas' ), PHP_INT_MAX );
        }
    }

    public static function readable_schemas( $args ) {
        foreach ( array( 'input_schema', 'output_schema' ) as $key ) {
            if ( is_array( $args ) && isset( $args[ $key ] ) ) {
                $args[ $key ] = self::readable_schema( $args[ $key ] );
            }
        }
        return $args;
    }

    public static function readable_schema( $schema ) {
        return is_array( $schema ) && self::holds_object( $schema ) ? \Easy_MCP_AI\Tools\Ability_Schema::as_arrays( $schema ) : $schema;
    }

    private static function holds_object( array $value ): bool {
        foreach ( $value as $part ) {
            if ( $part instanceof \stdClass || ( is_array( $part ) && self::holds_object( $part ) ) ) {
                return true;
            }
        }
        return false;
    }

    public static function may_register( string $registration ): bool {
        if ( ! self::$ours ) {
            return false;
        }
        list( $kind, $symbol ) = self::NEEDS[ $registration ] ?? array( '', '' );
        switch ( $kind ) {
            case 'class':
                return class_exists( $symbol );
            case 'constant':
                return defined( $symbol );
            case 'breakdance':
            case 'oxygen':
                return defined( $symbol ) && $kind === constant( $symbol );
        }
        return true;
    }

    public static function serve_background_tick(): bool {
        if ( self::$ours ) {
            return true;
        }
        if ( \did_action( 'wp_abilities_api_categories_init' ) || \did_action( 'wp_abilities_api_init' ) ) {
            return false;
        }
        self::serve();
        return true;
    }

    public static function plugin_loaded(): bool {
        return true;
    }

    public static function served(): bool {
        return self::$ours;
    }

    public static function is_our_rest_route( string $route ): bool {
        return 1 === preg_match( '#^/?easy-mcp-ai(-admin|-profile)?/v1(/|$)#i', $route );
    }

    public static function vendors(): array {
        return array_map(
            static function ( string $class ): string {
                return $class::VENDOR;
            },
            self::CLASSES
        );
    }

    public static function vendor_of( string $prefix ): ?string {
        $class = self::PREFIXES[ $prefix . '/' ] ?? null;
        return null === $class ? null : $class::VENDOR;
    }

    public static function capability_of( string $slug ): ?string {
        $class = self::class_of( $slug );
        $cap   = null === $class ? '' : $class::capability_for( $slug );
        return '' !== $cap ? $cap : null;
    }

    public static function capability_for( string $slug ): string {
        return static::CAPABILITY;
    }

    public static function registered_by_plugin( string $slug ): bool {
        $class = self::class_of( $slug );
        return null !== $class && $class::always_registered( $slug );
    }

    public static function settle_ticks(): void {
        $done = self::settled_pass();
        if ( $done >= self::TICKS_SETTLED_VERSION ) {
            return;
        }
        $enabled = \get_option( 'easy_mcp_ai_enabled_abilities', array() );
        if ( is_array( $enabled ) && count( self::untick( $enabled, $done ) ) !== count( $enabled ) ) {
            \Easy_MCP_AI\Tools\Tool_Policy::locked( static function () {
                \Easy_MCP_AI\Config::read_uncached( self::TICKS_SETTLED_OPTION );
                $done = self::settled_pass();
                if ( $done >= self::TICKS_SETTLED_VERSION ) {
                    return;
                }
                $current = \Easy_MCP_AI\Config::read_uncached( 'easy_mcp_ai_enabled_abilities' );
                $keep    = is_array( $current ) ? self::untick( $current, $done ) : array();
                if ( is_array( $current ) && count( $keep ) !== count( $current ) ) {
                    \update_option( 'easy_mcp_ai_enabled_abilities', $keep );
                    if ( \Easy_MCP_AI\Config::read_uncached( 'easy_mcp_ai_enabled_abilities' ) !== $keep ) {
                        return;
                    }
                }
                \update_option( self::TICKS_SETTLED_OPTION, self::TICKS_SETTLED_VERSION );
            } );
            return;
        }
        \update_option( self::TICKS_SETTLED_OPTION, self::TICKS_SETTLED_VERSION );
    }

    public static function settled(): bool {
        return self::settled_pass() >= static::SETTLED_IN;
    }

    public static function settled_pass(): int {
        $stored = \get_option( self::TICKS_SETTLED_OPTION );
        if ( is_int( $stored ) ) {
            return max( 0, $stored );
        }
        return is_string( $stored ) && ctype_digit( $stored ) ? (int) $stored : 0;
    }

    private static function untick( array $enabled, int $done ): array {
        $keep = array();
        foreach ( $enabled as $slug ) {
            $class = is_string( $slug ) ? self::class_of( $slug ) : null;
            if ( null === $class || $class::SETTLED_IN <= $done || $class::ran_before_switches_dropped( $slug ) ) {
                $keep[] = $slug;
            }
        }
        return $keep;
    }

    abstract protected static function ran_before_switches_dropped( string $slug ): bool;

    private static function class_of( string $slug ): ?string {
        $slash = strpos( $slug, '/' );
        return false === $slash ? null : self::PREFIXES[ substr( $slug, 0, $slash + 1 ) ] ?? null;
    }

    public static function reset(): void {
        self::$ours = false;
        self::$failed = array();
    }

    protected static function active(): bool {
        return self::$ours && ! isset( self::$failed[ static::class ] );
    }

    public static function own_abilities_registered(): bool {
        return static::any_registered();
    }

    public static function always_registered( string $slug ): bool {
        return in_array( $slug, static::ALWAYS_REGISTERED, true );
    }

    public static function namespaces(): array {
        return array( static::PREFIX );
    }

    protected static function any_registered(): bool {
        foreach ( (array) wp_get_abilities() as $ability ) {
            $name = is_object( $ability ) && method_exists( $ability, 'get_name' ) ? (string) $ability->get_name() : '';
            if ( 0 === strpos( $name, static::PREFIX ) && static::from_own_registration( $ability ) ) {
                return true;
            }
        }
        return false;
    }

    protected static function from_own_registration( object $ability ): bool {
        unset( $ability );
        return true;
    }

    protected static function not_public( array $args ): array {
        $meta          = isset( $args['meta'] ) && is_array( $args['meta'] ) ? $args['meta'] : array();
        $mcp           = isset( $meta['mcp'] ) && is_array( $meta['mcp'] ) ? $meta['mcp'] : array();
        $mcp['public'] = false;
        $meta['mcp']   = $mcp;
        $args['meta']  = $meta;
        return $args;
    }

    protected static function run( callable $registration, string $what ): void {
        try {
            $registration();
        } catch ( \Throwable $e ) {
            self::$failed[ static::class ] = true;
            error_log( sprintf( 'Easy MCP AI: %s %s failed, %s abilities not registered: %s', static::VENDOR, $what, static::VENDOR, $e->getMessage() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional: a vendor change must be visible
        }
    }

    protected static function has_method( string $class, string $method, bool $static ): bool {
        if ( ! class_exists( $class ) || ! method_exists( $class, $method ) ) {
            return false;
        }
        $reflection = new \ReflectionMethod( $class, $method );
        return $reflection->isPublic() && $static === $reflection->isStatic() && 0 === $reflection->getNumberOfRequiredParameters();
    }
}
