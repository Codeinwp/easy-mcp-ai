<?php
namespace Easy_MCP_AI\Approvals;

use Easy_MCP_AI\Auth\Token_Keys;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Tool_Registry;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Approval_Gate {

    const TTL_SECONDS = 900;
    const RETENTION_DAYS = 7;
    const REPLAY_SECONDS = 300;
    const REQUEST_KEY = 'approve';
    const FORM_PROTOCOL = '2026-07-28';
    const VIA_URL = 'url';
    const VIA_CARD = 'card';
    const VIA_CARD_REPLAYED = 'card_replayed';
    const VIA_CARD_SUPERSEDED = 'card_superseded';
    const VIA_PAGE_GROUP = 'link_all';
    const WAITING_MAX = 25;

    const VIA_GRANT     = 'grant';
    const GRANT_SECONDS = 600;
    const GRANT_CALLS   = 25;
    const REPEAT_CHOICE = 'approve all like this';
    const GRANTS_READ   = 10;
    const META_KEY = Approval_Switch::META_KEY;
    const INNER_TOOLS_META = Approval_Switch::INNER_TOOLS_META;
    const PREVIEW_MAX = 2000;
    const DETAILS_MAX = 200000;

    const DENIED_MESSAGE = 'The user denied this operation; nothing was run.';

    const STATUS_PENDING  = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_DENIED   = 'denied';
    const STATUS_CONSUMED = 'consumed';
    const STATUS_EXPIRED  = 'expired';

    private $store;
    private $token_unattended;
    private $now;

    private $text_scrubber = null;

    public function __construct( Approval_Store $store, $token_unattended = null, $now = null ) {
        $this->store            = $store;
        $this->token_unattended = is_callable( $token_unattended ) ? $token_unattended : null;
        $this->now              = is_callable( $now ) ? $now : 'time';
    }

    public function get_store() {
        return $this->store;
    }

    public static function enabled() {
        return Approval_Switch::enabled();
    }

    public static function url_mode_enabled(): bool {
        $on = true === \Easy_MCP_AI\Config::get( 'approval_url_elicitation' );
        return true === \apply_filters( 'easy_mcp_ai_approval_url_elicitation', $on );
    }

    public static function matches_any( $tool_name, array $patterns, ?string $route = null ) {
        foreach ( $patterns as $pattern ) {
            $pattern       = trim( (string) $pattern );
            $route_pattern = null;
            if ( 1 === preg_match( '/^(\S+)\s+(\S+)$/', $pattern, $parts ) ) {
                $pattern       = $parts[1];
                $route_pattern = \Easy_MCP_AI\Ascii::lower( $parts[2] );
            }
            if ( '' === $pattern || ! self::name_matches( $pattern, (string) $tool_name ) ) {
                continue;
            }
            if ( null === $route_pattern ) {
                return true;
            }
            if ( is_string( $route ) && self::route_glob_matches( $route_pattern, \Easy_MCP_AI\Ascii::lower( $route ) ) ) {
                return true;
            }
        }
        return false;
    }

    private static function route_glob_matches( string $glob, string $route ): bool {
        $regex = self::route_glob_regex( $glob );
        return null !== $regex && 1 === @preg_match( '#^' . $regex . '$#', $route ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a malformed stored entry matches nothing.
    }

    private static function route_glob_regex( string $glob ): ?string {
        $regex  = '';
        $length = strlen( $glob );
        for ( $i = 0; $i < $length; $i++ ) {
            $char  = $glob[ $i ];
            $close = false;
            if ( '{' === $char ) {
                $close = strpos( $glob, '}', $i + 1 );
            } elseif ( '[' === $char ) {
                $close = self::class_end( $glob, $i );
            }
            if ( '*' === $char ) {
                $regex .= '.*';
            } elseif ( '?' === $char ) {
                $regex .= '.';
            } elseif ( '{' === $char && false !== $close ) {
                $regex = self::with_placeholder( $regex, '?' === $glob[ $close - 1 ] );
                $i     = $close;
            } elseif ( '[' === $char && false !== $close ) {
                $members = substr( $glob, $i + 1, $close - $i - 1 );
                if ( 1 === preg_match( '/\[[.=:]/', $members ) ) {
                    return null;
                }
                $regex .= self::class_regex( $members );
                $i      = $close;
            } else {
                $regex .= preg_quote( $char, '#' );
            }
        }
        return $regex;
    }

    private static function with_placeholder( string $regex, bool $optional ): string {
        if ( ! $optional ) {
            return $regex . '[^/]+';
        }
        if ( '/' === substr( $regex, -1 ) ) {
            return substr( $regex, 0, -1 ) . '(?:/[^/]*)?';
        }
        return $regex . '[^/]*';
    }

    private static function class_end( string $glob, int $start ) {
        $from = $start + 1;
        if ( isset( $glob[ $from ] ) && ( '!' === $glob[ $from ] || '^' === $glob[ $from ] ) ) {
            ++$from;
        }
        if ( isset( $glob[ $from ] ) && ']' === $glob[ $from ] ) {
            ++$from;
        }
        return strpos( $glob, ']', $from );
    }

    private static function class_regex( string $members ): string {
        $negate = '' !== $members && ( '!' === $members[0] || '^' === $members[0] );
        if ( $negate ) {
            $members = substr( $members, 1 );
        }
        $out  = '';
        $last = strlen( $members ) - 1;
        for ( $i = 0; $i <= $last; $i++ ) {
            $out .= ( '-' === $members[ $i ] && $i > 0 && $i < $last ) ? '-' : preg_quote( $members[ $i ], '#' );
        }
        return '[' . ( $negate ? '^' : '' ) . $out . ']';
    }

    private static function name_matches( string $pattern, string $tool_name ): bool {
        if ( false === strpos( $pattern, '*' ) && false === strpos( $pattern, '?' ) ) {
            return $pattern === $tool_name;
        }
        return fnmatch( $pattern, $tool_name );
    }

    public static function is_destructive_by_annotation( $tool ) {
        $annotations = is_object( $tool ) && method_exists( $tool, 'get_annotations' ) ? $tool->get_annotations() : array();
        return self::annotations_destructive( $annotations );
    }

    public static function annotations_destructive( $annotations ): bool {
        return Approval_Switch::annotations_destructive( $annotations );
    }

    public static function settings_deployed(): bool {
        return Approval_Switch::settings_deployed();
    }

    public static function requires_approval( $tool, array $arguments ) {
        $decision = self::decision( $tool, $arguments );
        return null !== $decision && self::filtered( $tool, $arguments, $decision );
    }

    private static function decision( $tool, array $arguments ): ?array {
        $tool_name = $tool->get_name();
        if ( Approval_Switch::never_asks( $tool_name ) ) {
            return null;
        }
        $choice = \Easy_MCP_AI\Tools\Tool_Policy::approval_choice( $tool_name );
        if ( null !== $choice && ! self::settings_deployed() ) {
            if ( $choice && method_exists( $tool, 'get_approval_policy' ) && 'never' === $tool->get_approval_policy( $arguments ) ) {
                return array( false, 'policy' );
            }
            return array( $choice, 'explicit' );
        }
        $route     = method_exists( $tool, 'approval_route' ) ? $tool->approval_route( $arguments ) : null;
        if ( self::matches_any( $tool_name, (array) \Easy_MCP_AI\Config::get( 'approval_always' ), $route ) ) {
            return array( true, 'always' );
        }
        if ( self::matches_any( $tool_name, (array) \Easy_MCP_AI\Config::get( 'approval_never' ), $route ) ) {
            return array( false, 'never' );
        }
        $policy = method_exists( $tool, 'get_approval_policy' ) ? $tool->get_approval_policy( $arguments ) : 'inherit';
        if ( 'always' === $policy || 'never' === $policy ) {
            return array( 'always' === $policy, 'policy' );
        }
        return array( self::is_destructive_by_annotation( $tool ), 'annotation' );
    }

    private static function filtered( $tool, array $arguments, array $decision ): bool {
        return (bool) \apply_filters( 'easy_mcp_ai_requires_approval', $decision[0], $tool->get_name(), $arguments, $decision[1] );
    }

    public static function default_pause_names( Tool_Registry $registry, $definitions = null ) {
        return Approval_Switch::default_pause_names( $registry, $definitions );
    }

    public function evaluate( $tool, array $arguments, array $identity, array $params, $client_caps = null, $client_protocol = null, bool $client_call = false ) {
        if ( ! self::requires_approval( $tool, $arguments ) ) {
            return array( 'kind' => 'run' );
        }
        if ( $this->is_unattended( $identity ) ) {
            return array( 'kind' => 'run' );
        }
        if ( method_exists( $tool, 'approval_refusal' ) ) {
            $refusal = $tool->approval_refusal( $arguments );
            if ( is_string( $refusal ) && '' !== $refusal ) {
                $replay = $this->stored_replay( $tool, $arguments, $identity, $params );
                return $replay ? $replay : array( 'kind' => 'refused', 'reason' => 'preview', 'message' => $refusal );
            }
        }
        $tool_name = $tool->get_name();
        $hash      = self::args_hash( $tool_name, $arguments );
        $shown   = $this->present( $tool, $arguments );
        $refusal = self::size_refusal( $shown );
        if ( null !== $refusal ) {
            $replay = $this->stored_replay( $tool, $arguments, $identity, $params );
            return $replay ? $replay : array( 'kind' => 'refused', 'reason' => 'preview', 'message' => $refusal );
        }

        if ( isset( $params['requestState'] ) || isset( $params['inputResponses'] ) ) {
            return $this->evaluate_retry( $identity, $params, $hash, $shown, $client_caps, $client_protocol );
        }

        $approved = $this->store->find_latest( $identity, $tool_name, $hash, self::STATUS_APPROVED );
        if ( $approved && self::VIA_GRANT !== $approved['decision_via'] && $this->row_is_valid( $approved, $identity ) ) {
            return $this->redeem_or_refuse( $approved, $shown );
        }
        $replay = $this->consumed_replay( $identity, $tool_name, $hash );
        if ( $replay ) {
            return $replay;
        }
        $granted = $client_call ? $this->redeem_under_grant( $tool, $arguments, $identity, $hash, $shown, $client_caps, $client_protocol ) : null;
        if ( null !== $granted ) {
            return $granted;
        }
        $pending = $this->waiting_row( $tool, $arguments, $identity, $hash, $shown, $client_caps, $client_protocol, $client_call );
        if ( null === $pending ) {
            return array( 'kind' => 'refused', 'reason' => 'store_failed', 'message' => 'The approval could not be recorded; the operation was not run.' );
        }
        return array( 'kind' => $this->ask_kind( $pending, $client_caps, $client_protocol, $client_call ), 'row' => $pending );
    }

    private function waiting_row( object $tool, array $arguments, array $identity, string $hash, array $shown, ?array $client_caps, ?string $client_protocol, bool $client_call ): ?array {
        $pending = $this->store->find_latest( $identity, $tool->get_name(), $hash, self::STATUS_PENDING );
        if ( $pending && $this->row_is_valid( $pending, $identity ) ) {
            return $pending;
        }
        return $this->create_row( $tool, $arguments, $identity, $hash, $shown, $client_caps, $client_protocol, $client_call );
    }

    private function ask_kind( array $row, ?array $client_caps, ?string $client_protocol, bool $client_call ): string {
        if ( $this->offers_form_for( $row, $client_caps, $client_protocol ) ) {
            return 'ask_form';
        }
        return $client_call && $this->offers_url_for( $row, $client_caps, $client_protocol ) ? 'ask_url' : 'ask';
    }

    public function stored_replay( $tool, array $arguments, array $identity, array $params = array() ): ?array {
        if ( $this->is_unattended( $identity ) ) {
            return null;
        }
        $tool_name = $tool->get_name();
        $hash      = self::args_hash( $tool_name, $arguments );
        if ( ! isset( $params['requestState'] ) && ! isset( $params['inputResponses'] ) ) {
            return $this->consumed_replay( $identity, $tool_name, $hash );
        }
        $state = $this->verify_state( isset( $params['requestState'] ) ? $params['requestState'] : '' );
        if ( null === $state || $state['sub'] !== self::principal( $identity ) || $state['h'] !== $hash ) {
            return null;
        }
        $row = $this->store->find( $state['op'] );
        if ( ! $row || ! $this->row_is_valid( $row, $identity ) || self::STATUS_CONSUMED !== $row['status'] ) {
            return null;
        }
        return $this->replay_of( $row );
    }

    private function consumed_replay( array $identity, string $tool_name, string $hash ): ?array {
        $consumed = $this->store->find_latest( $identity, $tool_name, $hash, self::STATUS_CONSUMED );
        if ( ! $consumed || ! $this->row_is_valid( $consumed, $identity ) || self::VIA_CARD !== (string) $consumed['decision_via'] ) {
            return null;
        }
        if ( false !== $this->withdrawal_held( (string) $consumed['approval_id'] ) ) {
            return null;
        }
        $replay = $this->replay_of( $consumed );
        return $replay ? $replay + array( 'take' => true ) : null;
    }

    public function take_replay( array $row ): ?bool {
        $id    = (string) $row['approval_id'];
        $taken = $this->store->take_replay( $id );
        if ( false === $taken ) {
            return false;
        }
        if ( true === $taken ) {
            try {
                $held = $this->store->held_decline_until( $id );
            } catch ( \Throwable $e ) {
                unset( $e );
                return null;
            }
            return 0 === $held ? true : null;
        }
        try {
            $held = $this->store->hold_replay( $id, $this->timestamp( $row['consumed_at'] ) + self::REPLAY_SECONDS + 60 );
        } catch ( \Throwable $e ) {
            unset( $e );
            return null;
        }
        if ( true !== $held ) {
            return null === $held ? null : false;
        }
        try {
            $now = $this->store->find( $id );
        } catch ( \Throwable $e ) {
            unset( $e );
            return null;
        }
        return is_array( $now ) && $id === (string) ( $now['approval_id'] ?? '' ) && self::STATUS_CONSUMED === (string) ( $now['status'] ?? '' ) && self::VIA_CARD === (string) $now['decision_via'] ? true : null;
    }

    public function supersede_replays(): void {
        $this->store->supersede_replays( gmdate( 'Y-m-d H:i:s', $this->time() - self::REPLAY_SECONDS ) );
    }

    private function replay_of( array $row ): ?array {
        if ( '' === (string) $row['result'] || $this->timestamp( $row['consumed_at'] ) < $this->time() - self::REPLAY_SECONDS ) {
            return null;
        }
        $result = json_decode( (string) $row['result'], true );
        if ( ! is_array( $result ) || ! empty( $result['isError'] ) ) {
            return null;
        }
        $result = self::masked_receipt( $result );
        if ( null === $result ) {
            return null;
        }
        if ( isset( $result['structuredContent'] ) && is_array( $result['structuredContent'] ) ) {
            $result['structuredContent'] = \Easy_MCP_AI\MCP\Server::structured_content( $result['structuredContent'] );
            if ( null === $result['structuredContent'] ) {
                unset( $result['structuredContent'] );
            }
        }
        return array( 'kind' => 'replay', 'row' => $row, 'result' => $result );
    }

    private static function masked_receipt( array $result ): ?array {
        $masks = \Easy_MCP_AI\Credential_Options::value_masks();
        foreach ( array( 'content', 'structuredContent' ) as $part ) {
            if ( ! isset( $result[ $part ] ) || ! is_array( $result[ $part ] ) ) {
                continue;
            }
            $masked = \Easy_MCP_AI\Credential_Options::mask_values( $result[ $part ], $masks )[0];
            if ( ! is_array( $masked ) ) {
                return null;
            }
            $result[ $part ] = $masked;
        }
        return $result;
    }

    private function evaluate_retry( array $identity, array $params, string $hash, array $shown, ?array $client_caps, ?string $client_protocol = null ): array {
        $state = $this->verify_state( isset( $params['requestState'] ) ? $params['requestState'] : '' );
        if ( null === $state ) {
            return array( 'kind' => 'refused', 'reason' => 'bad_state', 'message' => 'The approval state on this retry is missing, expired or not ours; call the tool again without it to start over.' );
        }
        if ( $state['sub'] !== self::principal( $identity ) ) {
            return array( 'kind' => 'refused', 'reason' => 'wrong_principal', 'message' => 'This approval belongs to a different credential.' );
        }
        if ( $state['h'] !== $hash ) {
            return array( 'kind' => 'refused', 'reason' => 'args_changed', 'message' => 'The arguments differ from the ones the user was asked to approve; nothing was run. Call the tool again to request a fresh approval.' );
        }
        $responses = isset( $params['inputResponses'] ) && is_array( $params['inputResponses'] ) ? $params['inputResponses'] : array();
        $answer    = isset( $responses[ self::REQUEST_KEY ] ) && is_array( $responses[ self::REQUEST_KEY ] ) ? $responses[ self::REQUEST_KEY ] : null;
        $declined = isset( $state['m'] ) && self::VIA_URL === $state['m']
            && is_array( $answer ) && isset( $answer['action'] ) && 'decline' === $answer['action'];
        try {
            $row = $this->store->find( $state['op'] );
        } catch ( \Throwable $e ) {
            if ( $declined ) {
                $this->remember_withdrawal( (string) $state['op'], (int) $state['exp'] );
            }
            throw $e;
        }
        if ( ! $row && $declined ) {
            $this->remember_withdrawal( (string) $state['op'], (int) $state['exp'] );
        }
        if ( ! $row || ! $this->row_is_valid( $row, $identity ) ) {
            return array( 'kind' => 'refused', 'reason' => 'unknown', 'message' => 'The approval was not found or has expired; call the tool again to request a fresh one.' );
        }
        if ( null === $answer ) {
            if ( self::STATUS_PENDING === $row['status'] ) {
                return array( 'kind' => $this->offers_form_for( $row, $client_caps, $client_protocol ) ? 'ask_form' : 'ask', 'row' => $row );
            }
        } else {
            $action   = isset( $answer['action'] ) ? (string) $answer['action'] : '';
            $content  = isset( $answer['content'] ) && is_array( $answer['content'] ) ? $answer['content'] : array();
            $decision = isset( $content['decision'] ) ? (string) $content['decision'] : '';
            if ( ! empty( $row['details'] ) ) {
                $declined = $this->url_answer( $row, $action, $identity );
                if ( null !== $declined ) {
                    return $declined;
                }
                $row = $this->store->find( $row['approval_id'] ) ?: $row;
            } elseif ( self::STATUS_PENDING === $row['status'] ) {
                if ( 'accept' === $action && 'approve' === $decision ) {
                    $this->store->decide( $row['approval_id'], self::STATUS_APPROVED, (int) $identity['wp_user_id'], 'form', $this->now_mysql() );
                } elseif ( 'accept' === $action && self::REPEAT_CHOICE === $decision && $this->offers_repeat( $row ) ) {
                    $this->approve_all_like( $row, (int) $identity['wp_user_id'], 'form' );
                } elseif ( 'decline' === $action || ( 'accept' === $action && 'deny' === $decision ) ) {
                    $this->store->decide( $row['approval_id'], self::STATUS_DENIED, (int) $identity['wp_user_id'], 'form', $this->now_mysql() );
                } else {
                    return array( 'kind' => 'ask', 'row' => $row );
                }
                $row = $this->store->find( $row['approval_id'] ) ?: $row;
            }
        }
        if ( self::STATUS_APPROVED === $row['status'] && self::VIA_GRANT === $row['decision_via'] ) {
            return array( 'kind' => 'refused', 'reason' => 'unknown', 'message' => 'This approval request is no longer open; call the tool again to request a fresh one.' );
        }
        if ( self::STATUS_APPROVED === $row['status'] ) {
            return $this->redeem_or_refuse( $row, $shown );
        }
        if ( self::STATUS_DENIED === $row['status'] ) {
            return self::refusal_denied();
        }
        if ( self::STATUS_CONSUMED === $row['status'] ) {
            $replay = $this->replay_of( $row );
            return $replay ? $replay : array( 'kind' => 'refused', 'reason' => 'consumed', 'message' => 'This approval was already used; call the tool again without the approval state to start over.' );
        }
        if ( self::STATUS_PENDING !== $row['status'] ) {
            return array( 'kind' => 'refused', 'reason' => 'unknown', 'message' => 'The approval has expired; call the tool again to request a fresh one.' );
        }
        return array( 'kind' => 'ask', 'row' => $row );
    }

    private function url_answer( array $row, string $action, array $identity ): ?array {
        if ( 'decline' !== $action ) {
            return null;
        }
        $user = (int) $identity['wp_user_id'];
        $now  = $this->now_mysql();
        try {
            if ( self::STATUS_PENDING === $row['status'] && $this->store->decide( $row['approval_id'], self::STATUS_DENIED, $user, self::VIA_URL, $now ) ) {
                $this->clear_details( $row );
                return self::refusal_denied();
            }
            $current = $this->store->find( $row['approval_id'] );
            if ( is_array( $current ) && self::STATUS_APPROVED === $current['status'] ) {
                $this->remember_withdrawal( (string) $row['approval_id'], $this->timestamp( $row['expires_at'] ) );
                if ( $this->store->withdraw( $row['approval_id'], $user, self::VIA_URL, $now ) ) {
                    $this->clear_details( $current );
                    $this->forget_withdrawal( (string) $row['approval_id'] );
                    return self::refusal_withdrawn();
                }
                $current = $this->store->find( $row['approval_id'] );
            }
        } catch ( \Throwable $e ) {
            $current = null;
        }
        if ( is_array( $current ) && self::STATUS_DENIED === $current['status'] ) {
            return self::refusal_denied();
        }
        if ( is_array( $current ) && self::STATUS_CONSUMED === $current['status'] ) {
            $replay = $this->replay_of( $current );
            return $replay ? $replay : array( 'kind' => 'refused', 'reason' => 'consumed', 'message' => 'This approval was already used; call the tool again without the approval state to start over.' );
        }
        if ( ! is_array( $current ) || self::STATUS_APPROVED === $current['status'] ) {
            $this->remember_withdrawal( (string) $row['approval_id'], $this->timestamp( $row['expires_at'] ) );
        }
        return array( 'kind' => 'refused', 'reason' => 'decline_unrecorded', 'message' => self::DENIED_MESSAGE );
    }

    private function clear_details( array $row ): void {
        try {
            $this->store->update( $row['approval_id'], self::cleared( $row, array() ) );
        } catch ( \Throwable $e ) {
            unset( $e );
        }
    }

    private static function refusal_denied(): array {
        return array( 'kind' => 'refused', 'reason' => 'denied', 'message' => self::DENIED_MESSAGE );
    }

    private static function refusal_withdrawn(): array {
        return array( 'kind' => 'refused', 'reason' => 'withdrawn', 'message' => 'The user approved this on the approval page, then declined it here, so the approval was withdrawn and cannot be used again. Nothing was run.' );
    }

    private function remember_withdrawal( string $approval_id, int $expires ): bool {
        try {
            return (bool) $this->store->hold_decline( $approval_id, max( $expires, $this->time() ) + 60 );
        } catch ( \Throwable $e ) {
            unset( $e );
            return false;
        }
    }

    private function withdrawal_held( string $approval_id ): ?bool {
        try {
            $until = $this->store->held_decline_until( $approval_id );
        } catch ( \Throwable $e ) {
            return null;
        }
        return null === $until ? null : (int) $until > $this->time();
    }

    private function forget_withdrawal( string $approval_id ): void {
        try {
            $this->store->release_decline( $approval_id );
        } catch ( \Throwable $e ) {
            unset( $e );
        }
    }

    private function withdraw_remembered( array $row ): array {
        try {
            if ( $this->store->withdraw( $row['approval_id'], (int) $row['wp_user_id'], self::VIA_URL, $this->now_mysql() ) ) {
                $this->clear_details( $row );
                $this->forget_withdrawal( (string) $row['approval_id'] );
                return self::refusal_withdrawn();
            }
        } catch ( \Throwable $e ) {
            unset( $e );
        }
        return array( 'kind' => 'refused', 'reason' => 'withdrawn', 'message' => self::DENIED_MESSAGE );
    }

    private function redeem_or_refuse( array $row, array $shown ): array {
        $held = $this->withdrawal_held( (string) $row['approval_id'] );
        if ( true === $held ) {
            return $this->withdraw_remembered( $row );
        }
        if ( null === $held ) {
            return array( 'kind' => 'refused', 'reason' => 'unavailable', 'message' => 'the approval system could not record this request, so the operation was not run. Try again shortly.' );
        }
        $now = self::preview_hash( self::cut( $shown['summary'] ), $shown['details'] );
        if ( ! hash_equals( (string) $row['preview_hash'], $now ) && ! hash_equals( $now, $this->shown_hash( $row ) ) ) {
            $this->store->update( $row['approval_id'], self::cleared( $row, array( 'status' => self::STATUS_EXPIRED, 'arguments' => null ) ) );
            return array( 'kind' => 'refused', 'reason' => 'drift', 'message' => 'The target changed after the user approved it (the approved description no longer matches); nothing was run. Call the tool again to request a fresh approval.' );
        }
        $state = $this->grant_state( $row );
        return array( 'kind' => 'redeem', 'row' => $row ) + ( null !== $state && $state['active'] ? array( 'note' => $this->grant_note( $row, true ) ) : array() );
    }

    public function claim( array $row ): bool {
        if ( ! $this->store->claim( $row['approval_id'], $this->now_mysql() ) ) {
            return false;
        }
        if ( false !== $this->withdrawal_held( (string) $row['approval_id'] ) ) {
            $this->clear_details( $row );
            return false;
        }
        $cleared = self::cleared( $row, array() );
        if ( ! empty( $cleared ) ) {
            $this->store->update( $row['approval_id'], $cleared );
        }
        return true;
    }

    private static function cleared( array $row, array $fields ): array {
        if ( ! empty( $row['details'] ) ) {
            $fields['details'] = null;
        }
        return $fields;
    }

    public function finish( array $row, $result, $status, $executed_audit_id = null ) {
        $encoded = \wp_json_encode( $result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        if ( ! is_string( $encoded ) || strlen( $encoded ) > 65535 ) {
            $kept = array( 'content' => array( array( 'type' => 'text', 'text' => 'Executed; the result was too large to keep.' ) ), 'isError' => 'success' !== $status );
            if ( is_array( $result ) && isset( $result['_meta'][ self::INNER_TOOLS_META ] ) ) {
                $kept['_meta'] = array( self::INNER_TOOLS_META => $result['_meta'][ self::INNER_TOOLS_META ] );
            }
            $encoded = \wp_json_encode( $kept );
        }
        $this->store->update( $row['approval_id'], array(
            'result'            => $encoded,
            'executed_audit_id' => $executed_audit_id ? (int) $executed_audit_id : null,
        ) );
    }

    public function note_audit_id( array $row, $audit_id ) {
        if ( $audit_id && empty( $row['audit_id'] ) ) {
            $this->store->update( $row['approval_id'], array( 'audit_id' => (int) $audit_id ) );
        }
    }

    public function build_input_required( $id, array $row ) {
        $row    = $this->shown_row( $row );
        $repeat = $this->offers_repeat( $row );
        return \Easy_MCP_AI\MCP\JSON_RPC::success_response( $id, array(
            'resultType'    => 'input_required',
            'inputRequests' => array(
                self::REQUEST_KEY => array(
                    'method' => 'elicitation/create',
                    'params' => array(
                        'mode'            => 'form',
                        'message'         => sprintf(
                            /* translators: %s: one-line summary of the operation waiting for approval. */
                            __( 'Approval required: %s', 'easy-mcp-ai' ),
                            $row['preview']
                        ),
                        'requestedSchema' => array(
                            'type'       => 'object',
                            'properties' => array(
                                'decision' => array(
                                    'type'        => 'string',
                                    'title'       => __( 'Decision', 'easy-mcp-ai' ),
                                    'description' => $repeat
                                        ? sprintf(
                                            /* translators: "approve", "deny" and "approve all like this" are the three choices the AI client shows, exactly as written: keep them in English. 1: the calls covered, in English, e.g. "wp_update_post calls that change only title", 2: minutes, 3: number of calls. */
                                            __( 'approve to run this operation, deny to refuse it, approve all like this to run it and, without asking again, the next %1$s from this connection for %2$d minutes or %3$d calls, whichever comes first', 'easy-mcp-ai' ),
                                            Repeatable_Calls::describe( (string) $row['tool_name'], (array) self::repeat_terms( $row ) ),
                                            (int) ( self::GRANT_SECONDS / 60 ),
                                            self::GRANT_CALLS
                                        )
                                        /* translators: "approve" and "deny" are the two choices the AI client shows, exactly as written: keep both words in English. */
                                        : __( 'approve to run this operation, deny to refuse it', 'easy-mcp-ai' ),
                                    'enum'        => $repeat ? array( 'approve', 'deny', self::REPEAT_CHOICE ) : array( 'approve', 'deny' ),
                                ),
                            ),
                            'required'   => array( 'decision' ),
                        ),
                    ),
                ),
            ),
            'requestState'  => $this->request_state( $row ),
        ) );
    }

    public function build_url_input_required( $id, array $row ): array {
        $row = $this->shown_row( $row );
        return \Easy_MCP_AI\MCP\JSON_RPC::success_response( $id, array(
            'resultType'    => 'input_required',
            'inputRequests' => array(
                self::REQUEST_KEY => array(
                    'method' => 'elicitation/create',
                    'params' => array(
                        'mode'    => 'url',
                        'url'     => self::approve_url( $row['approval_id'] ),
                        'message' => sprintf(
                            /* translators: %s: one-line summary of the operation waiting for approval. Keep the two line breaks. */
                            __( "Approve or deny this request on the page at the link, then come back here and continue.\nNothing is changed until you approve it on that page.\nRequest: %s", 'easy-mcp-ai' ),
                            $row['preview']
                        ),
                    ),
                ),
            ),
            'requestState'  => $this->request_state( $row, true ),
        ) );
    }

    private function request_state( array $row, bool $url_mode = false ): string {
        $state = array(
            'op'  => $row['approval_id'],
            'sub' => self::principal( $row ),
            'h'   => $row['args_hash'],
            'exp' => $this->timestamp( $row['expires_at'] ),
        );
        if ( $url_mode ) {
            $state['m'] = self::VIA_URL;
        }
        return $this->sign_state( $state );
    }

    public function build_approval_result( array $row, bool $issue_card_secret = false ): array {
        $row       = $this->shown_row( $row );
        $url       = self::approve_url( $row['approval_id'] );
        $page_only = ! empty( $row['details'] );
        $card_secret = null;
        if ( $issue_card_secret && ! $page_only && self::STATUS_PENDING === $row['status'] ) {
            $card_secret = bin2hex( random_bytes( 16 ) );
            $this->store->update( $row['approval_id'], array( 'card_secret_hash' => hash( 'sha256', $card_secret ) ) );
        }
        $text = sprintf(
            'APPROVAL REQUIRED (id %s). %s Ask the user to open %s and approve, then call this tool again with exactly the same arguments to run it.%s%s%s Do not report the operation as done. The request expires at %s UTC.',
            $row['approval_id'],
            $page_only ? $row['preview'] . ' Only the approval page shows this call in full.' : $row['preview'],
            $url,
            $this->others_waiting_sentence( $row ),
            $this->repeat_sentence( $row ),
            null === $card_secret ? '' : sprintf( ' If the user approves on the approval card shown with this result instead, the card runs the call itself: then call this tool again with exactly the same arguments within %d minutes, before any other tool call that may write. If the call succeeded and no tool call that may write ran since, that returns its result without running it again; otherwise it asks for approval again.', (int) ( self::REPLAY_SECONDS / 60 ) ),
            $row['expires_at']
        );
        return array(
            'content' => array( array( 'type' => 'text', 'text' => $text ) ),
            'isError' => false,
            '_meta'   => array(
                self::META_KEY => array(
                    'id'          => $row['approval_id'],
                    'status'      => $row['status'],
                    'tool'        => $row['tool_name'],
                    'preview'     => $row['preview'],
                    'expires_at'  => $row['expires_at'],
                    'approve_url' => $url,
                    'card_secret' => $card_secret,
                    'page_only'   => $page_only,
                ),
            ),
        );
    }

    private function others_waiting_sentence( array $row ): string {
        $waiting = $this->waiting_with( $row );
        $others  = count( array_diff( array_column( $waiting['rows'], 'approval_id' ), array( $row['approval_id'] ) ) );
        if ( $others < 1 ) {
            return '';
        }
        if ( $waiting['more'] ) {
            return sprintf( ' More than %1$d other requests from this connection are waiting too. That page shows %2$d at a time, oldest first, so a few visits decide them all.', $others, self::WAITING_MAX );
        }
        return 1 === $others
            ? ' 1 other request from this connection is waiting too, and that page shows both, so one visit decides them together.'
            : sprintf( ' %d other requests from this connection are waiting too, and that page shows them together, so one visit decides them.', $others );
    }

    private function repeat_sentence( array $row ): string {
        if ( ! $this->offers_repeat( $row ) ) {
            return '';
        }
        return sprintf(
            ' There the user can also approve all like this: the next %1$s from this connection then run without asking, for %2$d minutes or %3$d calls.',
            Repeatable_Calls::describe( (string) $row['tool_name'], (array) self::repeat_terms( $row ) ),
            (int) ( self::GRANT_SECONDS / 60 ),
            self::GRANT_CALLS
        );
    }

    public function waiting_with( array $row ): array {
        try {
            $found = $this->store->find_pending( $row, $this->now_mysql(), self::WAITING_MAX + 1 );
        } catch ( \Throwable $e ) {
            unset( $e );
            $found = array();
        }
        $rows = array();
        foreach ( $found as $candidate ) {
            if ( self::row_signature_valid( $candidate ) ) {
                $rows[] = $candidate;
            }
        }
        $more = count( $rows ) > self::WAITING_MAX;
        $rows = array_slice( $rows, 0, self::WAITING_MAX );
        $own  = self::STATUS_PENDING === $row['status'] && ! $this->row_expired( $row );
        if ( $own && ! in_array( $row['approval_id'], array_column( $rows, 'approval_id' ), true ) ) {
            $rows   = array_slice( $rows, 0, self::WAITING_MAX - 1 );
            $rows[] = $row;
        }
        return array( 'rows' => $rows, 'more' => $more );
    }

    public function decide_from_card( $approval_id, $secret, array $identity, $approve ) {
        $row = preg_match( '/^[0-9a-f-]{36}$/', (string) $approval_id ) ? $this->store->find( (string) $approval_id ) : null;
        if ( ! $row || ! $this->row_is_valid( $row, $identity ) ) {
            return array( 'ok' => false, 'message' => __( 'Unknown or expired approval, or it belongs to another credential.', 'easy-mcp-ai' ) );
        }
        if ( self::STATUS_PENDING !== $row['status'] ) {
            return array( 'ok' => false, 'message' => __( 'This approval was already decided.', 'easy-mcp-ai' ) );
        }
        if ( '' === (string) $row['card_secret_hash'] || ! hash_equals( (string) $row['card_secret_hash'], hash( 'sha256', (string) $secret ) ) ) {
            return array( 'ok' => false, 'message' => __( 'The card secret does not match this approval.', 'easy-mcp-ai' ) );
        }
        if ( ! $this->store->decide( $row['approval_id'], $approve ? self::STATUS_APPROVED : self::STATUS_DENIED, (int) $identity['wp_user_id'], self::VIA_CARD, $this->now_mysql() ) ) {
            return array( 'ok' => false, 'message' => __( 'This approval was decided elsewhere first.', 'easy-mcp-ai' ) );
        }
        return array( 'ok' => true, 'message' => $approve ? 'Approved; call the original tool again to run it.' : 'Denied.' );
    }

    public static function may_repeat( string $tool_name, array $arguments ): ?array {
        if ( ! isset( Repeatable_Calls::TOOLS[ $tool_name ] ) || ! Approval_Schema::grants_ready() ) {
            return null;
        }
        if ( self::matches_any( $tool_name, (array) \Easy_MCP_AI\Config::get( 'approval_always' ) ) ) {
            return null;
        }
        return Repeatable_Calls::shape( $tool_name, $arguments );
    }

    public static function repeat_terms( array $row ): ?array {
        $stored = isset( $row['grant_shape'] ) && is_string( $row['grant_shape'] ) ? json_decode( $row['grant_shape'], true ) : null;
        if ( ! is_array( $stored ) || ! isset( $stored['varies'], $stored['same'] ) || ! is_array( $stored['varies'] ) || ! is_array( $stored['same'] ) ) {
            return null;
        }
        return array(
            'varies' => array_values( array_filter( $stored['varies'], 'is_string' ) ),
            'same'   => array_values( array_filter( $stored['same'], 'is_string' ) ),
        );
    }

    public function offers_repeat( array $row ): bool {
        return null !== $this->repeat_shape( $row );
    }

    private function repeat_shape( array $row ): ?array {
        if ( self::STATUS_PENDING !== $row['status'] || null === self::repeat_terms( $row ) ) {
            return null;
        }
        $arguments = isset( $row['arguments'] ) && is_string( $row['arguments'] ) ? json_decode( $row['arguments'], true ) : null;
        if ( ! is_array( $arguments ) || ! self::row_signature_valid( $row )
            || ! hash_equals( (string) $row['args_hash'], self::args_hash( (string) $row['tool_name'], $arguments ) ) ) {
            return null;
        }
        $shape = self::may_repeat( (string) $row['tool_name'], $arguments );
        return null !== $shape && self::repeat_terms( $row ) === self::shape_terms( $shape ) ? $shape : null;
    }

    private static function shape_terms( array $shape ): array {
        return array( 'varies' => $shape['varies'], 'same' => $shape['same'] );
    }

    public function approve_all_like( array $row, $decided_by, $via ): array {
        $decided = (bool) $this->decide( $row, true, $decided_by, $via );
        return array( 'decided' => $decided, 'repeats' => $decided && $this->start_grant( $row ) );
    }

    private function start_grant( array $row ): bool {
        $shape = $this->repeat_shape( $row );
        if ( null === $shape ) {
            return false;
        }
        $until = gmdate( 'Y-m-d H:i:s', $this->time() + self::GRANT_SECONDS );
        $json  = \wp_json_encode( array(
            'sig'    => self::sign_grant( (string) $row['approval_id'], $shape['hash'], $until ),
            'varies' => $shape['varies'],
            'same'   => $shape['same'],
        ) );
        try {
            return is_string( $json ) && $this->store->start_grant( $row['approval_id'], $json, $until );
        } catch ( \Throwable $e ) {
            unset( $e );
            return false;
        }
    }

    private static function sign_grant( string $approval_id, string $shape_hash, string $until ): string {
        return hash_hmac( 'sha256', implode( "\n", array( 'grant', $approval_id, $shape_hash, $until ) ), Token_Keys::signing_key() );
    }

    private function matching_grant( array $identity, string $tool_name, array $shape ): ?array {
        $terms = self::shape_terms( $shape );
        foreach ( $this->store->find_grants( $identity, $tool_name, $this->now_mysql(), self::GRANTS_READ ) as $row ) {
            $stored = json_decode( (string) $row['grant_shape'], true );
            $sig    = is_array( $stored ) && isset( $stored['sig'] ) && is_string( $stored['sig'] ) ? $stored['sig'] : '';
            if ( self::row_signature_valid( $row ) && self::principal( $row ) === self::principal( $identity )
                && self::repeat_terms( $row ) === $terms
                && hash_equals( self::sign_grant( (string) $row['approval_id'], $shape['hash'], (string) $row['grant_until'] ), $sig ) ) {
                return $row;
            }
        }
        return null;
    }

    private function redeem_under_grant( object $tool, array $arguments, array $identity, string $hash, array $shown, ?array $client_caps, ?string $client_protocol ): ?array {
        $tool_name = $tool->get_name();
        $shape     = empty( $shown['details'] ) ? self::may_repeat( $tool_name, $arguments ) : null;
        $grant     = null === $shape ? null : $this->matching_grant( $identity, $tool_name, $shape );
        if ( null === $grant ) {
            return null;
        }
        $row = $this->waiting_row( $tool, $arguments, $identity, $hash, $shown, $client_caps, $client_protocol, true );
        if ( null === $row ) {
            return null;
        }
        $denied = $this->store->find_latest( $identity, $tool_name, $hash, self::STATUS_DENIED );
        if ( $denied && $this->timestamp( (string) $denied['decided_at'] ) >= $this->timestamp( (string) $grant['decided_at'] ) ) {
            return null;
        }
        $now = $this->now_mysql();
        if ( ! $this->store->use_grant( $grant['approval_id'], (string) $grant['grant_until'], $now, self::GRANT_CALLS )
            || ! $this->store->update( $row['approval_id'], array( 'grant_id' => $grant['approval_id'] ) )
            || ! $this->store->decide( $row['approval_id'], self::STATUS_APPROVED, (int) $grant['decided_by'], self::VIA_GRANT, $now ) ) {
            return null;
        }
        $outcome = $this->redeem_or_refuse( $this->store->find( $row['approval_id'] ) ?: $row, $shown );
        if ( 'redeem' === $outcome['kind'] ) {
            $outcome['note'] = $this->grant_note( $this->store->find( $grant['approval_id'] ) ?: $grant, false );
        }
        return $outcome;
    }

    public function grant_state( array $row ): ?array {
        $terms = empty( $row['grant_until'] ) ? null : self::repeat_terms( $row );
        if ( null === $terms ) {
            return null;
        }
        $used = (int) ( $row['grant_uses'] ?? 0 );
        return $terms + array(
            'until'  => (string) $row['grant_until'],
            'used'   => $used,
            'max'    => self::GRANT_CALLS,
            'active' => self::STATUS_DENIED !== $row['status'] && $used < self::GRANT_CALLS && $this->timestamp( $row['grant_until'] ) > $this->time(),
        );
    }

    private function grant_note( array $grant, bool $first ): string {
        $calls = Repeatable_Calls::describe( (string) $grant['tool_name'], (array) self::repeat_terms( $grant ) );
        $until = substr( (string) $grant['grant_until'], 11, 5 );
        $used  = (int) ( $grant['grant_uses'] ?? 0 );
        if ( $first ) {
            return sprintf(
                'The user approved this call and all like it: until %1$s UTC or for %2$d more calls, whichever comes first, %3$s from this connection run without asking. A call that changes anything else asks again. The user can stop this at %4$s',
                $until,
                max( 0, self::GRANT_CALLS - $used ),
                $calls,
                self::approve_url( $grant['approval_id'] )
            );
        }
        return sprintf(
            'Ran without asking the user again, under the approval they gave at %1$s UTC for %2$s from this connection (call %3$d of %4$d, ends %5$s UTC). The user can stop it at %6$s',
            substr( (string) $grant['decided_at'], 11, 5 ),
            $calls,
            $used,
            self::GRANT_CALLS,
            $until,
            self::approve_url( $grant['approval_id'] )
        );
    }

    public function stop_grant( array $row ): bool {
        $now     = $this->now_mysql();
        $stopped = (bool) $this->store->stop_grant( $row['approval_id'], $now );
        $terms   = self::repeat_terms( $row );
        foreach ( $this->store->find_grants( $row, (string) $row['tool_name'], $now, PHP_INT_MAX ) as $other ) {
            if ( self::repeat_terms( $other ) === $terms ) {
                $this->store->stop_grant( $other['approval_id'], $now );
            }
        }
        return $stopped;
    }

    public function granted_calls( array $row ): array {
        try {
            $found = $this->store->find_granted( $row, self::GRANT_CALLS );
        } catch ( \Throwable $e ) {
            unset( $e );
            return array();
        }
        return array_values( array_filter( $found, array( self::class, 'row_signature_valid' ) ) );
    }

    public static function refusal_result( $reason, $message ) {
        return array(
            'content' => array( array( 'type' => 'text', 'text' => 'Not run: ' . $message ) ),
            'isError' => true,
            '_meta'   => array( self::META_KEY => array( 'status' => 'refused', 'reason' => $reason ) ),
        );
    }

    public static function approve_url( $approval_id ) {
        $base = (string) \home_url( '/' );
        return $base . ( false === strpos( $base, '?' ) ? '?' : '&' ) . 'easy_mcp_ai_approve=' . rawurlencode( (string) $approval_id );
    }

    private function create_row( object $tool, array $arguments, array $identity, string $hash, array $shown, ?array $client_caps, ?string $client_protocol, bool $repeatable ): ?array {
        $preview = self::cut( $shown['summary'] );
        $now     = $this->time();
        $caps    = is_array( $client_caps ) ? \wp_json_encode( $client_caps, JSON_UNESCAPED_SLASHES ) : null;
        $row     = array(
            'approval_id'     => self::uuid4(),
            'auth_source'     => in_array( $identity['auth_source'], array( 'legacy', 'oauth' ), true ) ? $identity['auth_source'] : 'legacy',
            'token_id'        => (int) $identity['token_id'],
            'oauth_client_id' => isset( $identity['oauth_client_id'] ) && is_string( $identity['oauth_client_id'] ) && '' !== $identity['oauth_client_id'] ? $identity['oauth_client_id'] : null,
            'wp_user_id'      => (int) $identity['wp_user_id'],
            'tool_name'       => $tool->get_name(),
            'client_protocol'     => is_string( $client_protocol ) && '' !== $client_protocol ? substr( $client_protocol, 0, 16 ) : null,
            'client_capabilities' => is_string( $caps ) && strlen( $caps ) <= 4000 ? $caps : null,
            'arguments'       => \wp_json_encode( $arguments, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
            'args_hash'       => $hash,
            'preview'         => $preview,
            'details'         => empty( $shown['details'] ) ? null : \wp_json_encode( $shown['details'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
            'preview_hash'    => self::preview_hash( $preview, $shown['details'] ),
            'status'          => self::STATUS_PENDING,
            'created_at'      => gmdate( 'Y-m-d H:i:s', $now ),
            'expires_at'      => gmdate( 'Y-m-d H:i:s', $now + self::TTL_SECONDS ),
        );
        $shape = $repeatable && empty( $shown['details'] ) ? self::may_repeat( $tool->get_name(), $arguments ) : null;
        if ( null !== $shape ) {
            $row['grant_shape'] = \wp_json_encode( array( 'varies' => $shape['varies'], 'same' => $shape['same'] ) );
        }
        $row['signature'] = self::sign_row( $row );
        return $this->store->create( $row ) ? $row : null;
    }

    private function row_is_valid( array $row, array $identity ) {
        if ( ! hash_equals( self::sign_row( $row ), (string) $row['signature'] ) ) {
            return false;
        }
        if ( self::principal( $row ) !== self::principal( $identity ) ) {
            return false;
        }
        if ( in_array( $row['status'], array( self::STATUS_PENDING, self::STATUS_APPROVED ), true ) && $this->timestamp( $row['expires_at'] ) <= $this->time() ) {
            return false;
        }
        return true;
    }

    public static function client_summary( array $row ) {
        $caps = isset( $row['client_capabilities'] ) && is_string( $row['client_capabilities'] ) ? json_decode( $row['client_capabilities'], true ) : null;
        if ( ! is_array( $caps ) ) {
            return '';
        }
        if ( ! empty( $row['details'] ) ) {
            return __( 'Only this page shows this request in full, so it can be approved only here. If your AI client is waiting for you, go back to it once you have decided.', 'easy-mcp-ai' );
        }
        $protocol = isset( $row['client_protocol'] ) && is_string( $row['client_protocol'] ) ? $row['client_protocol'] : null;
        if ( self::FORM_PROTOCOL === $protocol && self::client_supports( $caps, 'form' ) ) {
            return __( 'Your AI client offered an in-chat prompt for this first; this page is the fallback.', 'easy-mcp-ai' );
        }
        return __( 'Your AI client does not support in-chat approval prompts yet, so this page is used instead.', 'easy-mcp-ai' );
    }

    public function shown_row( array $row ): array {
        $scrub = $this->shown_scrubber( $row );
        if ( isset( $row['preview'] ) && is_string( $row['preview'] ) ) {
            $row['preview'] = $scrub( $row['preview'] );
        }
        if ( isset( $row['details'] ) && is_string( $row['details'] ) && '' !== $row['details'] ) {
            $details = json_decode( $row['details'], true );
            if ( is_array( $details ) ) {
                $row['details'] = \wp_json_encode( self::shown_details( $details, $scrub ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
            }
        }
        return $row;
    }

    private function shown_hash( array $row ): string {
        $stored = isset( $row['details'] ) && is_string( $row['details'] ) && '' !== $row['details'] ? json_decode( $row['details'], true ) : array();
        if ( ! is_array( $stored ) || ! hash_equals( (string) $row['preview_hash'], self::preview_hash( (string) ( $row['preview'] ?? '' ), $stored ) ) ) {
            return '';
        }
        $shown   = $this->shown_row( $row );
        $details = isset( $shown['details'] ) && is_string( $shown['details'] ) ? json_decode( $shown['details'], true ) : null;
        return self::preview_hash( (string) ( $shown['preview'] ?? '' ), is_array( $details ) ? $details : array() );
    }

    private function shown_scrubber( array $row ): callable {
        $call = $this->text_scrubber;
        if ( null === $call ) {
            $arguments = isset( $row['arguments'] ) && is_string( $row['arguments'] ) ? json_decode( $row['arguments'], true ) : null;
            $call      = is_array( $arguments ) ? \Easy_MCP_AI\MCP\Server::preview_scrubber( $arguments ) : null;
        }
        $stored = \Easy_MCP_AI\Credential_Options::value_masks();
        return static function ( string $text ) use ( $call, $stored ): string {
            if ( null !== $call ) {
                $text = $call( $text );
            }
            return array() === $stored ? $text : str_replace( $stored, \Easy_MCP_AI\Nested_Secrets::MASK, $text );
        };
    }

    private static function shown_details( array $details, callable $scrub ): array {
        foreach ( $details as $index => $detail ) {
            if ( ! is_array( $detail ) ) {
                continue;
            }
            foreach ( array( 'after', 'before' ) as $side ) {
                if ( ! isset( $detail[ $side ] ) || ! is_string( $detail[ $side ] ) ) {
                    continue;
                }
                $read = \Easy_MCP_AI\Nested_Secrets::for_record( $scrub( $detail[ $side ] ) );
                $text = is_string( $read ) ? $read : \Easy_MCP_AI\Nested_Secrets::MASK;
                $details[ $index ][ $side ] = $text;
                if ( 'before' === $side && $text !== $detail['before'] && ! isset( $detail['before_hidden'] ) ) {
                    $details[ $index ]['before_hidden'] = hash_hmac( 'sha256', $detail['before'], \wp_salt( 'auth' ) );
                }
            }
        }
        return $details;
    }

    public static function row_signature_valid( array $row ) {
        return hash_equals( self::sign_row( $row ), (string) $row['signature'] );
    }

    public function row_expired( array $row ) {
        return $this->timestamp( $row['expires_at'] ) <= $this->time();
    }

    public function now() {
        return $this->time();
    }

    public function decide( array $row, $approve, $decided_by, $via ) {
        return $this->store->decide( $row['approval_id'], $approve ? self::STATUS_APPROVED : self::STATUS_DENIED, (int) $decided_by, $via, $this->now_mysql() );
    }

    public static function sign_row( array $row ) {
        $parts = array(
            (string) $row['approval_id'], (string) $row['auth_source'], (string) (int) $row['token_id'],
            isset( $row['oauth_client_id'] ) ? (string) $row['oauth_client_id'] : '', (string) (int) $row['wp_user_id'],
            (string) $row['tool_name'], (string) $row['args_hash'], (string) $row['created_at'],
        );
        return hash_hmac( 'sha256', implode( "\n", $parts ), Token_Keys::signing_key() );
    }

    public static function principal( array $identity ) {
        $client = isset( $identity['oauth_client_id'] ) && is_string( $identity['oauth_client_id'] ) ? $identity['oauth_client_id'] : '';
        return sprintf( '%s:%d:%s:%d', isset( $identity['auth_source'] ) ? $identity['auth_source'] : 'legacy', (int) $identity['token_id'], $client, (int) $identity['wp_user_id'] );
    }

    public static function args_hash( $tool_name, array $arguments ) {
        return hash( 'sha256', (string) $tool_name . "\n" . self::canonical( $arguments ) );
    }

    private static function canonical( $value ) {
        if ( is_array( $value ) ) {
            $is_list = self::is_list( $value );
            if ( ! $is_list ) {
                ksort( $value, SORT_STRING );
            }
            $out = array();
            foreach ( $value as $k => $v ) {
                $out[] = ( $is_list ? '' : json_encode( (string) $k ) . ':' ) . self::canonical( $v );
            }
            return $is_list ? '[' . implode( ',', $out ) . ']' : '{' . implode( ',', $out ) . '}';
        }
        if ( is_object( $value ) ) {
            return self::canonical( (array) $value );
        }
        return json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    }

    private static function is_list( array $value ): bool {
        return array_keys( $value ) === range( 0, count( $value ) - 1 );
    }

    private static function sort_keys( array $value ): array {
        if ( ! self::is_list( $value ) ) {
            ksort( $value, SORT_STRING );
        }
        foreach ( $value as $key => $item ) {
            if ( is_array( $item ) ) {
                $value[ $key ] = self::sort_keys( $item );
            }
        }
        return $value;
    }

    public function preview( object $tool, array $arguments ): string {
        return self::cut( $this->present( $tool, $arguments )['summary'] );
    }

    public function details( object $tool, array $arguments ): array {
        return $this->present( $tool, $arguments )['details'];
    }

    private function present( object $tool, array $arguments ): array {
        $arguments = self::sort_keys( $arguments );
        $text      = '';
        try {
            if ( method_exists( $tool, 'describe' ) ) {
                $text = (string) $tool->describe( $arguments );
            }
        } catch ( \Throwable $e ) {
            $text = '';
        }
        $generic = Base_Tool::generic_description( $tool, $arguments );
        $summary = self::flatten( '' === trim( $text ) ? $generic : $text );
        $details = Base_Tool::approval_details_for(
            $tool,
            $arguments,
            static function () use ( $generic, $summary ): bool {
                return self::flatten( $generic ) === $summary;
            }
        );
        if ( null === $this->text_scrubber ) {
            return array(
                'summary' => $summary,
                'details' => $details,
            );
        }
        foreach ( $details as $index => $detail ) {
            foreach ( array( 'after', 'before' ) as $side ) {
                if ( isset( $detail[ $side ] ) ) {
                    $details[ $index ][ $side ] = ( $this->text_scrubber )( $detail[ $side ] );
                }
            }
        }
        return array(
            'summary' => self::flatten( ( $this->text_scrubber )( $summary ) ),
            'details' => $details,
        );
    }

    public function scrub_text_with( ?callable $scrubber ): void {
        $this->text_scrubber = $scrubber;
    }

    private static function size_refusal( array $shown ): ?string {
        $length = self::preview_overflow( $shown['summary'] );
        if ( null !== $length ) {
            return sprintf( 'This call takes %1$d characters to summarise and the approval page shows %2$d, so it was not sent for approval: a person must see every argument they approve. Send fewer or shorter arguments, or split the call.', $length, self::PREVIEW_MAX );
        }
        $total = 0;
        foreach ( $shown['details'] as $detail ) {
            $total += self::length( $detail['after'] ) + ( isset( $detail['before'] ) ? self::length( $detail['before'] ) : 0 );
        }
        if ( $total > self::DETAILS_MAX ) {
            return sprintf( 'This call\'s values take %1$d characters and the approval page shows at most %2$d, so it was not sent for approval: a person must see every value they approve. Split the call into smaller ones.', $total, self::DETAILS_MAX );
        }
        return null;
    }

    public static function preview_hash( string $preview, array $details ): string {
        if ( empty( $details ) ) {
            return hash( 'sha256', $preview );
        }
        return hash( 'sha256', $preview . "\n" . (string) \wp_json_encode( $details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
    }

    private static function cut( string $text ): string {
        return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, self::PREVIEW_MAX ) : substr( $text, 0, self::PREVIEW_MAX );
    }

    private static function length( string $text ): int {
        return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
    }

    public static function flatten( $text ) {
        return trim( (string) preg_replace( '/\s+/', ' ', (string) $text ) );
    }

    public static function preview_overflow( string $description ): ?int {
        $length = self::length( self::flatten( $description ) );
        return $length > self::PREVIEW_MAX ? $length : null;
    }

    public function sign_state( array $payload ) {
        $body = \wp_json_encode( $payload, JSON_UNESCAPED_SLASHES );
        return bin2hex( $body ) . '.' . hash_hmac( 'sha256', $body, Token_Keys::signing_key() );
    }

    public function verify_state( $state ) {
        if ( ! is_string( $state ) || false === strpos( $state, '.' ) ) {
            return null;
        }
        list( $hex, $mac ) = explode( '.', $state, 2 );
        if ( ! ctype_xdigit( $hex ) || 0 !== strlen( $hex ) % 2 ) {
            return null;
        }
        $body = hex2bin( $hex );
        if ( false === $body || ! hash_equals( hash_hmac( 'sha256', $body, Token_Keys::signing_key() ), (string) $mac ) ) {
            return null;
        }
        $payload = json_decode( $body, true );
        if ( ! is_array( $payload ) || empty( $payload['op'] ) || empty( $payload['sub'] ) || empty( $payload['h'] ) || empty( $payload['exp'] ) ) {
            return null;
        }
        if ( (int) $payload['exp'] <= $this->time() ) {
            return null;
        }
        return $payload;
    }

    private function is_unattended( array $identity ): bool {
        if ( 'legacy' !== $identity['auth_source'] || null === $this->token_unattended ) {
            return false;
        }
        try {
            return (bool) call_user_func( $this->token_unattended, (int) $identity['token_id'] );
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    private function offers_form( $client_caps, $client_protocol ) {
        return self::FORM_PROTOCOL === $client_protocol && self::client_supports( $client_caps, 'form' );
    }

    private function offers_form_for( array $row, ?array $client_caps, ?string $client_protocol ): bool {
        return empty( $row['details'] ) && $this->offers_form( $client_caps, $client_protocol );
    }

    private function offers_url_for( array $row, ?array $client_caps, ?string $client_protocol ): bool {
        return ! empty( $row['details'] ) && self::FORM_PROTOCOL === $client_protocol && self::client_supports( $client_caps, 'url' ) && self::url_mode_enabled()
            && ! self::has_international_host( self::approve_url( $row['approval_id'] ) );
    }

    private static function has_international_host( string $url ): bool {
        return 1 === preg_match( '/(?:^|\.)xn--|[^\x00-\x7F]/i', (string) \wp_parse_url( $url, PHP_URL_HOST ) );
    }

    private static function client_supports( $client_caps, string $mode ): bool {
        if ( ! is_array( $client_caps ) || ! array_key_exists( 'elicitation', $client_caps ) ) {
            return false;
        }
        $elicit = $client_caps['elicitation'];
        if ( is_object( $elicit ) ) {
            $elicit = (array) $elicit;
        }
        if ( ! is_array( $elicit ) ) {
            return false;
        }
        return ( 'form' === $mode && empty( $elicit ) ) || array_key_exists( $mode, $elicit );
    }

    private function time() {
        return (int) call_user_func( $this->now );
    }

    private function now_mysql() {
        return gmdate( 'Y-m-d H:i:s', $this->time() );
    }

    private function timestamp( $mysql ) {
        return (int) strtotime( (string) $mysql . ' UTC' );
    }

    public static function uuid4() {
        $b    = random_bytes( 16 );
        $b[6] = chr( ( ord( $b[6] ) & 0x0f ) | 0x40 );
        $b[8] = chr( ( ord( $b[8] ) & 0x3f ) | 0x80 );
        return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $b ), 4 ) );
    }
}
