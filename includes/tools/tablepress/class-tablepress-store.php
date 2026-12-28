<?php

namespace Easy_MCP_AI\Tools\Tablepress;

use Easy_MCP_AI\Builders\Layout_Lock;
use Easy_MCP_AI\Drafts\Draft_Mode;
use Easy_MCP_AI\Html_Loss;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Tablepress_Store {

    const NOTHING_CHANGED = 'Nothing was changed.';

    const POST_TYPE = 'tablepress_table';

    const VISIBILITY_META = '_tablepress_table_visibility';

    const LOCK_WAIT = 10;

    const METHODS = array( 'load', 'load_all', 'table_exists', 'get_table_template', 'prepare_table', 'save', 'add', 'copy', 'delete', '_debug_get_tables', '_debug_update_tables' );

    const BALANCED_HOOKS = array( 'content_save_pre', 'excerpt_save_pre' );

    public static function unavailable(): ?string {
        if ( ! class_exists( 'TablePress', false ) || ! isset( \TablePress::$model_table ) ) {
            return 'TablePress is not active on this site. ' . self::NOTHING_CHANGED;
        }
        foreach ( self::METHODS as $method ) {
            if ( ! method_exists( \TablePress::$model_table, $method ) ) {
                return sprintf( 'This version of TablePress has no %s(), which these tools call, so its tables cannot be reached here. %s', $method, self::NOTHING_CHANGED );
            }
        }
        return null;
    }

    public static function model(): object {
        return \TablePress::$model_table;
    }

    public static function require_access( string $capability, string $id = '' ): void {
        $missing = self::unavailable();
        if ( null !== $missing ) {
            throw Detailed_Runtime_Error::for_validation( $missing );
        }
        if ( ! ( '' === $id ? \current_user_can( $capability ) : \current_user_can( $capability, $id ) ) ) {
            throw self::refusal( sprintf( 'TablePress does not let this account do that%s: it lacks the %s capability.', '' === $id ? '' : ' to table ' . $id, $capability ) );
        }
    }

    public static function refuse_under_strict(): void {
        if ( Draft_Mode::strict() ) {
            throw self::refusal( 'Draft mode is Strict on this site, and a TablePress table has no draft: every page showing it would change at once. A person changes it in TablePress' . ( Post_Type_Tool_Hint::may_reach( 'wp_tablepress_copy_table' ) ? ', or copy it with wp_tablepress_copy_table' : '' ) . '.' );
        }
    }

    public static function refusal( string $message ): Detailed_Runtime_Error {
        return Detailed_Runtime_Error::for_validation( $message . ' ' . self::NOTHING_CHANGED );
    }

    public static function as_sent( string $sent ): string {
        return mb_strlen( $sent ) > 30 ? mb_substr( $sent, 0, 30 ) . '…' : $sent;
    }

    public static function require_table( string $id, bool $fresh = false ): array {
        if ( $fresh ) {
            \clean_post_cache( self::post_id( $id ) );
        }
        $table = self::model()->load( $id, true, true );
        if ( ! is_array( $table ) ) {
            $hint = Post_Type_Tool_Hint::may_reach( 'wp_tablepress_list_tables' ) ? ' wp_tablepress_list_tables lists them.' : '';
            throw self::refusal( sprintf( 'TablePress has no table "%s".%s', self::as_sent( $id ), $hint ) );
        }
        if ( self::is_corrupted( $table ) ) {
            throw self::refusal( sprintf( 'TablePress reports table %s as corrupted (%s), so its cells cannot be read or changed. See https://tablepress.org/faq/corrupted-tables/.', $id, (string) ( $table['json_error'] ?? 'no rows' ) ) );
        }
        $width = max( array_map( 'count', $table['data'] ) );
        foreach ( $table['data'] as $row => $cells ) {
            $table['data'][ $row ] = array_pad( array_map( 'strval', $cells ), $width, '' );
        }
        return $table;
    }

    public static function is_corrupted( array $table ): bool {
        if ( ! empty( $table['is_corrupted'] ) || empty( $table['data'][0] ) || array_values( $table['data'] ) !== $table['data'] ) {
            return true;
        }
        foreach ( $table['data'] as $cells ) {
            if ( ! is_array( $cells ) || array_values( $cells ) !== $cells ) {
                return true;
            }
        }
        return false;
    }

    public static function post_fields( array $places ): array {
        return array_keys(
            array_filter(
                array(
                    'post_title'   => in_array( 'name', $places, true ),
                    'post_excerpt' => in_array( 'description', $places, true ),
                    'post_content' => array() !== array_filter( $places, array( Cell_Address::class, 'parse' ) ),
                )
            )
        );
    }

    public static function post_id( string $id ): int {
        return (int) ( self::model()->_debug_get_tables()['table_post'][ $id ] ?? 0 );
    }

    public static function table_id( int $post_id ): string {
        $id = array_search( $post_id, array_map( 'intval', (array) ( self::model()->_debug_get_tables()['table_post'] ?? array() ) ), true );
        return false === $id ? '' : (string) $id;
    }

    public static function version( array $table ): string {
        $options = $table['options'];
        unset( $options[ Table_Options::INTERNAL ] );
        ksort( $options );
        return hash( 'sha256', (string) \wp_json_encode( array( $table['name'], $table['description'], $table['data'], $options, $table['visibility'] ) ) );
    }

    public static function require_version( array $table, $sent ): void {
        if ( self::version( $table ) !== $sent ) {
            throw self::refusal( sprintf( 'Table %s was changed since that version was read.%s', $table['id'], Post_Type_Tool_Hint::may_reach( 'wp_tablepress_get_table' ) ? ' Read it again with wp_tablepress_get_table.' : '' ) );
        }
    }

    public static function with_table_lock( string $id, callable $work ) {
        $post_id = self::post_id( $id );
        $lock    = Layout_Lock::acquire_waiting( $post_id, self::LOCK_WAIT );
        try {
            return $work( $lock );
        } finally {
            Layout_Lock::release( $post_id, $lock );
        }
    }

    private static function require_lock( string $id, string $lock ): void {
        if ( ! Layout_Lock::holds( self::post_id( $id ), $lock ) ) {
            throw self::refusal( sprintf( 'This call on table %s ran longer than %d seconds and another call took over. Read the table again and call again.', $id, Layout_Lock::TTL ) );
        }
    }

    public static function save( array $table, array $changes, string $lock ): void {
        $prepared = self::model()->prepare_table(
            $table,
            array(
                'id'     => $table['id'],
                'number' => array(
                    'rows'    => count( $changes['data'] ),
                    'columns' => count( $changes['data'][0] ),
                ),
            ) + $changes
        );
        if ( \is_wp_error( $prepared ) ) {
            throw self::refusal( sprintf( 'TablePress refused the table (%s).', implode( ', ', $prepared->get_error_codes() ) ) );
        }
        $prepared['options'] += $table['options'];
        self::require_lock( $table['id'], $lock );
        self::require_saved(
            self::keeping_filters(
                static function () use ( $prepared ) {
                    return self::model()->save( $prepared );
                }
            )
        );
    }

    public static function add( array $new ): string {
        $new['visibility'] = array(
            'rows'    => array_fill( 0, count( $new['data'] ), 1 ),
            'columns' => array_fill( 0, count( $new['data'][0] ), 1 ),
        );
        $prepared          = self::model()->prepare_table( self::model()->get_table_template(), $new, false );
        if ( \is_wp_error( $prepared ) ) {
            throw self::refusal( sprintf( 'TablePress refused the table (%s).', implode( ', ', $prepared->get_error_codes() ) ) );
        }
        return Tables_List::change(
            static function () use ( $prepared ): string {
                return self::require_saved(
                    self::keeping_filters(
                        static function () use ( $prepared ) {
                            return self::model()->add( $prepared );
                        }
                    )
                );
            }
        );
    }

    public static function copy( string $id ): string {
        return Tables_List::change(
            static function () use ( $id ): string {
                return self::require_saved(
                    self::keeping_filters(
                        static function () use ( $id ) {
                            return self::model()->copy( $id );
                        }
                    )
                );
            }
        );
    }

    public static function delete( string $id, string $lock ): void {
        Tables_List::change(
            static function () use ( $id, $lock ): bool {
                self::require_lock( $id, $lock );
                $deleted = self::model()->delete( $id );
                if ( \is_wp_error( $deleted ) ) {
                    throw new \RuntimeException( sprintf( 'TablePress could not delete table %s (%s).', $id, implode( ', ', $deleted->get_error_codes() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                return true;
            }
        );
    }

    public static function refuse_lost_html( string $name, string $description, array $data ): array {
        if ( \current_user_can( 'unfiltered_html' ) ) {
            return array();
        }
        $texts = array(
            'name'        => $name,
            'description' => $description,
        );
        foreach ( $data as $row => $cells ) {
            foreach ( $cells as $column => $cell ) {
                $texts[ Cell_Address::of( $row, $column ) ] = $cell;
            }
        }
        $rewritten = array();
        foreach ( $texts as $place => $text ) {
            $kept = \wp_kses_post( $text );
            if ( $kept === $text ) {
                continue;
            }
            $lost = Html_Loss::lost( $text, $kept );
            if ( array() !== $lost ) {
                throw self::refusal( sprintf( 'Saving would remove %s from %s: TablePress filters every cell on a save, and %s.', Html_Loss::listed( $lost ), in_array( $place, array( 'name', 'description' ), true ) ? 'the ' . $place : 'cell ' . $place, Html_Loss::short_reason() ) );
            }
            $rewritten[] = $place;
        }
        return $rewritten;
    }

    private static function keeping_filters( callable $save ) {
        $kses     = false !== \has_filter( 'content_save_pre', 'wp_filter_post_kses' );
        $balanced = array();
        foreach ( self::BALANCED_HOOKS as $hook ) {
            $priority = \has_filter( $hook, 'balanceTags' );
            if ( false !== $priority ) {
                $balanced[ $hook ] = (int) $priority;
            }
        }
        try {
            return $save();
        } finally {
            foreach ( $balanced as $hook => $priority ) {
                if ( false === \has_filter( $hook, 'balanceTags' ) ) {
                    \add_filter( $hook, 'balanceTags', $priority );
                }
            }
            if ( $kses && false === \has_filter( 'content_save_pre', 'wp_filter_post_kses' ) ) {
                \kses_init_filters();
            }
        }
    }

    private static function require_saved( $saved ): string {
        if ( \is_wp_error( $saved ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'TablePress could not save the whole table (%s). Read it again before another call: part of it may be stored.', implode( ', ', $saved->get_error_codes() ) ) );
        }
        return (string) $saved;
    }
}
