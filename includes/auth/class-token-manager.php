<?php
namespace Easy_MCP_AI\Auth;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Token_Manager {

    const TOKEN_PREFIX = 'wpmcp_';

    const CREATED_EVENT = '_api_key_created';

    const ERROR_SITE_MISMATCH = 'site_mismatch';

    private $last_validation_error = null;

    const ERROR_UNREADABLE = 'credential_unreadable';

    private $read_failed = false;

    public function create_token( $name, $wp_user_id, $allowed_tools = array( '*' ), $expires_at = null ) {
        global $wpdb;
        $raw_token   = Token_Keys::mint_prefix( self::TOKEN_PREFIX ) . bin2hex( random_bytes( 32 ) );
        $token_hash  = Token_Keys::hash( $raw_token, Token_Keys::current_id() );
        $token_pfx   = substr( $raw_token, 0, 14 );
        $table = esc_sql( $wpdb->prefix . 'easy_mcp_ai_tokens' );
        $site_host_hash = \Easy_MCP_AI\Site_Host::current_hash();
        $expires        = $expires_at ? $this->normalize_expires_at( sanitize_text_field( $expires_at ) ) : null;
        $result = $wpdb->insert( $table, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Direct DB required; table name is plugin-controlled, not user input.
            'name'          => sanitize_text_field( $name ),
            'token_hash'    => $token_hash,
            'token_prefix'  => $token_pfx,
            'allowed_tools' => wp_json_encode( $allowed_tools ),
            'wp_user_id'    => absint( $wp_user_id ),
            'created_by'    => \get_current_user_id() ?: null,
            'site_host_hash' => '' !== $site_host_hash ? $site_host_hash : null,
            'expires_at'    => $expires,
            'is_active'     => 1,
            'created_at'    => current_time( 'mysql', true ),
            'updated_at'    => current_time( 'mysql', true ),
        ), array( '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%d', '%s', '%s' ) );
        if ( false === $result ) {
            return new \WP_Error( 'token_create_failed', __( 'Failed to create token.', 'easy-mcp-ai' ) );
        }
        $token_id = (int) $wpdb->insert_id;
        self::log_creation( $token_id, $name, absint( $wp_user_id ), $allowed_tools, $expires );
        return array( 'id' => $token_id, 'raw_token' => $raw_token, 'prefix' => $token_pfx );
    }

    private static function redact_name( $name ): string {
        $text = \Easy_MCP_AI\Text_Redactor::redact( sanitize_text_field( $name ) );
        return (string) preg_replace( '/' . preg_quote( self::TOKEN_PREFIX, '/' ) . '[A-Za-z0-9_]+/', '[REDACTED]', $text );
    }

    private static function log_creation( int $token_id, $name, int $owner_id, $allowed_tools, ?string $expires_at ): void {
        if ( ! \Easy_MCP_AI\Config::get( 'easy_mcp_ai_audit_log_enabled', true ) ) {
            return;
        }
        global $wpdb;
        $actor = \get_current_user_id();
        $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Direct insert required for audit logging; mirrors Server::log_auth_failure().
            $wpdb->prefix . 'easy_mcp_ai_audit_log',
            array(
                'token_id'      => $token_id,
                'tool_name'     => self::CREATED_EVENT,
                'arguments'     => wp_json_encode(
                    array(
                        'name'          => self::redact_name( $name ),
                        'owner_user_id' => $owner_id,
                        'allowed_tools' => $allowed_tools,
                        'expires_at'    => $expires_at,
                    )
                ),
                'result_status' => 'success',
                'ip_address'    => \Easy_MCP_AI\Client_IP::get(),
                'auth_source'   => 'legacy',
                'wp_user_id'    => $actor > 0 ? $actor : null,
                'created_at'    => current_time( 'mysql', true ),
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
        );
    }

    public function create_self_service_token( $name, $user_id, array $tools, $expires_at, $limit ) {
        $count = $this->count_active_tokens( $user_id );
        if ( null === $count ) {
            return new \WP_Error( 'count_failed', __( 'Could not check the key limit. Please try again.', 'easy-mcp-ai' ) );
        }
        if ( $count >= $limit ) {
            return new \WP_Error( 'limit', __( 'You have reached the active key limit. Revoke a key before creating another.', 'easy-mcp-ai' ) );
        }
        return $this->create_token( $name, $user_id, $tools, $expires_at );
    }

    private function count_active_tokens( $user_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'easy_mcp_ai_tokens';
        $read  = new \Easy_MCP_AI\Database_Read( $wpdb );
        $count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$table}` WHERE wp_user_id = %d AND is_active = 1 AND (expires_at IS NULL OR expires_at >= %s)", $user_id, gmdate( 'Y-m-d H:i:s' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- plugin-owned table; the count must be fresh.
        return ( $read->failed() || null === $count || false === $count ) ? null : (int) $count;
    }

    public function get_user_tokens( $user_id, $page = 1 ) {
        global $wpdb;
        $table = $wpdb->prefix . 'easy_mcp_ai_tokens';
        return $wpdb->get_results( $wpdb->prepare( "SELECT id, name, token_prefix, wp_user_id, last_used_at, expires_at, is_active, site_host_hash FROM `{$table}` WHERE wp_user_id = %d ORDER BY id DESC LIMIT 21 OFFSET %d", $user_id, ( max( 1, (int) $page ) - 1 ) * 20 ), ARRAY_A );
    }

    public static function stash_new_token( array $result ) {
        $user_id  = \get_current_user_id();
        $token_id = (int) $result['id'];
        $sealed   = self::seal_handoff( (string) $result['raw_token'], $user_id, $token_id );
        if ( null === $sealed ) {
            return;
        }
        \update_user_meta( $user_id, self::handoff_key( $token_id ), array(
            'sealed' => $sealed, 'expires' => time() + 60,
        ) );
    }

    public static function new_token_waiting( $token_id ): bool {
        $stored = \get_user_meta( \get_current_user_id(), self::handoff_key( (int) $token_id ), true );
        return is_array( $stored ) && ! empty( $stored['sealed'] ) && isset( $stored['expires'] ) && $stored['expires'] >= time();
    }

    public static function take_new_token( $token_id ) {
        $user_id = \get_current_user_id();
        $key     = self::handoff_key( (int) $token_id );
        $stored  = \get_user_meta( $user_id, $key, true );
        if ( ! $stored || ! \delete_user_meta( $user_id, $key, $stored ) ) { return false; }
        if ( ! is_array( $stored ) || empty( $stored['sealed'] ) || ! isset( $stored['expires'] ) || $stored['expires'] < time() ) {
            return false;
        }
        $raw = self::open_handoff( (string) $stored['sealed'], $user_id, (int) $token_id );
        return null === $raw ? false : $raw;
    }

    private static function handoff_key( int $token_id ): string {
        return '_easy_mcp_ai_new_token_' . \get_current_blog_id() . '_' . $token_id;
    }

    private static function handoff_cipher_key( int $user_id, int $token_id ): string {
        return hash_hmac( 'sha256', 'easy-mcp-ai-key-handoff|' . \get_current_blog_id() . '|' . $user_id . '|' . $token_id, \wp_salt( 'auth' ), true );
    }

    private static function seal_handoff( string $raw, int $user_id, int $token_id ): ?string {
        try {
            $nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
            return base64_encode( $nonce . sodium_crypto_secretbox( $raw, $nonce, self::handoff_cipher_key( $user_id, $token_id ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Ciphertext encoding for storage in user meta.
        } catch ( \Throwable $e ) {
            return null;
        }
    }

    private static function open_handoff( string $sealed, int $user_id, int $token_id ): ?string {
        $bytes = base64_decode( $sealed, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decodes the ciphertext seal_handoff() stored.
        if ( ! is_string( $bytes ) || strlen( $bytes ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
            return null;
        }
        try {
            $raw = sodium_crypto_secretbox_open( substr( $bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), self::handoff_cipher_key( $user_id, $token_id ) );
        } catch ( \Throwable $e ) {
            return null;
        }
        return is_string( $raw ) ? $raw : null;
    }

    public function validate_token( $raw_token ) {
        global $wpdb;
        $this->last_validation_error = null;
        if ( empty( $raw_token ) || 0 !== strpos( $raw_token, self::TOKEN_PREFIX ) ) {
            return false;
        }
        $key_id     = Token_Keys::parse_id( $raw_token, self::TOKEN_PREFIX );
        $token_hash = Token_Keys::hash( $raw_token, $key_id );
        if ( null === $token_hash ) {
            return false;
        }
        $cache_key  = self::cache_key( $token_hash );
        $cached     = wp_cache_get( $cache_key, 'easy_mcp_ai' );
        if ( false !== $cached ) {
            if ( self::key_is_live( $cached, time() ) ) {
                return $this->refuse_unless_bound_here( $cached );
            }
            return false;
        }
        $table = esc_sql( $wpdb->prefix . 'easy_mcp_ai_tokens' );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cached above; table name is plugin-controlled, not user input.
        $read  = new \Easy_MCP_AI\Database_Read( $wpdb );
        $token = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table}` WHERE token_hash = %s AND is_active = 1", $token_hash ), ARRAY_A );
        if ( $read->failed() ) {
            $this->last_validation_error = new \WP_Error( self::ERROR_UNREADABLE, __( 'The database did not answer the key lookup.', 'easy-mcp-ai' ) );
            return false;
        }
        if ( ! $token ) {
            return false;
        }
        if ( ! self::key_is_live( $token, time() ) ) {
            return false;
        }
        \wp_cache_set( $cache_key, $token, 'easy_mcp_ai', 60 );
        \wp_cache_set( 'token_id_' . $token['id'], $token, 'easy_mcp_ai', 60 );
        return $this->refuse_unless_bound_here( $token );
    }

    public static function key_is_live( array $row, int $now ): bool {
        return empty( $row['expires_at'] ) || ! ( strtotime( $row['expires_at'] . ' UTC' ) < $now );
    }

    public static function issuing_channels( array $row ): array {
        if ( ! empty( $row['created_by'] ) && (int) $row['created_by'] === (int) $row['wp_user_id'] ) {
            return array( Connect_Policy::CHANNEL_SELF_KEY, Connect_Policy::CHANNEL_ADMIN_KEY );
        }
        return array( Connect_Policy::CHANNEL_ADMIN_KEY );
    }

    public static function key_id_of( array $row ): string {
        $prefix = isset( $row['token_prefix'] ) ? (string) $row['token_prefix'] : '';
        if ( 1 !== preg_match( '/^' . preg_quote( self::TOKEN_PREFIX, '/' ) . '(' . Token_Keys::ID_FRAGMENT . ')_/', $prefix, $m ) ) {
            return '';
        }
        return $m[1];
    }

    public static function key_is_held( array $row ): bool {
        $key_id = self::key_id_of( $row );
        return '' === $key_id || Token_Keys::has_key( $key_id );
    }

    public function get_last_validation_error() {
        return $this->last_validation_error;
    }

    private function refuse_unless_bound_here( array $token ) {
        if ( ! self::is_bound_elsewhere( $token ) ) {
            return $token;
        }
        $this->last_validation_error = new \WP_Error(
            self::ERROR_SITE_MISMATCH,
            __( 'This API key was issued on another site.', 'easy-mcp-ai' ),
            array(
                'token_id'   => isset( $token['id'] ) ? (int) $token['id'] : 0,
                'wp_user_id' => isset( $token['wp_user_id'] ) ? (int) $token['wp_user_id'] : 0,
            )
        );
        return false;
    }

    public static function is_bound_elsewhere( array $token ) {
        return array_key_exists( 'site_host_hash', $token ) && ! \Easy_MCP_AI\Site_Host::matches_hash( $token['site_host_hash'] );
    }

    public function rebind_token( $token_id ) {
        $host = \Easy_MCP_AI\Site_Host::current();
        if ( '' === $host ) {
            return new \WP_Error( 'no_site_host', __( 'This site\'s host could not be determined, so the key was not re-bound.', 'easy-mcp-ai' ) );
        }
        return $this->update_token( $token_id, array( 'site_host' => $host ) );
    }

    public function update_last_used( $token_id ) {
        global $wpdb;
        $table = esc_sql( $wpdb->prefix . 'easy_mcp_ai_tokens' );
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct DB required; table name is plugin-controlled, not user input.
        $wpdb->query( $wpdb->prepare(
            "UPDATE `{$table}` SET last_used_at = UTC_TIMESTAMP() WHERE id = %d AND (last_used_at IS NULL OR last_used_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE))",
            absint( $token_id )
        ) );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    }

    public function get_token_by_id( $token_id ) {
        $this->read_failed = false;
        $cache_key         = 'token_id_' . absint( $token_id );
        $cached            = wp_cache_get( $cache_key, 'easy_mcp_ai' );
        if ( false !== $cached ) {
            return $cached;
        }
        return $this->read_token_by_id( $token_id );
    }

    public function read_failed(): bool {
        return $this->read_failed;
    }

    public function read_token_by_id( $token_id ) {
        global $wpdb;
        $table = esc_sql( $wpdb->prefix . 'easy_mcp_ai_tokens' );
        $read  = new \Easy_MCP_AI\Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cached below; table name is plugin-controlled, not user input.
        $token             = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table}` WHERE id = %d", absint( $token_id ) ), ARRAY_A );
        $this->read_failed = $read->failed();
        if ( $this->read_failed ) {
            return null;
        }
        if ( null !== $token ) {
            \wp_cache_set( 'token_id_' . absint( $token_id ), $token, 'easy_mcp_ai', 60 );
        }
        return $token;
    }

    public static function cache_key( $token_hash ) {
        $site = \Easy_MCP_AI\Site_Host::current_hash();
        return 'token_' . $token_hash . ( '' !== $site ? '_' . substr( $site, 0, 16 ) : '' );
    }

    private function invalidate_token_cache( $token_id ) {
        global $wpdb;
        $table = esc_sql( $wpdb->prefix . 'easy_mcp_ai_tokens' );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- lightweight lookup for cache invalidation only; table name is plugin-controlled.
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT token_hash FROM `{$table}` WHERE id = %d", absint( $token_id ) ), ARRAY_A );
        if ( $row ) {
            \wp_cache_delete( self::cache_key( $row['token_hash'] ), 'easy_mcp_ai' );
        }
        \wp_cache_delete( 'token_id_' . \absint( $token_id ), 'easy_mcp_ai' );
    }

    public function count_tokens() {
        global $wpdb;
        $table = esc_sql( $wpdb->prefix . 'easy_mcp_ai_tokens' );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct DB required; table name is plugin-controlled, not user input.
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}` WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())" );
    }

    public function get_all_tokens( $limit = 200, $offset = 0 ) {
        global $wpdb;
        $table = esc_sql( $wpdb->prefix . 'easy_mcp_ai_tokens' );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct DB required; table name is plugin-controlled, not user input.
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table}` ORDER BY created_at DESC LIMIT %d OFFSET %d", absint( $limit ), absint( $offset ) ), ARRAY_A );
    }

    public function update_token( $token_id, $data ) {
        $this->invalidate_token_cache( $token_id );
        global $wpdb;
        $update  = array( 'updated_at' => current_time( 'mysql', true ) );
        $formats = array( '%s' );
        if ( isset( $data['name'] ) ) { $update['name'] = sanitize_text_field( $data['name'] ); $formats[] = '%s'; }
        if ( isset( $data['allowed_tools'] ) ) { $update['allowed_tools'] = wp_json_encode( $data['allowed_tools'] ); $formats[] = '%s'; }
        if ( isset( $data['wp_user_id'] ) ) { $update['wp_user_id'] = absint( $data['wp_user_id'] ); $formats[] = '%d'; }
        if ( isset( $data['is_active'] ) ) { $update['is_active'] = absint( $data['is_active'] ); $formats[] = '%d'; }
        if ( isset( $data['unattended'] ) ) { $update['unattended'] = $data['unattended'] ? 1 : 0; $formats[] = '%d'; }
        if ( array_key_exists( 'expires_at', $data ) ) { $update['expires_at'] = $data['expires_at'] ? $this->normalize_expires_at( sanitize_text_field( $data['expires_at'] ) ) : null; $formats[] = '%s'; }
        if ( array_key_exists( 'site_host', $data ) ) { $host_hash = \Easy_MCP_AI\Site_Host::hash( (string) $data['site_host'] ); $update['site_host_hash'] = '' !== $host_hash ? $host_hash : null; $formats[] = '%s'; }
        return $wpdb->update( $wpdb->prefix . 'easy_mcp_ai_tokens', $update, array( 'id' => absint( $token_id ) ), $formats, array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct DB required; table name is plugin-controlled, not user input.
    }

    public function delete_token( $token_id ) {
        $this->invalidate_token_cache( $token_id );
        global $wpdb;
        return $wpdb->delete( $wpdb->prefix . 'easy_mcp_ai_tokens', array( 'id' => absint( $token_id ) ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct DB required; table name is plugin-controlled, not user input.
    }

    public function revoke_token( $token_id, $owner_id = null ) {
        if ( null !== $owner_id ) {
            global $wpdb;
            $this->invalidate_token_cache( $token_id );
            return $wpdb->update( $wpdb->prefix . 'easy_mcp_ai_tokens',
                array( 'is_active' => 0, 'updated_at' => current_time( 'mysql', true ) ),
                array( 'id' => absint( $token_id ), 'wp_user_id' => absint( $owner_id ) ),
                array( '%d', '%s' ), array( '%d', '%d' ) );
        }
        return $this->update_token( $token_id, array( 'is_active' => 0 ) );
    }

    public function get_allowed_tools( $token_id ) {
        $token = $this->get_token_by_id( $token_id );
        if ( ! $token ) { return array(); }
        $tools = json_decode( $token['allowed_tools'], true );
        return is_array( $tools ) ? $tools : array();
    }

    private function normalize_expires_at( $value ) {
        if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
            return $value . ' 23:59:59';
        }
        return $value;
    }
}
