<?php
namespace Easy_MCP_AI\Tools\Yith_Wishlist;

use Easy_MCP_AI\Config;
use Easy_MCP_AI\MCP\Wp_Die_Trap;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Yith_Wishlist {

    const PREFIX = 'yith_wcwl_';

    const PAGE = 'yith_wcwl_panel';

    const PAGE_SETTING = 'wishlist_page_id';

    const CSS_SETTING = 'custom_css';

    const MEASURED_VERSION = '4.22.0';

    public static function present(): bool {
        return function_exists( 'yith_wcwl_wishlists' ) && class_exists( 'WooCommerce', false ) && ! defined( 'YITH_WCWL_PREMIUM' ) && ! defined( 'YITH_WCWL_EXTENDED' );
    }

    public static function changed( string $what ): \RuntimeException {
        return new \RuntimeException(
            sprintf(
                'YITH WooCommerce Wishlist %1$s changed what this tool calls (%2$s), so nothing was read or changed. The tools are measured on %3$s.',
                defined( 'YITH_WCWL_VERSION' ) ? (string) constant( 'YITH_WCWL_VERSION' ) : '(unknown version)',
                $what,
                self::MEASURED_VERSION
            )
        );
    }

    public static function popular( int $product_id, string $search, int $limit, int $offset ): array {
        global $wpdb;
        $store = self::item_store( 'query_products' );
        $query = array(
            'product_id' => $product_id,
            'search'     => '' === $search ? '' : $wpdb->esc_like( $search ),
            'limit'      => $limit,
            'offset'     => $offset,
            'orderby'    => 'wishlist_count DESC, id',
            'order'      => 'DESC',
        );
        $rows  = self::asked(
            static function () use ( $store, $query ) {
                return $store->query_products( $query );
            }
        );
        $products = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            $products[] = array(
                'product_id' => (int) ( $row['id'] ?? 0 ),
                'name'       => self::text( $row['post_title'] ?? '' ),
                'entries'    => (int) ( $row['wishlist_count'] ?? 0 ),
            );
        }
        return $products;
    }

    public static function shoppers( int $product_id ): int {
        $store = self::item_store( 'count_times_added' );
        return (int) self::asked(
            static function () use ( $store, $product_id ) {
                return $store->count_times_added( $product_id );
            }
        );
    }

    public static function lists_of( int $user_id ): array {
        $factory = 'YITH_WCWL_Wishlist_Factory';
        if ( ! method_exists( $factory, 'get_wishlists' ) ) {
            throw self::changed( $factory . '::get_wishlists() is missing' );
        }
        if ( $user_id < 1 ) {
            return array();
        }
        $lists = self::asked(
            static function () use ( $factory, $user_id ) {
                return $factory::get_wishlists(
                    array(
                        'user_id'             => $user_id,
                        'session_id'          => false,
                        'wishlist_visibility' => 'all',
                    )
                );
            }
        );
        if ( ! is_array( $lists ) ) {
            throw new \RuntimeException( 'YITH WooCommerce Wishlist could not read the customer\'s wishlists.' );
        }
        return array_values(
            array_filter(
                $lists,
                static function ( $list ) use ( $user_id ): bool {
                    return is_object( $list ) && method_exists( $list, 'get_user_id' ) && method_exists( $list, 'get_items' ) && (int) $list->get_user_id( 'edit' ) === $user_id;
                }
            )
        );
    }

    public static function items_of( $list ): array {
        $items = self::asked( array( $list, 'get_items' ) );
        return is_array( $items ) ? array_values( $items ) : array();
    }

    public static function has_wishlist_page(): bool {
        $page_id = self::stored( self::PREFIX . self::PAGE_SETTING );
        return is_numeric( $page_id ) && 'publish' === \get_post_status( (int) $page_id );
    }

    private static function item_store( string $method ) {
        try {
            $store = class_exists( 'WC_Data_Store' ) ? \WC_Data_Store::load( 'wishlist-item' ) : null;
        } catch ( \Exception $e ) {
            $store = null;
        }
        if ( ! is_object( $store ) || ! method_exists( $store->get_current_class_name(), $method ) ) {
            throw self::changed( 'the wishlist item data store has no ' . $method . '()' );
        }
        return $store;
    }

    private static function asked( callable $query ) {
        global $wpdb;
        $wpdb->last_error = '';
        $answer           = $query();
        if ( '' !== (string) $wpdb->last_error ) {
            throw new \RuntimeException( 'The database could not answer YITH WooCommerce Wishlist\'s query, so no count or wishlist was read.' );
        }
        return $answer;
    }

    private static function panel() {
        $class = 'YITH_WCWL_Admin_Panel';
        if ( ! method_exists( $class, 'get_instance' ) || ! method_exists( $class, 'register_panel' ) ) {
            throw self::changed( $class . '::register_panel() is missing' );
        }
        self::load_admin_functions();
        $owner = $class::get_instance();
        $owner->register_panel();
        $panel = self::property( $owner, 'panel' )->getValue( $owner );
        foreach ( array( 'get_main_array_options', 'woocommerce_update_options' ) as $method ) {
            if ( ! is_object( $panel ) || ! method_exists( $panel, $method ) ) {
                throw self::changed( 'its settings panel has no ' . $method . '()' );
            }
        }
        return $panel;
    }

    private static function load_admin_functions(): void {
        if ( ! function_exists( 'add_menu_page' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if ( ! function_exists( 'woocommerce_update_options' ) && defined( 'WC_ABSPATH' ) ) {
            $file = constant( 'WC_ABSPATH' ) . 'includes/admin/wc-admin-functions.php';
            if ( is_readable( $file ) ) {
                require_once $file;
            }
        }
    }

    private static function property( $object, string $name ): \ReflectionProperty {
        if ( ! property_exists( $object, $name ) ) {
            throw self::changed( get_class( $object ) . ' has no ' . $name );
        }
        $property = new \ReflectionProperty( $object, $name );
        if ( \PHP_VERSION_ID < 80100 ) {
            $property->setAccessible( true );
        }
        return $property;
    }

    public static function require_panel_access(): void {
        $panel      = self::panel();
        $capability = is_array( $panel->settings ?? null ) ? (string) ( $panel->settings['capability'] ?? '' ) : '';
        if ( '' === $capability ) {
            throw self::changed( 'its settings panel names no capability' );
        }
        if ( ! \current_user_can( $capability ) ) {
            throw new \RuntimeException( sprintf( 'YITH WooCommerce Wishlist\'s settings need the capability %s on this site, which your account does not have. Nothing was read or changed.', $capability ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function fields(): array {
        $panel  = self::panel();
        $tabs   = method_exists( $panel, 'get_tabs_hierarchy' ) ? (array) $panel->get_tabs_hierarchy() : array();
        $fields = array();
        foreach ( (array) $panel->get_main_array_options() as $tab => $rows ) {
            foreach ( is_array( $rows ) ? $rows : array() as $row_key => $row ) {
                if ( ! is_array( $row ) || ! isset( $row['id'], $row['type'] ) || in_array( $row['type'], array( 'title', 'sectionend' ), true ) ) {
                    continue;
                }
                $key = self::key( (string) $row['id'] );
                if ( isset( $fields[ $key ] ) ) {
                    continue;
                }
                $fields[ $key ] = array(
                    'option'     => (string) $row['id'],
                    'tab'        => (string) $tab,
                    'tab_label'  => self::text( $tabs[ $tab ]['title'] ?? $tab ),
                    'label'      => self::label( $row ),
                    'kind'       => self::kind( $key, $row ),
                    'default'    => $row['default'] ?? null,
                    'options'    => self::options( $row['options'] ?? array() ),
                    'colors'     => self::colors( $row['colorpickers'] ?? array() ),
                    'min'        => isset( $row['min'] ) && is_numeric( $row['min'] ) ? (int) $row['min'] : null,
                    'max'        => isset( $row['max'] ) && is_numeric( $row['max'] ) ? (int) $row['max'] : null,
                    'depends_on' => self::depends_on( $row['deps'] ?? null ),
                    'row_key'    => (string) $row_key,
                    'row'        => $row,
                );
            }
        }
        if ( array() === $fields ) {
            throw self::changed( 'its settings panel lists no setting' );
        }
        return $fields;
    }

    public static function stored( string $option ) {
        return Config::read_uncached( $option );
    }

    public static function save_settings( array $changes, array $fields ): void {
        $panel = self::panel();
        if ( ! function_exists( 'woocommerce_update_options' ) ) {
            throw self::changed( 'woocommerce_update_options() is missing' );
        }
        $listed  = self::property( $panel, 'main_array_options' );
        $all     = $listed->getValue( $panel );
        $by_tab  = array();
        $request = array( $_GET, $_POST, $_REQUEST ); // phpcs:ignore WordPress.Security.NonceVerification
        foreach ( $changes as $key => $value ) {
            $field = $fields[ $key ];
            $by_tab[ $field['tab'] ]['rows'][ $field['row_key'] ] = $field['row'];
            $by_tab[ $field['tab'] ]['post'][ $field['option'] ]  = $value;
        }
        try {
            foreach ( $by_tab as $tab => $change ) {
                $_GET     = array(
                    'page' => self::PAGE,
                    'tab'  => (string) strtok( (string) $tab, '-' ),
                );
                $_REQUEST = array( 'sub_tab' => (string) $tab );
                $_POST    = \wp_slash( $change['post'] ) + array( 'yit_panel_wc_options_nonce' => \wp_create_nonce( 'yit_panel_wc_options_' . self::PAGE ) );
                $listed->setValue( $panel, array_merge( $all, array( $tab => $change['rows'] ) ) );
                Wp_Die_Trap::run(
                    static function () use ( $panel ): void {
                        $panel->woocommerce_update_options();
                    },
                    'YITH WooCommerce Wishlist\'s settings save'
                );
            }
        } finally {
            $listed->setValue( $panel, $all );
            list( $_GET, $_POST, $_REQUEST ) = $request;
        }
    }

    private static function key( string $option ): string {
        return 0 === strpos( $option, self::PREFIX ) ? substr( $option, strlen( self::PREFIX ) ) : $option;
    }

    private static function kind( string $key, array $row ): string {
        if ( ! empty( $row['is_option_disabled'] ) || ! empty( $row['multiple'] ) ) {
            return 'other';
        }
        if ( self::CSS_SETTING === $key ) {
            return 'css';
        }
        $type  = 'yith-field' === $row['type'] ? 'yith:' . (string) ( $row['yith-type'] ?? '' ) : (string) $row['type'];
        $kinds = array(
            'checkbox'               => 'checkbox',
            'text'                   => 'text',
            'single_select_page'     => 'page',
            'yith:onoff'             => 'checkbox',
            'yith:radio'             => 'choice',
            'yith:select'            => 'choice',
            'yith:slider'            => 'number',
            'yith:colorpicker'       => 'color',
            'yith:multi-colorpicker' => 'colors',
            'yith:media'             => 'image',
            'yith:textarea'          => 'textarea',
        );
        return $kinds[ $type ] ?? 'other';
    }

    private static function options( $options ): array {
        $list = array();
        foreach ( is_array( $options ) ? $options : array() as $value => $label ) {
            $list[ (string) $value ] = self::text( $label );
        }
        return $list;
    }

    private static function colors( $pickers ): array {
        $colors = array();
        foreach ( is_array( $pickers ) ? $pickers : array() as $picker ) {
            if ( ! is_array( $picker ) ) {
                continue;
            }
            if ( isset( $picker['id'] ) ) {
                $colors[ (string) $picker['id'] ] = (string) ( $picker['default'] ?? '' );
            } else {
                $colors += self::colors( $picker );
            }
        }
        return $colors;
    }

    private static function depends_on( $deps ): ?array {
        if ( ! is_array( $deps ) || ! is_string( $deps['id'] ?? null ) || ! is_scalar( $deps['value'] ?? null ) ) {
            return null;
        }
        return array(
            'key'   => self::key( $deps['id'] ),
            'value' => (string) $deps['value'],
        );
    }

    private static function label( array $row ): string {
        $name = self::text( $row['name'] ?? '' );
        $desc = 'checkbox' === $row['type'] ? self::text( $row['desc'] ?? '' ) : '';
        return '' === $desc ? $name : $name . ': ' . $desc;
    }

    private static function text( $value ): string {
        return is_scalar( $value ) ? trim( html_entity_decode( \wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' ) ) : '';
    }
}
