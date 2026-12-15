<?php
namespace Easy_MCP_AI\Tools\Appearance;

use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Customizer_Side_Changes {

    const MAX_LINES = 10;

    const UNLISTED_OPTIONS = array( 'fresh_site' );

    const UNLISTED_MODS = array( 'custom_css_post_id' );

    const TRANSIENT_PREFIXES = array( '_transient_', '_site_transient_' );

    const WRITE_ACTIONS = array( 'add_option', 'update_option', 'delete_option' );

    private $mods_option;

    private $mods_before;

    private $options_before = array();

    private $listener;

    public static function watch(): self {
        $watch              = new self();
        $watch->mods_option = 'theme_mods_' . get_option( 'stylesheet' );
        $watch->mods_before = self::read( array( Delete_Outcome::class, 'stored_theme_mods' ) );
        $watch->listener    = static function ( $option ) use ( $watch ): void {
            $watch->first_write( (string) $option );
        };
        foreach ( self::WRITE_ACTIONS as $action ) {
            add_action( $action, $watch->listener, PHP_INT_MIN, 1 );
        }
        return $watch;
    }

    public function stop(): void {
        if ( null === $this->listener ) {
            return;
        }
        foreach ( self::WRITE_ACTIONS as $action ) {
            remove_action( $action, $this->listener, PHP_INT_MIN );
        }
        $this->listener = null;
    }

    private function first_write( string $option ): void {
        if ( array_key_exists( $option, $this->options_before ) || $option === $this->mods_option ) {
            return;
        }
        $this->options_before[ $option ] = self::read( array( Delete_Outcome::class, 'stored_option' ), $option );
    }

    public function add_to( array $result, array $own_mods = array(), array $own_options = array() ): array {
        $lines = $this->lines( $own_mods, $own_options );
        if ( array() !== $lines ) {
            $result['also_changed'] = $lines;
        }
        return $result;
    }

    public function lines( array $own_mods = array(), array $own_options = array() ): array {
        $this->stop();
        $lines = array();
        foreach ( $this->options_before as $option => $before ) {
            if ( in_array( $option, $own_options, true ) || in_array( $option, self::UNLISTED_OPTIONS, true ) || self::is_transient( $option ) ) {
                continue;
            }
            $after  = self::read( array( Delete_Outcome::class, 'stored_option' ), $option );
            $action = null === $before || null === $after ? null : self::action( $before, $after );
            if ( null !== $action ) {
                $lines[] = sprintf( 'option %s: %s', $option, $action );
            }
        }
        foreach ( $this->changed_mods( array_merge( $own_mods, self::UNLISTED_MODS ) ) as $mod => $action ) {
            $lines[] = sprintf( 'theme mod %s: %s', $mod, $action );
        }
        if ( count( $lines ) > self::MAX_LINES ) {
            $more    = count( $lines ) - self::MAX_LINES;
            $lines   = array_slice( $lines, 0, self::MAX_LINES );
            $lines[] = sprintf( 'and %d more', $more );
        }
        return $lines;
    }

    private function changed_mods( array $skip ): array {
        if ( null === $this->mods_before || 'theme_mods_' . get_option( 'stylesheet' ) !== $this->mods_option ) {
            return array();
        }
        $after = self::read( array( Delete_Outcome::class, 'stored_theme_mods' ) );
        if ( null === $after ) {
            return array();
        }
        $changed = array();
        foreach ( array_keys( $this->mods_before + $after ) as $mod ) {
            $mod = (string) $mod;
            if ( in_array( $mod, $skip, true ) ) {
                continue;
            }
            $action = self::action(
                array( array_key_exists( $mod, $this->mods_before ), $this->mods_before[ $mod ] ?? null ),
                array( array_key_exists( $mod, $after ), $after[ $mod ] ?? null )
            );
            if ( null !== $action ) {
                $changed[ $mod ] = $action;
            }
        }
        return $changed;
    }

    private static function action( array $before, array $after ): ?string {
        if ( ! $before[0] ) {
            return $after[0] ? 'added' : null;
        }
        if ( ! $after[0] ) {
            return 'removed';
        }
        return serialize( $before[1] ) === serialize( $after[1] ) ? null : 'changed';
    }

    private static function read( callable $reader, ...$args ) {
        try {
            return $reader( ...$args );
        } catch ( \Throwable $e ) {
            return null;
        }
    }

    private static function is_transient( string $option ): bool {
        foreach ( self::TRANSIENT_PREFIXES as $prefix ) {
            if ( 0 === strpos( $option, $prefix ) ) {
                return true;
            }
        }
        return false;
    }
}
