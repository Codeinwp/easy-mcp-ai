<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Definition extends Base_Tool {

    use Ase_Tool;

    public function get_name() {
        return 'wp_ase_create_definition';
    }

    public function get_description() {
        return 'Creates a field group, custom post type, custom taxonomy or options page in Admin and Site Enhancements (ASE) Pro. Settings left out get the defaults of ASE\'s editor, labels included. In `settings`, a post type needs cpt_singular_name, cpt_plural_name and cpt_key; a taxonomy ctax_singular_name, ctax_plural_name and ctax_key, with ctax_post_types naming the types it belongs to; an options page options_page_title and options_page_menu_slug. A field group needs title and rules, which say where it shows: {"placement":"posts","post_types":["page"]}, {"placement":"taxonomy-terms","taxonomies":["category"]} or {"placement":"options-pages","options_pages":["menu-slug"]}. Its fields are a list of {name, label, type, options, notes, parent, conditional_logic}; choices are options.choices, a list of {"value","label"}; parent names the repeater a sub-field belongs in. A setting that names a PHP class is refused. Registered from the next request. Returns { created, id, kind, title, status, settings, stored_differently? }. Requires ASE Pro 9.5 with Custom Content Types on, and manage_options.';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return $this->ase_annotations( 'write' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'kind'     => array(
                    'type'        => 'string',
                    'enum'        => array( 'field_group', 'post_type', 'taxonomy', 'options_page' ),
                    'description' => 'What to create.',
                ),
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'The definition\'s settings, with ASE\'s own names.',
                ),
                'status'   => array(
                    'type'        => 'string',
                    'enum'        => array( 'publish', 'draft' ),
                    'description' => 'publish (default) registers it; draft only stores it.',
                ),
            ),
            'required'   => array( 'kind', 'settings' ),
        );
    }

    public function execute( array $arguments ) {
        Ase::require_writable();
        $kinds = array_keys( Definitions::KINDS );
        $kind  = $arguments['kind'] ?? '';
        $this->refuse_unless_one_of( 'kind', $kind, $kinds, $kind, implode( ', ', $kinds ) );
        $sent   = self::settings_of( $arguments );
        $status = self::status_of( $arguments, 'publish' );
        return $this->while_locked(
            static function ( callable $keep ) use ( $kind, $sent, $status ): array {
                list( $post, $handed ) = Definitions::create( $kind, $sent, $status, $keep );
                $read                  = Definitions::read( $kind, $post );
                $differ                = Definitions::stored_differently( $handed, $read['settings'] );
                return array( 'created' => true ) + $read + ( array() === $differ ? array() : array( 'stored_differently' => $differ ) );
            }
        );
    }
}
