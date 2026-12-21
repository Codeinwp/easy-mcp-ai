<?php
namespace Easy_MCP_AI\Tools\JetEngine;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Admin_Ajax_Handler;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Profile_Builder {

    const MODULE = 'Jet_Engine\\Modules\\Profile_Builder\\Module';

    const OPTION = 'profile-builder';

    const SAVE_ACTION = 'jet_engine_save_settings';

    const NONCE_ACTION = 'jet-engine-profile-builder';

    const STRUCTURES = array(
        'account' => 'account_page_structure',
        'user'    => 'user_page_structure',
    );

    const GUEST_ROLE = 'jet-engine-guest';

    const NOT_LOGGED_IN_ACTIONS = array( 'login_redirect', 'page_redirect', 'template' );

    const NOT_ACCESSIBLE_ACTIONS = array( 'page_redirect', 'template' );

    const USER_PAGE_DEFAULT_ACTION = 'default';

    const USER_PAGE_REWRITES = array( 'login', 'user_nicename', 'id' );

    const TEMPLATE_MODES = array( 'rewrite', 'content' );

    const SUBPAGE_ACCESS = array( 'all', 'owner' );

    const SUBPAGE_DEFAULTS = array(
        'template' => '',
        'roles'    => array(),
        'hide'     => false,
        'access'   => 'all',
    );

    const TEXT_SETTINGS = array(
        'user_page_rewrite'                 => 'login',
        'template_mode'                     => 'rewrite',
        'not_logged_in_action'              => 'login_redirect',
        'not_logged_in_redirect'            => '',
        'not_accessible_action'             => 'page_redirect',
        'not_accessible_redirect'           => '',
        'user_page_not_logged_in_action'    => 'default',
        'user_page_not_logged_in_redirect'  => '',
        'user_page_not_accessible_action'   => 'default',
        'user_page_not_accessible_redirect' => '',
        'account_page_seo_title'            => '%pagetitle% %sep% %sitename%',
        'account_page_seo_desc'             => '',
        'user_page_seo_title'               => '%username% %sep% %sitename%',
        'user_page_seo_desc'                => '',
        'user_page_seo_image'               => '',
    );

    public static function present(): bool {
        return null !== self::settings();
    }

    private static function settings(): ?object {
        if ( ! function_exists( 'jet_engine' ) || ! class_exists( self::MODULE, false ) ) {
            return null;
        }
        $module   = call_user_func( array( self::MODULE, 'instance' ) );
        $settings = is_object( $module ) && isset( $module->settings ) ? $module->settings : null;
        return is_object( $settings ) ? $settings : null;
    }

    private static function require_settings( string ...$methods ): object {
        $settings = self::settings();
        if ( null === $settings ) {
            throw Detailed_Runtime_Error::fitted( 'This needs JetEngine with its Profile Builder module switched on (JetEngine › JetEngine › Modules). Nothing was read or changed.' );
        }
        foreach ( $methods as $method ) {
            if ( ! method_exists( $settings, $method ) ) {
                throw self::changed( 'Settings::' . $method . '()' );
            }
        }
        return $settings;
    }

    public static function stored(): array {
        \wp_cache_delete( 'alloptions', 'options' );
        \wp_cache_delete( 'notoptions', 'options' );
        \wp_cache_delete( self::OPTION, 'options' );
        $settings = self::settings();
        $default  = null !== $settings && isset( $settings->default_settings ) && is_array( $settings->default_settings ) ? $settings->default_settings : array();
        $stored   = \get_option( self::OPTION, $default );
        return is_array( $stored ) ? $stored : $default;
    }

    public static function template_types(): array {
        $sources = self::require_settings( 'get_search_post_types' )->get_search_post_types();
        $sources = is_array( $sources ) ? $sources : array();
        $search  = \apply_filters( 'jet-engine/profile-builder/settings/template-post-types', array_keys( $sources ) );
        $types   = array();
        foreach ( is_array( $search ) ? $search : array() as $type ) {
            if ( is_string( $type ) && '' !== $type ) {
                $types[ $type ] = isset( $sources[ $type ] ) && is_string( $sources[ $type ] ) ? $sources[ $type ] : $type;
            }
        }
        return $types;
    }

    public static function roles(): array {
        if ( ! function_exists( 'get_editable_roles' ) && defined( 'ABSPATH' ) && is_readable( ABSPATH . 'wp-admin/includes/user.php' ) ) {
            require_once ABSPATH . 'wp-admin/includes/user.php';
        }
        if ( ! class_exists( 'Jet_Engine_Tools', false ) || ! method_exists( 'Jet_Engine_Tools', 'get_user_roles_for_js' ) ) {
            throw self::changed( 'Jet_Engine_Tools::get_user_roles_for_js()' );
        }
        $roles = array();
        foreach ( (array) \Jet_Engine_Tools::get_user_roles_for_js() as $role ) {
            if ( is_array( $role ) && isset( $role['value'] ) && is_string( $role['value'] ) ) {
                $roles[ $role['value'] ] = isset( $role['label'] ) && is_string( $role['label'] ) ? $role['label'] : $role['value'];
            }
        }
        return $roles;
    }

    public static function subpage_roles(): array {
        $roles = self::roles();
        unset( $roles[ self::GUEST_ROLE ] );
        return isset( $roles['administrator'] ) ? $roles : array_merge( array( 'administrator' => 'Administrator' ), $roles );
    }

    public static function restriction_roles(): array {
        return array_merge( self::roles(), array( self::GUEST_ROLE => 'Guests (Not logged-in users)' ) );
    }

    public static function user_image_fields(): array {
        $fields = array();
        foreach ( (array) self::require_settings( 'get_user_image_fields' )->get_user_image_fields() as $option ) {
            $group = is_array( $option ) && isset( $option['options'] ) && is_array( $option['options'] ) ? $option['options'] : array( $option );
            foreach ( $group as $field ) {
                if ( is_array( $field ) && isset( $field['value'] ) && is_string( $field['value'] ) && '' !== $field['value'] ) {
                    $fields[ $field['value'] ] = isset( $field['label'] ) && is_string( $field['label'] ) ? $field['label'] : $field['value'];
                }
            }
        }
        return $fields;
    }

    public static function subpage_url( string $slug, string $page ): ?string {
        $url = self::require_settings( 'get_subpage_url' )->get_subpage_url( $slug, 'user' === $page ? 'single_user_page' : 'account_page' );
        return is_string( $url ) && '' !== $url ? $url : null;
    }

    public static function version(): string {
        $engine = function_exists( 'jet_engine' ) ? \jet_engine() : null;
        return is_object( $engine ) && method_exists( $engine, 'get_version' ) ? (string) $engine->get_version() : 'unknown';
    }

    public static function save( array $settings ): void {
        $object = self::require_settings( 'save_settings' );
        if ( false === \has_action( 'wp_ajax_' . self::SAVE_ACTION, array( $object, 'save_settings' ) ) ) {
            throw self::changed( 'its wp_ajax_' . self::SAVE_ACTION . ' handler' );
        }
        $post  = array(
            'action'   => self::SAVE_ACTION,
            '_nonce'   => \wp_create_nonce( self::NONCE_ACTION ),
            'settings' => \wp_slash( $settings ),
        );
        $hook  = 'wp_ajax_' . self::SAVE_ACTION;
        $reply = Admin_Ajax_Handler::run(
            static function () use ( $hook ): void {
                \do_action( $hook );
            },
            array(
                '_POST'    => $post,
                '_REQUEST' => array_merge( $_REQUEST, $post ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ),
            'JetEngine\'s Profile Builder save'
        );
        $json  = json_decode( $reply['output'], true );
        if ( ! $reply['replied'] || ! is_array( $json ) || ! isset( $json['success'] ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine\'s Profile Builder save did not answer with its reply, so whether it saved is unknown.%s It printed: "%s".', Post_Type_Tool_Hint::may_reach( 'wp_jetengine_get_profile_builder' ) ? ' Read the settings again with wp_jetengine_get_profile_builder.' : '', self::text( substr( $reply['output'], 0, 200 ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( true !== $json['success'] ) {
            $message = isset( $json['data']['message'] ) && is_string( $json['data']['message'] ) ? $json['data']['message'] : '';
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine refused the change: %s Nothing was changed.', '' === $message ? 'it gave no reason.' : rtrim( $message, '.' ) . '.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function changed( string $what ): \RuntimeException {
        return Detailed_Runtime_Error::fitted( sprintf( 'JetEngine %1$s no longer offers %2$s, which these tools were built against (JetEngine 3.9.2). Nothing was changed.', self::version(), $what ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function text( string $value ): string {
        return trim( (string) preg_replace( '/\s+/', ' ', \wp_strip_all_tags( $value ) ) );
    }
}
