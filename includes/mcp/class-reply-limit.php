<?php

namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\Config;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Reply_Limit {

    const FILTER = 'easy_mcp_ai_reply_max_bytes';

    const MAX_LINES = 1800;

    const COLLECT_BYTES = 1048576;

    const CLAUDE_CODE_CHARS = 50000;

    public static function bytes(): int {
        $configured = (int) Config::get( 'reply_max_bytes' );
        try {
            $filtered = Config::validate( 'reply_max_bytes', \apply_filters( self::FILTER, $configured ), $valid );
        } catch ( \Throwable $e ) {
            return $configured;
        }
        return $valid ? (int) $filtered : $configured;
    }

    public static function budget( int $own ): int {
        $limit = self::bytes();
        return 0 === $limit ? $own : min( $own, $limit );
    }

    public static function collect( int $own ): int {
        return Server::current_call_reply_is_paged() ? max( $own, self::COLLECT_BYTES ) : $own;
    }

    public static function claude_code_chars(): ?int {
        $limit = self::bytes();
        return $limit > self::CLAUDE_CODE_CHARS ? $limit : null;
    }
}
