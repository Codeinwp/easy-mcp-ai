<?php

namespace Easy_MCP_AI\Tools\SG_Security;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Status extends Base_Tool {

    use SG_Security_Tool;

    const PROTECTIONS = array(
        'system_folders_locked'      => 'lock_system_folders',
        'file_editor_disabled'       => 'disable_file_edit',
        'wordpress_version_hidden'   => 'wp_remove_version',
        'xml_rpc_disabled'           => 'disable_xml_rpc',
        'feeds_disabled'             => 'disable_feed',
        'xss_protection_headers'     => 'xss_protection',
        'readme_deleted'             => 'delete_readme',
        'rest_user_listing_blocked'  => 'rest_user_enumeration',
        'two_factor_logins'          => 'sg2fa',
        'common_usernames_forbidden' => 'disable_usernames',
    );

    public function get_name() {
        return 'wp_sgs_get_status';
    }

    public function get_description() {
        return 'Reads which SiteGround Security protections are on: its site hardening, its login protection and its activity log. No arguments. Returns { version, protections: { each one: true or false }, login: { failed_logins_before_lockout (null: no limit), renamed_login_page (true or false; its address is never returned), allowed_ips (when not empty, only these addresses and ranges reach the login page) }, blocked_so_far: { logins, visits }, activity_log: { recording, not_recording_because, kept_days, oldest_at (UTC) } }. SiteGround Security never writes a failed login to its activity log. Requires SiteGround Security active and an administrator.';
    }

    public function get_covers(): string {
        return 'SiteGround Security settings, security hardening, login attempts limit, login access allowlist, two-factor';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => (object) array(),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        self::require_sg_security();
        $protections = array();
        foreach ( self::PROTECTIONS as $name => $option ) {
            $protections[ $name ] = (bool) \SG_Security\Options_Service\Options_Service::is_enabled( $option, 'disable_feed' === $option ? 0 : false );
        }
        $allowed = get_option( 'sg_login_access', array() );
        $oldest  = self::rows( 'SELECT MIN(`ts`) AS `ts` FROM {events}' );
        $off     = self::not_recording_because();
        return array(
            'version'        => (string) constant( 'SG_Security\\VERSION' ),
            'protections'    => $protections,
            'login'          => array(
                'failed_logins_before_lockout' => self::login_limit(),
                'renamed_login_page'           => 'custom' === get_option( 'sg_security_login_type', 'default' ),
                'allowed_ips'                  => is_array( $allowed ) ? array_values( array_map( 'strval', array_filter( $allowed, 'is_scalar' ) ) ) : array(),
            ),
            'blocked_so_far' => array(
                'logins' => (int) get_option( 'sg_security_total_blocked_logins', 0 ),
                'visits' => (int) get_option( 'sg_security_total_blocked_visits', 0 ),
            ),
            'activity_log'   => array(
                'recording'             => null === $off,
                'not_recording_because' => $off,
                'kept_days'             => (int) \SG_Security\Activity_Log\Activity_Log::get_activity_log_lifetime(),
                'oldest_at'             => self::iso( $oldest[0]['ts'] ?? null ),
            ),
        );
    }
}
