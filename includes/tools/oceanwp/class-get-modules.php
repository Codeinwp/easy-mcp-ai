<?php
namespace Easy_MCP_AI\Tools\OceanWP;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Modules extends Base_Tool {

    use OceanWP_Tool;

    public function get_name() {
        return 'wp_oceanwp_get_modules';
    }

    public function get_description() {
        return 'Reads which Ocean Extra modules are switched on, as OceanWP › Theme Panel shows them: the Customizer panels, the Ocean Extra widgets, the post types that show the "OceanWP Settings" box, the OceanWP library (My Library), the front-end style editor default for new items, and SVG uploads. No arguments. Returns { panels: [{ name, label, on }], widgets: [{ name, on }], box_post_types: [{ name, label, on }], library, front_end_style_editor, svg_uploads }. ' . ( Post_Type_Tool_Hint::may_describe( 'wp_oceanwp_update_modules' ) ? 'Change them with wp_oceanwp_update_modules; svg_uploads is read only here. ' : 'svg_uploads is read only here. ' ) . 'Requires the OceanWP theme with the Ocean Extra plugin, and the administrator role, or a network super admin (Ocean Extra\'s own check for its theme panel, current_user_can( \'administrator\' )).';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => new \stdClass(),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        self::require_ocean_extra();
        if ( ! Ocean_Extra::user_is_administrator() ) {
            throw new \RuntimeException( 'Ocean Extra\'s theme panel answers administrators only: ' . Ocean_Extra::NOT_ADMINISTRATOR . ' Nothing was read.' );
        }
        $modules = Ocean_Extra::modules();
        $labels  = array_column( Ocean_Extra::panels(), 'label', 'name' );
        $reply   = array(
            'panels'                 => array(),
            'widgets'                => array(),
            'box_post_types'         => array(),
            'library'                => $modules['library'],
            'front_end_style_editor' => $modules['front_end_style_editor'],
            'svg_uploads'            => $modules['svg_uploads'],
        );
        foreach ( $modules['panels'] as $name => $on ) {
            $reply['panels'][] = array(
                'name'  => (string) $name,
                'label' => $labels[ $name ] ?? '',
                'on'    => $on,
            );
        }
        foreach ( $modules['widgets'] as $name => $on ) {
            $reply['widgets'][] = array(
                'name' => (string) $name,
                'on'   => $on,
            );
        }
        foreach ( $modules['box_post_types'] as $name => $on ) {
            $reply['box_post_types'][] = array(
                'name'  => (string) $name,
                'label' => self::post_type_label( (string) $name ),
                'on'    => $on,
            );
        }
        return $reply;
    }

    private static function post_type_label( string $name ): string {
        $type = \get_post_type_object( $name );
        if ( is_object( $type ) && isset( $type->labels->singular_name ) ) {
            return (string) $type->labels->singular_name;
        }
        return ucwords( str_replace( array( '_', '-' ), ' ', $name ) );
    }
}
