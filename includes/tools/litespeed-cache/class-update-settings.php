<?php

namespace Easy_MCP_AI\Tools\LiteSpeed_Cache;

use Easy_MCP_AI\Cache\Cache_Purger;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Settings extends Base_Tool {

    use LiteSpeed_Tool;

    const LOCK = 'easy_mcp_ai_litespeed_settings_lock';

    const LOCK_TTL = 60;

    const LOCK_WAIT = 10;

    private $purger;

    public function get_name() {
        return 'wp_litespeed_update_settings';
    }

    public function get_description() {
        return 'Changes LiteSpeed Cache\'s Page Optimization settings and its page cache exclusions, saved through LiteSpeed\'s own API as its settings screens save them. Required: `settings`, an object of LiteSpeed setting id to new value' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_litespeed_get_settings' ) ? ' for settings wp_litespeed_get_settings lists' : '' ) . ', e.g. { "optm-css_min": true, "optm-js_defer": 1, "cache-exc": { "add": ["/product/"] } }: true or false for a switch, a listed number for a choice, a whole number in range, text, or a list of lines (role slugs for optm-exc_roles). A list replaces the stored one; { "add": [...], "remove": [...] } keeps every other entry. `dry_run: true` returns the changes, and in `unchanged_lists` each list the call would leave as stored, and saves nothing. Every setting is checked first, and a call with one refused changes nothing: a wrong kind or range, a cache rule that matches every page or can match none, or a setting a constant, the network\'s primary site, Full Page Optimization or another plugin decides. After a change LiteSpeed\'s page cache is cleared for the whole site; the UCSS, critical CSS and LQIP files it built before are not, and `generated_kept` names them with LiteSpeed\'s action that clears them. While its Cloudflare integration is on, LiteSpeed\'s save also looks up the zone in Cloudflare\'s API. Page Optimization settings can break a page\'s look or scripts: check the site after a change, and set a value back to undo it. Returns { updated, changed: [{ id, before, after }], unchanged: [ids], unchanged_lists?: [{ id, value }], stored_as?, needs_quic_cloud?, generated_kept?, purge?, advice?, dry_run?, notice? }; `updated` is false when every value was already stored. `stored_as` lists values LiteSpeed stores differently from what was sent (a URL of this site as its path). A setting LiteSpeed does not store is an error naming it and those it did store. Requires LiteSpeed Cache active and manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => true,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'LiteSpeed setting id => new value. cache-exc (Do Not Cache URIs): plain text found anywhere in a page\'s path and query string, ^ for the start, $ for the end (/product/ for every product page, ^/$ for the home page); no wildcards or regular expressions. cache-exc_qs (Do Not Cache Query Strings): parameter names, e.g. utm_source.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_litespeed_get_settings' ) ? ' Ids, kinds and choices from wp_litespeed_get_settings.' : '' ),
                ),
                'dry_run'  => array(
                    'type'        => 'boolean',
                    'description' => 'true checks the settings and returns what would change, and saves nothing. Default false.',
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
            throw new \InvalidArgumentException( 'settings must be an object of LiteSpeed setting id to value, e.g. { "optm-css_min": true }. Nothing was changed.' );
        }
        $dry_run = self::boolean_arg( $arguments, 'dry_run', false, 'Nothing was changed.' );
        LiteSpeed_Settings::require_available();
        if ( $dry_run ) {
            $plan             = LiteSpeed_Settings::plan( $settings );
            $reply            = self::reply( $plan, false );
            $reply['dry_run'] = true;
            foreach ( $plan['unchanged'] as $id ) {
                if ( is_array( $plan['before'][ $id ] ) ) {
                    $reply['unchanged_lists'][] = array(
                        'id'    => $id,
                        'value' => $plan['before'][ $id ],
                    );
                }
            }
            $reply['notice']  = array() === $reply['changed'] ? 'Dry run: every value sent is already stored.' : 'Dry run: nothing was saved. changed is what a call without dry_run would change.';
            return $reply;
        }
        $lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, $this->get_name() );
        try {
            LiteSpeed_Settings::forget( array_keys( $settings ) );
            return $this->update( LiteSpeed_Settings::plan( $settings ) );
        } finally {
            Option_Lock::release( self::LOCK, $lock );
        }
    }

    private function update( array $plan ): array {
        $ids   = array_keys( $plan['changes'] );
        $reply = self::reply( $plan, array() !== $ids );
        if ( array() === $ids ) {
            $reply['notice'] = 'Every value sent was already stored. Nothing was changed.';
            return $reply;
        }
        $saved = LiteSpeed_Settings::write( $plan['changes'] );
        if ( array() !== $saved['missed'] ) {
            $stored = array_values( array_diff( $ids, $saved['missed'] ) );
            throw new \RuntimeException( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                LiteSpeed_Settings::unsaved_message( $saved['missed'], $saved['said'], $stored, array() === $stored ? null : LiteSpeed_Settings::purge( $this->purger ) )
            );
        }
        $quic = LiteSpeed_Settings::waiting_for_quic_cloud( $ids );
        if ( array() !== $quic ) {
            $reply['needs_quic_cloud'] = $quic;
        }
        $kept = LiteSpeed_Settings::generated_kept( $ids );
        if ( array() !== $kept ) {
            $reply['generated_kept'] = $kept;
        }
        $reply['purge']  = LiteSpeed_Settings::purge( $this->purger );
        $reply['advice'] = LiteSpeed_Settings::advice( $ids );
        return $reply;
    }

    private static function reply( array $plan, bool $updated ): array {
        $reply = array(
            'updated'   => $updated,
            'changed'   => array(),
            'unchanged' => $plan['unchanged'],
        );
        foreach ( $plan['changes'] as $id => $after ) {
            $reply['changed'][] = array(
                'id'     => $id,
                'before' => $plan['before'][ $id ],
                'after'  => $after,
            );
        }
        if ( array() !== $plan['stored_as'] ) {
            $reply['stored_as'] = $plan['stored_as'];
        }
        return $reply;
    }
}
