<?php

namespace Easy_MCP_AI\Tools\Sucuri;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Status extends Base_Tool {

    use Sucuri_Tool;

    const SWITCHES = array(
        'protections' => array(
            'xml_rpc_hardened'   => 'hardening_xmlrpc',
            'log_copied_to_file' => 'selfhosting_monitor',
        ),
        'email_alerts' => array(
            'successful_login'  => 'notify_success_login',
            'failed_login'      => 'notify_failed_login',
            'password_guessing' => 'notify_bruteforce_attack',
            'user_registration' => 'notify_user_registration',
            'plugin_activated'  => 'notify_plugin_activated',
            'plugin_updated'    => 'notify_plugin_updated',
            'theme_activated'   => 'notify_theme_activated',
            'theme_editor_used' => 'notify_theme_editor',
            'website_updated'   => 'notify_website_updated',
            'core_file_changed' => 'notify_scan_checksums',
            'settings_changed'  => 'notify_settings_updated',
        ),
    );

    const FIREWALL_KEY_OPTIONS = array( 'sucuriscan_secret_cloudproxy_apikey_enc', 'sucuriscan_secret_cloudproxy_apikey', 'sucuriscan_cloudproxy_apikey' );

    public function get_name() {
        return 'wp_sucuri_get_status';
    }

    public function get_description() {
        return 'Reads how Sucuri Security is set up. No arguments. Returns { version, api: { sends_events_to_sucuri (its API service), key_set }, firewall: { key_set, behind_a_proxy }, login: { two_factor ("disabled", "selected_users" or "all_users"), password_guessing_alert_at (failed logins an hour) }, headers: { cache_control, content_security_policy, cors } (Sucuri\'s mode for each, "disabled" when off), protections: { each one: true or false }, email_alerts: { each one: true or false } }. Keys are never returned, only whether each is set. Sucuri locks nobody out itself: it records failed logins and can email about them. Requires Sucuri Security active and an administrator; on a network, a super admin.';
    }

    public function get_covers(): string {
        return 'Sucuri settings, security hardening, Sucuri firewall, email alerts, two-factor';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => (object) array(),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        self::require_sucuri();
        $switches = array();
        foreach ( self::SWITCHES as $group => $settings ) {
            foreach ( $settings as $name => $setting ) {
                $switches[ $group ][ $name ] = 'enabled' === Sucuri_Store::setting( $setting );
            }
        }
        return array(
            'version'  => (string) constant( 'SUCURISCAN_VERSION' ),
            'api'      => array(
                'sends_events_to_sucuri' => Sucuri_Store::sends_events(),
                'key_set'                => ! empty( Sucuri_Store::setting( 'api_key' ) ),
            ),
            'firewall' => array(
                'key_set'        => self::firewall_key_set(),
                'behind_a_proxy' => 'enabled' === Sucuri_Store::setting( 'revproxy' ),
            ),
            'login'    => array(
                'two_factor'                 => (string) Sucuri_Store::setting( 'twofactor_mode' ),
                'password_guessing_alert_at' => (int) Sucuri_Store::setting( 'maximum_failed_logins' ),
            ),
            'headers'  => array(
                'cache_control'           => (string) Sucuri_Store::setting( 'headers_cache_control' ),
                'content_security_policy' => (string) Sucuri_Store::setting( 'headers_csp' ),
                'cors'                    => (string) Sucuri_Store::setting( 'headers_cors' ),
            ),
        ) + $switches;
    }

    private static function firewall_key_set(): bool {
        foreach ( self::FIREWALL_KEY_OPTIONS as $option ) {
            if ( ! empty( get_option( $option ) ) ) {
                return true;
            }
        }
        return ! empty( Sucuri_Store::setting( 'cloudproxy_apikey' ) );
    }
}
