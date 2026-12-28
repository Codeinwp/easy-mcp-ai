<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\Tools\Menus\Menu_Item_Meta_Writes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Menu_Item_Theme_Fields extends Compat_Shim {

    const ID = 'menu-item-theme-fields';

    const TOOLS = array( 'wp_create_menu_item', 'wp_delete_menu_item', 'wp_reorder_menu_items', 'wp_update_menu_item', 'wp_update_post_meta', 'wp_acf_update_fields', 'wp_aioseo_update_post_seo', 'wp_slimseo_update_post_seo', 'wp_rest_write' );

    const HOOK = 'wp_update_nav_menu_item';

    private $active = null;

    public function id() {
        return self::ID;
    }

    public function applies_to( $tool ) {
        return is_object( $tool ) && method_exists( $tool, 'get_name' ) && in_array( $tool->get_name(), self::TOOLS, true );
    }

    public function is_needed() {
        return (bool) has_action( self::HOOK );
    }

    public function enter( array $arguments = array(), $tool = null ) {
        if ( null !== $this->active ) {
            return null;
        }
        $arming         = new \stdClass();
        $arming->saving = array();
        $arming->begin  = static function ( $menu_id, $item_id = 0 ) use ( $arming ): void {
            $arming->saving[] = array( (int) get_current_blog_id(), (int) $item_id );
        };
        $arming->end    = static function () use ( $arming ): void {
            array_pop( $arming->saving );
        };
        $arming->keep   = static function ( $check, $item_id, $key, $value ) use ( $arming ) {
            return null === $check && self::blanks_a_field( $arming->saving, (int) $item_id, (string) $key, $value ) ? true : $check;
        };
        add_action( self::HOOK, $arming->begin, PHP_INT_MIN, 2 );
        add_action( self::HOOK, $arming->end, PHP_INT_MAX, 0 );
        add_filter( 'update_post_metadata', $arming->keep, PHP_INT_MAX, 4 );
        $this->active = $arming;
        return $arming;
    }

    private static function blanks_a_field( array $saving, int $item_id, string $key, $value ): bool {
        if ( '' !== $value || array( (int) get_current_blog_id(), $item_id ) !== end( $saving ) ) {
            return false;
        }
        if ( Menu_Item_Meta_Writes::ORPHAN_KEY === $key || in_array( $key, Menu_Item_Meta_Writes::CORE_KEYS, true ) ) {
            return false;
        }
        return ! in_array( get_post_meta( $item_id, $key, true ), array( '', array(), false, null ), true );
    }

    public function leave( $state = null ): void {
        if ( null === $state || $state !== $this->active ) {
            return;
        }
        remove_action( self::HOOK, $state->begin, PHP_INT_MIN );
        remove_action( self::HOOK, $state->end, PHP_INT_MAX );
        remove_filter( 'update_post_metadata', $state->keep, PHP_INT_MAX );
        $this->active = null;
    }
}
