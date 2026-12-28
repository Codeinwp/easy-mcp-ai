<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Failed_Statements {

    private $db;

    private $recorded;

    public function __construct( object $db ) {
        $this->db       = $db;
        $this->recorded = count( self::record() );
        if ( isset( $db->last_error ) ) {
            $db->last_error = '';
        }
    }

    public function read( string ...$tables ): bool {
        foreach ( $this->statements() as $statement ) {
            foreach ( $tables as $table ) {
                if ( '' !== $table && self::selects_from( $statement, $table ) ) {
                    return true;
                }
            }
        }
        return false;
    }

    public function any(): bool {
        return array() !== $this->statements();
    }

    private const QUOTED_OR_COMMENT = '/`(?:[^`]++|``)*+(?:`|\z)'
        . '|([\'"])(?:[^\'"\\\\]++|\\\\.|(?!\1).)*+(?:\1|\z)'
        . '|\/\*(?:[^*]++|\*(?!\/))*+(?:\*\/|\z)'
        . '|(?:--(?=[\x01-\x20\x7f])|#)[^\n\x00]*+/';

    private static function selects_from( string $statement, string $table ): bool {
        $sql = preg_replace_callback(
            self::QUOTED_OR_COMMENT,
            static function ( array $found ) use ( $table ): string {
                if ( '`' === $found[0][0] ) {
                    return '`' . $table . '`' === $found[0] ? ' ' . $table . ' ' : '`';
                }
                return '' === ( $found[1] ?? '' ) ? ' ' : "'";
            },
            $statement
        );
        if ( ! is_string( $sql ) ) {
            return false;
        }

        $part   = '[A-Za-z0-9_$\\x80-\\xff]';
        $from   = '(?<!' . $part . ')(?<!@)(?i:FROM)(?!' . $part . ')';
        $select = '\s*+(?i:SELECT)(?!' . $part . ')'
            . '(?:(?<group>\((?:[^();]++|(?&group))*+\))|\.' . $part . '++|(?!' . $from . ')[^();])*+'
            . $from . '\s*+';
        $reads  = '/^(?<select>' . $select . ')(?:\((?&select))*+'
            . '(?:(?:' . $part . '++|`)\s*+\.\s*+)?' . preg_quote( $table, '/' ) . '(?!' . $part . ')(?!\s*+\.)/';
        return 1 === preg_match( $reads, $sql );
    }

    private function statements(): array {
        $statements = array();
        foreach ( array_slice( self::record(), $this->recorded ) as $error ) {
            if ( is_array( $error ) && isset( $error['query'] ) && is_string( $error['query'] ) ) {
                $statements[] = $error['query'];
            }
        }
        if ( '' !== (string) ( $this->db->last_error ?? '' ) ) {
            $statements[] = (string) ( $this->db->last_query ?? '' );
        }
        return $statements;
    }

    private static function record(): array {
        return isset( $GLOBALS['EZSQL_ERROR'] ) && is_array( $GLOBALS['EZSQL_ERROR'] ) ? $GLOBALS['EZSQL_ERROR'] : array();
    }
}
