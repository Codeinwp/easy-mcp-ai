<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Database_Read {

    private $db;

    private $mark = null;

    private $before = null;

    private $failed = null;

    private $watch = array();

    public function __construct( object $db ) {
        $this->db = $db;
        if ( isset( $db->last_error ) ) {
            $db->last_error = '';
        }
        if ( ! property_exists( $db, 'last_result' ) ) {
            return;
        }
        $this->before    = $db->last_result;
        $this->mark      = new \stdClass();
        $db->last_result = array( $this->mark );
        if ( function_exists( 'add_filter' ) ) {
            $this->watch_statement( $db, $this->mark );
        }
    }

    private function watch_statement( object $db, \stdClass $mark ): void {
        $depth = 0;
        $open  = true;
        $enter = static function ( $query ) use ( &$depth ) {
            ++$depth;
            return $query;
        };
        $leave = static function ( $query ) use ( $db, $mark, &$depth, &$open ) {
            if ( ! $open || 0 !== --$depth ) {
                return $query;
            }
            if ( $query ) {
                $open = false;
            } else {
                $db->last_result = array( $mark );
            }
            return $query;
        };
        $this->watch = array(
            PHP_INT_MIN => $enter,
            PHP_INT_MAX => $leave,
        );
        foreach ( $this->watch as $priority => $callback ) {
            \add_filter( 'query', $callback, $priority );
        }
    }

    public function __destruct() {
        $this->close();
    }

    public function failed(): bool {
        if ( null !== $this->failed ) {
            return $this->failed;
        }
        $this->close();
        $skipped = null !== $this->mark && array( $this->mark ) === $this->db->last_result;
        if ( $skipped ) {
            $this->db->last_result = $this->before;
        }
        $this->failed = $skipped || '' !== (string) ( $this->db->last_error ?? '' );
        return $this->failed;
    }

    private function close(): void {
        foreach ( $this->watch as $priority => $callback ) {
            \remove_filter( 'query', $callback, $priority );
        }
        $this->watch = array();
    }
}
