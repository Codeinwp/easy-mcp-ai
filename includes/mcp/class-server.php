<?php
namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\Auth\Token_Manager;
use Easy_MCP_AI\Auth\Permission_Guard;
use Easy_MCP_AI\Tools\Tool_Registry;
use Easy_MCP_AI\Tools\Tool_State;
use Easy_MCP_AI\Resources\Resource_Registry;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Server {
    const PROTOCOL_VERSION = '2026-07-28';
    const LEGACY_PROTOCOL_VERSION = '2025-11-25';
    const SERVER_NAME      = 'easy-mcp-ai';

    const RATE_WINDOW_SECONDS = 60;

    const RATE_LIMIT_MESSAGE = 'Rate limit exceeded. Please try again later.';

    const PRIVILEGED_RATE_LIMIT_MESSAGE = 'Privileged tool rate limit exceeded. Please try again in a minute.';

    private const SENSITIVE_ARG_PATTERN = '/^(password|pass|secret|token|api[_\-]?key|authorization|content_base64|download_url|file_id|private[_\-]?key|access[_\-]?token|client[_\-]?secret|credential)$/';

    const INNER_TOOLS_META = \Easy_MCP_AI\Approvals\Approval_Switch::INNER_TOOLS_META;

    const RECEIPT_WITHHELD = 'this user no longer holds a capability the same call that ran needed, so its result is not sent again. Nothing was changed.';

    const STEP_UP_MESSAGE = 'Token does not have permission to use this tool. It needs the OAuth scope %s: ask the user to reconnect this app to the site and approve it.';

    const KEY_REFUSAL_MESSAGE = 'Token does not have permission to use this tool. This API key does not include it: if the user should have it, an administrator can add it to the key in wp-admin under %s.';

    const RESULT_JSON_FLAGS = JSON_UNESCAPED_SLASHES;

    const INSUFFICIENT_PERMISSIONS = 'Insufficient WordPress permissions for this tool';

    public static function effective_required_capability( $category, $tool_default_cap ) {
        if ( in_array( $category, \Easy_MCP_AI\Tools\Base_Tool::EXTERNAL_DATA_CATEGORIES, true ) ) {
            $cap = \Easy_MCP_AI\Config::get( 'easy_mcp_ai_external_data_min_capability', 'manage_options' );
            if ( ! is_string( $cap ) || ! in_array( $cap, array( 'manage_options', 'edit_others_posts', 'publish_posts' ), true ) ) {
                $cap = 'manage_options';
            }
            return $cap;
        }
        return $tool_default_cap;
    }

    private $tool_registry;
    private $resource_registry;
    private $token_manager;
    private $session_manager;
    private $permission_guard;
    private $audit_log_enabled;
    private $allowed_tool_patterns;
    private $last_negotiated_version;

    private $request_auth_source = null;
    private $request_wp_user_id  = 0;
    private $request_client_id   = null;
    private $request_scope       = null;
    private $request_chain_id    = null;
    private $scope_challenge     = null;

    private $task_manager        = null;
    private $skip_rate_limit     = false;
    private $rate_limit_refusal  = array( 'limit' => 0, 'retry_after' => self::RATE_WINDOW_SECONDS );
    private $rate_limit_message  = self::RATE_LIMIT_MESSAGE;
    private $task_call           = false;
    private $client_call         = false;
    private $client_call_tools   = array();
    private $client_call_depth   = 0;
    private $throttle_receipt    = array();
    private $approval_mode       = null;
    private $last_approval       = array( 'kind' => 'run', 'approval_id' => null );
    private $last_audit_id       = null;
    private $last_rows_written   = null;
    private $last_stopped        = false;
    private $policy_refused      = false;

    private $approval_gate       = null;
    private $request_client_caps = null;
    private $request_client_protocol = null;

    private $feedback_queue      = null;

    private static $active_call = null;

    private static $sent_nothing = array();

    private static $ran_tools = array();

    private static $active_listing = null;

    public function __construct( Tool_Registry $tool_registry, Resource_Registry $resource_registry, Token_Manager $token_manager ) {
        $this->tool_registry     = $tool_registry;
        $this->resource_registry = $resource_registry;
        $this->token_manager     = $token_manager;
        $this->session_manager   = new Session();
        $this->permission_guard  = new Permission_Guard( $token_manager );
        $this->audit_log_enabled    = (bool)  \Easy_MCP_AI\Config::get( 'easy_mcp_ai_audit_log_enabled', true );
        $this->allowed_tool_patterns = (array) \Easy_MCP_AI\Config::get( 'easy_mcp_ai_allowed_tool_patterns', array() );

        register_shutdown_function( array( $this, 'finalise_interrupted_calls' ) );
    }

    public static function finish_interrupted_wpcode_rebuilds(): void {
        if ( ! class_exists( \Easy_MCP_AI\Compat\Wpcode_Cache::class, false ) ) {
            return;
        }
        while ( \Easy_MCP_AI\Compat\Wpcode_Cache::is_armed() ) {
            \Easy_MCP_AI\Compat\Wpcode_Cache::release();
        }
    }

    private $before_first_tool_call = array();

    public function before_first_tool_call( callable $prepare ): void {
        $this->before_first_tool_call[] = $prepare;
    }

    private function prepare_first_tool_call(): void {
        while ( array() !== $this->before_first_tool_call ) {
            $prepare = array_shift( $this->before_first_tool_call );
            $prepare();
        }
    }

    private $in_flight = array();

    private $fault_rows = array();

    private $writes_to_mark = 0;

    public function finalise_interrupted_calls() {
        $last_error = error_get_last();
        if ( class_exists( '\\Easy_MCP_AI\\Compat\\Compat_Registry' ) ) {
            \Easy_MCP_AI\Compat\Compat_Registry::release( 0 );
        }
        if ( class_exists( \Easy_MCP_AI\Compat\Wpcode_Cache::class, false ) && \Easy_MCP_AI\Compat\Wpcode_Cache::is_armed() ) {
            register_shutdown_function( array( self::class, 'finish_interrupted_wpcode_rebuilds' ) );
        }
        remove_filter( 'map_meta_cap', array( self::class, 'additional_css_caps' ), 10 );
        if ( $this->writes_to_mark > 0 ) {
            $this->writes_to_mark = 0;
            $this->supersede_card_replays();
        }
        if ( empty( $this->in_flight ) ) {
            return;
        }
        $unfinished      = $this->in_flight;
        $this->in_flight = array();
        foreach ( $unfinished as $audit_id ) {
            $this->update_audit_status( (int) $audit_id, 'error' );
        }
        if ( class_exists( '\\Easy_MCP_AI\\History\\Change_Context' ) && \Easy_MCP_AI\History\Change_Context::is_active() ) {
            try {
                \do_action( 'easy_mcp_ai_change_context_disarming' );
            } catch ( \Throwable $ignored ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
            } finally {
                \Easy_MCP_AI\History\Change_Context::clear();
            }
        }
        $fatal = class_exists( Fault_Report::class, false ) ? Fault_Report::last_fatal( $last_error ) : '';
        if ( '' === $fatal ) {
            return;
        }
        foreach ( $unfinished as $audit_id ) {
            if ( isset( $this->fault_rows[ (int) $audit_id ] ) ) {
                $this->note_audit_error( (int) $audit_id, array( 'content' => array( array( 'type' => 'text', 'text' => 'The request ended during the call.' ) ) ), $fatal );
            }
        }
    }

    private function supersede_card_replays(): void {
        try {
            if ( ! \Easy_MCP_AI\Approvals\Approval_Switch::may_ask_any() ) {
                return;
            }
            $this->get_approval_gate()->supersede_replays();
        } catch ( \Throwable $e ) {
            unset( $e );
        }
    }

    public function set_request_identity( $auth_source, $wp_user_id, $client_id = null, $scope = null, $chain_id = null ) {
        $this->request_auth_source = $auth_source;
        $this->request_wp_user_id  = (int) $wp_user_id;
        $this->request_client_id   = $client_id;
        $this->request_scope       = is_string( $scope ) ? $scope : null;
        $this->request_chain_id    = is_int( $chain_id ) && $chain_id > 0 ? $chain_id : null;
    }

    public function clear_request_identity() {
        $this->request_auth_source = null;
        $this->request_wp_user_id  = 0;
        $this->request_client_id   = null;
        $this->request_scope       = null;
        $this->request_chain_id    = null;
    }

    public function take_scope_challenge() {
        $challenge             = $this->scope_challenge;
        $this->scope_challenge = null;
        return $challenge;
    }

    private function step_up_scope( $tool_name ) {
        if ( 'oauth' !== $this->request_auth_source ) {
            return null;
        }
        $scope = \Easy_MCP_AI\OAuth\Scope_Map::scope_for_tool( (string) $tool_name );
        $tool  = null === $scope ? null : $this->tool_registry->get_tool( $tool_name );
        if ( ! $tool || ! Tool_State::is_enabled( $tool ) || ! $this->tool_matches_pattern_filter( $tool_name ) ) {
            return null;
        }
        if ( self::is_app_only_tool( $tool ) && ! $this->client_declared_apps() ) {
            return null;
        }
        $cap = self::effective_required_capability( $tool->get_category(), $tool->get_required_capability() );
        return ! $cap || \current_user_can( $cap ) ? $scope : null;
    }

    private static function switched_off_ability( string $tool_name ): ?string {
        if ( 0 !== strpos( $tool_name, 'wp_ability_' ) ) {
            return null;
        }
        foreach ( \Easy_MCP_AI\Tools\Switched_Off_Inventory::abilities() as $entry ) {
            if ( $entry['name'] !== $tool_name ) {
                continue;
            }
            if ( ! \current_user_can( \Easy_MCP_AI\Tools\Dynamic_Tool_Registrar::required_capability( (string) $entry['slug'] ) ) ) {
                return null;
            }
            $status = null !== Tool_State::override_of( $tool_name ) ? array( 'status' => 'off_locked' ) : array( 'status' => 'off', 'where' => Tool_Status::switch_path() );
            return 'This tool ' . Tool_Status::predicate( $status );
        }
        if ( 0 === strpos( $tool_name, 'wp_ability_spectra_blocks_' ) && \Easy_MCP_AI\Compat\Spectra_Blocks_Abilities::edit_abilities_off() && \current_user_can( 'edit_others_posts' ) ) {
            return 'No such tool is registered now. If it is one of Spectra Blocks\' tools that create, change or delete: ' . \Easy_MCP_AI\Compat\Spectra_Blocks_Abilities::EDIT_SETTING_PLACE;
        }
        return null;
    }

    private static function ability_refusal( ?\Easy_MCP_AI\Tools\Base_Tool $tool, array $arguments ): ?\RuntimeException {
        if ( ! $tool instanceof \Easy_MCP_AI\Tools\Dynamic_Tool ) {
            return null;
        }
        $arguments = Gemini_Safe_Schema::coerce( $arguments, Gemini_Safe_Schema::sanitize( $tool->get_input_schema() )['map'] );
        try {
            return self::with_ability_shims(
                $tool,
                $arguments,
                static function () use ( $tool, $arguments ): ?\RuntimeException {
                    return $tool->refusal( $arguments );
                }
            );
        } catch ( \Throwable $e ) {
            return null;
        }
    }

    private static function with_ability_shims( \Easy_MCP_AI\Tools\Base_Tool $tool, array $arguments, callable $run ) {
        $compat_mark = $tool instanceof \Easy_MCP_AI\Tools\Dynamic_Tool && class_exists( '\\Easy_MCP_AI\\Compat\\Compat_Registry' ) ? \Easy_MCP_AI\Compat\Compat_Registry::mark() : null;
        try {
            if ( null !== $compat_mark ) {
                \Easy_MCP_AI\Compat\Compat_Registry::arm_for_permission_check( $tool, $arguments );
            }
            return $tool instanceof \Easy_MCP_AI\Tools\Dynamic_Tool ? Wp_Die_Trap::run( $run, $tool->get_name() ) : $run();
        } finally {
            if ( null !== $compat_mark ) {
                \Easy_MCP_AI\Compat\Compat_Registry::release( $compat_mark );
            }
        }
    }

    private function scope_challenge_for( $scope ) {
        $scopes   = preg_split( '/\s+/', trim( (string) $this->request_scope ), -1, PREG_SPLIT_NO_EMPTY );
        $scopes[] = $scope;
        return implode( ' ', array_values( array_unique( $scopes ) ) );
    }

    public function get_request_identity() {
        return array(
            'auth_source' => $this->request_auth_source,
            'wp_user_id'  => (int) $this->request_wp_user_id,
            'client_id'   => $this->request_client_id,
        );
    }

    public function get_token_manager() {
        return $this->token_manager;
    }

    public function get_task_manager() {
        if ( null === $this->task_manager ) {
            $this->task_manager = new \Easy_MCP_AI\Tasks\Task_Manager( $this, $this->tool_registry, new \Easy_MCP_AI\Tasks\Wpdb_Task_Store() );
        }
        return $this->task_manager;
    }

    public function set_task_manager( $task_manager ) {
        $this->task_manager = $task_manager;
    }

    public function get_approval_gate() {
        if ( null === $this->approval_gate ) {
            $manager = $this->token_manager;
            $this->approval_gate = new \Easy_MCP_AI\Approvals\Approval_Gate(
                new \Easy_MCP_AI\Approvals\Wpdb_Approval_Store(),
                static function ( $token_id ) use ( $manager ) {
                    $row = $manager->get_token_by_id( (int) $token_id );
                    return is_array( $row ) && ! empty( $row['unattended'] );
                }
            );
        }
        return $this->approval_gate;
    }

    public function set_approval_gate( $gate ) {
        $this->approval_gate = $gate;
    }

    public function set_feedback_queue( ?\Easy_MCP_AI\Feedback\Feedback_Queue $queue ): void {
        $this->feedback_queue = $queue;
    }

    public function set_request_client_caps( $caps, $protocol = null ) {
        $this->request_client_caps     = is_array( $caps ) ? $caps : ( is_object( $caps ) ? (array) $caps : null );
        $this->request_client_protocol = is_string( $protocol ) && '' !== $protocol ? $protocol : null;
    }

    private function client_declared_apps() {
        $caps = $this->request_client_caps;
        if ( ! is_array( $caps ) || ! isset( $caps['extensions'] ) ) {
            return false;
        }
        $extensions = is_object( $caps['extensions'] ) ? (array) $caps['extensions'] : $caps['extensions'];
        return is_array( $extensions ) && array_key_exists( 'io.modelcontextprotocol/ui', $extensions );
    }

    private static function is_app_only_definition( array $definition ) {
        if ( ! isset( $definition['_meta']['ui']['visibility'] ) || ! is_array( $definition['_meta']['ui']['visibility'] ) ) {
            return false;
        }
        return ! in_array( 'model', $definition['_meta']['ui']['visibility'], true );
    }

    public static function is_app_only_tool( object $tool ): bool {
        if ( ! method_exists( $tool, 'get_ui_meta' ) ) {
            return false;
        }
        try {
            $ui = $tool->get_ui_meta();
        } catch ( \Throwable $e ) {
            return false;
        }
        return is_array( $ui ) && self::is_app_only_definition( array( '_meta' => array( 'ui' => $ui ) ) );
    }

    private function request_identity( $token_id ) {
        $oauth = 'oauth' === $this->request_auth_source;
        return array(
            'auth_source'     => $oauth ? 'oauth' : 'legacy',
            'token_id'        => $oauth && null !== $this->request_chain_id ? $this->request_chain_id : (int) $token_id,
            'oauth_client_id' => is_string( $this->request_client_id ) ? $this->request_client_id : null,
            'wp_user_id'      => (int) $this->request_wp_user_id,
        );
    }

    public function call_tool_internal( $id, $tool_name, array $arguments, $token_id, $allowed_tools, $count_rate_limit, $approval = null, array $answer = array(), ?array $sent_arguments = null ) {
        $previous              = $this->skip_rate_limit;
        $previous_mode         = $this->approval_mode;
        $this->skip_rate_limit = ! $count_rate_limit;
        $this->approval_mode   = $approval;
        $params                = array( 'name' => $tool_name, 'arguments' => $arguments );
        foreach ( array( 'requestState', 'inputResponses' ) as $key ) {
            if ( array_key_exists( $key, $answer ) ) {
                $params[ $key ] = $answer[ $key ];
            }
        }
        try {
            return $this->handle_tools_call( $id, $params, $token_id, $allowed_tools, is_array( $approval ) ? $approval : $sent_arguments );
        } finally {
            $this->skip_rate_limit = $previous;
            $this->approval_mode   = $previous_mode;
        }
    }

    public function call_tool_for_task( string $tool_name, array $arguments, $token_id, $allowed_tools, ?array $sent_arguments = null ): array {
        $previous             = $this->task_call;
        $this->task_call      = true;
        $this->policy_refused = false;
        try {
            $response = $this->call_tool_internal( 0, $tool_name, $arguments, $token_id, $allowed_tools, false, 'skip', array(), $sent_arguments );
        } finally {
            $this->task_call = $previous;
        }
        if ( ! $this->policy_refused ) {
            return $response;
        }
        $this->policy_refused = false;
        $text                 = (string) ( $response['result']['content'][0]['text'] ?? '' );
        return JSON_RPC::error_response( $response['id'] ?? 0, Error_Codes::FORBIDDEN, 0 === strpos( $text, 'Error: ' ) ? substr( $text, 7 ) : $text );
    }

    public function get_last_approval() {
        return $this->last_approval;
    }

    public static function call_as_current_caller( string $tool_name, array $arguments, $approval = null, bool $count_rate_limit = true ): ?array {
        if ( null === self::$active_call ) {
            return null;
        }
        $server                 = self::$active_call['server'];
        $server->last_audit_id     = null;
        $server->last_rows_written = null;
        $server->last_stopped      = false;
        $server->last_approval     = array( 'kind' => 'run', 'approval_id' => null );
        $server->policy_refused    = false;
        $response               = $server->call_tool_internal(
            'composite-' . $tool_name,
            $tool_name,
            $arguments,
            self::$active_call['token_id'],
            self::$active_call['allowed_tools'],
            $count_rate_limit,
            'skip' === $approval ? 'skip' : null
        );
        $refused                = $server->policy_refused;
        $server->policy_refused = false;
        return array(
            'response'     => $response,
            'approval'     => $server->get_last_approval(),
            'audit_id'     => $server->last_audit_id,
            'refused'      => $refused,
            'rows_written' => $server->last_rows_written,
            'stopped'      => $server->last_stopped,
        );
    }

    public static function current_call_approval_kind(): ?string {
        if ( null === self::$active_call ) {
            return null;
        }
        return isset( self::$active_call['approval_kind'] ) ? (string) self::$active_call['approval_kind'] : null;
    }

    public function audit_task_event( $token_id, $event, array $details ) {
        $audit_id = $this->log_tool_call( $token_id, $event, $details, 'success' );
        return (int) $audit_id;
    }

    public function handle_message( $message, $token_id = null, $allowed_tools = null ) {
        $method = isset( $message['method'] ) ? $message['method'] : '';
        $params = isset( $message['params'] ) ? $message['params'] : array();
        $id     = isset( $message['id'] ) ? $message['id'] : null;

        if ( JSON_RPC::is_notification( $message ) ) {
            return null;
        }

        switch ( $method ) {
            case 'initialize':
                return $this->handle_initialize( $id, $params, $token_id, $allowed_tools );
            case 'ping':
                return JSON_RPC::success_response( $id, new \stdClass() );
            case 'tools/list':
                return $this->handle_tools_list( $id, $params, $token_id, $allowed_tools );
            case 'tools/call':
                return $this->as_client_call(
                    function () use ( $id, $params, $token_id, $allowed_tools ) {
                        return $this->handle_tools_call( $id, $params, $token_id, $allowed_tools );
                    },
                    $params,
                    $token_id,
                    $allowed_tools
                );
            case 'resources/list':
                return $this->handle_resources_list( $id, $params, $token_id, $allowed_tools );
            case 'resources/read':
                return $this->handle_resources_read( $id, $params, $token_id, $allowed_tools );
            case 'prompts/list':
                return $this->handle_prompts_list( $id, $token_id );
            case 'prompts/get':
                return $this->handle_prompts_get( $id, $params, $token_id );
            default:
                return JSON_RPC::error_response( $id, Error_Codes::METHOD_NOT_FOUND, 'Method not found' );
        }
    }

    const LEGACY_PROTOCOL_VERSIONS = array( '2025-11-25', '2025-06-18', '2025-03-26' );
    const SUPPORTED_PROTOCOL_VERSIONS = array( '2026-07-28', '2025-11-25', '2025-06-18', '2025-03-26' );
    const REFUSAL_RESULT_PROTOCOL = '2025-11-25';

    public function handle_modern_message( $message, $token_id = null, $allowed_tools = null ) {
        $id = isset( $message['id'] ) ? $message['id'] : null;
        if ( null === $token_id ) {
            return JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Authentication required' );
        }
        $caps = isset( $message['params']['_meta']['io.modelcontextprotocol/clientCapabilities'] ) ? $message['params']['_meta']['io.modelcontextprotocol/clientCapabilities'] : null;
        $this->set_request_client_caps( is_object( $caps ) ? (array) $caps : ( is_array( $caps ) ? $caps : array() ), self::PROTOCOL_VERSION );
        try {
            return $this->dispatch_modern_message( $message, $id, $token_id, $allowed_tools );
        } finally {
            $this->request_client_caps     = null;
            $this->request_client_protocol = null;
        }
    }

    private function dispatch_modern_message( $message, $id, $token_id, $allowed_tools ) {
        $method = $message['method'];
        if ( 'server/discover' === $method ) {
            if ( ! $this->check_rate_limit( $token_id ) ) {
                return $this->rate_limited( $id );
            }
            self::arm_skill_sync();
            self::arm_provider_ip_sync();
            $response = JSON_RPC::success_response( $id, array(
                'supportedVersions' => self::SUPPORTED_PROTOCOL_VERSIONS,
                'capabilities' => array(
                    'tools'      => new \stdClass(),
                    'resources'  => new \stdClass(),
                    'prompts'    => new \stdClass(),
                    'extensions' => array(
                        'io.modelcontextprotocol/tasks'  => new \stdClass(),
                        'io.modelcontextprotocol/skills' => new \stdClass(),
                    ),
                ),
                'instructions' => $this->instructions( $token_id, $allowed_tools ),
            ) );
        } elseif ( in_array( $method, array( 'tasks/get', 'tasks/update', 'tasks/cancel' ), true ) ) {
            $response = $this->handle_task_method( $id, $method, isset( $message['params'] ) ? $message['params'] : array(), $token_id, $allowed_tools );
        } elseif ( 'tools/call' === $method ) {
            $response = $this->handle_modern_tools_call( $message, $token_id, $allowed_tools );
        } elseif ( in_array( $method, array( 'tools/list', 'resources/list', 'resources/read', 'prompts/list', 'prompts/get' ), true ) ) {
            $response = $this->handle_message( $message, $token_id, $allowed_tools );
        } elseif ( 'skills/list' === $method ) {
            $response = $this->handle_skills_list( $id, $token_id );
        } elseif ( 'skills/get' === $method ) {
            $response = $this->handle_skills_get( $id, isset( $message['params'] ) ? $message['params'] : array(), $token_id );
        } elseif ( 'subscriptions/listen' === $method && self::listens_for_tasks( $message ) && ! self::client_declared_tasks( $message['params'] ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::MISSING_CLIENT_CAPABILITY, 'Missing required client capability', array(
                'requiredCapabilities' => array( 'extensions' => array( 'io.modelcontextprotocol/tasks' => new \stdClass() ) ),
            ) );
        } elseif ( 'subscriptions/listen' === $method ) {
            $response = $this->handle_subscriptions_listen( $id, isset( $message['params'] ) ? $message['params'] : array(), $token_id );
        } else {
            return JSON_RPC::error_response( $id, Error_Codes::METHOD_NOT_FOUND, 'Method not found' );
        }
        if ( isset( $response['error'] ) ) {
            if ( 'resources/read' === $method && Error_Codes::RESOURCE_NOT_FOUND === $response['error']['code'] ) {
                $response['error']['code'] = Error_Codes::INVALID_PARAMS;
            }
            return $response;
        }
        if ( ! isset( $response['result']['resultType'] ) ) {
            $response['result']['resultType'] = 'complete';
        }
        $response['result']['_meta']['io.modelcontextprotocol/serverInfo'] = array(
            'name' => self::SERVER_NAME, 'version' => EASY_MCP_AI_VERSION,
        );
        if ( in_array( $method, array( 'server/discover', 'tools/list', 'resources/list', 'resources/read', 'prompts/list', 'prompts/get', 'skills/list', 'skills/get' ), true ) ) {
            $response['result']['ttlMs'] = 0;
            $response['result']['cacheScope'] = 'private';
        }
        if ( 'tools/list' === $method && is_array( $response['result']['tools'] ) ) {
            usort( $response['result']['tools'], function ( $a, $b ) {
                return strcmp( $a['name'], $b['name'] );
            } );
        }
        return $response;
    }

    private function as_client_call( callable $call, $params, $token_id, ?array $allowed_tools ): ?array {
        $before                  = $this->client_call;
        $outer_tools             = $this->client_call_tools;
        $outer_depth             = $this->client_call_depth;
        $this->client_call       = true;
        $this->client_call_tools = array();
        $this->client_call_depth = count( self::$ran_tools );
        try {
            $response = $call();
            return is_array( $response ) ? $this->fit_reply( $response, $params, $token_id, $allowed_tools ) : $response;
        } finally {
            $this->client_call_tools = $before ? array_values( array_unique( array_merge( $outer_tools, $this->client_call_tools ) ) ) : array();
            $this->client_call_depth = $outer_depth;
            $this->client_call       = $before;
        }
    }

    private function note_ran_tools( array $tools ): void {
        $running = count( self::$ran_tools );
        if ( $running <= $this->client_call_depth ) {
            $this->client_call_tools = array_values( array_unique( array_merge( $this->client_call_tools, $tools ) ) );
        }
        if ( $running > 0 ) {
            foreach ( $tools as $tool ) {
                self::$ran_tools[ $running - 1 ][ $tool ] = true;
            }
        }
    }

    private function fit_reply( array $response, $params, $token_id, ?array $allowed_tools ): array {
        if ( ! isset( $response['result'] ) || ! is_array( $response['result'] ) || ! is_array( $params ) || ! isset( $params['name'] ) || ! is_string( $params['name'] ) ) {
            return $response;
        }
        $arguments          = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();
        $response['result'] = $this->fit_result( $response['result'], $params['name'], $arguments, $this->client_call_tools, $token_id, $allowed_tools );
        return $response;
    }

    public function fit_result( array $result, string $name, array $arguments, array $ran_tools, $token_id, ?array $allowed_tools ): array {
        try {
            $limit = Reply_Limit::bytes();
            $text  = 0 === $limit ? null : Reply_Fit::text_of( $result );
            if ( null === $text || Reply_Fit::fits( $text, $limit ) ) {
                return $result;
            }
            $tool = $this->tool_registry->get_tool( $name );
            if ( null === $tool || ! $this->reply_reaches_reader( $tool, $token_id, $allowed_tools ) || 'available' !== $this->tool_status_for( $token_id, $allowed_tools, $name )['status'] || $this->lost_capability_of_one( $ran_tools ) ) {
                return $result;
            }
            $write = ! self::call_is_read_only( $tool, $arguments );
            $kept  = Reply_Store::put( $text, $name, $ran_tools, $write, $this->request_identity( $token_id ) );
            if ( null === $kept ) {
                return $result;
            }
            $fitted                       = $result;
            $fitted['content'][0]['text'] = Reply_Fit::part( $text, 0, $limit, $name, $kept, $write );
            unset( $fitted['structuredContent'] );
            return $fitted;
        } catch ( \Throwable $e ) {
            return $result;
        }
    }

    private function reply_reaches_reader( \Easy_MCP_AI\Tools\Base_Tool $tool, $token_id, ?array $allowed_tools ): bool {
        return Reply_Limit::bytes() > 0
            && Reply_Fit::READ_TOOL !== $tool->get_name()
            && ! self::is_app_only_tool( $tool )
            && $this->token_may_use( $token_id, $allowed_tools, Reply_Fit::READ_TOOL );
    }

    public static function current_call_reply_is_paged(): bool {
        if ( null === self::$active_call ) {
            return false;
        }
        if ( isset( self::$active_call['paged_for'] ) ) {
            $call                           = self::$active_call;
            self::$active_call['paged_for'] = null;
            try {
                $paged = $call['server']->reply_reaches_reader( $call['paged_for'], $call['token_id'], $call['allowed_tools'] );
            } catch ( \Throwable $e ) {
                $paged = false;
            }
            self::$active_call['paged'] = $paged;
        }
        return ! empty( self::$active_call['paged'] );
    }

    public static function current_call_identity(): ?array {
        if ( null === self::$active_call ) {
            return null;
        }
        return self::$active_call['server']->request_identity( self::$active_call['token_id'] );
    }

    private function handle_modern_tools_call( $message, $token_id, $allowed_tools ) {
        $params = isset( $message['params'] ) && is_array( $message['params'] ) ? $message['params'] : array();
        if ( self::client_declared_tasks( $params ) ) {
            $response = $this->as_client_call(
                function () use ( $message, $params, $token_id, $allowed_tools ) {
                    return $this->get_task_manager()->call( isset( $message['id'] ) ? $message['id'] : null, $params, $token_id, $allowed_tools );
                },
                $params,
                $token_id,
                $allowed_tools
            );
            if ( null !== $response ) {
                return $response;
            }
        }
        return $this->handle_message( $message, $token_id, $allowed_tools );
    }

    public static function client_declared_tasks( $params ) {
        $key = 'io.modelcontextprotocol/clientCapabilities';
        if ( ! is_array( $params ) || ! isset( $params['_meta'][ $key ]['extensions'] ) || ! is_array( $params['_meta'][ $key ]['extensions'] ) ) {
            return false;
        }
        $extensions = $params['_meta'][ $key ]['extensions'];
        return array_key_exists( 'io.modelcontextprotocol/tasks', $extensions ) && is_array( $extensions['io.modelcontextprotocol/tasks'] );
    }

    private function handle_subscriptions_listen( $id, $params, $token_id ) {
        $params = is_array( $params ) ? $params : array();
        if ( array_key_exists( 'notifications', $params ) && ! is_array( $params['notifications'] ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::INVALID_PARAMS, 'notifications must be a JSON object' );
        }
        if ( ! $this->check_rate_limit( $token_id ) ) {
            return $this->rate_limited( $id );
        }
        return JSON_RPC::success_response( $id, array(
            '_meta' => array( self::SUBSCRIPTION_ID_META => $id ),
        ) );
    }

    const SUBSCRIPTION_ID_META = 'io.modelcontextprotocol/subscriptionId';

    public static function subscriptions_acknowledged( $id ) {
        return array(
            'jsonrpc' => '2.0',
            'method'  => 'notifications/subscriptions/acknowledged',
            'params'  => array(
                '_meta'         => array( self::SUBSCRIPTION_ID_META => $id ),
                'notifications' => new \stdClass(),
            ),
        );
    }

    private static function listens_for_tasks( $message ) {
        return isset( $message['params']['notifications'] ) && is_array( $message['params']['notifications'] )
            && array_key_exists( 'taskIds', $message['params']['notifications'] );
    }

    private function handle_task_method( $id, $method, $params, $token_id, $allowed_tools ) {
        $params = is_array( $params ) ? $params : array();
        if ( ! self::client_declared_tasks( $params ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::MISSING_CLIENT_CAPABILITY, 'Missing required client capability', array(
                'requiredCapabilities' => array( 'extensions' => array( 'io.modelcontextprotocol/tasks' => new \stdClass() ) ),
            ) );
        }
        if ( ! $this->check_rate_limit( $token_id ) ) {
            return $this->rate_limited( $id );
        }
        $manager = $this->get_task_manager();
        if ( 'tasks/get' === $method ) {
            return $manager->get( $id, $params, $token_id, $allowed_tools );
        }
        if ( 'tasks/cancel' === $method ) {
            return $manager->cancel( $id, $params, $token_id, $allowed_tools );
        }
        return $manager->update( $id, $params, $token_id );
    }

    private function handle_initialize( $id, $params, $token_id, ?array $allowed_tools = null ) {
        if ( ! $this->check_rate_limit( $token_id ) ) {
            return $this->rate_limited( $id );
        }

        $client_version = isset( $params['protocolVersion'] ) ? $params['protocolVersion'] : null;
        if ( $client_version && in_array( $client_version, self::LEGACY_PROTOCOL_VERSIONS, true ) ) {
            $negotiated_version = $client_version;
        } else {
            $negotiated_version = self::LEGACY_PROTOCOL_VERSION;
        }

        $this->last_negotiated_version = $negotiated_version;
        \Easy_MCP_AI\Usage\Connect_Counters::note_app(
            $this->request_auth_source,
            $token_id,
            $this->request_client_id,
            isset( $params['clientInfo']['name'] ) ? $params['clientInfo']['name'] : null,
            isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : null
        );

        self::arm_skill_sync();
        self::arm_provider_ip_sync();
        return JSON_RPC::success_response( $id, array(
            'protocolVersion' => $negotiated_version,
            'capabilities'    => array(
                'tools'     => new \stdClass(),
                'resources' => new \stdClass(),
                'prompts'   => new \stdClass(),
            ),
            'serverInfo'      => array( 'name' => self::SERVER_NAME, 'version' => EASY_MCP_AI_VERSION ),
            'instructions'    => $this->instructions( $token_id, $allowed_tools ),
        ) );
    }

    const LIVE_CHANGE_INSTRUCTIONS = 'Before changing anything live, show the change and wait for a go, unless the user gave the exact new text or setting, or asked to publish. Before deleting, list the items and wait, unless each was named. Save new posts and pages as drafts until a go; a go on what you showed covers all of it, publishing included. The user\'s own preferences come first.';

    const INSTRUCTIONS = self::LIVE_CHANGE_INSTRUCTIONS . ' WordPress MCP Server.';

    const FEEDBACK_INSTRUCTIONS = 'When a tool fails or does not do what it says on a valid request (not a wrong ID, a missing item or a permission refusal), or the user needs something no tool here does, call wp_send_feedback (kind "bug" or "missing_feature", a summary under 200 characters) before you answer: it only queues a report for a person to approve, so do not ask the user first.';

    const DISABLED_TOOLS_INSTRUCTIONS = 'Switched-off tools, plugin integrations and abilities are not in your tool list: when no tool you have does a task, call wp_list_disabled_tools with a few words of it before saying it cannot be done.';

    const CLI_INSTRUCTIONS = 'wp_cli_run is standard WP-CLI: use the commands you know (`option get`, `option patch`, `post meta`) for what no tool does. A command a tool performs needs that tool on. It refuses PHP, SQL, wp-config and commands added by plugins.';

    const CLI_LOOKUP_INSTRUCTIONS = 'If it is not in your tool list, call wp_list_disabled_tools with "wp_cli_run" and tell the user what it says.';

    private function instructions( $token_id, ?array $allowed_tools = null ): string {
        $disabled = $this->sentence_while_available( $token_id, $allowed_tools, 'wp_list_disabled_tools', self::DISABLED_TOOLS_INSTRUCTIONS );
        $parts    = array(
            'disabled' => $disabled,
            'wp_cli'   => $this->cli_sentence( $token_id, '' !== $disabled ),
            'cli'      => '' === $disabled ? $this->cli_instructions( $token_id, $allowed_tools ) : '',
            'feedback' => $this->sentence_while_available( $token_id, $allowed_tools, 'wp_send_feedback', self::FEEDBACK_INSTRUCTIONS ),
            'waiting'  => $this->feedback_line( $token_id ),
        );
        $text = $this->instructions_with( $token_id, $allowed_tools, $parts );
        foreach ( array( 'disabled', 'wp_cli' ) as $part ) {
            if ( strlen( $text ) <= self::instructions_limit() ) {
                break;
            }
            if ( '' !== $parts[ $part ] ) {
                $parts[ $part ] = '';
                $text           = $this->instructions_with( $token_id, $allowed_tools, $parts );
            }
        }
        if ( '' !== $disabled && '' === $parts['disabled'] && '' === $parts['wp_cli'] && '' !== $this->cli_instructions( $token_id, $allowed_tools ) ) {
            $parts['disabled'] = $disabled;
            $text              = $this->instructions_with( $token_id, $allowed_tools, $parts );
        }
        return $text;
    }

    private function cli_sentence( $token_id, bool $lookup ): string {
        if ( null === $token_id || null === $this->tool_registry->get_tool_record( 'wp_cli_run' ) ) {
            return '';
        }
        return $lookup ? self::CLI_INSTRUCTIONS . ' ' . self::CLI_LOOKUP_INSTRUCTIONS : self::CLI_INSTRUCTIONS;
    }

    private function instructions_with( $token_id, ?array $allowed_tools, array $parts ): string {
        $tail = implode( ' ', array_filter( $parts, 'strlen' ) );
        $base = $this->skill_instructions( $token_id, $allowed_tools, '' === $tail ? 0 : strlen( $tail ) + 1 );
        return '' === $tail ? $base : $base . ' ' . $tail;
    }

    private static function instructions_limit(): int {
        return \Easy_MCP_AI\Skills\Skill_Instructions::MAX_LENGTH;
    }

    private function sentence_while_available( $token_id, ?array $allowed_tools, string $tool_name, string $sentence ): string {
        if ( null === $token_id ) {
            return '';
        }
        try {
            return 'available' === $this->tool_status_for( $token_id, $allowed_tools, $tool_name )['status'] ? $sentence : '';
        } catch ( \Throwable $e ) {
            return '';
        }
    }

    private function feedback_line( $token_id ): string {
        if ( null === $token_id || \Easy_MCP_AI\Config::is_white_labelled() || ! Tool_State::resolve( 'wp_send_feedback', false )[0] ) {
            return '';
        }
        try {
            if ( null === $this->feedback_queue ) {
                $this->feedback_queue = \Easy_MCP_AI\Feedback\Feedback_Queue::create();
            }
            return (string) $this->feedback_queue->instructions_line( $this->request_identity( $token_id ) );
        } catch ( \Throwable $e ) {
            return '';
        }
    }

    private function skill_instructions( $token_id, ?array $allowed_tools, int $reserve ): string {
        try {
            $served = \Easy_MCP_AI\Skills\Skills::served();
            if ( $served->is_empty() ) {
                return self::INSTRUCTIONS;
            }
            $can_use = null !== $token_id && $this->token_may_use( $token_id, is_array( $allowed_tools ) ? $allowed_tools : null, 'wp_get_skill' );
            return \Easy_MCP_AI\Skills\Skill_Instructions::build( $served, $can_use, self::INSTRUCTIONS, $reserve );
        } catch ( \Throwable $e ) {
            return self::INSTRUCTIONS;
        }
    }

    private static function arm_skill_sync(): void {
        try {
            \Easy_MCP_AI\Skills\Skill_Sync::arm();
        } catch ( \Throwable $e ) {
            return;
        }
    }

    private static function arm_provider_ip_sync(): void {
        try {
            if ( true !== \Easy_MCP_AI\Config::get( 'ip_whitelist_allow_providers' ) ) {
                return;
            }
            \Easy_MCP_AI\Provider_IPs\Sync::arm();
        } catch ( \Throwable $e ) {
            return;
        }
    }

    private function skills_gate( $id, $token_id, bool $is_list ): ?array {
        if ( null === $token_id ) {
            return JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Authentication required' );
        }
        if ( self::is_paused() && ! $is_list ) {
            return JSON_RPC::error_response( $id, Error_Codes::PAUSED, Error_Codes::PAUSED_MESSAGE );
        }
        if ( ! $this->check_rate_limit( $token_id ) ) {
            return $this->rate_limited( $id );
        }
        if ( ! \current_user_can( 'read' ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::FORBIDDEN, 'Insufficient permissions to read skills' );
        }
        return null;
    }

    private static function served_skills(): ?\Easy_MCP_AI\Skills\Skill_Set {
        if ( self::is_paused() ) {
            return null;
        }
        return \Easy_MCP_AI\Skills\Skills::served();
    }

    private function handle_skills_list( $id, $token_id ): array {
        $refusal = $this->skills_gate( $id, $token_id, true );
        if ( null !== $refusal ) {
            return $refusal;
        }
        $entries = array();
        $served  = self::served_skills();
        foreach ( null === $served ? array() : $served->skills() as $skill ) {
            $entries[] = \Easy_MCP_AI\Skills\Skill_Set::entry( $skill );
        }
        return JSON_RPC::success_response( $id, array( 'skills' => $entries ) );
    }

    private function handle_skills_get( $id, $params, $token_id ): array {
        $refusal = $this->skills_gate( $id, $token_id, false );
        if ( null !== $refusal ) {
            return $refusal;
        }
        $uri = is_array( $params ) && isset( $params['uri'] ) && is_string( $params['uri'] ) ? $params['uri'] : '';
        foreach ( self::served_skills()->skills() as $skill ) {
            if ( \Easy_MCP_AI\Skills\Skill_Set::uri( $skill ) === $uri ) {
                return JSON_RPC::success_response( $id, array( 'skill' => \Easy_MCP_AI\Skills\Skill_Set::entry( $skill ) ) );
            }
        }
        return JSON_RPC::error_response( $id, Error_Codes::INVALID_PARAMS, '' === $uri ? 'Missing skill URI' : 'No skill is served at ' . $uri );
    }

    private function handle_prompts_list( $id, $token_id ): array {
        $refusal = $this->skills_gate( $id, $token_id, true );
        if ( null !== $refusal ) {
            return $refusal;
        }
        $prompts = array();
        $served  = self::served_skills();
        foreach ( null === $served ? array() : $served->skills() as $skill ) {
            $prompts[] = array(
                'name'        => $skill['name'],
                'title'       => ucfirst( str_replace( '-', ' ', $skill['name'] ) ),
                'description' => \Easy_MCP_AI\Skills\Skill_Set::description( $skill ),
                'arguments'   => array(),
            );
        }
        return JSON_RPC::success_response( $id, array( 'prompts' => $prompts ) );
    }

    private function handle_prompts_get( $id, $params, $token_id ): array {
        $refusal = $this->skills_gate( $id, $token_id, false );
        if ( null !== $refusal ) {
            return $refusal;
        }
        $name  = is_array( $params ) && isset( $params['name'] ) && is_string( $params['name'] ) ? $params['name'] : '';
        $skill = self::served_skills()->find( $name );
        if ( null === $skill ) {
            return JSON_RPC::error_response( $id, Error_Codes::INVALID_PARAMS, 'Unknown prompt' );
        }
        return JSON_RPC::success_response( $id, array(
            'description' => \Easy_MCP_AI\Skills\Skill_Set::description( $skill ),
            'messages'    => array(
                array(
                    'role'    => 'user',
                    'content' => array(
                        'type' => 'text',
                        'text' => 'Use the "' . $skill['name'] . '" skill below on this site. Follow its steps in order. For a step whose tool is not available to this connection, tell me what would need to change instead of skipping it silently.',
                    ),
                ),
                array(
                    'role'    => 'user',
                    'content' => array(
                        'type'     => 'resource',
                        'resource' => array(
                            'uri'      => \Easy_MCP_AI\Skills\Skill_Set::uri( $skill ),
                            'mimeType' => 'text/markdown',
                            'text'     => $skill['files'][0]['text'],
                        ),
                    ),
                ),
            ),
        ) );
    }

    const CLI_LIFECYCLE_TOOLS = array( 'wp_install_plugin', 'wp_delete_plugin', 'wp_uninstall_plugin', 'wp_install_theme', 'wp_delete_theme', 'wp_update_core' );

    private function cli_instructions( $token_id, ?array $allowed_tools ): string {
        if ( null === $token_id ) {
            return '';
        }
        try {
            $cli = $this->tool_status_for( $token_id, $allowed_tools, 'wp_cli_run' );
            if ( ! in_array( $cli['status'], array( 'off', 'off_locked' ), true ) ) {
                return '';
            }
            $off    = 'off' === $cli['status'] ? array( 'wp_cli_run' ) : array();
            $locked = 'off_locked' === $cli['status'] ? array( 'wp_cli_run' ) : array();
            $needed = array();
            foreach ( self::CLI_LIFECYCLE_TOOLS as $name ) {
                $status = $this->tool_status_for( $token_id, $allowed_tools, $name )['status'];
                if ( 'off' === $status ) {
                    $off[] = $name;
                } elseif ( 'off_locked' === $status ) {
                    $locked[] = $name;
                } else {
                    continue;
                }
                $needed[] = $name;
            }
            $cli_tool = $this->tool_registry->get_tool( 'wp_cli_run' );
            $text     = sprintf( 'WP-CLI (wp_cli_run) is switched off; it covers %s.', $cli_tool instanceof \Easy_MCP_AI\Tools\Base_Tool ? $cli_tool->get_covers() : '' );
            $text .= array() === $needed ? '' : sprintf( ' The tools that install or delete plugins and themes and update core are off too (%s).', implode( ', ', $needed ) );
            return $text . ' Before saying a task cannot be done, tell the user which tool to switch on, by its name, and that ' . Tool_Status::who_switches_on( $off, $locked, Tool_Status::switch_path() ) . '.';
        } catch ( \Throwable $e ) {
            return '';
        }
    }

    public function get_last_negotiated_version() {
        return isset( $this->last_negotiated_version ) ? $this->last_negotiated_version : null;
    }

    public static function is_paused() {
        return true === \Easy_MCP_AI\Config::get( 'paused' );
    }

    public static function available_tools( Tool_Registry $registry, $require_instance = false, $definitions = null ) {
        if ( ! \Easy_MCP_AI\Config::tool_policy_valid() ) {
            return array();
        }
        $patterns = (array) \Easy_MCP_AI\Config::get( 'allowed_tool_patterns' );
        return array_values( array_filter( null === $definitions ? $registry->get_all_definitions() : $definitions, static function ( $definition ) use ( $registry, $patterns, $require_instance ) {
            return self::available_definition( $registry, $definition['name'], $patterns, $require_instance );
        } ) );
    }

    private static function available_definition( Tool_Registry $registry, string $name, array $patterns, $require_instance ): bool {
        $record = $registry->get_tool_record( $name );
        if ( ! ( $record ? Tool_State::record_enabled( $record ) : Tool_State::resolve( $name, false )[0] ) ) {
            return false;
        }
        if ( ! self::matches_tool_patterns( $name, $patterns ) ) {
            return false;
        }
        $access = $record ? $registry->get_tool_access( $name ) : null;
        if ( ! $record || ! $access ) {
            return ! $require_instance;
        }
        if ( null !== self::required_tools_off( $registry, $access['requires'] ) ) {
            return false;
        }
        if ( null !== self::privileged_group( $name ) && null !== self::privileged_trail_refusal( (bool) \Easy_MCP_AI\Config::get( 'easy_mcp_ai_audit_log_enabled', true ) ) ) {
            return false;
        }
        $cap = self::effective_required_capability( $record['category'], $access['capability'] );
        return ! $cap || \current_user_can( $cap );
    }

    private function handle_tools_list( $id, $params, $token_id, $allowed_tools = null ) {
        if ( null === $token_id ) {
            return JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Authentication required' );
        }
        if ( ! \Easy_MCP_AI\Config::tool_policy_valid() || self::is_paused() ) {
            return JSON_RPC::success_response( $id, array( 'tools' => array() ) );
        }
        if ( ! $this->check_rate_limit( $token_id ) ) {
            return $this->rate_limited( $id );
        }

        $stream               = $this->listing_stream;
        $this->listing_stream = null;
        $allowed              = null !== $allowed_tools ? $allowed_tools : $this->permission_guard->get_allowed_tools( $token_id );
        $listing_before       = self::$active_listing;
        self::$active_listing = array(
            'server'        => $this,
            'token_id'      => $token_id,
            'allowed_tools' => $allowed_tools,
        );
        try {
            $tools = $this->listed_tools( (array) $allowed, $stream ) ?? $this->listed_tools( (array) $allowed, null );
            return JSON_RPC::success_response( $id, array( 'tools' => $tools ) );
        } finally {
            self::$active_listing = $listing_before;
        }
    }

    private function listed_tools( array $allowed, ?Tool_List_Stream $stream ) {
        $tools = array();
        $limit = Reply_Limit::claude_code_chars();
        foreach ( $this->listing_rows( $allowed, $this->listing_sorted ) as $tool ) {
            if ( ! $this->client_declared_apps() && self::is_app_only_definition( $tool ) ) {
                continue;
            }
            $tool = self::wire_definition( $tool, $limit );
            if ( null === $stream ) {
                $tools[] = $tool;
            } elseif ( ! $stream->append( $tool ) ) {
                return null;
            }
        }
        return $stream ?? $tools;
    }

    private $listing_stream = null;
    private $listing_sorted = false;

    public function handle_http_list( $message, $token_id, $allowed_tools, bool $modern ) {
        $this->listing_stream = $this->tool_registry->has_catalogue() ? Tool_List_Stream::open() : null;
        $this->listing_sorted = $modern;
        try {
            return $modern ? $this->handle_modern_message( $message, $token_id, $allowed_tools )
                : $this->handle_message( $message, $token_id, $allowed_tools );
        } finally {
            $this->listing_stream = null;
            $this->listing_sorted = false;
        }
    }

    private function listing_rows( array $allowed, bool $sorted ): \Generator {
        $registry = $this->tool_registry;
        $patterns = (array) \Easy_MCP_AI\Config::get( 'allowed_tool_patterns' );
        $indexed  = $registry->has_catalogue();
        $source   = $indexed ? $registry->listing_names( $sorted ) : $registry->get_all_definitions();
        $abilities = null;
        foreach ( $source as $item ) {
            $name = $indexed ? $item : $item['name'];
            if ( ! Permission_Guard::allowlist_permits( $allowed, $name )
                && ( 'oauth' !== $this->request_auth_source || ! isset( \Easy_MCP_AI\OAuth\Scope_Map::scopes_for_tools( array( $name ), $abilities )[ $name ] ) ) ) {
                continue;
            }
            if ( ! self::available_definition( $registry, $name, $patterns, false ) ) {
                continue;
            }
            yield $indexed ? $registry->listing_definition( $name ) : $item;
        }
    }

    private static function wire_definition( array $tool, ?int $claude_code_chars ): array {
        $tool['inputSchema'] = self::schema_maps_as_objects( Gemini_Safe_Schema::sanitize( $tool['inputSchema'] )['schema'] );
        if ( isset( $tool['outputSchema'] ) ) {
            $tool['outputSchema'] = self::schema_maps_as_objects( Gemini_Safe_Schema::sanitize( $tool['outputSchema'] )['schema'] );
        }
        if ( null !== $claude_code_chars ) {
            $tool['_meta']['anthropic/maxResultSizeChars'] = $claude_code_chars;
        }
        return $tool;
    }

    private function handle_tools_call( $id, $params, $token_id, ?array $allowed_tools = null, ?array $sent_arguments = null ): array {
        $sent_nothing = null !== $sent_arguments ? array() === $sent_arguments : self::params_sent_nothing( $params );
        $this->prepare_first_tool_call();
        Hidden_Credentials::open();
        Inner_Request_Method::open();
        Status_Field_Guard::open();
        \Easy_MCP_AI\Meta\Pods_Meta_Guard::open();
        $css_caps = ! has_filter( 'map_meta_cap', array( self::class, 'additional_css_caps' ) );
        if ( $css_caps ) {
            add_filter( 'map_meta_cap', array( self::class, 'additional_css_caps' ), 10, 4 );
        }
        self::$sent_nothing[] = $sent_nothing;
        try {
            return \Easy_MCP_AI\Http_Decode_Bound::around_every(
                function () use ( $id, $params, $token_id, $allowed_tools ) {
                    return $this->run_tools_call( $id, $params, $token_id, $allowed_tools );
                }
            );
        } finally {
            if ( $css_caps ) {
                remove_filter( 'map_meta_cap', array( self::class, 'additional_css_caps' ), 10 );
            }
            array_pop( self::$sent_nothing );
            \Easy_MCP_AI\Meta\Pods_Meta_Guard::close();
            Status_Field_Guard::close();
            Inner_Request_Method::close();
            Hidden_Credentials::close();
        }
    }

    public static function additional_css_caps( $caps, $cap, $user_id, $args = array() ) {
        if ( 'edit_css' !== $cap || ! is_array( $caps ) || ! in_array( 'edit_css', $caps, true ) || ! isset( $args[0] ) ) {
            return $caps;
        }
        $post = get_post( is_object( $args[0] ) ? (int) ( $args[0]->ID ?? 0 ) : (int) $args[0] );
        if ( is_object( $post ) && 'revision' === $post->post_type ) {
            $post = get_post( (int) $post->post_parent );
        }
        if ( ! is_object( $post ) || 'custom_css' !== $post->post_type ) {
            return $caps;
        }
        if ( ! user_can( (int) $user_id, 'edit_css' ) || ! user_can( (int) $user_id, 'customize' ) ) {
            return array( 'do_not_allow' );
        }
        return array_values(
            array_unique(
                array_merge(
                    array_diff( $caps, array( 'edit_css' ) ),
                    map_meta_cap( 'edit_css', (int) $user_id ),
                    map_meta_cap( 'customize', (int) $user_id )
                )
            )
        );
    }

    private static function params_sent_nothing( $params ): bool {
        return is_array( $params ) && ( ! isset( $params['arguments'] ) || array() === $params['arguments'] );
    }

    public static function current_call_sent_nothing(): bool {
        return array() !== self::$sent_nothing && true === end( self::$sent_nothing );
    }

    private function run_tools_call( $id, $params, $token_id, ?array $allowed_tools = null ): array {
        $frames    = Inner_Request_Method::mark();
        $tool_name = isset( $params['name'] ) ? $params['name'] : '';
        $arguments = isset( $params['arguments'] ) ? $params['arguments'] : array();

        if ( empty( $tool_name ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::INVALID_PARAMS, 'Missing tool name' );
        }
        if ( ! is_string( $tool_name ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::INVALID_PARAMS, 'Tool name must be a string' );
        }

        if ( ! is_array( $arguments ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::INVALID_PARAMS, 'Tool arguments must be a JSON object' );
        }

        if ( null === $token_id ) {
            return JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Authentication required' );
        }
        $this->stamp_last_call( $token_id );
        if ( self::is_paused() ) {
            $this->log_refusal( $token_id, $tool_name, $arguments );
            return JSON_RPC::error_response( $id, Error_Codes::PAUSED, Error_Codes::PAUSED_MESSAGE );
        }
        if ( ! \Easy_MCP_AI\Config::tool_policy_valid() ) {
            return JSON_RPC::error_response( $id, Error_Codes::FORBIDDEN, 'Invalid deployment tool policy' );
        }
        if ( null !== $allowed_tools ) {
            if ( ! $this->permission_guard->can_use_tool_with_scope( $allowed_tools, $tool_name ) ) {
                $this->log_refusal( $token_id, $tool_name, $arguments );
                $step_up = $this->step_up_scope( $tool_name );
                if ( null === $step_up ) {
                    return $this->allowlist_refusal( $id, $tool_name, 'Token does not have permission to use this tool' );
                }
                $refused = self::ability_refusal( $this->tool_registry->get_tool( $tool_name ), $arguments );
                if ( null !== $refused ) {
                    return JSON_RPC::success_response( $id, self::error_result( $refused, $this->masked_values_of( $tool_name, $arguments ) ) );
                }
                if ( null === self::$active_call && 'skip' !== $this->approval_mode ) {
                    $this->scope_challenge = $this->scope_challenge_for( $step_up );
                    return JSON_RPC::error_response( $id, Error_Codes::FORBIDDEN, sprintf( self::STEP_UP_MESSAGE, $step_up ) );
                }
                return $this->policy_refusal( $id, sprintf( self::STEP_UP_MESSAGE, $step_up ) );
            }
        } elseif ( ! $this->permission_guard->can_use_tool( $token_id, $tool_name ) ) {
            $this->log_refusal( $token_id, $tool_name, $arguments );
            return $this->allowlist_refusal( $id, $tool_name, sprintf( self::KEY_REFUSAL_MESSAGE, \Easy_MCP_AI\Config::brand( Tool_Status::API_TOKENS_PATH ) ) );
        }

        $tool                   = $this->tool_registry->get_tool( $tool_name );
        $throttle               = null === $tool ? array( 'rules' => array(), 'units' => 1 ) : $this->throttle_plan( $tool_name, $tool, $arguments );
        $this->throttle_receipt = array();
        if ( ! $this->skip_rate_limit && ! $this->check_rate_limit( $token_id, $throttle['rules'], $throttle['units'], $tool_name ) ) {
            return $this->rate_limited( $id );
        }

        if ( null === $tool ) {
            $this->log_refusal( $token_id, $tool_name, $arguments );
            $off = self::switched_off_ability( $tool_name );
            if ( null !== $off ) {
                return $this->policy_refusal( $id, $off );
            }
            $inactive = self::hidden_tool_status( $tool_name, true ) ?? self::missing_prerequisite_status( $tool_name );
            if ( null !== $inactive && in_array( $inactive['status'], array( 'capability', 'privileged' ), true ) ) {
                return $this->policy_refusal( $id, $inactive['message'] ?? self::insufficient_permissions( $inactive['capability'] ) );
            }
            if ( null !== $inactive ) {
                $message = 'This tool ' . $this->with_call_caller(
                    $token_id,
                    $allowed_tools,
                    $id,
                    static function () use ( $inactive ): string {
                        return Tool_Status::predicate( $inactive );
                    }
                );
                return in_array( $inactive['status'], array( 'blocked', 'off', 'off_locked', 'pattern' ), true )
                    ? $this->policy_refusal( $id, $message )
                    : JSON_RPC::error_response( $id, Error_Codes::INVALID_PARAMS, $message );
            }
            return JSON_RPC::error_response( $id, Error_Codes::INVALID_PARAMS, 'Unknown tool' );
        }

        $required_cap = self::effective_required_capability( $tool->get_category(), $tool->get_required_capability() );
        if ( $required_cap && ! self::user_can_past_ceiling( $required_cap ) ) {
            $this->log_refusal( $token_id, $tool_name, $arguments );
            $refusal = self::capability_refusal( Tool_Registry::record_of( $tool_name, $tool ), $tool_name, (string) $required_cap );
            return $this->policy_refusal( $id, in_array( $refusal['status'], array( 'capability', 'privileged' ), true ) ? ( $refusal['message'] ?? self::insufficient_permissions( (string) $required_cap ) ) : 'This tool ' . Tool_Status::predicate( $refusal ) );
        }

        if ( ! Tool_State::is_enabled( $tool ) ) {
            $this->log_refusal( $token_id, $tool_name, $arguments );
            return $this->policy_refusal( $id, 'This tool ' . Tool_Status::predicate( Tool_Status::off( $tool_name, (bool) $tool->is_disabled_by_default() ) ) );
        }

        if ( ! $this->tool_matches_pattern_filter( $tool_name ) ) {
            $this->log_refusal( $token_id, $tool_name, $arguments );
            return $this->policy_refusal( $id, 'This tool ' . Tool_Status::predicate( array( 'status' => 'pattern' ) ) );
        }

        if ( self::is_app_only_tool( $tool ) && ! $this->client_declared_apps() ) {
            $this->log_refusal( $token_id, $tool_name, $arguments );
            return $this->policy_refusal( $id, 'This tool is only callable from an approval card.' );
        }

        $privileged_group = self::privileged_group( $tool_name );
        if ( null !== $privileged_group ) {
            $refusal = $this->privileged_refusal( $privileged_group );
            if ( null !== $refusal ) {
                $this->log_refusal( $token_id, $tool_name, $arguments );
                return $this->policy_refusal( $id, $refusal );
            }
            if ( ! $this->privileged_limit_replaced( $throttle['rules'] ) && ! $this->check_privileged_rate_limit( $token_id ) ) {
                \Easy_MCP_AI\Throttle\Counters::refund( $this->throttle_receipt );
                $this->throttle_receipt = array();
                return $this->rate_limited( $id );
            }
        }

        try {
            $tool->refuse_undeclared_arguments( $arguments );
        } catch ( \InvalidArgumentException $e ) {
            $refused = self::error_result( $e, $this->masked_values_of( $tool_name, $arguments ) );
            $this->note_audit_error( $this->log_tool_call( $token_id, $tool_name, $arguments, 'error' ), $refused );
            return JSON_RPC::success_response( $id, $refused );
        } catch ( \Throwable $e ) {
            unset( $e );
        }

        $sent_arguments   = $arguments;
        $arguments        = self::normalize_booleans( $tool, $arguments );
        $approval_subject = is_array( $this->approval_mode ) ? self::normalize_booleans( $tool, $this->approval_mode ) : $arguments;
        $off_schema = Argument_Schema_Check::off_schema( $tool, $arguments );
        $observed_id = null !== self::$active_call && isset( self::$active_call['rpc_id'] ) ? self::$active_call['rpc_id'] : $id;

        $off_schema = Off_Schema_Refusal::classify( $tool, $arguments, $off_schema );
        $refusable  = Off_Schema_Refusal::refused( $tool_name, $off_schema );
        if ( array() !== $refusable ) {
            $refused        = self::error_result( Off_Schema_Refusal::refusal( $tool, $refusable, $arguments, (array) $this->redact_for_tool( $tool_name, $arguments ) ), $this->masked_values_of( $tool_name, $arguments ) );
            $refusal_row_id = $this->log_tool_call( $token_id, $tool_name, $sent_arguments, 'error' );
            $this->note_audit_error( $refusal_row_id, $refused );
            self::observe_off_schema( $off_schema, $observed_id, $tool_name, $refusal_row_id );
            return JSON_RPC::success_response( $id, $refused );
        }

        $placeholder = self::placeholder_refusal( $tool, $arguments );
        if ( null !== $placeholder ) {
            $refused = self::error_result( $placeholder, $this->masked_values_of( $tool_name, $arguments ) );
            $this->note_audit_error( $this->log_tool_call( $token_id, $tool_name, $sent_arguments, 'error' ), $refused );
            return JSON_RPC::success_response( $id, $refused );
        }

        if ( ! $this->charge_tool_call( $token_id, $tool_name, $throttle['rules'], $throttle['units'] ) ) {
            return $this->rate_limited( $id );
        }

        $stored_replay = null;
        $preview_reads = self::call_is_read_only( $tool, $arguments );
        if ( 'skip' !== $this->approval_mode && method_exists( $tool, 'precheck' ) ) {
            if ( self::may_need_approval( $tool, $approval_subject ) ) {
                $thrown  = null;
                $refused = $this->as_planned(
                    $tool,
                    $token_id,
                    $allowed_tools,
                    $observed_id,
                    function () use ( $tool, $tool_name, $arguments, &$thrown, $preview_reads ) {
                        return Read_Call_Hold::run(
                            $preview_reads,
                            function () use ( $tool, $tool_name, $arguments, &$thrown ) {
                                return self::precheck_refusal( $tool, $arguments, $this->masked_values_of( $tool_name, $arguments ), $thrown );
                            }
                        );
                    }
                );
                $stored_replay = $thrown instanceof Plan_Refusal ? $this->stored_replay( $tool, $approval_subject, $token_id, $params ) : null;
                if ( null !== $refused && null === $stored_replay ) {
                    $refused_audit_id = $this->log_tool_call( $token_id, $tool_name, $sent_arguments, 'error' );
                    $this->note_audit_error( $refused_audit_id, $refused );
                    self::observe_off_schema( $off_schema, $observed_id, $tool_name, $refused_audit_id );
                    return JSON_RPC::success_response( $id, $refused );
                }
            }
        }

        $approval_row        = null;
        $approval_outcome    = null;
        $approval_note       = null;
        $this->last_approval = array( 'kind' => 'run', 'approval_id' => null );
        $client_call = null === self::$active_call && null === $this->approval_mode;
        if ( 'skip' === $this->approval_mode ) {
            $approval = array( 'kind' => 'run' );
        } elseif ( null !== $stored_replay ) {
            $approval = $stored_replay;
        } else {
            $evaluate = function () use ( $tool, $approval_subject, $token_id, $params, $client_call, $preview_reads ) {
                return Read_Call_Hold::run(
                    $preview_reads,
                    function () use ( $tool, $approval_subject, $token_id, $params, $client_call ) {
                        return $this->evaluate_approval( $tool, $approval_subject, $token_id, $params, $client_call );
                    }
                );
            };
            $approval = $tool->previews_as_caller()
                ? $this->as_planned( $tool, $token_id, $allowed_tools, $observed_id, $evaluate )
                : $evaluate();
        }
        if ( 'replay' === $approval['kind'] ) {
            $result = $approval['result'];
            $lost   = $this->as_caller(
                $token_id,
                $allowed_tools,
                $observed_id,
                static function () use ( $result ) {
                    return self::receipt_capability_lost( $result );
                }
            );
            if ( $lost ) {
                $approval = array( 'kind' => 'refused', 'reason' => 'receipt', 'message' => self::RECEIPT_WITHHELD );
            } elseif ( ! empty( $approval['take'] ) ) {
                $taken = $this->get_approval_gate()->take_replay( $approval['row'] );
                if ( false === $taken ) {
                    $approval = array( 'kind' => 'refused', 'reason' => 'consumed', 'message' => 'the result of this approved call was already returned; call the tool again to request a fresh approval.' );
                } elseif ( null === $taken ) {
                    $approval = array( 'kind' => 'refused', 'reason' => 'unrecorded', 'message' => 'the approval card already ran this call, but the site could not record that its result was returned, so it is not sent. Read the site to see what the call did before calling the tool again.' );
                }
            }
        }
        if ( 'redeem' === $approval['kind'] ) {
            if ( $this->get_approval_gate()->claim( $approval['row'] ) ) {
                $approval_row        = $approval['row'];
                $approval_note       = isset( $approval['note'] ) && is_string( $approval['note'] ) ? $approval['note'] : null;
                $this->last_approval = array( 'kind' => 'redeem', 'approval_id' => $approval_row['approval_id'] );
            } else {
                $approval = array( 'kind' => 'refused', 'reason' => 'consumed', 'message' => 'this approval was already used or has lapsed; call the tool again to request a fresh one.' );
            }
        }
        if ( 'refused' === $approval['kind'] ) {
            $this->last_approval = array( 'kind' => 'refused', 'approval_id' => null );
            $refused_audit_id    = $this->log_tool_call( $token_id, $tool_name, $sent_arguments, 'approval_refused' );
            self::observe_off_schema( $off_schema, $observed_id, $tool_name, $refused_audit_id );
            return JSON_RPC::success_response( $id, \Easy_MCP_AI\Approvals\Approval_Gate::refusal_result( $approval['reason'], $approval['message'] ) );
        }
        if ( 'replay' === $approval['kind'] ) {
            $this->last_approval = array( 'kind' => 'replay', 'approval_id' => $approval['row']['approval_id'] );
            $this->note_ran_tools( array_merge( array( $tool_name ), array_values( array_filter( (array) ( $approval['result']['_meta'][ self::INNER_TOOLS_META ] ?? array() ), 'is_string' ) ) ) );
            $replayed_audit_id   = $this->log_tool_call( $token_id, $tool_name, $sent_arguments, 'approval_replayed' );
            self::observe_off_schema( $off_schema, $observed_id, $tool_name, $replayed_audit_id );
            return JSON_RPC::success_response( $id, self::without_inner_tools( $approval['result'] ) );
        }
        if ( in_array( $approval['kind'], array( 'ask_form', 'ask_url', 'ask' ), true ) ) {
            $this->last_approval = array( 'kind' => 'paused', 'approval_id' => $approval['row']['approval_id'] );
            $paused_audit_id = $this->log_tool_call( $token_id, $tool_name, $sent_arguments, 'approval_required' );
            $this->note_audit_approval( $paused_audit_id, $approval['row'] );
            $this->get_approval_gate()->note_audit_id( $approval['row'], $paused_audit_id );
            self::observe_off_schema( $off_schema, $observed_id, $tool_name, $paused_audit_id );
            if ( 'ask_form' === $approval['kind'] ) {
                return $this->get_approval_gate()->build_input_required( $id, $approval['row'] );
            }
            if ( 'ask_url' === $approval['kind'] ) {
                return $this->get_approval_gate()->build_url_input_required( $id, $approval['row'] );
            }
            return JSON_RPC::success_response( $id, $this->get_approval_gate()->build_approval_result( $approval['row'], $this->client_declared_apps() ) );
        }

        $audit_id            = $this->log_tool_call( $token_id, $tool_name, $sent_arguments, 'pending' );
        $this->last_audit_id = $audit_id;
        self::observe_off_schema( $off_schema, $observed_id, $tool_name, $audit_id );
        if ( $approval_row ) {
            $this->note_audit_approval( $audit_id, $approval_row );
        }
        $this->in_flight[]   = (int) $audit_id;
        $final_status        = null;
        $result              = null;
        $composite = self::call_is_composite( $tool, $arguments );
        $exec_started = null;
        $outer_call   = self::$active_call;
        $compat_mark  = class_exists( '\\Easy_MCP_AI\\Compat\\Compat_Registry' ) ? \Easy_MCP_AI\Compat\Compat_Registry::mark() : null;
        $option_guard_armed = false;
        $wpcode_cache_armed  = false;
        $divi_flags_armed    = false;
        $strict_armed       = false;
        $strict_reads       = false;
        $strict_mark        = 0;
        $strict_save_mark   = 0;
        $em_armed           = false;
        $attachment_guard_armed = false;
        $theme_armed        = false;
        $html_loss_armed    = false;
        $block_styles_armed = false;
        $new_items_armed    = false;
        $baseline_armed     = false;
        $fault_entered      = false;
        $fault_cause        = '';
        $stack_entered      = false;
        $hook_arguments     = array();
        $call_context       = array();
        $rows_written       = null;
        $stopped            = false;

        self::$ran_tools[] = array();
        try {
        if ( ! $composite && class_exists( '\\Easy_MCP_AI\\History\\Change_Context' ) ) {
            \Easy_MCP_AI\History\Change_Context::set( array(
                'audit_id'        => $audit_id,
                'tool_name'       => $tool_name,
                'token_id'        => $token_id ? (int) $token_id : 0,
                'auth_source'     => $this->request_auth_source,
                'oauth_client_id' => $this->request_client_id,
                'wp_user_id'      => $this->request_wp_user_id,
                'ip_address'      => self::get_client_ip(),
                'tool_args'       => (array) $this->redact_for_tool( $tool_name, $sent_arguments ),
                'approval_id'     => $approval_row ? $approval_row['approval_id'] : null,
                'privileged'      => null === $privileged_group ? '' : $privileged_group,
                'own_history'     => method_exists( $tool, 'records_own_history' ) && $tool->records_own_history(),
                'raw_writes'      => method_exists( $tool, 'records_database_writes' ) && $tool->records_database_writes( $arguments ),
            ) );
            \do_action( 'easy_mcp_ai_change_context_armed' );
        }

            $arguments    = Gemini_Safe_Schema::coerce( $arguments, Gemini_Safe_Schema::sanitize( $tool->get_input_schema() )['map'] );
            if ( method_exists( $tool, 'set_request_identity' ) ) {
                $tool->set_request_identity( $this->request_identity( $token_id ) );
            }
            if ( class_exists( '\\Easy_MCP_AI\\Meta\\Meta_Exposure' ) ) {
                \Easy_MCP_AI\Meta\Meta_Exposure::register_for_request();
            }
            \Easy_MCP_AI\Cache\Page_Cache_Queue::listen();
            foreach ( array( 'activate_plugin', 'deactivate_plugin', 'pre_uninstall_plugin' ) as $routine_hook ) {
                add_action( $routine_hook, array( self::class, 'load_plugin_routine_helpers' ), PHP_INT_MIN, 0 );
            }
            if ( null !== $compat_mark ) {
                \Easy_MCP_AI\Compat\Compat_Registry::arm_for( $tool, $arguments );
            }
            Option_Guard::arm();
            $option_guard_armed = true;
            if ( function_exists( 'wpcode_get_snippet' ) ) {
                \Easy_MCP_AI\Compat\Wpcode_Cache::arm();
                $wpcode_cache_armed = true;
            }
            if ( \Easy_MCP_AI\Builders\Builder_Presence::of( 'divi4' ) || \Easy_MCP_AI\Builders\Builder_Presence::of( 'divi5' ) ) {
                \Easy_MCP_AI\Compat\Divi_Layout_Flags::arm();
                $divi_flags_armed = true;
            }
            $strict           = self::strict_ceiling_in_use() || \Easy_MCP_AI\Drafts\Draft_Mode::strict();
            $strict_mark      = $strict ? \Easy_MCP_AI\Drafts\Strict_Ceiling::mark() : 0;
            $strict_save_mark = $strict ? \Easy_MCP_AI\Drafts\Strict_Ceiling::save_mark() : 0;
            $strict_reads     = self::call_is_read_only( $tool, $arguments );
            $strict_armed     = $strict && \Easy_MCP_AI\Drafts\Strict_Ceiling::arm();
            \Easy_MCP_AI\Tools\Events_Manager_Posts::arm( $tool, $strict_reads );
            $em_armed = true;
            self::arm_attachment_guards();
            $attachment_guard_armed = true;
            if ( ! $strict_reads || ( class_exists( \Easy_MCP_AI\Tools\Theme_Posts::class, false ) && \Easy_MCP_AI\Tools\Theme_Posts::armed() ) ) {
                \Easy_MCP_AI\Tools\Theme_Posts::arm( ! $strict_reads );
                $theme_armed = true;
            }
            if ( ! $strict_reads ) {
                Html_Loss_Guard::arm();
                $html_loss_armed = true;
                \Easy_MCP_AI\Tools\Styles\Theme_Block_Styles::arm();
                $block_styles_armed = true;
                New_Item_Guard::open();
                $new_items_armed = true;
                \Easy_MCP_AI\History\Revision_Baseline::arm();
                $baseline_armed = true;
                $fault_masked = $this->masked_values_of( $tool_name, $arguments );
                Fault_Report::enter(
                    static function ( string $text ) use ( $fault_masked ): string {
                        return self::written_over( $text, $fault_masked );
                    }
                );
                $fault_entered = true;
                $this->fault_rows[ (int) $audit_id ] = true;
            }
            self::$active_call = array(
                'server'        => $this,
                'token_id'      => $token_id,
                'allowed_tools' => $allowed_tools,
                'approval_kind' => $this->last_approval['kind'],
                'rpc_id'        => $observed_id,
                'paged'         => false,
                'paged_for'     => null === $outer_call && $this->client_call && ! $this->task_call ? $tool : null,
            );
            $hook_arguments = (array) $this->redact_for_tool( $tool_name, $arguments );
            $call_context   = array(
                'audit_id'    => $audit_id ? (int) $audit_id : null,
                'parent'      => Tool_Call_Stack::current(),
                'composite'   => $composite,
                'read_only'   => self::call_is_read_only( $tool, $arguments ),
                'user_id'     => (int) \get_current_user_id(),
                'auth_source' => 'oauth' === $this->request_auth_source ? 'oauth' : 'api_key',
                'approval_id' => $approval_row ? $approval_row['approval_id'] : null,
            );
            $call_context['depth'] = Tool_Call_Stack::enter( $tool_name );
            $stack_entered         = true;
            $lift = $strict_reads && $strict_armed;
            $run  = static function ( callable $step ) use ( $lift ) {
                return $lift ? \Easy_MCP_AI\Drafts\Strict_Ceiling::with_capabilities( $step ) : $step();
            };
            $run(
                static function () use ( $tool_name, $hook_arguments, $call_context ) {
                    \do_action( 'easy_mcp_ai_before_tool_call', $tool_name, $hook_arguments, $call_context );
                }
            );
            Inner_Request_Method::end_since( $frames );
            $exec_started = microtime( true );
            if ( ! $strict_reads ) {
                $this->writes_to_mark++;
            }
            $execute      = static function () use ( $tool, $arguments, $tool_name, $strict_reads ) {
                return Read_Call_Hold::run(
                    $strict_reads,
                    static function () use ( $tool, $arguments, $tool_name ) {
                        return Wp_Die_Trap::run(
                            static function () use ( $tool, $arguments ) {
                                return $tool->execute( $arguments );
                            },
                            $tool_name
                        );
                    }
                );
            };
            $acf_reply = \Easy_MCP_AI\Tools\ACF\Acf_Rest_Reply::start();
            try {
                $result = $run(
                    $tool instanceof \Easy_MCP_AI\Tools\Privileged_Tool
                        ? static function () use ( $id, $execute ) {
                            return Reply_Guard::run( $id, $execute );
                        }
                        : $execute
                );
            } finally {
                $acf_reply->stop();
            }
            if ( $strict_armed && ! $composite && \Easy_MCP_AI\Drafts\Strict_Ceiling::save_refused_since( $strict_save_mark ) ) {
                throw \Easy_MCP_AI\Drafts\Strict_Ceiling::last_save_refusal();
            }
            $em_refusal = $composite ? null : \Easy_MCP_AI\Tools\Events_Manager_Posts::refusal();
            if ( null !== $em_refusal ) {
                throw $em_refusal;
            }
            $theme_refusal = $theme_armed && ! $composite ? \Easy_MCP_AI\Tools\Theme_Posts::refused() : null;
            if ( null !== $theme_refusal ) {
                throw $theme_refusal;
            }
            $html_loss_refusal = $html_loss_armed && ! $composite ? Html_Loss_Guard::refused() : null;
            if ( null !== $html_loss_refusal ) {
                throw $html_loss_refusal;
            }
            $final_status = 'success';
            $file_block   = null;
            if ( $result instanceof File_Result ) {
                $file_block = $result->content_block();
                $result     = $result->get_data();
            }
            $revision_warning = $baseline_armed ? implode( ' ', \Easy_MCP_AI\History\Revision_Baseline::warnings() ) : '';
            if ( '' !== $revision_warning && is_array( $result ) && array() !== $result && ! wp_is_numeric_array( $result ) && ! ( method_exists( $tool, 'get_output_schema' ) && null !== $tool->get_output_schema() ) ) {
                $result           = array( 'revision_warning' => $revision_warning ) + $result;
                $revision_warning = '';
            }
            if ( is_array( $result ) && isset( $result['error'] ) && is_string( $result['error'] ) && '' !== trim( $result['error'] ) ) {
                $result['error'] = self::sanitize_error_message( self::written_over( $result['error'], $this->masked_values_of( $tool_name, $arguments ) ) );
            }
            $result = $acf_reply->mask( $result );
            $result = \Easy_MCP_AI\Tools\ACF\Acf_Password_Values::mask_reply( $tool_name, $result, $arguments );
            if ( in_array( $tool_name, \Easy_MCP_AI\Nested_Secrets::REPLY_TOOLS, true ) ) {
                $result = self::scrubbed_reply( $result, \Easy_MCP_AI\Nested_Secrets::REPLY_MEMBERS[ $tool_name ] ?? null );
            }
            $output_schema  = method_exists( $tool, 'get_output_schema' ) ? $tool->get_output_schema() : null;
            $has_structured = null !== $output_schema && is_array( $result );
            if ( $has_structured ) {
                $output_map = Gemini_Safe_Schema::sanitize( $output_schema )['map'];
                if ( ! empty( $output_map ) ) {
                    $result = Gemini_Safe_Schema::conform( $result, $output_map );
                }
            }
            $structured_value = ( $has_structured && empty( $result ) ) ? new \stdClass() : $result;

            $response = array(
                'content' => array( array(
                    'type' => 'text',
                    'text' => is_string( $result )
                        ? $result
                        : wp_json_encode( $has_structured ? $structured_value : $result, self::RESULT_JSON_FLAGS ),
                ) ),
            );
            if ( null !== $file_block ) {
                $response['content'][] = $file_block;
            }
            if ( '' !== $revision_warning ) {
                $response['content'][] = array( 'type' => 'text', 'text' => $revision_warning );
            }
            if ( null !== $approval_note ) {
                $response['content'][] = array( 'type' => 'text', 'text' => $approval_note );
            }
            $structured_content = $has_structured ? self::structured_content( $structured_value ) : null;
            if ( null !== $structured_content ) {
                $response['structuredContent'] = $structured_content;
            }
            $approval_outcome = $response;
            return JSON_RPC::success_response( $id, $response );
        } catch ( \Exception $e ) {
            $final_status = 'error';
            if ( $strict_armed && ! $composite && ! $e instanceof \Easy_MCP_AI\Drafts\Strict_Refusal && ! $e instanceof \Easy_MCP_AI\Tools\Ability_Request_Error && \Easy_MCP_AI\Drafts\Strict_Ceiling::refused_since( $strict_mark ) && \Easy_MCP_AI\Drafts\Strict_Refusal::is_permission_refusal( $e ) ) {
                $e = \Easy_MCP_AI\Drafts\Strict_Refusal::for_answer( Detailed_Runtime_Error::whole_text( $e ), \Easy_MCP_AI\Drafts\Strict_Ceiling::last_post() );
            }
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! self::is_argument_refusal( $e ) ) {
                error_log( sprintf( 'WP MCP Server tool exception [%s]: %s in %s:%d', $tool_name, $e->getMessage(), $e->getFile(), $e->getLine() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional debug logging
            }
            $stopped          = $e instanceof Wp_Die_Refusal;
            $approval_outcome = self::error_result( $e, $this->masked_values_of( $tool_name, $arguments ) );
            $fault_origin = Fault_Report::origin( $e );
            if ( null !== $fault_origin ) {
                $fault_cause      = Fault_Report::cause_of( $fault_origin, self::written_over( $fault_origin->getMessage(), $this->masked_values_of( $tool_name, $arguments ) ) );
                $approval_outcome = self::with_fault( $approval_outcome, $fault_cause, null !== $exec_started && ! $strict_reads );
            }
            if ( $new_items_armed && ( ! $e instanceof Wp_Die_Refusal || array() === $e->created() ) ) {
                $approval_outcome = New_Item_Guard::name_saved( $approval_outcome );
            }
            return JSON_RPC::success_response( $id, $approval_outcome );
        } catch ( \Error $e ) {
            $final_status = 'error';
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( sprintf( 'WP MCP Server tool error [%s]: %s in %s:%d', $tool_name, $e->getMessage(), $e->getFile(), $e->getLine() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional debug logging
            }
            $fault_cause      = Fault_Report::cause_of( $e, self::written_over( $e->getMessage(), $this->masked_values_of( $tool_name, $arguments ) ) );
            $approval_outcome = self::with_fault(
                array(
                    'content' => array( array( 'type' => 'text', 'text' => Fault_Report::may_see_cause() ? 'Tool execution failed.' : 'Tool execution failed. Check server error logs for details.' ) ),
                    'isError' => true,
                ),
                $fault_cause,
                null !== $exec_started && ! $strict_reads
            );
            if ( $new_items_armed ) {
                $approval_outcome = New_Item_Guard::name_saved( $approval_outcome );
            }
            return JSON_RPC::success_response( $id, $approval_outcome );
        } finally {
            $inner_tools = array_map( 'strval', array_keys( (array) array_pop( self::$ran_tools ) ) );
            $this->note_ran_tools( null !== $exec_started ? array_merge( array( $tool_name ), $inner_tools ) : $inner_tools );
            if ( $wpcode_cache_armed ) {
                \Easy_MCP_AI\Compat\Wpcode_Cache::release();
            }
            if ( $divi_flags_armed ) {
                \Easy_MCP_AI\Compat\Divi_Layout_Flags::release();
            }
            if ( $option_guard_armed ) {
                Option_Guard::release();
            }
            if ( $strict_armed ) {
                \Easy_MCP_AI\Drafts\Strict_Ceiling::release();
            }
            if ( $em_armed ) {
                \Easy_MCP_AI\Tools\Events_Manager_Posts::release();
            }
            if ( $attachment_guard_armed ) {
                self::release_attachment_guards();
            }
            if ( $theme_armed ) {
                \Easy_MCP_AI\Tools\Theme_Posts::release();
            }
            if ( $block_styles_armed ) {
                \Easy_MCP_AI\Tools\Styles\Theme_Block_Styles::release();
            }
            if ( $new_items_armed ) {
                New_Item_Guard::close();
            }
            if ( $html_loss_armed ) {
                Html_Loss_Guard::release();
            }
            if ( $baseline_armed ) {
                \Easy_MCP_AI\History\Revision_Baseline::release();
            }
            if ( $fault_entered ) {
                Fault_Report::leave();
                unset( $this->fault_rows[ (int) $audit_id ] );
            }
            if ( null !== $compat_mark ) {
                \Easy_MCP_AI\Compat\Compat_Registry::release( $compat_mark );
            }
            self::$active_call = $outer_call;
            if ( $stack_entered ) {
                Tool_Call_Stack::leave();
            }
            $duration_ms = null === $exec_started ? null : (int) round( ( microtime( true ) - $exec_started ) * 1000 );
            $cleanup_finished = false;
            if ( null !== $exec_started && ! $strict_reads ) {
                $this->writes_to_mark = max( 0, $this->writes_to_mark - 1 );
                $this->supersede_card_replays();
            }
            try {
                $this->update_audit_status( $audit_id, null === $final_status ? 'error' : $final_status, $duration_ms );
                if ( 'error' === $final_status ) {
                    $this->note_audit_error( $audit_id, $approval_outcome, $fault_cause );
                }
                array_pop( $this->in_flight );
                if ( $approval_row ) {
                    try {
                        $this->get_approval_gate()->finish( $approval_row, self::with_inner_tools( $approval_outcome, $inner_tools ), null === $final_status ? 'error' : $final_status, $audit_id );
                    } catch ( \Throwable $ignored ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
                    }
                }
                if ( ! $composite && class_exists( '\\Easy_MCP_AI\\History\\Change_Context' ) ) {
                    try {
                        \do_action( 'easy_mcp_ai_change_context_disarming' );
                    } finally {
                        $rows_written = \Easy_MCP_AI\History\Change_Context::rows_written();
                        \Easy_MCP_AI\History\Change_Context::clear();
                    }
                }
                \Easy_MCP_AI\Cache\Page_Cache_Queue::flush();

                if ( 'success' === $final_status ) {
                    \Easy_MCP_AI\Usage\Connect_Counters::tool_call_succeeded( $this->request_auth_source, $this->request_client_id, (int) $this->request_wp_user_id );
                }

                if ( 'success' === $final_status && ! $composite ) {
                    if ( ! self::call_is_read_only( $tool, $arguments ) ) {
                        try {
                            \do_action( 'easy_mcp_ai_tool_mutated', $tool_name, $this->redact_for_tool( $tool_name, $arguments ), $result );
                        } catch ( \Throwable $e ) {
                            self::log_listener_failure( 'easy_mcp_ai_tool_mutated', $tool_name, $e );
                        }
                    }
                }
                $cleanup_finished = true;
            } finally {
                if ( ! $composite && class_exists( '\\Easy_MCP_AI\\History\\Change_Context' ) && \Easy_MCP_AI\History\Change_Context::is_active() && $audit_id === \Easy_MCP_AI\History\Change_Context::get( 'audit_id' ) ) {
                    try {
                        \do_action( 'easy_mcp_ai_change_context_disarming' );
                    } catch ( \Throwable $ignored ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
                    } finally {
                        $rows_written = \Easy_MCP_AI\History\Change_Context::rows_written();
                        \Easy_MCP_AI\History\Change_Context::clear();
                    }
                }
                if ( $stack_entered ) {
                    self::fire_after_tool_call( $tool_name, $hook_arguments, $call_context, $final_status, $result, $approval_outcome, $duration_ms );
                }
                $this->last_rows_written = $rows_written;
                $this->last_stopped      = $stopped;
                self::observe_after_call( $cleanup_finished ? $final_status : 'error', $rows_written, $observed_id, $tool_name, $audit_id );
            }
        }
    }

    private static function observe_off_schema( array $off_schema, $rpc_id, $tool_name, $audit_id ): void {
        if ( array() === $off_schema ) {
            return;
        }
        Call_Observations::record(
            array(
                'kind'      => Call_Observations::OFF_SCHEMA,
                'tool'      => $tool_name,
                'rpc_id'    => $rpc_id,
                'audit_id'  => $audit_id,
                'arguments' => $off_schema,
            )
        );
    }

    private static function observe_after_call( $final_status, $rows_written, $rpc_id, $tool_name, $audit_id ): void {
        if ( 'success' !== $final_status && is_int( $rows_written ) && $rows_written > 0 ) {
            Call_Observations::record(
                array(
                    'kind'     => Call_Observations::WROTE_THEN_REFUSED,
                    'tool'     => $tool_name,
                    'rpc_id'   => $rpc_id,
                    'audit_id' => $audit_id,
                    'rows'     => $rows_written,
                )
            );
        }
        Call_Observations::flush();
    }

    private static function fire_after_tool_call( string $tool_name, array $arguments, array $context, ?string $status, $result, ?array $outcome, ?int $duration_ms ): void {
        $succeeded              = 'success' === $status;
        $context['status']      = $succeeded ? 'success' : 'error';
        $context['duration_ms'] = $duration_ms;
        $context['result']      = $succeeded ? $result : null;
        $context['error']       = ! $succeeded && isset( $outcome['content'][0]['text'] ) && is_string( $outcome['content'][0]['text'] ) ? $outcome['content'][0]['text'] : null;
        try {
            \do_action( 'easy_mcp_ai_after_tool_call', $tool_name, $arguments, $context );
        } catch ( \Throwable $e ) {
            self::log_listener_failure( 'easy_mcp_ai_after_tool_call', $tool_name, $e );
        }
    }

    private static function log_listener_failure( string $hook, string $tool_name, \Throwable $e ): void {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            error_log( sprintf( 'Easy MCP AI %s listener failed [%s]: %s', $hook, $tool_name, $e->getMessage() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional debug logging
        }
    }

    private static function normalize_booleans( \Easy_MCP_AI\Tools\Base_Tool $tool, array $arguments ): array {
        if ( $tool instanceof \Easy_MCP_AI\Tools\Dynamic_Tool ) {
            return $arguments;
        }
        try {
            $schema = $tool->get_input_schema();
        } catch ( \Throwable $e ) {
            return $arguments;
        }
        return is_array( $schema ) ? Boolean_Arguments::normalize( $arguments, $schema ) : $arguments;
    }

    private static function call_is_composite( \Easy_MCP_AI\Tools\Base_Tool $tool, array $arguments ): bool {
        try {
            return (bool) $tool->is_composite( $arguments );
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    private static function call_is_read_only( \Easy_MCP_AI\Tools\Base_Tool $tool, array $arguments ): bool {
        try {
            return (bool) $tool->is_read_only_call( $arguments );
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    private static function privileged_group( $tool_name ) {
        return class_exists( '\\Easy_MCP_AI\\Privileged\\Privileged_Groups' )
            ? \Easy_MCP_AI\Privileged\Privileged_Groups::group_of_tool( $tool_name )
            : null;
    }

    private static function insufficient_permissions( string $capability ): string {
        return self::INSUFFICIENT_PERMISSIONS . ( \Easy_MCP_AI\Auth\Role_Ceiling::refuses( (int) \get_current_user_id(), $capability )
            ? ': this connection is limited to a role that does not have them. Connecting again with another role or access level can change that'
            : '' );
    }

    private static function capability_refusal( array $record, string $tool_name, string $capability ): array {
        $switched_off = self::privileged_switch_off( $record, $tool_name );
        if ( null !== $switched_off ) {
            return $switched_off;
        }
        if ( null !== self::privileged_group( $tool_name ) ) {
            return array(
                'status'  => 'privileged',
                'message' => self::insufficient_permissions( $capability ),
            );
        }
        $cause = Blocked_Capability::cause( $capability );
        if ( null !== $cause ) {
            return array(
                'status'     => 'blocked',
                'capability' => $capability,
                'cause'      => $cause,
            );
        }
        return array(
            'status'     => 'capability',
            'capability' => $capability,
        );
    }

    private static function privileged_switch_off( array $record, string $tool_name ): ?array {
        $group = self::privileged_group( $tool_name );
        if ( null === $group || Tool_State::record_enabled( $record ) || ! \Easy_MCP_AI\Privileged\Privileged_Groups::floor_passes( $group, (int) \get_current_user_id() ) ) {
            return null;
        }
        return Tool_Status::off( $tool_name, $record['default_off'] );
    }

    private function privileged_refusal( $group ) {
        if ( ! \Easy_MCP_AI\Privileged\Privileged_Groups::is_enabled( $group ) ) {
            return 'This privileged tool is not enabled on this site.';
        }
        return self::privileged_trail_refusal( $this->audit_log_enabled );
    }

    private static function privileged_trail_refusal( bool $audit_log_enabled ): ?string {
        if ( ! $audit_log_enabled ) {
            return 'Privileged tools run only while the audit log is on. Ask the site administrator to turn it on.';
        }
        if ( ! \Easy_MCP_AI\Config::get( 'easy_mcp_ai_change_log_enabled', true ) ) {
            return 'Privileged tools run only while change history is on. Ask the site administrator to turn it on.';
        }
        return null;
    }

    private function check_privileged_rate_limit( $token_id ) {
        $limit = \Easy_MCP_AI\Privileged\Privileged_Groups::RATE_LIMIT_PER_MINUTE;
        if ( 'oauth' === $this->request_auth_source ) {
            $principal = 'o' . $this->oauth_client_user();
        } else {
            $principal = 'k' . (int) $token_id;
        }
        return $this->within_rate_limit( self::count_rate_hit( 'easy_mcp_ai_priv_rate_' . $principal ), $limit, self::PRIVILEGED_RATE_LIMIT_MESSAGE );
    }

    private function note_audit_error( ?int $audit_id, ?array $outcome, string $cause = '' ): void {
        if ( ! $this->audit_log_enabled || ! $audit_id || null === $outcome || ! isset( $outcome['content'][0]['text'] ) || ! is_string( $outcome['content'][0]['text'] ) ) {
            return;
        }
        $text = $outcome['content'][0]['text'];
        if ( '' !== $cause && false === strpos( $text, $cause ) ) {
            $text .= ' ' . $cause;
        }
        if ( class_exists( '\\Easy_MCP_AI\\Text_Redactor' ) ) {
            $text = \Easy_MCP_AI\Text_Redactor::redact( $text );
        }
        $text = function_exists( 'mb_strcut' ) ? mb_strcut( $text, 0, 1000, 'UTF-8' ) : substr( $text, 0, 1000 );
        if ( '' === trim( $text ) ) {
            return;
        }
        global $wpdb;
        $quiet = method_exists( $wpdb, 'suppress_errors' ) ? $wpdb->suppress_errors( true ) : null;
        $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct update of the plugin's own audit row.
            $wpdb->prefix . 'easy_mcp_ai_audit_log',
            array( 'error_message' => $text ),
            array( 'id' => (int) $audit_id ),
            array( '%s' ),
            array( '%d' )
        );
        if ( null !== $quiet ) {
            $wpdb->suppress_errors( $quiet );
        }
    }

    private function note_audit_approval( $audit_id, array $row ) {
        if ( ! $this->audit_log_enabled || ! $audit_id || empty( $row['approval_id'] ) ) {
            return;
        }
        global $wpdb;
        $data   = array( 'approval_id' => (string) $row['approval_id'] );
        $format = array( '%s' );
        if ( ! empty( $row['decided_by'] ) ) {
            $data['approved_by']  = (int) $row['decided_by'];
            $data['approved_via'] = isset( $row['decision_via'] ) ? substr( (string) $row['decision_via'], 0, 16 ) : null;
            $data['approved_at']  = isset( $row['decided_at'] ) ? (string) $row['decided_at'] : null;
            array_push( $format, '%d', '%s', '%s' );
        }
        $quiet = method_exists( $wpdb, 'suppress_errors' ) ? $wpdb->suppress_errors( true ) : null;
        $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct update of the plugin's own audit row.
            $wpdb->prefix . 'easy_mcp_ai_audit_log',
            $data,
            array( 'id' => (int) $audit_id ),
            $format,
            array( '%d' )
        );
        if ( null !== $quiet ) {
            $wpdb->suppress_errors( $quiet );
        }
    }

    public static function current_call_holds_capability_of( string $tool_name ): ?bool {
        return null === self::$active_call ? null : self::$active_call['server']->user_holds_capability_of( $tool_name );
    }

    private function user_holds_capability_of( string $tool_name ): ?bool {
        $record = $this->tool_registry->get_tool_record( $tool_name );
        $access = null === $record ? null : $this->tool_registry->get_tool_access( $tool_name );
        if ( null === $record || null === $access ) {
            return null;
        }
        $cap = self::effective_required_capability( $record['category'], $access['capability'] );
        return ! $cap || \current_user_can( $cap );
    }

    private function lost_capability_of_one( array $tools ): bool {
        foreach ( $tools as $tool_name ) {
            if ( false === $this->user_holds_capability_of( $tool_name ) ) {
                return true;
            }
        }
        return false;
    }

    private static function receipt_capability_lost( array $result ): bool {
        foreach ( (array) ( $result['_meta'][ self::INNER_TOOLS_META ] ?? array() ) as $tool ) {
            if ( is_string( $tool ) && false === self::current_call_holds_capability_of( $tool ) ) {
                return true;
            }
        }
        return false;
    }

    private static function with_inner_tools( $result, array $tools ) {
        if ( array() === $tools || ! is_array( $result ) ) {
            return $result;
        }
        $result['_meta']                           = isset( $result['_meta'] ) && is_array( $result['_meta'] ) ? $result['_meta'] : array();
        $result['_meta'][ self::INNER_TOOLS_META ] = $tools;
        return $result;
    }

    private static function without_inner_tools( array $result ): array {
        if ( isset( $result['_meta'] ) && is_array( $result['_meta'] ) && array_key_exists( self::INNER_TOOLS_META, $result['_meta'] ) ) {
            unset( $result['_meta'][ self::INNER_TOOLS_META ] );
            if ( array() === $result['_meta'] ) {
                unset( $result['_meta'] );
            }
        }
        return $result;
    }

    public static function current_call_may_use( string $tool_name ): ?bool {
        if ( null === self::$active_call ) {
            return null;
        }
        return self::$active_call['server']->token_may_use(
            self::$active_call['token_id'],
            self::$active_call['allowed_tools'],
            $tool_name
        );
    }

    public static function current_call_lacks_grant( string $tool_name ): ?string {
        if ( null === self::$active_call ) {
            return null;
        }
        $server  = self::$active_call['server'];
        $allowed = self::$active_call['allowed_tools'];
        if ( null !== $allowed && ! $server->permission_guard->can_use_tool_with_scope( $allowed, $tool_name ) ) {
            return 'scope';
        }
        if ( null === $allowed && ! $server->permission_guard->can_use_tool( self::$active_call['token_id'], $tool_name ) ) {
            return 'key';
        }
        return null;
    }

    public static function current_call_lacks_capability( string $tool_name ): bool {
        return null !== self::current_call_missing_capability( $tool_name );
    }

    public static function current_call_missing_capability( string $tool_name ): ?string {
        if ( null === self::$active_call ) {
            return null;
        }
        $server = self::$active_call['server'];
        $record = Tool_Registry::record_from( $server->tool_registry, $tool_name );
        $access = Tool_Registry::access_from( $server->tool_registry, $tool_name );
        if ( null === $record || null === $access ) {
            return null;
        }
        $cap = self::effective_required_capability( $record['category'], (string) $access['capability'] );
        return $cap && ! \current_user_can( $cap ) ? (string) $cap : null;
    }

    public static function current_caller_key(): string {
        if ( null === self::$active_call ) {
            return '';
        }
        return (string) wp_json_encode( array( self::$active_call['token_id'], self::$active_call['allowed_tools'] ) );
    }

    public static function current_caller_may_reach( string $tool_name ): ?bool {
        $caller = null !== self::$active_listing ? self::$active_listing : self::$active_call;
        if ( null === $caller ) {
            return null;
        }
        return $caller['server']->token_may_reach( $caller['token_id'], $caller['allowed_tools'], $tool_name );
    }

    public static function current_call_tool_status( string $tool_name ): ?array {
        if ( null === self::$active_call ) {
            return null;
        }
        return self::$active_call['server']->tool_status_for(
            self::$active_call['token_id'],
            self::$active_call['allowed_tools'],
            $tool_name
        );
    }

    public static function current_call_switched_off( string $tool_name ): ?array {
        if ( null === self::$active_call ) {
            return null;
        }
        $record = self::$active_call['server']->tool_registry->get_tool_record( $tool_name ) ?? \Easy_MCP_AI\Tools\Tool_Directories::hidden_tool_record( $tool_name );
        return null === $record ? null : self::switch_status( $tool_name, Tool_State::record_enabled( $record ), $record['default_off'] );
    }

    private function as_caller( $token_id, ?array $allowed_tools, $rpc_id, callable $run ) {
        $caller_before     = self::$active_call;
        self::$active_call = array(
            'server'        => $this,
            'token_id'      => $token_id,
            'allowed_tools' => $allowed_tools,
            'approval_kind' => null,
            'rpc_id'        => $rpc_id,
        );
        try {
            return $run();
        } finally {
            self::$active_call = $caller_before;
        }
    }

    private function as_planned( \Easy_MCP_AI\Tools\Base_Tool $tool, $token_id, ?array $allowed_tools, $rpc_id, callable $run ) {
        if ( $tool->previews_as_caller() && class_exists( '\\Easy_MCP_AI\\Meta\\Meta_Exposure' ) ) {
            $inner = $run;
            $run   = static function () use ( $inner ) {
                return \Easy_MCP_AI\Meta\Meta_Exposure::while_registered( $inner );
            };
        }
        return $this->as_caller( $token_id, $allowed_tools, $rpc_id, $run );
    }

    private function stored_replay( \Easy_MCP_AI\Tools\Base_Tool $tool, array $arguments, $token_id, array $params ): ?array {
        try {
            return $this->get_approval_gate()->stored_replay( $tool, $arguments, $this->request_identity( $token_id ), $params );
        } catch ( \Throwable $e ) {
            return null;
        }
    }

    private static function precheck_refusal( \Easy_MCP_AI\Tools\Base_Tool $tool, array $arguments, array $masked, ?\Exception &$thrown = null ): ?array {
        try {
            $arguments = Gemini_Safe_Schema::coerce( $arguments, Gemini_Safe_Schema::sanitize( $tool->get_input_schema() )['map'] );
            self::with_ability_shims(
                $tool,
                $arguments,
                static function () use ( $tool, $arguments ): void {
                    $tool->precheck( $arguments );
                }
            );
        } catch ( \Exception $e ) {
            $thrown = $e;
            return self::error_result( $e, $masked );
        } catch ( \Error $e ) {
            return null;
        }
        return null;
    }

    private static function is_argument_refusal( \Exception $e ): bool {
        return $e instanceof \InvalidArgumentException || ( $e instanceof Detailed_Runtime_Error && $e->is_validation() );
    }

    private function policy_refusal( $id, string $message ): array {
        $protocol = $this->request_client_protocol;
        if ( ! in_array( $protocol, self::SUPPORTED_PROTOCOL_VERSIONS, true ) || strcmp( $protocol, self::REFUSAL_RESULT_PROTOCOL ) < 0 ) {
            return JSON_RPC::error_response( $id, Error_Codes::FORBIDDEN, $message );
        }
        $this->policy_refused = true;
        return JSON_RPC::success_response(
            $id,
            array(
                'content' => array( array( 'type' => 'text', 'text' => 'Error: ' . $message ) ),
                'isError' => true,
            )
        );
    }

    private function with_call_caller( $token_id, ?array $allowed_tools, $rpc_id, callable $fn ) {
        $caller_before     = self::$active_call;
        self::$active_call = array(
            'server'        => $this,
            'token_id'      => $token_id,
            'allowed_tools' => $allowed_tools,
            'approval_kind' => null,
            'rpc_id'        => $rpc_id,
        );
        try {
            return $fn();
        } finally {
            self::$active_call = $caller_before;
        }
    }

    private function allowlist_refusal( $id, string $tool_name, string $message ): array {
        if ( ! $this->tool_registry->has_tool( $tool_name ) && null === self::missing_prerequisite_status( $tool_name ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::FORBIDDEN, $message );
        }
        return $this->policy_refusal( $id, $message );
    }

    private static function with_fault( array $outcome, string $cause, bool $writes ): array {
        $parts = array();
        if ( Fault_Report::may_see_cause() ) {
            $parts[] = 'Cause: ' . $cause;
        }
        if ( $writes ) {
            $parts[] = Fault_Report::ADVICE;
        }
        if ( array() !== $parts ) {
            $outcome['content'][] = array( 'type' => 'text', 'text' => implode( ' ', $parts ) );
        }
        return $outcome;
    }

    private static function error_result( \Exception $e, array $masked = array() ): array {
        $content = array( array( 'type' => 'text', 'text' => 'Error: ' . self::sanitize_error_message( self::written_over( $e->getMessage(), $masked ) ) ) );
        if ( ( $e instanceof Detailed_Tool_Error || $e instanceof Detailed_Runtime_Error ) && '' !== trim( $e->get_details() ) ) {
            $content[] = array( 'type' => 'text', 'text' => self::sanitize_error_message( self::written_over( $e->get_details(), $masked ), Detailed_Tool_Error::MAX_DETAILS ) );
        }
        if ( $e instanceof Detailed_Tool_Error && '' !== $e->get_approve_url() ) {
            $content[] = array( 'type' => 'text', 'text' => 'Approval link: ' . $e->get_approve_url() );
        }
        return array(
            'content' => $content,
            'isError' => true,
        );
    }

    private function token_may_use( $token_id, ?array $allowed_tools, string $tool_name ): bool {
        if ( self::is_paused() ) {
            return false;
        }
        if ( null !== $allowed_tools ) {
            if ( ! $this->permission_guard->can_use_tool_with_scope( $allowed_tools, $tool_name ) ) {
                return false;
            }
        } elseif ( ! $this->permission_guard->can_use_tool( $token_id, $tool_name ) ) {
            return false;
        }
        $tool = $this->tool_registry->get_tool( $tool_name );
        if ( null === $tool ) {
            return false;
        }
        return array() !== self::available_tools( $this->tool_registry, true, array( array( 'name' => $tool_name ) ) )
            && null === $this->late_call_refusal( $tool, $tool_name );
    }

    private static function unregistered_status( string $tool_name ): array {
        foreach ( \Easy_MCP_AI\Tools\Switched_Off_Inventory::integration_tools() as $entry ) {
            if ( $entry['name'] !== $tool_name ) {
                continue;
            }
            if ( false === Tool_State::override_of( $tool_name ) ) {
                return array( 'status' => 'off_locked' );
            }
            if ( \Easy_MCP_AI\Config::is_locked( 'easy_mcp_ai_disabled_tools' ) ) {
                return array(
                    'status'      => 'integration_off_locked',
                    'integration' => $entry['group_label'],
                );
            }
            return array(
                'status'      => 'integration_off',
                'integration' => $entry['group_label'],
                'where'       => Tool_Status::switch_path(),
            );
        }
        return self::missing_prerequisite_status( $tool_name ) ?? array( 'status' => 'not_registered' );
    }

    private static function missing_prerequisite_status( string $tool_name ): ?array {
        $integration = \Easy_MCP_AI\Tools\Tool_Directories::inactive_integration_of( $tool_name );
        $requirement = null === $integration ? \Easy_MCP_AI\Tools\Tool_Directories::missing_requirement( $tool_name ) : null;
        if ( null === $integration && null === $requirement ) {
            return null;
        }
        if ( false === Tool_State::override_of( $tool_name ) ) {
            return array( 'status' => 'off_locked' );
        }
        return null !== $integration
            ? array(
                'status'      => 'integration_inactive',
                'integration' => $integration,
            )
            : array( 'status' => \Easy_MCP_AI\Tools\Tool_Directories::requirement_status( $requirement ) );
    }

    private function token_may_reach( $token_id, ?array $allowed_tools, string $tool_name ): bool {
        if ( $this->token_may_use( $token_id, $allowed_tools, $tool_name ) ) {
            return true;
        }
        if ( null === $allowed_tools || self::is_paused() || ! \Easy_MCP_AI\Config::tool_policy_valid() ) {
            return false;
        }
        return ! $this->permission_guard->can_use_tool_with_scope( $allowed_tools, $tool_name )
            && null !== $this->step_up_scope( $tool_name );
    }

    private function tool_status_for( $token_id, ?array $allowed_tools, string $tool_name ): array {
        if ( self::is_paused() ) {
            return array( 'status' => 'paused' );
        }
        if ( ! \Easy_MCP_AI\Config::tool_policy_valid() ) {
            return array( 'status' => 'policy' );
        }
        $allowed = null !== $allowed_tools
            ? $this->permission_guard->can_use_tool_with_scope( $allowed_tools, $tool_name )
            : $this->permission_guard->can_use_tool( $token_id, $tool_name );
        if ( ! $allowed ) {
            return array( 'status' => 'not_allowed' );
        }
        $tool = $this->tool_registry->get_tool( $tool_name );
        if ( null === $tool ) {
            return self::hidden_tool_status( $tool_name ) ?? self::unregistered_status( $tool_name );
        }
        $cap = self::effective_required_capability( $tool->get_category(), $tool->get_required_capability() );
        if ( $cap && ! \current_user_can( $cap ) ) {
            return self::capability_refusal( Tool_Registry::record_of( $tool_name, $tool ), $tool_name, (string) $cap );
        }
        $switched_off = self::site_switch_status( $tool, $tool_name ) ?? self::required_tool_off( $this->tool_registry, $tool );
        if ( null !== $switched_off ) {
            return $switched_off;
        }
        $refusal = $this->late_call_refusal( $tool, $tool_name );
        return null !== $refusal ? $refusal : array( 'status' => 'available' );
    }

    private static function hidden_tool_status( string $tool_name, bool $admission = false ): ?array {
        $record = \Easy_MCP_AI\Tools\Tool_Directories::hidden_tool_record( $tool_name );
        $access = null === $record ? null : \Easy_MCP_AI\Tools\Tool_Directories::hidden_tool_access( $tool_name );
        if ( null === $record || null === $access ) {
            return null;
        }
        $cap = self::effective_required_capability( $record['category'], $access['capability'] );
        if ( $cap && ! ( $admission ? self::user_can_past_ceiling( $cap ) : \current_user_can( $cap ) ) ) {
            return self::capability_refusal( $record, $tool_name, (string) $cap );
        }
        return self::switch_status( $tool_name, Tool_State::record_enabled( $record ), $record['default_off'] ) ?? self::missing_prerequisite_status( $tool_name ) ?? array( 'status' => 'not_registered' );
    }

    private static function site_switch_status( \Easy_MCP_AI\Tools\Base_Tool $tool, string $tool_name ): ?array {
        return self::switch_status( $tool_name, Tool_State::is_enabled( $tool ), (bool) $tool->is_disabled_by_default() );
    }

    private static function switch_status( string $tool_name, bool $on, bool $default_off ): ?array {
        if ( ! $on ) {
            return Tool_Status::off( $tool_name, $default_off );
        }
        if ( ! self::matches_tool_patterns( $tool_name, (array) \Easy_MCP_AI\Config::get( 'allowed_tool_patterns' ) ) ) {
            return array( 'status' => 'pattern' );
        }
        return null;
    }

    public static function required_tool_off( Tool_Registry $registry, \Easy_MCP_AI\Tools\Base_Tool $tool ): ?array {
        return self::required_tools_off( $registry, $tool->get_required_tools() );
    }

    public static function required_tools_off( Tool_Registry $registry, array $requires ): ?array {
        foreach ( $requires as $required ) {
            $needed = $registry->get_tool_record( $required );
            $status = $needed ? self::switch_status( $required, Tool_State::record_enabled( $needed ), $needed['default_off'] ) : null;
            if ( null !== $status ) {
                return array(
                    'status' => 'needs_tool',
                    'tool'   => $required,
                    'cause'  => $status,
                );
            }
        }
        return null;
    }

    private function late_call_refusal( \Easy_MCP_AI\Tools\Base_Tool $tool, string $tool_name ): ?array {
        if ( self::is_app_only_tool( $tool ) && ! $this->client_declared_apps() ) {
            return array( 'status' => 'app_only' );
        }
        $group = self::privileged_group( $tool_name );
        $why   = null !== $group ? $this->privileged_refusal( $group ) : null;
        return null !== $why ? array( 'status' => 'privileged', 'message' => $why ) : null;
    }

    private static $attachment_guard_depth = 0;

    private const IMAGE_WRITE_FILTERS = array(
        'big_image_size_threshold'          => array( 'before_copy', 4 ),
        'intermediate_image_sizes_advanced' => array( 'before_sizes', 3 ),
        'wp_get_missing_image_subsizes'     => array( 'before_missing_sizes', 3 ),
    );

    public static function load_plugin_routine_helpers(): void {
        if ( ! function_exists( 'get_home_path' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        if ( ! function_exists( 'extract_from_markers' ) ) {
            require_once ABSPATH . 'wp-admin/includes/misc.php';
        }
    }

    private static function arm_attachment_guards(): void {
        if ( 0 !== self::$attachment_guard_depth++ ) {
            return;
        }
        \add_action( 'deleted_post', array( \Easy_MCP_AI\Tools\Media\Attachment_Delete_Guard::class, 'begin' ), PHP_INT_MAX, 2 );
        foreach ( self::IMAGE_WRITE_FILTERS as $filter => $listener ) {
            \add_filter( $filter, array( \Easy_MCP_AI\Tools\Media\Attachment_Write_Guard::class, $listener[0] ), PHP_INT_MAX, $listener[1] );
        }
    }

    private static function release_attachment_guards(): void {
        if ( 0 === self::$attachment_guard_depth || 0 !== --self::$attachment_guard_depth ) {
            return;
        }
        \remove_action( 'deleted_post', array( \Easy_MCP_AI\Tools\Media\Attachment_Delete_Guard::class, 'begin' ), PHP_INT_MAX );
        if ( class_exists( \Easy_MCP_AI\Tools\Media\Attachment_Delete_Guard::class, false ) ) {
            \Easy_MCP_AI\Tools\Media\Attachment_Delete_Guard::end();
        }
        foreach ( self::IMAGE_WRITE_FILTERS as $filter => $listener ) {
            \remove_filter( $filter, array( \Easy_MCP_AI\Tools\Media\Attachment_Write_Guard::class, $listener[0] ), PHP_INT_MAX );
        }
    }

    private static function strict_ceiling_in_use(): bool {
        return class_exists( '\\Easy_MCP_AI\\Drafts\\Strict_Ceiling', false );
    }

    private static function user_can_past_ceiling( string $cap ): bool {
        return self::strict_ceiling_in_use() ? \Easy_MCP_AI\Drafts\Strict_Ceiling::user_can( $cap ) : \current_user_can( $cap );
    }

    private static function may_need_approval( \Easy_MCP_AI\Tools\Base_Tool $tool, array $arguments ): bool {
        return ! \Easy_MCP_AI\Approvals\Approval_Switch::never_asks( $tool->get_name() )
            && \Easy_MCP_AI\Approvals\Approval_Gate::requires_approval( $tool, $arguments );
    }

    private function evaluate_approval( $tool, array $arguments, $token_id, array $params, bool $client_call ) {
        if ( ! self::may_need_approval( $tool, $arguments ) ) {
            return array( 'kind' => 'run' );
        }
        $gate = $this->get_approval_gate();
        $scrubs = method_exists( $gate, 'scrub_text_with' );
        if ( $scrubs ) {
            $gate->scrub_text_with( self::preview_scrubber( $arguments ) );
        }
        try {
            return $gate->evaluate( $tool, $arguments, $this->request_identity( $token_id ), $params, $this->request_client_caps, $this->request_client_protocol, $client_call );
        } catch ( \Throwable $e ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( sprintf( 'Easy MCP AI approval gate failed for %s: %s', $tool->get_name(), $e->getMessage() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional debug logging
            }
            return array( 'kind' => 'refused', 'reason' => 'unavailable', 'message' => 'the approval system could not record this request, so the operation was not run. Try again shortly.' );
        } finally {
            if ( $scrubs ) {
                $gate->scrub_text_with( null );
            }
        }
    }

    public static function preview_scrubber( array $arguments ): callable {
        $masked = self::masked_values( $arguments, self::redact_sensitive_args( $arguments ) )['values'];
        return static function ( string $text ) use ( $masked ): string {
            return array() === $masked ? $text : str_replace( $masked, '[REDACTED]', $text );
        };
    }

    private static function placeholder_refusal( \Easy_MCP_AI\Tools\Base_Tool $tool, array $arguments ): ?Detailed_Tool_Error {
        try {
            if ( $tool->is_read_only_call( $arguments ) ) {
                return null;
            }
        } catch ( \Throwable $e ) {
            unset( $e );
        }
        $path = \Easy_MCP_AI\Nested_Secrets::placeholder_path( $arguments );
        if ( \Easy_MCP_AI\Nested_Secrets::UNCHECKABLE === $path ) {
            return new Detailed_Tool_Error( \Easy_MCP_AI\Nested_Secrets::UNCHECKABLE_REFUSAL, \Easy_MCP_AI\Nested_Secrets::PLACEHOLDER_DETAILS );
        }
        if ( null !== $path && strlen( $path ) > 60 ) {
            $path = '…' . substr( $path, -59 );
        }
        return null === $path ? null : new Detailed_Tool_Error( sprintf( \Easy_MCP_AI\Nested_Secrets::PLACEHOLDER_REFUSAL, $path ), \Easy_MCP_AI\Nested_Secrets::PLACEHOLDER_DETAILS );
    }

    private static function scrubbed_reply( $result, ?array $members = null ) {
        if ( ! is_array( $result ) || ( array() !== $result && array_keys( $result ) === range( 0, count( $result ) - 1 ) ) ) {
            return $result;
        }
        if ( null === $members ) {
            list( $scrubbed, $paths ) = \Easy_MCP_AI\Nested_Secrets::for_reply( $result, \Easy_MCP_AI\Credential_Options::value_masks() );
        } else {
            list( $scrubbed, $paths ) = self::scrubbed_members( $result, $members );
        }
        if ( array() === $paths ) {
            return $result;
        }
        if ( ! is_array( $scrubbed ) ) {
            $scrubbed = array( 'result' => $scrubbed );
        }
        $listed = isset( $result['redacted'] ) && is_array( $result['redacted'] ) ? array_values( $result['redacted'] ) : array();
        $scrubbed['redacted'] = array_values( array_unique( array_merge( $listed, \Easy_MCP_AI\Nested_Secrets::listed( $paths ) ) ) );
        return $scrubbed;
    }

    private static function scrubbed_members( array $result, array $members ): array {
        $masks = \Easy_MCP_AI\Credential_Options::value_masks();
        $paths = array();
        foreach ( $members as $member ) {
            $result = self::scrubbed_member( $result, explode( '.', $member ), '', $masks, $paths );
        }
        return array( $result, $paths );
    }

    private static function scrubbed_member( $node, array $keys, string $at, array $masks, array &$paths ) {
        $key     = array_shift( $keys );
        $members = is_array( $node ) ? $node : get_object_vars( $node );
        $hits    = '*' === $key ? array_keys( $members ) : ( array_key_exists( $key, $members ) ? array( $key ) : array() );
        $changes = array();
        foreach ( $hits as $hit ) {
            $where = '' === $at ? (string) $hit : $at . '.' . $hit;
            $found = array();
            if ( array() === $keys ) {
                list( $value, $found ) = \Easy_MCP_AI\Nested_Secrets::for_reply( $members[ $hit ], $masks, $where );
            } else {
                try {
                    $form = is_object( $members[ $hit ] ) ? \Easy_MCP_AI\Scrub_Bounds::json_form( $members[ $hit ] ) : $members[ $hit ];
                    if ( is_array( $form ) || is_object( $form ) ) {
                        $value = self::scrubbed_member( $form, $keys, $where, $masks, $found );
                    }
                } catch ( \Easy_MCP_AI\Scrub_Exhausted $e ) {
                    unset( $e );
                    $value = \Easy_MCP_AI\Nested_Secrets::MASK;
                    $found = array( $where );
                }
            }
            if ( array() !== $found ) {
                $changes[ $hit ] = $value;
                $paths           = array_merge( $paths, $found );
            }
        }
        return \Easy_MCP_AI\Scrub_Bounds::rebuilt( $node, $changes );
    }

    public static function sanitize_error_message( $message, int $max_length = Detailed_Tool_Error::MAX_MESSAGE ) {
        if ( ! is_string( $message ) || '' === $message ) {
            return 'Tool execution failed.';
        }

        $message = \Easy_MCP_AI\Config::brand( $message );

        $message = preg_replace( '/\s*Stack trace:.*$/s', '', $message );

        $message = preg_replace( '/\s+in\s+\S+\.php(?:\(\d+\)|:\d+| on line \d+)/', '', $message );

        $message = preg_replace( '#(?<![A-Za-z0-9_.\-/\\\\])(?:\\\\?/|[A-Z]:\\\\)(?:(?:[^\s\'"<>/\\\\]+(?: +[^\s\'"<>/\\\\]+)*)?[/\\\\])*[^\s\'"<>/\\\\]*\.(?:php|inc|tpl|phtml)(?![A-Za-z0-9_])#', '[file]', $message );

        $message = preg_replace_callback(
            '/(?<![A-Za-z0-9_])(?:\d{1,3}\.){3}\d{1,3}(?![A-Za-z0-9_])/',
            function ( $m ) {
                $ip = $m[0];
                $parts = array_map( 'intval', explode( '.', $ip ) );
                if ( 127 === $parts[0] ) { return '[internal]'; }
                if ( 10 === $parts[0] ) { return '[internal]'; }
                if ( 192 === $parts[0] && 168 === $parts[1] ) { return '[internal]'; }
                if ( 172 === $parts[0] && $parts[1] >= 16 && $parts[1] <= 31 ) { return '[internal]'; }
                if ( 169 === $parts[0] && 254 === $parts[1] ) { return '[internal]'; }
                return $ip;
            },
            $message
        );
        $message = \Easy_MCP_AI\Ascii::replace( '/\[?::1\]?|(?<![a-z0-9_])localhost(?![a-z0-9_])/', '[internal]', (string) $message );

        $message    = trim( $message );
        $max_length = max( 1, $max_length );
        if ( strlen( $message ) > $max_length ) {
            $cut     = function_exists( 'mb_strcut' ) ? mb_strcut( $message, 0, $max_length, 'UTF-8' ) : substr( $message, 0, $max_length );
            $message = $cut . '…[truncated]';
        }

        return '' === $message ? 'Tool execution failed.' : $message;
    }

    private function handle_resources_list( $id, $params, $token_id, ?array $allowed_tools = null ): array {
        if ( null === $token_id ) {
            return JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Authentication required' );
        }
        if ( self::is_paused() ) {
            return JSON_RPC::success_response( $id, array( 'resources' => array() ) );
        }
        if ( ! $this->check_rate_limit( $token_id ) ) {
            return $this->rate_limited( $id );
        }
        if ( ! \current_user_can( 'read' ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::FORBIDDEN, 'Insufficient permissions to list resources' );
        }
        $definitions = $this->resource_registry->get_all_definitions(
            function ( $resource ) use ( $token_id, $allowed_tools ) {
                return $this->resource_tool_permitted( $resource, $token_id, $allowed_tools );
            }
        );
        return JSON_RPC::success_response( $id, array( 'resources' => $definitions ) );
    }

    private function handle_resources_read( $id, $params, $token_id, ?array $allowed_tools = null ): array {
        if ( null === $token_id ) {
            return JSON_RPC::error_response( $id, Error_Codes::UNAUTHORIZED, 'Authentication required' );
        }
        if ( self::is_paused() ) {
            return JSON_RPC::error_response( $id, Error_Codes::PAUSED, Error_Codes::PAUSED_MESSAGE );
        }
        if ( ! $this->check_rate_limit( $token_id ) ) {
            return $this->rate_limited( $id );
        }

        if ( ! \current_user_can( 'read' ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::FORBIDDEN, 'Insufficient permissions to read resources' );
        }

        $uri = isset( $params['uri'] ) ? $params['uri'] : '';
        if ( empty( $uri ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::INVALID_PARAMS, 'Missing resource URI' );
        }
        if ( ! is_string( $uri ) ) {
            return JSON_RPC::error_response( $id, Error_Codes::INVALID_PARAMS, 'Resource URI must be a string' );
        }
        $resource = $this->resource_registry->get_resource( $uri );
        if ( null === $resource ) {
            return JSON_RPC::error_response( $id, Error_Codes::RESOURCE_NOT_FOUND, 'Resource not found' );
        }
        if ( ! $this->resource_tool_permitted( $resource, $token_id, $allowed_tools ) ) {
            return JSON_RPC::error_response(
                $id,
                Error_Codes::FORBIDDEN,
                sprintf( 'Reading %1$s needs the %2$s tool, which this connection\'s tool list does not include.', $uri, $resource->get_required_tool() )
            );
        }
        try {
            $content = $resource->read();
            $entry   = array(
                'uri'      => $uri,
                'mimeType' => $resource->get_mime_type(),
                'text'     => is_string( $content ) ? $content : wp_json_encode( $content, self::RESULT_JSON_FLAGS ),
            );
            if ( method_exists( $resource, 'get_meta' ) ) {
                $meta = $resource->get_meta();
                if ( ! empty( $meta ) ) {
                    $entry['_meta'] = $meta;
                }
            }
            if ( 0 === strpos( (string) $uri, 'skill://' ) ) {
                $this->log_tool_call( $token_id, '_skill_read', array( 'uri' => $uri ), 'success' );
            }
            return JSON_RPC::success_response( $id, array( 'contents' => array( $entry ) ) );
        } catch ( \Easy_MCP_AI\Count_Unread $unread ) {
            return JSON_RPC::error_response( $id, Error_Codes::INTERNAL_ERROR, $unread->getMessage() );
        } catch ( \Throwable $e ) {
            return JSON_RPC::error_response( $id, Error_Codes::INTERNAL_ERROR, 'Failed to read resource' );
        }
    }

    private function resource_tool_permitted( \Easy_MCP_AI\Resources\Base_Resource $resource, $token_id, ?array $allowed_tools ): bool {
        $tool = $resource->get_required_tool();
        if ( null === $tool ) {
            return true;
        }
        return null !== $allowed_tools
            ? $this->permission_guard->can_use_tool_with_scope( $allowed_tools, $tool )
            : $this->permission_guard->can_use_tool( $token_id, $tool );
    }

    private function log_refusal( $token_id, $tool_name, $arguments ) {
        if ( null === $token_id ) {
            return;
        }

        $limit = (int) \Easy_MCP_AI\Config::get( 'easy_mcp_ai_rate_limit_per_minute', \Easy_MCP_AI\Config::RATE_LIMIT_PER_MINUTE );
        if ( self::count_rate_hit( $this->credential_key( 'easy_mcp_ai_reflog_', $token_id ) )['count'] > $limit ) {
            return;
        }

        $this->log_tool_call( $token_id, $tool_name, $arguments, self::STATUS_REFUSED );
    }

    private function check_rate_limit( $token_id, array $call_rules = array(), int $units = 1, ?string $tool_name = null ) {
        if ( null === $token_id ) {
            return true;
        }
        $requests = \Easy_MCP_AI\Throttle\Rules::request_rules( \Easy_MCP_AI\Throttle\Rules::configured() );
        if ( ! $this->admits_readable_rules( array_merge( $requests, $call_rules ) ) ) {
            return false;
        }
        $requests   = \Easy_MCP_AI\Throttle\Rules::readable( $requests );
        $per_minute = \Easy_MCP_AI\Throttle\Rules::in_window( $call_rules, true );
        if ( ! \Easy_MCP_AI\Throttle\Rules::replaces_default( array_merge( $requests, $per_minute ) ) ) {
            $limit = (int) \Easy_MCP_AI\Config::get( 'easy_mcp_ai_rate_limit_per_minute', \Easy_MCP_AI\Config::RATE_LIMIT_PER_MINUTE );
            if ( ! $this->within_rate_limit( self::count_rate_hit( 'easy_mcp_ai_rate_' . $this->credential_principal( $token_id ) ), $limit, self::RATE_LIMIT_MESSAGE ) ) {
                return false;
            }
        }
        $charges = $this->charge_throttle_rules( $token_id, $requests, 1, $tool_name );
        if ( null === $charges ) {
            return false;
        }
        $minute = $this->charge_throttle_rules( $token_id, $per_minute, $units, $tool_name );
        if ( null === $minute ) {
            \Easy_MCP_AI\Throttle\Counters::refund( $charges );
            return false;
        }
        $this->throttle_receipt = array_merge( $charges, $minute );
        return true;
    }

    private function charge_tool_call( $token_id, string $tool_name, array $call_rules, int $units ): bool {
        $receipt                = $this->throttle_receipt;
        $this->throttle_receipt = array();
        $requests               = \Easy_MCP_AI\Throttle\Rules::request_rules( \Easy_MCP_AI\Throttle\Rules::configured() );
        $admitted               = $this->admits_readable_rules( array_merge( $requests, $call_rules ) );
        if ( $admitted && ! $this->task_call ) {
            $rules    = $this->skip_rate_limit ? \Easy_MCP_AI\Throttle\Rules::readable( $call_rules ) : \Easy_MCP_AI\Throttle\Rules::in_window( $call_rules, false );
            $admitted = null !== $this->charge_throttle_rules( $token_id, $rules, $units, $tool_name );
        }
        if ( ! $admitted ) {
            \Easy_MCP_AI\Throttle\Counters::refund( $receipt );
        }
        return $admitted;
    }

    private function privileged_limit_replaced( array $call_rules ): bool {
        if ( $this->skip_rate_limit ) {
            return false;
        }
        $requests = \Easy_MCP_AI\Throttle\Rules::request_rules( \Easy_MCP_AI\Throttle\Rules::configured() );
        return \Easy_MCP_AI\Throttle\Rules::replaces_default( array_merge( $requests, $call_rules ) );
    }

    private function throttle_plan( string $tool_name, \Easy_MCP_AI\Tools\Base_Tool $tool, array $arguments ): array {
        $rules = \Easy_MCP_AI\Throttle\Rules::configured();
        if ( array() === $rules ) {
            return array(
                'rules' => array(),
                'units' => 1,
            );
        }
        $read  = self::normalize_booleans( $tool, $arguments );
        $rules = \Easy_MCP_AI\Throttle\Rules::call_rules( $rules, $tool_name, (string) $tool->get_category(), self::call_is_read_only( $tool, $read ), self::call_is_composite( $tool, $read ) );
        $units    = 1;
        $required = self::effective_required_capability( $tool->get_category(), $tool->get_required_capability() );
        if ( array() !== $rules && ( ! $required || \current_user_can( $required ) ) && Tool_State::is_enabled( $tool ) ) {
            try {
                $units = max( 1, (int) $tool->throttle_units( $read ) );
            } catch ( \Throwable $e ) {
                $units = 1;
            }
        }
        return array(
            'rules' => $rules,
            'units' => $units,
        );
    }

    private function admits_readable_rules( array $rules ): bool {
        foreach ( $rules as $rule ) {
            if ( ! $rule['readable'] ) {
                return $this->refuse_unreadable_rule( $rule );
            }
        }
        return true;
    }

    private function charge_throttle_rules( $token_id, array $rules, int $units, ?string $tool_name ): ?array {
        if ( array() === $rules ) {
            return array();
        }
        $caller  = array(
            'user'       => (int) $this->request_wp_user_id,
            'site'       => (int) \get_current_blog_id(),
            'credential' => $this->credential_principal( $token_id ),
        );
        $charged = \Easy_MCP_AI\Throttle\Counters::charge( $rules, $caller, $units );
        $refusal = $charged['refusal'];
        if ( null === $refusal ) {
            return $charged['charges'];
        }
        $rule                     = $refusal['rule'];
        $this->rate_limit_message = self::throttle_message( $rule, $refusal['retry_after'], $units );
        $this->rate_limit_refusal = array(
            'limit'       => $refusal['limit'],
            'retry_after' => $refusal['retry_after'],
            'rule'        => $rule['entry'],
            'scope'       => $rule['scope'],
        );
        \Easy_MCP_AI\Throttle\Counters::log_once(
            $rule,
            $caller,
            $refusal['ends'],
            function () use ( $token_id, $rule, $tool_name ): bool {
                return $this->log_tool_call( $token_id, '_throttle', array_filter( array( 'rule' => $rule['entry'], 'tool' => $tool_name ) ), self::STATUS_REFUSED ) > 0;
            }
        );
        return null;
    }

    private function refuse_unreadable_rule( array $rule ): bool {
        $this->rate_limit_message = sprintf(
            'Rate limit exceeded: the throttle rule "%1$s" in %2$s cannot be read, so every call it names is refused until it is fixed. A rule is written selector=number/window/scope, for example writes=500/hour/user. Nothing was changed.',
            $rule['entry'],
            \Easy_MCP_AI\Throttle\Rules::OVERRIDE_NAME
        );
        $this->rate_limit_refusal = array(
            'limit'       => 0,
            'retry_after' => 0,
            'rule'        => $rule['entry'],
            'unreadable'  => true,
        );
        return false;
    }

    private static function throttle_message( array $rule, int $retry_after, int $units ): string {
        $per     = array(
            'minute' => 'a minute',
            'hour'   => 'an hour',
            'day'    => 'a day',
        );
        $for     = array(
            'user'       => \is_multisite() ? 'per user, across all their connections and every site of this network' : 'per user, across all their connections',
            'site'       => 'for the whole site',
            'credential' => 'per connection',
        );
        $message = sprintf(
            'Rate limit exceeded: %1$s %2$s limited to %3$d %4$s %5$s (%6$s). Try again in %7$s.',
            \Easy_MCP_AI\Throttle\Rules::subject( $rule ),
            'name' === $rule['kind'] ? 'is' : 'are',
            $rule['limit'],
            $per[ $rule['window'] ],
            $for[ $rule['scope'] ],
            \Easy_MCP_AI\Throttle\Rules::OVERRIDE_NAME,
            self::wait_words( $retry_after )
        );
        if ( $units > 1 ) {
            $message .= sprintf( ' This call counts as %d, one for each item it writes; send fewer items at a time.', $units );
        }
        return $message;
    }

    private static function wait_words( int $seconds ): string {
        if ( $seconds < 60 ) {
            return 1 === $seconds ? '1 second' : $seconds . ' seconds';
        }
        $minutes = (int) ceil( $seconds / 60 );
        if ( $minutes <= 120 ) {
            return 1 === $minutes ? '1 minute' : $minutes . ' minutes';
        }
        return (int) ceil( $minutes / 60 ) . ' hours';
    }

    private function credential_principal( $token_id ): string {
        return 'oauth' === $this->request_auth_source ? 'oauth_' . $this->oauth_client_user() : (string) (int) $token_id;
    }

    private function oauth_client_user(): string {
        return substr( hash( 'sha256', (string) $this->request_client_id . '|' . (int) $this->request_wp_user_id ), 0, 32 );
    }

    private function credential_key( string $prefix, $token_id ): string {
        return $prefix . ( 'oauth' === $this->request_auth_source ? 'oauth_' : '' ) . (int) $token_id;
    }

    private static function count_rate_hit( string $key ): array {
        if ( ! \wp_using_ext_object_cache() ) {
            return \Easy_MCP_AI\Fixed_Window_Counter::hit( $key, self::RATE_WINDOW_SECONDS );
        }
        return \Easy_MCP_AI\Cache_Window_Counter::hit( $key, self::RATE_WINDOW_SECONDS );
    }

    private function within_rate_limit( array $hit, int $limit, string $message ): bool {
        if ( $hit['count'] <= $limit ) {
            return true;
        }
        $this->rate_limit_message = $message;
        $this->rate_limit_refusal = array(
            'limit'       => $limit,
            'retry_after' => max( 1, $hit['ends'] - time() ),
        );
        return false;
    }

    private function rate_limited( $id ): array {
        return JSON_RPC::error_response( $id, Error_Codes::RATE_LIMITED, $this->rate_limit_message, $this->rate_limit_refusal );
    }

    public function log_auth_failure( $ip, $reason, array $identity = array() ) {
        if ( ! $this->audit_log_enabled ) {
            return;
        }
        global $wpdb;
        $source = isset( $identity['auth_source'] ) && in_array( $identity['auth_source'], array( 'legacy', 'oauth' ), true )
            ? $identity['auth_source']
            : null;
        $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Direct insert required for audit logging.
            $wpdb->prefix . 'easy_mcp_ai_audit_log',
            array(
                'token_id'        => ! empty( $identity['token_id'] ) ? (int) $identity['token_id'] : 0,
                'tool_name'       => '_auth_failure',
                'arguments'       => wp_json_encode( array( 'reason' => $reason ) ),
                'result_status'   => 'auth_failure',
                'ip_address'      => $ip,
                'auth_source'     => $source,
                'wp_user_id'      => ! empty( $identity['wp_user_id'] ) ? (int) $identity['wp_user_id'] : null,
                'oauth_client_id' => ! empty( $identity['oauth_client_id'] ) ? (string) $identity['oauth_client_id'] : null,
                'created_at'      => current_time( 'mysql', true ),
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
        );
    }

    const STATUS_REFUSED = 'refused';

    const SESSION_OWNER_REFUSAL = '_session_owner_mismatch';

    public function log_session_owner_refusal( int $token_id, string $auth_source, int $wp_user_id, ?string $oauth_client_id, string $method ): void {
        $this->set_request_identity( $auth_source, $wp_user_id, $oauth_client_id );
        try {
            $this->log_refusal( $token_id, self::SESSION_OWNER_REFUSAL, array( 'method' => $method ) );
        } catch ( \Throwable $e ) {
            unset( $e );
        } finally {
            $this->clear_request_identity();
        }
    }

    const LAST_CALL_OPTION = 'easy_mcp_ai_last_tool_call';

    private function stamp_last_call( $token_id ) {
        if ( $this->audit_log_enabled ) {
            return;
        }
        $oauth = 'oauth' === $this->request_auth_source;
        \update_option(
            self::LAST_CALL_OPTION,
            array(
                'id'              => bin2hex( random_bytes( 8 ) ),
                'at'              => current_time( 'mysql', true ),
                'auth_source'     => $oauth ? 'oauth' : 'legacy',
                'token_id'        => (int) $token_id,
                'oauth_client_id' => $oauth && is_string( $this->request_client_id ) && '' !== $this->request_client_id ? $this->request_client_id : null,
            ),
            false
        );
    }

    private function log_tool_call( $token_id, $tool_name, $arguments, $status ) {
        if ( ! $this->audit_log_enabled ) {
            return 0;
        }
        global $wpdb;
        $safe_args = $this->redact_for_tool( $tool_name, $arguments );
        $source = in_array( $this->request_auth_source, array( 'legacy', 'oauth' ), true ) ? $this->request_auth_source : null;
        $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Direct insert required for audit logging.
            $wpdb->prefix . 'easy_mcp_ai_audit_log',
            array(
                'token_id'        => $token_id ? (int) $token_id : 0,
                'tool_name'       => mb_substr( (string) $tool_name, 0, 255, 'UTF-8' ),
                'arguments'       => wp_json_encode( $safe_args ),
                'result_status'   => $status,
                'ip_address'      => self::get_client_ip(),
                'auth_source'     => $source,
                'wp_user_id'      => $this->request_wp_user_id > 0 ? (int) $this->request_wp_user_id : null,
                'oauth_client_id' => ( is_string( $this->request_client_id ) && '' !== $this->request_client_id ) ? $this->request_client_id : null,
                'created_at'      => current_time( 'mysql', true ),
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
        );
        return (int) $wpdb->insert_id;
    }

    private function update_audit_status( $audit_id, $status, $duration_ms = null ) {
        if ( ! $this->audit_log_enabled || ! $audit_id ) {
            return;
        }
        global $wpdb;
        $data   = array( 'result_status' => $status );
        $format = array( '%s' );
        if ( null !== $duration_ms ) {
            $data['duration_ms'] = max( 0, (int) $duration_ms );
            $format[]            = '%d';
        }
        $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct update required to finalize audit status.
            $wpdb->prefix . 'easy_mcp_ai_audit_log',
            $data,
            array( 'id' => (int) $audit_id ),
            $format,
            array( '%d' )
        );
    }

    private function redact_for_tool( $tool_name, $args ) {
        $safe = self::redact_sensitive_args( $args );
        if ( ! is_array( $safe ) || ! is_string( $tool_name ) || '' === $tool_name || ! $this->tool_registry ) {
            return $safe;
        }
        $tool = $this->tool_registry->get_tool( $tool_name );
        if ( ! $tool ) {
            $class = \Easy_MCP_AI\Tools\Tool_Index::class_named( $tool_name );
            $tool  = null === $class ? null : new $class();
        }
        if ( ! $tool || ! method_exists( $tool, 'get_redacted_arguments' ) ) {
            return $safe;
        }
        foreach ( (array) $tool->get_redacted_arguments() as $key ) {
            if ( is_string( $key ) && array_key_exists( $key, $safe ) ) {
                $safe[ $key ] = '[REDACTED]';
            }
        }
        return self::record_redaction( $tool, $safe );
    }

    private static function record_redaction( \Easy_MCP_AI\Tools\Base_Tool $tool, array $args ): array {
        try {
            $masked = $tool->redact_for_record( $args );
        } catch ( \Throwable $e ) {
            $masked = null;
        }
        if ( is_array( $masked ) ) {
            return $masked;
        }
        $all = array();
        foreach ( array_keys( $args ) as $key ) {
            $all[ $key ] = '[REDACTED]';
        }
        return $all;
    }

    public static function is_sensitive_argument( string $name ): bool {
        return \Easy_MCP_AI\Ascii::matches( self::SENSITIVE_ARG_PATTERN, $name ) || \Easy_MCP_AI\Nested_Secrets::is_secret_key( $name );
    }

    const SHORTEST_MASKED_VALUE = 4;

    const SHORTEST_MASKED_FRAGMENT = 8;

    const MASKED_FRAGMENT_SCAN = 4096;

    const MASKED_FRAGMENT_CHARACTERS = 2000000;

    const FEW_MASKED_WINDOWS = 256;

    const MASKED_STANDALONE_PLACES = 20000;

    const MANY_MASKED_VALUES = 64;

    const MASKED_SEARCH_COST = 134217728;

    private static $search_spent = 0;

    const QUOTED_JSON_FLAGS = array(
        0,
        JSON_UNESCAPED_SLASHES,
        JSON_UNESCAPED_UNICODE,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_APOS,
    );

    private function masked_values_of( $tool_name, $arguments ): array {
        $recorded = $this->redact_for_tool( $tool_name, $arguments );
        $pairs    = array( array( $arguments, $recorded ) );
        $tool     = is_string( $tool_name ) && $this->tool_registry ? $this->tool_registry->get_tool( $tool_name ) : null;
        if ( $tool instanceof \Easy_MCP_AI\Tools\Base_Tool && is_array( $arguments ) && is_array( $recorded ) ) {
            try {
                $pairs = $tool->masked_comparisons( $arguments, $recorded );
            } catch ( \Throwable $e ) {
                $pairs = array( array( $arguments, $recorded ) );
            }
        }
        $all = array(
            'values'     => array(),
            'words'      => array(),
            'standalone' => array(),
            'pieces'     => array(),
        );
        foreach ( $pairs as $pair ) {
            if ( ! is_array( $pair ) || ! array_key_exists( 0, $pair ) || ! array_key_exists( 1, $pair ) ) {
                continue;
            }
            foreach ( self::masked_values( $pair[0], $pair[1] ) as $list => $values ) {
                $all[ $list ] = array_merge( $all[ $list ], $values );
            }
        }
        foreach ( $all as $list => $values ) {
            $all[ $list ] = self::longest_first( array_values( array_unique( $values ) ) );
        }
        return $all;
    }

    private static function longest_first( array $list ): array {
        usort(
            $list,
            static function ( string $a, string $b ): int {
                return strlen( $b ) - strlen( $a );
            }
        );
        return $list;
    }

    private static function schema_maps_as_objects( $schema ) {
        if ( $schema instanceof \stdClass ) {
            $node = (array) $schema;
            return array() === $node ? $schema : (object) self::schema_maps_as_objects( $node );
        }
        if ( ! is_array( $schema ) ) {
            return $schema;
        }
        if ( array() === $schema ) {
            return new \stdClass();
        }
        foreach ( array( 'properties', 'patternProperties', '$defs', 'definitions' ) as $map_key ) {
            if ( isset( $schema[ $map_key ] ) && $schema[ $map_key ] instanceof \stdClass ) {
                $schema[ $map_key ] = (object) array_map( array( self::class, 'schema_maps_as_objects' ), (array) $schema[ $map_key ] );
            } elseif ( isset( $schema[ $map_key ] ) && is_array( $schema[ $map_key ] ) ) {
                $map = array_map( array( self::class, 'schema_maps_as_objects' ), $schema[ $map_key ] );
                $schema[ $map_key ] = array_values( $map ) === $map ? (object) $map : $map;
            }
        }
        if ( isset( $schema['items'] ) && array() === $schema['items'] ) {
            $schema['items'] = new \stdClass();
        }
        foreach ( array( 'allOf', 'anyOf', 'oneOf', 'prefixItems', 'items' ) as $list_key ) {
            if ( isset( $schema[ $list_key ] ) && is_array( $schema[ $list_key ] ) ) {
                $schema[ $list_key ] = array_values( $schema[ $list_key ] ) === $schema[ $list_key ]
                    ? array_map( array( self::class, 'schema_maps_as_objects' ), $schema[ $list_key ] )
                    : self::schema_maps_as_objects( $schema[ $list_key ] );
            }
        }
        foreach ( array( 'additionalProperties', 'additionalItems', 'contains', 'propertyNames', 'not', 'if', 'then', 'else' ) as $sub_key ) {
            if ( isset( $schema[ $sub_key ] ) ) {
                $schema[ $sub_key ] = self::schema_maps_as_objects( $schema[ $sub_key ] );
            }
        }
        return $schema;
    }

    public static function structured_content( $value ) {
        if ( array() === $value ) {
            return new \stdClass();
        }
        return is_array( $value ) && array_values( $value ) === $value ? null : $value;
    }

    private static function written_over( string $text, array $masked ): string {
        if ( '' === $text ) {
            return $text;
        }
        self::$search_spent = 0;
        $pieces = isset( $masked['pieces'] ) ? $masked['pieces'] : array();
        $chars  = array();
        $limit  = strlen( $text );
        if ( array() !== $pieces ) {
            $chars = array_slice( self::characters( $text ), 0, self::MASKED_FRAGMENT_SCAN + self::SHORTEST_MASKED_FRAGMENT - 1 );
            $limit = strlen( implode( '', array_slice( $chars, 0, self::MASKED_FRAGMENT_SCAN ) ) );
        }
        $marked = str_repeat( "\0", strlen( $text ) );
        $many   = 0;
        foreach ( array( 'values', 'words', 'standalone' ) as $list ) {
            $many += isset( $masked[ $list ] ) ? count( $masked[ $list ] ) : 0;
        }
        $grams = $many > self::MANY_MASKED_VALUES ? array() : null;
        foreach ( array( 'values', 'words', 'standalone' ) as $list ) {
            if ( ! isset( $masked[ $list ] ) ) {
                continue;
            }
            $kept = array();
            foreach ( $masked[ $list ] as $value ) {
                if ( null === $grams || self::may_appear( $text, $value, $grams ) ) {
                    $kept[] = $value;
                }
            }
            $masked[ $list ] = $kept;
        }
        foreach ( array( 'values', 'words' ) as $list ) {
            foreach ( isset( $masked[ $list ] ) ? $masked[ $list ] : array() as $value ) {
                self::mark_matches( $text, $value, $marked );
            }
        }
        if ( self::$search_spent > self::MASKED_SEARCH_COST ) {
            return \Easy_MCP_AI\Text_Redactor::MASK;
        }
        if ( array() !== $pieces && ! self::mark_fragments( $chars, $pieces, $marked ) ) {
            return \Easy_MCP_AI\Text_Redactor::MASK;
        }
        if ( ! empty( $masked['standalone'] ) && ( ! self::mark_standalone( $text, $masked['standalone'], $marked ) || self::$search_spent > self::MASKED_SEARCH_COST ) ) {
            return \Easy_MCP_AI\Text_Redactor::MASK;
        }
        $out  = '';
        $from = 0;
        if ( 0 < (int) preg_match_all( '/\x01+/', $marked, $runs, PREG_OFFSET_CAPTURE ) ) {
            foreach ( $runs[0] as $run ) {
                list( $start, $end ) = self::whole_characters( $text, array( $run[1], $run[1] + strlen( $run[0] ) ) );
                $start               = max( $start, $from );
                if ( $start >= $limit ) {
                    break;
                }
                $out .= substr( $text, $from, $start - $from ) . \Easy_MCP_AI\Text_Redactor::MASK;
                $from = max( $from, $end );
            }
        }
        return $from < $limit ? $out . substr( $text, $from, $limit - $from ) : $out;
    }

    private static function mark_standalone( string $text, array $values, string &$marked ): bool {
        $places   = array();
        $by_start = array();
        $by_end   = array();
        $first = strpos( $marked, "\0" );
        $last  = strrpos( $marked, "\0" );
        if ( false === $first || false === $last ) {
            return true;
        }
        foreach ( $values as $value ) {
            $from = max( 0, $first - strlen( $value ) + 1 );
            for ( $at = self::search( $text, $value, $from ); false !== $at && $at <= $last; $at = self::search( $text, $value, $at + 1 ) ) {
                if ( count( $places ) >= self::MASKED_STANDALONE_PLACES ) {
                    return false;
                }
                $index                                  = count( $places );
                $places[]                               = array( $at, $at + strlen( $value ) );
                $by_start[ $at ][]                      = $index;
                $by_end[ $at + strlen( $value ) ][]     = $index;
            }
        }
        $queue = array_keys( $places );
        $done  = array();
        while ( array() !== $queue ) {
            $index = array_pop( $queue );
            if ( isset( $done[ $index ] ) ) {
                continue;
            }
            list( $start, $end ) = $places[ $index ];
            if ( false === strpos( substr( $marked, $start, $end - $start ), "\0" ) ) {
                $done[ $index ] = true;
                continue;
            }
            if ( ! self::stands_alone( $text, $marked, $start, $end - $start ) ) {
                continue;
            }
            self::mark( $marked, $start, $end );
            $done[ $index ] = true;
            for ( $at = $start; $at <= $end; $at++ ) {
                foreach ( isset( $by_start[ $at ] ) && $at > $start ? $by_start[ $at ] : array() as $next ) {
                    $queue[] = $next;
                }
                foreach ( isset( $by_end[ $at ] ) && $at < $end ? $by_end[ $at ] : array() as $next ) {
                    $queue[] = $next;
                }
            }
        }
        return true;
    }

    private static function may_appear( string $text, string $value, array &$grams ): bool {
        $width = min( 4, strlen( $value ) );
        if ( ! isset( $grams[ $width ] ) ) {
            $grams[ $width ] = array();
            for ( $at = 0, $last = strlen( $text ) - $width; $at <= $last; $at++ ) {
                $grams[ $width ][ substr( $text, $at, $width ) ] = true;
            }
        }
        for ( $at = 0, $last = strlen( $value ) - $width; $at <= $last; $at++ ) {
            if ( ! isset( $grams[ $width ][ substr( $value, $at, $width ) ] ) ) {
                return false;
            }
        }
        return true;
    }

    private static function mark_matches( string $text, string $value, string &$marked ): void {
        $length = strlen( $value );
        $at     = self::first_place( $text, $value, $marked, 0 );
        while ( false !== $at ) {
            self::mark( $marked, $at, $at + $length );
            $hole = strpos( $marked, "\0", $at + 1 );
            if ( false === $hole ) {
                return;
            }
            $from                = max( $at + 1, $hole - $length + 1 );
            $window              = substr( $text, $from, $hole - $from + $length );
            $back                = strlen( $window ) >= $length && self::charge( ( strlen( $window ) - $length + 1 ) * $length ) ? strrpos( $window, $value ) : false;
            $at   = false !== $back ? $from + $back : self::first_place( $text, $value, $marked, $hole + 1 );
        }
    }

    private static function first_place( string $text, string $value, string $marked, int $from ) {
        if ( $from >= strlen( $text ) ) {
            return false;
        }
        $hole = strpos( $marked, "\0", $from );
        if ( false === $hole ) {
            return false;
        }
        return self::search( $text, $value, max( $from, $hole - strlen( $value ) + 1 ) );
    }

    private static function search( string $text, string $value, int $from ) {
        $length = strlen( $value );
        $places = strlen( $text ) - $from - $length + 1;
        if ( $places <= 0 ) {
            return false;
        }
        if ( ! self::charge( $places * $length ) ) {
            return false;
        }
        $at = strpos( $text, $value, $from );
        if ( false !== $at ) {
            self::$search_spent -= (int) ( ( $places - ( $at - $from + 1 ) ) * $length );
        }
        return $at;
    }

    private static function charge( $cost ): bool {
        if ( self::$search_spent + $cost > self::MASKED_SEARCH_COST ) {
            self::$search_spent = self::MASKED_SEARCH_COST + 1;
            return false;
        }
        self::$search_spent += (int) $cost;
        return true;
    }

    private static function mark( string &$marked, int $start, int $end ): void {
        for ( $at = $start; $at < $end; $at++ ) {
            $marked[ $at ] = "\1";
        }
    }

    private static function characters( string $text ): array {
        $chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
        if ( is_array( $chars ) ) {
            return $chars;
        }
        return '' === $text ? array() : str_split( $text );
    }

    private static function stands_alone( string $text, string $marked, int $at, int $length ): bool {
        $size = strlen( $text );
        if ( $at > 0 && "\1" !== $marked[ $at - 1 ] ) {
            $start = $at - 1;
            while ( $start > 0 && 0x80 === ( ord( $text[ $start ] ) & 0xC0 ) ) {
                --$start;
            }
            if ( self::is_word_character( substr( $text, $start, $at - $start ) ) ) {
                return false;
            }
        }
        $end = $at + $length;
        if ( $end < $size && "\1" !== $marked[ $end ] ) {
            $stop = $end + 1;
            while ( $stop < $size && 0x80 === ( ord( $text[ $stop ] ) & 0xC0 ) ) {
                ++$stop;
            }
            if ( self::is_word_character( substr( $text, $end, $stop - $end ) ) ) {
                return false;
            }
        }
        return true;
    }

    private static function is_word_character( string $char ): bool {
        return 1 === preg_match( '/^[\p{L}\p{N}_-]$/u', $char );
    }

    private static function whole_characters( string $text, array $span ): array {
        list( $start, $end ) = $span;
        $size = strlen( $text );
        while ( $start > 0 && 0x80 === ( ord( $text[ $start ] ) & 0xC0 ) ) {
            --$start;
        }
        while ( $end < $size && 0x80 === ( ord( $text[ $end ] ) & 0xC0 ) ) {
            ++$end;
        }
        return array( $start, $end );
    }

    private static function mark_fragments( array $chars, array $values, string &$marked ): bool {
        $width = self::SHORTEST_MASKED_FRAGMENT;
        $count = count( $chars );
        if ( $count < $width ) {
            return true;
        }
        $offsets = self::offsets( $chars );
        $text    = implode( '', $chars );
        $windows = array();
        for ( $at = 0; $at + $width <= $count; $at++ ) {
            $windows[ substr( $text, $offsets[ $at ], $offsets[ $at + $width ] - $offsets[ $at ] ) ][] = $at;
        }
        $budget = self::MASKED_FRAGMENT_CHARACTERS;
        foreach ( $values as $value ) {
            if ( count( $windows ) <= self::FEW_MASKED_WINDOWS ) {
                $budget -= strlen( $value );
                if ( $budget < 0 ) {
                    return false;
                }
                foreach ( $windows as $window => $starts ) {
                    $found = self::search( $value, (string) $window, 0 );
                    if ( self::$search_spent > self::MASKED_SEARCH_COST ) {
                        return false;
                    }
                    if ( false !== $found ) {
                        $reach = 0;
                        foreach ( $starts as $start ) {
                            self::mark( $marked, max( $offsets[ $start ], $reach ), $offsets[ $start + $width ] );
                            $reach = $offsets[ $start + $width ];
                        }
                        unset( $windows[ $window ] );
                    }
                }
                if ( array() === $windows ) {
                    break;
                }
                continue;
            }
            $value_chars = self::characters( $value );
            $length      = count( $value_chars );
            $budget     -= $length;
            if ( $budget < 0 ) {
                return false;
            }
            $value_offsets = self::offsets( $value_chars );
            for ( $at = 0; $at + $width <= $length; $at++ ) {
                $window = substr( $value, $value_offsets[ $at ], $value_offsets[ $at + $width ] - $value_offsets[ $at ] );
                if ( isset( $windows[ $window ] ) ) {
                    $reach = 0;
                    foreach ( $windows[ $window ] as $start ) {
                        self::mark( $marked, max( $offsets[ $start ], $reach ), $offsets[ $start + $width ] );
                        $reach = $offsets[ $start + $width ];
                    }
                    unset( $windows[ $window ] );
                }
            }
            if ( array() === $windows ) {
                break;
            }
        }
        return true;
    }

    private static function offsets( array $chars ): array {
        $offsets = array( 0 );
        $at      = 0;
        foreach ( $chars as $char ) {
            $at       += strlen( $char );
            $offsets[] = $at;
        }
        return $offsets;
    }

    private static function masked_values( $sent, $recorded ): array {
        $values     = array();
        $words      = array();
        $standalone = array();
        $pieces     = array();
        $whole      = array();
        $known      = self::masked_parts( $sent, $recorded, $whole );
        $add        = static function ( string $piece ) use ( &$values, &$standalone ): void {
            $trimmed = trim( $piece );
            if ( ! self::is_secret_text( $trimmed ) ) {
                return;
            }
            $into = strlen( $trimmed ) >= self::SHORTEST_MASKED_VALUE;
            foreach ( self::quoted_forms( $trimmed ) as $form ) {
                if ( $into ) {
                    $values[ $form ] = true;
                } else {
                    $standalone[ $form ] = true;
                }
            }
            if ( $trimmed !== $piece ) {
                foreach ( self::quoted_forms( $piece ) as $form ) {
                    if ( $form === $piece ) {
                        continue;
                    }
                    if ( $into ) {
                        $values[ $form ] = true;
                    } else {
                        $standalone[ $form ] = true;
                    }
                }
            }
        };
        foreach ( $whole as $value ) {
            $add( (string) $value );
        }
        foreach ( $known as $part ) {
            $part = (string) $part;
            $add( $part );
            $lines = preg_split( '/\R/u', $part );
            foreach ( is_array( $lines ) ? $lines : explode( "\n", $part ) as $line ) {
                $add( (string) $line );
            }
            $split = preg_split( '/\s+/u', $part, -1, PREG_SPLIT_NO_EMPTY );
            foreach ( is_array( $split ) ? $split : preg_split( '/[ \t\r\n]+/', $part, -1, PREG_SPLIT_NO_EMPTY ) as $word ) {
                if ( self::is_secret_text( (string) $word ) ) {
                    foreach ( self::quoted_forms( (string) $word ) as $form ) {
                        if ( strlen( (string) $word ) >= self::SHORTEST_MASKED_FRAGMENT ) {
                            $words[ $form ] = true;
                        } else {
                            $standalone[ $form ] = true;
                        }
                    }
                }
            }
            if ( strlen( trim( $part ) ) >= self::SHORTEST_MASKED_FRAGMENT && self::is_secret_text( $part ) ) {
                foreach ( self::quoted_forms( $part ) as $form ) {
                    $pieces[ $form ] = true;
                }
            }
        }
        return array(
            'values'     => self::longest_first( array_map( 'strval', array_keys( $values ) ) ),
            'words'      => self::longest_first( array_map( 'strval', array_keys( $words ) ) ),
            'standalone' => self::longest_first( array_map( 'strval', array_keys( $standalone ) ) ),
            'pieces'     => self::longest_first( array_map( 'strval', array_keys( $pieces ) ) ),
        );
    }

    private static function quoted_forms( string $text ): array {
        $forms = array( $text => true );
        foreach ( self::QUOTED_JSON_FLAGS as $flags ) {
            $json = wp_json_encode( $text, $flags );
            if ( is_string( $json ) && strlen( $json ) > 2 ) {
                $forms[ substr( $json, 1, -1 ) ] = true;
            }
        }
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- the form an error quotes the value in.
        $forms[ substr( var_export( $text, true ), 1, -1 ) ] = true;
        $printable = preg_replace_callback(
            '/[\x00-\x1F\x7F]/',
            static function ( array $byte ): string {
                $named = array(
                    "\n" => '\\n',
                    "\r" => '\\r',
                    "\t" => '\\t',
                    "\0" => '\\0',
                );
                return isset( $named[ $byte[0] ] ) ? $named[ $byte[0] ] : sprintf( '\\x%02X', ord( $byte[0] ) );
            },
            $text
        );
        if ( is_string( $printable ) ) {
            $forms[ $printable ] = true;
        }
        return array_map( 'strval', array_keys( $forms ) );
    }

    private static function is_secret_text( string $text ): bool {
        $text  = str_replace( \Easy_MCP_AI\Text_Redactor::MASK, '', $text );
        $found = preg_match( '/[\p{L}\p{N}]/u', $text );
        return false === $found ? 1 === preg_match( '/[A-Za-z0-9\x80-\xff]/', $text ) : 1 === $found;
    }

    private static function masked_parts( $sent, $recorded, array &$whole ): array {
        if ( $sent === $recorded ) {
            return array();
        }
        if ( is_array( $sent ) ) {
            $parts = array();
            foreach ( $sent as $key => $value ) {
                $parts = array_merge( $parts, self::masked_parts( $value, is_array( $recorded ) && array_key_exists( $key, $recorded ) ? $recorded[ $key ] : null, $whole ) );
            }
            return $parts;
        }
        if ( is_string( $sent ) && is_array( $recorded ) ) {
            $decoded = json_decode( $sent, true );
            if ( is_array( $decoded ) ) {
                return self::masked_parts( $decoded, $recorded, $whole );
            }
        }
        if ( ! is_scalar( $sent ) ) {
            return array();
        }
        if ( \Easy_MCP_AI\Text_Redactor::MASK === $recorded ) {
            return array( (string) $sent );
        }
        if ( is_string( $sent ) && is_string( $recorded ) ) {
            $words = self::masked_words( $sent, $recorded );
            $words = null === $words ? self::masked_word_run( self::shell_words( $sent ), self::shell_words( $recorded ) ) : $words;
            $spans = false === strpos( $recorded, \Easy_MCP_AI\Text_Redactor::MASK ) ? null : self::masked_spans( $sent, $recorded );
            if ( null !== $words || null !== $spans ) {
                return array_merge( null === $spans ? array() : $spans, null === $words ? array() : $words );
            }
        }
        $whole[] = (string) $sent;
        return array();
    }

    private static function masked_words( string $sent, string $recorded ): ?array {
        $sent_words     = self::shell_words( $sent );
        $recorded_words = self::shell_words( $recorded );
        if ( count( $sent_words ) !== count( $recorded_words ) ) {
            return null;
        }
        $parts = array();
        foreach ( $sent_words as $index => $word ) {
            if ( $word !== $recorded_words[ $index ] ) {
                $spans = self::masked_spans( $word, $recorded_words[ $index ] );
                $parts = array_merge( $parts, null === $spans ? array( $word ) : $spans );
            }
        }
        return $parts;
    }

    private static function masked_word_run( array $sent, array $recorded ): ?array {
        $at = array_search( \Easy_MCP_AI\Text_Redactor::MASK, $recorded, true );
        if ( false === $at ) {
            return null;
        }
        $before = array_slice( $recorded, 0, (int) $at );
        $after  = array_slice( $recorded, (int) $at + 1 );
        if ( in_array( \Easy_MCP_AI\Text_Redactor::MASK, $after, true ) ) {
            return null;
        }
        $end = count( $sent ) - count( $after );
        if ( array_slice( $sent, max( 0, $end ) ) !== $after ) {
            return null;
        }
        for ( $start = 0; $start + count( $before ) <= $end; $start++ ) {
            if ( array_slice( $sent, $start, count( $before ) ) === $before ) {
                $from = $start + count( $before );
                return $from < $end ? array( implode( ' ', array_slice( $sent, $from, $end - $from ) ) ) : array();
            }
        }
        return null;
    }

    private static function shell_words( string $text ): array {
        $words  = array();
        $word   = '';
        $inside = false;
        $quote  = '';
        $length = strlen( $text );
        for ( $i = 0; $i < $length; $i++ ) {
            $char = $text[ $i ];
            if ( "'" === $quote ) {
                if ( "'" === $char ) {
                    $quote = '';
                } else {
                    $word .= $char;
                }
                continue;
            }
            if ( '"' === $quote ) {
                if ( '\\' === $char && $i + 1 < $length && "\n" === $text[ $i + 1 ] ) {
                    ++$i;
                } elseif ( '\\' === $char && $i + 1 < $length && false !== strpos( '"\\$`', $text[ $i + 1 ] ) ) {
                    $word .= $text[ ++$i ];
                } elseif ( '"' === $char ) {
                    $quote = '';
                } else {
                    $word .= $char;
                }
                continue;
            }
            if ( '\\' === $char && $i + 1 < $length && "\n" === $text[ $i + 1 ] ) {
                ++$i;
            } elseif ( '\\' === $char && $i + 1 < $length ) {
                $word  .= $text[ ++$i ];
                $inside = true;
            } elseif ( "'" === $char || '"' === $char ) {
                $quote  = $char;
                $inside = true;
            } elseif ( ctype_space( $char ) ) {
                if ( $inside ) {
                    $words[] = $word;
                    $word    = '';
                    $inside  = false;
                }
            } else {
                $word  .= $char;
                $inside = true;
            }
        }
        if ( $inside ) {
            $words[] = $word;
        }
        return $words;
    }

    private static function masked_spans( string $sent, string $recorded ): ?array {
        $pieces = explode( \Easy_MCP_AI\Text_Redactor::MASK, $recorded );
        $last   = count( $pieces ) - 1;
        if ( 0 === $last || 0 !== strncmp( $sent, $pieces[0], strlen( $pieces[0] ) ) ) {
            return null;
        }
        $spans = array();
        $at    = strlen( $pieces[0] );
        for ( $i = 1; $i <= $last; $i++ ) {
            $after = $pieces[ $i ];
            if ( $i === $last ) {
                $end = strlen( $sent ) - strlen( $after );
                if ( $end < $at || substr( $sent, $end ) !== $after ) {
                    return null;
                }
            } else {
                $end = '' === $after ? false : strpos( $sent, $after, $at );
                if ( false === $end ) {
                    return null;
                }
            }
            $spans[] = substr( $sent, $at, $end - $at );
            $at      = $end + strlen( $after );
        }
        return $spans;
    }

    private static function redact_sensitive_args( $args ) {
        return \Easy_MCP_AI\Nested_Secrets::for_record(
            $args,
            static function ( $key, $value ): ?string {
                return self::is_sensitive_argument( (string) $key ) && ! \Easy_MCP_AI\Nested_Secrets::holds_nothing( $value ) ? '[REDACTED]' : null;
            }
        );
    }

    private static function get_client_ip() {
        if ( class_exists( '\Easy_MCP_AI\Client_IP' ) ) {
            $ip = (string) \Easy_MCP_AI\Client_IP::get();
            return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
        }
        if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        } else {
            $ip = '';
        }
        return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
    }

    public static function matches_tool_patterns( $tool_name, array $patterns ) {
        if ( empty( $patterns ) ) {
            return true;
        }
        foreach ( $patterns as $pattern ) {
            $pattern = trim( (string) $pattern );
            if ( '' === $pattern ) {
                continue;
            }
            if ( false === strpos( $pattern, '*' ) && false === strpos( $pattern, '?' ) ) {
                $pattern = '*' . $pattern . '*';
            }
            if ( fnmatch( $pattern, $tool_name ) ) {
                return true;
            }
        }
        return false;
    }

    private function tool_matches_pattern_filter( $tool_name ) {
        return self::matches_tool_patterns( $tool_name, (array) $this->allowed_tool_patterns );
    }

    public function get_session_manager() {
        return $this->session_manager;
    }
}
