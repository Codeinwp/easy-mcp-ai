<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Unlimited_Elements {

    const ID = 'unlimited-elements';

    const LABEL = 'Unlimited Elements for Elementor';

    const TYPE_WIDGET     = 'elementor';
    const TYPE_BACKGROUND = 'bg_addon';

    const WIDGET_PREFIX = 'ucaddon_';

    const LOCK = 'easy_mcp_ai_unlimited_elements_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const GENERAL_SWITCHES = array(
        'el_enable'          => 'it switches every Unlimited Elements widget at once and is stored beside its API keys, so it is left to Unlimited Elements\' own General Settings screen',
        'enable_backgrounds' => 'it switches every Unlimited Elements background widget at once and is stored beside its API keys, so it is left to Unlimited Elements\' own General Settings screen',
    );

    const GLOBALS     = 'GlobalsUC';
    const ADDONS      = 'UniteCreatorAddons';
    const SETTINGS    = 'HelperProviderCoreUC_EL';
    const PERMISSIONS = 'HelperProviderUC';
    const FUNCTIONS   = 'UniteFunctionsUC';

    private static $rows = null;

    public static function is_active(): bool {
        return ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present()
            && defined( 'UNLIMITED_ELEMENTS_VERSION' )
            && '' !== self::table()
            && method_exists( self::ADDONS, 'activateAddonsFromData' )
            && null !== self::general_settings();
    }

    public static function version(): string {
        return defined( 'UNLIMITED_ELEMENTS_VERSION' ) ? (string) UNLIMITED_ELEMENTS_VERSION : '';
    }

    public static function keys(): array {
        $keys = array();
        foreach ( self::rows() as $name => $row ) {
            $keys[ $name ] = self::TYPE_WIDGET === $row['type'] ? 'widget' : 'extension';
        }
        foreach ( array_keys( self::GENERAL_SWITCHES ) as $switch ) {
            $keys[ $switch ] = 'extension';
        }
        return $keys;
    }

    public static function is_on( string $key ): bool {
        if ( isset( self::GENERAL_SWITCHES[ $key ] ) ) {
            return self::reads_on( ( self::general_settings() ?? array() )[ $key ] ?? null );
        }
        return true === ( self::rows()[ $key ]['active'] ?? false );
    }

    public static function widget_name( string $key ): string {
        return self::WIDGET_PREFIX . ( self::rows()[ $key ]['alias'] ?? $key );
    }

    public static function modules(): array {
        return Elementor_Addon_Packs::modules_of( self::class );
    }

    public static function always_on(): array {
        return array();
    }

    public static function locked(): array {
        return self::GENERAL_SWITCHES;
    }

    public static function elementor_out_of_step( string $key, bool $on ): bool {
        return false;
    }

    public static function under_lock( callable $run ) {
        return Addon_Lock::run(
            self::LOCK,
            self::LOCK_TTL,
            self::LOCK_WAIT,
            static function () use ( $run ) {
                self::$rows = null;
                return $run();
            }
        );
    }

    public static function write( array $changes ): void {
        if ( ! self::may_operate() ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%s lets this account switch none of its widgets (its own permission setting), so nothing was changed.', self::LABEL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $rows  = self::rows();
        $class = self::ADDONS;
        $saved = false;
        try {
            foreach ( array( true, false ) as $on ) {
                $ids = array();
                foreach ( $changes as $key => $wanted ) {
                    if ( $wanted === $on ) {
                        $ids[] = $rows[ $key ]['id'];
                    }
                }
                if ( array() === $ids ) {
                    continue;
                }
                Addon_Lock::keep( self::LOCK, self::LOCK_TTL, $saved ? 'the widgets it switches off were not saved. The widgets it switches on were already saved' : 'nothing was saved' );
                ( new $class() )->activateAddonsFromData(
                    array(
                        'addons_ids' => $ids,
                        'is_active'  => $on ? 'true' : 'false',
                    )
                );
                $saved = true;
            }
        } catch ( Detailed_Runtime_Error $e ) {
            throw $e;
        } catch ( \Throwable $e ) {
            throw Detailed_Runtime_Error::fitted( $saved ? sprintf( '%s saved the widgets this call switches on, but not those it switches off: its database update failed. Read them again before calling again.', self::LABEL ) : sprintf( '%s did not save its widgets\' switches: its database update failed. Read them again before calling again.', self::LABEL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        } finally {
            self::$rows = null;
        }
    }

    public static function templates_refusal(): ?string {
        return 'Unlimited Elements keeps no templates of its own: its template library adds them to Elementor\'s own templates.';
    }

    public static function templates(): array {
        return array();
    }

    private static function table(): string {
        $globals = self::GLOBALS;
        return class_exists( $globals ) && isset( $globals::$table_addons ) && is_string( $globals::$table_addons ) ? $globals::$table_addons : '';
    }

    private static function general_settings(): ?array {
        if ( ! is_callable( array( self::SETTINGS, 'getGeneralSettingsValues' ) ) ) {
            return null;
        }
        try {
            $values = call_user_func( array( self::SETTINGS, 'getGeneralSettingsValues' ) );
        } catch ( \Throwable $e ) {
            return null;
        }
        return is_array( $values ) ? $values : null;
    }

    private static function reads_on( $value ): bool {
        return is_callable( array( self::FUNCTIONS, 'strToBool' ) ) && true === (bool) call_user_func( array( self::FUNCTIONS, 'strToBool' ), $value );
    }

    private static function may_operate(): bool {
        if ( ! is_callable( array( self::PERMISSIONS, 'isUserHasOperationsPermissions' ) ) ) {
            return false;
        }
        try {
            return true === (bool) call_user_func( array( self::PERMISSIONS, 'isUserHasOperationsPermissions' ) );
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    private static function rows(): array {
        global $wpdb;
        if ( null !== self::$rows ) {
            return self::$rows;
        }
        $table = self::table();
        $read  = new \Easy_MCP_AI\Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Unlimited Elements' own table, named by it; read as it reads it on every request, never cached.
        $found = $wpdb->get_results( $wpdb->prepare( "SELECT id, name, alias, addontype, is_active FROM {$table} WHERE addontype IN (%s, %s) ORDER BY addontype = %s DESC, id ASC", array( self::TYPE_WIDGET, self::TYPE_BACKGROUND, self::TYPE_WIDGET ) ), ARRAY_A );
        if ( $read->failed() || ! is_array( $found ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'The database did not answer which widgets %s has installed. Call again.', self::LABEL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $rows = array();
        foreach ( $found as $row ) {
            $name = (string) ( $row['name'] ?? '' );
            if ( '' === $name ) {
                continue;
            }
            $rows[ $name ] = array(
                'id'     => (int) $row['id'],
                'alias'  => (string) ( $row['alias'] ?? '' ),
                'type'   => (string) $row['addontype'],
                'active' => 1 === (int) $row['is_active'],
            );
        }
        self::$rows = $rows;
        return $rows;
    }
}
