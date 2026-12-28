<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Builders\Elementor_Template_Meta;
use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\Tools\Dynamic_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Conditions_Cache extends Compat_Shim {

    const TOOLS = array( 'wp_update_post_meta', 'wp_delete_post_meta', 'wp_duplicate_post', 'wp_republish_post', 'wp_restore_revision', 'wp_create_cpt_item', 'wp_update_cpt_item', 'wp_rest_write', 'wp_cli_run', 'wp_elementor_update_popup', 'wp_elementor_save_theme_template' );

    const PUBLISH_ABILITY = 'elementor/publish-document';

    const HOOKS = array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' );

    private $changed = null;

    public function id() {
        return 'elementor-conditions-cache';
    }

    public function applies_to( $tool ) {
        if ( $tool instanceof Dynamic_Tool && null !== $tool->get_ability() ) {
            return self::PUBLISH_ABILITY === $tool->get_ability();
        }
        return is_object( $tool ) && method_exists( $tool, 'get_name' ) && in_array( $tool->get_name(), self::TOOLS, true );
    }

    public function is_needed() {
        return null === $this->changed && class_exists( '\\ElementorPro\\Modules\\ThemeBuilder\\Module' );
    }

    public function enter( array $arguments = array(), $tool = null ) {
        $this->changed = false;
        foreach ( self::HOOKS as $hook ) {
            add_action( $hook, array( $this, 'note' ), 10, 3 );
        }
        add_action( 'transition_post_status', array( $this, 'note_published' ), 10, 3 );
        return null;
    }

    public function note( $meta_id, $post_id, $meta_key ): void {
        if ( Elementor_Template_Meta::CONDITIONS === Elementor_Template_Meta::table_key( (string) $meta_key ) ) {
            $this->changed = true;
        }
    }

    public function note_published( $new_status, $old_status, $post ): void {
        if ( 'publish' === $new_status && 'publish' !== $old_status && array() !== get_post_meta( (int) $post->ID, Elementor_Template_Meta::CONDITIONS ) ) {
            $this->changed = true;
        }
    }

    public function leave( $state = null ): void {
        foreach ( self::HOOKS as $hook ) {
            remove_action( $hook, array( $this, 'note' ), 10 );
        }
        remove_action( 'transition_post_status', array( $this, 'note_published' ), 10 );
        $changed       = true === $this->changed;
        $this->changed = null;
        if ( ! $changed ) {
            return;
        }
        add_filter( 'elementor/theme/conditions/cache/regenerate/query_args', array( $this, 'leave_out_unreadable' ), PHP_INT_MAX );
        try {
            \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->get_cache()->regenerate();
        } finally {
            remove_filter( 'elementor/theme/conditions/cache/regenerate/query_args', array( $this, 'leave_out_unreadable' ), PHP_INT_MAX );
        }
    }

    public function leave_out_unreadable( $args ) {
        $unreadable = array();
        foreach ( get_posts( array_merge( $args, array( 'post_status' => 'any' ) ) ) as $post_id ) {
            if ( ! Elementor_Template_Meta::readable_conditions( get_post_meta( (int) $post_id, Elementor_Template_Meta::CONDITIONS, true ) ) ) {
                $unreadable[] = (int) $post_id;
            }
        }
        if ( array() !== $unreadable ) {
            $args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), $unreadable );
        }
        return $args;
    }
}
