<?php
namespace Easy_MCP_AI\Tools\Polylang;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Settings extends Base_Tool {

    use Polylang_Setup;

    const SETTINGS = array( 'force_lang', 'hide_default', 'rewrite', 'redirect_lang', 'browser', 'media_support', 'post_types', 'taxonomies', 'sync', 'domains' );

    public function get_name() {
        return 'wp_polylang_get_settings';
    }

    public function get_description() {
        return 'Reads Polylang\'s set-up: its languages (the default first; each with code, name, locale, rtl, flag_code, default, order, and how many of its published posts and of its terms are in it), its settings and how much content has no language yet. Returns { version, default_language (null while there is no language), languages, settings: { force_lang (1: a /code/ directory in the URL, 2: a subdomain, 3: a domain per language, 0: from the content), hide_default, rewrite, redirect_lang, browser, media_support, post_types, taxonomies (the custom ones translated; posts, pages, categories and tags always are), sync, domains }, without_language: { posts, terms } }. Requires Polylang 3.7 or later.';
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
            'properties' => new \stdClass(),
        );
    }

    public function execute( array $arguments ) {
        $this->require_polylang();
        $stored    = $this->rest_request( 'GET', '/pll/v1/settings' );
        $languages = $this->polylang_languages();
        $default   = null;
        foreach ( $languages as $language ) {
            if ( $language['default'] ) {
                $default = $language['code'];
            }
        }
        return array(
            'version'          => defined( 'POLYLANG_VERSION' ) ? (string) POLYLANG_VERSION : '',
            'default_language' => $default,
            'languages'        => $languages,
            'settings'         => array_intersect_key( is_array( $stored ) ? $stored : array(), array_flip( self::SETTINGS ) ),
            'without_language' => self::without_language(),
        );
    }

    public static function without_language(): array {
        $model = isset( \PLL()->model ) ? \PLL()->model : null;
        $found = is_object( $model ) && method_exists( $model, 'get_objects_with_no_lang' ) ? $model->get_objects_with_no_lang( -1 ) : false;
        return array(
            'posts' => is_array( $found ) ? count( (array) ( $found['posts'] ?? array() ) ) : 0,
            'terms' => is_array( $found ) ? count( (array) ( $found['terms'] ?? array() ) ) : 0,
        );
    }
}
