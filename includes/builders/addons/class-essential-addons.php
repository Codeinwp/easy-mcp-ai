<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Essential_Addons {

    const ID = 'essential-addons';

    const LABEL = 'Essential Addons for Elementor';

    const OPTION = 'eael_save_settings';

    const ELEMENTOR_DISABLED = 'elementor_disabled_elements';

    const ALWAYS_ON = array( 'embedpress', 'career-page', 'better-payment' );

    const LOCK = 'easy_mcp_ai_essential_addons_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;
    const WIDGET_PREFIX = 'eael-';

    const BOOTSTRAP = '\\Essential_Addons_Elementor\\Classes\\Bootstrap';

    const ELEMENTS_MANAGER = '\\Essential_Addons_Elementor\\Classes\\Elements_Manager';

    const THEME_BUILDER = '\\Essential_Addons_Elementor\\Theme_Builder\\Theme_Builder';

    const TEMPLATE = '\\Essential_Addons_Elementor\\Theme_Builder\\Models\\Template';

    const TEMPLATE_TYPE = 'ea_theme_builder';

    const TEMPLATE_STATUSES = array( 'publish', 'future', 'draft', 'pending', 'private' );

    const TEMPLATE_LIMIT = 200;

    public static function is_active(): bool {
        return ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present()
            && class_exists( self::BOOTSTRAP )
            && isset( $GLOBALS['eael_config']['elements'], $GLOBALS['eael_config']['extensions'] )
            && is_array( $GLOBALS['eael_config']['elements'] )
            && is_array( $GLOBALS['eael_config']['extensions'] );
    }

    public static function version(): string {
        return defined( 'EAEL_PLUGIN_VERSION' ) ? (string) EAEL_PLUGIN_VERSION : '';
    }

    public static function keys(): array {
        $keys = array();
        foreach ( (array) apply_filters( 'eael/registered_elements', $GLOBALS['eael_config']['elements'] ) as $key => $unused ) {
            $keys[ (string) $key ] = 'widget';
        }
        foreach ( (array) apply_filters( 'eael/registered_extensions', $GLOBALS['eael_config']['extensions'] ) as $key => $unused ) {
            if ( ! isset( $keys[ (string) $key ] ) ) {
                $keys[ (string) $key ] = 'extension';
            }
        }
        return $keys;
    }

    public static function is_on( string $key ): bool {
        $bootstrap = call_user_func( array( self::BOOTSTRAP, 'instance' ) );
        return (bool) $bootstrap->get_settings( $key );
    }

    public static function widget_name( string $key ): string {
        $mapped = self::WIDGET_PREFIX . $key;
        $names  = is_callable( array( self::ELEMENTS_MANAGER, 'replace_widget_name' ) ) ? (array) call_user_func( array( self::ELEMENTS_MANAGER, 'replace_widget_name' ) ) : array();
        $name   = array_search( $mapped, $names, true );
        return is_string( $name ) ? $name : $mapped;
    }

    public static function modules(): array {
        return Elementor_Addon_Packs::modules_of( self::class );
    }

    public static function always_on(): array {
        return self::ALWAYS_ON;
    }

    public static function locked(): array {
        return array();
    }

    public static function elementor_out_of_step( string $key, bool $on ): bool {
        return $on && 'widget' === ( self::keys()[ $key ] ?? null ) && in_array( self::widget_name( $key ), Elementor_Addon_Packs::elementor_disabled(), true );
    }

    public static function under_lock( callable $run ) {
        return Addon_Lock::run(
            self::LOCK,
            self::LOCK_TTL,
            self::LOCK_WAIT,
            static function () use ( $run ) {
                self::forget_cached();
                return $run();
            }
        );
    }

    public static function write( array $changes ): void {
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'nothing was changed' );
        self::forget_cached();
        $elements = array();
        foreach ( self::keys() as $key => $unused ) {
            $elements[ $key ] = in_array( $key, self::ALWAYS_ON, true ) || ( array_key_exists( $key, $changes ) ? $changes[ $key ] : self::is_on( $key ) );
        }
        $names       = is_callable( array( self::ELEMENTS_MANAGER, 'replace_widget_name' ) ) ? (array) call_user_func( array( self::ELEMENTS_MANAGER, 'replace_widget_name' ) ) : array();
        $new_disable = array();
        foreach ( Elementor_Addon_Packs::elementor_disabled() as $widget ) {
            $key = substr( (string) ( $names[ $widget ] ?? $widget ), strlen( self::WIDGET_PREFIX ) );
            if ( true === ( $elements[ $key ] ?? null ) ) {
                continue;
            }
            $new_disable[] = $widget;
        }
        update_option( self::OPTION, $elements );
        update_option( self::ELEMENTOR_DISABLED, $new_disable );
        if ( defined( 'EAEL_ASSET_PATH' ) ) {
            $bootstrap = call_user_func( array( self::BOOTSTRAP, 'instance' ) );
            $bootstrap->empty_dir( EAEL_ASSET_PATH );
        }
        $kept = array_values( array_diff( Elementor_Addon_Packs::elementor_disabled(), $new_disable ) );
        if ( array() !== $kept && self::keeps( $changes ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%s saved its switches, but Elementor did not keep its Element Manager list as this save wrote it, so %s %s still switched off in Elementor\'s Element Manager.', self::LABEL, implode( ', ', $kept ), 1 === count( $kept ) ? 'is' : 'are' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function templates_refusal(): ?string {
        if ( ! class_exists( self::THEME_BUILDER ) || ! class_exists( self::TEMPLATE ) || ! call_user_func( array( self::THEME_BUILDER, 'is_enabled' ) ) ) {
            return 'Essential Addons\' Theme Builder is not running on this site.';
        }
        $capability = (string) call_user_func( array( self::THEME_BUILDER, 'capability' ) );
        if ( ! current_user_can( $capability ) ) {
            return sprintf( 'Essential Addons lets only accounts with the %s capability manage its Theme Builder.', $capability );
        }
        return null;
    }

    public static function templates(): array {
        $ids       = get_posts(
            array(
                'post_type'        => self::TEMPLATE_TYPE,
                'post_status'      => self::TEMPLATE_STATUSES,
                'posts_per_page'   => self::TEMPLATE_LIMIT,
                'orderby'          => array(
                    'date' => 'DESC',
                    'ID'   => 'DESC',
                ),
                'fields'           => 'ids',
                'suppress_filters' => true,
            )
        );
        $templates = array();
        foreach ( $ids as $id ) {
            $template = call_user_func( array( self::TEMPLATE, 'get' ), (int) $id );
            if ( is_object( $template ) ) {
                $templates[] = $template->to_array();
            }
        }
        return $templates;
    }

    private static function keeps( array $changes ): bool {
        foreach ( $changes as $key => $on ) {
            if ( self::is_on( $key ) !== $on ) {
                return false;
            }
        }
        return true;
    }

    private static function forget_cached(): void {
        Stored_Option::forget( array( self::OPTION, self::ELEMENTOR_DISABLED ) );
    }
}
