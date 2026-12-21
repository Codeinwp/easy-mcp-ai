<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Modules extends Base_Tool {

    use JetEngine_Data_Tool;

    public function get_name() {
        return 'wp_jetengine_list_modules';
    }

    public function get_description() {
        return 'Lists JetEngine\'s modules (Custom Content Types, Admin Pages, Profile Builder, Maps Listings and the rest) and whether each is on'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_update_modules' ) ? '; switch them with wp_jetengine_update_modules' : '' )
            . '. Returns { modules: [{ id, name, active }] }. Requires JetEngine and manage_options.';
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
            'properties' => (object) array(),
        );
    }

    public function execute( array $arguments ) {
        return array( 'modules' => self::modules() );
    }

    public static function modules(): array {
        $manager = self::jet_engine()->modules ?? null;
        if ( ! is_object( $manager ) || ! method_exists( $manager, 'get_all_modules' ) || ! method_exists( $manager, 'get_active_modules' ) ) {
            throw Detailed_Runtime_Error::fitted( 'JetEngine\'s modules manager is missing on this site. Nothing was read.' );
        }
        $active  = $manager->get_active_modules();
        $modules = array();
        foreach ( $manager->get_all_modules() as $id => $name ) {
            $modules[] = array(
                'id'     => (string) $id,
                'name'   => (string) $name,
                'active' => in_array( $id, $active, true ),
            );
        }
        return $modules;
    }
}
