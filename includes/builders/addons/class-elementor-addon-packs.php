<?php

namespace Easy_MCP_AI\Builders\Addons;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Addon_Packs {

    const PACKS = array(
        Essential_Addons::ID   => Essential_Addons::class,
        Elementskit::ID        => Elementskit::class,
        Premium_Addons::ID     => Premium_Addons::class,
        Happy_Addons::ID       => Happy_Addons::class,
        Xpro_Addons::ID        => Xpro_Addons::class,
        Piotnet_Addons::ID     => Piotnet_Addons::class,
        Element_Pack::ID       => Element_Pack::class,
        Powerpack::ID          => Powerpack::class,
        Ht_Mega::ID            => Ht_Mega::class,
        Qi_Addons::ID          => Qi_Addons::class,
        Unlimited_Elements::ID => Unlimited_Elements::class,
    );

    public static function active(): array {
        $active = array();
        foreach ( self::PACKS as $id => $class ) {
            if ( $class::is_active() ) {
                $active[ $id ] = $class;
            }
        }
        return $active;
    }

    public static function asked( string $pack ): array {
        if ( '' === $pack ) {
            $active = self::active();
            if ( array() === $active ) {
                throw new \RuntimeException( sprintf( 'None of the Elementor add-on packs these tools support is active on this site (%s).', self::labels() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return $active;
        }
        if ( ! isset( self::PACKS[ $pack ] ) ) {
            throw new \InvalidArgumentException( sprintf( '`pack` must be one of %s, not "%s".', implode( ', ', array_keys( self::PACKS ) ), $pack ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $class = self::PACKS[ $pack ];
        if ( ! $class::is_active() ) {
            throw new \RuntimeException( sprintf( '%s is not active on this site, with Elementor.', $class::LABEL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array( $pack => $class );
    }

    public static function elementor_disabled(): array {
        $stored = get_option( 'elementor_disabled_elements', array() );
        return is_array( $stored ) ? array_values( array_map( 'strval', $stored ) ) : array();
    }

    public static function modules_of( string $class ): array {
        $disabled = self::elementor_disabled();
        $locked   = $class::locked();
        $modules  = array();
        foreach ( $class::keys() as $key => $kind ) {
            $module = array(
                'key'     => $key,
                'kind'    => $kind,
                'enabled' => $class::is_on( $key ),
            );
            if ( 'widget' === $kind ) {
                $module['widget'] = $class::widget_name( $key );
                if ( in_array( $module['widget'], $disabled, true ) ) {
                    $module['elementor_disabled'] = true;
                }
            }
            if ( isset( $locked[ $key ] ) ) {
                $module['locked'] = $locked[ $key ];
            }
            $modules[] = $module;
        }
        return $modules;
    }

    public static function labels(): string {
        $names = array();
        foreach ( self::PACKS as $class ) {
            $names[] = $class::LABEL;
        }
        return implode( ', ', $names );
    }
}
