<?php

namespace Easy_MCP_AI\Tools\Forminator;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Forminator_Tool {

    public function get_category() {
        return 'forminator';
    }

    public function get_required_capability() {
        return Forminator_Store::capability();
    }

    protected function form_id_argument( array $arguments ): int {
        $this->validate_required( $arguments, array( 'form_id' ) );
        return $this->parse_required_id( $arguments['form_id'], 'form_id' );
    }
}
