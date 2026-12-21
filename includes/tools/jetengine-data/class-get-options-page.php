<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Options_Page extends Options_Page_Tool {

    public function get_name() {
        return 'wp_jetengine_get_options_page';
    }

    public function get_description() {
        return 'Reads the values of a JetEngine options page (a settings screen JetEngine adds to wp-admin), as JetEngine reads them. Optional: `page` (the page\'s slug); without it, lists the options pages your account can save. Returns { page, title, storage, fields: [{ name, title, type, options? }], values: { field: value } }: a value never saved is null, a date JetEngine keeps as a timestamp is that number. Without `page`: { pages: [{ slug, title, capability, storage }] }. Requires JetEngine and the page\'s own capability (manage_options unless the page names another).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'page' => array(
                    'type'        => 'string',
                    'description' => 'The options page\'s slug. Leave it out to list the pages.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        if ( ! isset( $arguments['page'] ) || '' === $arguments['page'] ) {
            $pages = array();
            foreach ( self::pages() as $slug => $page ) {
                if ( \current_user_can( self::capability( $page ) ) ) {
                    $pages[] = array(
                        'slug'       => (string) $slug,
                        'title'      => (string) ( $page->page['labels']['name'] ?? $slug ),
                        'capability' => self::capability( $page ),
                        'storage'    => self::storage( $page ),
                    );
                }
            }
            return array( 'pages' => $pages );
        }
        $page   = self::page( $arguments );
        $fields = self::fields( $page );
        $list   = array();
        foreach ( $fields as $name => $field ) {
            $entry = array(
                'name'  => $name,
                'title' => (string) ( $field['title'] ?? $name ),
                'type'  => (string) ( $field['type'] ?? '' ),
            );
            if ( ! empty( $field['options'] ) && is_array( $field['options'] ) ) {
                $entry['options'] = array_map( 'strval', array_keys( $field['options'] ) );
            }
            $list[] = $entry;
        }
        return array(
            'page'    => (string) $page->slug,
            'title'   => (string) ( $page->page['labels']['name'] ?? $page->slug ),
            'storage' => self::storage( $page ),
            'fields'  => $list,
            'values'  => self::values( $page, array_keys( $fields ) ),
        );
    }
}
