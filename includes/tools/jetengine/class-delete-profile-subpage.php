<?php
namespace Easy_MCP_AI\Tools\JetEngine;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Profile_Subpage extends Profile_Subpage_Write {

    public function get_name() {
        return 'wp_jetengine_delete_profile_subpage';
    }

    public function get_description() {
        return 'Removes one subpage of JetEngine\'s Profile Builder Account page (page account) or Single User page (page user), named by id or current_slug, through JetEngine\'s own save. Its URL stops opening; the template it showed is not deleted. Returns { deleted, page, subpage } with the subpage as it was. Requires JetEngine with its Profile Builder module on, and manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array_merge( array( 'page' => self::page_property() ), self::target_properties() ),
            'required'   => array( 'page' ),
        );
    }

    protected function plan( array $stored, array $arguments ): array {
        $this->validate_required( $arguments, array( 'page' ) );
        $page  = self::page( $arguments );
        $items = self::items( $stored, $page );
        $index = self::find( $items, $arguments, $page );
        $list  = $items;
        array_splice( $list, $index, 1 );
        return array(
            'settings' => self::with_items( $stored, $page, $list ),
            'expect'   => array( Profile_Builder::STRUCTURES[ $page ] => $list ),
            'report'   => array(
                'page'  => $page,
                'index' => $index,
            ),
        );
    }

    protected function reply( array $plan, array $before, array $after, bool $updated ): array {
        $page  = $plan['report']['page'];
        $index = $plan['report']['index'];
        return array(
            'deleted' => $updated,
            'page'    => $page,
            'subpage' => self::subpage_view( self::items( $before, $page )[ $index ], $page, $index + 1, Profile_Builder::template_types() ),
        );
    }
}
