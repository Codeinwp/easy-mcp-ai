<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ht_Mega {

    const ID = 'ht-mega';

    const LABEL = 'HT Mega';

    const SECTIONS = array(
        'htmega_element_tabs'              => array( 'kind' => 'widget', 'default' => null ),
        'htmega_thirdparty_element_tabs'   => array( 'kind' => 'widget', 'default' => null ),
        'htmega_sections_element_tabs'     => array( 'kind' => 'widget', 'default' => 'on' ),
        'htmega_themebuilder_element_tabs' => array( 'kind' => 'widget', 'default' => 'on' ),
        'htmega_advance_element_tabs'      => array( 'kind' => 'extension', 'default' => 'off' ),
    );

    const SWITCH_TYPE = 'element';

    const SETTINGS_REGISTRY = '\\HTMegaOpt\\Admin\\Options_Field';

    const THEME_BUILDER = '\\HTMega_Theme_Builder';

    const TEMPLATE_TYPE = 'htmega_theme_builder';

    const TEMPLATE_META = '_htmega_template_type';

    const TEMPLATE_STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );

    const TEMPLATE_LIMIT = 200;

    const TEMPLATE_CAPABILITY = 'manage_options';

    const LOCK = 'easy_mcp_ai_ht_mega_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    public static function is_active(): bool {
        return ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present()
            && defined( 'HTMEGA_VERSION' )
            && function_exists( 'htmega_get_option' )
            && function_exists( 'htmega_template_import_widget_type_settings_map' )
            && is_callable( array( self::SETTINGS_REGISTRY, 'instance' ) )
            && array() !== self::rows();
    }

    public static function version(): string {
        return defined( 'HTMEGA_VERSION' ) ? (string) HTMEGA_VERSION : '';
    }

    public static function keys(): array {
        $keys = array();
        foreach ( self::rows() as $key => $row ) {
            $keys[ $key ] = self::SECTIONS[ $row['section'] ]['kind'];
        }
        return $keys;
    }

    public static function is_on( string $key ): bool {
        $row = self::rows()[ $key ] ?? null;
        return null !== $row && 'on' === htmega_get_option( $key, $row['section'], $row['default'] );
    }

    public static function widget_name( string $key ): string {
        $section = self::rows()[ $key ]['section'] ?? '';
        foreach ( (array) htmega_template_import_widget_type_settings_map() as $name => $switch ) {
            if ( is_array( $switch ) && array( $key, $section ) === array_values( array_map( 'strval', $switch ) ) ) {
                return (string) $name;
            }
        }
        return $key;
    }

    public static function modules(): array {
        return Elementor_Addon_Packs::modules_of( self::class );
    }

    public static function always_on(): array {
        return array();
    }

    public static function locked(): array {
        return array();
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
                self::read_fresh();
                return $run();
            }
        );
    }

    private static function read_fresh( array $sections = array(), array $saved = array() ): void {
        $sections = array() === $sections ? array_keys( self::SECTIONS ) : $sections;
        Stored_Option::forget( $sections );
        foreach ( $sections as $section ) {
            if ( ! is_array( get_option( $section, null ) ) ) {
                Stored_Option::require_absent(
                    $section,
                    sprintf(
                        '%s\'s stored switches (%s) could not be read as a list, so %s: HT Mega reads every one of them as its default, and a save would store those over every switch this call does not name. %sCall again; if it is refused again, save that tab of its settings screen once.',
                        self::LABEL,
                        $section,
                        array() === $saved ? 'nothing was changed' : 'they were not saved',
                        array() === $saved ? '' : sprintf( 'Its %s switches were already saved with this call\'s changes. ', implode( ' and ', $saved ) )
                    )
                );
            }
        }
    }

    public static function write( array $changes ): void {
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'nothing was saved' );
        self::read_fresh();
        $rows     = self::rows();
        $sections = array();
        foreach ( $changes as $key => $on ) {
            $sections[ $rows[ $key ]['section'] ][ $key ] = $on ? 'on' : 'off';
        }
        $saved  = array();
        $unkept = array();
        foreach ( $sections as $section => $sent ) {
            if ( array() !== $unkept ) {
                throw Detailed_Runtime_Error::fitted( sprintf( '%s did not keep %s after the save, so its %s switches were not saved.%s', self::LABEL, implode( ', ', $unkept ), $section, array() === $saved ? '' : sprintf( ' Its %s switches were already saved with this call\'s changes.', implode( ' and ', $saved ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( array() !== $saved ) {
                Addon_Lock::keep( self::LOCK, self::LOCK_TTL, sprintf( 'its %s switches were not saved. Its %s switches were already saved with this call\'s changes', $section, implode( ' and ', $saved ) ) );
                self::read_fresh( array( $section ), $saved );
            }
            $stored = get_option( $section, null );
            update_option( $section, array_merge( is_array( $stored ) ? $stored : array(), $sent ) );
            $unkept = self::not_kept( $section, $sent );
            if ( array() === $unkept ) {
                $saved[] = $section;
            }
        }
    }

    private static function not_kept( string $section, array $sent ): array {
        Stored_Option::forget( array( $section ) );
        $stored = get_option( $section, null );
        $unkept = array();
        foreach ( $sent as $key => $value ) {
            if ( ! is_array( $stored ) || ( $stored[ $key ] ?? null ) !== $value ) {
                $unkept[] = sprintf( '"%s" %s', $key, $value );
            }
        }
        return $unkept;
    }

    public static function templates_refusal(): ?string {
        if ( ! class_exists( ltrim( self::THEME_BUILDER, '\\' ) ) || ! post_type_exists( self::TEMPLATE_TYPE ) ) {
            return 'HT Mega\'s Theme Builder is not running on this site.';
        }
        if ( ! current_user_can( self::TEMPLATE_CAPABILITY ) ) {
            return sprintf( 'HT Mega lets only accounts with the %s capability manage its Theme Builder.', self::TEMPLATE_CAPABILITY );
        }
        return null;
    }

    public static function templates(): array {
        $builder   = call_user_func( array( ltrim( self::THEME_BUILDER, '\\' ), 'instance' ) );
        $module_on = self::theme_builder_on();
        $posts     = get_posts(
            array(
                'post_type'        => self::TEMPLATE_TYPE,
                'post_status'      => self::TEMPLATE_STATUSES,
                'posts_per_page'   => self::TEMPLATE_LIMIT,
                'orderby'          => 'date',
                'order'            => 'DESC',
                'suppress_filters' => true,
            )
        );
        $templates = array();
        foreach ( $posts as $post ) {
            $id          = (int) $post->ID;
            $type        = (string) get_post_meta( $id, self::TEMPLATE_META, true );
            $default     = '' !== $type && (int) $builder->get_default_template_id( $type ) === $id;
            $templates[] = array(
                'id'       => $id,
                'title'    => (string) $post->post_title,
                'type'     => $type,
                'status'   => (string) $post->post_status,
                'default'  => $default,
                'applied'  => $default && $module_on,
                'edit_url' => admin_url( 'post.php?post=' . $id . '&action=elementor' ),
            );
        }
        return $templates;
    }

    private static function rows(): array {
        $settings = call_user_func( array( self::SETTINGS_REGISTRY, 'instance' ) )->get_registered_settings();
        $rows     = array();
        foreach ( self::SECTIONS as $section => $tab ) {
            $listed = is_array( $settings ) && isset( $settings[ $section ] ) && is_array( $settings[ $section ] ) ? $settings[ $section ] : array();
            if ( isset( $listed['blocks'] ) && is_array( $listed['blocks'] ) ) {
                $listed = $listed['blocks'];
            }
            foreach ( $listed as $row ) {
                $key = is_array( $row ) && isset( $row['id'] ) ? (string) $row['id'] : '';
                if ( '' === $key || isset( $rows[ $key ] ) || ! empty( $row['is_pro'] ) || self::SWITCH_TYPE !== ( $row['type'] ?? '' ) ) {
                    continue;
                }
                $rows[ $key ] = array(
                    'section' => $section,
                    'default' => $tab['default'] ?? ( isset( $row['default'] ) ? (string) $row['default'] : 'on' ),
                );
            }
        }
        return $rows;
    }

    private static function theme_builder_on(): bool {
        if ( ! function_exists( 'htmega_get_module_option' ) ) {
            return false;
        }
        return 'on' === htmega_get_module_option( 'htmega_themebuilder_module_settings', 'themebuilder', 'themebuilder_enable', 'off' )
            || ( 'on' === htmega_get_option( 'themebuilder', 'htmega_advance_element_tabs', 'off' ) && empty( htmega_get_module_option( 'htmega_themebuilder_module_settings' ) ) );
    }
}
