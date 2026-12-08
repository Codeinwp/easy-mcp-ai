<?php

namespace Easy_MCP_AI\Meta\Providers;

use Easy_MCP_AI\Meta\Meta_Field_Provider;
use Easy_MCP_AI\Meta\Meta_Exposure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPBakery_Meta_Provider extends Meta_Field_Provider {

    const CSS_KEY = '_wpb_post_custom_css';

    public function get_group_slug() {
        return 'wpbakery';
    }

    public function get_label() {
        return 'WPBakery Page Builder';
    }

    public function get_key_prefixes() {
        return array( '_wpb_post_custom_' );
    }

    public function is_active() {
        return defined( 'WPB_VC_VERSION' ) || class_exists( 'Vc_Manager' );
    }

    public function needs_group(): bool {
        return false;
    }

    public function get_fields() {
        return array(
            self::CSS_KEY => array(
                'auth'        => __CLASS__ . '::page_settings_allowed',
                'type'        => 'string',
                'sanitize'    => __CLASS__ . '::css',
                'description' => 'WPBakery page Custom CSS (Page settings › Custom CSS), printed in the page\'s head. Plain CSS only: a value WPBakery\'s tag stripping would change (an HTML tag, or a "<" as in (width <= 600px)) is refused. An empty string clears it.',
            ),
        );
    }

    public static function page_settings_allowed( $user_id, $post_id, $key ) {
        unset( $key );
        return '' === self::page_settings_refusal( (int) $user_id, (int) $post_id );
    }

    public function edit_refusal( $key, $user_id, $post_id ) {
        $why = self::page_settings_refusal( (int) $user_id, (int) $post_id );
        return '' !== $why ? $why : parent::edit_refusal( $key, $user_id, $post_id );
    }

    private static function page_settings_refusal( int $user_id, int $post_id ): string {
        if ( ! function_exists( 'vc_user_access' ) || ! function_exists( 'vc_check_post_type' ) ) {
            return 'WPBakery Page Builder\'s Role Manager cannot be read on this site, so its Page settings are refused to everyone';
        }
        if ( get_current_user_id() !== $user_id ) {
            return 'WPBakery Page Builder\'s Role Manager answers for the signed-in user only';
        }
        try {
            $type = $post_id > 0 ? get_post_type( $post_id ) : Meta_Exposure::creating_post_type();
            if ( is_string( $type ) && ! vc_check_post_type( $type ) ) {
                return sprintf( 'WPBakery Page Builder is not enabled for the post type "%s" for your role, so it has no Page settings there; WPBakery › Role Manager › Post types sets it per role', $type );
            }
            if ( ! vc_user_access()->part( 'post_settings' )->can()->get() ) {
                return 'WPBakery Page Builder\'s Role Manager does not give your role "Page settings"';
            }
        } catch ( \Throwable $e ) {
            return 'WPBakery Page Builder\'s Role Manager could not be read';
        }
        return '';
    }

    public static function css( $value ) {
        return is_scalar( $value ) ? (string) $value : '';
    }

    public function value_refusal( $key, $value, $post_id ) {
        unset( $post_id );
        if ( self::CSS_KEY !== $key || ! is_string( $value ) ) {
            return '';
        }
        if ( wp_strip_all_tags( $value ) === trim( $value ) ) {
            return '';
        }
        return sprintf( '%s would not be stored as sent: WPBakery passes the CSS through wp_strip_all_tags(), which removes an HTML tag (such as <style>) and cuts the CSS at a "<" that could open one, as in the range query (width <= 600px). Send the CSS rules alone, and write a range query with min-width or max-width.', self::CSS_KEY );
    }
}
