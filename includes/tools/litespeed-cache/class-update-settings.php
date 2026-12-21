<?php

namespace Easy_MCP_AI\Tools\LiteSpeed_Cache;

use Easy_MCP_AI\Cache\Cache_Purger;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Settings extends Base_Tool {

    use LiteSpeed_Tool;

    private $purger;

    public function get_name() {
        return 'wp_litespeed_update_settings';
    }

    public function get_description() {
        return 'Changes LiteSpeed Cache\'s Page Optimization settings, saved through LiteSpeed\'s own API as its settings screen saves them. Required: `settings`, an object of LiteSpeed setting id to new value ' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_litespeed_get_settings' ) ? 'for settings wp_litespeed_get_settings lists, ' : 'for Page Optimization settings, ' ) . 'e.g. { "optm-css_min": true, "optm-js_defer": 1, "media-lazy_exc": ["hero.jpg"] }: true or false for a switch, a listed number for a choice, a whole number within the range the screen states (`min`, `max`), text, or a list of lines (role slugs for optm-exc_roles). Every setting is checked first, and a call with one refused changes nothing: a setting outside the Page Optimization screen, a value of the wrong kind or out of range, or a setting a constant, the network\'s primary site, Full Page Optimization or another plugin decides. After a change LiteSpeed\'s page cache is cleared for the whole site, which LiteSpeed does not do itself; the UCSS, critical CSS and LQIP files LiteSpeed built before are not, and `generated_kept` names them with LiteSpeed\'s action that clears them. While LiteSpeed\'s Cloudflare integration is on, LiteSpeed\'s own save also looks up the site\'s zone in Cloudflare\'s API, as its settings screen does. These settings change how every page\'s CSS, JavaScript and images load and can break a page\'s look or scripts: check the site after a change, and set a value back to undo it. Returns { updated: true, changed: [{ id, before, after }], unchanged: [ids], stored_as?, needs_quic_cloud?, generated_kept?, purge, advice }, or { updated: false, changed: [], unchanged, stored_as?, notice } when every value sent was already stored: `stored_as` lists values LiteSpeed stores differently from what was sent (it drops a URL\'s path from a DNS prefetch entry, for one). A setting LiteSpeed does not store is an error naming it and the settings it did store. Requires LiteSpeed Cache active and the manage_options capability.';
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
                    'description' => 'LiteSpeed setting id => new value.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_litespeed_get_settings' ) ? ' Ids, kinds and choices from wp_litespeed_get_settings.' : '' ),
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
        LiteSpeed_Settings::require_available();
        $plan  = LiteSpeed_Settings::plan( $settings );
        $reply = array(
            'updated'   => array() !== $plan['changes'],
            'changed'   => array(),
            'unchanged' => $plan['unchanged'],
        );
        if ( array() !== $plan['stored_as'] ) {
            $reply['stored_as'] = $plan['stored_as'];
        }
        if ( array() === $plan['changes'] ) {
            $reply['notice'] = 'Every value sent was already stored. Nothing was changed.';
            return $reply;
        }
        $saved = LiteSpeed_Settings::write( $plan['changes'] );
        if ( array() !== $saved['missed'] ) {
            $stored = array_values( array_diff( array_keys( $plan['changes'] ), $saved['missed'] ) );
            throw new \RuntimeException( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                LiteSpeed_Settings::unsaved_message( $saved['missed'], $saved['said'], $stored, array() === $stored ? null : LiteSpeed_Settings::purge( $this->purger ) )
            );
        }
        foreach ( $plan['changes'] as $id => $after ) {
            $reply['changed'][] = array(
                'id'     => $id,
                'before' => $plan['before'][ $id ],
                'after'  => $after,
            );
        }
        $quic = LiteSpeed_Settings::waiting_for_quic_cloud( array_keys( $plan['changes'] ) );
        if ( array() !== $quic ) {
            $reply['needs_quic_cloud'] = $quic;
        }
        $kept = LiteSpeed_Settings::generated_kept( array_keys( $plan['changes'] ) );
        if ( array() !== $kept ) {
            $reply['generated_kept'] = $kept;
        }
        $reply['purge']  = LiteSpeed_Settings::purge( $this->purger );
        $reply['advice'] = 'Check a few pages of the site now: these settings change how its CSS, JavaScript and images load. ' . LiteSpeed_Settings::ADVICE;
        return $reply;
    }
}
