<?php
namespace Easy_MCP_AI\Approvals;

use Easy_MCP_AI\Database_Read;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table; the name is prefix + a constant, never input, and approval state must be read fresh.

class Wpdb_Approval_Store implements Approval_Store {

    const DECLINE_OPTION_PREFIX = 'easy_mcp_ai_approval_void_';

    const FORMATS = array(
        'approval_id' => '%s', 'auth_source' => '%s', 'token_id' => '%d', 'oauth_client_id' => '%s',
        'wp_user_id' => '%d', 'tool_name' => '%s', 'client_protocol' => '%s', 'client_capabilities' => '%s', 'arguments' => '%s', 'args_hash' => '%s',
        'preview' => '%s', 'details' => '%s', 'preview_hash' => '%s', 'status' => '%s', 'card_secret_hash' => '%s',
        'decided_by' => '%d', 'decided_at' => '%s', 'decision_via' => '%s', 'audit_id' => '%d',
        'executed_audit_id' => '%d', 'result' => '%s', 'signature' => '%s', 'created_at' => '%s',
        'expires_at' => '%s', 'consumed_at' => '%s',
        'grant_id' => '%s', 'grant_shape' => '%s', 'grant_until' => '%s', 'grant_uses' => '%d',
    );

    private function table() {
        return Approval_Schema::table_name();
    }

    private function formats( array $fields ) {
        $formats = array();
        foreach ( array_keys( $fields ) as $key ) {
            $formats[] = isset( self::FORMATS[ $key ] ) ? self::FORMATS[ $key ] : '%s';
        }
        return $formats;
    }

    public function create( array $row ): bool {
        global $wpdb;
        $row = array_filter( array_intersect_key( $row, self::FORMATS ), static function ( $value ) {
            return null !== $value;
        } );
        return false !== $wpdb->insert( $this->table(), $row, $this->formats( $row ) );
    }

    public function find( $approval_id ) {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$this->table()}` WHERE approval_id = %s LIMIT 1", (string) $approval_id ), ARRAY_A );
        return is_array( $row ) ? $row : null;
    }

    public function find_latest( array $identity, $tool_name, $args_hash, $status ) {
        global $wpdb;
        $client = isset( $identity['oauth_client_id'] ) && is_string( $identity['oauth_client_id'] ) ? $identity['oauth_client_id'] : '';
        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `{$this->table()}` WHERE auth_source = %s AND token_id = %d AND COALESCE(oauth_client_id, '') = %s AND wp_user_id = %d AND tool_name = %s AND args_hash = %s AND status = %s ORDER BY id DESC LIMIT 1",
            (string) $identity['auth_source'], (int) $identity['token_id'], $client, (int) $identity['wp_user_id'], (string) $tool_name, (string) $args_hash, (string) $status
        ), ARRAY_A );
        return is_array( $row ) ? $row : null;
    }

    public function find_pending( array $identity, $now, $limit ) {
        global $wpdb;
        $client = isset( $identity['oauth_client_id'] ) && is_string( $identity['oauth_client_id'] ) ? $identity['oauth_client_id'] : '';
        $rows   = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `{$this->table()}` WHERE auth_source = %s AND token_id = %d AND COALESCE(oauth_client_id, '') = %s AND wp_user_id = %d AND status = 'pending' AND expires_at > %s AND tool_name <> %s ORDER BY id ASC LIMIT %d",
            (string) $identity['auth_source'], (int) $identity['token_id'], $client, (int) $identity['wp_user_id'], (string) $now, \Easy_MCP_AI\Feedback\Feedback_Queue::ROW_TOOL, (int) $limit
        ), ARRAY_A );
        return is_array( $rows ) ? array_values( $rows ) : array();
    }

    public function decide( $approval_id, $status, $decided_by, $decision_via, $now ) {
        global $wpdb;
        $clear    = Approval_Gate::STATUS_DENIED === $status ? ', arguments = NULL' : '';
        $affected = $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->table()}` SET status = %s, decided_by = %d, decided_at = %s, decision_via = %s{$clear} WHERE approval_id = %s AND status = 'pending' AND expires_at > %s",
            (string) $status, (int) $decided_by, (string) $now, (string) $decision_via, (string) $approval_id, (string) $now
        ) );
        if ( 1 === (int) $affected && Approval_Gate::STATUS_DENIED === $status ) {
            \Easy_MCP_AI\Usage\Connect_Counters::approval_denied();
        }
        return 1 === (int) $affected;
    }

    public function claim( $approval_id, $now ) {
        global $wpdb;
        $affected = $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->table()}` SET status = 'consumed', consumed_at = %s, arguments = NULL WHERE approval_id = %s AND status = 'approved' AND expires_at > %s",
            (string) $now, (string) $approval_id, (string) $now
        ) );
        return 1 === (int) $affected;
    }

    public function take_replay( $approval_id ) {
        global $wpdb;
        $affected = $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->table()}` SET decision_via = 'card_replayed' WHERE approval_id = %s AND status = 'consumed' AND decision_via = 'card'",
            (string) $approval_id
        ) );
        return false === $affected ? null : 1 === (int) $affected;
    }

    public function supersede_replays( $since ) {
        global $wpdb;
        $suppressed = method_exists( $wpdb, 'suppress_errors' ) ? $wpdb->suppress_errors( true ) : null;
        try {
            $wpdb->query( $wpdb->prepare(
                "UPDATE `{$this->table()}` SET decision_via = 'card_superseded' WHERE status = 'consumed' AND decision_via = 'card' AND consumed_at >= %s AND result IS NOT NULL AND result <> ''",
                (string) $since
            ) );
        } finally {
            if ( null !== $suppressed ) {
                $wpdb->suppress_errors( $suppressed );
            }
        }
    }

    public function withdraw( $approval_id, $decided_by, $decision_via, $now ) {
        global $wpdb;
        $affected = $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->table()}` SET status = 'denied', decided_by = %d, decided_at = %s, decision_via = %s, arguments = NULL WHERE approval_id = %s AND status = 'approved' AND expires_at > %s",
            (int) $decided_by, (string) $now, (string) $decision_via, (string) $approval_id, (string) $now
        ) );
        if ( 1 === (int) $affected ) {
            \Easy_MCP_AI\Usage\Connect_Counters::approval_denied();
        }
        return 1 === (int) $affected;
    }

    public function hold_decline( $approval_id, $until ) {
        $name = self::DECLINE_OPTION_PREFIX . $approval_id;
        \update_option( $name, (int) $until, false );
        return (int) $until === $this->held_decline_until( $approval_id );
    }

    public function hold_replay( $approval_id, $until ) {
        global $wpdb;
        $affected = $wpdb->query( $wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
            self::DECLINE_OPTION_PREFIX . $approval_id,
            (string) (int) $until
        ) );
        return false === $affected ? null : 1 === (int) $affected;
    }

    public function held_decline_until( $approval_id ) {
        global $wpdb;
        $read  = new Database_Read( $wpdb );
        $value = $wpdb->get_var( $wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
            self::DECLINE_OPTION_PREFIX . $approval_id
        ) );
        if ( $read->failed() ) {
            return null;
        }
        if ( null === $value ) {
            return 0;
        }
        return is_string( $value ) && ctype_digit( $value ) ? (int) $value : 0;
    }

    public function release_decline( $approval_id ) {
        \delete_option( self::DECLINE_OPTION_PREFIX . $approval_id );
    }

    public function delete_expired_declines( $now, $limit = 500 ) {
        global $wpdb;
        $names = $wpdb->get_col( $wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d LIMIT %d",
            $wpdb->esc_like( self::DECLINE_OPTION_PREFIX ) . '%',
            (int) $now,
            (int) $limit
        ) );
        $deleted = 0;
        foreach ( (array) $names as $name ) {
            $deleted += \delete_option( (string) $name ) ? 1 : 0;
        }
        return $deleted;
    }

    public function start_grant( $approval_id, $shape, $until ) {
        global $wpdb;
        $affected = $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->table()}` SET grant_shape = %s, grant_until = %s, grant_uses = 0 WHERE approval_id = %s AND status = 'approved' AND grant_until IS NULL",
            (string) $shape, (string) $until, (string) $approval_id
        ) );
        return 1 === (int) $affected;
    }

    public function find_grants( array $identity, $tool_name, $now, $limit ) {
        global $wpdb;
        $client = isset( $identity['oauth_client_id'] ) && is_string( $identity['oauth_client_id'] ) ? $identity['oauth_client_id'] : '';
        $rows   = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `{$this->table()}` WHERE auth_source = %s AND token_id = %d AND COALESCE(oauth_client_id, '') = %s AND wp_user_id = %d AND tool_name = %s AND grant_until > %s AND status <> 'denied' ORDER BY id DESC LIMIT %d",
            (string) $identity['auth_source'], (int) $identity['token_id'], $client, (int) $identity['wp_user_id'], (string) $tool_name, (string) $now, (int) $limit
        ), ARRAY_A );
        return is_array( $rows ) ? array_values( $rows ) : array();
    }

    public function use_grant( $approval_id, $until, $now, $max ) {
        global $wpdb;
        $affected = $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->table()}` SET grant_uses = grant_uses + 1 WHERE approval_id = %s AND grant_until = %s AND grant_until > %s AND grant_uses < %d AND status <> 'denied'",
            (string) $approval_id, (string) $until, (string) $now, (int) $max
        ) );
        return 1 === (int) $affected;
    }

    public function stop_grant( $approval_id, $now ) {
        global $wpdb;
        $affected = $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->table()}` SET grant_until = %s WHERE approval_id = %s AND grant_until > %s",
            (string) $now, (string) $approval_id, (string) $now
        ) );
        return 1 === (int) $affected;
    }

    public function find_granted( array $grant, $limit ) {
        global $wpdb;
        $client = isset( $grant['oauth_client_id'] ) && is_string( $grant['oauth_client_id'] ) ? $grant['oauth_client_id'] : '';
        $rows   = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `{$this->table()}` WHERE auth_source = %s AND token_id = %d AND COALESCE(oauth_client_id, '') = %s AND wp_user_id = %d AND grant_id = %s AND decision_via = 'grant' ORDER BY id ASC LIMIT %d",
            (string) $grant['auth_source'], (int) $grant['token_id'], $client, (int) $grant['wp_user_id'], (string) $grant['approval_id'], (int) $limit
        ), ARRAY_A );
        return is_array( $rows ) ? array_values( $rows ) : array();
    }

    public function update( $approval_id, array $fields ) {
        global $wpdb;
        $fields = array_intersect_key( $fields, self::FORMATS );
        if ( empty( $fields ) ) {
            return true;
        }
        return false !== $wpdb->update( $this->table(), $fields, array( 'approval_id' => (string) $approval_id ), $this->formats( $fields ), array( '%s' ) );
    }

    public function expire_pending( $now ) {
        global $wpdb;
        return (int) $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->table()}` SET status = 'expired', arguments = NULL WHERE status IN ('pending', 'approved') AND expires_at <= %s",
            (string) $now
        ) );
    }

    public function delete_old( $cutoff, $limit = 1000 ) {
        global $wpdb;
        return (int) $wpdb->query( $wpdb->prepare(
            "DELETE FROM `{$this->table()}` WHERE status NOT IN ('pending', 'approved') AND created_at < %s LIMIT %d",
            (string) $cutoff, (int) $limit
        ) );
    }
}
