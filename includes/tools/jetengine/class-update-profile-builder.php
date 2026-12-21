<?php
namespace Easy_MCP_AI\Tools\JetEngine;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Profile_Builder extends Profile_Builder_Write {

    const PAGES = array( 'account_page', 'users_page', 'single_user_page' );

    const SWITCHES = array( 'enable_users_page', 'enable_single_user_page', 'force_template_rewrite', 'disable_admin_bar', 'restrict_admin_access' );

    const TEXTS = array( 'account_page_seo_title', 'account_page_seo_desc', 'user_page_seo_title', 'user_page_seo_desc' );

    const REDIRECTS = array( 'not_logged_in_redirect', 'not_accessible_redirect', 'user_page_not_logged_in_redirect', 'user_page_not_accessible_redirect' );

    const TEMPLATES = array( 'not_logged_in_template', 'not_accessible_template', 'user_page_not_logged_in_template', 'user_page_not_accessible_template' );

    public function get_name() {
        return 'wp_jetengine_update_profile_builder';
    }

    public function get_description() {
        return 'Changes JetEngine\'s Profile Builder settings, as JetEngine › Profile Builder saves them, through JetEngine\'s own save. Send only what changes; everything else stays as stored. Covers the Account, Users and Single User pages, how a user is named in a Single User URL, the template mode, the admin bar and wp-admin access, the SEO texts, the posts restrictions, and per page what happens to visitors who are not logged in and to users outside a subpage\'s roles: an action (login_redirect, page_redirect, template; default on the Single User page shows it as is), a redirect URL and a fallback template. JetEngine has no redirect per subpage. Pages are published page IDs; templates are IDs of published templates JetEngine offers (listing items, and Elementor or Bricks templates while active), 0 for none.' . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_get_profile_builder' ) ? ' Read the current values and choices with wp_jetengine_get_profile_builder.' : '' ) . ' Returns { updated, changed: [{ key, before, after }], unchanged: [keys] }; updated is false when everything sent was already so. Requires manage_options.';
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
        $properties = array();
        foreach ( self::PAGES as $key ) {
            $properties[ $key ] = array(
                'type'        => 'integer',
                'minimum'     => 0,
                'description' => 'A published page\'s ID, or 0 for none.',
            );
        }
        $properties['account_page']['description']     = 'The Account page: a published page\'s ID, or 0 for none.';
        $properties['users_page']['description']       = 'The Users page (needs enable_users_page): a published page\'s ID, or 0.';
        $properties['single_user_page']['description'] = 'The Single User page (needs enable_single_user_page): a published page\'s ID, or 0.';
        foreach ( self::SWITCHES as $key ) {
            $properties[ $key ] = array( 'type' => 'boolean' );
        }
        $properties['force_template_rewrite']['description'] = 'Use the page\'s own content when a subpage has no template (template_mode rewrite).';
        $properties['disable_admin_bar']['description']      = 'Hide the admin bar for users without manage_options.';
        $properties['restrict_admin_access']['description']  = 'Keep wp-admin to administrators and admin_access_roles.';
        $properties['user_page_rewrite']                      = array(
            'type'        => 'string',
            'enum'        => Profile_Builder::USER_PAGE_REWRITES,
            'description' => 'How a Single User page URL names the user.',
        );
        $properties['template_mode']                          = array(
            'type' => 'string',
            'enum' => Profile_Builder::TEMPLATE_MODES,
        );
        $properties['admin_access_roles']                     = array(
            'type'        => 'array',
            'items'       => array( 'type' => 'string' ),
            'description' => 'Role slugs besides administrators allowed into wp-admin while restrict_admin_access is on.',
        );
        $actions = array(
            'not_logged_in'            => Profile_Builder::NOT_LOGGED_IN_ACTIONS,
            'not_accessible'           => Profile_Builder::NOT_ACCESSIBLE_ACTIONS,
            'user_page_not_logged_in'  => array_merge( array( Profile_Builder::USER_PAGE_DEFAULT_ACTION ), Profile_Builder::NOT_LOGGED_IN_ACTIONS ),
            'user_page_not_accessible' => array_merge( array( Profile_Builder::USER_PAGE_DEFAULT_ACTION ), Profile_Builder::NOT_ACCESSIBLE_ACTIONS ),
        );
        foreach ( $actions as $prefix => $allowed ) {
            $who  = false !== strpos( $prefix, 'not_logged_in' ) ? 'visitors who are not logged in' : 'users outside a subpage\'s roles';
            $page = 0 === strpos( $prefix, 'user_page' ) ? 'Single User page' : 'Account page';
            $properties[ $prefix . '_action' ]   = array(
                'type'        => 'string',
                'enum'        => $allowed,
                'description' => sprintf( 'What the %1$s does for %2$s.', $page, $who ),
            );
            $properties[ $prefix . '_redirect' ] = array(
                'type'        => 'string',
                'description' => 'The URL page_redirect sends them to; empty for the home page.',
            );
            $properties[ $prefix . '_template' ] = array(
                'type'        => 'integer',
                'minimum'     => 0,
                'description' => 'The template the template action shows, or 0 for none.',
            );
        }
        foreach ( self::TEXTS as $key ) {
            $properties[ $key ] = array(
                'type'        => 'string',
                'description' => 'Text; JetEngine\'s %macros% are replaced when shown.',
            );
        }
        $properties['user_page_seo_image'] = array(
            'type'        => 'string',
            'description' => 'A JetEngine user media field for the Single User page\'s image, or empty for none.',
        );
        $properties['posts_restrictions'] = array(
            'type'        => 'array',
            'description' => 'Replaces every rule: how many posts each role may add through JetEngine\'s forms.',
            'items'       => array(
                'type'       => 'object',
                'properties' => array(
                    'role'          => array(
                        'type'        => 'array',
                        'items'       => array( 'type' => 'string' ),
                        'description' => 'Role slugs; jet-engine-guest for visitors.',
                    ),
                    'post_type'     => array(
                        'type'        => 'array',
                        'items'       => array( 'type' => 'string' ),
                        'description' => 'Post types; empty for every type.',
                    ),
                    'limit'         => array(
                        'type'        => 'integer',
                        'minimum'     => 0,
                        'description' => '0 for no limit.',
                    ),
                    'error_message' => array( 'type' => 'string' ),
                ),
                'required'   => array( 'role' ),
            ),
        );
        return array(
            'type'       => 'object',
            'properties' => $properties,
            'required'   => array(),
        );
    }

    protected function plan( array $stored, array $arguments ): array {
        $values = array();
        foreach ( array_keys( $this->get_input_schema()['properties'] ) as $key ) {
            if ( isset( $arguments[ $key ] ) ) {
                $values[ $key ] = $this->value( $key, $arguments[ $key ], $stored );
            }
        }
        if ( array() === $values ) {
            throw Detailed_Runtime_Error::for_validation( 'Send at least one setting to change. Nothing was changed.' );
        }
        $settings = $stored;
        $written  = array();
        foreach ( $values as $key => $value ) {
            if ( array_key_exists( $key, $stored ) || self::canonical( $value ) !== self::canonical( self::applied( $stored, $key ) ) ) {
                $settings[ $key ] = $value;
                $written[ $key ]  = $value;
            }
        }
        return array(
            'settings' => $settings,
            'expect'   => $written,
            'report'   => array_keys( $values ),
        );
    }

    private function value( string $key, $value, array $stored ) {
        if ( in_array( $key, self::PAGES, true ) ) {
            return self::page_value( $value, $key );
        }
        if ( in_array( $key, self::SWITCHES, true ) ) {
            return self::boolean_arg( array( $key => $value ), $key, false, 'Nothing was changed.' );
        }
        if ( in_array( $key, self::TEMPLATES, true ) ) {
            return self::template_value( $value, $key );
        }
        if ( in_array( $key, self::REDIRECTS, true ) ) {
            $url = self::saved_text( $value, $key );
            if ( '' !== $url && '' === \esc_url( $url ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s is not a URL WordPress redirects to (esc_url() empties it). Nothing was changed.', $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return $url;
        }
        if ( in_array( $key, self::TEXTS, true ) ) {
            return self::saved_text( $value, $key );
        }
        switch ( $key ) {
            case 'user_page_rewrite':
                return self::enum_value( $value, $key, Profile_Builder::USER_PAGE_REWRITES );
            case 'template_mode':
                return self::enum_value( $value, $key, Profile_Builder::TEMPLATE_MODES );
            case 'admin_access_roles':
                return self::choices_value( $value, $key, array_diff_key( Profile_Builder::roles(), array_flip( array( 'administrator', Profile_Builder::GUEST_ROLE ) ) ), 'role' );
            case 'user_page_seo_image':
                $field = self::text_value( $value, $key );
                return '' === $field ? '' : self::enum_value( $field, $key, array_map( 'strval', array_keys( Profile_Builder::user_image_fields() ) ) );
            case 'posts_restrictions':
                return self::restrictions_value( $value, is_array( $stored['posts_restrictions'] ?? null ) ? array_values( $stored['posts_restrictions'] ) : array() );
        }
        $allowed = array(
            'not_logged_in_action'            => Profile_Builder::NOT_LOGGED_IN_ACTIONS,
            'not_accessible_action'           => Profile_Builder::NOT_ACCESSIBLE_ACTIONS,
            'user_page_not_logged_in_action'  => array_merge( array( Profile_Builder::USER_PAGE_DEFAULT_ACTION ), Profile_Builder::NOT_LOGGED_IN_ACTIONS ),
            'user_page_not_accessible_action' => array_merge( array( Profile_Builder::USER_PAGE_DEFAULT_ACTION ), Profile_Builder::NOT_ACCESSIBLE_ACTIONS ),
        );
        return self::enum_value( $value, $key, $allowed[ $key ] );
    }

    private static function page_value( $value, string $key ): string {
        if ( ! is_int( $value ) || $value < 0 ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be a page ID, or 0 for none. Nothing was changed.', $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 0 === $value ) {
            return '';
        }
        $page = \get_post( $value );
        if ( ! is_object( $page ) || 'page' !== ( $page->post_type ?? '' ) || 'publish' !== ( $page->post_status ?? '' ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%1$s: %2$d is not a published page. Nothing was changed.', $key, $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return (string) $value;
    }

    private static function restrictions_value( $value, array $stored ): array {
        if ( ! is_array( $value ) || ( array() !== $value && array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) ) {
            throw Detailed_Runtime_Error::for_validation( 'posts_restrictions must be a list of rules. Nothing was changed.' );
        }
        $roles = Profile_Builder::restriction_roles();
        $types = array();
        foreach ( \get_post_types( array(), 'names' ) as $type ) {
            $types[ (string) $type ] = (string) $type;
        }
        $rules = array();
        $ids   = array();
        foreach ( $stored as $rule ) {
            if ( is_array( $rule ) && isset( $rule['id'] ) && is_scalar( $rule['id'] ) ) {
                $ids[] = (string) $rule['id'];
            }
        }
        foreach ( $value as $index => $rule ) {
            $name = sprintf( 'posts_restrictions[%d]', $index );
            if ( ! is_array( $rule ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be an object. Nothing was changed.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $role = self::choices_value( $rule['role'] ?? null, $name . '.role', $roles, 'role' );
            if ( array() === $role ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s.role must name at least one role: JetEngine skips a rule without one. Nothing was changed.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $limit = $rule['limit'] ?? 0;
            if ( ! is_int( $limit ) || $limit < 0 ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s.limit must be a whole number, 0 for no limit. Nothing was changed.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $kept    = $stored[ $index ]['id'] ?? null;
            $rules[] = array(
                'id'            => is_scalar( $kept ) && ctype_digit( (string) $kept ) ? (int) $kept : self::new_id( $ids ),
                'role'          => $role,
                'post_type'     => self::choices_value( $rule['post_type'] ?? array(), $name . '.post_type', $types, 'post type' ),
                'limit'         => (string) $limit,
                'error_message' => self::text_value( $rule['error_message'] ?? '', $name . '.error_message' ),
            );
            $ids[]   = (string) end( $rules )['id'];
        }
        return $rules;
    }

    private static function applied( array $option, string $key ) {
        if ( array_key_exists( $key, $option ) ) {
            return $option[ $key ];
        }
        if ( in_array( $key, self::SWITCHES, true ) ) {
            return false;
        }
        if ( in_array( $key, array( 'admin_access_roles', 'posts_restrictions' ), true ) ) {
            return array();
        }
        return Profile_Builder::TEXT_SETTINGS[ $key ] ?? '';
    }

    protected function reply( array $plan, array $before, array $after, bool $updated ): array {
        $changed   = array();
        $unchanged = array();
        foreach ( $plan['report'] as $key ) {
            $was = self::applied( $before, $key );
            $now = self::applied( $after, $key );
            if ( self::canonical( $was ) === self::canonical( $now ) ) {
                $unchanged[] = $key;
            } else {
                $changed[] = array(
                    'key'    => $key,
                    'before' => $was,
                    'after'  => $now,
                );
            }
        }
        return array(
            'updated'   => $updated && array() !== $changed,
            'changed'   => $changed,
            'unchanged' => $unchanged,
        );
    }
}
