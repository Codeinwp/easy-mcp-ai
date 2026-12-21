<?php
namespace Easy_MCP_AI\Tools\JetEngine;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Profile_Subpage extends Profile_Subpage_Write {

    public function get_name() {
        return 'wp_jetengine_update_profile_subpage';
    }

    public function get_description() {
        return 'Changes one subpage of JetEngine\'s Profile Builder Account page (page account) or Single User page (page user), named by id or current_slug, through JetEngine\'s own save. Send only what changes: title, slug, template (a published listing item, or an Elementor or Bricks template while active; 0 for none), roles (empty for every logged-in user; others get the page\'s not_accessible action, as JetEngine has no redirect per subpage), hide (from the profile menu), access (Single User page: all or owner) and position (1 for first). Returns { updated, page, before, subpage }; updated is false when everything sent was already so. Requires JetEngine with its Profile Builder module on, and manage_options.';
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
            'properties' => array_merge( array( 'page' => self::page_property() ), self::target_properties(), self::field_properties() ),
            'required'   => array( 'page' ),
        );
    }

    protected function plan( array $stored, array $arguments ): array {
        $this->validate_required( $arguments, array( 'page' ) );
        $page   = self::page( $arguments );
        $items  = self::items( $stored, $page );
        $index  = self::find( $items, $arguments, $page );
        $item   = $items[ $index ];
        $others = $items;
        array_splice( $others, $index, 1 );
        $fields = self::fields( $arguments, $page, $others );
        if ( array() === $fields && ! isset( $arguments['position'] ) ) {
            throw Detailed_Runtime_Error::for_validation( 'Send at least one of title, slug, template, roles, hide, access or position. Nothing was changed.' );
        }
        foreach ( Profile_Builder::SUBPAGE_DEFAULTS as $key => $default ) {
            if ( array_key_exists( $key, $fields ) && ! array_key_exists( $key, $item ) && $default === $fields[ $key ] ) {
                unset( $fields[ $key ] );
            }
        }
        $item     = array_replace( $item, $fields );
        $list     = self::place( $others, $item, $index, $arguments['position'] ?? null );
        $settings = self::with_items( $stored, $page, $list );
        $at       = (int) array_search( $item, $list, true );
        return array(
            'settings' => $settings,
            'expect'   => self::expect_item( $page, $at, $item ),
            'report'   => array(
                'page'   => $page,
                'index'  => $at,
                'before' => $index,
            ),
        );
    }

    protected function reply( array $plan, array $before, array $after, bool $updated ): array {
        $page  = $plan['report']['page'];
        $types = Profile_Builder::template_types();
        $was   = self::items( $before, $page );
        $now   = self::items( $after, $page );
        return array(
            'updated' => $updated,
            'page'    => $page,
            'before'  => self::subpage_view( $was[ $plan['report']['before'] ], $page, $plan['report']['before'] + 1, $types ),
            'subpage' => self::subpage_view( $now[ $plan['report']['index'] ], $page, $plan['report']['index'] + 1, $types ),
        );
    }
}
