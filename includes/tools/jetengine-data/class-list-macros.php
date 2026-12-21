<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Macros extends Base_Tool {

    use JetEngine_Data_Tool;

    const FEATURE = '\Jet_Engine\MCP_Tools\Feature_Get_Macros';

    const FEATURE_FILE = 'includes/core/mcp-tools/features/get-macros.php';

    public function get_name() {
        return 'wp_jetengine_list_macros';
    }

    public function get_description() {
        return 'Lists JetEngine\'s macros (%current_id%, %queried_term%, %current_meta|field%…), the placeholders JetEngine\'s queries and dynamic content read, with each one\'s arguments and an example, as JetEngine\'s own macro list for AI tools gives them. Returns { macros: [{ name, label, arguments, example }] }. Requires JetEngine and manage_options.';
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
        $engine = self::jet_engine();
        $class  = self::FEATURE;
        if ( ! class_exists( $class ) && method_exists( $engine, 'plugin_path' ) ) {
            $file = $engine->plugin_path( self::FEATURE_FILE );
            if ( is_readable( $file ) ) {
                require_once $file;
            }
        }
        if ( ! class_exists( $class ) || ! method_exists( $class, 'callback' ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine %s no longer offers its macro list for AI tools, which this tool was built against (JetEngine 3.9.2). Nothing was read.', defined( 'JET_ENGINE_VERSION' ) ? (string) constant( 'JET_ENGINE_VERSION' ) : 'on this site' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $feature = ( new \ReflectionClass( $class ) )->newInstanceWithoutConstructor();
        $result  = $feature->callback( array() );
        if ( \is_wp_error( $result ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine refused: %s', rtrim( $result->get_error_message(), '.' ) . '.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! is_array( $result ) || ! is_array( $result['macros'] ?? null ) ) {
            throw Detailed_Runtime_Error::fitted( 'JetEngine\'s macro list answered without its macros.' );
        }
        return array( 'macros' => array_values( $result['macros'] ) );
    }
}
