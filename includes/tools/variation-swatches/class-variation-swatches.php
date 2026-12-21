<?php
namespace Easy_MCP_AI\Tools\Variation_Swatches;

use Easy_MCP_AI\Config;
use Easy_MCP_AI\MCP\Wp_Die_Trap;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Variation_Swatches {

    const SETTINGS = 'woo_variation_swatches';

    const SHAPE_OPTION = 'woo_variation_swatches_attribute__';

    const SHAPE_FIELD = 'woo_variation_swatches_attribute';

    const TERM_FIELD = 'woo_variation_swatches';

    const COLOR_META = 'product_attribute_color';

    const IMAGE_META = 'product_attribute_image';

    const NONCE_ACTION = 'getwooplugins-settings';

    const SETTINGS_FILTER = 'getwooplugins_get_settings_woo_variation_swatches';

    const MEASURED_VERSION = '2.7.0';

    public static function present(): bool {
        return function_exists( 'woo_variation_swatches' ) && class_exists( 'WooCommerce', false ) && is_object( \woo_variation_swatches() );
    }

    public static function changed( string $what ): \RuntimeException {
        return new \RuntimeException(
            sprintf(
                'Variation Swatches for WooCommerce %1$s changed what this tool calls (%2$s), so nothing was read or changed. The tools are measured on %3$s.',
                defined( 'WOO_VARIATION_SWATCHES_PLUGIN_VERSION' ) ? (string) constant( 'WOO_VARIATION_SWATCHES_PLUGIN_VERSION' ) : '(unknown version)',
                $what,
                self::MEASURED_VERSION
            )
        );
    }

    public static function types(): array {
        if ( ! function_exists( 'wc_get_attribute_types' ) ) {
            throw self::changed( 'wc_get_attribute_types() is missing' );
        }
        $types = array();
        foreach ( (array) \wc_get_attribute_types() as $type => $label ) {
            $types[ (string) $type ] = self::text( $label );
        }
        return $types;
    }

    public static function attribute( int $id ): ?array {
        if ( ! function_exists( 'wc_get_attribute' ) ) {
            throw self::changed( 'wc_get_attribute() is missing' );
        }
        $attribute = \wc_get_attribute( $id );
        if ( ! is_object( $attribute ) || ! isset( $attribute->slug ) ) {
            return null;
        }
        return array(
            'id'           => $id,
            'name'         => (string) ( $attribute->name ?? '' ),
            'slug'         => (string) $attribute->slug,
            'type'         => (string) ( $attribute->type ?? '' ),
            'order_by'     => (string) ( $attribute->order_by ?? '' ),
            'has_archives' => (bool) ( $attribute->has_archives ?? false ),
        );
    }

    public static function shape_option( int $id ): ?array {
        return self::read_list( self::SHAPE_OPTION . $id );
    }

    public static function is_hex_color( $value ): bool {
        return is_string( $value ) && 1 === preg_match( '/^#(?:[0-9a-fA-F]{3}){1,2}\z/', $value );
    }

    public static function shapes(): array {
        $class = 'Woo_Variation_Swatches_Attribute_Fields';
        if ( ! method_exists( $class, 'instance' ) || ! method_exists( $class, 'add_attribute_fields' ) ) {
            throw self::changed( $class . '::add_attribute_fields() is missing' );
        }
        $level = ob_get_level();
        ob_start();
        try {
            $class::instance()->add_attribute_fields();
        } catch ( \Throwable $e ) {
            throw self::changed( $class . '::add_attribute_fields() failed: ' . $e->getMessage() );
        } finally {
            $form = '';
            while ( ob_get_level() > $level ) {
                $form = (string) ob_get_clean() . $form;
            }
        }
        $shapes = array();
        $select = '/<select[^>]*\sname="' . preg_quote( self::SHAPE_FIELD . '[shape_style]', '/' ) . '"[^>]*>(.*?)<\/select>/s';
        if ( preg_match( $select, $form, $match ) && preg_match_all( '/<option[^>]*\svalue="([^"]*)"/', $match[1], $values ) ) {
            $shapes = array_values( array_unique( array_map( 'html_entity_decode', $values[1] ) ) );
        }
        if ( array() === $shapes ) {
            throw self::changed( 'its attribute form has no shape select' );
        }
        return $shapes;
    }

    public static function shape_post( int $id, array $stored, string $shape ): array {
        $posted = array_merge( $stored, array( 'shape_style' => $shape ) );
        $kept      = array_diff_key( $posted, array( 'attribute_id' => true ) );
        $sanitized = \map_deep( $kept, 'sanitize_text_field' );
        foreach ( $kept as $key => $value ) {
            if ( $sanitized[ $key ] !== $value ) {
                $message = sprintf( 'The plugin\'s save would change its stored setting %1$s of attribute %2$d (it runs sanitize_text_field() over every setting of the attribute when the shape is saved), so nothing was changed.', (string) $key, $id );
                throw new \RuntimeException( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        return $posted;
    }

    public static function with_shape_post( int $id, array $stored, string $shape, callable $write ) {
        $class = 'Woo_Variation_Swatches_Attribute_Fields';
        if ( ! method_exists( $class, 'instance' ) || false === \has_action( 'woocommerce_attribute_updated', array( $class::instance(), 'save_attribute_fields' ) ) ) {
            throw self::changed( 'its save on woocommerce_attribute_updated is not hooked' );
        }
        $posted                      = self::shape_post( $id, $stored, $shape );
        $saved                       = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $_POST[ self::SHAPE_FIELD ] = $posted;
        try {
            return $write();
        } finally {
            $_POST = $saved;
        }
    }

    private static function settings_page() {
        if ( ! method_exists( 'GetWooPlugins_Admin_Settings', 'get_settings_pages' ) ) {
            throw self::changed( 'GetWooPlugins_Admin_Settings::get_settings_pages() is missing' );
        }
        foreach ( (array) \GetWooPlugins_Admin_Settings::get_settings_pages() as $page ) {
            if ( is_object( $page ) && method_exists( $page, 'get_id' ) && self::SETTINGS === $page->get_id() && method_exists( $page, 'get_sections' ) && method_exists( $page, 'get_settings' ) ) {
                return $page;
            }
        }
        throw self::changed( 'its settings page ' . self::SETTINGS . ' is missing' );
    }

    public static function fields(): array {
        $page   = self::settings_page();
        $fields = array();
        foreach ( (array) $page->get_sections() as $section => $label ) {
            $section = (string) $section;
            foreach ( (array) $page->get_settings( $section ) as $row ) {
                if ( ! is_array( $row ) || ! isset( $row['id'], $row['type'] ) || ! preg_match( '/^' . self::SETTINGS . '\[([^\]]+)\]$/', (string) $row['id'], $match ) || isset( $fields[ $match[1] ] ) ) {
                    continue;
                }
                $bounds                = is_array( $row['custom_attributes'] ?? null ) ? $row['custom_attributes'] : array();
                $fields[ $match[1] ] = array(
                    'section'       => $section,
                    'section_label' => self::text( is_array( $label ) ? ( $label['name'] ?? '' ) : $label ),
                    'label'         => self::text( $row['title'] ?? '' ),
                    'type'          => (string) $row['type'],
                    'default'       => $row['default'] ?? null,
                    'options'       => self::options( $row['options'] ?? array() ),
                    'min'           => self::bound( $bounds, 'min' ),
                    'max'           => self::bound( $bounds, 'max' ),
                    'step'          => self::bound( $bounds, 'step' ),
                    'pro_only'      => ! empty( $row['is_pro'] ),
                    'depends_on'    => self::depends_on( $row['require'] ?? array() ),
                    'row'           => $row,
                );
            }
        }
        return $fields;
    }

    public static function stored_settings(): ?array {
        $stored = self::read_list( self::SETTINGS );
        return null === $stored ? null : \wp_unslash( $stored );
    }

    public static function setting( ?array $stored, string $key, $page_default ) {
        $default = $page_default;
        if ( \current_theme_supports( 'woo_variation_swatches' ) ) {
            $support = \get_theme_support( 'woo_variation_swatches' );
            $default = is_array( $support ) && is_array( $support[0] ?? null ) ? ( $support[0][ $key ] ?? $default ) : $default;
        }
        return $stored[ $key ] ?? $default;
    }

    public static function is_on( $value ): bool {
        return is_scalar( $value ) && \wc_string_to_bool( $value );
    }

    private static function read_list( string $name ): ?array {
        $stored = Config::read_uncached( $name );
        if ( null === $stored || false === $stored ) {
            return array();
        }
        return is_array( $stored ) ? $stored : null;
    }

    public static function save_settings( array $changes, array $fields ): void {
        $page = self::settings_page();
        if ( ! method_exists( 'GetWooPlugins_Admin_Settings', 'save' ) ) {
            throw self::changed( 'GetWooPlugins_Admin_Settings::save() is missing' );
        }
        if ( false === \has_action( 'getwooplugins_settings_save', array( $page, 'save' ) ) ) {
            throw self::changed( 'its settings page does not hook getwooplugins_settings_save' );
        }
        $rows = array();
        foreach ( array_keys( $changes ) as $key ) {
            $rows[] = $fields[ $key ]['row'];
        }
        $only = static function () use ( $rows ): array {
            return $rows;
        };
        $saved_post    = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $saved_request = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $globals       = array();
        foreach ( array( 'current_tab', 'current_section' ) as $name ) {
            $globals[ $name ] = array_key_exists( $name, $GLOBALS ) ? array( $GLOBALS[ $name ] ) : array();
        }
        \add_filter( self::SETTINGS_FILTER, $only, PHP_INT_MAX );
        try {
            $GLOBALS['current_tab']     = self::SETTINGS;
            $GLOBALS['current_section'] = '';
            $_POST                      = array( self::SETTINGS => \wp_slash( $changes ) );
            $_REQUEST['_wpnonce']       = \wp_create_nonce( self::NONCE_ACTION );
            Wp_Die_Trap::run(
                static function (): void {
                    \GetWooPlugins_Admin_Settings::save();
                },
                'Variation Swatches for WooCommerce\'s settings save'
            );
        } finally {
            \remove_filter( self::SETTINGS_FILTER, $only, PHP_INT_MAX );
            $_POST    = $saved_post;
            $_REQUEST = $saved_request;
            foreach ( $globals as $name => $was ) {
                if ( array() === $was ) {
                    unset( $GLOBALS[ $name ] );
                } else {
                    $GLOBALS[ $name ] = $was[0];
                }
            }
        }
    }

    private static function options( $options ): array {
        $list = array();
        foreach ( is_array( $options ) ? $options : array() as $value => $label ) {
            $list[ (string) $value ] = self::text( $label );
        }
        return $list;
    }

    private static function bound( array $bounds, string $name ): ?int {
        return isset( $bounds[ $name ] ) && is_numeric( $bounds[ $name ] ) ? (int) $bounds[ $name ] : null;
    }

    private static function depends_on( $require ): array {
        $list = array();
        foreach ( is_array( $require ) ? $require : array() as $group ) {
            foreach ( is_array( $group ) ? $group : array() as $selector => $condition ) {
                $entry = array(
                    'key'       => (string) preg_replace( '/^#' . self::SETTINGS . '_/', '', (string) $selector ),
                    'condition' => is_array( $condition ) ? (string) ( $condition['type'] ?? '' ) : '',
                );
                if ( is_array( $condition ) && array_key_exists( 'value', $condition ) ) {
                    $entry['value'] = $condition['value'];
                }
                $list[] = $entry;
            }
        }
        return $list;
    }

    private static function text( $value ): string {
        return is_scalar( $value ) ? trim( html_entity_decode( \wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' ) ) : '';
    }
}
