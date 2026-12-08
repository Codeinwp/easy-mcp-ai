<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Themeisle_SDK {

    const PRODUCT_SLUG = 'easy-mcp-ai';

    const PRODUCT_KEY = 'easy_mcp_ai';

    const ABOUT_US_MENU_SLUG = 'ti-about-easy_mcp_ai';

    const MENU_SLUG = 'easy-mcp-ai';

    const BLACK_FRIDAY_PRIORITY = 999;

    const CONSENT_OPTION = 'easy_mcp_ai_logger_flag';

    private static $basefile = '';

    public static function register( $basefile ) {
        self::$basefile = (string) $basefile;

        if ( false === \get_option( self::CONSENT_OPTION ) ) {
            \add_option( self::CONSENT_OPTION, 'no' );
        }

        \add_filter( 'themeisle_sdk_products', array( __CLASS__, 'register_product' ) );

        foreach ( self::policy() as $hook => $callback ) {
            \add_filter( $hook, $callback );
        }

        \add_filter( self::PRODUCT_KEY . '_about_us_metadata', array( __CLASS__, 'about_us_metadata' ) );
        \add_filter( self::PRODUCT_KEY . '_logger_data', array( __CLASS__, 'logger_data' ) );
        \add_filter( 'themeisle_sdk_uninstall_feedback_data', array( __CLASS__, 'uninstall_feedback_data' ), 10, 2 );
        \add_filter( self::PRODUCT_SLUG . '_themeisle_sdk_disclosure_content_labels', array( __CLASS__, 'uninstall_disclosure' ), 10, 2 );
        \add_filter( self::PRODUCT_KEY . '_support_hub_metadata', array( __CLASS__, 'support_hub_metadata' ) );
        \add_action( 'admin_menu', array( __CLASS__, 'move_about_us_submenu_last' ), 999 );
        \add_filter( 'themeisle_sdk_blackfriday_data', array( __CLASS__, 'black_friday_data' ), self::BLACK_FRIDAY_PRIORITY );
    }

    public static function black_friday_data( $configs ) {
        if ( is_array( $configs ) && isset( $configs['default'] ) && is_array( $configs['default'] ) ) {
            $configs['default']['sale_url'] = '';
        }

        return $configs;
    }

    public static function move_about_us_submenu_last() {
        global $submenu;

        if ( ! is_array( $submenu ) || empty( $submenu[ self::MENU_SLUG ] ) || ! is_array( $submenu[ self::MENU_SLUG ] ) ) {
            return;
        }

        $items = $submenu[ self::MENU_SLUG ];
        $about = array();
        foreach ( $items as $index => $item ) {
            if ( isset( $item[2] ) && self::ABOUT_US_MENU_SLUG === $item[2] ) {
                $about[] = $item;
                unset( $items[ $index ] );
            }
        }

        if ( empty( $about ) ) {
            return;
        }

        $submenu[ self::MENU_SLUG ] = array_merge( array_values( $items ), $about );
    }

    public static function about_us_metadata( $data = array() ) {
        if ( self::is_white_labelled() ) {
            return array();
        }

        return array(
            'location'         => self::MENU_SLUG,
            'logo'             => \plugin_dir_url( self::$basefile ) . 'assets/images/icon-256x256.png',
            'has_upgrade_menu' => false,
        );
    }

    public static function support_hub_metadata( $data = array() ) {
        if ( self::is_white_labelled() ) {
            return array();
        }

        return array(
            'pages'  => array( 'easy-mcp-ai' ),
            'is_pro' => false,
            'links'  => array(
                array(
                    'icon' => 'book-alt',
                    'text' => \__( 'Documentation', 'easy-mcp-ai' ),
                    'url'  => 'https://docs.easymcpai.com/',
                ),
                array(
                    'icon' => 'groups',
                    'text' => \__( 'Community Forum', 'easy-mcp-ai' ),
                    'url'  => 'https://wordpress.org/support/plugin/easy-mcp-ai/',
                ),
            ),
        );
    }

    private static function is_white_labelled() {
        return Config::is_white_labelled();
    }

    public static function logger_data( $data = array() ) {
        $data = is_array( $data ) ? $data : array();

        if ( 'yes' !== \get_option( self::CONSENT_OPTION, 'no' ) ) {
            return $data;
        }

        return array_merge( $data, Usage\Usage_Report::data() );
    }

    public static function uninstall_feedback_data( $attributes, $product = null ) {
        if ( ! is_array( $attributes ) || ! self::is_this_product( $product ) ) {
            return $attributes;
        }

        return array_merge( $attributes, Usage\Usage_Report::connection() );
    }

    public static function uninstall_disclosure( $labels, $product = null ) {
        if ( ! is_array( $labels ) || ! self::is_this_product( $product ) || ! class_exists( '\ThemeisleSDK\Loader' ) ) {
            return $labels;
        }
        $sdk = isset( \ThemeisleSDK\Loader::$labels['uninstall']['disclosure'] ) ? \ThemeisleSDK\Loader::$labels['uninstall']['disclosure'] : null;
        if ( ! is_array( $sdk ) || ! isset( $sdk['version'], $sdk['website'], $sdk['usage'], $sdk['reason'], $sdk['diagnostics'] ) ) {
            return $labels;
        }

        $labels['items'] = array(
            sprintf( $sdk['version'], '<strong>', ucwords( $product->get_type() ), '</strong>', '<code>', $product->get_version(), '</code>' ),
            sprintf( $sdk['website'], '<strong>', '</strong>', '<code>', \get_site_url(), '</code>' ),
            sprintf( $sdk['usage'], '<strong>', '</strong>', '<code>', ( time() - $product->get_install_time() ), 's</code>' ),
            sprintf( $sdk['reason'], '<strong>', '</strong>', '<i>', '</i>' ),
            sprintf( $sdk['diagnostics'], '<strong>', '</strong>' ),
            sprintf(
                /* translators: 1: opening strong tag, 2: closing strong tag */
                \__( '%1$sConnection:%2$s how soon after install an AI client first ran a tool and, if none has, the step where connecting stopped.', 'easy-mcp-ai' ),
                '<strong>',
                '</strong>'
            ),
        );

        return $labels;
    }

    private static function is_this_product( $product ): bool {
        return is_object( $product ) && method_exists( $product, 'get_slug' ) && self::PRODUCT_SLUG === $product->get_slug();
    }

    public static function register_product( $products ) {
        $products   = is_array( $products ) ? $products : array();
        $products[] = self::$basefile;

        return $products;
    }

    public static function policy() {
        return array(
            'themeisle_sdk_ran_promos'                    => '__return_true',

            'themeisle_sdk_hide_notifications'            => '__return_true',

            self::PRODUCT_SLUG . '_sdk_should_review'     => '__return_false',
            self::PRODUCT_SLUG . '_sdk_enable_translate'  => '__return_false',

            self::PRODUCT_SLUG . '_load_dashboard_widget' => '__return_false',
        );
    }
}
