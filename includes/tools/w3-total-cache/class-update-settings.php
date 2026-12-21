<?php

namespace Easy_MCP_AI\Tools\W3_Total_Cache;

use Easy_MCP_AI\Cache\Cache_Purger;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Settings extends Base_Tool {

    use W3TC_Tool;

    const LOCK = 'easy_mcp_ai_w3tc_settings_lock';

    const LOCK_TTL = 60;

    const LOCK_WAIT = 10;

    private $purger;

    public function get_name() {
        return 'wp_w3tc_update_settings';
    }

    public function get_description() {
        return 'Changes W3 Total Cache\'s caching settings through its own settings save, which also writes its server rules (.htaccess or nginx.conf), WP_CACHE and its drop-ins as its screens do. Required: `settings`, an object of W3 Total Cache config key to new value ' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_w3tc_get_settings' ) ? 'for settings wp_w3tc_get_settings lists, ' : 'for General Settings switches and methods and Browser Cache settings, ' ) . 'e.g. { "browsercache.enabled": true, "pgcache.enabled": true, "pgcache.engine": "file_generic" } to switch on Browser Cache and Page Cache on Disk: Enhanced: true or false for a switch, whole seconds for a lifetime, or an available choice value. Every setting is checked first, and one refused changes nothing: a key outside those screens, a wrong kind, a method this server lacks, Memcached and Redis (they need servers set on W3 Total Cache\'s screen), Disk: Enhanced, or browsercache.no404wp with Browser Cache on, without pretty permalinks, switching on a cache whose stored method is one of those, or Object Cache while a w3tc_config_item_objectcache.enabled filter decides it. After a change W3 Total Cache\'s page cache is cleared, unless that would also purge a whole CDN zone (`purge` then says cdn_not_requested, and its empty_page_cache note stays), and after a Browser Cache change while Browser Cache is on its static files\' version string too, as its "Empty caches" notes do. These settings change how every page is cached and served: check the site after a change, and set a value back to undo it. Returns { updated: true, applied, changed: [{ key, before, after }], unchanged: [keys], purge?, pending, advice }, or { updated: false, changed: [], unchanged, pending, notice } when every value sent was already stored. `applied: false` means W3 Total Cache saved the settings but could not finish setting the server up (its rules file, wp-config.php or its drop-ins), so the site may not use them yet: `notice` says so and `manual_steps` holds W3 Total Cache\'s own instructions for a person (a message, with a file and its text or shell commands). Requires W3 Total Cache active on a single site and manage_options.';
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
        return array(
            'type'       => 'object',
            'properties' => array(
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'W3 Total Cache config key => new value.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_w3tc_get_settings' ) ? ' Keys, kinds and choices from wp_w3tc_get_settings.' : '' ),
                ),
            ),
            'required'   => array( 'settings' ),
        );
    }

    public function with_purger( Cache_Purger $purger ): self {
        $this->purger = $purger;
        return $this;
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'settings' ) );
        $settings = $arguments['settings'];
        if ( is_string( $settings ) ) {
            $settings = $this->parse_json_param( $settings, 'settings' );
        }
        if ( ! is_array( $settings ) || array() === $settings || array_values( $settings ) === $settings ) {
            throw new \InvalidArgumentException( 'settings must be an object of W3 Total Cache config key to value, e.g. { "pgcache.enabled": true }. Nothing was changed.' );
        }
        W3TC_Settings::require_available();
        $lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, $this->get_name() );
        try {
            \W3TC\Dispatcher::config()->load();
            return $this->update( W3TC_Settings::plan( $settings ) );
        } finally {
            Option_Lock::release( self::LOCK, $lock );
        }
    }

    private function update( array $plan ): array {
        if ( array() === $plan['changes'] ) {
            return array(
                'updated'   => false,
                'changed'   => array(),
                'unchanged' => $plan['unchanged'],
                'pending'   => W3TC_Settings::pending(),
                'notice'    => 'Every value sent was already stored. Nothing was changed.',
            );
        }
        $saved = W3TC_Settings::write( $plan['changes'] );
        $reply = array(
            'updated' => true,
            'applied' => $saved['applied'],
        );
        if ( ! $saved['applied'] ) {
            $reply['notice']       = 'W3 Total Cache saved these settings but could not finish setting the server up for them (its rules file, wp-config.php or its drop-ins), so the site may not use them yet. A person with access to the server must make the changes in manual_steps (W3 Total Cache\'s own instructions), as W3 Total Cache\'s settings screen asks too. This tool cleared no cache of its own; W3 Total Cache itself empties a cache whose switch or method changed.';
            $reply['manual_steps'] = $saved['manual_steps'];
        }
        $reply['changed'] = array();
        foreach ( $plan['changes'] as $key => $after ) {
            $reply['changed'][] = array(
                'key'    => $key,
                'before' => $plan['before'][ $key ],
                'after'  => $after,
            );
        }
        $reply['unchanged'] = $plan['unchanged'];
        if ( $saved['applied'] ) {
            $reply['purge']  = W3TC_Settings::follow_up( array_keys( $plan['changes'] ), $this->purger );
            $reply['advice'] = 'Check a few pages of the site now, logged out: these settings change how every page is cached and served.';
        }
        $reply['pending'] = W3TC_Settings::pending();
        return $reply;
    }
}
