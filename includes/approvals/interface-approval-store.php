<?php
namespace Easy_MCP_AI\Approvals;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

interface Approval_Store {
    public function create( array $row );

    public function find( $approval_id );

    public function find_latest( array $identity, $tool_name, $args_hash, $status );

    public function find_pending( array $identity, $now, $limit );

    public function decide( $approval_id, $status, $decided_by, $decision_via, $now );

    public function claim( $approval_id, $now );

    public function take_replay( $approval_id );

    public function supersede_replays( $since );

    public function withdraw( $approval_id, $decided_by, $decision_via, $now );

    public function hold_decline( $approval_id, $until );

    public function hold_replay( $approval_id, $until );

    public function held_decline_until( $approval_id );

    public function release_decline( $approval_id );

    public function delete_expired_declines( $now, $limit = 500 );

    public function start_grant( $approval_id, $shape, $until );

    public function find_grants( array $identity, $tool_name, $now, $limit );

    public function use_grant( $approval_id, $until, $now, $max );

    public function stop_grant( $approval_id, $now );

    public function find_granted( array $grant, $limit );

    public function update( $approval_id, array $fields );

    public function expire_pending( $now );

    public function delete_old( $cutoff, $limit = 1000 );
}
