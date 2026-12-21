<?php

namespace Easy_MCP_AI\Tools\W3_Total_Cache;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Settings extends Base_Tool {

    use W3TC_Tool;

    public function get_name() {
        return 'wp_w3tc_get_settings';
    }

    public function get_description() {
        return 'Reads W3 Total Cache\'s caching settings: the General Settings switches and methods (Page Cache and its method, e.g. Disk: Enhanced; Minify and its Auto or Manual mode; Database Cache; Object Cache; Browser Cache) and the Browser Cache screen\'s settings for each file type (cssjs: CSS and JS, html: HTML and XML, other: media and other files): Last-Modified, Expires and its lifetime, Cache-Control and its policy, ETag, the W3 Total Cache header, gzip and Brotli compression, and the static file options. Optional: `section` (general or browser_cache). Returns { version, tested_version, pro, server, rules_file, rules_writable, pending, sections: { <section>: [{ key, label, kind, value, choices?: [{ value, label, available, why? }], stored?, overridden_by? }] } }. `key` is W3 Total Cache\'s own config key (e.g. pgcache.engine); `kind` is switch (true or false), number (seconds) or choice (the `value` of an available choice). `value` is what W3 Total Cache uses; for objectcache.enabled, the one setting W3 Total Cache reads through its w3tc_config_item_ filter, `stored` and `overridden_by: filter` appear when a filter decides it. `rules_writable` false means W3 Total Cache cannot write its server rules to `rules_file`, so a change that needs them stays saved but unused until a person adds them. `pending` lists W3 Total Cache\'s own notes: empty_static_files_cache, empty_page_cache, reload_nginx.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_w3tc_update_settings' ) ? ' Change settings with wp_w3tc_update_settings.' : '' ) . ' Requires W3 Total Cache active on a single site and the manage_options capability, as its settings screens do.';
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
                'section' => array(
                    'type'        => 'string',
                    'enum'        => array_keys( W3TC_Settings::SECTIONS ),
                    'description' => 'Only this section: general (General Settings) or browser_cache (the Browser Cache screen). Default: both.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        $sections = array();
        if ( isset( $arguments['section'] ) ) {
            if ( ! is_string( $arguments['section'] ) || ! isset( W3TC_Settings::SECTIONS[ $arguments['section'] ] ) ) {
                throw new \InvalidArgumentException( sprintf( 'section must be one of %s.', implode( ', ', array_keys( W3TC_Settings::SECTIONS ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $sections = array( $arguments['section'] );
        }
        W3TC_Settings::require_available();
        return W3TC_Settings::read( $sections );
    }
}
