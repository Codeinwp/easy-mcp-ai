<?php

namespace Easy_MCP_AI\Builders\Addons;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Happy_Addons {

    const ID = 'happy-addons';

    const LABEL = 'Happy Addons for Elementor';

    const WIDGETS = '\\Happy_Addons\\Elementor\\Classes\\Widgets_Manager';

    const EXTENSIONS = '\\Happy_Addons\\Elementor\\Classes\\Extensions_Manager';

    const THEME_BUILDER = '\\Happy_Addons\\Elementor\\Classes\\Theme_Builder';

    const LISTS = array(
        'widgets'    => array(
            'option' => 'happyaddons_inactive_widgets',
            'class'  => self::WIDGETS,
            'map'    => 'get_widgets_map',
            'get'    => 'get_inactive_widgets',
            'save'   => 'save_inactive_widgets',
        ),
        'features'   => array(
            'option' => 'happyaddons_inactive_features',
            'class'  => self::EXTENSIONS,
            'map'    => 'get_features_map',
            'get'    => 'get_inactive_features',
            'save'   => 'save_inactive_features',
        ),
        'extensions' => array(
            'option' => 'happyaddons_inactive_extensions',
            'class'  => self::EXTENSIONS,
            'map'    => 'get_extensions_map',
            'get'    => 'get_inactive_extensions',
            'save'   => 'save_inactive_extensions',
        ),
    );

    const WIDGET_PREFIX = 'ha-';

    const LOADED = 'happyaddons_loaded';

    const LOCK = 'easy_mcp_ai_happy_addons_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const TEMPLATE_TYPE = 'ha_library';

    const TEMPLATE_STATUSES = array( 'publish', 'future', 'draft', 'pending', 'private' );

    const TEMPLATE_LIMIT = 200;

    public static function is_active(): bool {
        if ( ! ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present() || did_action( self::LOADED ) < 1 ) {
            return false;
        }
        foreach ( self::LISTS as $list ) {
            foreach ( array( 'map', 'get', 'save' ) as $method ) {
                if ( ! is_callable( array( $list['class'], $list[ $method ] ) ) ) {
                    return false;
                }
            }
        }
        return is_callable( array( self::WIDGETS, 'get_base_widget_key' ) ) && is_callable( array( self::EXTENSIONS, 'get_always_on_features' ) );
    }

    public static function version(): string {
        return defined( 'HAPPY_ADDONS_VERSION' ) ? (string) HAPPY_ADDONS_VERSION : '';
    }

    public static function keys(): array {
        $keys = array();
        foreach ( array_keys( self::LISTS ) as $list ) {
            foreach ( self::list_keys( $list ) as $key ) {
                if ( ! isset( $keys[ $key ] ) ) {
                    $keys[ $key ] = 'widgets' === $list ? 'widget' : 'extension';
                }
            }
        }
        return $keys;
    }

    public static function is_on( string $key ): bool {
        $list = self::list_of( $key );
        if ( 'features' === $list && in_array( $key, self::always_on(), true ) ) {
            return true;
        }
        $inactive = call_user_func( array( self::LISTS[ $list ]['class'], self::LISTS[ $list ]['get'] ) );
        // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- as Happy Addons reads it.
        return ! ( is_array( $inactive ) && in_array( $key, $inactive ) );
    }

    public static function widget_name( string $key ): string {
        return self::WIDGET_PREFIX . $key;
    }

    public static function modules(): array {
        return Elementor_Addon_Packs::modules_of( self::class );
    }

    public static function always_on(): array {
        $always = (array) call_user_func( array( self::EXTENSIONS, 'get_always_on_features' ) );
        return array_values( array_intersect( array_map( 'strval', $always ), self::list_keys( 'features' ) ) );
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
                foreach ( array_keys( self::LISTS ) as $list ) {
                    self::stored_list( $list );
                }
                return $run();
            }
        );
    }

    public static function write( array $changes ): void {
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'nothing was changed' );
        $by_list = array();
        foreach ( $changes as $key => $on ) {
            $by_list[ self::list_of( $key ) ][ $key ] = $on;
        }
        $stored = array();
        foreach ( array_keys( $by_list ) as $list ) {
            $stored[ $list ] = self::stored_list( $list );
        }
        foreach ( $by_list as $list => $list_changes ) {
            $inactive = $stored[ $list ];
            foreach ( $list_changes as $key => $on ) {
                $inactive = array_values(
                    array_filter(
                        $inactive,
                        static function ( $entry ) use ( $key ): bool {
                            return $key !== $entry;
                        }
                    )
                );
                if ( ! $on ) {
                    $inactive[] = $key;
                }
            }
            call_user_func( array( self::LISTS[ $list ]['class'], self::LISTS[ $list ]['save'] ), $inactive );
        }
    }

    public static function templates_refusal(): ?string {
        if ( ! post_type_exists( self::TEMPLATE_TYPE ) || ! is_callable( array( self::THEME_BUILDER, 'instance' ) ) ) {
            return 'Happy Addons\' Theme Builder is not running on this site.';
        }
        return null;
    }

    public static function templates(): array {
        $builder   = call_user_func( array( self::THEME_BUILDER, 'instance' ) );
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
            $templates[] = array(
                'id'         => $id,
                'title'      => (string) $post->post_title,
                'type'       => (string) get_post_meta( $id, '_ha_library_type', true ),
                'status'     => (string) $post->post_status,
                'conditions' => array_values( (array) $builder->get_document_conditions( $id ) ),
                'edit_url'   => (string) $builder->get_edit_url( $id ),
            );
        }
        return $templates;
    }

    private static function list_keys( string $list ): array {
        $map  = call_user_func( array( self::LISTS[ $list ]['class'], self::LISTS[ $list ]['map'] ) );
        $keys = array_map( 'strval', array_keys( is_array( $map ) ? $map : array() ) );
        if ( 'widgets' === $list ) {
            $keys = array_values( array_diff( $keys, array( (string) call_user_func( array( self::WIDGETS, 'get_base_widget_key' ) ) ) ) );
        }
        return $keys;
    }

    private static function list_of( string $key ): string {
        foreach ( array_keys( self::LISTS ) as $list ) {
            if ( in_array( $key, self::list_keys( $list ), true ) ) {
                return $list;
            }
        }
        return 'widgets';
    }

    private static function stored_list( string $list ): array {
        $option = self::LISTS[ $list ]['option'];
        Stored_Option::forget( array( $option ) );
        $stored = get_option( $option, null );
        if ( is_array( $stored ) ) {
            return array_values( $stored );
        }
        Stored_Option::require_absent( $option, sprintf( '%s\'s stored %s switches could not be read as a list, so nothing was changed: saving over them would set every one of them. Call again; if it is refused again, save its %s screen once.', self::LABEL, rtrim( $list, 's' ), ucfirst( $list ) ) );
        return array();
    }
}
