<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Count_Unread extends \RuntimeException {

    public function __construct( string $what ) {
        parent::__construct( sprintf( 'The database did not answer the count of %s, so no count is given. Try again. Nothing was changed.', $what ) );
    }
}
