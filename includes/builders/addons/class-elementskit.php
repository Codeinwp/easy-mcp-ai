<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementskit {

    const ID = 'elementskit';

    const LABEL = 'ElementsKit Lite';

    const OPTION = 'elementskit_options';

    const ELEMENTOR_DISABLED = 'elementor_disabled_elements';

    const LISTS = array(
        'widget'    => 'widget_list',
        'extension' => 'module_list',
    );

    const LOCK = Essential_Addons::LOCK;

    const LOCK_TTL = Essential_Addons::LOCK_TTL;

    const LOCK_WAIT = 10;
    const PLUGIN = '\\ElementsKit_Lite';

    const WIDGET_LIST = '\\ElementsKit_Lite\\Config\\Widget_List';

    const MODULE_LIST = '\\ElementsKit_Lite\\Config\\Module_List';

    const ELEMENT_MANAGER = '\\ElementsKit_Lite\\Compatibility\\Element_Manager\\Init';

    const WIDGET_MAP = '\\ElementsKit_Lite\\Compatibility\\Element_Manager\\Widget_Map';

    const PRO_DISABLED = 'pro-disabled';

    const TEMPLATE_TYPE = 'elementskit_template';

    const TEMPLATE_STATUSES = array( 'publish', 'future', 'draft', 'pending', 'private' );

    const TEMPLATE_LIMIT = 200;

    const CONDITION_KEYS = array( 'condition_a', 'condition_singular', 'condition_singular_id' );

    const LOADED = 'elementskit_lite/after_loaded';

    public static function is_active(): bool {
        return ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present()
            && did_action( self::LOADED ) > 0
            && class_exists( self::PLUGIN )
            && class_exists( self::WIDGET_LIST )
            && class_exists( self::MODULE_LIST )
            && class_exists( self::ELEMENT_MANAGER )
            && class_exists( self::WIDGET_MAP );
    }

    public static function version(): string {
        return is_callable( array( self::PLUGIN, 'version' ) ) ? (string) call_user_func( array( self::PLUGIN, 'version' ) ) : '';
    }

    public static function keys(): array {
        $names = (array) call_user_func( array( self::WIDGET_MAP, 'get' ) );
        $keys  = array();
        foreach ( array(
            'widget'    => self::WIDGET_LIST,
            'extension' => self::MODULE_LIST,
        ) as $kind => $list ) {
            foreach ( (array) call_user_func( array( $list, 'instance' ) )->get_list( 'optional' ) as $key => $config ) {
                $key = (string) $key;
                if ( self::PRO_DISABLED === ( $config['package'] ?? '' ) || isset( $keys[ $key ] ) || ( 'widget' === $kind && ! isset( $names[ $key ] ) ) ) {
                    continue;
                }
                $keys[ $key ] = $kind;
            }
        }
        return $keys;
    }

    public static function is_on( string $key ): bool {
        $kind    = self::keys()[ $key ] ?? 'widget';
        $options = get_option( self::OPTION, array() );
        $entry   = is_array( $options ) && is_array( $options[ self::LISTS[ $kind ] ] ?? null ) ? ( $options[ self::LISTS[ $kind ] ][ $key ] ?? null ) : null;
        return ! ( is_array( $entry ) && 'inactive' === ( $entry['status'] ?? null ) );
    }

    public static function widget_name( string $key ): string {
        return (string) ( ( (array) call_user_func( array( self::WIDGET_MAP, 'get' ) ) )[ $key ] ?? '' );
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
        return 'widget' === ( self::keys()[ $key ] ?? null ) && in_array( self::widget_name( $key ), Elementor_Addon_Packs::elementor_disabled(), true ) === $on;
    }

    public static function under_lock( callable $run ) {
        return Addon_Lock::run(
            self::LOCK,
            self::LOCK_TTL,
            self::LOCK_WAIT,
            static function () use ( $run ) {
                self::forget_cached();
                return $run();
            }
        );
    }

    public static function write( array $changes ): void {
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'nothing was changed' );
        self::forget_cached();
        $keys    = self::keys();
        $options = self::stored_options();
        foreach ( $changes as $key => $on ) {
            $list = self::LISTS[ $keys[ $key ] ];
            if ( ! is_array( $options[ $list ] ?? null ) ) {
                $options[ $list ] = array();
            }
            if ( ! is_array( $options[ $list ][ $key ] ?? null ) ) {
                $options[ $list ][ $key ] = self::config( $keys[ $key ], $key );
            }
            $options[ $list ][ $key ]['status'] = $on ? 'active' : 'inactive';
        }
        update_option( self::OPTION, $options );
        self::bring_elementor_in_step( $keys, $changes );
        $wrong = self::elementor_mismatches( $keys, $changes );
        if ( array() !== $wrong ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%s saved its switches, but its sync did not change Elementor\'s Element Manager list for %s, so Elementor still has %s switched the other way.', self::LABEL, implode( ', ', $wrong ), 1 === count( $wrong ) ? 'it' : 'them' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function stored_options(): array {
        $options = get_option( self::OPTION );
        if ( is_array( $options ) ) {
            return $options;
        }
        Stored_Option::require_absent(
            self::OPTION,
            sprintf( '%s\'s stored settings could not be read as a list, so nothing was changed: saving its switches over them would replace its other settings. Call again.', self::LABEL )
        );
        return array();
    }

    public static function templates_refusal(): ?string {
        if ( ! post_type_exists( self::TEMPLATE_TYPE ) ) {
            return 'ElementsKit\'s Header Footer module is not running on this site.';
        }
        return null;
    }

    public static function templates(): array {
        $posts     = get_posts(
            array(
                'post_type'        => self::TEMPLATE_TYPE,
                'post_status'      => self::TEMPLATE_STATUSES,
                'posts_per_page'   => self::TEMPLATE_LIMIT,
                'orderby'          => array(
                    'date' => 'DESC',
                    'ID'   => 'DESC',
                ),
                'suppress_filters' => true,
            )
        );
        $templates = array();
        foreach ( $posts as $post ) {
            $id         = (int) $post->ID;
            $conditions = array();
            foreach ( self::CONDITION_KEYS as $key ) {
                $conditions[ $key ] = (string) get_post_meta( $id, 'elementskit_template_' . $key, true );
            }
            $templates[] = array(
                'id'         => $id,
                'title'      => (string) $post->post_title,
                'type'       => (string) get_post_meta( $id, 'elementskit_template_type', true ),
                'status'     => (string) $post->post_status,
                'active'     => 'yes' === get_post_meta( $id, 'elementskit_template_activation', true ),
                'conditions' => $conditions,
                'edit_url'   => admin_url( 'post.php?post=' . $id . '&action=elementor' ),
            );
        }
        return $templates;
    }

    private static function config( string $kind, string $key ): array {
        $list   = 'widget' === $kind ? self::WIDGET_LIST : self::MODULE_LIST;
        $config = call_user_func( array( $list, 'instance' ) )->get_list( 'optional', $key );
        return is_array( $config ) ? $config : array();
    }

    private static function elementor_mismatches( array $keys, array $changes ): array {
        $disabled = Elementor_Addon_Packs::elementor_disabled();
        $wrong    = array();
        foreach ( $changes as $key => $on ) {
            if ( 'widget' === $keys[ $key ] && self::is_on( $key ) === $on && in_array( self::widget_name( $key ), $disabled, true ) === $on ) {
                $wrong[] = self::widget_name( $key );
            }
        }
        return $wrong;
    }

    private static function bring_elementor_in_step( array $keys, array $changes ): void {
        self::forget_cached();
        $disabled = Elementor_Addon_Packs::elementor_disabled();
        $list     = $disabled;
        foreach ( $changes as $key => $on ) {
            if ( 'widget' !== $keys[ $key ] || self::is_on( $key ) !== $on ) {
                continue;
            }
            $name = self::widget_name( $key );
            if ( $on ) {
                $list = array_values( array_diff( $list, array( $name ) ) );
            } elseif ( ! in_array( $name, $list, true ) ) {
                $list[] = $name;
            }
        }
        if ( $list !== $disabled ) {
            update_option( self::ELEMENTOR_DISABLED, $list );
        }
    }

    private static function forget_cached(): void {
        Stored_Option::forget( array( self::OPTION, self::ELEMENTOR_DISABLED ) );
    }
}
