<?php
namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\Auth\Token_Manager;
use Easy_MCP_AI\Auth\Token_Auth;
use Easy_MCP_AI\OAuth\OAuth_Token_Validator;
use Easy_MCP_AI\OAuth\OAuth_Token_Manager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Transport {
    const NAMESPACE_V1     = 'easy-mcp-ai/v1';
    const ROUTE            = '/mcp';
    const ROUTE_WITH_KEY   = '/mcp/(?P<api_key>wpmcp_(?:[a-f0-9]{6}_)?[a-f0-9]{64})';
    const MAX_BATCH_SIZE   = 20;

    private $server;
    private $token_manager;
    private $oauth_scope = null;
    private $oauth_chain_id = null;
    private $session_owner_unreadable = false;
    private $last_scope_challenge = null;
    private $in_batch = false;

    private const DISABLED_TOOLS_TOOL = 'wp_list_disabled_tools';

    private const TOOL_LIST_CHANGED = array( 'jsonrpc' => '2.0', 'method' => 'notifications/tools/list_changed' );

    public function __construct( Server $server, Token_Manager $token_manager ) {
        $this->server        = $server;
        $this->token_manager = $token_manager;
    }

    public function header_probe_permitted( $request ) {
        if ( ! class_exists( '\Easy_MCP_AI\Diagnostics\Check_Header_Probe' ) ) {
            return false;
        }

        return \Easy_MCP_AI\Diagnostics\Check_Header_Probe::authorize_probe( (string) $request->get_param( 'probe' ) );
    }

    public function handle_header_probe( $request ) {
        $headers = function_exists( 'getallheaders' ) ? (array) getallheaders() : null;

        return \rest_ensure_response(
            \Easy_MCP_AI\Diagnostics\Check_Header_Probe::probe_response(
                $_SERVER, // phpcs:ignore WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___SERVER -- Presence check only; no value is read or returned.
                $headers,
                (string) $request->get_param( 'probe' ),
                class_exists( '\Easy_MCP_AI\MCP\Rest_Auth_Override' ) ? Rest_Auth_Override::observed() : null
            )
        );
    }

    private function route_handlers(): array {
        return array(
            'POST'    => array( $this, 'handle_post' ),
            'GET'     => array( $this, 'handle_get' ),
            'DELETE'  => array( $this, 'handle_delete' ),
            'OPTIONS' => array( $this, 'handle_options' ),
        );
    }

    public function register_routes() {
        $handlers = array();
        foreach ( $this->route_handlers() as $method => $callback ) {
            $handlers[] = array( 'methods' => $method, 'callback' => $callback, 'permission_callback' => '__return_true' );
        }
        \register_rest_route( self::NAMESPACE_V1, self::ROUTE, $handlers );

        \register_rest_route(
            self::NAMESPACE_V1,
            '/header-probe',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'handle_header_probe' ),
                'permission_callback' => array( $this, 'header_probe_permitted' ),
            )
        );
        \register_rest_route( self::NAMESPACE_V1, self::ROUTE_WITH_KEY, $handlers );

        \add_filter( 'rest_allowed_cors_headers', array( $this, 'filter_cors_allowed_headers' ), 10, 2 );

        \add_filter( 'rest_pre_serve_request', array( $this, 'serve_event_stream' ), 10, 4 );
        \add_filter( 'rest_pre_serve_request', array( $this, 'send_rest_content_type' ), 10, 4 );
        \add_filter( 'rest_pre_serve_request', array( $this, 'send_empty_reply_length' ), PHP_INT_MAX, 4 );
        \add_filter( 'rest_pre_serve_request', array( $this, 'serve_tool_list' ), PHP_INT_MAX, 3 );
        \add_filter( 'rest_request_after_callbacks', array( $this, 'answer_invalid_json' ), PHP_INT_MAX, 3 );
    }

    public function answer_invalid_json( $response, $handler, $request = null ) {
        if ( ! \is_wp_error( $response ) || array( 'rest_invalid_json' ) !== $response->get_error_codes() ) {
            return $response;
        }
        if ( ! is_array( $handler ) || array( $this, 'handle_post' ) !== ( $handler['callback'] ?? null ) ) {
            return $response;
        }
        $json_error = (array) $response->get_error_data( 'rest_invalid_json' );
        $body       = self::refusal_body(
            null,
            Error_Codes::PARSE_ERROR,
            Error_Codes::get_message( Error_Codes::PARSE_ERROR ),
            'parse_error',
            array_intersect_key( $json_error, array_flip( array( 'json_error_code', 'json_error_message' ) ) )
        );
        if ( $request instanceof \WP_REST_Request && self::names_modern_version( $request ) ) {
            unset( $body['id'] );
        }
        return new \WP_REST_Response( $body, 400 );
    }

    private static function names_modern_version( \WP_REST_Request $request ): bool {
        $version = $request->get_header( 'mcp-protocol-version' );
        return $version && ! in_array( $version, Server::LEGACY_PROTOCOL_VERSIONS, true );
    }

    public function filter_cors_allowed_headers( $headers, $request = null ) {
        if ( ! is_array( $headers ) ) {
            return $headers;
        }

        if ( $request instanceof \WP_REST_Request ) {
            $is_ours = ( 0 === strpos( (string) $request->get_route(), '/' . self::NAMESPACE_V1 . '/' ) );
        } else {
            $is_ours = self::request_uri_targets_our_namespace();
        }

        if ( ! $is_ours ) {
            return $headers;
        }

        foreach ( array( 'Mcp-Session-Id', 'Last-Event-ID', 'MCP-Protocol-Version', 'Mcp-Method', 'Mcp-Name' ) as $header ) {
            if ( ! in_array( strtolower( $header ), array_map( 'strtolower', $headers ), true ) ) {
                $headers[] = $header;
            }
        }
        return $headers;
    }

    private static function request_uri_targets_our_namespace() {
        if ( empty( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
            return false;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read-only substring match; nothing is stored or output.
        $uri    = (string) $_SERVER['REQUEST_URI'];
        $needle = '/' . self::NAMESPACE_V1 . '/';

        if ( false !== strpos( $uri, $needle ) ) {
            return true;
        }

        if ( false !== strpos( $uri, 'rest_route=' ) ) {
            return false !== strpos( rawurldecode( $uri ), $needle );
        }

        return false;
    }

    private function refuse_url_key( \WP_REST_Request $request ): ?\WP_REST_Response {
        $api_keys = self::url_key_values( $request );
        if ( ! $api_keys ) {
            return null;
        }
        if ( true !== \Easy_MCP_AI\Config::get( 'api_key_header_only' ) ) {
            return null;
        }
        $ip       = (string) \Easy_MCP_AI\Client_IP::get();
        $identity = array();
        if ( ! self::failed_auth_locked( $ip ) ) {
            $missed     = false;
            $unanswered = false;
            foreach ( array_unique( array_filter( $api_keys, 'is_string' ) ) as $api_key ) {
                $found = $this->url_key_identity( $api_key );
                if ( $found ) {
                    $identity = $found;
                    break;
                }
                $missed     = $missed || array() === $found;
                $unanswered = $unanswered || false === $found;
            }
            if ( ! $identity && $missed && ! $unanswered ) {
                self::count_failed_auth( $ip );
            }
        }
        if ( $identity && $this->refusal_log_budget_allows( 'easy_mcp_ai_urlkeyreflog_', 'legacy_' . (int) $identity['token_id'] ) ) {
            $this->server->log_auth_failure( $ip, self::ERROR_URL_KEY, $identity );
        }
        return $this->make_unauthorized_response( null, 401, 'invalid_request', self::URL_KEY_DESCRIPTION );
    }

    private static function url_key_values( \WP_REST_Request $request ): array {
        $first   = $request->get_param( 'api_key' );
        $values  = empty( $first ) ? array() : array( $first );
        $sources = array( $request->get_json_params(), $request->get_body_params(), $request->get_query_params(), $request->get_url_params() );
        foreach ( $sources as $source ) {
            if ( is_array( $source ) && ! empty( $source['api_key'] ) ) {
                $values[] = $source['api_key'];
            }
        }
        return $values;
    }

    private function url_key_identity( $api_key ) {
        if ( ! \Easy_MCP_AI\Auth_Header::is_api_key( $api_key ) ) {
            return null;
        }
        $row = $this->token_manager->validate_token( $api_key );
        if ( is_array( $row ) ) {
            return array(
                'auth_source' => 'legacy',
                'token_id'    => (int) $row['id'],
                'wp_user_id'  => (int) $row['wp_user_id'],
            );
        }
        $reason = $this->token_manager->get_last_validation_error();
        if ( $this->is_unreadable( $reason ) ) {
            return false;
        }
        return $this->is_site_mismatch( $reason ) ? $this->site_mismatch_identity( $reason ) : array();
    }

    private function inject_url_token( \WP_REST_Request $request ) {
        $api_key = $request->get_param( 'api_key' );
        if ( $api_key && ! $request->get_header( 'authorization' ) ) {
            $request->set_header( 'Authorization', 'Bearer ' . $api_key );
        }
    }

    private function inject_basic_api_key( \WP_REST_Request $request ) {
        $header = $request->get_header( 'authorization' );
        if ( $header ) {
            if ( 0 !== strncasecmp( $header, 'Basic ', 6 ) ) {
                return;
            }
            $key = \Easy_MCP_AI\Auth_Header::api_key_from_basic( $header );
            if ( null !== $key ) {
                $request->set_header( 'Authorization', 'Bearer ' . $key );
            }
            return;
        }
        if ( isset( $_SERVER['PHP_AUTH_USER'] ) || isset( $_SERVER['PHP_AUTH_PW'] ) ) {
            $key = \Easy_MCP_AI\Auth_Header::api_key_from_pair(
                isset( $_SERVER['PHP_AUTH_USER'] ) ? (string) $_SERVER['PHP_AUTH_USER'] : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
                isset( $_SERVER['PHP_AUTH_PW'] ) ? (string) $_SERVER['PHP_AUTH_PW'] : '' // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            );
            if ( null !== $key ) {
                $request->set_header( 'Authorization', 'Bearer ' . $key );
            }
        }
    }

    private static function mark_mcp_request(): void {
        if ( ! defined( 'EASY_MCP_AI_MCP_REQUEST' ) ) {
            define( 'EASY_MCP_AI_MCP_REQUEST', true );
        }
    }

    public function handle_post( \WP_REST_Request $request ) {
        self::mark_mcp_request();
        $this->server->set_request_client_caps( null );
        $this->oauth_scope          = null;
        $this->oauth_chain_id       = null;
        $this->last_scope_challenge = null;
        $ip_refusal = $this->refuse_if_ip_forbidden();
        if ( $ip_refusal ) {
            return $ip_refusal;
        }
        $url_key_refusal = $this->refuse_url_key( $request );
        if ( $url_key_refusal ) {
            return $url_key_refusal;
        }
        $this->inject_url_token( $request );
        $this->inject_basic_api_key( $request );

        $origin_error = $this->validate_origin( $request, (bool) $request->get_header( 'authorization' ) );
        if ( $origin_error ) {
            return $origin_error;
        }

        if ( ! $request->get_header( 'authorization' ) ) {
            \Easy_MCP_AI\Usage\Connect_Counters::request_without_credentials();
            return $this->make_unauthorized_response( null );
        }

        $content_type = $request->get_content_type();
        if ( ! $content_type || 'application/json' !== $content_type['value'] ) {
            return new \WP_REST_Response( JSON_RPC::error_response( null, Error_Codes::INVALID_REQUEST, 'Content-Type must be application/json' ), 415 );
        }

        $accept = $request->get_header( 'accept' );
        if ( $accept && false === strpos( $accept, 'application/json' ) && false === strpos( $accept, '*/*' ) && false === strpos( $accept, 'text/event-stream' ) ) {
            return self::refusal( 406, null, Error_Codes::INVALID_REQUEST, self::NOT_ACCEPTABLE_MESSAGE, 'not_acceptable' );
        }

        $parsed = JSON_RPC::parse_request( $request->get_body() );
        if ( \is_wp_error( $parsed ) ) {
            $error_code = is_int( $parsed->get_error_data() ) ? $parsed->get_error_data() : Error_Codes::PARSE_ERROR;
            if ( self::names_modern_version( $request ) ) {
                json_decode( $request->get_body() );
                if ( Error_Codes::PARSE_ERROR === $error_code && JSON_ERROR_NONE === json_last_error() ) {
                    return $this->modern_error( null, Error_Codes::INVALID_REQUEST, 'Expected a JSON-RPC request object' );
                }
                return $this->modern_error( null, $error_code, $parsed->get_error_message() );
            }
            return new \WP_REST_Response( JSON_RPC::error_response( null, $error_code, $parsed->get_error_message() ), 400 );
        }

        $ip = class_exists( '\\Easy_MCP_AI\\Client_IP' )
            ? (string) \Easy_MCP_AI\Client_IP::get()
            : trim( explode( ',', isset( $_SERVER['REMOTE_ADDR'] ) ? \sanitize_text_field( \wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' )[0] );
        if ( self::failed_auth_locked( $ip ) ) {
            return self::failed_auth_refusal( self::parsed_id( $parsed ) );
        }

        $token_id = $wp_user_id = $allowed_tools = null;
        $oauth_client_id = null;
        $result   = null;
        $is_oauth = false;
        $auth_source_for_request = null;
        if ( $this->is_oauth_available() ) {
            $oauth_tm       = new OAuth_Token_Manager();
            $oauth_validator = new OAuth_Token_Validator( $oauth_tm );
            $result = $oauth_validator->authenticate( $request );
            if ( ! \is_wp_error( $result ) ) {
                $is_oauth      = true;
                $token_id      = $result['token_id'];
                $wp_user_id    = $result['wp_user_id'];
                $allowed_tools = isset( $result['allowed_tools'] ) ? $result['allowed_tools'] : null;
                $oauth_client_id = isset( $result['client_id'] ) ? $result['client_id'] : null;
                $this->oauth_scope = isset( $result['scope'] ) ? (string) $result['scope'] : null;
                $this->oauth_chain_id = isset( $result['chain_id'] ) ? (int) $result['chain_id'] : null;
                $auth_source_for_request = 'oauth';
                if ( isset( $result['role_limit'] ) && is_array( $result['role_limit'] ) ) {
                    \Easy_MCP_AI\Auth\Role_Ceiling::apply( (int) $wp_user_id, $result['role_limit'] );
                }
            }
        }
        $oauth_verdict = $result;
        if ( null === $token_id ) {
            $auth   = new Token_Auth( $this->token_manager );
            $result = $auth->authenticate( $request );
            if ( ! \is_wp_error( $result ) ) {
                $token_id   = $result['token_id'];
                $wp_user_id = $result['wp_user_id'];
                $auth_source_for_request = 'legacy';
            }
        }

        if ( null === $token_id && ! $request->get_header( 'authorization' ) ) {
            return $this->make_unauthorized_response( null );
        }

        if ( \is_wp_error( $result ) && $request->get_header( 'authorization' ) ) {
            if ( $this->is_site_mismatch( $result ) ) {
                $this->server->log_auth_failure( $ip, Token_Manager::ERROR_SITE_MISMATCH, $this->site_mismatch_identity( $result ) );
                return $this->make_unauthorized_response( null, 401, 'invalid_token', self::SITE_MISMATCH_DESCRIPTION );
            }
            if ( $this->is_unreadable( $result ) || $this->is_unreadable( $oauth_verdict ) ) {
                return self::refusal( 503, self::parsed_id( $parsed ), Error_Codes::INTERNAL_ERROR, self::CREDENTIAL_UNREADABLE_MESSAGE, Token_Manager::ERROR_UNREADABLE );
            }
            if ( $this->is_invalid_audience( $oauth_verdict ) ) {
                $this->server->log_auth_failure( $ip, OAuth_Token_Validator::ERROR_INVALID_AUDIENCE, $this->invalid_audience_identity( $oauth_verdict ) );
                return $this->make_unauthorized_response( null, 401, 'invalid_token' );
            }
            if ( self::count_failed_auth( $ip ) ) {
                return self::failed_auth_refusal( self::parsed_id( $parsed ) );
            }
            $this->server->log_auth_failure( $ip, $result->get_error_message() );
        }

        if ( null === $token_id ) {
            return $this->make_unauthorized_response( null, 401, 'invalid_token' );
        }

        $wire = json_decode( $request->get_body() );
        $header_version = $request->get_header( 'mcp-protocol-version' );
        $body_version = isset( $wire->params->_meta->{'io.modelcontextprotocol/protocolVersion'} )
            ? $wire->params->_meta->{'io.modelcontextprotocol/protocolVersion'} : null;
        $modern = ( $header_version && ! in_array( $header_version, Server::LEGACY_PROTOCOL_VERSIONS, true ) )
            || ( null !== $body_version && ! in_array( $body_version, Server::LEGACY_PROTOCOL_VERSIONS, true ) )
            || ( isset( $parsed['method'] ) && 'server/discover' === $parsed['method'] && ! $header_version );
        if ( $modern ) {
            return $this->process_modern_message( $wire, $request, $token_id, $wp_user_id, $allowed_tools, $auth_source_for_request, $oauth_client_id );
        }

        $is_initialize = isset( $parsed['method'] ) && 'initialize' === $parsed['method'];
        if ( ! $is_initialize ) {
            $header_error = $this->validate_protocol_version_header( $request, self::parsed_id( $parsed ) );
            if ( $header_error ) {
                return $header_error;
            }
        }

        if ( isset( $parsed[0] ) && ( is_array( $parsed[0] ) || is_wp_error( $parsed[0] ) ) ) {
            $session_version = $this->get_session_protocol_version( $request );
            if ( ! $session_version ) {
                $session_version = $header_version ?: '2025-03-26';
            }
            if ( $session_version && version_compare( $session_version, '2025-06-18', '>=' ) ) {
                return new \WP_REST_Response(
                    JSON_RPC::error_response( null, Error_Codes::INVALID_REQUEST, 'JSON-RPC batching was removed in MCP protocol 2025-06-18' ),
                    400
                );
            }
            return $this->handle_batch( $parsed, $token_id, $wp_user_id, $request, $allowed_tools, $auth_source_for_request, $oauth_client_id );
        }
        return $this->process_single_message( $parsed, $token_id, $wp_user_id, $request, null, $allowed_tools, $auth_source_for_request, $oauth_client_id );
    }

    private function stream_listing( $request, $message ): bool {
        return 'tools/list' === ( $message['method'] ?? '' ) && $this->server instanceof Server && $this->writes_own_body( $request );
    }

    private function writes_own_body( $request ): bool {
        if ( ! $request || $this->in_batch || ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
            return false;
        }
        foreach ( array( '_fields', '_embed', '_envelope', '_jsonp', '_pretty' ) as $key ) {
            if ( $request->has_param( $key ) ) {
                return false;
            }
        }
        return ! \has_filter( 'rest_pre_echo_response' ) && ! \has_filter( 'rest_json_encode_options' );
    }

    public function serve_tool_list( $served, $result, $request = null ) {
        if ( $served || ! $result instanceof \WP_REST_Response || ! $request instanceof \WP_REST_Request
            || 200 !== $result->get_status() || array( $this, 'handle_post' ) !== ( $request->get_attributes()['callback'] ?? null ) ) {
            return $served;
        }
        $body  = $result->get_data();
        $tools = is_array( $body ) && is_array( $body['result'] ?? null ) ? ( $body['result']['tools'] ?? null ) : null;
        if ( ! $tools instanceof Tool_List_Stream || $result->get_links() || \has_filter( 'rest_json_encode_options' ) ) {
            return false;
        }

        $guard = array( Output_Guard::class, 'before_echo' );
        $armed = \remove_filter( 'rest_pre_echo_response', $guard, PHP_INT_MAX );
        if ( ! \has_filter( 'rest_pre_echo_response' ) && $tools->serve( $body ) ) {
            return true;
        }
        if ( $armed ) {
            \add_filter( 'rest_pre_echo_response', $guard, PHP_INT_MAX );
        }
        return false;
    }

    private function call_handle_message_with_identity( $message, $token_id, $allowed_tools, $auth_source, $wp_user_id, $oauth_client_id, $omit_allowed_tools = false, $request = null ) {
        $this->server->set_request_identity( $auth_source, $wp_user_id, $oauth_client_id, 'oauth' === $auth_source ? $this->oauth_scope : null, 'oauth' === $auth_source ? $this->oauth_chain_id : null );
        \Easy_MCP_AI\Usage\Connect_Counters::request_accepted( $auth_source, $oauth_client_id, (int) $wp_user_id );
        try {
            if ( $this->stream_listing( $request, $message ) ) {
                return $this->server->handle_http_list( $message, $token_id, $allowed_tools, false );
            }
            return $omit_allowed_tools
                ? $this->server->handle_message( $message, $token_id )
                : $this->server->handle_message( $message, $token_id, $allowed_tools );
        } finally {
            $this->last_scope_challenge = $this->server->take_scope_challenge();
            $this->server->clear_request_identity();
        }
    }

    private function scope_challenge_response( $body, $wp_user_id = 0, $client_id = null ) {
        $scope                      = $this->last_scope_challenge;
        $this->last_scope_challenge = null;
        if ( $this->in_batch || null === $scope || '' === $scope ) {
            return null;
        }
        $granted = preg_split( '/\s+/', trim( (string) $this->oauth_scope ), -1, PREG_SPLIT_NO_EMPTY );
        $added   = array_diff( preg_split( '/\s+/', trim( $scope ), -1, PREG_SPLIT_NO_EMPTY ), $granted );
        \Easy_MCP_AI\OAuth\Step_Up::record( (int) $wp_user_id, (string) $client_id, $added );
        $response = new \WP_REST_Response( $body, 403 );
        $response->header( 'Cache-Control', 'no-store, private' );
        $response->header(
            'WWW-Authenticate',
            'Bearer error="insufficient_scope", scope="' . $scope . '", resource_metadata="' . self::resource_metadata_url() . '", error_description="This tool needs an additional scope; ask the user to authorize it"'
        );
        $this->add_cors_headers( $response );
        return $response;
    }

    private function modern_error( $id, $code, $message, $status = 400, $data = null ) {
        $body = JSON_RPC::error_response( $id, $code, $message, $data );
        if ( null === $id ) {
            unset( $body['id'] );
        }
        $response = new \WP_REST_Response( $body, $status );
        $response->header( 'Cache-Control', 'no-store, private' );
        $this->add_cors_headers( $response );
        return $response;
    }

    private function process_modern_message( $wire, $request, $token_id, $wp_user_id, $allowed_tools, $auth_source, $client_id ) {
        $id = isset( $wire->id ) && ( is_string( $wire->id ) || is_int( $wire->id ) || ( is_float( $wire->id ) && is_finite( $wire->id ) ) ) ? $wire->id : null;
        if ( ! ( $wire instanceof \stdClass ) || null === $id || ! isset( $wire->method ) || ! is_string( $wire->method ) ) {
            return $this->modern_error( null, Error_Codes::INVALID_REQUEST, 'Expected a single JSON-RPC request with a string or number id' );
        }
        $params = isset( $wire->params ) ? $wire->params : null;
        $meta = $params instanceof \stdClass && isset( $params->_meta ) ? $params->_meta : null;
        $version = $meta instanceof \stdClass && isset( $meta->{'io.modelcontextprotocol/protocolVersion'} )
            ? $meta->{'io.modelcontextprotocol/protocolVersion'} : null;
        $header_version = $request->get_header( 'mcp-protocol-version' );
        if ( $header_version && ! in_array( $header_version, Server::SUPPORTED_PROTOCOL_VERSIONS, true ) ) {
            return $this->modern_error( $id, Error_Codes::UNSUPPORTED_PROTOCOL_VERSION, 'Unsupported protocol version', 400, array(
                'supported' => Server::SUPPORTED_PROTOCOL_VERSIONS, 'requested' => $header_version,
            ) );
        }
        if ( ! $header_version ) {
            return $this->modern_error( $id, Error_Codes::HEADER_MISMATCH, 'MCP-Protocol-Version header is required' );
        }
        if ( ! is_string( $version ) || '' === $version ) {
            return $this->modern_error( $id, Error_Codes::INVALID_PARAMS, 'Request metadata must include io.modelcontextprotocol/protocolVersion' );
        }
        if ( $version !== $header_version ) {
            return $this->modern_error( $id, Error_Codes::HEADER_MISMATCH, 'MCP-Protocol-Version must match request metadata' );
        }
        if ( Server::PROTOCOL_VERSION !== $version ) {
            return $this->modern_error( $id, Error_Codes::UNSUPPORTED_PROTOCOL_VERSION, 'Unsupported protocol version', 400, array(
                'supported' => Server::SUPPORTED_PROTOCOL_VERSIONS, 'requested' => $version,
            ) );
        }
        $method = $request->get_header( 'mcp-method' );
        if ( ! $method || ! preg_match( '/^[\x21-\x7e]+$/D', $method ) || $method !== $wire->method ) {
            return $this->modern_error( $id, Error_Codes::HEADER_MISMATCH, 'Mcp-Method must match the request method' );
        }
        $name_fields = array( 'tools/call' => 'name', 'prompts/get' => 'name', 'resources/read' => 'uri' );
        if ( isset( $name_fields[ $method ] ) ) {
            $field = $name_fields[ $method ];
            $name = $request->get_header( 'mcp-name' );
            if ( ! is_string( $name ) || '' === $name || ! preg_match( '/^[\x20-\x7e\x09]+$/D', $name ) || trim( $name ) !== $name ) {
                return $this->modern_error( $id, Error_Codes::HEADER_MISMATCH, 'Missing or malformed Mcp-Name' );
            }
            if ( 0 === strpos( $name, '=?base64?' ) && '?=' === substr( $name, -2 ) ) {
                $encoded = substr( $name, 9, -2 );
                $name = base64_decode( $encoded, true );
                if ( false === $name || base64_encode( $name ) !== $encoded || ! preg_match( '//u', $name ) ) {
                    return $this->modern_error( $id, Error_Codes::HEADER_MISMATCH, 'Malformed Base64 Mcp-Name' );
                }
            }
            if ( ! isset( $params->$field ) || ! is_string( $params->$field ) || $name !== $params->$field ) {
                return $this->modern_error( $id, Error_Codes::HEADER_MISMATCH, 'Mcp-Name must match the request name or URI' );
            }
        }
        $capabilities = isset( $meta->{'io.modelcontextprotocol/clientCapabilities'} ) ? $meta->{'io.modelcontextprotocol/clientCapabilities'} : null;
        if ( ! ( $capabilities instanceof \stdClass ) ) {
            return $this->modern_error( $id, Error_Codes::INVALID_PARAMS, 'clientCapabilities must be a JSON object' );
        }
        if ( property_exists( $meta, 'io.modelcontextprotocol/clientInfo' ) ) {
            $info = $meta->{'io.modelcontextprotocol/clientInfo'};
            if ( ! ( $info instanceof \stdClass ) || ! isset( $info->name, $info->version ) || ! is_string( $info->name ) || ! is_string( $info->version ) ) {
                return $this->modern_error( $id, Error_Codes::INVALID_PARAMS, 'clientInfo must include string name and version fields' );
            }
        }
        if ( 'tools/call' === $method && property_exists( $params, 'arguments' ) && ! ( $params->arguments instanceof \stdClass ) ) {
            return $this->modern_error( $id, Error_Codes::INVALID_PARAMS, 'Tool arguments must be a JSON object' );
        }
        if ( ! $this->set_current_user( $wp_user_id ) ) {
            return $this->make_unauthorized_response( null, 401, 'invalid_token' );
        }
        $this->token_manager->update_last_used( $token_id );
        $message = json_decode( $request->get_body(), true );
        $this->server->set_request_identity( $auth_source, $wp_user_id, $client_id, 'oauth' === $auth_source ? $this->oauth_scope : null, 'oauth' === $auth_source ? $this->oauth_chain_id : null );
        \Easy_MCP_AI\Usage\Connect_Counters::request_accepted( $auth_source, $client_id, (int) $wp_user_id );
        \Easy_MCP_AI\Usage\Connect_Counters::note_app( $auth_source, $token_id, $client_id, isset( $meta->{'io.modelcontextprotocol/clientInfo'}->name ) ? $meta->{'io.modelcontextprotocol/clientInfo'}->name : null, $request->get_header( 'user_agent' ) );
        $site = $this->tool_list_state( $request, $message );
        try {
            $body = $this->stream_listing( $request, $message )
                ? $this->server->handle_http_list( $message, $token_id, $allowed_tools, true )
                : $this->server->handle_modern_message( $message, $token_id, $allowed_tools );
        } finally {
            $this->last_scope_challenge = $this->server->take_scope_challenge();
            $this->server->clear_request_identity();
        }
        if ( 'subscriptions/listen' === $method && isset( $body['result'] ) ) {
            return $this->event_stream_response( Server::subscriptions_acknowledged( $id ), $body );
        }
        $challenged = $this->scope_challenge_response( $body, $wp_user_id, $client_id );
        if ( $challenged ) {
            return $challenged;
        }
        if ( self::may_change_tool_list( $site, $message, $body ) ) {
            return $this->event_stream_response( self::TOOL_LIST_CHANGED, $body );
        }
        $response = new \WP_REST_Response( $body, self::modern_status( $body ) );
        $response->header( 'Cache-Control', 'no-store, private' );
        $this->add_cors_headers( $response );
        return $response;
    }

    private static function modern_status( $body ): int {
        $code = isset( $body['error']['code'] ) ? $body['error']['code'] : null;
        if ( Error_Codes::METHOD_NOT_FOUND === $code ) {
            return 404;
        }
        if ( Error_Codes::MISSING_CLIENT_CAPABILITY === $code ) {
            return 400;
        }
        return 200;
    }

    private function tool_list_state( $request, $message ): ?array {
        if ( 'tools/call' !== ( $message['method'] ?? '' ) || ! $this->writes_own_body( $request )
            || false === stripos( (string) $request->get_header( 'accept' ), 'text/event-stream' ) ) {
            return null;
        }
        return self::active_code();
    }

    private static function active_code(): array {
        return array(
            'plugins'    => \get_option( 'active_plugins' ),
            'network'    => \is_multisite() ? \get_site_option( 'active_sitewide_plugins' ) : null,
            'stylesheet' => \get_option( 'stylesheet' ),
            'template'   => \get_option( 'template' ),
        );
    }

    private static function may_change_tool_list( ?array $before, $message, $body ): bool {
        if ( null === $before ) {
            return false;
        }
        return ( self::DISABLED_TOOLS_TOOL === ( $message['params']['name'] ?? null ) && isset( $body['result'] ) )
            || self::active_code() !== $before;
    }

    private $event_streams = array();

    private function event_stream_response( array $notification, $body ): \WP_REST_Response {
        $response = new \WP_REST_Response( $body, 200 );
        $response->header( 'Content-Type', 'text/event-stream; charset=utf-8' );
        $response->header( 'Cache-Control', 'no-store, private' );
        $response->header( 'X-Accel-Buffering', 'no' );
        $this->add_cors_headers( $response );
        $this->event_streams[ spl_object_id( $response ) ] = array(
            'response'     => $response,
            'notification' => $notification,
        );
        return $response;
    }

    public static function render_event_stream( array $messages ): string {
        $events = '';
        foreach ( $messages as $message ) {
            $events .= "event: message\ndata: " . \wp_json_encode( $message ) . "\n\n";
        }
        return $events;
    }

    public function serve_event_stream( $served, $result, $request = null, $server = null ) {
        if ( $served || ! is_object( $result ) || ! isset( $this->event_streams[ spl_object_id( $result ) ] ) ) {
            return $served;
        }
        $stream = $this->event_streams[ spl_object_id( $result ) ];
        if ( $stream['response'] !== $result ) {
            return $served;
        }
        unset( $this->event_streams[ spl_object_id( $result ) ] );
        if ( class_exists( Output_Guard::class, false ) ) {
            Output_Guard::before_own_reply( self::NAMESPACE_V1 );
        }
        echo self::render_event_stream( array( $stream['notification'], $result->get_data() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SSE frames of wp_json_encode() output.
        return true;
    }

    public function send_rest_content_type( $served, $result, $request = null, $server = null ) {
        if ( $served || ! $request instanceof \WP_REST_Request || ! $server instanceof \WP_REST_Server ) {
            return $served;
        }
        $handler = $request->get_attributes();
        if ( array( $this, 'handle_post' ) !== ( $handler['callback'] ?? null ) ) {
            return $served;
        }
        $own = array_change_key_case( (array) $result->get_headers() );
        if ( ! isset( $own['content-type'] ) ) {
            $server->send_header( 'Content-Type', self::rest_content_type() );
        }
        return $served;
    }

    public function send_empty_reply_length( $served, $result, $request = null, $server = null ) {
        if ( $served || ! $result instanceof \WP_REST_Response || null !== $result->get_data() || $result->get_links() ) {
            return $served;
        }
        if ( ! $request instanceof \WP_REST_Request || ! $server instanceof \WP_REST_Server || 'HEAD' === $request->get_method() ) {
            return $served;
        }
        $handler = $request->get_attributes();
        if ( ! in_array( $handler['callback'] ?? null, $this->route_handlers(), true ) || \has_filter( 'rest_pre_echo_response' ) || \has_filter( 'all' ) ) {
            return $served;
        }
        $status = (int) $result->get_status();
        $sent   = http_response_code();
        if ( ( is_int( $sent ) && $sent !== $status ) || $status < 200 || 204 === $status || 304 === $status ) {
            return $served;
        }
        if ( self::is_framed( $result ) || ! self::buffers_add_nothing() ) {
            return $served;
        }
        $server->send_header( 'Content-Length', '0' );
        return $served;
    }

    private static function is_framed( \WP_REST_Response $result ): bool {
        $names = array_keys( array_change_key_case( (array) $result->get_headers() ) );
        foreach ( headers_list() as $line ) {
            $names[] = strtolower( trim( strstr( $line, ':', true ) ) );
        }
        return (bool) array_intersect( array( 'content-length', 'transfer-encoding' ), $names );
    }

    private static function buffers_add_nothing(): bool {
        foreach ( ob_get_status( true ) as $buffer ) {
            if ( ! empty( $buffer['buffer_used'] ) || 'default output handler' !== ( $buffer['name'] ?? '' ) ) {
                return false;
            }
        }
        return true;
    }

    private static function rest_content_type(): string {
        $type = empty( $_GET['_jsonp'] ) ? 'application/json' : 'application/javascript';
        return $type . '; charset=' . \get_option( 'blog_charset' );
    }

    private function process_single_message( $message, $token_id, $wp_user_id, $request, $batch_revalidated = null, $allowed_tools = null, $auth_source = null, $oauth_client_id = null ) {
        $method = isset( $message['method'] ) ? $message['method'] : '';

        if ( empty( $method ) ) {
            $id = isset( $message['id'] ) ? $message['id'] : null;
            return new \WP_REST_Response( JSON_RPC::error_response( $id, Error_Codes::INVALID_REQUEST, 'Missing method' ), 200 );
        }

        if ( 'initialize' === $method ) {
            if ( null === $token_id ) {
                $id = isset( $message['id'] ) ? $message['id'] : null;
                return new \WP_REST_Response( JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Valid Bearer token required' ), 200 );
            }
            if ( ! $this->set_current_user( $wp_user_id ) ) {
                $id = isset( $message['id'] ) ? $message['id'] : null;
                return new \WP_REST_Response( JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Token user no longer exists' ), 200 );
            }
            $response_data = $this->call_handle_message_with_identity( $message, $token_id, $allowed_tools, $auth_source, $wp_user_id, $oauth_client_id );
            $response = new \WP_REST_Response( $response_data, 200 );
            if ( ! isset( $response_data['error'] ) ) {
                $negotiated = $this->server->get_last_negotiated_version() ?? Server::LEGACY_PROTOCOL_VERSION;
                $declared   = isset( $message['params']['capabilities'] ) && is_array( $message['params']['capabilities'] ) ? $message['params']['capabilities'] : array();
                $session_id = $this->server->get_session_manager()->create( $token_id, $wp_user_id, $negotiated, $auth_source, $declared );
                $response->header( 'Mcp-Session-Id', $session_id );
            }
            $this->add_cors_headers( $response );
            return $response;
        }

        if ( 'notifications/initialized' === $method || JSON_RPC::is_notification( $message ) ) {
            if ( null === $token_id ) {
                return $this->make_unauthorized_response( null );
            }
            if ( ! $this->set_current_user( $wp_user_id ) ) {
                return new \WP_REST_Response( null, 401 );
            }

            $this->call_handle_message_with_identity( $message, $token_id, $allowed_tools, $auth_source, $wp_user_id, $oauth_client_id );
            $response = new \WP_REST_Response( null, 202 );
            $this->add_cors_headers( $response );
            return $response;
        }

        if ( 'ping' === $method ) {
            $session_id = $request->get_header( 'mcp-session-id' );
            $authenticated = null !== $token_id;

            if ( ! $authenticated && $session_id && self::is_valid_session_id_format( $session_id ) ) {
                $revalidated = $this->revalidate_session( $session_id );
                $authenticated = false !== $revalidated;
            }

            if ( ! $authenticated ) {
                $id = isset( $message['id'] ) ? $message['id'] : null;
                return new \WP_REST_Response( JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Authentication required' ), 200 );
            }

            $response_data = $this->call_handle_message_with_identity( $message, $token_id, $allowed_tools, $auth_source, $wp_user_id, $oauth_client_id, true );
            $response = new \WP_REST_Response( $response_data, 200 );
            $this->add_cors_headers( $response );
            return $response;
        }

        $session_id  = $request->get_header( 'mcp-session-id' );
        $revalidated = $batch_revalidated;

        if ( null === $revalidated && $session_id ) {
            if ( ! self::is_valid_session_id_format( $session_id ) ) {
                return self::refusal( 400, self::parsed_id( $message ), Error_Codes::INVALID_REQUEST, self::INVALID_SESSION_ID_MESSAGE, 'invalid_session_id' );
            }
            $revalidated = $this->revalidate_session( $session_id, $token_id, 'oauth' === $auth_source ? $this->oauth_chain_id : null );
            if ( false === $revalidated ) {
                if ( null === $token_id ) {
                    return new \WP_REST_Response( null, 404 );
                }
                $revalidated = null;
            }
        }

        if ( null === $token_id ) {
            $id = isset( $message['id'] ) ? $message['id'] : null;
            return new \WP_REST_Response( JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Valid Bearer token required' ), 200 );
        }

        if ( $revalidated ) {
            $session_source = isset( $revalidated['auth_source'] ) ? $revalidated['auth_source'] : 'legacy';
            $token_source   = null === $auth_source ? 'legacy' : $auth_source;
            if ( (int) $revalidated['token_id'] !== (int) $token_id
                || $session_source !== $token_source ) {
                $id = isset( $message['id'] ) ? $message['id'] : null;
                $this->server->log_session_owner_refusal( (int) $token_id, $token_source, (int) $wp_user_id, $oauth_client_id, $method );
                return new \WP_REST_Response( JSON_RPC::error_response( $id, Error_Codes::FORBIDDEN, 'Bearer token does not match session owner' ), 200 );
            }
        }

        if ( ! $this->set_current_user( $wp_user_id ) ) {
            $id = isset( $message['id'] ) ? $message['id'] : null;
            return new \WP_REST_Response( JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Token user no longer exists' ), 200 );
        }

        $this->token_manager->update_last_used( $token_id );
        $site          = $this->tool_list_state( $request, $message );
        $response_data = $this->call_handle_message_with_identity( $message, $token_id, $allowed_tools, $auth_source, $wp_user_id, $oauth_client_id, false, $request );
        $challenged    = $this->scope_challenge_response( $response_data, $wp_user_id, $oauth_client_id );
        if ( $challenged ) {
            return $challenged;
        }
        if ( self::may_change_tool_list( $site, $message, $response_data ) ) {
            return $this->event_stream_response( self::TOOL_LIST_CHANGED, $response_data );
        }
        $response = new \WP_REST_Response( $response_data, 200 );
        $this->add_cors_headers( $response );
        return $response;
    }

    private function handle_batch( $messages, $token_id, $wp_user_id, $request, $allowed_tools = null, $auth_source = null, $oauth_client_id = null ) {
        if ( count( $messages ) > self::MAX_BATCH_SIZE ) {
            return new \WP_REST_Response(
                array( JSON_RPC::error_response( null, Error_Codes::INVALID_REQUEST, 'Batch size exceeds maximum of ' . self::MAX_BATCH_SIZE ) ),
                200
            );
        }

        foreach ( $messages as $message ) {
            if ( ! is_wp_error( $message ) && isset( $message['method'] ) && 'initialize' === $message['method'] ) {
                $id = isset( $message['id'] ) ? $message['id'] : null;
                return new \WP_REST_Response(
                    array( JSON_RPC::error_response( $id, Error_Codes::INVALID_REQUEST, '"initialize" must not be included in a batch request' ) ),
                    200
                );
            }
        }

        $session_id  = $request->get_header( 'mcp-session-id' );
        $revalidated = null;
        if ( $session_id ) {
            if ( ! self::is_valid_session_id_format( $session_id ) ) {
                return self::refusal( 400, null, Error_Codes::INVALID_REQUEST, self::INVALID_SESSION_ID_MESSAGE, 'invalid_session_id' );
            }
            $revalidated = $this->revalidate_session( $session_id, $token_id, 'oauth' === $auth_source ? $this->oauth_chain_id : null );
            if ( false === $revalidated ) {
                if ( null === $token_id ) {
                    return new \WP_REST_Response( null, 404 );
                }
                $revalidated = null;
            }
        }

        $responses      = array();
        $this->in_batch = true;
        try {
            foreach ( $messages as $message ) {
                if ( \is_wp_error( $message ) ) {
                    $responses[] = JSON_RPC::error_response( null, Error_Codes::INVALID_REQUEST, $message->get_error_message() );
                    continue;
                }
                $result = $this->process_single_message( $message, $token_id, $wp_user_id, $request, $revalidated, $allowed_tools, $auth_source, $oauth_client_id );
                if ( $result instanceof \WP_REST_Response && null !== $result->get_data() ) {
                    $responses[] = $result->get_data();
                }
            }
        } finally {
            $this->in_batch = false;
        }
        $response = empty( $responses ) ? new \WP_REST_Response( null, 202 ) : new \WP_REST_Response( $responses, 200 );
        $this->add_cors_headers( $response );
        return $response;
    }

    public function handle_get( \WP_REST_Request $request ) {
        self::mark_mcp_request();
        $ip_refusal = $this->refuse_if_ip_forbidden();
        if ( $ip_refusal ) {
            return $ip_refusal;
        }
        $url_key_refusal = $this->refuse_url_key( $request );
        if ( $url_key_refusal ) {
            return $url_key_refusal;
        }
        $this->inject_url_token( $request );

        if ( ! $request->get_header( 'authorization' ) ) {
            return $this->make_unauthorized_response( null );
        }

        $origin_error = $this->validate_origin( $request, (bool) $request->get_header( 'authorization' ) );
        if ( $origin_error ) {
            return $origin_error;
        }

        $response = self::refusal( 405, null, Error_Codes::INVALID_REQUEST, 'SSE streaming not supported. Use POST for MCP communication.', 'method_not_allowed' );
        $response->header( 'Allow', 'POST, DELETE, OPTIONS' );
        $response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, private' );
        $response->header( 'Pragma', 'no-cache' );
        return $response;
    }

    public function handle_delete( \WP_REST_Request $request ) {
        self::mark_mcp_request();
        $ip_refusal = $this->refuse_if_ip_forbidden();
        if ( $ip_refusal ) {
            return $ip_refusal;
        }
        $url_key_refusal = $this->refuse_url_key( $request );
        if ( $url_key_refusal ) {
            return $url_key_refusal;
        }
        $this->inject_url_token( $request );
        $this->inject_basic_api_key( $request );

        $origin_error = $this->validate_origin( $request, (bool) $request->get_header( 'authorization' ) );
        if ( $origin_error ) {
            return $origin_error;
        }

        $ip = class_exists( '\\Easy_MCP_AI\\Client_IP' ) ? (string) \Easy_MCP_AI\Client_IP::get() : '';
        $presented = (bool) $request->get_header( 'authorization' );
        if ( $presented && self::failed_auth_locked( $ip ) ) {
            $response = self::failed_auth_refusal( null );
            $this->add_cors_headers( $response );
            return $response;
        }

        $token_id    = null;
        $auth_source = null;
        if ( $this->is_oauth_available() ) {
            $oauth_tm        = new OAuth_Token_Manager();
            $oauth_validator = new OAuth_Token_Validator( $oauth_tm );
            $oauth_result    = $oauth_validator->authenticate( $request );
            if ( ! \is_wp_error( $oauth_result ) ) {
                $token_id    = $oauth_result['token_id'];
                $auth_source = 'oauth';
            }
        }
        if ( null === $token_id ) {
            $auth        = new Token_Auth( $this->token_manager );
            $legacy_result = $auth->authenticate( $request );
            if ( ! \is_wp_error( $legacy_result ) ) {
                $token_id    = $legacy_result['token_id'];
                $auth_source = 'legacy';
            }
        }
        if ( null === $token_id && ( $this->is_unreadable( $legacy_result ?? null ) || $this->is_unreadable( $oauth_result ?? null ) ) ) {
            $response = self::refusal( 503, null, Error_Codes::INTERNAL_ERROR, self::CREDENTIAL_UNREADABLE_MESSAGE, Token_Manager::ERROR_UNREADABLE );
            $this->add_cors_headers( $response );
            return $response;
        }
        if ( null === $token_id && isset( $legacy_result ) && $this->is_site_mismatch( $legacy_result ) ) {
            $this->server->log_auth_failure( $ip, Token_Manager::ERROR_SITE_MISMATCH, $this->site_mismatch_identity( $legacy_result ) );
            return $this->make_unauthorized_response( null, 401, 'invalid_token', self::SITE_MISMATCH_DESCRIPTION );
        }
        if ( null === $token_id && $presented && ! $this->is_invalid_audience( $oauth_result ?? null ) && self::count_failed_auth( $ip ) ) {
            $response = self::failed_auth_refusal( null );
            $this->add_cors_headers( $response );
            return $response;
        }
        if ( null === $token_id ) {
            return $this->make_unauthorized_response( self::refusal_body( null, Error_Codes::UNAUTHORIZED, 'Authentication required', 'authentication_required' ) );
        }

        if ( Server::PROTOCOL_VERSION === $request->get_header( 'mcp-protocol-version' ) ) {
            $response = self::refusal( 405, null, Error_Codes::INVALID_REQUEST, self::MODERN_DELETE_MESSAGE, 'method_not_allowed' );
            $response->header( 'Allow', 'POST, OPTIONS' );
            $this->add_cors_headers( $response );
            return $response;
        }

        $session_id = $request->get_header( 'mcp-session-id' );
        if ( $session_id && self::is_valid_session_id_format( $session_id ) ) {
            $session_data = $this->revalidate_session( $session_id, $token_id, 'oauth' === $auth_source ? (int) $oauth_result['chain_id'] : null );
            if ( false === $session_data && $this->session_owner_unreadable ) {
                $response = self::refusal( 503, null, Error_Codes::INTERNAL_ERROR, self::CREDENTIAL_UNREADABLE_MESSAGE, Token_Manager::ERROR_UNREADABLE );
                $this->add_cors_headers( $response );
                return $response;
            }
            if ( $session_data
                && $session_data['token_id'] === (int) $token_id
                && $session_data['auth_source'] === $auth_source
            ) {
                $this->server->get_session_manager()->destroy( $session_id );
            }
        }

        $response = new \WP_REST_Response( null, 204 );
        $this->add_cors_headers( $response );
        return $response;
    }

    public function handle_options( \WP_REST_Request $request ) {
        self::mark_mcp_request();
        $response = new \WP_REST_Response( null, 204 );
        $this->add_cors_headers( $response );
        return $response;
    }

    private static function normalize_origin( $origin ) {
        if ( ! is_string( $origin ) || '' === trim( $origin ) ) {
            return '';
        }
        $parts = \wp_parse_url( trim( $origin ) );
        if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
            return '';
        }
        $normalized = strtolower( $parts['scheme'] ) . '://' . strtolower( $parts['host'] );
        if ( ! empty( $parts['port'] ) ) {
            $normalized .= ':' . (int) $parts['port'];
        }
        return $normalized;
    }

    private static function allowed_origins() {
        $defaults = array();
        foreach ( array( \get_site_url(), \home_url() ) as $url ) {
            $normalized = self::normalize_origin( $url );
            if ( '' !== $normalized && ! in_array( $normalized, $defaults, true ) ) {
                $defaults[] = $normalized;
            }
        }

        $filtered = \apply_filters( 'easy_mcp_ai_allowed_origins', $defaults );

        if ( ! is_array( $filtered ) ) {
            return $defaults;
        }

        $out = array();
        foreach ( $filtered as $candidate ) {
            $normalized = self::normalize_origin( $candidate );
            if ( '' !== $normalized && ! in_array( $normalized, $out, true ) ) {
                $out[] = $normalized;
            }
        }

        return empty( $out ) ? $defaults : $out;
    }

    private function validate_origin( \WP_REST_Request $request, $credential_presented = false ) {
        $origin = $request->get_header( 'origin' );
        if ( empty( $origin ) ) {
            return null;
        }

        $allowed = self::allowed_origins();
        if ( in_array( self::normalize_origin( $origin ), $allowed, true ) ) {
            return null;
        }

        if ( $credential_presented ) {
            return null;
        }

        return self::refusal(
            403,
            null,
            Error_Codes::FORBIDDEN,
            'The Origin header on this request is not permitted for this site. This is the plugin refusing the request, not the web server. Browser-based clients must be served from an allowed origin; non-browser clients should send no Origin header at all. Site owners can extend the list with the easy_mcp_ai_allowed_origins filter.',
            'origin_not_allowed',
            array(
                'received_origin' => \sanitize_text_field( \Easy_MCP_AI\OAuth\Parameter_Limits::reduce( $origin ) ),
                'allowed_origins' => $allowed,
            )
        );
    }

    private function validate_protocol_version_header( \WP_REST_Request $request, $id ) {
        $header_version = $request->get_header( 'mcp-protocol-version' );
        if ( empty( $header_version ) ) {
            return null;
        }
        if ( ! in_array( $header_version, Server::SUPPORTED_PROTOCOL_VERSIONS, true ) ) {
            return self::refusal(
                400,
                $id,
                Error_Codes::UNSUPPORTED_PROTOCOL_VERSION,
                'Unsupported protocol version',
                'unsupported_protocol_version',
                array(
                    'supported' => Server::SUPPORTED_PROTOCOL_VERSIONS,
                    'requested' => $header_version,
                )
            );
        }
        $session_version = $this->get_session_protocol_version( $request );
        if ( $session_version && $header_version !== $session_version ) {
            return self::refusal( 400, $id, Error_Codes::HEADER_MISMATCH, 'MCP-Protocol-Version header does not match the negotiated session version.', 'protocol_version_mismatch' );
        }
        return null;
    }

    private function get_session_protocol_version( \WP_REST_Request $request ) {
        $session_id = $request->get_header( 'mcp-session-id' );
        if ( ! $session_id || ! self::is_valid_session_id_format( $session_id ) ) {
            return null;
        }
        $session_data = $this->server->get_session_manager()->validate( $session_id );
        if ( ! $session_data ) {
            return null;
        }
        return isset( $session_data['protocol_version'] ) ? $session_data['protocol_version'] : '2025-03-26';
    }

    private function add_cors_headers( \WP_REST_Response $response ) {
        $response->header( 'Access-Control-Expose-Headers', 'Content-Type, Mcp-Session-Id' );
        $response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, private' );
        $response->header( 'Pragma', 'no-cache' );
    }

    private function revalidate_session( $session_id, $bearer_token_id = null, $bearer_chain_id = null ) {
        $this->session_owner_unreadable = false;
        $session_data = $this->server->get_session_manager()->validate( $session_id );
        if ( ! $session_data ) {
            return false;
        }
        $this->server->set_request_client_caps(
            isset( $session_data['client_capabilities'] ) && is_array( $session_data['client_capabilities'] ) ? $session_data['client_capabilities'] : array(),
            isset( $session_data['protocol_version'] ) ? (string) $session_data['protocol_version'] : null
        );

        $auth_source = isset( $session_data['auth_source'] ) ? $session_data['auth_source'] : 'legacy';
        $token_id    = (int) $session_data['token_id'];

        if ( 'oauth' === $auth_source ) {
            if ( ! $this->is_oauth_available() ) {
                $this->server->get_session_manager()->destroy( $session_id );
                return false;
            }

            $throttle_key = 'easy_mcp_ai_oat_srv_' . $token_id;
            $result       = \get_transient( $throttle_key );
            $unchained    = is_array( $result ) && ! isset( $result['chain_id'] )
                && null !== $bearer_chain_id && (int) $bearer_token_id !== $token_id;
            if ( ! is_array( $result ) || $unchained ) {
                global $wpdb;
                $table = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';
                // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix; token revalidation must be fresh.
                $row = $wpdb->get_row(
                    $wpdb->prepare( "SELECT id, wp_user_id, is_active, expires_at, refresh_parent_id FROM {$table} WHERE id = %d LIMIT 1", $token_id ),
                    ARRAY_A
                );
                // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
                if ( ! $row ) {
                    $this->session_owner_unreadable = '' !== (string) $wpdb->last_error;
                    if ( ! $this->session_owner_unreadable ) {
                        $this->server->get_session_manager()->destroy( $session_id );
                    }
                    return false;
                }
                $result = array(
                    'token_id'    => (int) $row['id'],
                    'wp_user_id'  => (int) $row['wp_user_id'],
                    'auth_source' => 'oauth',
                    'chain_id'    => ! empty( $row['refresh_parent_id'] ) ? (int) $row['refresh_parent_id'] : (int) $row['id'],
                );
                $live = ! empty( $row['is_active'] )
                    && ( empty( $row['expires_at'] ) || strtotime( $row['expires_at'] . ' UTC' ) >= time() );
                if ( $live ) {
                    \set_transient( $throttle_key, $result, 60 );
                } elseif ( $bearer_chain_id !== $result['chain_id'] ) {
                    $this->server->get_session_manager()->destroy( $session_id );
                    return false;
                }
            }
            if ( isset( $result['chain_id'] ) && $bearer_chain_id === $result['chain_id'] && (int) $bearer_token_id !== $result['token_id'] ) {
                $result['token_id'] = (int) $bearer_token_id;
                $this->server->get_session_manager()->rebind( $session_id, $result['token_id'] );
                return $result;
            }
            $this->server->get_session_manager()->touch( $session_id );
            return $result;
        }

        $token = $this->token_manager->get_token_by_id( $token_id );
        if ( ! $token || empty( $token['is_active'] ) ) {
            $this->server->get_session_manager()->destroy( $session_id );
            return false;
        }
        if ( ! empty( $token['expires_at'] ) && strtotime( $token['expires_at'] . ' UTC' ) < time() ) {
            $this->server->get_session_manager()->destroy( $session_id );
            return false;
        }
        $this->server->get_session_manager()->touch( $session_id );
        return array(
            'token_id'    => (int) $token['id'],
            'wp_user_id'  => (int) $token['wp_user_id'],
            'auth_source' => 'legacy',
        );
    }

    public static function is_valid_session_id_format( $session_id ) {
        return is_string( $session_id ) && 1 === preg_match( '/^[0-9a-f]{64}$/', $session_id );
    }

    private function set_current_user( $user_id ) {
        $user_id = (int) $user_id;
        if ( \Easy_MCP_AI\Auth\Usable_Credentials::user_exists( $user_id ) ) {
            \wp_set_current_user( $user_id );
            return true;
        }
        return false;
    }

    private function is_oauth_available() {
        if ( ! \Easy_MCP_AI\Auth\Usable_Credentials::oauth_enabled() ) {
            return false;
        }
        $file = EASY_MCP_AI_PLUGIN_DIR . 'includes/oauth/class-oauth-token-validator.php';
        if ( ! file_exists( $file ) ) {
            return false;
        }
        return true;
    }

    private function refuse_if_ip_forbidden() {
        $auth = new Token_Auth( $this->token_manager );
        if ( $auth->check_ip_allowed() ) {
            return null;
        }
        $ip = class_exists( '\\Easy_MCP_AI\\Client_IP' )
            ? (string) \Easy_MCP_AI\Client_IP::get()
            : ( isset( $_SERVER['REMOTE_ADDR'] ) ? \sanitize_text_field( \wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
        if ( $this->refusal_log_budget_allows( 'easy_mcp_ai_ipreflog_', md5( \Easy_MCP_AI\Client_IP::rate_limit_subject( $ip ) ) ) ) {
            $this->server->log_auth_failure( $ip, self::ERROR_IP_FORBIDDEN );
        }
        $response = self::refusal( 403, null, Error_Codes::FORBIDDEN, self::IP_FORBIDDEN_MESSAGE, self::ERROR_IP_FORBIDDEN );
        $this->add_cors_headers( $response );
        return $response;
    }

    private static function failed_auth_locked( string $ip ): bool {
        $key   = self::failed_auth_key( $ip );
        $count = \wp_using_ext_object_cache()
            ? \Easy_MCP_AI\Cache_Window_Counter::count( $key )
            : (int) \get_transient( $key );
        return $count >= self::FAILED_AUTH_LIMIT;
    }

    private static function count_failed_auth( string $ip ): bool {
        $key = self::failed_auth_key( $ip );
        if ( \wp_using_ext_object_cache() ) {
            $fails = \Easy_MCP_AI\Cache_Window_Counter::hit( $key, 60 )['count'];
        } else {
            $fails = (int) \get_transient( $key ) + 1;
            \set_transient( $key, $fails, 60 );
        }
        return $fails > self::FAILED_AUTH_LIMIT;
    }

    private static function failed_auth_key( string $ip ): string {
        return self::FAILED_AUTH_TRANSIENT_PREFIX . md5( \Easy_MCP_AI\Client_IP::rate_limit_subject( $ip ) );
    }

    private static function failed_auth_refusal( $id ): \WP_REST_Response {
        return self::refusal( 429, $id, Error_Codes::RATE_LIMITED, 'Too many failed authentication attempts. Try again later.', 'too_many_failed_attempts' );
    }

    private static function refusal( int $status, $id, int $code, string $message, string $reason, array $fields = array() ): \WP_REST_Response {
        return new \WP_REST_Response( self::refusal_body( $id, $code, $message, $reason, $fields ), $status );
    }

    private static function refusal_body( $id, int $code, string $message, string $reason, array $fields = array() ): array {
        return JSON_RPC::error_response( $id, $code, $message, array( 'reason' => $reason ) + $fields );
    }

    private static function parsed_id( array $parsed ) {
        return isset( $parsed['id'] ) && ( is_int( $parsed['id'] ) || is_string( $parsed['id'] ) ) ? $parsed['id'] : null;
    }

    private function refusal_log_budget_allows( string $family, string $subject ): bool {
        $limit = (int) \Easy_MCP_AI\Config::get( 'easy_mcp_ai_rate_limit_per_minute', \Easy_MCP_AI\Config::RATE_LIMIT_PER_MINUTE );
        if ( $limit < 1 ) {
            $limit = \Easy_MCP_AI\Config::RATE_LIMIT_PER_MINUTE;
        }
        $key = $family . $subject;

        if ( \wp_using_ext_object_cache() ) {
            return \Easy_MCP_AI\Cache_Window_Counter::hit( $key, 60 )['count'] <= $limit;
        }
        $written = (int) \get_transient( $key );
        if ( $written >= $limit ) {
            return false;
        }
        \set_transient( $key, $written + 1, 60 );
        return true;
    }

    const SITE_MISMATCH_DESCRIPTION = 'The API key is bound to another site';

    const URL_KEY_DESCRIPTION = 'This site accepts API keys only in the Authorization header, never in the URL';

    const ERROR_URL_KEY = 'api_key_in_url';

    const IP_FORBIDDEN_MESSAGE = 'Requests from your IP address are not permitted by the site\'s IP whitelist. A site administrator can change the IP whitelist in the plugin\'s Settings, under Advanced.';

    const ERROR_IP_FORBIDDEN = 'ip_forbidden';

    const NOT_ACCEPTABLE_MESSAGE = 'The Accept header on this request does not allow a JSON reply. Send Accept: application/json, text/event-stream.';

    const INVALID_SESSION_ID_MESSAGE = 'The Mcp-Session-Id header is not a session id this server issues. Send the id from the initialize reply, or no Mcp-Session-Id header.';

    const MODERN_DELETE_MESSAGE = 'MCP protocol 2026-07-28 has no session to end, so DELETE is not allowed. Send requests with POST.';

    const CREDENTIAL_UNREADABLE_MESSAGE = 'The site\'s database did not answer, so the key or token could not be checked. It was not refused. Send the request again.';

    const FAILED_AUTH_LIMIT = 20;

    const FAILED_AUTH_TRANSIENT_PREFIX = 'easy_mcp_ai_auth_fail_';

    private function is_unreadable( $result ) {
        return \is_wp_error( $result ) && Token_Manager::ERROR_UNREADABLE === $result->get_error_code();
    }

    private function is_site_mismatch( $result ) {
        return \is_wp_error( $result ) && Token_Manager::ERROR_SITE_MISMATCH === $result->get_error_code();
    }

    private function is_invalid_audience( $result ) {
        return \is_wp_error( $result ) && OAuth_Token_Validator::ERROR_INVALID_AUDIENCE === $result->get_error_code();
    }

    private function invalid_audience_identity( \WP_Error $result ) {
        $data = (array) $result->get_error_data();
        return array(
            'auth_source'     => 'oauth',
            'token_id'        => isset( $data['token_id'] ) ? (int) $data['token_id'] : 0,
            'wp_user_id'      => isset( $data['wp_user_id'] ) ? (int) $data['wp_user_id'] : 0,
            'oauth_client_id' => isset( $data['client_id'] ) ? (string) $data['client_id'] : null,
        );
    }

    private function site_mismatch_identity( \WP_Error $result ) {
        $data = (array) $result->get_error_data();
        return array(
            'auth_source' => 'legacy',
            'token_id'    => isset( $data['token_id'] ) ? (int) $data['token_id'] : 0,
            'wp_user_id'  => isset( $data['wp_user_id'] ) ? (int) $data['wp_user_id'] : 0,
        );
    }

    const DISCOVERY_POINTER_FILTER = 'easy_mcp_ai_oauth_discovery_pointer';

    public static function resource_metadata_urls(): array {
        return array(
            'root'       => \home_url( '/.well-known/oauth-protected-resource' ),
            'dot_free'   => \rest_url( self::NAMESPACE_V1 . '/discovery/oauth-protected-resource' ),
            'mcp_issuer' => \rest_url( self::NAMESPACE_V1 . '/discovery/resource/oauth-protected-resource' ),
        );
    }

    public static function discovery_pointer_mode(): string {
        $mode = \apply_filters( self::DISCOVERY_POINTER_FILTER, \Easy_MCP_AI\Config::get( 'oauth_discovery_pointer' ) );
        return 'root' === $mode ? 'root' : 'auto';
    }

    public static function resource_metadata_url(): string {
        $urls              = Public_Path::is_short_request() ? Public_Path::resource_metadata_urls() : self::resource_metadata_urls();
        $prefer_mcp_issuer = 'auto' === self::discovery_pointer_mode()
            && null !== \Easy_MCP_AI\OAuth\Discovery::issuer( \Easy_MCP_AI\OAuth\Discovery::ISSUER_RESOURCE );

        if ( ! \Easy_MCP_AI\OAuth\Root_Fallback::is_armed() ) {
            return $prefer_mcp_issuer ? $urls['mcp_issuer'] : $urls['root'];
        }
        if ( \Easy_MCP_AI\OAuth\Root_Fallback::mcp_path_discovery_reachable()
            || ( $prefer_mcp_issuer && true !== \Easy_MCP_AI\OAuth\Root_Fallback::root_discovery_blocked() ) ) {
            return $urls['mcp_issuer'];
        }
        return $urls['dot_free'];
    }

    private function make_unauthorized_response( $data, $http_status = 401, $error_code = null, $error_description = 'The access token is invalid or expired' ) {
        $response = new \WP_REST_Response( $data, $http_status );

        $params = array();
        if ( $error_code ) {
            $params[] = 'error="' . $error_code . '"';
            $params[] = 'error_description="' . $error_description . '"';
        }
        if ( $this->is_oauth_available() ) {
            $params[] = 'resource_metadata="' . self::resource_metadata_url() . '"';
        }
        $challenge = 'Bearer' . ( $params ? ' ' . implode( ', ', $params ) : '' );
        $response->header( 'WWW-Authenticate', $challenge );

        $this->add_cors_headers( $response );
        return $response;
    }
}
