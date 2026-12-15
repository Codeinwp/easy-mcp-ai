<?php
namespace Easy_MCP_AI\Cli_Router\Handlers;

use Easy_MCP_AI\Cli_Router\Batch;
use Easy_MCP_AI\Cli_Router\Command_Handler;
use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\Cli_Router\Formatter;
use Easy_MCP_AI\Cli_Router\Invocation;
use Easy_MCP_AI\Cli_Router\Output;
use Easy_MCP_AI\Cli_Router\Read_Value;
use Easy_MCP_AI\Cli_Router\Self_Protection;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Cron_Handler extends Command_Handler {

    const ROW_CAP = 1000;

    const DELETE_FAILED = 'WordPress did not unschedule %1$d of %2$d cron events: a plugin may have stopped it, the cron option was not saved, or it still holds them. Deleted: %3$d.';
    const DELETE_UNREAD = "A database error stopped the cron option being read back, so whether the cron event '%s' was unscheduled is not known.";

    const LIST_FILTERS = array( 'hook', 'next_run_gmt', 'next_run_relative', 'recurrence' );

    const TIME_FORMAT = 'Y-m-d H:i:s';

    const NO_EVENTS = 'You currently have no scheduled cron events.';

    const OVER_ROW_CAP = "wp_cli_run lists at most %1\$d cron events in one 'cron event list', and %2\$d match. Narrow it with --hook=<hook>, or ask for --format=count.";

    const NOT_A_FILTER = ' --%s parameter is not available through wp_cli_run: WP-CLI\'s cron event list filters only by hook, next_run_gmt, next_run_relative and recurrence, and would ignore it';

    const SKIPPED = 'Self-protection: wp_cli_run left out %1$d cron %2$s it never %3$s: %4$s.';

    const UNSCHEDULE_FAILED = "Failed to unschedule events for hook '%s'.";

    const SCHEDULE_KEPT = "WordPress did not schedule the event for hook '%s': it answered that it had, and no event with that hook and those arguments is scheduled. A pre_schedule_event filter that answers in WordPress's place does this.";

    const UNSCHEDULE_KEPT = "WordPress did not unschedule the events for hook '%1\$s': %2\$d of %3\$d %4\$s still scheduled. A pre_unschedule_hook filter that answers in WordPress's place does this.";

    const MATCH_ARGS_ONE_HOOK = 'The --match-args parameter requires exactly one hook name.';

    const MATCH_ARGS_ALONE = 'The --match-args parameter cannot be combined with --all or --due-now.';

    const NOT_RECORDED = 'Cron: change history does not record the cron option (scheduled events), by design.';

    public function preflight_schedule( Invocation $inv, Context $ctx ): void {
        $this->preflight_hook( $inv, $ctx );
        $this->refuse_theme_post_publish( (string) ( array_key_exists( 0, $inv->args ) ? $inv->args[0] : '' ), $inv->assoc, $ctx );
    }

    private function refuse_theme_post_publish( string $hook, array $assoc_args, Context $ctx ): void {
        if ( 'publish_future_post' !== $hook ) {
            return;
        }
        $args    = array_values( $assoc_args );
        $refusal = $this->theme_post_publish_refusal( $args[0] ?? 0 );
        if ( null !== $refusal ) {
            $ctx->out->error( $refusal );
        }
    }

    protected function theme_post_publish_refusal( $post ): ?string {
        $refusal = \Easy_MCP_AI\Tools\Theme_Posts::publish_refusal( $post );
        return null === $refusal ? null : $refusal->getMessage();
    }

    public function preflight_hook( Invocation $inv, Context $ctx ): void {
        $this->guard( (string) ( array_key_exists( 0, $inv->args ) ? $inv->args[0] : '' ), $ctx );
    }

    public function preflight_delete( Invocation $inv, Context $ctx ): void {
        foreach ( array_values( $inv->args ) as $hook ) {
            $this->guard( (string) $hook, $ctx );
        }
        $scratch = new Output( $ctx->out->is_quiet() );
        try {
            $events = $this->selection( $inv, $scratch );
        } catch ( \Easy_MCP_AI\Cli_Router\Cli_Exit $e ) {
            foreach ( $scratch->warnings() as $warning ) {
                $ctx->out->warning( $warning );
            }
            foreach ( $scratch->errors() as $error ) {
                $ctx->out->error_continue( $error );
            }
            throw $e;
        }
        $count = count( self::split_protected( $events )[0] );
        if ( $count > Batch::cap( $inv ) ) {
            $ctx->out->error( sprintf( Batch::OVER_CAP, Batch::cap( $inv ), $inv->command, $count ) );
        }
    }

    public function preflight_list( Invocation $inv, Context $ctx ): void {
        $errors = array();
        foreach ( array_keys( $inv->assoc ) as $key ) {
            $key = (string) $key;
            if ( in_array( $key, array( 'fields', 'field', 'format' ), true ) || in_array( $key, self::LIST_FILTERS, true ) ) {
                continue;
            }
            $errors[] = sprintf( self::NOT_A_FILTER, $key );
        }
        if ( $errors ) {
            $ctx->out->error( "Parameter errors:\n" . implode( "\n", $errors ) );
        }
    }

    public function list_( Invocation $inv, Context $ctx ): void {
        $assoc_args = $inv->assoc;
        $formatter  = $this->formatter( $ctx, $assoc_args, self::LIST_FILTERS, 'event' );

        $events = self::cron_events( $this->cron_array(), $this->schedules(), $ctx->out, $this->clock() );

        if ( null === $events ) {
            $events = array();
        }

        if ( in_array( 'actions', (array) $formatter->fields, true ) ) {
            $actions = array();
            foreach ( $events as $event ) {
                $hook = (string) $event->hook;
                if ( ! isset( $actions[ $hook ] ) ) {
                    $actions[ $hook ] = $this->hook_actions( $hook );
                }
                $event->actions = $actions[ $hook ];
            }
        }

        $events = self::filter_events( $events, $assoc_args );

        if ( count( $events ) > self::ROW_CAP && 'count' !== $formatter->format ) {
            $ctx->out->error( sprintf( self::OVER_ROW_CAP, self::ROW_CAP, count( $events ) ) );
        }

        if ( 'ids' === $formatter->format ) {
            $hooks = array();
            foreach ( $events as $event ) {
                $hooks[] = $event->hook;
            }
            $ctx->out->out( implode( ' ', $hooks ) );
        } else {
            if ( self::shows_args( $formatter ) && 'count' !== $formatter->format ) {
                $events = self::redact_args( $events, $ctx );
            }
            $formatter->display_items( $events );
        }
    }

    private static function filter_events( array $events, array $assoc_args ): array {
        foreach ( $events as $key => $event ) {
            foreach ( self::LIST_FILTERS as $field ) {
                if ( ! empty( $assoc_args[ $field ] ) && $event->{$field} !== $assoc_args[ $field ] ) {
                    unset( $events[ $key ] );
                    break;
                }
            }
        }
        return $events;
    }

    private static function shows_args( Formatter $formatter ): bool {
        return in_array( 'args', (array) $formatter->fields, true ) || in_array( 'event_args', (array) $formatter->fields, true )
            || in_array( $formatter->field, array( 'args', 'event_args' ), true );
    }

    public function schedule( Invocation $inv, Context $ctx ): void {
        $args       = $inv->args;
        $assoc_args = $inv->assoc;

        if ( count( $assoc_args ) && count( array_filter( array_keys( $assoc_args ), 'is_string' ) ) ) {
            $ctx->out->warning( 'Numeric keys should be used for the hook arguments.' );
        }

        $hook       = $args[0];
        $next_run   = isset( $args[1] ) ? $args[1] : 'now';
        $recurrence = isset( $args[2] ) ? $args[2] : false;
        $this->guard( (string) $hook, $ctx );
        $this->refuse_theme_post_publish( (string) $hook, $assoc_args, $ctx );

        $timestamp = $this->timestamp( $next_run );

        if ( ! $timestamp ) {
            $ctx->out->error( sprintf( "'%s' is not a valid datetime.", $next_run ) );
        }

        $ctx->not_captured( self::NOT_RECORDED );
        $before = serialize( $this->cron_array() );
        if ( ! empty( $recurrence ) ) {

            $schedules = $this->schedules();

            if ( ! isset( $schedules[ $recurrence ] ) ) {
                $ctx->out->error( sprintf( "'%s' is not a valid schedule name for recurrence.", $recurrence ) );
            }

            $event = $this->schedule_event( (int) $timestamp, (string) $recurrence, (string) $hook, $assoc_args );

        } else {

            $event = $this->schedule_single_event( (int) $timestamp, (string) $hook, $assoc_args );

        }
        $changed = serialize( $this->cron_array() ) !== $before;
        if ( $changed ) {
            $ctx->mark_changed();
        }

        if ( false !== $event ) {
            if ( ! $changed && ! $this->is_scheduled( (string) $hook, $assoc_args ) ) {
                $ctx->out->error( sprintf( self::SCHEDULE_KEPT, $hook ) );
            }
            $ctx->out->success( sprintf( "Scheduled event with hook '%s' for %s GMT.", $hook, $this->date( self::TIME_FORMAT, (int) $timestamp ) ) );
        } else {
            $ctx->out->error( 'Event not scheduled.' );
        }
    }

    public function unschedule( Invocation $inv, Context $ctx ): void {
        $hook = (string) $inv->args[0];
        $this->guard( $hook, $ctx );

        $ctx->not_captured( self::NOT_RECORDED );
        $crons = $this->cron_array();

        $event_count = self::count_hook_events( $crons, $hook );

        if ( 0 === $event_count ) {
            $ctx->out->error( sprintf( "No events found for hook '%s'.", $hook ) );
        }

        $before      = serialize( $crons );
        $unscheduled = $this->unschedule_hook( $hook );
        $after       = $this->cron_array();
        if ( serialize( $after ) !== $before ) {
            $ctx->mark_changed();
        }

        if ( false === $unscheduled ) {
            $ctx->out->error( sprintf( self::UNSCHEDULE_FAILED, $hook ) );
        }

        $kept = self::count_hook_events( $after, $hook );
        if ( $kept > 0 ) {
            $ctx->out->error( sprintf( self::UNSCHEDULE_KEPT, $hook, $kept, $event_count, 1 === $kept ? 'is' : 'are' ) );
        }

        $count = ( is_int( $unscheduled ) && $unscheduled > 0 ) ? $unscheduled : $event_count;

        $ctx->out->success(
            sprintf(
                'Unscheduled %1$d %2$s for hook \'%3$s\'.',
                $count,
                self::pluralize( 'event', $count ),
                $hook
            )
        );
    }

    private static function count_hook_events( $crons, string $hook ): int {
        $event_count = 0;
        if ( is_array( $crons ) ) {
            foreach ( $crons as $cron ) {
                if ( ! is_array( $cron ) ) {
                    continue;
                }
                if ( isset( $cron[ $hook ] ) ) {
                    $event_count += count( (array) $cron[ $hook ] );
                }
            }
        }
        return $event_count;
    }

    public function delete( Invocation $inv, Context $ctx ): void {
        foreach ( array_values( $inv->args ) as $hook ) {
            $this->guard( (string) $hook, $ctx );
        }
        $events = $this->selection( $inv, $ctx->out );

        list( $events, $omitted ) = self::split_protected( $events );
        if ( $omitted ) {
            $ctx->out->warning( self::skipped_warning( $omitted, 'deletes' ) );
        }

        $ctx->not_captured( self::NOT_RECORDED );
        $deleted = 0;
        $failed  = 0;
        $batch   = new Batch( $inv, $ctx, 'cron event', 'delete' );
        $batch->run(
            $events,
            function ( $event ) use ( $ctx, &$deleted, &$failed ) {
                $result = $this->delete_event( $event, $ctx );
                if ( $result ) {
                    ++$deleted;
                    return Batch::SUCCESS;
                }
                $ctx->out->warning( sprintf( "Failed to the delete the cron event '%s'.", $event->hook ) );
                ++$failed;
                return Batch::FAILURE;
            },
            static function ( $event ) {
                return sprintf( "cron event '%s' at %d", $event->hook, $event->time );
            }
        );

        if ( $failed > 0 ) {
            $ctx->out->error( sprintf( self::DELETE_FAILED, $failed, $deleted + $failed, $deleted ) );
        }
        $message = sprintf( 'Deleted a total of %d %s.', $deleted, self::pluralize( 'cron event', $deleted ) );
        $ctx->out->success( sprintf( $message, $deleted ) );
    }

    public function schedule_list( Invocation $inv, Context $ctx ): void {
        $assoc_args = $inv->assoc;
        $formatter  = $this->formatter( $ctx, $assoc_args, array( 'name', 'display', 'interval' ), 'schedule' );

        $schedules = self::sorted_schedules( $this->schedules() );

        if ( 'ids' === $formatter->format ) {
            $names = array();
            foreach ( $schedules as $schedule ) {
                $names[] = is_array( $schedule ) && isset( $schedule['name'] ) ? $schedule['name'] : null;
            }
            $ctx->out->out( implode( ' ', $names ) );
        } else {
            $formatter->display_items( $schedules );
        }
    }

    public function describe_schedule( Invocation $inv ): array {
        $hook       = (string) $inv->args[0];
        $next_run   = isset( $inv->args[1] ) ? $inv->args[1] : 'now';
        $recurrence = isset( $inv->args[2] ) ? $inv->args[2] : false;
        if ( empty( $next_run ) || 'now' === $next_run ) {
            $when = 'now (the time it runs)';
        } elseif ( is_numeric( $next_run ) ) {
            $when = gmdate( self::TIME_FORMAT, self::absint( $next_run ) ) . ' UTC';
        } else {
            $when = sprintf( "'%s' (resolved when it runs)", $next_run );
        }
        return array(
            sprintf(
                "Cron hook '%s' with arguments %s: %s → schedule %s at %s",
                $hook,
                self::args_preview( $inv->assoc ),
                self::instances_text( $this->instances( $hook ) ),
                empty( $recurrence ) ? 'once' : sprintf( "'%s'", $recurrence ),
                $when
            ),
        );
    }

    public function describe_unschedule( Invocation $inv ): array {
        $hook = (string) $inv->args[0];
        return array( sprintf( "Cron hook '%s': %s → unschedule every one", $hook, self::instances_text( $this->instances( $hook ) ) ) );
    }

    public function describe_delete( Invocation $inv ): array {
        $out   = new Output();
        $lines = array();
        try {
            $events = self::split_protected( $this->selection( $inv, $out ) )[0];
        } catch ( \Easy_MCP_AI\Cli_Router\Cli_Exit $e ) {
            return array( 'The selection cannot be built: ' . implode( ' ', $out->errors() ) );
        }
        foreach ( $events as $event ) {
            $lines[] = sprintf( "Cron event '%s' at %s UTC (%s): scheduled → delete", $event->hook, gmdate( self::TIME_FORMAT, (int) $event->time ), substr( (string) $event->sig, 0, 8 ) );
        }
        if ( ! $lines ) {
            $lines[] = 'No cron event matches: nothing to delete';
        }
        return $lines;
    }

    public static function cron_events( $crons, array $schedules, Output $out, array $clock, bool $due_now = false ): ?array {
        $events = array();

        if ( empty( $crons ) && ! $due_now ) {
            return null;
        }

        if ( ! is_array( $crons ) ) {
            return array();
        }

        foreach ( $crons as $time => $hooks ) {

            if ( is_string( $time ) ) {
                $out->warning( sprintf( 'Ignoring incorrectly registered cron event "%s".', $time ) );
                continue;
            }

            foreach ( (array) $hooks as $hook => $hook_events ) {
                foreach ( (array) $hook_events as $sig => $data ) {
                    $events[] = self::event_object( $hook, $time, $sig, $data );
                }
            }
        }

        foreach ( $events as $event ) {
            self::format_event( $event, $schedules, $clock );
        }

        return $events;
    }

    private static function event_object( $hook, int $time, $sig, $data ): object {
        return (object) array(
            'hook'     => $hook,
            'time'     => $time,
            'sig'      => $sig,
            'args'     => is_array( $data ) && array_key_exists( 'args', $data ) ? $data['args'] : null,
            'schedule' => is_array( $data ) && array_key_exists( 'schedule', $data ) ? $data['schedule'] : null,
            'interval' => is_array( $data ) && isset( $data['interval'] ) ? $data['interval'] : null,
        );
    }

    public static function select_events( array $args, array $assoc_args, callable $read, Output $out ): ?array {
        $args    = array_values( $args );
        $due_now = (bool) Read_Value::flag( $assoc_args, 'due-now' );
        $all     = (bool) Read_Value::flag( $assoc_args, 'all' );
        $exclude = Read_Value::flag( $assoc_args, 'exclude' );

        self::usage_errors( $args, $due_now, $all, $out );

        $events = $read( $due_now );

        if ( null === $events ) {
            return null;
        }

        self::check_named_hooks( $events, $args, $out );

        if ( ! empty( $exclude ) ) {
            $exclude = explode( ',', (string) $exclude );
            $events  = array_filter(
                $events,
                function ( $event ) use ( $exclude ) {
                    return ! in_array( $event->hook, $exclude, true );
                }
            );
        }

        return array_values( self::narrow_events( $events, $args, $due_now, $all ) );
    }

    private static function usage_errors( array $args, bool $due_now, bool $all, Output $out ): void {
        if ( empty( $args ) && ! $due_now && ! $all ) {
            $out->error( 'Please specify one or more cron events, or use --due-now/--all.' );
        }

        if ( ! empty( $args ) && $all ) {
            $out->error( 'Please either specify cron events, or use --all.' );
        }

        if ( $due_now && $all ) {
            $out->error( 'Please use either --due-now or --all.' );
        }
    }

    private static function check_named_hooks( array $events, array $args, Output $out ): void {
        $hooks = array();
        foreach ( $events as $event ) {
            $hooks[] = $event->hook;
        }
        foreach ( $args as $hook ) {
            if ( ! in_array( $hook, $hooks, true ) ) {
                $out->error( sprintf( "Invalid cron event '%s'", $hook ) );
            }
        }
    }

    private static function narrow_events( array $events, array $args, bool $due_now, bool $all ): array {
        if ( $due_now ) {
            $due_events = array();
            foreach ( $events as $event ) {
                if ( ! empty( $args ) && ! in_array( $event->hook, $args, true ) ) {
                    continue;
                }
                if ( 'now' === $event->next_run_relative ) {
                    $due_events[] = $event;
                }
            }
            return $due_events;
        }
        if ( ! $all ) {
            $due_events = array();
            foreach ( $events as $event ) {
                if ( in_array( $event->hook, $args, true ) ) {
                    $due_events[] = $event;
                }
            }
            return $due_events;
        }
        return $events;
    }

    public static function split_protected( array $events ): array {
        $kept    = array();
        $omitted = array();
        foreach ( $events as $event ) {
            $hook = (string) $event->hook;
            if ( null === Self_Protection::cron_hook( $hook ) ) {
                $kept[] = $event;
                continue;
            }
            $category             = 1 === preg_match( '/^[\x20-\x7E]+\z/', trim( $hook ) ) ? 'plugin' : 'bytes';
            $omitted[ $category ] = ( $omitted[ $category ] ?? 0 ) + 1;
        }
        return array( $kept, $omitted );
    }

    public static function skipped_warning( array $omitted, string $verb ): string {
        $labels = array(
            'plugin' => '%d of the plugin that serves this MCP connection (its own scheduled tasks)',
            'bytes'  => '%d whose hook names are not plain ASCII',
        );
        $parts  = array();
        foreach ( $labels as $category => $label ) {
            if ( ! empty( $omitted[ $category ] ) ) {
                $parts[] = sprintf( $label, $omitted[ $category ] );
            }
        }
        $total = array_sum( $omitted );
        return sprintf( self::SKIPPED, $total, 1 === $total ? 'event' : 'events', 'runs' === $verb ? 'runs or deletes' : 'deletes or runs', implode( '; ', $parts ) );
    }

    public static function interval( $since ): string {
        if ( $since <= 0 ) {
            return 'now';
        }

        $since = self::absint( $since );

        $chunks = array(
            array( 60 * 60 * 24 * 365, 'year' ),
            array( 60 * 60 * 24 * 30, 'month' ),
            array( 60 * 60 * 24 * 7, 'week' ),
            array( 60 * 60 * 24, 'day' ),
            array( 60 * 60, 'hour' ),
            array( 60, 'minute' ),
            array( 1, 'second' ),
        );

        $count   = 0.0;
        $seconds = 1;
        $name    = 'second';
        for ( $i = 0, $j = count( $chunks ); $i < $j; $i++ ) {
            $seconds = $chunks[ $i ][0];
            $name    = $chunks[ $i ][1];

            $count = floor( $since / $seconds );
            if ( floatval( 0 ) !== $count ) {
                break;
            }
        }

        $output = sprintf( '%d %s', $count, self::pluralize( $name, self::absint( $count ) ) );

        if ( $i + 1 < $j ) {
            $seconds2 = $chunks[ $i + 1 ][0];
            $name2    = $chunks[ $i + 1 ][1];

            $count2 = floor( ( $since - ( $seconds * $count ) ) / $seconds2 );
            if ( floatval( 0 ) !== $count2 ) {
                $output .= ' ' . sprintf( '%d %s', $count2, self::pluralize( $name2, self::absint( $count2 ) ) );
            }
        }

        return $output;
    }

    public static function absint( $value ): int {
        return function_exists( 'absint' ) ? (int) \absint( $value ) : abs( (int) $value );
    }

    public static function pluralize( string $noun, ?int $count = null ): string {
        if ( 1 === $count ) {
            return $noun;
        }
        return $noun . 's';
    }

    public static function actions_of( $hook ): string {
        if ( null === $hook ) {
            return 'None';
        }

        if ( $hook instanceof \WP_Hook ) {
            $callbacks = $hook->callbacks;
        } else {
            $callbacks = $hook;
        }

        if ( empty( $callbacks ) || ! is_array( $callbacks ) ) {
            return 'None';
        }

        ksort( $callbacks );

        $actions = array();

        foreach ( $callbacks as $priority_callbacks ) {
            foreach ( (array) $priority_callbacks as $callback_info ) {
                if ( ! isset( $callback_info['function'] ) ) {
                    continue;
                }
                $actions[] = self::format_callback( $callback_info['function'] );
            }
        }

        return empty( $actions ) ? 'None' : implode( ', ', $actions );
    }

    public static function format_callback( $callback ): string {
        if ( is_string( $callback ) ) {
            return $callback;
        } elseif ( is_array( $callback ) && count( $callback ) === 2 ) {
            $class  = $callback[0];
            $method = $callback[1];

            if ( is_object( $class ) ) {
                $class_name = get_class( $class );
            } else {
                $class_name = $class;
            }

            return $class_name . '::' . $method;
        } elseif ( $callback instanceof \Closure ) {
            return 'Closure';
        } elseif ( is_object( $callback ) ) {
            return get_class( $callback ) . '::__invoke';
        }

        return 'Unknown';
    }

    public static function sorted_schedules( array $schedules ): array {
        if ( ! empty( $schedules ) ) {
            uasort(
                $schedules,
                static function ( array $a, array $b ) {
                    return $a['interval'] - $b['interval'];
                }
            );
            $schedules = array_map(
                static function ( array $schedule, $name ) {
                    $schedule['name'] = $name;
                    return $schedule;
                },
                $schedules,
                array_keys( $schedules )
            );
        }
        return $schedules;
    }

    protected function seam( string $name, array $args, callable $real ) {
        return call_user_func_array( $real, $args );
    }

    protected function cron_array() {
        return $this->seam(
            '_get_cron_array',
            array(),
            static function () {
                return \_get_cron_array();
            }
        );
    }

    protected function ready_cron_jobs() {
        return $this->seam(
            'wp_get_ready_cron_jobs',
            array(),
            static function () {
                return function_exists( 'wp_get_ready_cron_jobs' ) ? \wp_get_ready_cron_jobs() : \_get_cron_array();
            }
        );
    }

    protected function hook_actions( string $hook ): string {
        return (string) $this->seam(
            'hook_actions',
            array( $hook ),
            static function ( $hook ) {
                global $wp_filter;
                return self::actions_of( isset( $wp_filter[ $hook ] ) ? $wp_filter[ $hook ] : null );
            }
        );
    }

    protected function schedules(): array {
        return (array) $this->seam(
            'wp_get_schedules',
            array(),
            static function () {
                return \wp_get_schedules();
            }
        );
    }

    protected function now(): int {
        return (int) $this->seam(
            'time',
            array(),
            static function () {
                return time();
            }
        );
    }

    protected function date( string $format, int $timestamp ): string {
        return (string) $this->seam(
            'date',
            array( $format, $timestamp ),
            static function ( $format, $timestamp ) {
                return date( $format, $timestamp ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date -- the exact call WP-CLI makes.
            }
        );
    }

    protected function local_date( string $gmt ): string {
        return (string) $this->seam(
            'get_date_from_gmt',
            array( $gmt, self::TIME_FORMAT ),
            static function ( $gmt, $format ) {
                return \get_date_from_gmt( $gmt, $format );
            }
        );
    }

    protected function strtotime( string $text ) {
        return $this->seam(
            'strtotime',
            array( $text ),
            static function ( $text ) {
                return strtotime( $text );
            }
        );
    }

    protected function schedule_event( int $timestamp, string $recurrence, string $hook, array $args ): bool {
        return (bool) $this->seam(
            'wp_schedule_event',
            array( $timestamp, $recurrence, $hook, $args ),
            static function ( $timestamp, $recurrence, $hook, $args ) {
                return \wp_schedule_event( $timestamp, $recurrence, $hook, $args );
            }
        );
    }

    protected function schedule_single_event( int $timestamp, string $hook, array $args ): bool {
        return (bool) $this->seam(
            'wp_schedule_single_event',
            array( $timestamp, $hook, $args ),
            static function ( $timestamp, $hook, $args ) {
                return \wp_schedule_single_event( $timestamp, $hook, $args );
            }
        );
    }

    protected function is_scheduled( string $hook, array $args ): bool {
        return false !== $this->seam(
            'wp_get_scheduled_event',
            array( $hook, $args ),
            static function ( $hook, $args ) {
                return \wp_get_scheduled_event( $hook, $args );
            }
        );
    }

    protected function unschedule_hook( string $hook ) {
        return $this->seam(
            'wp_unschedule_hook',
            array( $hook ),
            static function ( $hook ) {
                return \wp_unschedule_hook( $hook );
            }
        );
    }

    protected function unschedule_event( $timestamp, string $hook, $args ): bool {
        $this->replaced = false;
        $depth          = \Easy_MCP_AI\Tools\Delete_Outcome::hook_depth() + 1;
        $observer       = function ( $pre ) use ( $depth ) {
            if ( \Easy_MCP_AI\Tools\Delete_Outcome::hook_depth() === $depth ) {
                $this->replaced = null !== $pre;
            }
            return $pre;
        };
        \add_filter( 'pre_unschedule_event', $observer, PHP_INT_MAX, 1 );
        try {
            return true === $this->seam(
                'wp_unschedule_event',
                array( $timestamp, $hook, $args ),
                static function ( $timestamp, $hook, $args ) {
                    return \wp_unschedule_event( $timestamp, $hook, $args );
                }
            );
        } finally {
            \remove_filter( 'pre_unschedule_event', $observer, PHP_INT_MAX );
        }
    }

    protected function clock(): array {
        return array(
            'now'   => function () {
                return $this->now();
            },
            'date'  => function ( string $format, int $timestamp ) {
                return $this->date( $format, $timestamp );
            },
            'local' => function ( string $gmt ) {
                return $this->local_date( $gmt );
            },
        );
    }

    private function selection( Invocation $inv, Output $out ): array {
        $match_args = self::match_args( $inv->args, $inv->assoc, $out );

        $events = self::select_events(
            $inv->args,
            $inv->assoc,
            function ( bool $due_now ) use ( $out ) {
                return self::cron_events( $due_now ? $this->ready_cron_jobs() : $this->cron_array(), $this->schedules(), $out, $this->clock(), $due_now );
            },
            $out
        );
        if ( null === $events ) {
            $out->error( self::NO_EVENTS );
        }
        $events = (array) $events;

        if ( null !== $match_args ) {
            $events = array_values(
                array_filter(
                    $events,
                    static function ( $event ) use ( $match_args ) {
                        return $event->args === $match_args;
                    }
                )
            );
        }
        return $events;
    }

    public static function match_args( array $args, array $assoc_args, Output $out ): ?array {
        $match_args = Read_Value::flag( $assoc_args, 'match-args' );

        if ( null === $match_args ) {
            return null;
        }

        if ( 1 !== count( $args ) ) {
            $out->error( self::MATCH_ARGS_ONE_HOOK );
        }

        if ( Read_Value::flag( $assoc_args, 'all' ) || Read_Value::flag( $assoc_args, 'due-now' ) ) {
            $out->error( self::MATCH_ARGS_ALONE );
        }

        $trimmed_match_args = is_string( $match_args ) ? ltrim( $match_args ) : '';

        if ( '' !== $trimmed_match_args && ( '[' === $trimmed_match_args[0] || '"' === $trimmed_match_args[0] ) ) {
            $decoded_args = json_decode( (string) $match_args, true );
            if ( null === $decoded_args && JSON_ERROR_NONE !== json_last_error() ) {
                $decoded_args = array( $match_args );
            } elseif ( ! is_array( $decoded_args ) ) {
                $decoded_args = array( $decoded_args );
            }
            return $decoded_args;
        }
        return array( $match_args );
    }

    private function delete_event( object $event, Context $ctx ): bool {
        $crons = $this->cron_array();

        if ( ! isset( $crons[ $event->time ][ $event->hook ][ $event->sig ] ) ) {
            return false;
        }

        $before = serialize( $crons );
        $result = $this->unschedule_event( $event->time, (string) $event->hook, $event->args );
        $after  = $this->cron_array();
        if ( serialize( $after ) !== $before ) {
            $ctx->mark_changed();
        }
        if ( ! $result || $this->cron_replaced() ) {
            return $result;
        }
        $stored = $this->stored_crons( is_array( $after ) ? $after : array() );
        if ( null === $stored ) {
            $ctx->mark_changed();
            $ctx->out->warning( sprintf( self::DELETE_UNREAD, $event->hook ) );
            return false;
        }
        return ! isset( $stored[ $event->time ][ $event->hook ][ $event->sig ] );
    }

    private $replaced = false;

    protected function cron_replaced(): bool {
        return $this->replaced;
    }

    protected function stored_crons( array $read ): ?array {
        $row = \Easy_MCP_AI\Tools\Delete_Outcome::stored_option( 'cron' );
        if ( null === $row ) {
            return null;
        }
        return $row[0] && is_array( $row[1] ) ? $row[1] : array();
    }

    private static function format_event( object $event, array $schedules, array $clock ): void {
        $schedule                 = $event->schedule;
        $event->recurrence        = ( is_scalar( $schedule ) || null === $schedule ) && isset( $schedules[ $schedule ] ) ? self::interval( $event->interval ) : 'Non-repeating';
        $event->next_run          = call_user_func( $clock['local'], call_user_func( $clock['date'], self::TIME_FORMAT, (int) $event->time ) );
        $event->next_run_gmt      = call_user_func( $clock['date'], self::TIME_FORMAT, (int) $event->time );
        $event->next_run_relative = self::interval( (int) $event->time - (int) call_user_func( $clock['now'] ) );
        $event->actions           = '';
    }

    private static function redact_args( array $events, Context $ctx ): array {
        foreach ( $events as $key => $event ) {
            $label  = "args of cron event '{$event->hook}' at {$event->time}";
            $named  = \Easy_MCP_AI\Text_Redactor::redact_value( $event->args );
            $masked = $ctx->scrubbed( $named, $label );
            if ( $masked !== $event->args ) {
                $copy           = clone $event;
                $copy->args     = $masked;
                $events[ $key ] = $copy;
            }
            if ( $named !== $event->args ) {
                $ctx->redacted( $label );
            }
        }
        return $events;
    }

    private function guard( string $hook, Context $ctx ): void {
        $refusal = Self_Protection::cron_hook( $hook );
        if ( null !== $refusal ) {
            $ctx->out->error( $refusal );
        }
    }

    private function timestamp( string $next_run ) {
        if ( empty( $next_run ) ) {
            return $this->now();
        } elseif ( is_numeric( $next_run ) ) {
            return self::absint( $next_run );
        }
        return $this->strtotime( (string) $next_run );
    }

    private function instances( string $hook ): int {
        $count = 0;
        foreach ( (array) $this->cron_array() as $time => $hooks ) {
            if ( is_array( $hooks ) && isset( $hooks[ $hook ] ) && is_array( $hooks[ $hook ] ) ) {
                $count += count( $hooks[ $hook ] );
            }
        }
        return $count;
    }

    private static function instances_text( int $count ): string {
        return 0 === $count ? 'not scheduled' : sprintf( '%d %s scheduled', $count, 1 === $count ? 'event' : 'events' );
    }

    private static function args_preview( array $args ): string {
        $text = (string) json_encode( \Easy_MCP_AI\Text_Redactor::redact_value( \Easy_MCP_AI\Nested_Secrets::for_record( $args ) ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR );
        return strlen( $text ) > 200 ? \Easy_MCP_AI\Cli_Router\Envelope::cut( $text, 197 ) . '...' : $text;
    }
}

