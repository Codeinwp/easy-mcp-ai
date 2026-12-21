<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Definition extends Definition_Tool {

    const CREATABLE = array( 'post_type', 'taxonomy', 'meta_box', 'options_page', 'relation', 'query', 'content_type', 'admin_page', 'glossary' );

    const ADVANCED_DEFAULTS = array(
        'post_type' => array(
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'show_in_nav_menus'  => true,
            'show_in_rest'       => true,
            'query_var'          => true,
            'rewrite'            => true,
            'has_archive'        => true,
            'supports'           => array( 'title', 'editor' ),
        ),
        'taxonomy'  => array(
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'show_in_nav_menus'  => true,
            'show_in_rest'       => true,
            'rewrite'            => true,
        ),
    );

    public function get_name() {
        return 'wp_jetengine_create_definition';
    }

    public function get_description() {
        return 'Creates a JetEngine definition (post type, taxonomy, meta box, options page, relation, query, Custom Content Type, admin page or glossary) through JetEngine\'s own route, which checks and stores it as its own screen does. `settings` uses JetEngine\'s own keys'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_get_definition' ) ? ', the shape wp_jetengine_get_definition returns for an existing one' : '' )
            . ': a post type or taxonomy needs general_settings.name and .slug (a taxonomy also general_settings.object_type, its post types), a Custom Content Type general_settings.name and .slug, a meta box general_settings.name and .object_type (post, taxonomy or user) with allowed_post_type, allowed_tax or allowed_user_screens, a relation parent_object and child_object (posts::<type>, terms::<taxonomy>, mix::users or cct::<slug>) and type (one_to_one, one_to_many or many_to_many). Switches a new post type or taxonomy leaves out in advanced_settings (public, show_ui, show_in_rest and the rest) start on, and a post type\'s supports as title and editor, as on JetEngine\'s screen. An SQL query, or a query whose REST endpoint no role or capability restricts, is refused. A new post type, taxonomy or relation is registered from the next request. Returns { created, kind, id, settings, adjusted }; adjusted lists values JetEngine stored in another form. Requires JetEngine and manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'kind'     => self::kind_property( self::CREATABLE ),
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'JetEngine\'s settings for it, with JetEngine\'s own keys.',
                ),
            ),
            'required'   => array( 'kind', 'settings' ),
        );
    }

    public function execute( array $arguments ) {
        $kind     = self::kind( $arguments, self::CREATABLE );
        $settings = self::settings_argument( $arguments, true );
        if ( 'query' === $kind ) {
            self::require_safe_query( $settings );
        }
        return $this->while_locked(
            function () use ( $kind, $settings ): array {
                self::clear_caches();
                return $this->create( $kind, $settings );
            }
        );
    }

    private function create( string $kind, array $settings ): array {
        if ( 'glossary' === $kind ) {
            $id = (string) self::save_glossary( $settings, null );
        } else {
            $answer = $this->call( 'POST', self::route( $kind, 'add' ), self::to_payload( $kind, self::with_defaults( $kind, $settings ) ) );
            $id     = is_scalar( $answer['item_id'] ?? null ) ? (string) $answer['item_id'] : '';
            if ( '' === $id || '0' === $id ) {
                throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine answered that it created the %s without naming it, so whether it did is unknown.%s', self::KINDS[ $kind ]['label'], self::list_hint( $kind ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $after = $this->read( $kind, self::require_definition( $kind, $id ) );
        return array(
            'created'  => true,
            'kind'     => $kind,
            'id'       => $id,
            'settings' => $after,
            'adjusted' => self::adjusted( $settings, $after ),
        );
    }

    private static function with_defaults( string $kind, array $settings ): array {
        if ( ! isset( self::ADVANCED_DEFAULTS[ $kind ] ) ) {
            return $settings;
        }
        $sent                          = is_array( $settings['advanced_settings'] ?? null ) ? $settings['advanced_settings'] : array();
        $settings['advanced_settings'] = $sent + self::ADVANCED_DEFAULTS[ $kind ];
        return $settings;
    }
}
