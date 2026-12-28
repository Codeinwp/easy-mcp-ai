<?php

namespace Easy_MCP_AI\Tools\SiteGuard;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Status extends Base_Tool {

    use SiteGuard_Tool;

    const PROTECTIONS = array(
        'admin_page_ip_filter'      => 'admin_filter_enable',
        'renamed_login_page'        => 'renamelogin_enable',
        'captcha'                   => 'captcha_enable',
        'same_login_error'          => 'same_login_error',
        'login_lock'                => 'loginlock_enable',
        'login_alert_email'         => 'loginalert_enable',
        'fail_once'                 => 'loginlock_fail_once',
        'xml_rpc_disabled'          => 'disable_xmlrpc_enable',
        'pingback_disabled'         => 'disable_pingback_enable',
        'author_query_blocked'      => 'block_author_query_enable',
        'rest_api_for_editors_only' => 'disable_restapi_enable',
        'updates_notification'      => 'updates_notify_enable',
        'waf_exclude_rules'         => 'waf_exclude_rule_enable',
    );

    const CAPTCHA_FORMS = array(
        'login'         => 'captcha_login',
        'comments'      => 'captcha_comment',
        'lost_password' => 'captcha_lostpasswd',
        'registration'  => 'captcha_registuser',
    );

    public function get_name() {
        return 'wp_siteguard_get_status';
    }

    public function get_description() {
        return 'Reads which SiteGuard WP Plugin protections are on. No arguments. Returns { version, protections: { each one: true or false; captcha is true only while this server can show one, and rest_api_for_editors_only leaves out the REST API namespaces excluded in SiteGuard\'s settings }, login_lock: { failed_logins, within_seconds, locked_for_seconds } | null (off), captcha_on (the forms that show one), fail_once_for ("administrators" or "everyone") | null (off) }. A renamed login page is reported as on or off, never its address. With `fail_once` on, the first correct login on the login page is refused once on purpose and has to be repeated 5 to 60 seconds later. Requires the SiteGuard WP Plugin active and an administrator; not on a network, which SiteGuard does not support.';
    }

    public function get_covers(): string {
        return 'SiteGuard settings, security hardening, login lock, CAPTCHA, renamed login page';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => (object) array(),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        self::require_siteguard();
        $protections = array_map( array( self::class, 'is_on' ), self::PROTECTIONS );
        if ( method_exists( '\\SiteGuard_CAPTCHA', 'is_captcha_available' ) ) {
            $protections['captcha'] = $protections['captcha'] && \SiteGuard_CAPTCHA::is_captcha_available();
        }
        $protections['rest_api_for_editors_only'] = $protections['rest_api_for_editors_only'] && $protections['author_query_blocked'];
        $forms       = array();
        foreach ( $protections['captcha'] ? self::CAPTCHA_FORMS : array() as $form => $setting ) {
            if ( ! in_array( (string) self::setting( $setting ), array( '', '0' ), true ) ) {
                $forms[] = $form;
            }
        }
        return array(
            'version'       => (string) constant( 'SITEGUARD_VERSION' ),
            'protections'   => $protections,
            'login_lock'    => $protections['login_lock'] ? array(
                'failed_logins'      => (int) self::setting( 'loginlock_threshold' ),
                'within_seconds'     => (int) self::setting( 'loginlock_interval' ),
                'locked_for_seconds' => (int) self::setting( 'loginlock_locksec' ),
            ) : null,
            'captcha_on'    => $forms,
            'fail_once_for' => $protections['fail_once'] ? ( self::is_on( 'fail_once_admin_only' ) ? 'administrators' : 'everyone' ) : null,
        );
    }
}
