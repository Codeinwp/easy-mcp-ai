<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Qi_Addons {

    const ID = 'qi-addons';

    const LABEL = 'Qi Addons for Elementor';

    const OPTION = 'qi_addons_for_elementor_disabled_widgets';

    const LOCK = 'easy_mcp_ai_qi_addons_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const ADMIN_PAGE = 'QiAddonsForElementor_Admin_General_Page';

    const WIDGETS_PAGE = 'QiAddonsForElementor_Admin_Page_Widgets';

    const READER = 'qi_addons_for_elementor_is_widget_disabled';

    const PROMOTIONS = 'qi_addons_for_elementor_promotion_shortcodes_list';

    const SAVED_ACTION = 'qi_addons_for_elementor_action_saved_widgets';

    const STYLESHEET = '/css/main.min.css';

    public static function is_active(): bool {
        if ( ! ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present()
            || ! defined( 'QI_ADDONS_FOR_ELEMENTOR_VERSION' )
            || ! defined( 'QI_ADDONS_FOR_ELEMENTOR_ASSETS_PATH' )
            || ! function_exists( self::READER )
            || ! function_exists( self::PROMOTIONS )
            || null === self::widgets_page() ) {
            return false;
        }
        return array() !== self::folders();
    }

    public static function version(): string {
        return defined( 'QI_ADDONS_FOR_ELEMENTOR_VERSION' ) ? (string) QI_ADDONS_FOR_ELEMENTOR_VERSION : '';
    }

    public static function keys(): array {
        return array_fill_keys( array_keys( self::folders() ), 'widget' );
    }

    public static function is_on( string $key ): bool {
        $folder = self::folders()[ $key ] ?? '';
        return '' !== $folder && ! call_user_func( self::READER, $folder );
    }

    public static function widget_name( string $key ): string {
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
                Stored_Option::forget( array( self::OPTION ) );
                self::stored_map();
                return $run();
            }
        );
    }

    public static function write( array $changes ): void {
        self::require_direct_filesystem();
        $disabled = self::stored_map();
        $folders  = self::folders();
        foreach ( $changes as $key => $on ) {
            $folder = $folders[ $key ];
            if ( $on ) {
                foreach ( $disabled as $entry => $value ) {
                    if ( (string) $entry === $key || $value === $folder ) {
                        unset( $disabled[ $entry ] );
                    }
                }
            } else {
                $disabled[ $key ] = $folder;
            }
        }
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'nothing was saved' );
        update_option( self::OPTION, $disabled );
        Stored_Option::forget( array( self::OPTION ) );
        if ( get_option( self::OPTION, null ) !== $disabled ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%s did not keep its widgets\' switches, so its stylesheet was left as it was. Read them again before calling again.', self::LABEL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $enabled = array();
        foreach ( $folders as $key => $folder ) {
            if ( ! in_array( $folder, $disabled, true ) ) {
                $enabled[ $key ] = $folder;
            }
        }
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'its stylesheet was not written again. Its switches were already saved with this call\'s changes' );
        self::widgets_page()->generate_widget_stylesheet( $enabled );
        if ( ! file_exists( QI_ADDONS_FOR_ELEMENTOR_ASSETS_PATH . self::STYLESHEET ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%s\'s switches were saved, but its stylesheet (assets/css/main.min.css) was not written again, so its widgets show unstyled. Save its Widgets screen once to write it.', self::LABEL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        do_action( self::SAVED_ACTION, $enabled ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Qi's own action, fired as its save fires it.
    }

    public static function templates_refusal(): ?string {
        return 'Qi Addons keeps no templates of its own.';
    }

    public static function templates(): array {
        return array();
    }

    private static function widgets_page() {
        if ( ! class_exists( self::ADMIN_PAGE ) || ! class_exists( self::WIDGETS_PAGE ) || ! is_callable( array( self::ADMIN_PAGE, 'get_instance' ) ) ) {
            return null;
        }
        $admin = call_user_func( array( self::ADMIN_PAGE, 'get_instance' ) );
        if ( ! is_object( $admin ) || ! method_exists( $admin, 'get_sub_pages' ) ) {
            return null;
        }
        foreach ( (array) $admin->get_sub_pages() as $page ) {
            if ( is_a( $page, self::WIDGETS_PAGE ) && method_exists( $page, 'get_shortcodes' ) && method_exists( $page, 'generate_widget_stylesheet' ) ) {
                return $page;
            }
        }
        return null;
    }

    private static function folders(): array {
        $page = self::widgets_page();
        if ( null === $page ) {
            return array();
        }
        $promotions = call_user_func( self::PROMOTIONS );
        $folders    = array();
        foreach ( (array) $page->get_shortcodes() as $key => $widget ) {
            $key = (string) $key;
            if ( is_array( $promotions ) && array_key_exists( $key, $promotions ) ) {
                continue;
            }
            if ( is_array( $widget ) && isset( $widget['base'] ) && is_string( $widget['base'] ) && '' !== $widget['base'] ) {
                $folders[ $key ] = $widget['base'];
            }
        }
        return $folders;
    }

    private static function stored_map(): array {
        $stored = get_option( self::OPTION, null );
        if ( is_array( $stored ) ) {
            return array_map( 'strval', array_filter( $stored, 'is_scalar' ) );
        }
        Stored_Option::require_absent( self::OPTION, sprintf( '%s\'s stored switches could not be read as a list, so nothing was changed: saving would switch every widget it now keeps off back on. Call again; if it is refused again, save its Widgets screen once.', self::LABEL ) );
        return array();
    }

    private static function require_direct_filesystem(): void {
        if ( ! function_exists( 'get_filesystem_method' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        if ( 'direct' !== get_filesystem_method( array(), QI_ADDONS_FOR_ELEMENTOR_ASSETS_PATH ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'WordPress cannot write files directly on this server, so nothing was changed: %s rebuilds its stylesheet after each switch, and could leave it deleted. Switch its widgets on its own Widgets screen.', self::LABEL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }
}
