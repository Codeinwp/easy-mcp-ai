<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Xpro_Addons {

    const ID = 'xpro-addons';

    const LABEL = 'Xpro Elementor Addons';

    const OPTION = 'xpro_elementor_addons_options';

    const LISTS = array(
        'widget'    => 'xpro_elementor_widget_list',
        'extension' => 'xpro_elementor_module_list',
    );

    const WIDGET_LIST = '\\XproElementorAddons\\Inc\\Xpro_Elementor_Widget_List';

    const MODULE_LIST = '\\XproElementorAddons\\Inc\\Xpro_Elementor_Module_List';

    const UTILS = '\\XproElementorAddons\\Libs\\Dashboard\\Classes\\Xpro_Elementor_Dashboard_Utils';

    const FREE = 'free';

    const WIDGET_PREFIX = 'xpro-';

    const WIDGET_NAMES = array(
        'info-list'          => 'xpro-infolist',
        'wp-forms'           => 'wpforms',
        'contact-form-7'     => 'xpro-cf7',
        'ninja-forms'        => 'xpro-ninja-form',
        'gravity-forms'      => 'xpro-gravity-from',
        'donation-form-grid' => 'xpro-dontation-form-grid',
    );

    const LOCK = 'easy_mcp_ai_xpro_addons_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const TEMPLATE_TYPE = 'xpro_content';

    const TEMPLATE_STATUSES = array( 'publish', 'future', 'draft', 'pending', 'private' );

    const TEMPLATE_LIMIT = 200;

    public static function is_active(): bool {
        if ( ! ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present()
            || ! defined( 'XPRO_ELEMENTOR_ADDONS_VERSION' )
            || ! is_callable( array( self::WIDGET_LIST, 'instance' ) )
            || ! is_callable( array( self::MODULE_LIST, 'instance' ) )
            || ! is_callable( array( self::UTILS, 'instance' ) ) ) {
            return false;
        }
        return array() !== self::registered( 'widget' );
    }

    public static function version(): string {
        return defined( 'XPRO_ELEMENTOR_ADDONS_VERSION' ) ? (string) XPRO_ELEMENTOR_ADDONS_VERSION : '';
    }

    public static function keys(): array {
        $keys = array();
        foreach ( array_keys( self::LISTS ) as $kind ) {
            foreach ( self::registered( $kind ) as $key => $item ) {
                if ( self::FREE === ( is_array( $item ) ? ( $item['package'] ?? '' ) : '' ) && ! isset( $keys[ $key ] ) ) {
                    $keys[ $key ] = $kind;
                }
            }
        }
        return $keys;
    }

    public static function is_on( string $key ): bool {
        $active = self::active_list( self::keys()[ $key ] ?? 'widget' );
        return is_array( $active ) && in_array( $key, $active, true );
    }

    public static function widget_name( string $key ): string {
        return self::WIDGET_NAMES[ $key ] ?? self::WIDGET_PREFIX . $key;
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
                self::require_readable();
                return $run();
            }
        );
    }

    public static function write( array $changes ): void {
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'nothing was changed' );
        self::require_readable();
        $keys   = self::keys();
        $stored = get_option( self::OPTION, null );
        if ( ! is_array( $stored ) ) {
            add_option( self::OPTION, array() );
            $stored = array();
        }
        $by_kind = array();
        foreach ( $changes as $key => $on ) {
            $by_kind[ $keys[ $key ] ][ $key ] = $on;
        }
        foreach ( array_keys( $by_kind ) as $kind ) {
            $value = $stored[ self::LISTS[ $kind ] ] ?? null;
            if ( null !== $value && '' !== $value && ! is_array( $value ) ) {
                throw Detailed_Runtime_Error::fitted( sprintf( '%s\'s stored %s is not a list, so nothing was changed. Save its switches once on its own screen, then call again.', self::LABEL, self::LISTS[ $kind ] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        foreach ( array_intersect_key( self::LISTS, $by_kind ) as $kind => $list ) {
            $sent   = $by_kind[ $kind ];
            $active = self::active_list( $kind );
            foreach ( $sent as $key => $on ) {
                $active = array_values( array_diff( $active, array( $key ) ) );
                if ( $on ) {
                    $active[] = $key;
                }
            }
            call_user_func( array( self::UTILS, 'instance' ) )->save_option( $list, $active );
        }
    }

    public static function templates_refusal(): ?string {
        return post_type_exists( self::TEMPLATE_TYPE ) ? null : 'Xpro\'s saved templates are not registered on this site.';
    }

    public static function templates(): array {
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
            $templates[] = array(
                'id'       => (int) $post->ID,
                'title'    => (string) $post->post_title,
                'status'   => (string) $post->post_status,
                'edit_url' => admin_url( 'post.php?post=' . (int) $post->ID . '&action=elementor' ),
            );
        }
        return $templates;
    }

    private static function registered( string $kind ): array {
        $list  = call_user_func( array( 'widget' === $kind ? self::WIDGET_LIST : self::MODULE_LIST, 'instance' ) )->get_list();
        $items = array();
        foreach ( is_array( $list ) ? $list : array() as $key => $item ) {
            $items[ (string) $key ] = $item;
        }
        return $items;
    }

    private static function active_list( string $kind ) {
        return call_user_func( array( self::UTILS, 'instance' ) )->get_option( self::LISTS[ $kind ], array_keys( self::registered( $kind ) ) );
    }

    private static function require_readable(): void {
        Stored_Option::forget( array( self::OPTION ) );
        if ( is_array( get_option( self::OPTION, null ) ) ) {
            return;
        }
        Stored_Option::require_absent( self::OPTION, sprintf( '%s\'s stored settings could not be read as a list, so nothing was changed: saving its switches over them would replace its other settings, API keys among them. Call again.', self::LABEL ) );
    }
}
