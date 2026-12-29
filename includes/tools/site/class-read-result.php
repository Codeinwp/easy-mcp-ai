<?php
namespace Easy_MCP_AI\Tools\Site;

use Easy_MCP_AI\Config;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Reply_Fit;
use Easy_MCP_AI\MCP\Reply_Limit;
use Easy_MCP_AI\MCP\Reply_Store;
use Easy_MCP_AI\MCP\Server;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Posts\Text_Matcher;
use Easy_MCP_AI\Tools\Search\Site_Finder;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Read_Result extends Base_Tool {

    const SEARCH_MAX = 200;

    const SEARCH_LEAD = 200;

    public function get_name() {
        return Reply_Fit::READ_TOOL;
    }

    public function get_description() {
        return sprintf(
            'Reads more of a tool result that was too long for one response. A long result arrives as its first part, starting with a line "[Partial result of ..." that names a `result_id` and the `offset` of the next part: call this tool with both to read on, and repeat with the new offset until a part ends with "[End of result.]". The parts joined in order are the original result exactly; one part alone is a slice of text, not a complete value, so never save a part back to the site. With `search`, returns the part that starts just before the first place the text is found at or after `offset`, instead of reading every part. A result is kept for %d minutes and only for the connection that received it; after that, run the original read again (never a write: read the item it changed instead). This tool runs nothing again and changes nothing.',
            (int) ( Reply_Store::TTL / 60 )
        );
    }

    public function get_category() {
        return 'site';
    }

    public function get_required_capability() {
        return 'read';
    }

    public function get_annotations() {
        return array(
            'title'           => 'Read Result',
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_covers(): string {
        return 'read the rest of a long tool result, continue a partial result';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'result_id' => array(
                    'type'        => 'string',
                    'description' => 'The `result_id` named in the first line of the partial result.',
                ),
                'offset'    => array(
                    'type'        => 'integer',
                    'minimum'     => 0,
                    'description' => 'The byte to start at: the `offset` the previous part named. Default 0, the start of the result.',
                ),
                'search'    => array(
                    'type'        => 'string',
                    'description' => sprintf( 'Text to find in the result, at or after `offset`, at most %d characters. Letters match in either case. The reply starts just before the first match and says where it is.', self::SEARCH_MAX ),
                ),
            ),
            'required'   => array( 'result_id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'result_id' ) );
        $caller = Server::current_call_identity();
        $kept   = null !== $caller && is_string( $arguments['result_id'] ) ? Reply_Store::get( $arguments['result_id'], $caller ) : null;
        if ( null === $kept ) {
            throw new Detailed_Tool_Error(
                'No result is kept under this result_id for this connection.',
                sprintf(
                    'A result is kept for %d minutes, and only for the connection that received it. If the original call was a read, run it again, with narrower arguments where it takes them. If it was a write, do not run it again: read the item it changed instead.',
                    (int) ( Reply_Store::TTL / 60 )
                )
            );
        }
        $status = Server::current_call_tool_status( $kept['tool'] );
        if ( null === $status || 'available' !== $status['status'] ) {
            throw new \RuntimeException( sprintf( 'This result came from %s, which this connection can no longer call, so the rest of it is not returned.', $kept['tool'] ) );
        }
        foreach ( $kept['tools'] as $ran ) {
            if ( false === Server::current_call_holds_capability_of( $ran ) ) {
                throw new \RuntimeException( sprintf( 'This result came from %1$s, which ran %2$s, a tool this connection\'s user can no longer use, so the rest of it is not returned.', $kept['tool'], $ran ) );
            }
        }

        $total  = strlen( $kept['text'] );
        $offset = $arguments['offset'] ?? 0;
        $offset = is_string( $offset ) ? trim( $offset, " \t\n\r\0\v\f" ) : $offset;
        $offset = '' === $offset ? 0 : $offset;
        if ( ! is_numeric( $offset ) || $offset < 0 || $offset >= $total ) {
            throw new \InvalidArgumentException( sprintf( 'offset must be from 0 to %1$d: this result is %2$d bytes long.', $total - 1, $total ) );
        }
        $offset = (int) $offset;

        $note   = '';
        $search = isset( $arguments['search'] ) && is_string( $arguments['search'] ) ? $arguments['search'] : '';
        if ( mb_strlen( $search ) > self::SEARCH_MAX ) {
            throw new \InvalidArgumentException( sprintf( 'search must be at most %d characters: send a shorter phrase from the text you are looking for.', self::SEARCH_MAX ) );
        }
        if ( '' !== $search ) {
            $found = self::find( $kept['text'], $search, $offset );
            if ( null === $found ) {
                return sprintf( '[No match for %1$s at or after byte %2$d of this result of %3$s (%4$d bytes). Nothing was run again.]', (string) wp_json_encode( $search, Server::RESULT_JSON_FLAGS ), $offset, $kept['tool'], $total );
            }
            $note   = sprintf( ' First match of %1$s at or after byte %2$d: byte %3$d.', (string) wp_json_encode( $search, Server::RESULT_JSON_FLAGS ), $offset, $found )
                . ( $found + 1 < $total ? sprintf( ' For the next match, search again with offset %d.', $found + 1 ) : ' No later match is possible: it is at the last byte.' );
            $offset = max( $offset, $found - self::SEARCH_LEAD );
        }

        $limit = Reply_Limit::bytes();
        return Reply_Fit::part( $kept['text'], $offset, 0 === $limit ? Config::REPLY_MAX_BYTES : $limit, $kept['tool'], $arguments['result_id'], $kept['write'], $note );
    }

    private static function find( string $text, string $search, int $offset ): ?int {
        $once  = '';
        $twice = '';
        $chars = preg_split( '//u', $search, -1, PREG_SPLIT_NO_EMPTY );
        foreach ( is_array( $chars ) ? $chars : array() as $char ) {
            $escaped = array();
            $nested  = array();
            foreach ( strlen( $char ) > 1 ? Site_Finder::fold_class( $char ) : array( $char ) as $case ) {
                $json      = self::json_inner( $case );
                $escaped[] = preg_quote( $json, '/' );
                $nested[]  = preg_quote( self::json_inner( $json ), '/' );
            }
            $once  .= '(?:' . implode( '|', $escaped ) . ')';
            $twice .= '(?:' . implode( '|', $nested ) . ')';
        }
        $found = Text_Matcher::position( $text, $search, $offset );
        foreach ( array( $once, $twice ) as $pattern ) {
            if ( '' !== $pattern && 1 === preg_match( '/' . $pattern . '/i', $text, $match, PREG_OFFSET_CAPTURE, $offset ) ) {
                $found = min( $found ?? $match[0][1], $match[0][1] );
            }
        }
        return $found;
    }

    private static function json_inner( string $text ): string {
        return substr( (string) wp_json_encode( $text, Server::RESULT_JSON_FLAGS ), 1, -1 );
    }
}
