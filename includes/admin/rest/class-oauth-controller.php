<?php

namespace Easy_MCP_AI\Admin\Rest;

use Easy_MCP_AI\Admin\Access_Presets;
use Easy_MCP_AI\Admin\OAuth_Admin;
use Easy_MCP_AI\Config;
use Easy_MCP_AI\OAuth\Ability_Scopes;
use Easy_MCP_AI\OAuth\Client_Metadata_Support;
use Easy_MCP_AI\OAuth\Client_Registry;
use Easy_MCP_AI\OAuth\OAuth_Site_Move;
use Easy_MCP_AI\OAuth\Scope_Map;
use Easy_MCP_AI\Privileged\Privileged_Groups;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class OAuth_Controller extends Admin_Rest_Controller {

    const ROWS_LIMIT = 200;

    const TTL_MIN = 60;

    const FULL_SCOPE = 'mcp';

    const SETTINGS_FIELDS = array(
        'accessTokenTtl'  => 'oauth_access_token_ttl',
        'refreshTokenTtl' => 'oauth_refresh_token_ttl',
        'dcrEnabled'      => 'oauth_dcr_enabled',
    );

    private $wpdb;

    private $presets;

    private $site_move_rows = false;

    private $foreign_live = null;

    private $tool_registry;

    private $availability = array();

    private $availability_shared = false;

    private $scope_categories;

    public function __construct( $wpdb, Access_Presets $presets, $tool_registry = null ) {
        $this->wpdb          = $wpdb;
        $this->presets       = $presets;
        $this->tool_registry = $tool_registry instanceof \Easy_MCP_AI\Tools\Tool_Registry ? $tool_registry : null;
    }

    public function register_routes() {
        $this->register_route( '/oauth/settings', \WP_REST_Server::READABLE, array( $this, 'get_settings' ) );
        $this->register_route( '/oauth/settings', self::UPDATABLE, array( $this, 'patch_settings' ) );
        $this->register_route( '/oauth/clients', \WP_REST_Server::READABLE, array( $this, 'get_clients' ) );
        $this->register_delete_route(
            '/oauth/clients/(?P<id>[A-Za-z0-9_\-]+)',
            array( $this, 'delete_client' ),
            array( 'id' => array( 'type' => 'string', 'required' => true ) )
        );
        $this->register_route(
            '/oauth/clients/(?P<id>[A-Za-z0-9_\-]+)/rotate-secret',
            'POST',
            array( $this, 'rotate_client_secret' ),
            array( 'id' => array( 'type' => 'string', 'required' => true ) )
        );
        $this->register_route( '/oauth/grants', \WP_REST_Server::READABLE, array( $this, 'get_grants' ) );
        $this->register_delete_route( '/oauth/grants/(?P<id>\d+)', array( $this, 'delete_grant' ), self::id_args() );
        $this->register_route( '/oauth/grants/(?P<id>\d+)/scope', self::UPDATABLE, array( $this, 'patch_grant_scope' ), self::id_args() );
        $this->register_route( '/oauth/device', \WP_REST_Server::READABLE, array( $this, 'get_device' ) );
        $this->register_route( '/oauth/site-move/revoke', 'POST', array( $this, 'revoke_site_move' ) );
        $this->register_route( '/oauth/site-move/dismiss', 'POST', array( $this, 'dismiss_site_move' ) );
    }

    public function get_settings( $request ) {
        return $this->ok( self::settings_payload() );
    }

    public function patch_settings( $request ) {
        $current = self::settings_payload();
        $next    = array(
            'accessTokenTtl'  => $current['accessTokenTtl'],
            'refreshTokenTtl' => $current['refreshTokenTtl'],
            'dcrEnabled'      => $current['dcrEnabled'],
        );
        $touched = array();

        foreach ( array( 'accessTokenTtl', 'refreshTokenTtl' ) as $field ) {
            $raw = $request->get_param( $field );
            if ( null === $raw ) {
                continue;
            }
            $seconds = self::ttl_seconds( $raw );
            if ( null === $seconds ) {
                return $this->fail(
                    'easy_mcp_ai_invalid_param',
                    sprintf(
                        /* translators: %d: minimum seconds */
                        \__( 'Enter a whole number of seconds, at least %d.', 'easy-mcp-ai' ),
                        self::TTL_MIN
                    ),
                    400,
                    array( 'field' => $field )
                );
            }
            $next[ $field ] = $seconds;
            $touched[]      = $field;
        }

        $dcr = $request->get_param( 'dcrEnabled' );
        if ( null !== $dcr ) {
            if ( ! is_bool( $dcr ) && ! in_array( $dcr, array( 0, 1, '0', '1', 'true', 'false' ), true ) ) {
                return $this->fail( 'easy_mcp_ai_invalid_param', \__( 'Expected true or false.', 'easy-mcp-ai' ), 400, array( 'field' => 'dcrEnabled' ) );
            }
            $next['dcrEnabled'] = \rest_sanitize_boolean( $dcr );
            $touched[]          = 'dcrEnabled';
        }

        foreach ( $touched as $field ) {
            if ( $current['locked'][ $field ] ) {
                return $this->fail(
                    'easy_mcp_ai_setting_locked',
                    \__( 'This setting is set in wp-config.php or the environment and cannot be changed here.', 'easy-mcp-ai' ),
                    409,
                    array( 'field' => $field )
                );
            }
        }

        if ( ! empty( $touched ) ) {
            OAuth_Admin::save_settings( $next['accessTokenTtl'], $next['refreshTokenTtl'], $next['dcrEnabled'] );
        }
        return $this->ok( self::settings_payload() );
    }

    public static function settings_payload() {
        return array(
            'accessTokenTtl'  => (int) Config::validate( 'oauth_access_token_ttl', Config::get( 'easy_mcp_ai_oauth_access_token_ttl', 3600 ) ),
            'refreshTokenTtl' => (int) Config::validate( 'oauth_refresh_token_ttl', Config::get( 'easy_mcp_ai_oauth_refresh_token_ttl', 2592000 ) ),
            'dcrEnabled'      => (bool) Config::get( 'easy_mcp_ai_oauth_dcr_enabled', true ),
            'defaults'        => array(
                'accessTokenTtl'  => 3600,
                'refreshTokenTtl' => 2592000,
            ),
            'minTtl'          => self::TTL_MIN,
            'locked'          => array_map( array( Config::class, 'is_locked' ), self::SETTINGS_FIELDS ),
            'lockedBy'        => self::locked_by(),
            'lockSources'     => self::lock_sources(),
        );
    }

    private static function locked_by() {
        $names = array();
        foreach ( self::SETTINGS_FIELDS as $field => $suffix ) {
            if ( Config::is_locked( $suffix ) ) {
                $names[ $field ] = Config::constant_name( $suffix );
            }
        }
        return $names;
    }

    private static function lock_sources(): array {
        $sources = array();
        foreach ( self::SETTINGS_FIELDS as $suffix ) {
            if ( Config::is_locked( $suffix ) ) {
                $sources[ Config::constant_name( $suffix ) ] = Config::source( $suffix );
            }
        }
        return $sources;
    }

    public static function ttl_seconds( $raw ) {
        if ( is_bool( $raw ) || is_array( $raw ) ) {
            return null;
        }
        if ( is_string( $raw ) ) {
            $raw = trim( $raw );
            if ( '' === $raw || ! preg_match( '/^\d+$/D', $raw ) ) {
                return null;
            }
            $raw = (int) $raw;
        }
        if ( ! is_int( $raw ) && ! ( is_float( $raw ) && floor( $raw ) === $raw ) ) {
            return null;
        }
        $seconds = (int) $raw;
        return $seconds < self::TTL_MIN ? null : $seconds;
    }

    public function get_clients( $request ) {
        $clients = $this->wpdb->prefix . 'easy_mcp_ai_oauth_clients';
        $tokens  = $this->wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';
        $now     = \current_time( 'mysql', true );
        $document = Client_Metadata_Support::schema_ready() ? ' c.metadata_url,' : '';
        $users = isset( $this->wpdb->users ) ? $this->wpdb->users : $this->wpdb->prefix . 'users';
        $consents = $this->wpdb->prefix . 'easy_mcp_ai_oauth_consents';
        $ended    = \Easy_MCP_AI\OAuth\Grant_End::column_ready()
            ? $this->wpdb->prepare( " AND NOT EXISTS (SELECT 1 FROM {$consents} g WHERE g.client_id = t.client_id AND g.wp_user_id = t.wp_user_id AND g.ends_at IS NOT NULL AND g.ends_at < %s)", $now )
            : '';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned tables; names prefixed by $wpdb->prefix.
        $rows_read = new \Easy_MCP_AI\Database_Read( $this->wpdb );
        $rows      = (array) $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT c.id, c.client_id, c.client_name, c.redirect_uris, c.grant_types, c.token_endpoint_auth_method, c.client_secret_hash, c.created_at,{$document}
                        (SELECT COUNT(*) FROM {$tokens} t WHERE t.client_id = c.client_id AND t.is_active = 1 AND t.expires_at > %s AND EXISTS (SELECT 1 FROM {$users} u WHERE u.ID = t.wp_user_id){$ended}) AS active_tokens
                 FROM {$clients} c
                 WHERE c.is_active = 1
                 ORDER BY c.created_at DESC, c.id DESC
                 LIMIT %d",
                $now,
                self::ROWS_LIMIT + 1
            )
        );
        $unread     = $rows_read->failed();
        $total_read = new \Easy_MCP_AI\Database_Read( $this->wpdb );
        $total      = (int) $this->wpdb->get_var( "SELECT COUNT(*) FROM {$clients} WHERE is_active = 1" );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        if ( $unread || $total_read->failed() ) {
            return $this->fail( 'easy_mcp_ai_clients_unread', \__( 'The registered clients could not be read: the database did not answer. Reload the page.', 'easy-mcp-ai' ), 500 );
        }

        $truncated = count( $rows ) > self::ROWS_LIMIT;
        $rows      = array_slice( $rows, 0, self::ROWS_LIMIT );

        $flagged = OAuth_Site_Move::flagged_clients( $this->site_move_rows() );
        $out     = array();
        foreach ( $rows as $row ) {
            $row                   = (array) $row;
            $row['foreign_tokens'] = (int) ( $row['active_tokens'] ?? 0 ) > 0 ? $this->foreign_live_tokens()['clients'][ (string) $row['client_id'] ] ?? 0 : 0;
            $out[]                 = self::shape_client( $row, isset( $flagged[ (string) $row['client_id'] ] ) );
        }
        return $this->ok( array(
            'clients'       => $out,
            'total'         => $total,
            'truncated'     => $truncated,
            'limit'         => self::ROWS_LIMIT,
            'retentionDays' => self::retention_days(),
            'siteMove'      => $this->site_move_payload(),
        ) );
    }

    public function delete_client( $request ) {
        $client_id = \sanitize_text_field( (string) $request->get_param( 'id' ) );
        $refusal   = $this->client_refusal( $client_id );
        if ( null !== $refusal ) {
            return $refusal;
        }
        $revoked = OAuth_Admin::revoke_client( $client_id );
        if ( \is_wp_error( $revoked ) ) {
            return $this->fail( $revoked->get_error_code(), $revoked->get_error_message(), 500 );
        }
        if ( ! $revoked ) {
            if ( 0 === $this->active_client_count( $client_id ) ) {
                return $this->fail( 'easy_mcp_ai_client_not_found', \__( 'Client not found.', 'easy-mcp-ai' ), 404 );
            }
            return $this->fail( 'easy_mcp_ai_client_not_deleted', \__( 'The client was not deleted: the database deleted no client row, yet the client still reads as listed. Try again.', 'easy-mcp-ai' ), 500 );
        }
        return $this->ok( array( 'deleted' => true, 'clientId' => $client_id ) );
    }

    public function rotate_client_secret( $request ) {
        $client_id = \sanitize_text_field( (string) $request->get_param( 'id' ) );
        $refusal   = $this->client_refusal( $client_id );
        if ( null !== $refusal ) {
            return $refusal;
        }
        $registry = new Client_Registry();
        $secret   = $registry->rotate_secret( $client_id );
        if ( null === $secret ) {
            $client = $registry->get_client( $client_id );
            if ( $registry->unread() ) {
                return $this->client_unread();
            }
            if ( null !== $client && Client_Registry::is_confidential_method( Client_Registry::effective_auth_method( $client ) ) ) {
                return $this->fail( 'easy_mcp_ai_client_secret_not_rotated', \__( 'The client secret was not rotated: the database did not store a new one, and the old secret still works. Try again.', 'easy-mcp-ai' ), 500 );
            }
            return $this->fail(
                'easy_mcp_ai_client_not_confidential',
                \__( 'The client secret was not rotated: the client is not an active confidential client.', 'easy-mcp-ai' ),
                409
            );
        }
        return $this->ok( array( 'clientId' => $client_id, 'secret' => $secret ) );
    }

    public static function shape_client( array $row, bool $issued_elsewhere = false ): array {
        $method = Client_Registry::effective_auth_method( $row );
        $uris   = json_decode( (string) ( $row['redirect_uris'] ?? '' ), true );
        if ( ! is_array( $uris ) ) {
            $uris = '' === trim( (string) ( $row['redirect_uris'] ?? '' ) ) ? array() : array( (string) $row['redirect_uris'] );
        }
        $grants = json_decode( (string) ( $row['grant_types'] ?? '' ), true );
        if ( ! is_array( $grants ) ) {
            $grants = explode( ' ', (string) ( $row['grant_types'] ?? '' ) );
        }
        $grants = array_values( array_filter( array_map( 'trim', array_filter( $grants, 'is_string' ) ) ) );

        return array(
            'id'           => (int) ( $row['id'] ?? 0 ),
            'clientId'     => (string) ( $row['client_id'] ?? '' ),
            'name'         => (string) ( $row['client_name'] ?? '' ),
            'authMethod'   => '' === $method ? 'unusable' : $method,
            'confidential' => Client_Registry::is_confidential_method( $method ),
            'grantTypes'   => $grants,
            'redirectUris' => array_values( array_map( 'strval', $uris ) ),
            'createdAt'    => Dashboard_Controller::iso8601( $row['created_at'] ?? null ),
            'activeTokens' => self::usable_token_count( $row ),
            'status'       => 'active',
            'issuedElsewhere' => (bool) $issued_elsewhere,
            'metadataUrl'  => isset( $row['metadata_url'] ) && '' !== (string) $row['metadata_url'] ? (string) $row['metadata_url'] : null,
        );
    }

    public function get_grants( $request ) {
        $rows = $this->grant_rows();
        if ( null === $rows ) {
            return $this->fail( 'easy_mcp_ai_grants_unread', \__( 'The active grants could not be read: the database did not answer. Reload the page.', 'easy-mcp-ai' ), 500 );
        }
        $total = count( $rows );
        $rows  = array_slice( $rows, 0, self::ROWS_LIMIT );

        $names   = $this->user_names( array_column( $rows, 'wp_user_id' ) );
        $flagged = OAuth_Site_Move::flagged_grants( $this->site_move_rows() );
        $out     = array();
        foreach ( $rows as $row ) {
            $key   = $row['client_id'] . ':' . $row['wp_user_id'];
            $out[] = $this->shape_grant( $row, $names, isset( $flagged[ $key ] ) );
        }
        return $this->ok( array(
            'grants'     => $out,
            'total'      => $total,
            'truncated'  => $total > self::ROWS_LIMIT,
            'limit'      => self::ROWS_LIMIT,
            'categories' => self::categories( $this->tool_registry ),
            'siteMove'   => $this->site_move_payload(),
        ) );
    }

    public function delete_grant( $request ) {
        $row = $this->find_grant( $request );
        if ( \is_wp_error( $row ) ) {
            return $row;
        }
        $revoked = OAuth_Admin::revoke_grant( (int) $row['consent_id'] );
        if ( \is_wp_error( $revoked ) ) {
            return $this->fail( $revoked->get_error_code(), $revoked->get_error_message(), 500 );
        }
        return $this->ok( array( 'deleted' => true, 'id' => (int) $row['consent_id'] ) );
    }

    public function patch_grant_scope( $request ) {
        $row = $this->find_grant( $request );
        if ( \is_wp_error( $row ) ) {
            return $row;
        }

        $raw = $request->get_param( 'scopes' );
        if ( ! is_array( $raw ) ) {
            return $this->fail( 'easy_mcp_ai_invalid_param', \__( 'scopes must be a list of scope names.', 'easy-mcp-ai' ), 400, array( 'field' => 'scopes' ) );
        }
        $scopes = Scope_Map::valid_among( array_unique( array_map( 'sanitize_text_field', array_filter( $raw, 'is_string' ) ) ) );
        if ( empty( $scopes ) ) {
            return $this->fail( 'easy_mcp_ai_empty_scope', \__( 'Pick at least one category, or revoke the grant instead.', 'easy-mcp-ai' ), 400, array( 'field' => 'scopes' ) );
        }

        $current = self::scope_parts( (string) $row['scope'] );
        $scopes  = self::kept_ability_scopes( $scopes, $current );
        $scopes  = self::with_privileged_scopes( $scopes, $current, $request->get_param( 'privilegedScopes' ), Scope_Map::get_all_scopes() );
        if ( ! self::is_narrower_or_equal( $current, $scopes ) ) {
            return $this->fail(
                'easy_mcp_ai_scope_widening',
                \__( 'A grant can only be narrowed here. To give this client more access, the user has to approve it again.', 'easy-mcp-ai' ),
                400,
                array( 'field' => 'scopes' )
            );
        }

        $saved = OAuth_Admin::save_scope( (int) $row['consent_id'], $scopes );
        if ( \is_wp_error( $saved ) ) {
            return $this->fail( $saved->get_error_code(), $saved->get_error_message(), 500 );
        }
        if ( true !== $saved ) {
            return $this->fail( 'easy_mcp_ai_grant_not_found', \__( 'Grant not found: it was revoked meanwhile, so nothing was narrowed.', 'easy-mcp-ai' ), 404 );
        }

        $fresh = $this->find_grant( $request );
        return $this->ok( array( 'grant' => $this->shape_grant( \is_wp_error( $fresh ) ? array_merge( $row, array( 'scope' => implode( ' ', $scopes ) ) ) : $fresh ) ) );
    }

    public static function kept_ability_scopes( array $scopes, array $current ): array {
        foreach ( $current as $held ) {
            $leaves = Ability_Scopes::expand( array( $held ) );
            if ( array( $held ) !== $leaves && array() === array_diff( $leaves, $scopes ) ) {
                $scopes = array_merge( array_diff( $scopes, $leaves ), array( $held ) );
            }
        }
        return Ability_Scopes::without_covered( array_values( $scopes ) );
    }

    public static function with_privileged_scopes( array $scopes, array $current, $keep, array $valid ) {
        if ( null === $keep ) {
            $keep = Privileged_Groups::split_scopes( $current )[0];
        }
        foreach ( (array) $keep as $scope ) {
            $scope = is_string( $scope ) ? \sanitize_text_field( $scope ) : '';
            if ( Privileged_Groups::is_privileged_scope( $scope ) && in_array( $scope, $valid, true ) && ! in_array( $scope, $scopes, true ) ) {
                $scopes[] = $scope;
            }
        }
        return $scopes;
    }

    public static function is_narrower_or_equal( array $current, array $requested ) {
        $current   = Scope_Map::apply_legacy_scope_upgrades( array_values( $current ) );
        $requested = Scope_Map::apply_legacy_scope_upgrades( array_values( $requested ) );
        if ( in_array( self::FULL_SCOPE, $current, true ) ) {
            return true;
        }
        if ( in_array( self::FULL_SCOPE, $requested, true ) ) {
            return false;
        }
        return array() === Scope_Map::missing( $requested, $current );
    }

    public static function scope_parts( $scope ) {
        return array_values( array_filter( array_map( 'trim', explode( ' ', (string) $scope ) ), 'strlen' ) );
    }

    public function shape_grant( array $row, array $names = array(), $issued_elsewhere = false ) {
        $row['foreign_tokens'] = (int) ( $row['active_tokens'] ?? 0 ) > 0
            ? $this->foreign_live_tokens()['pairs'][ (string) ( $row['client_id'] ?? '' ) . ':' . (int) ( $row['wp_user_id'] ?? 0 ) ] ?? 0
            : 0;
        $scope   = (string) ( $row['scope'] ?? '' );
        $parts   = self::scope_parts( $scope );
        list( $privileged, $ordinary ) = Privileged_Groups::split_scopes( $parts );
        $tools   = Scope_Map::resolve_allowed_tools( implode( ' ', $ordinary ) );
        $full    = in_array( '*', $tools, true );
        $uncounted = $full ? array() : \Easy_MCP_AI\Compat\Unseen_Abilities::in_scope( implode( ' ', $ordinary ) );
        $user_id = (int) ( $row['wp_user_id'] ?? 0 );
        $expired = \Easy_MCP_AI\OAuth\Grant_End::has_ended( $row['ends_at'] ?? null, time() );

        return array(
            'id'           => (int) ( $row['consent_id'] ?? 0 ),
            'user'         => array(
                'id'          => $user_id,
                'displayName' => isset( $names[ $user_id ] ) ? $names[ $user_id ] : self::display_name( $user_id ),
            ),
            'client'       => array(
                'clientId' => (string) ( $row['client_id'] ?? '' ),
                'name'     => (string) ( $row['client_name'] ?? '' ),
            ),
            'scope'        => $scope,
            'scopes'       => Ability_Scopes::expand( $parts ),
            'privilegedScopes' => $privileged,
            'preset'       => empty( $ordinary ) || $uncounted ? Access_Presets::CUSTOM : $this->preset_of( $ordinary ),
            'fullAccess'   => $full,
            'toolCount'    => $full ? null : count( $tools ),
            'uncounted'    => $uncounted,
            'roleLimit'    => self::role_limit_payload( $row['role_limit'] ?? null ),
            'availability' => $this->availability_payload( $user_id, $row['role_limit'] ?? null, $parts ),
            'grantedAt'    => Dashboard_Controller::iso8601( $row['granted_at'] ?? null ),
            'updatedAt'    => Dashboard_Controller::iso8601( $row['updated_at'] ?? null ),
            'lastUsedAt'   => Dashboard_Controller::iso8601( $row['last_used'] ?? null ),
            'endsAt'       => Dashboard_Controller::iso8601( $row['ends_at'] ?? null ),
            'expired'      => $expired,
            'activeTokens' => $expired ? 0 : self::usable_token_count( $row ),
            'issuedElsewhere' => (bool) $issued_elsewhere,
        );
    }

    private static function usable_token_count( array $row ): int {
        if ( ! \Easy_MCP_AI\Auth\Usable_Credentials::oauth_enabled() ) {
            return 0;
        }
        if ( isset( $row['wp_user_id'] ) && ! \Easy_MCP_AI\Auth\Usable_Credentials::user_exists( (int) $row['wp_user_id'] ) ) {
            return 0;
        }
        return max( 0, (int) ( $row['active_tokens'] ?? 0 ) - (int) ( $row['foreign_tokens'] ?? 0 ) );
    }

    private function foreign_live_tokens(): array {
        if ( null === $this->foreign_live ) {
            $now = \current_time( 'mysql', true );
            $out   = array( 'clients' => array(), 'pairs' => array() );
            $ended = array();
            foreach ( (array) OAuth_Site_Move::foreign_rows( false, $this->site_move_rows() ) as $token ) {
                if ( (string) $token['expires_at'] <= $now ) {
                    continue;
                }
                $pair                  = $token['client_id'] . ':' . $token['wp_user_id'];
                $out['pairs'][ $pair ] = ( $out['pairs'][ $pair ] ?? 0 ) + 1;
                if ( ! isset( $ended[ $pair ] ) ) {
                    $end             = \Easy_MCP_AI\OAuth\Grant_End::for_grant( (int) $token['wp_user_id'], (string) $token['client_id'] );
                    $ended[ $pair ] = is_string( $end ) && \Easy_MCP_AI\OAuth\Grant_End::has_ended( $end, time() );
                }
                if ( ! $ended[ $pair ] && \Easy_MCP_AI\Auth\Usable_Credentials::user_exists( (int) $token['wp_user_id'] ) ) {
                    $out['clients'][ $token['client_id'] ] = ( $out['clients'][ $token['client_id'] ] ?? 0 ) + 1;
                }
            }
            $this->foreign_live = $out;
        }
        return $this->foreign_live;
    }

    private function availability_payload( int $user_id, $stored, array $parts ): ?array {
        if ( $user_id < 1 || ! \get_userdata( $user_id ) ) {
            return array(
                'userMissing' => true,
                'categories'  => array(),
            );
        }
        if ( null === $this->scope_categories ) {
            $this->scope_categories = (array) Scope_Map::get_categories();
        }
        $roles = \Easy_MCP_AI\OAuth\Role_Limit::decode( $stored );
        $key   = $user_id . '|' . ( null === $roles ? '' : (string) \wp_json_encode( $roles ) );
        if ( ! array_key_exists( $key, $this->availability ) ) {
            if ( false === $this->availability_shared ) {
                $this->availability_shared = \Easy_MCP_AI\OAuth\Scope_Availability::shared( $this->scope_categories, $this->tool_registry );
            }
            $this->availability[ $key ] = null === $this->availability_shared
                ? null
                : \Easy_MCP_AI\OAuth\Scope_Availability::for_user( $user_id, $roles, $this->scope_categories, $this->tool_registry, $this->availability_shared );
        }
        $answer = $this->availability[ $key ];
        if ( null === $answer ) {
            return null;
        }
        $full = in_array( self::FULL_SCOPE, $parts, true );
        $out  = array();
        foreach ( $this->scope_categories as $category ) {
            $held = array();
            foreach ( array( 'read_scope', 'write_scope' ) as $field ) {
                $scope = (string) ( $category[ $field ] ?? '' );
                if ( '' !== $scope && ( $full || in_array( $scope, $parts, true ) ) ) {
                    $held[] = $scope;
                }
            }
            $mark = array() === $held ? null : \Easy_MCP_AI\OAuth\Scope_Availability::mark( $category, $held, $answer );
            if ( null !== $mark ) {
                $out[] = array(
                    'key'   => (string) $category['slug'],
                    'state' => $mark['state'],
                    'roles' => $mark['roles'],
                );
            }
        }
        return array(
            'userMissing' => false,
            'categories'  => $out,
        );
    }

    private static function role_limit_payload( $stored ): ?array {
        $roles = \Easy_MCP_AI\OAuth\Role_Limit::decode( $stored );
        if ( null === $roles ) {
            return null;
        }
        $labels = array_column( \Easy_MCP_AI\Auth\Connect_Policy::role_choices(), 'label', 'value' );
        $out    = array();
        foreach ( $roles as $slug ) {
            $out[] = array(
                'slug'  => $slug,
                'label' => isset( $labels[ $slug ] ) ? (string) $labels[ $slug ] : $slug,
            );
        }
        return $out;
    }

    public function user_grants( int $user_id, int $page, int $per_page ): array {
        $rows    = $this->grant_rows( $user_id, $per_page + 1, ( max( 1, $page ) - 1 ) * $per_page ) ?? array();
        $more    = count( $rows ) > $per_page;
        $flagged = OAuth_Site_Move::flagged_grants( $this->site_move_rows() );
        $out     = array();
        foreach ( array_slice( $rows, 0, $per_page ) as $row ) {
            $grant                 = $this->shape_grant( $row, array(), isset( $flagged[ $row['client_id'] . ':' . $row['wp_user_id'] ] ) );
            $document              = (string) ( $row['metadata_url'] ?? '' );
            $grant['documentHost'] = '' === $document ? null : \Easy_MCP_AI\OAuth\Client_Metadata::host( $document );
            $out[]                 = $grant;
        }
        return array(
            'grants' => $out,
            'more'   => $more,
        );
    }

    private function grant_rows( int $user_id = 0, int $limit = self::ROWS_LIMIT + 1, int $offset = 0 ): ?array {
        $consents = $this->wpdb->prefix . 'easy_mcp_ai_oauth_consents';
        $clients  = $this->wpdb->prefix . 'easy_mcp_ai_oauth_clients';
        $tokens   = $this->wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';
        $now      = \current_time( 'mysql', true );
        $role     = \Easy_MCP_AI\OAuth\Role_Limit::column_ready() ? 'con.role_limit' : 'NULL AS role_limit';
        $ends     = \Easy_MCP_AI\OAuth\Grant_End::column_ready() ? 'con.ends_at' : 'NULL AS ends_at';
        $document = Client_Metadata_Support::schema_ready() ? 'cl.metadata_url' : 'NULL AS metadata_url';
        $owner    = $user_id > 0 ? $this->wpdb->prepare( 'WHERE con.wp_user_id = %d', $user_id ) : '';

        $read = new \Easy_MCP_AI\Database_Read( $this->wpdb );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned tables; names prefixed by $wpdb->prefix.
        $rows = (array) $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT con.id AS consent_id, con.wp_user_id, con.client_id, con.scope, {$role}, {$ends}, con.granted_at, con.updated_at,
                        cl.client_name, {$document},
                        (SELECT MAX(t.last_used_at) FROM {$tokens} t WHERE t.client_id = con.client_id AND t.wp_user_id = con.wp_user_id) AS last_used,
                        (SELECT COUNT(*) FROM {$tokens} t WHERE t.client_id = con.client_id AND t.wp_user_id = con.wp_user_id AND t.is_active = 1 AND t.expires_at > %s) AS active_tokens
                 FROM {$consents} con
                 INNER JOIN {$clients} cl ON cl.client_id = con.client_id AND cl.is_active = 1
                 {$owner}
                 ORDER BY con.granted_at DESC, con.id DESC
                 LIMIT %d OFFSET %d",
                $now,
                $limit,
                $offset
            )
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        if ( $read->failed() ) {
            return null;
        }
        $out = array();
        foreach ( $rows as $row ) {
            $out[] = (array) $row;
        }
        return $out;
    }

    private function find_grant( $request ) {
        $id = \absint( $request->get_param( 'id' ) );
        if ( $id ) {
            $rows = $this->grant_rows();
            if ( null === $rows ) {
                return $this->fail( 'easy_mcp_ai_grant_unread', \__( 'The grant could not be read: the database did not answer, so nothing was changed. Try again.', 'easy-mcp-ai' ), 500 );
            }
            foreach ( $rows as $row ) {
                if ( (int) $row['consent_id'] === $id ) {
                    return $row;
                }
            }
        }
        return $this->fail( 'easy_mcp_ai_grant_not_found', \__( 'Grant not found.', 'easy-mcp-ai' ), 404 );
    }

    private function preset_of( array $ordinary ): string {
        $preset  = $this->presets->from_allowed_tools( Scope_Map::resolve_allowed_tools( implode( ' ', $ordinary ) ) );
        $ability = array_values( array_filter( $ordinary, array( Ability_Scopes::class, 'is_ability_scope' ) ) );
        if ( array() === $ability ) {
            return $preset;
        }
        if ( ! Ability_Scopes::only_reads( $ability ) ) {
            return Access_Presets::READ === $preset ? Access_Presets::CUSTOM : $preset;
        }
        if ( Access_Presets::CUSTOM !== $preset ) {
            return $preset;
        }
        $built_in = $this->presets->from_allowed_tools( Scope_Map::resolve_allowed_tools( implode( ' ', array_diff( $ordinary, $ability ) ) ) );
        return Access_Presets::READ === $built_in ? Access_Presets::READ : Access_Presets::CUSTOM;
    }

    public static function categories( ?\Easy_MCP_AI\Tools\Tool_Registry $registry = null ) {
        $out    = array();
        $listed = Ability_Scopes::listed( $registry );
        foreach ( (array) Scope_Map::get_categories() as $cat ) {
            $out[] = array(
                'key'            => (string) ( $cat['slug'] ?? '' ),
                'label'          => (string) ( $cat['label'] ?? '' ),
                'note'           => (string) ( $cat['note'] ?? '' ),
                'readScope'      => (string) ( $cat['read_scope'] ?? '' ),
                'writeScope'     => (string) ( $cat['write_scope'] ?? '' ),
                'pluginRequired' => isset( $cat['plugin_required'] ) && '' !== (string) $cat['plugin_required'] ? (string) $cat['plugin_required'] : null,
                'defaultRead'    => ! empty( $cat['default_read'] ),
                'defaultWrite'   => ! empty( $cat['default_write'] ),
                'isAbility'      => ! empty( $cat['is_ability'] ),
                'abilities'      => $listed[ (string) ( $cat['plugin'] ?? '' ) ] ?? array(),
                'pluginLabel'    => (string) ( $cat['plugin_label'] ?? '' ),
            );
        }
        return $out;
    }

    public function get_device( $request ) {
        $device  = $this->wpdb->prefix . 'easy_mcp_ai_oauth_device_codes';
        $clients = $this->wpdb->prefix . 'easy_mcp_ai_oauth_clients';
        $now     = \current_time( 'mysql', true );

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned tables; names prefixed by $wpdb->prefix.
        $rows = (array) $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT d.id, d.client_id, d.wp_user_id, d.status, d.created_at, d.expires_at, d.last_polled_at, d.decided_at,
                        cl.client_name
                 FROM {$device} d
                 INNER JOIN {$clients} cl ON cl.client_id = d.client_id AND cl.is_active = 1
                 WHERE d.status IN ('pending', 'approved') AND d.expires_at > %s
                 ORDER BY d.created_at DESC, d.id DESC
                 LIMIT %d",
                $now,
                self::ROWS_LIMIT
            )
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        $rows  = array_map( static function ( $row ) { return (array) $row; }, $rows );
        $names = $this->user_names( array_column( $rows, 'wp_user_id' ) );
        $out   = array();
        foreach ( $rows as $row ) {
            $out[] = self::shape_device( $row, $names );
        }
        return $this->ok( array( 'logins' => $out ) );
    }

    public static function shape_device( array $row, array $names = array() ) {
        $user_id = (int) ( $row['wp_user_id'] ?? 0 );
        return array(
            'id'           => (int) ( $row['id'] ?? 0 ),
            'client'       => array(
                'clientId' => (string) ( $row['client_id'] ?? '' ),
                'name'     => (string) ( $row['client_name'] ?? '' ),
            ),
            'user'         => $user_id ? array(
                'id'          => $user_id,
                'displayName' => isset( $names[ $user_id ] ) ? $names[ $user_id ] : self::display_name( $user_id ),
            ) : null,
            'status'       => (string) ( $row['status'] ?? '' ),
            'createdAt'    => Dashboard_Controller::iso8601( $row['created_at'] ?? null ),
            'expiresAt'    => Dashboard_Controller::iso8601( $row['expires_at'] ?? null ),
            'lastPolledAt' => Dashboard_Controller::iso8601( $row['last_polled_at'] ?? null ),
            'decidedAt'    => Dashboard_Controller::iso8601( $row['decided_at'] ?? null ),
        );
    }

    private function client_refusal( string $client_id ): ?\WP_Error {
        $count = '' === $client_id ? 0 : $this->active_client_count( $client_id );
        if ( null === $count ) {
            return $this->client_unread();
        }
        return $count > 0 ? null : $this->fail( 'easy_mcp_ai_client_not_found', \__( 'Client not found.', 'easy-mcp-ai' ), 404 );
    }

    private function client_unread(): \WP_Error {
        return $this->fail( 'easy_mcp_ai_client_unread', \__( 'The client could not be read: the database did not answer, so nothing was changed. Try again.', 'easy-mcp-ai' ), 500 );
    }

    private function active_client_count( string $client_id ): ?int {
        $clients = $this->wpdb->prefix . 'easy_mcp_ai_oauth_clients';
        $read    = new \Easy_MCP_AI\Database_Read( $this->wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table; name prefixed by $wpdb->prefix.
        $count = $this->wpdb->get_var( $this->wpdb->prepare( "SELECT COUNT(*) FROM {$clients} WHERE client_id = %s AND is_active = 1", $client_id ) );
        return ( $read->failed() || null === $count ) ? null : (int) $count;
    }

    public static function retention_days() {
        if ( class_exists( '\\Easy_MCP_AI\\Plugin' ) && method_exists( '\\Easy_MCP_AI\\Plugin', 'oauth_client_retention_days' ) ) {
            return (int) \Easy_MCP_AI\Plugin::oauth_client_retention_days();
        }
        return 7;
    }

    private function user_names( array $ids ) {
        $ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
        if ( empty( $ids ) ) {
            return array();
        }
        $names = array();
        foreach ( (array) \get_users( array( 'include' => $ids, 'fields' => array( 'ID', 'display_name' ) ) ) as $user ) {
            if ( is_object( $user ) && ! empty( $user->ID ) ) {
                $names[ (int) $user->ID ] = (string) ( $user->display_name ?? '' );
            }
        }
        return $names;
    }

    private static function display_name( $user_id ) {
        $user = $user_id ? \get_userdata( $user_id ) : false;
        if ( $user && ! empty( $user->display_name ) ) {
            return (string) $user->display_name;
        }
        /* translators: %d: WordPress user id */
        return sprintf( \__( 'Unknown user #%d', 'easy-mcp-ai' ), (int) $user_id );
    }

    public function revoke_site_move( $request ) {
        $result = OAuth_Site_Move::revoke_mismatching();
        if ( \is_wp_error( $result ) ) {
            return $this->fail(
                'easy_mcp_ai_site_move_incomplete',
                \__( 'Nothing was acknowledged. Grants issued for the previous address are refused either way; try again to finish removing them.', 'easy-mcp-ai' ),
                500
            );
        }
        $this->site_move_rows = false;
        return $this->ok( array(
            'tokens'   => (int) $result['tokens'],
            'consents' => (int) $result['consents'],
            'clients'  => (int) $result['clients'],
            'siteMove' => $this->site_move_payload(),
        ) );
    }

    public function dismiss_site_move( $request ) {
        if ( ! OAuth_Site_Move::record_current() ) {
            return $this->fail( 'easy_mcp_ai_site_move_not_dismissed', \__( 'The notice was not dismissed: WordPress did not store this site\'s address. A plugin or theme on this site stopped the write.', 'easy-mcp-ai' ), 500 );
        }
        return $this->ok( array( 'dismissed' => true, 'siteMove' => null ) );
    }

    private function site_move_payload() {
        if ( ! OAuth_Site_Move::ensure_recorded() || ! OAuth_Site_Move::moved() ) {
            return null;
        }
        $summary = OAuth_Site_Move::summary( $this->site_move_rows() );
        if ( null === $summary ) {
            return null;
        }
        if ( $summary['tokens'] < 1 ) {
            OAuth_Site_Move::record_current();
            return null;
        }
        return array(
            'from'    => array_values( $summary['sites'] ),
            'to'      => OAuth_Site_Move::site_label( OAuth_Site_Move::current_resource() ),
            'tokens'  => (int) $summary['tokens'],
            'clients' => (int) $summary['clients'],
        );
    }

    private function site_move_rows() {
        if ( false === $this->site_move_rows ) {
            $this->site_move_rows = OAuth_Site_Move::active_rows();
        }
        return $this->site_move_rows;
    }
}
