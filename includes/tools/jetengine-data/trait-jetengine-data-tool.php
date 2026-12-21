<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Option_Lock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait JetEngine_Data_Tool {
    private static $data_lock_name = 'easy_mcp_ai_jetengine_data_lock';

    private static $data_lock_ttl = 30;

    private $data_lock = '';

    public function get_category() {
        return 'jetengine';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    protected static function jet_engine(): object {
        $engine = function_exists( 'jet_engine' ) ? \jet_engine() : null;
        if ( ! is_object( $engine ) ) {
            throw Detailed_Runtime_Error::fitted( 'JetEngine is not active on this site. Nothing was read or changed.' );
        }
        return $engine;
    }

    protected function while_locked( callable $write ) {
        $this->data_lock = Option_Lock::acquire_waiting( self::$data_lock_name, self::$data_lock_ttl, 10, 'JetEngine' );
        try {
            return $write();
        } finally {
            Option_Lock::release( self::$data_lock_name, $this->data_lock );
            $this->data_lock = '';
        }
    }

    protected function keep_lock(): void {
        $renewed = Option_Lock::renew( self::$data_lock_name, $this->data_lock );
        if ( '' === $renewed ) {
            throw Detailed_Runtime_Error::fitted( Option_Lock::lost_cause( 'JetEngine', self::$data_lock_ttl ) . ', so nothing was saved.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $this->data_lock = $renewed;
    }
}
