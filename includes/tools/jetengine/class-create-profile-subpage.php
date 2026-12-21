<?php
namespace Easy_MCP_AI\Tools\JetEngine;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Profile_Subpage extends Profile_Subpage_Write {

    public function get_name() {
        return 'wp_jetengine_create_profile_subpage';
    }

    public function get_description() {
        return 'Adds a subpage to JetEngine\'s Profile Builder Account page (page account) or Single User page (page user), through JetEngine\'s own save: its title, slug (added to the page URL; made from the title as JetEngine\'s screen makes it when not sent), the template it shows (a published listing item, or an Elementor or Bricks template while active), the roles that may open it (empty for every logged-in user; others get the page\'s not_accessible action, as JetEngine has no redirect per subpage), whether it is hidden from the profile menu, and on the Single User page who may open it (all or owner). Returns { updated, page, subpage: { id, position, title, slug, template, roles, hide, access?, url } }. Requires JetEngine with its Profile Builder module on, and manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array_merge( array( 'page' => self::page_property() ), self::field_properties() ),
            'required'   => array( 'page', 'title' ),
        );
    }

    protected function plan( array $stored, array $arguments ): array {
        $this->validate_required( $arguments, array( 'page', 'title' ) );
        $page  = self::page( $arguments );
        $items = self::items( $stored, $page );
        $title = self::saved_text( $arguments['title'], 'title' );
        if ( ! isset( $arguments['slug'] ) ) {
            $arguments['slug'] = (string) preg_replace( '/\s+/u', '-', function_exists( 'mb_strtolower' ) ? mb_strtolower( $title ) : strtolower( $title ) );
            if ( in_array( $arguments['slug'], array( 'true', 'false' ), true ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( 'The slug made from the title would be "%s", which JetEngine\'s save stores as a boolean. Send a slug. Nothing was changed.', $arguments['slug'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $fields = self::fields( $arguments, $page, $items );
        $item   = array_merge(
            array(
                'title'    => $title,
                'slug'     => $fields['slug'],
                'template' => '',
            ),
            $fields,
            array( 'id' => self::new_id( array_column( $items, 'id' ) ) )
        );
        $index    = count( $items );
        $settings = self::with_items( $stored, $page, self::place( $items, $item, $index, $arguments['position'] ?? null ) );
        $index    = array_search( $item, $settings[ Profile_Builder::STRUCTURES[ $page ] ], true );
        return array(
            'settings' => $settings,
            'expect'   => self::expect_item( $page, (int) $index, $item ),
            'report'   => array(
                'page'  => $page,
                'index' => (int) $index,
            ),
        );
    }

    protected function reply( array $plan, array $before, array $after, bool $updated ): array {
        $page  = $plan['report']['page'];
        $index = $plan['report']['index'];
        $items = self::items( $after, $page );
        return array(
            'updated' => $updated,
            'page'    => $page,
            'subpage' => self::subpage_view( $items[ $index ], $page, $index + 1, Profile_Builder::template_types() ),
        );
    }
}
