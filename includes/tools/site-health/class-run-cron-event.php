<?php
namespace Easy_MCP_AI\Tools\Site_Health;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Text_Redactor;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Run_Cron_Event extends Base_Tool {

    const OWN_PREFIX = 'easy_mcp_ai_';

    const OUTPUT_LIMIT = 16384;

    const TIME_LIMIT = 300;

    const EXITING_CALLBACKS = array(
        array(
            'class'   => 'WP_Background_Process',
            'suffix'  => true,
            'methods' => array( 'handle_cron_healthcheck' ),
            'what'    => 'a background-process health check',
        ),
        array(
            'class'   => 'UpdraftPlus',
            'suffix'  => false,
            'methods' => array( 'backup_files', 'backup_database', 'backupnow_files', 'backupnow_database', 'backup_all', 'backup_resume' ),
            'what'    => 'an UpdraftPlus backup job',
        ),
    );

    public function get_name() {
        return 'wp_run_cron_event';
    }

    public function get_description() {
        return 'Run one scheduled WP-Cron event now, the way wp-cron.php and `wp cron event run` do: a recurring event is rescheduled to its next occurrence and the due instance removed, a one-off event is removed, then the hook fires with its STORED arguments. Required: `hook` (exact name). Optional: `key` (instance key from wp_list_cron_events) or `args` (the exact stored argument array) to pick one instance when the hook has several; with neither, exactly one instance must exist. Refuses a hook that is not scheduled, every easy_mcp_ai_* hook (use the plugin admin screens for those), and a hook with a callback known to end the PHP request, so the call could get no reply (a handle_cron_healthcheck() of a class named, or extending one named, *WP_Background_Process; an UpdraftPlus backup job); WP-Cron runs those on its own schedule. The callback runs as no logged-in user, exactly like real cron, so it cannot borrow your permissions. Returns { hook, key, args (redacted), schedule, next_run (after this run, or null), had_callbacks, duration_ms, output (echoed text, redacted, truncated at 16 KB), output_truncated, error (null, or the callback\'s exception message) }. Requires manage_options; on multisite only a network administrator, because core\'s update-check and automatic-update events act on the whole network.';
    }

    public function get_category() {
        return 'site_health';
    }

    public function get_required_capability() {
        return Site_Health_Guard::required_capability();
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'openWorldHint'   => true,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'hook' => array(
                    'type'        => 'string',
                    'description' => 'Exact hook name of a scheduled event, as listed by wp_list_cron_events.',
                ),
                'key'  => array(
                    'type'        => 'string',
                    'description' => 'Instance key from wp_list_cron_events, to pick one instance of a hook scheduled several times.',
                ),
                'args' => array(
                    'type'        => 'array',
                    'items'       => new \stdClass(),
                    'description' => 'The exact stored argument array of the instance to run. Must match the scheduled arguments exactly; it never replaces them.',
                ),
            ),
            'required'   => array( 'hook' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'hook' ) );
        Site_Health_Guard::require_network_admin_on_multisite( 'run cron events' );

        $hook = is_string( $arguments['hook'] ) ? trim( $arguments['hook'] ) : '';
        if ( '' === $hook ) {
            throw new \InvalidArgumentException( 'hook must be a non-empty string.' );
        }
        if ( 0 === strpos( $hook, self::OWN_PREFIX ) ) {
            throw new \RuntimeException( sprintf( 'Refused: %s belongs to Easy MCP AI. Its scheduled tasks are run from the plugin\'s own admin screens, not through this tool.', $hook ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $event = $this->select_event( $hook, $arguments );
        self::refuse_if_a_callback_exits( $hook );
        self::refuse_a_theme_post_publish( $event );

        return $this->consume_and_run( $event );
    }

    private static function refuse_a_theme_post_publish( array $event ): void {
        if ( 'publish_future_post' !== $event['hook'] ) {
            return;
        }
        $args    = array_values( (array) $event['args'] );
        $refusal = \Easy_MCP_AI\Tools\Theme_Posts::publish_refusal( $args[0] ?? 0 );
        if ( null !== $refusal ) {
            throw $refusal;
        }
    }

    private static function refuse_if_a_callback_exits( $hook ) {
        $wp_hook = $GLOBALS['wp_filter'][ $hook ] ?? null;
        if ( ! is_object( $wp_hook ) || ! isset( $wp_hook->callbacks ) || ! is_array( $wp_hook->callbacks ) ) {
            return;
        }
        foreach ( $wp_hook->callbacks as $callbacks ) {
            foreach ( (array) $callbacks as $callback ) {
                $exiting = self::exiting_callback( $callback['function'] ?? null );
                if ( null !== $exiting ) {
                    throw Detailed_Runtime_Error::fitted( sprintf( 'Refused: %1$s has %2$s, which can end the PHP request, so this call could get no reply. Nothing was changed. The callback is %3$s::%4$s(); WP-Cron runs the hook on its own schedule.', $hook, $exiting['what'], $exiting['class'], $exiting['method'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
        }
    }

    private static function exiting_callback( $function ) {
        if ( is_string( $function ) && false !== strpos( $function, '::' ) ) {
            $split    = strrpos( $function, '::' );
            $function = array( substr( $function, 0, $split ), substr( $function, $split + 2 ) );
        } elseif ( $function instanceof \Closure ) {
            $function = self::closure_method( $function );
        }
        if ( ! is_array( $function ) || ! isset( $function[0], $function[1] ) || ! is_string( $function[1] ) ) {
            return null;
        }
        $class     = is_object( $function[0] ) ? get_class( $function[0] ) : $function[0];
        $method    = $function[1];
        $qualifier = null;
        if ( false !== strpos( $method, '::' ) ) {
            list( $qualifier, $method ) = explode( '::', $method, 2 );
        }
        $rules = self::rules_for_method( $method );
        if ( array() === $rules || ! is_string( $class ) || ! class_exists( $class ) ) {
            return null;
        }
        if ( null !== $qualifier ) {
            $class = self::qualified_class( $class, $qualifier );
            if ( null === $class ) {
                return null;
            }
        }
        $class = ( new \ReflectionClass( $class ) )->getName();
        $names = array_merge( array( $class ), array_values( (array) class_parents( $class, false ) ) );
        foreach ( $rules as $rule ) {
            foreach ( $names as $name ) {
                if ( self::class_name_matches( $name, $rule ) ) {
                    return array(
                        'class'  => $class,
                        'method' => $rule['method'],
                        'what'   => $rule['what'],
                    );
                }
            }
        }
        return null;
    }

    private static function rules_for_method( $method ) {
        $rules = array();
        foreach ( self::EXITING_CALLBACKS as $entry ) {
            foreach ( $entry['methods'] as $listed ) {
                if ( 0 === strcasecmp( $method, $listed ) ) {
                    $rules[] = array(
                        'class'  => $entry['class'],
                        'suffix' => $entry['suffix'],
                        'method' => $listed,
                        'what'   => $entry['what'],
                    );
                }
            }
        }
        return $rules;
    }

    private static function class_name_matches( $name, array $rule ) {
        if ( ! $rule['suffix'] ) {
            return 0 === strcasecmp( $name, $rule['class'] );
        }
        $length = strlen( $rule['class'] );
        return strlen( $name ) >= $length && 0 === strcasecmp( substr( $name, -$length ), $rule['class'] );
    }

    private static function qualified_class( $receiver, $qualifier ) {
        switch ( strtolower( $qualifier ) ) {
            case 'self':
                return $receiver;
            case 'static':
                return null;
            case 'parent':
                $parent = get_parent_class( $receiver );
                return false === $parent ? null : $parent;
        }
        return class_exists( $qualifier ) && is_a( $receiver, $qualifier, true ) ? $qualifier : null;
    }

    private static function closure_method( \Closure $closure ) {
        $reflection = new \ReflectionFunction( $closure );
        $owner      = $reflection->getClosureThis();
        if ( null === $owner ) {
            $scope = $reflection->getClosureScopeClass();
            $owner = null === $scope ? null : $scope->getName();
        }
        return null === $owner ? null : array( $owner, $reflection->getName() );
    }

    private function select_event( $hook, array $arguments ) {
        $matches = array();
        foreach ( Site_Health_Guard::cron_events() as $event ) {
            if ( $event['hook'] === $hook ) {
                $matches[] = $event;
            }
        }
        if ( empty( $matches ) ) {
            throw new \RuntimeException( sprintf( 'No scheduled event for hook %s. Only scheduled events can be run; see wp_list_cron_events.', $hook ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $want = self::wanted_key( $arguments );
        if ( null !== $want ) {
            $matches = array_values( array_filter( $matches, static function ( $e ) use ( $want ) {
                return $e['key'] === $want;
            } ) );
            if ( empty( $matches ) ) {
                throw new \RuntimeException( sprintf( 'Hook %s has no scheduled instance with those arguments. Use the key from wp_list_cron_events.', $hook ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }

        self::refuse_if_ambiguous( $hook, $matches );

        return $matches[0];
    }

    private static function wanted_key( array $arguments ) {
        if ( isset( $arguments['key'] ) && '' !== $arguments['key'] ) {
            return (string) $arguments['key'];
        }
        if ( ! array_key_exists( 'args', $arguments ) || null === $arguments['args'] ) {
            return null;
        }
        if ( ! is_array( $arguments['args'] ) ) {
            throw new \InvalidArgumentException( 'args must be an array.' );
        }
        return md5( serialize( $arguments['args'] ) );
    }

    private static function refuse_if_ambiguous( $hook, array $matches ) {
        if ( count( array_unique( array_column( $matches, 'key' ) ) ) <= 1 ) {
            return;
        }
        $list = array();
        $stored = \Easy_MCP_AI\Credential_Options::value_masks();
        foreach ( $matches as $e ) {
            $args   = \Easy_MCP_AI\Nested_Secrets::for_reply( Text_Redactor::redact_value( $e['args'] ), $stored )[0];
            $list[] = $e['key'] . ' (args ' . wp_json_encode( $args ) . ', next run ' . Site_Health_Guard::iso_utc( $e['timestamp'] ) . ')';
        }
        throw new \RuntimeException( sprintf( 'Hook %1$s is scheduled %2$d times with different arguments; pass `key` to choose one: %3$s', $hook, count( $matches ), implode( '; ', $list ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private function consume_and_run( array $event ) {
        $hook = $event['hook'];
        $args = $event['args'];
        $ts   = $event['timestamp'];

        if ( false !== $event['schedule'] ) {
            $rescheduled = \wp_reschedule_event( $ts, $event['schedule'], $hook, $args, true );
            if ( \is_wp_error( $rescheduled ) || false === $rescheduled ) {
                $reason = \is_wp_error( $rescheduled ) ? $rescheduled->get_error_message() : 'unknown error';
                throw new \RuntimeException( sprintf( 'Not run: the recurring event %1$s could not be rescheduled (%2$s). Nothing was changed.', $hook, $reason ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }

        $unscheduled = \wp_unschedule_event( $ts, $hook, $args, true );
        if ( \is_wp_error( $unscheduled ) || false === $unscheduled ) {
            $reason = \is_wp_error( $unscheduled ) ? $unscheduled->get_error_message() : 'unknown error';
            throw new \RuntimeException( sprintf( 'Not run: the due instance of %1$s could not be removed from the schedule (%2$s), so running it now could run it twice.', $hook, $reason ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $had_callbacks = function_exists( 'has_action' ) ? (bool) \has_action( $hook ) : true;
        $run           = $this->run_callbacks( $hook, $args );

        $next = null;
        foreach ( Site_Health_Guard::cron_events() as $row ) {
            if ( $row['hook'] === $hook && $row['key'] === $event['key'] ) {
                $next = $row['timestamp'];
                break;
            }
        }

        return array(
            'hook'             => $hook,
            'key'              => $event['key'],
            'args'             => Text_Redactor::redact_value( $args ),
            'schedule'         => Site_Health_Guard::describe_schedule( $event['schedule'], $event['interval'] ),
            'scheduled_for'    => Site_Health_Guard::iso_utc( $ts ),
            'next_run'         => Site_Health_Guard::iso_utc( $next ),
            'had_callbacks'    => $had_callbacks,
            'duration_ms'      => $run['duration_ms'],
            'output'           => $run['output'],
            'output_truncated' => $run['output_truncated'],
            'error'            => $run['error'],
        );
    }

    private function run_callbacks( $hook, array $args ) {
        $this->raise_time_limit();

        $captured  = '';
        $truncated = false;
        $error     = null;
        $previous  = \get_current_user_id();
        $level     = ob_get_level();
        $started   = microtime( true );

        ob_start(
            static function ( $buffer ) use ( &$captured, &$truncated ) {
                $room = self::OUTPUT_LIMIT - strlen( $captured );
                if ( $room > 0 ) {
                    $captured .= substr( $buffer, 0, $room );
                }
                if ( strlen( $buffer ) > max( 0, $room ) ) {
                    $truncated = true;
                }
                return '';
            },
            4096
        );
        \add_filter( 'wp_doing_cron', '__return_true', PHP_INT_MAX );
        \wp_set_current_user( 0 );
        try {
            \do_action_ref_array( $hook, $args );
        } catch ( \Throwable $e ) {
            $error = get_class( $e ) . ': ' . $e->getMessage();
        } finally {
            \wp_set_current_user( $previous );
            \remove_filter( 'wp_doing_cron', '__return_true', PHP_INT_MAX );
            while ( ob_get_level() > $level ) {
                ob_end_clean();
            }
        }

        if ( null !== $error && class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) ) {
            $error = \Easy_MCP_AI\MCP\Server::sanitize_error_message( $error );
        }

        return array(
            'duration_ms'      => (int) round( ( microtime( true ) - $started ) * 1000 ),
            'output'           => Text_Redactor::redact( $captured ),
            'output_truncated' => $truncated,
            'error'            => null === $error ? null : Text_Redactor::redact( $error ),
        );
    }

    private function raise_time_limit() {
        $current = (int) ini_get( 'max_execution_time' );
        if ( 0 === $current || $current >= self::TIME_LIMIT ) {
            return;
        }
        if ( function_exists( 'set_time_limit' ) && false === strpos( (string) ini_get( 'disable_functions' ), 'set_time_limit' ) ) {
            @set_time_limit( self::TIME_LIMIT ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
        }
    }
}
