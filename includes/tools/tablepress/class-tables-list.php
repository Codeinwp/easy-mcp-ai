<?php

namespace Easy_MCP_AI\Tools\Tablepress;

use Easy_MCP_AI\Builders\Addons\Stored_Option;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Option_Lock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Tables_List {

    const OPTION = 'tablepress_tables';

    const LOCK = 'easy_mcp_ai_tablepress_tables_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const ADD_TRIES = 5;

    const WRITE_TRIES = 20;

    private $read = null;

    private $written = false;

    private $unlisted = 0;

    private $id_taken = false;

    public static function change( callable $work ) {
        $lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, 'Easy MCP' );
        try {
            for ( $try = 1; true; $try++ ) {
                $list = new self();
                try {
                    return $list->run( $work );
                } catch ( \RuntimeException $e ) {
                    if ( 0 !== $list->unlisted ) {
                        \wp_delete_post( $list->unlisted, true );
                    }
                    if ( ! $list->id_taken || $try >= self::ADD_TRIES ) {
                        throw $e;
                    }
                }
            }
        } finally {
            Option_Lock::release( self::LOCK, $lock );
        }
    }

    private function run( callable $work ) {
        $stored = self::stored();
        if ( null === $stored ) {
            throw Tablepress_Store::refusal( 'TablePress\'s list of tables cannot be read from the database.' );
        }
        \add_filter( 'pre_update_option_' . self::OPTION, array( $this, 'store' ), PHP_INT_MAX, 2 );
        try {
            $this->hand_over( $stored['tables'] );
            $result = $work();
            if ( ! $this->written ) {
                throw Detailed_Runtime_Error::fitted( 'TablePress ran, but its list of tables could not be confirmed as stored: an added table may be missing from it, and a deleted one still on it. Look at the list before another call.' );
            }
            $this->hand_over( $this->read );
            return $result;
        } finally {
            \remove_filter( 'pre_update_option_' . self::OPTION, array( $this, 'store' ), PHP_INT_MAX );
        }
    }

    private function hand_over( array $tables ): void {
        $this->read = null;
        Tablepress_Store::model()->_debug_update_tables( $tables );
        $this->read = $tables;
    }

    public function store( $value, $old ) {
        if ( null === $this->read ) {
            return $old;
        }
        $tables  = json_decode( $value, true );
        $added   = array_diff_key( $tables['table_post'], $this->read['table_post'] );
        $removed = array_diff_key( $this->read['table_post'], $tables['table_post'] );
        if ( array() === $added && array() === $removed ) {
            return $old;
        }
        for ( $try = 1; $try <= self::WRITE_TRIES; $try++ ) {
            if ( $try > 1 ) {
                usleep( random_int( 1000, 20000 ) );
            }
            $stored = self::stored();
            if ( null === $stored ) {
                continue;
            }
            $now = $stored['tables'];
            if ( array() !== $added && ( $now['last_id'] !== $this->read['last_id'] || array() !== array_intersect_key( $added, $now['table_post'] ) ) ) {
                $this->unlisted = (int) reset( $added );
                $this->id_taken = true;
                throw Tablepress_Store::refusal( 'Tables kept being added in TablePress while this call added its own.' );
            }
            $now['last_id']    = max( $now['last_id'], $tables['last_id'] );
            $now['table_post'] = array_diff( $now['table_post'], $removed ) + $added;
            uksort( $now['table_post'], 'strnatcasecmp' );
            if ( self::replace( $stored['raw'], (string) \wp_json_encode( $now ) ) ) {
                $this->read    = $now;
                $this->written = true;
                return $old;
            }
        }
        if ( array() !== $added ) {
            $this->unlisted = (int) reset( $added );
            throw Tablepress_Store::refusal( 'The database did not store the new table in TablePress\'s list of tables.' );
        }
        return $old;
    }

    private static function stored(): ?array {
        global $wpdb;
        $select = $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION );
        $raw    = $wpdb->get_var( $select ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- prepared above; past the option caches, which hold this request's own read.
        if ( null === $raw && '' === (string) $wpdb->last_error ) {
            $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'on')", self::OPTION, '{"last_id":0,"table_post":[]}' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- add_option() would write over a list stored since.
            Stored_Option::forget( array( self::OPTION ) );
            $raw = $wpdb->get_var( $select ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- as above.
        }
        $tables = is_string( $raw ) ? json_decode( $raw, true ) : null;
        return is_int( $tables['last_id'] ?? null ) && is_array( $tables['table_post'] ?? null ) ? array(
            'raw'    => $raw,
            'tables' => $tables,
        ) : null;
    }

    private static function replace( string $read, string $new ): bool {
        global $wpdb;
        if ( 1 !== (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s", $new, self::OPTION, $read ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a compare-and-swap cannot go through the options cache.
            return false;
        }
        Stored_Option::forget( array( self::OPTION ) );
        \do_action( 'update_option_' . self::OPTION, $read, $new, self::OPTION ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- WordPress's own.
        \do_action( 'updated_option', self::OPTION, $read, $new ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own.
        return true;
    }
}
