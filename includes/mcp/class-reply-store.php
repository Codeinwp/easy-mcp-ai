<?php

namespace Easy_MCP_AI\MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Reply_Store {

    const TTL = 900;

    const MAX_RESULTS = 10;

    const MAX_CALLER_BYTES = 8388608;

    const MAX_RESULT_BYTES = 4194304;

    const CHUNK_BYTES = 262144;

    const PREFIX = 'easy_mcp_ai_reply_';

    const INDEX_PREFIX = 'easy_mcp_ai_replies_';

    public static function put( string $text, string $tool, array $tools, bool $write, array $caller ): ?string {
        $bytes = strlen( $text );
        if ( $bytes > self::MAX_RESULT_BYTES ) {
            return null;
        }
        $caller = self::caller( $caller );
        $id     = 'r_' . bin2hex( random_bytes( 16 ) );
        $key    = self::key( $id );
        $chunks = self::pieces( $text );
        $record = array(
            'tool'    => $tool,
            'tools'   => array_values( array_filter( $tools, 'is_string' ) ),
            'write'   => $write,
            'caller'  => $caller,
            'expires' => time() + self::TTL,
            'bytes'   => $bytes,
            'chunks'  => count( $chunks ),
        );
        $dropped = array();
        try {
            $kept = self::write( $key, $record );
            foreach ( $chunks as $number => $chunk ) {
                $kept = $kept && self::write( self::chunk_key( $key, $number ), $chunk );
            }
            list( $index, $dropped ) = self::make_room( $caller, $bytes );
            $index[]                 = array(
                'key'     => $key,
                'bytes'   => $bytes,
                'chunks'  => $record['chunks'],
                'expires' => $record['expires'],
            );
            $kept                    = $kept && self::write_index( self::index_key( $caller ), $index, $key, $record );
        } catch ( \Throwable $e ) {
            $kept = false;
        }
        if ( ! $kept ) {
            self::forget( $key, $record['chunks'] );
            return null;
        }
        foreach ( $dropped as $entry ) {
            self::forget( $entry['key'], $entry['chunks'] );
        }
        return $id;
    }

    private static function pieces( string $text ): array {
        $pieces = array();
        $total  = strlen( $text );
        for ( $at = 0; $at < $total; $at = $end ) {
            $end      = Reply_Fit::character_start( $text, min( $total, $at + self::CHUNK_BYTES ) );
            $pieces[] = substr( $text, $at, $end - $at );
        }
        return $pieces;
    }

    public static function get( string $id, array $caller ): ?array {
        $key    = self::key( $id );
        $record = \get_transient( $key );
        if ( ! self::is_record( $record ) ) {
            return null;
        }
        if ( time() >= $record['expires'] ) {
            self::forget( $key, $record['chunks'] );
            return null;
        }
        if ( self::caller( $caller ) !== $record['caller'] ) {
            return null;
        }
        $text = '';
        for ( $number = 0; $number < $record['chunks']; $number++ ) {
            $chunk = \get_transient( self::chunk_key( $key, $number ) );
            if ( ! is_string( $chunk ) ) {
                return null;
            }
            $text .= $chunk;
        }
        if ( strlen( $text ) !== $record['bytes'] ) {
            return null;
        }
        return array(
            'text'  => $text,
            'tool'  => $record['tool'],
            'tools' => $record['tools'],
            'write' => $record['write'],
        );
    }

    private static function make_room( array $caller, int $bytes ): array {
        $stored = \get_transient( self::index_key( $caller ) );
        $index  = array();
        $now    = time();
        foreach ( is_array( $stored ) ? $stored : array() as $entry ) {
            if ( ! is_array( $entry ) || ! isset( $entry['key'], $entry['bytes'], $entry['chunks'], $entry['expires'] ) || ! is_string( $entry['key'] ) ) {
                continue;
            }
            $entry = array(
                'key'     => $entry['key'],
                'bytes'   => (int) $entry['bytes'],
                'chunks'  => (int) $entry['chunks'],
                'expires' => (int) $entry['expires'],
            );
            if ( $now >= $entry['expires'] ) {
                self::forget( $entry['key'], $entry['chunks'] );
                continue;
            }
            if ( ! self::is_record( \get_transient( $entry['key'] ) ) ) {
                continue;
            }
            $index[] = $entry;
        }
        $dropped = array();
        while ( array() !== $index && ( count( $index ) >= self::MAX_RESULTS || array_sum( array_column( $index, 'bytes' ) ) + $bytes > self::MAX_CALLER_BYTES ) ) {
            $dropped[] = array_shift( $index );
        }
        return array( $index, $dropped );
    }

    private static function write( string $key, $value ): bool {
        if ( ! \set_transient( $key, $value, self::TTL ) ) {
            return false;
        }
        return ! \wp_using_ext_object_cache() || \wp_cache_get( $key, 'transient', true ) === $value;
    }

    private static function write_index( string $index_key, array $index, string $key, array $record ): bool {
        if ( ! \set_transient( $index_key, $index, self::TTL ) ) {
            return false;
        }
        return ! \wp_using_ext_object_cache()
            || ( is_array( \wp_cache_get( $index_key, 'transient', true ) ) && \wp_cache_get( $key, 'transient', true ) === $record );
    }

    private static function forget( string $key, int $chunks ): void {
        \delete_transient( $key );
        $chunks = min( $chunks, (int) ceil( self::MAX_RESULT_BYTES / ( self::CHUNK_BYTES - 3 ) ) );
        for ( $number = 0; $number < $chunks; $number++ ) {
            \delete_transient( self::chunk_key( $key, $number ) );
        }
    }

    private static function is_record( $record ): bool {
        return is_array( $record )
            && isset( $record['tool'], $record['tools'], $record['write'], $record['caller'], $record['expires'], $record['bytes'], $record['chunks'] )
            && is_string( $record['tool'] ) && is_array( $record['tools'] ) && is_bool( $record['write'] ) && is_array( $record['caller'] )
            && is_int( $record['expires'] ) && is_int( $record['bytes'] ) && is_int( $record['chunks'] )
            && array_values( array_filter( $record['tools'], 'is_string' ) ) === $record['tools'];
    }

    private static function caller( array $caller ): array {
        return array(
            'auth_source'     => (string) ( $caller['auth_source'] ?? '' ),
            'token_id'        => (int) ( $caller['token_id'] ?? 0 ),
            'oauth_client_id' => isset( $caller['oauth_client_id'] ) && is_string( $caller['oauth_client_id'] ) ? $caller['oauth_client_id'] : null,
            'wp_user_id'      => (int) ( $caller['wp_user_id'] ?? 0 ),
        );
    }

    private static function key( string $id ): string {
        return self::PREFIX . hash( 'sha256', $id );
    }

    private static function chunk_key( string $key, int $number ): string {
        return $key . '_' . $number;
    }

    private static function index_key( array $caller ): string {
        return self::INDEX_PREFIX . hash( 'sha256', (string) \wp_json_encode( $caller ) );
    }
}
