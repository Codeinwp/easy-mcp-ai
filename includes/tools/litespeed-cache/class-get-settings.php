<?php

namespace Easy_MCP_AI\Tools\LiteSpeed_Cache;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Settings extends Base_Tool {

    use LiteSpeed_Tool;

    const TABS = array( 'css', 'js', 'html', 'media', 'vpi', 'media_excludes', 'localization', 'tuning', 'tuning_css', 'cache_excludes' );

    public function get_name() {
        return 'wp_litespeed_get_settings';
    }

    public function get_description() {
        return 'Reads LiteSpeed Cache\'s Page Optimization settings, the ones its LiteSpeed Cache › Page Optimization screen shows: CSS and JS minify, combine, defer and async, unique and critical CSS, font display, HTML minify, DNS prefetch, Google Fonts and emoji, lazy loading of images and iframes and its excludes, placeholders, viewport images, localization and the tuning excludes; and, in the tab `cache_excludes`, two lists of its Cache › Excludes screen: Do Not Cache URIs (cache-exc) and Do Not Cache Query Strings (cache-exc_qs). LiteSpeed adds its own predefined URIs to the first, and its Force Cache URIs win over both. Optional: `tab` (css, js, html, media, vpi, media_excludes, localization, tuning, tuning_css or cache_excludes) and `ids` (LiteSpeed\'s own setting ids, e.g. optm-css_min). Returns { version, tested_version, quic_cloud_connected, advice, tabs: { <tab>: [{ id, label, kind, value, min?, max?, choices?: [{ value, label }], roles?, stored?, overridden_by?, needs_quic_cloud? }] } }. `kind` is switch (true or false), choice (the `value` of one of `choices`), number (within `min` and `max` where the screen states them), text, lines (a list) or roles (role slugs from `roles`). `value` is what LiteSpeed uses; `stored` appears when that differs from the saved value, and `overridden_by` says why (constant, primary_site, full_page_optimization, filter, forced). A setting with `needs_quic_cloud` does nothing until QUIC.cloud is connected.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_litespeed_update_settings' ) ? ' Change settings with wp_litespeed_update_settings.' : '' ) . ' Requires LiteSpeed Cache active and the manage_options capability, as LiteSpeed\'s settings screen does.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'tab' => array(
                    'type'        => 'string',
                    'enum'        => self::TABS,
                    'description' => 'Only the settings of this tab: one of the Page Optimization screen\'s, or cache_excludes. Default: every tab.',
                ),
                'ids' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Only these settings, by LiteSpeed\'s own ids (e.g. optm-css_min, media-lazy_exc). Default: every setting.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        LiteSpeed_Settings::require_available();
        $tabs = array();
        if ( isset( $arguments['tab'] ) ) {
            if ( ! is_string( $arguments['tab'] ) || ! isset( LiteSpeed_Settings::TABS[ $arguments['tab'] ] ) ) {
                throw new \InvalidArgumentException( sprintf( 'tab must be one of %s.', implode( ', ', array_keys( LiteSpeed_Settings::TABS ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $tabs = array( $arguments['tab'] );
        }
        $ids = array();
        if ( isset( $arguments['ids'] ) ) {
            if ( ! is_array( $arguments['ids'] ) || array_values( $arguments['ids'] ) !== $arguments['ids'] ) {
                throw new \InvalidArgumentException( 'ids must be a list of LiteSpeed setting ids, e.g. ["optm-css_min"].' );
            }
            foreach ( $arguments['ids'] as $id ) {
                if ( ! is_string( $id ) || null === LiteSpeed_Settings::tab_of( $id ) ) {
                    throw new \InvalidArgumentException( sprintf( '"%s" is not a setting this tool covers. Call without ids to list them.', is_scalar( $id ) ? (string) $id : gettype( $id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $ids[] = $id;
            }
        }
        return LiteSpeed_Settings::read( $tabs, $ids );
    }
}
