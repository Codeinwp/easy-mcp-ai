<?php

namespace Easy_MCP_AI\Tools\Slider_Revolution;

use Easy_MCP_AI\Builders\Layout_Adapter;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Slider_Revolution_Store {

    const NOTHING_CHANGED = 'Nothing was changed.';

    const LOADED = 'Loading it may have let Slider Revolution save its settings.';

    const CLASSES = array(
        'ThemePunch\\SR\\Core\\Registry',
        'ThemePunch\\SR\\Core\\Functions',
        'ThemePunch\\SR\\Core\\BuilderApi',
        'ThemePunch\\SR\\Core\\Slider',
        'ThemePunch\\SR\\Core\\Slide',
        'ThemePunch\\SR\\Core\\Api',
        'ThemePunch\\SR\\Core\\Cache',
    );

    const TESTED_VERSIONS = array( '7.2.20' );

    const LAYERS_VERSION = '7.0.0';

    const CODE_ACTION = 'callback';

    const NOT_MODULES = array( 'folder', 'trash' );

    public static function unavailable(): ?string {
        if ( ! defined( 'RS_REVISION' ) ) {
            return 'Slider Revolution is not active on this site. ' . self::NOTHING_CHANGED;
        }
        foreach ( self::CLASSES as $class ) {
            if ( ! class_exists( $class ) ) {
                return sprintf( 'Slider Revolution %s does not have %s, which these tools call, so its modules cannot be reached here. %s', self::version(), $class, self::NOTHING_CHANGED );
            }
        }
        if ( true === ( $GLOBALS['SR_GLOBALS']['v6'] ?? false ) ) {
            return 'Slider Revolution is still moving this site\'s modules from version 6 to version 7. Finish that in Slider Revolution first. ' . self::NOTHING_CHANGED;
        }
        return null;
    }

    public static function version(): string {
        return defined( 'RS_REVISION' ) ? (string) constant( 'RS_REVISION' ) : '';
    }

    public static function writes_here(): bool {
        return Layout_Adapter::writes_on( self::version(), self::TESTED_VERSIONS, array() );
    }

    public static function capability(): string {
        if ( null !== self::unavailable() ) {
            return 'manage_options';
        }
        if ( ! apply_filters( 'revslider_restrict_role', true ) ) {
            return 'read';
        }
        $role = self::functions()->get_user_role();
        return is_string( $role ) && '' !== $role ? $role : 'manage_options';
    }

    public static function require_access(): void {
        $missing = self::unavailable();
        if ( null !== $missing ) {
            throw new \RuntimeException( $missing ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $capability = self::capability();
        if ( ! current_user_can( $capability ) ) {
            throw new \RuntimeException( sprintf( 'Slider Revolution lets only accounts with the %s capability edit its modules (its Global Settings > Permission), and this account does not have it. %s', $capability, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function modules(): array {
        $rows    = \ThemePunch\SR\Core\BuilderApi::modules(
            array(
                'include' => array( 'slides' ),
                'orderby' => 'id',
            )
        );
        $modules = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            if ( ! is_array( $row ) || ! isset( $row['id'] ) ) {
                continue;
            }
            $modules[] = array(
                'id'      => (int) $row['id'],
                'alias'   => (string) ( $row['alias'] ?? '' ),
                'title'   => (string) ( $row['title'] ?? '' ),
                'type'    => (string) ( $row['type'] ?? '' ),
                'premium' => ! empty( $row['premium'] ),
                'slides'  => (int) ( $row['slides'] ?? 0 ),
            );
        }
        return $modules;
    }

    public static function slider( int $id ): ?object {
        if ( $id <= 0 ) {
            return null;
        }
        $slider = new \ThemePunch\SR\Core\Slider();
        $slider->init_by_id( $id, false );
        if ( true !== $slider->inited || in_array( (string) $slider->type, self::NOT_MODULES, true ) ) {
            return null;
        }
        return $slider;
    }

    public static function require_slider( int $id ): object {
        $slider = self::slider( $id );
        if ( null === $slider ) {
            $hint = Post_Type_Tool_Hint::may_reach( 'wp_revslider_list_sliders' ) ? ' wp_revslider_list_sliders lists them.' : '';
            throw new \InvalidArgumentException( sprintf( 'Slider Revolution has no module %d.%s', $id, $hint ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $slider;
    }

    public static function slides( object $slider ): array {
        $rows   = $slider->get_slides_raw( true );
        $slides = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            if ( ! is_array( $row ) || ! isset( $row['id'] ) ) {
                continue;
            }
            $id            = (int) $row['id'];
            $slides[ $id ] = array(
                'id'       => $id,
                'global'   => true === ( $row['global'] ?? false ),
                'order'    => (int) ( $row['order'] ?? 0 ),
                'settings' => is_array( $row['settings'] ?? null ) ? $row['settings'] : array(),
                'layers'   => is_array( $row['layers'] ?? null ) ? $row['layers'] : array(),
            );
        }
        return $slides;
    }

    public static function require_slide( object $slider, int $slide_id ): array {
        $slides = self::slides( $slider );
        if ( ! isset( $slides[ $slide_id ] ) ) {
            $hint = Post_Type_Tool_Hint::may_reach( 'wp_revslider_get_slider' ) ? ' wp_revslider_get_slider lists its slides.' : '';
            throw new \InvalidArgumentException( sprintf( 'Module %d has no slide %d.%s', (int) $slider->get_id(), $slide_id, $hint ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $slides[ $slide_id ];
    }

    public static function layers_version( array $layers ): string {
        return hash( 'sha256', (string) wp_json_encode( $layers ) );
    }

    public static function module_version( object $slider ): string {
        $version = $slider->get_setting( 'version', '1.0.0' );
        return is_scalar( $version ) ? (string) $version : '1.0.0';
    }

    public static function premium_locked( object $slider ): bool {
        $functions = self::functions();
        return true === $functions->_truefalse( $slider->get_param( 'prem', false ) )
            && false === $functions->_truefalse( $functions->get_options( array( 'system', 'valid' ), 'false' ) );
    }

    public static function has_code_action( array $settings ): bool {
        foreach ( is_array( $settings['actions'] ?? null ) ? $settings['actions'] : array() as $action ) {
            if ( is_array( $action ) && self::CODE_ACTION === ( $action['a'] ?? null ) ) {
                return true;
            }
        }
        return false;
    }

    public static function quick_edit_text( string $text ): string {
        $api = \ThemePunch\SR\Core\Registry::instance()->get( 'RevSliderApi' );
        if ( ! $api instanceof \ThemePunch\SR\Core\Api || ! method_exists( $api, 'quickedit_kses' ) ) {
            throw new \RuntimeException( sprintf( 'Slider Revolution %s has no Quick Edit text filter, so layer text is not changed here. %s', self::version(), self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $filter = \Closure::bind(
            function ( string $value ) {
                return $this->quickedit_kses( $value );
            },
            $api,
            \ThemePunch\SR\Core\Api::class
        );
        return (string) $filter( $text );
    }

    public static function save_layers( int $slider_id, int $slide_id, string $version, callable $edit ): void {
        $slide = new \ThemePunch\SR\Core\Slide();
        if ( ! $slide->exist_by_id( $slide_id ) ) {
            throw new \RuntimeException( sprintf( 'Slide %d no longer exists. %s', $slide_id, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $slide->init_by_id( $slide_id );
        if ( (int) $slide->get_slider_id() !== $slider_id ) {
            throw new \RuntimeException( sprintf( 'Slide %d is not a slide of module %d, so its layers were not saved. %s', $slide_id, $slider_id, self::LOADED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $layers = is_array( $slide->layers ) ? $slide->layers : array();
        if ( self::layers_version( $layers ) !== $version ) {
            throw new \RuntimeException( 'The slide was changed since it was read, so its layers were not saved. ' . self::LOADED . self::read_again() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $slide->set_layers_raw( $edit( $layers ) );
        $slide->save_layers();
        do_action( 'revslider_quickedit_saved', $slider_id );
        \ThemePunch\SR\Core\Registry::instance()->get( 'RevSliderCache' )->clear_transients_by_slider( $slider_id );
    }

    public static function read_again(): string {
        return Post_Type_Tool_Hint::may_reach( 'wp_revslider_get_slide' ) ? ' Read it again with wp_revslider_get_slide.' : '';
    }

    public static function as_sent( string $sent ): string {
        if ( strlen( $sent ) <= 30 ) {
            return $sent;
        }
        $cut = substr( $sent, 0, 30 );
        for ( $dropped = 0; $dropped < 3 && 1 !== preg_match( '//u', $cut ); $dropped++ ) {
            $cut = substr( $cut, 0, -1 );
        }
        return $cut . '…';
    }

    private static function functions(): object {
        return \ThemePunch\SR\Core\Registry::instance()->get( 'RevSliderFunctions' );
    }
}
