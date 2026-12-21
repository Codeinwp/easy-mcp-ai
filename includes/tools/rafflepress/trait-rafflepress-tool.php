<?php

namespace Easy_MCP_AI\Tools\RafflePress;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait RafflePress_Tool {

    public function get_category() {
        return 'rafflepress';
    }

    public function get_required_capability() {
        return RafflePress_Store::capability();
    }

    public function records_database_writes(): bool {
        $annotations = $this->get_annotations();
        return empty( $annotations['readOnlyHint'] );
    }
}
