<?php
namespace Easy_MCP_AI\Tools\Polylang;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Settings extends Base_Tool {

    use Polylang_Setup;

    const SYNC = array( 'taxonomies', 'post_meta', 'comment_status', 'ping_status', 'sticky_posts', 'post_date', 'post_format', 'post_parent', '_wp_page_template', 'menu_order', '_thumbnail_id' );

    const SWITCHES = array( 'hide_default', 'rewrite', 'redirect_lang', 'browser', 'media_support' );

    public function get_name() {
        return 'wp_polylang_update_settings';
    }

    public function get_description() {
        return 'Changes Polylang\'s settings; only the ones sent change. Optional: `default_language` (a language code), `force_lang` (how a URL names its language: 1 a /code/ directory, 2 a subdomain, 3 a domain per language, with `domains`), `hide_default`, `rewrite`, `redirect_lang`, `browser`, `media_support` (booleans), `post_types` and `taxonomies` (the whole list of custom post types and taxonomies to translate; posts, pages, categories and tags always are), `sync` (what Polylang copies between translations), `domains` ({ code: URL }). A post type or taxonomy Polylang cannot translate is refused. Returns { changed, settings, default_language } as Polylang reads them afterwards.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        $properties = array(
            'default_language' => array(
                'type'        => 'string',
                'description' => 'Code of the language that becomes the default' . ( Post_Type_Tool_Hint::may_describe( 'wp_polylang_get_settings' ) ? ' (wp_polylang_get_settings lists them).' : '.' ),
            ),
            'force_lang'       => array(
                'type'        => 'integer',
                'minimum'     => 0,
                'maximum'     => 3,
                'description' => 'How a URL names its language: 1 a /code/ directory, 2 a subdomain, 3 a domain per language (set `domains` too), 0 from the content (only where Polylang still offers it).',
            ),
            'post_types'       => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'string' ),
                'description' => 'The whole list of custom post types to translate; one left out is no longer translated.',
            ),
            'taxonomies'       => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'string' ),
                'description' => 'The whole list of custom taxonomies to translate; one left out is no longer translated.',
            ),
            'sync'             => array(
                'type'        => 'array',
                'items'       => array(
                    'type' => 'string',
                    'enum' => self::SYNC,
                ),
                'description' => 'The whole list of what Polylang copies from a post to its translations.',
            ),
            'domains'          => array(
                'type'        => 'object',
                'description' => 'With force_lang 3: { language code: URL }, each value a URL string. Polylang requests each URL to check it.',
            ),
        );
        $notes = array(
            'hide_default'  => 'true: no language code in the URLs of the default language.',
            'rewrite'       => 'true: /en/ rather than /language/en/ in the URL.',
            'redirect_lang' => 'true: the home page redirects to the language\'s own home page.',
            'browser'       => 'true: a first visit is shown in the browser\'s language.',
            'media_support' => 'true: media files get a language and translations.',
        );
        foreach ( self::SWITCHES as $name ) {
            $properties[ $name ] = array(
                'type'        => 'boolean',
                'description' => $notes[ $name ],
            );
        }
        return array(
            'type'       => 'object',
            'properties' => $properties,
        );
    }

    public function precheck( array $arguments ): void {
        $this->require_polylang();
        $this->checked_params( $arguments );
    }

    public function execute( array $arguments ) {
        $this->require_polylang();
        $params = $this->checked_params( $arguments );
        $loaded = self::polylang_options();
        $error  = null;
        try {
            $this->rest_request( 'POST', '/pll/v1/settings', $params );
        } catch ( \RuntimeException $e ) {
            $error = $e;
        }
        $saved   = self::save_polylang_options( $loaded, array_keys( $params ) );
        $after   = $this->rest_request( 'GET', '/pll/v1/settings' );
        $changed = array();
        foreach ( array_keys( $params ) as $name ) {
            if ( in_array( $name, $saved['changed'], true ) && ! in_array( $name, $saved['unsaved'], true ) ) {
                $changed[] = 'default_lang' === $name ? 'default_language' : $name;
            }
        }
        $refusal = self::save_refusal(
            $saved,
            null === $error ? '%2$s %1$s' : '%2$s Polylang also answered: ' . str_replace( '%', '%%', $error->getMessage() ) . ' %1$s',
            array() === $changed ? 'Nothing else was changed.' : 'These settings were stored: ' . implode( ', ', $changed ) . '.',
            $error
        );
        if ( null !== $refusal ) {
            throw $refusal;
        }
        if ( null !== $error ) {
            throw Detailed_Runtime_Error::fitted(
                sprintf(
                    'Polylang answered: %1$s %2$s',
                    $error->getMessage(),
                    array() === $changed ? 'Nothing was changed.' : 'It stored these settings all the same: ' . implode( ', ', $changed ) . '.'
                ),
                $error
            );
        }
        return array(
            'changed'          => array() !== $changed,
            'settings'         => array_intersect_key( $after, array_flip( Get_Settings::SETTINGS ) ),
            'default_language' => isset( $after['default_lang'] ) && '' !== $after['default_lang'] ? (string) $after['default_lang'] : null,
        );
    }

    private function checked_params( array $arguments ): array {
        $params = self::params( $arguments );
        if ( isset( $params['default_lang'] ) ) {
            $this->polylang_language( (string) $params['default_lang'], 'default_language' );
        }
        return $params;
    }

    private static function params( array $arguments ): array {
        $params = array();
        foreach ( array_merge( array( 'force_lang', 'post_types', 'taxonomies', 'sync', 'domains' ), self::SWITCHES ) as $name ) {
            if ( array_key_exists( $name, $arguments ) && null !== $arguments[ $name ] ) {
                $params[ $name ] = $arguments[ $name ];
            }
        }
        if ( isset( $arguments['default_language'] ) && '' !== $arguments['default_language'] ) {
            $params['default_lang'] = $arguments['default_language'];
        }
        if ( array() === $params ) {
            throw new \InvalidArgumentException( 'Send at least one setting to change' . ( Post_Type_Tool_Hint::may_reach( 'wp_polylang_get_settings' ) ? ' (wp_polylang_get_settings shows them)' : '' ) . '. Nothing was changed.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( isset( $params['post_types'] ) ) {
            self::refuse_untranslatable( $params['post_types'], array_keys( get_post_types( array( '_builtin' => false ) ) ), 'post_types', 'custom post type' );
        }
        if ( isset( $params['taxonomies'] ) ) {
            $own = function_exists( 'get_taxonomies' ) ? array_keys( get_taxonomies( array( '_pll' => true ) ) ) : array();
            self::refuse_untranslatable( $params['taxonomies'], array_values( array_diff( array_keys( get_taxonomies( array( '_builtin' => false ) ) ), $own ) ), 'taxonomies', 'custom taxonomy' );
        }
        return $params;
    }

    private static function refuse_untranslatable( $names, array $allowed, string $argument, string $kind ): void {
        foreach ( is_array( $names ) ? $names : array() as $name ) {
            if ( ! is_string( $name ) || ! in_array( $name, $allowed, true ) ) {
                $always = in_array( $name, array( 'post', 'page', 'category', 'post_tag' ), true ) ? ' Polylang always translates it, so leave it out.' : '';
                throw Detailed_Runtime_Error::for_validation(
                    sprintf( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                        '%1$s: %2$s is not a %3$s Polylang can translate on this site (%4$s).%5$s Nothing was changed.',
                        $argument,
                        is_string( $name ) ? '"' . $name . '"' : 'that value',
                        $kind,
                        array() === $allowed ? 'there is none' : 'it can: ' . implode( ', ', $allowed ),
                        $always
                    )
                );
            }
        }
    }
}
