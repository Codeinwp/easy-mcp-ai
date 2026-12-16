<?php

namespace Easy_MCP_AI\Tools\Widgets;

use Easy_MCP_AI\Option_Lock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Widget_Layout_Lock {

    const NAME = 'easy_mcp_ai_widgets_lock';

    const TTL = 30;

    const WAIT = 10;

    private static $held = null;

    public static function is_layout_option( string $option ): bool {
        $name = strtolower( trim( $option ) );
        return 'sidebars_widgets' === $name || 0 === strpos( $name, 'widget_' );
    }

    public static function holding(): bool {
        return null !== self::$held;
    }

    public static function hold( string $holder, callable $writes ) {
        self::$held = array(
            'holder' => $holder,
            'token'  => Option_Lock::acquire_waiting( self::NAME, self::TTL, self::WAIT, $holder ),
            'lost'   => null,
            'taken'  => false,
        );
        $guard = static function ( $value, $option, $old_value ) {
            if ( ! self::is_layout_option( (string) $option ) ) {
                return $value;
            }
            if ( null === self::$held['lost'] && ! self::renew() ) {
                self::$held['lost'] = self::lost( 'its writes from then on were not saved' );
            }
            return null === self::$held['lost'] ? $value : $old_value;
        };
        \add_filter( 'pre_update_option', $guard, PHP_INT_MAX, 3 );
        try {
            self::forget_cached();
            self::register_stored_widgets();
            try {
                $result = $writes();
            } catch ( \Throwable $e ) {
                if ( null !== self::$held['lost'] && ! self::$held['taken'] ) {
                    throw new \RuntimeException( self::$held['lost'], 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                throw $e;
            }
            if ( null !== self::$held['lost'] && ! self::$held['taken'] ) {
                throw new \RuntimeException( self::$held['lost'] ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return $result;
        } finally {
            \remove_filter( 'pre_update_option', $guard, PHP_INT_MAX );
            Option_Lock::release( self::NAME, self::$held['token'] );
            self::$held = null;
        }
    }

    public static function is_lost(): bool {
        if ( null === self::$held ) {
            throw new \LogicException( 'Widget_Layout_Lock::is_lost() runs only inside hold().' );
        }
        return null !== self::$held['lost'];
    }

    public static function take_loss(): ?string {
        if ( null === self::$held ) {
            throw new \LogicException( 'Widget_Layout_Lock::take_loss() runs only inside hold().' );
        }
        if ( null === self::$held['lost'] ) {
            return null;
        }
        self::$held['taken'] = true;
        return self::$held['lost'];
    }

    public static function keep(): void {
        if ( ! self::renew() ) {
            throw new \RuntimeException( self::lost( 'it stopped' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function renew(): bool {
        if ( null === self::$held ) {
            throw new \LogicException( 'Widget_Layout_Lock::renew() runs only inside hold().' );
        }
        $renewed = Option_Lock::renew( self::NAME, self::$held['token'] );
        if ( '' === $renewed ) {
            return false;
        }
        self::$held['token'] = $renewed;
        return true;
    }

    private static function lost( string $outcome ): string {
        if ( null === self::$held ) {
            throw new \LogicException( 'Widget_Layout_Lock::lost() runs only inside hold().' );
        }
        return Option_Lock::lost_cause( self::$held['holder'], self::TTL ) . ', so ' . $outcome . '. Earlier writes stay; read the widgets again.';
    }

    private static function forget_cached(): void {
        global $_wp_sidebars_widgets;
        wp_cache_delete( 'alloptions', 'options' );
        wp_cache_delete( 'notoptions', 'options' );
        wp_cache_delete( 'sidebars_widgets', 'options' );
        $_wp_sidebars_widgets = null;
        wp_get_sidebars_widgets();
    }

    private static function register_stored_widgets(): void {
        global $wp_widget_factory, $wp_registered_widgets, $wp_registered_widget_controls;
        $objects = is_object( $wp_widget_factory ) && isset( $wp_widget_factory->widgets ) && is_array( $wp_widget_factory->widgets ) ? $wp_widget_factory->widgets : array();
        foreach ( $objects as $object ) {
            if ( ! $object instanceof \WP_Widget ) {
                continue;
            }
            wp_cache_delete( $object->option_name, 'options' );
            $settings = $object->get_settings();
            if ( $settings instanceof \ArrayObject || $settings instanceof \ArrayIterator ) {
                $settings = $settings->getArrayCopy();
            }
            $stored = array_filter( is_array( $settings ) ? array_keys( $settings ) : array(), 'is_numeric' );
            $number = $object->number;
            $id     = $object->id;
            foreach ( $stored as $n ) {
                if ( ! isset( $wp_registered_widgets[ $object->id_base . '-' . $n ] ) ) {
                    $object->_set( $n );
                    $object->_register_one( $n );
                }
            }
            foreach ( array_keys( (array) $wp_registered_widgets ) as $registered ) {
                $parsed = wp_parse_widget_id( (string) $registered );
                if ( $parsed['id_base'] === $object->id_base && isset( $parsed['number'] ) && $parsed['number'] >= 2 && ! in_array( $parsed['number'], $stored, false ) ) {
                    unset( $wp_registered_widgets[ $registered ], $wp_registered_widget_controls[ $registered ] );
                }
            }
            $object->number = $number;
            $object->id     = $id;
        }
    }
}
