<?php
namespace Easy_MCP_AI\Tools\JetEngine;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Profile_Builder extends Base_Tool {

    use JetEngine_Tool;

    const PAGE_SETTINGS = array( 'account_page', 'users_page', 'single_user_page' );

    const TEMPLATE_SETTINGS = array( 'not_logged_in_template', 'not_accessible_template', 'user_page_not_logged_in_template', 'user_page_not_accessible_template' );

    const SWITCH_SETTINGS = array( 'enable_users_page', 'enable_single_user_page', 'force_template_rewrite', 'disable_admin_bar', 'restrict_admin_access' );

    public function get_name() {
        return 'wp_jetengine_get_profile_builder';
    }

    public function get_description() {
        return 'Reads JetEngine\'s Profile Builder (JetEngine › Profile Builder): the Account, Users and Single User pages, what each page does for visitors who are not logged in and for users without a subpage\'s role (an action, a redirect URL or a fallback template), the SEO titles, wp-admin access, the posts restrictions, and both subpage lists. Each subpage has its id, position, title, slug, template (id, title, type, status, offered), roles (empty means every logged-in user), hide (from the profile menu), access on the Single User page (all or owner) and URL. JetEngine has no redirect per subpage: a user outside a subpage\'s roles gets the page\'s not_accessible action. Returns { settings, subpages: { account, user }, choices: { template_types, subpage_roles, restriction_roles, admin_access_roles, user_page_seo_image, actions } }; settings use the names ' . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_update_profile_builder' ) ? 'wp_jetengine_update_profile_builder' : 'the settings update' ) . ' takes. Requires JetEngine with its Profile Builder module on, and manage_options.';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => new \stdClass(),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        self::require_profile_builder();
        $stored = Profile_Builder::stored();
        $types  = Profile_Builder::template_types();
        $roles  = Profile_Builder::roles();
        return array(
            'settings' => self::settings_view( $stored, $types ),
            'subpages' => array(
                'account' => self::subpages_view( $stored, 'account', $types ),
                'user'    => self::subpages_view( $stored, 'user', $types ),
            ),
            'choices'  => array(
                'template_types'      => $types,
                'subpage_roles'       => Profile_Builder::subpage_roles(),
                'restriction_roles'   => Profile_Builder::restriction_roles(),
                'admin_access_roles'  => array_diff_key( $roles, array_flip( array( 'administrator', Profile_Builder::GUEST_ROLE ) ) ),
                'user_page_seo_image' => Profile_Builder::user_image_fields(),
                'actions'             => array(
                    'not_logged_in'           => Profile_Builder::NOT_LOGGED_IN_ACTIONS,
                    'not_accessible'          => Profile_Builder::NOT_ACCESSIBLE_ACTIONS,
                    'user_page_not_logged_in' => array_merge( array( Profile_Builder::USER_PAGE_DEFAULT_ACTION ), Profile_Builder::NOT_LOGGED_IN_ACTIONS ),
                    'user_page_not_accessible' => array_merge( array( Profile_Builder::USER_PAGE_DEFAULT_ACTION ), Profile_Builder::NOT_ACCESSIBLE_ACTIONS ),
                    'user_page_rewrite'       => Profile_Builder::USER_PAGE_REWRITES,
                    'template_mode'           => Profile_Builder::TEMPLATE_MODES,
                ),
            ),
        );
    }

    private static function settings_view( array $stored, array $types ): array {
        $view = array();
        foreach ( self::PAGE_SETTINGS as $key ) {
            $id           = self::stored_id( $stored[ $key ] ?? '' );
            $view[ $key ] = 0 === $id ? null : array(
                'id'    => $id,
                'title' => (string) \get_the_title( $id ),
            );
        }
        foreach ( self::SWITCH_SETTINGS as $key ) {
            $view[ $key ] = self::switch_on( $stored[ $key ] ?? false );
        }
        foreach ( Profile_Builder::TEXT_SETTINGS as $key => $default ) {
            $view[ $key ] = isset( $stored[ $key ] ) && is_scalar( $stored[ $key ] ) ? (string) $stored[ $key ] : $default;
        }
        foreach ( self::TEMPLATE_SETTINGS as $key ) {
            $view[ $key ] = self::template_view( self::stored_id( $stored[ $key ] ?? '' ), $types );
        }
        $view['admin_access_roles'] = self::text_list( $stored['admin_access_roles'] ?? array() );
        $view['posts_restrictions'] = array();
        foreach ( is_array( $stored['posts_restrictions'] ?? null ) ? $stored['posts_restrictions'] : array() as $rule ) {
            if ( is_array( $rule ) ) {
                $view['posts_restrictions'][] = array(
                    'role'          => self::text_list( $rule['role'] ?? array() ),
                    'post_type'     => self::text_list( $rule['post_type'] ?? array() ),
                    'limit'         => isset( $rule['limit'] ) && is_scalar( $rule['limit'] ) ? absint( $rule['limit'] ) : 0,
                    'error_message' => isset( $rule['error_message'] ) && is_scalar( $rule['error_message'] ) ? (string) $rule['error_message'] : '',
                );
            }
        }
        return $view;
    }

    private static function subpages_view( array $stored, string $page, array $types ): array {
        $items = $stored[ Profile_Builder::STRUCTURES[ $page ] ] ?? array();
        $view  = array();
        foreach ( is_array( $items ) ? array_values( $items ) : array() as $index => $item ) {
            if ( is_array( $item ) ) {
                $view[] = self::subpage_view( $item, $page, $index + 1, $types );
            }
        }
        return $view;
    }
}
