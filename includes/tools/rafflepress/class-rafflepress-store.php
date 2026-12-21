<?php

namespace Easy_MCP_AI\Tools\RafflePress;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\Tools\Admin_Ajax_Handler;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class RafflePress_Store {

    const NOTHING_CHANGED = 'Nothing was changed.';

    const TABLE = 'rafflepress_giveaways';

    const MENU    = 'rafflepress_menu_capability';
    const CREATE  = 'rafflepress_create_giveaway_capability';
    const BUILDER = 'rafflepress_builder_capability';

    const GATES = array(
        self::MENU    => 'open the RafflePress dashboard',
        self::CREATE  => 'add a giveaway',
        self::BUILDER => 'edit a giveaway in the RafflePress builder',
    );

    const COPY_CAPABILITY = 'easy_mcp_ai_rafflepress_copy_giveaway';

    const COPY_GATES = array( self::MENU, self::CREATE );

    const DEFAULT_CAPABILITY = 'edit_others_posts';

    const VIEWS = array( 'all', 'running', 'upcoming', 'ended', 'needs_winners', 'archived' );

    public static function build(): ?array {
        if ( defined( 'RAFFLEPRESS_PRO_PLUGIN_PATH' ) ) {
            return array(
                'prefix' => 'rafflepress_pro',
                'path'   => (string) constant( 'RAFFLEPRESS_PRO_PLUGIN_PATH' ),
                'name'   => 'RafflePress Pro',
            );
        }
        if ( defined( 'RAFFLEPRESS_PLUGIN_PATH' ) ) {
            return array(
                'prefix' => 'rafflepress_lite',
                'path'   => (string) constant( 'RAFFLEPRESS_PLUGIN_PATH' ),
                'name'   => 'RafflePress',
            );
        }
        return null;
    }

    public static function require_build(): array {
        $build = self::build();
        if ( null === $build ) {
            throw new \RuntimeException( 'RafflePress is not active on this site. Install and activate RafflePress (rafflepress) or RafflePress Pro. ' . self::NOTHING_CHANGED ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $build;
    }

    public static function capability( string $filter = self::MENU ): string {
        $capability = \apply_filters( $filter, self::DEFAULT_CAPABILITY );
        return is_string( $capability ) && '' !== $capability ? $capability : self::DEFAULT_CAPABILITY;
    }

    public static function copy_capability(): string {
        $capabilities = array_unique( array_map( array( self::class, 'capability' ), self::COPY_GATES ) );
        return 1 === count( $capabilities ) ? reset( $capabilities ) : self::COPY_CAPABILITY;
    }

    public static function map_meta_cap( array $caps, string $cap, int $user_id ): array {
        if ( self::COPY_CAPABILITY !== $cap ) {
            return $caps;
        }
        $mapped = array();
        foreach ( self::COPY_GATES as $filter ) {
            $capability = self::capability( $filter );
            $mapped = array_merge( $mapped, self::COPY_CAPABILITY === $capability ? array( 'do_not_allow' ) : \map_meta_cap( $capability, $user_id ) );
        }
        return array_values( array_unique( $mapped ) );
    }

    public static function require_access( array $filters ): void {
        self::require_build();
        foreach ( $filters as $filter ) {
            $capability = self::capability( $filter );
            if ( ! \current_user_can( $capability ) ) {
                throw new \RuntimeException( sprintf( 'RafflePress lets only an account with the %s capability %s (its %s filter), and this account does not have it. %s', $capability, self::GATES[ $filter ], $filter, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    public static function giveaway( int $id ): ?object {
        global $wpdb;
        if ( $id < 1 || ! is_object( $wpdb ) ) {
            return null;
        }
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- RafflePress's own table, read as its handlers read it.
        $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM `' . $wpdb->prefix . self::TABLE . '` WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        if ( $read->failed() ) {
            throw new \RuntimeException( 'RafflePress\'s table of giveaways could not be read.' );
        }
        return is_object( $row ) ? $row : null;
    }

    public static function require_giveaway( int $id ): object {
        try {
            $row = self::giveaway( $id );
        } catch ( \RuntimeException $e ) {
            throw new \RuntimeException( $e->getMessage() . ' ' . self::NOTHING_CHANGED, 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( null === $row ) {
            $hint = Post_Type_Tool_Hint::may_reach( 'wp_rafflepress_list_giveaways' ) ? ' List the giveaways with wp_rafflepress_list_giveaways.' : '';
            throw new \InvalidArgumentException( sprintf( 'RafflePress giveaway %d does not exist.%s %s', $id, $hint, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $row;
    }

    public static function settings( object $row ): object {
        $settings = json_decode( (string) ( $row->settings ?? '' ) );
        return is_object( $settings ) ? $settings : new \stdClass();
    }

    public static function status( object $row ): string {
        if ( empty( $row->active ) ) {
            return 'disabled';
        }
        $starts = self::timestamp( $row->starts ?? null );
        $ends   = self::timestamp( $row->ends ?? null );
        if ( null === $starts || null === $ends ) {
            return 'draft';
        }
        if ( time() < $starts ) {
            return 'upcoming';
        }
        return time() < $ends ? 'running' : 'ended';
    }

    public static function timestamp( $value ): ?int {
        if ( ! is_string( $value ) || '' === $value || '0000-00-00 00:00:00' === $value ) {
            return null;
        }
        $time = strtotime( $value . ' UTC' );
        return false === $time ? null : $time;
    }

    public static function times(): array {
        $build    = self::require_build();
        $function = $build['prefix'] . '_get_times';
        if ( ! function_exists( $function ) ) {
            throw self::changed( $build, $function . '()' );
        }
        $times = array();
        foreach ( (array) $function() as $time ) {
            $value = is_array( $time ) && isset( $time['v'] ) && is_string( $time['v'] ) ? $time['v'] : '';
            if ( '' !== $value ) {
                $times[] = $value;
            }
        }
        return $times;
    }

    public static function duplicate( object $source ): object {
        global $wpdb;
        $build   = self::require_build();
        $handler = self::handler( $build, '_duplicate_giveaway' );
        $table   = $wpdb->prefix . self::TABLE;
        $uuids = array();
        $watch = static function ( $query ) use ( $table, &$uuids ) {
            if ( is_string( $query ) && 1 === preg_match( '/^\s*INSERT\s+INTO\s+`' . preg_quote( $table, '/' ) . '`\s/i', $query ) ) {
                $uuids[] = 1 === preg_match( '/`uuid`\)\s+VALUES\s+\(.*\'([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})\'\)\s*\z/s', $query, $match ) ? $match[1] : '';
            }
            return $query;
        };
        \add_filter( 'query', $watch, PHP_INT_MAX );
        try {
            $reply = self::fire( $build, $handler, array( 'id' => (string) (int) $source->id ) );
        } finally {
            \remove_filter( 'query', $watch, PHP_INT_MAX );
        }
        $unknown = '%s\'s Duplicate %s, so whether it made a copy is unknown. Read the giveaways again before trying once more.';
        if ( ! is_array( $reply ) || true !== ( $reply['status'] ?? null ) ) {
            throw new \RuntimeException( sprintf( $unknown, $build['name'], 'did not answer as it does after copying a giveaway' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( array() === $uuids ) {
            throw new \RuntimeException( sprintf( '%s\'s Duplicate answered, but stored no copy of giveaway %d. %s', $build['name'], (int) $source->id, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 1 !== count( $uuids ) || '' === $uuids[0] ) {
            throw new \RuntimeException( sprintf( $unknown, $build['name'], 'wrote to its table in a way this call does not know' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- RafflePress's own table, every value prepared.
        $copy = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM `' . $table . '` WHERE uuid = %s', $uuids[0] ) );
        if ( $read->failed() ) {
            throw new \RuntimeException( sprintf( $unknown, $build['name'], 'answered, but its table could not be read back' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! is_object( $copy ) ) {
            throw new \RuntimeException( sprintf( '%s\'s Duplicate answered, but its copy of giveaway %d was not stored. %s', $build['name'], (int) $source->id, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( (string) $copy->settings !== (string) $source->settings ) {
            throw new \RuntimeException( sprintf( 'RafflePress copied giveaway %d as giveaway %d, but the original was edited while this call ran, so the copy\'s name and dates were not set; it keeps the original\'s dates and switch. Check it on the RafflePress dashboard.', (int) $source->id, (int) $copy->id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $copy;
    }

    public static function set_copy( object $copy, string $name, array $dates ): object {
        global $wpdb;
        $id      = (int) $copy->id;
        $columns = array(
            'name'     => $name,
            'starts'   => $dates['starts'],
            'ends'     => $dates['ends'],
            'settings' => (string) \wp_json_encode( $dates['settings'] ),
        );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- RafflePress's own table; no handler writes empty dates.
        $wpdb->update( $wpdb->prefix . self::TABLE, $columns, array( 'id' => $id ), null, array( '%d' ) );
        try {
            $stored = self::giveaway( $id );
        } catch ( \RuntimeException $e ) {
            $stored = null;
        }
        $kept = null !== $stored && (string) $stored->name === $name && $stored->starts === $columns['starts'] && $stored->ends === $columns['ends'] && (string) $stored->settings === $columns['settings'];
        if ( ! $kept ) {
            throw new \RuntimeException( sprintf( 'RafflePress copied the giveaway as giveaway %d, but its name, dates and settings could not all be set, so it may run with the original\'s dates or show them on the dashboard. Switch it off or edit it on the RafflePress dashboard. The database said: %s', $id, '' !== (string) $wpdb->last_error ? (string) $wpdb->last_error : 'nothing' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $stored;
    }

    public static function list_page( string $view, int $page ): array {
        $build = self::require_build();
        $reply = self::fire(
            $build,
            self::handler( $build, '_giveaway_datatable' ),
            array(
                'current_page' => (string) $page,
                'filter'       => $view,
            )
        );
        if ( ! is_array( $reply ) || ! isset( $reply['rows'] ) || ! is_array( $reply['rows'] ) ) {
            throw new \RuntimeException( sprintf( '%s\'s giveaway list did not answer with its rows.', $build['name'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $reply;
    }

    private static function handler( array $build, string $suffix ): string {
        $function = $build['prefix'] . $suffix;
        $file     = $build['path'] . 'app/giveaway.php';
        if ( ! function_exists( $function ) && is_readable( $file ) ) {
            require_once $file;
        }
        if ( ! function_exists( $function ) ) {
            throw self::changed( $build, $function . '()' );
        }
        return $function;
    }

    private static function fire( array $build, string $function, array $query ) {
        $query['_wpnonce'] = \wp_create_nonce( $function );
        $reply             = Admin_Ajax_Handler::run(
            static function () use ( $function ): void {
                $function();
            },
            array(
                '_GET'     => $query,
                '_POST'    => array(),
                '_REQUEST' => $query,
            ),
            $build['name'] . '\'s ' . $function
        );
        return $reply['replied'] ? json_decode( $reply['output'], true ) : null;
    }

    private static function changed( array $build, string $what ): \RuntimeException {
        return new \RuntimeException( sprintf( '%s %s no longer has %s, which this tool calls (measured on RafflePress 1.13.1 and RafflePress Pro 1.12.23). %s', $build['name'], self::version(), $what, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function version(): string {
        foreach ( array( 'RAFFLEPRESS_PRO_VERSION', 'RAFFLEPRESS_VERSION' ) as $constant ) {
            if ( defined( $constant ) ) {
                return (string) constant( $constant );
            }
        }
        return '';
    }
}
