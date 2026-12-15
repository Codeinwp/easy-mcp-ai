<?php

namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\Approvals\Unapproved_Call;
use Easy_MCP_AI\Meta\Meta_Key_Fold;
use Easy_MCP_AI\Tools\Stored_Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Snippet_Code_Guard {

    const WOODY_TYPE = 'wbcr-snippets';

    const WOODY_META = 'wbcr_inp_';

    const WOODY_ACTIVE = 'wbcr_inp_snippet_activate';

    const WPCODE_TYPE = 'wpcode';

    const WPCODE_CODE_TYPES = 'wpcode_type';

    const WPCODE_META = '_wpcode_';

    const WPCODE_EDITORIAL = array( '_wpcode_note', '_wpcode_cloud_id', '_wpcode_generator', '_wpcode_generator_data', '_wpcode_last_error', '_wpcode_library_id', '_wpcode_library_version' );

    const WPCODE_RUN_KEYS = array( 'id', 'code', 'code_type', 'use_rules', 'rules', 'insert_number', 'priority', 'attributes', 'shortcode_attributes' );

    const WOODY_SHORTCODE = 'shortcode';

    const WOODY_SCOPE = 'wbcr_inp_snippet_scope';

    const WPCODE_CACHE = 'wpcode_snippets';

    const WPCODE_PRINTED = array( 'ihaf_insert_header', 'ihaf_insert_body', 'ihaf_insert_footer' );

    const NETWORK_SNIPPETS = 'active_shared_network_snippets';

    const POST_TYPES = array(
        self::WOODY_TYPE  => 'Woody',
        self::WPCODE_TYPE => 'WPCode',
    );

    private static $frames = array();

    public static function arm( bool $approved, bool $inherits, $tool, array $arguments ): void {
        if ( $inherits && array() !== self::$frames ) {
            $approved = $approved || self::$frames[ count( self::$frames ) - 1 ]['approved'];
        }
        if ( array() === self::$frames ) {
            \add_filter( 'wp_insert_post_data', array( self::class, 'check_post' ), PHP_INT_MAX, 2 );
            foreach ( array( 'add', 'update', 'delete' ) as $kind ) {
                \add_filter( "{$kind}_post_metadata", array( self::class, "check_{$kind}_meta" ), PHP_INT_MIN, 5 );
            }
            \add_action( 'update_option', array( self::class, 'check_option_update' ), PHP_INT_MIN, 3 );
            \add_action( 'add_option', array( self::class, 'check_option_add' ), PHP_INT_MIN, 2 );
            \add_action( 'add_term_relationship', array( self::class, 'check_term_add' ), PHP_INT_MIN, 3 );
        }
        self::$frames[] = array(
            'approved'  => $approved,
            'tool'      => $tool,
            'arguments' => $arguments,
        );
    }

    public static function release(): void {
        if ( array() === self::$frames ) {
            return;
        }
        array_pop( self::$frames );
        if ( array() === self::$frames ) {
            \remove_filter( 'wp_insert_post_data', array( self::class, 'check_post' ), PHP_INT_MAX );
            foreach ( array( 'add', 'update', 'delete' ) as $kind ) {
                \remove_filter( "{$kind}_post_metadata", array( self::class, "check_{$kind}_meta" ), PHP_INT_MIN );
            }
            \remove_action( 'update_option', array( self::class, 'check_option_update' ), PHP_INT_MIN );
            \remove_action( 'add_option', array( self::class, 'check_option_add' ), PHP_INT_MIN );
            \remove_action( 'add_term_relationship', array( self::class, 'check_term_add' ), PHP_INT_MIN );
        }
    }

    public static function is_armed(): bool {
        return array() !== self::$frames;
    }

    public static function check_post( $data, $postarr ) {
        if ( ! is_array( $data ) || self::approved() ) {
            return $data;
        }
        $type   = isset( $data['post_type'] ) ? (string) $data['post_type'] : '';
        $status = (string) ( $data['post_status'] ?? '' );
        if ( ! isset( self::POST_TYPES[ $type ] ) ) {
            return $data;
        }
        $id      = is_array( $postarr ) && isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
        $old     = $id > 0 ? \get_post( $id ) : null;
        $content = (string) \wp_unslash( $data['post_content'] ?? '' );
        $same    = null !== $old && $content === (string) $old->post_content;
        if ( self::WOODY_TYPE === $type ) {
            $rows   = null !== $old ? self::woody_rows( $id ) : null;
            $before = null !== $rows && in_array( true, self::woody_runs( $rows, (string) $old->post_status ), true );
            $runs   = null !== $rows && in_array( true, self::woody_runs( $rows, $status ), true );
            if ( ! $runs || ( $before && $same ) ) {
                return $data;
            }
        } elseif ( 'publish' !== $status || ( $same && 'publish' === $old->post_status ) ) {
            return $data;
        }
        self::refuse( self::POST_TYPES[ $type ], $id > 0 ? sprintf( 'snippet %d', $id ) : 'a new snippet' );
    }

    public static function check_add_meta( $check, $id, $key, $value ) {
        self::check_meta( (int) $id, (string) $key, 'add', $value );
        return $check;
    }

    public static function check_update_meta( $check, $id, $key, $value ) {
        self::check_meta( (int) $id, (string) $key, 'update', $value );
        return $check;
    }

    public static function check_delete_meta( $check, $id, $key ) {
        self::check_meta( (int) $id, (string) $key, 'delete', null );
        return $check;
    }

    public static function check_option_update( $option, $old, $value ): void {
        self::check_option( (string) $option, $old, $value );
    }

    public static function check_option_add( $option, $value ): void {
        self::check_option( (string) $option, null, $value );
    }

    public static function check_term_add( $object_id, $tt_id, $taxonomy ): void {
        if ( self::approved() || self::WPCODE_CODE_TYPES !== $taxonomy ) {
            return;
        }
        $post = \get_post( (int) $object_id );
        if ( is_object( $post ) && self::WPCODE_TYPE === $post->post_type && 'publish' === $post->post_status ) {
            self::refuse( 'WPCode', sprintf( 'snippet %d (%s)', (int) $object_id, self::WPCODE_CODE_TYPES ) );
        }
    }

    private static function check_meta( int $id, string $key, string $write, $value ): void {
        if ( self::approved() || $id <= 0 ) {
            return;
        }
        $writes = 'delete' !== $write;
        $sent   = $key;
        $key    = self::stored_key( $id, $key );
        $woody  = 0 === strpos( $key, self::WOODY_META );
        $wpcode = 0 === strpos( $key, self::WPCODE_META ) && ! in_array( $key, self::WPCODE_EDITORIAL, true );
        if ( ! $woody && ! $wpcode ) {
            return;
        }
        $post = \get_post( $id );
        if ( ! is_object( $post ) ) {
            return;
        }
        if ( $woody && self::WOODY_TYPE === $post->post_type ) {
            $status = (string) $post->post_status;
            $rows   = self::woody_rows( $id );
            if ( self::WOODY_ACTIVE === $key ) {
                $before = self::woody_runs( $rows, $status, true );
                $after  = self::woody_runs( self::woody_after( $rows, $key, $write, $sent, $value ), $status, true );
                $after['auto'] = $after['auto'] || ( $writes && 'publish' === $status && self::flag_on( $value ) );
                if ( ( $after['auto'] && ! $before['auto'] ) || ( $after['shortcode'] && ! $before['shortcode'] ) ) {
                    self::refuse( 'Woody', sprintf( 'snippet %d (%s)', $id, $sent ) );
                }
                return;
            }
            $on = in_array( true, self::woody_runs( self::WOODY_SCOPE === $key ? self::woody_after( $rows, $key, $write, $sent, $value ) : $rows, $status ), true );
        } elseif ( $wpcode && self::WPCODE_TYPE === $post->post_type ) {
            $on = 'publish' === $post->post_status;
        } else {
            return;
        }
        if ( ! $on || ( $writes && self::same_meta( $id, $key, $value ) ) ) {
            return;
        }
        self::refuse( self::POST_TYPES[ $post->post_type ], sprintf( 'snippet %d (%s)', $id, $sent ) );
    }

    private static function stored_key( int $id, string $key ): string {
        $table = Meta_Key_Fold::table( 'post' );
        if ( Meta_Key_Fold::is_ascii( $key ) ) {
            return Meta_Key_Fold::column_fold( $key, $table );
        }
        $known = array_merge( array( self::WOODY_ACTIVE, self::WOODY_SCOPE ), array_keys( (array) \get_post_meta( $id ) ) );
        $match = Meta_Key_Fold::folded_onto( $key, $known, $table );
        return null === $match ? $key : Meta_Key_Fold::column_fold( $match, $table );
    }

    private static function check_option( string $option, $old, $value ): void {
        if ( self::approved() ) {
            return;
        }
        $option = self::guarded_option( $option );
        if ( self::WPCODE_CACHE === $option ) {
            $added = self::more_copies( self::cache_entries( $value ), self::cache_entries( $old ) );
            $who   = 'WPCode';
        } elseif ( in_array( $option, self::WPCODE_PRINTED, true ) ) {
            $added = '' !== trim( is_scalar( $value ) ? (string) $value : '' ) && $value !== $old ? array( $option ) : array();
            $who   = 'WPCode';
        } elseif ( self::NETWORK_SNIPPETS === $option ) {
            $added = array_diff( self::ids( $value ), self::ids( $old ) );
            $who   = 'Code Snippets';
        } else {
            return;
        }
        if ( array() !== $added ) {
            self::refuse( $who, sprintf( 'the option %s', $option ) );
        }
    }

    private static function guarded_option( string $option ): string {
        $guarded = array_merge( array( self::WPCODE_CACHE, self::NETWORK_SNIPPETS ), self::WPCODE_PRINTED );
        if ( ! Option_Guard::database_reads_as( $option, $guarded ) ) {
            return '';
        }
        foreach ( $guarded as $name ) {
            if ( Option_Guard::database_reads_as( $option, array( $name ) ) ) {
                return $name;
            }
        }
        return '';
    }

    private static function approved(): bool {
        return array() === self::$frames || self::$frames[ count( self::$frames ) - 1 ]['approved'];
    }

    private static function woody_rows( int $id ): array {
        $keys    = array_map( 'strval', array_keys( (array) \get_post_meta( $id ) ) );
        $aliases = array();
        foreach ( Meta_Key_Fold::all_folded_onto( self::WOODY_ACTIVE, $keys, Meta_Key_Fold::table( 'post' ) ) as $name ) {
            $aliases = array_merge( $aliases, array_values( (array) \get_post_meta( $id, $name, false ) ) );
        }
        return array(
            'flags'   => array_values( (array) \get_post_meta( $id, self::WOODY_ACTIVE, false ) ),
            'aliases' => $aliases,
            'scope'   => array_values( (array) \get_post_meta( $id, self::WOODY_SCOPE, false ) ),
        );
    }

    private static function woody_runs( array $rows, string $status, bool $certain = false ): array {
        $auto = $certain ? static function ( $value ): bool {
            return '1' === Stored_Meta::form( $value );
        } : static function ( $value ): bool {
            return self::flag_on( $value );
        };
        return array(
            'auto'      => 'publish' === $status && array() !== array_filter( array_merge( $rows['flags'], $rows['aliases'] ), $auto ),
            'shortcode' => array() !== $rows['flags'] && self::flag_on( $rows['flags'][0] ) && array() !== $rows['scope'] && self::WOODY_SHORTCODE === Stored_Meta::form( $rows['scope'][0] ),
        );
    }

    private static function flag_on( $value ): bool {
        $form = Stored_Meta::form( $value );
        return ! ( null === $form || '' === $form || '0' === $form );
    }

    private static function woody_after( array $rows, string $key, string $write, string $sent, $value ): array {
        $fill = static function ( array $list ) use ( $value ): array {
            return array() === $list ? array() : array_fill( 0, count( $list ), $value );
        };
        if ( self::WOODY_SCOPE === $key ) {
            if ( 'delete' === $write ) {
                $rows['scope'] = array();
            } elseif ( 'update' === $write ) {
                $rows['scope'] = array() === $rows['scope'] ? array( $value ) : $fill( $rows['scope'] );
            } elseif ( self::WOODY_SCOPE === $sent ) {
                $rows['scope'][] = $value;
            }
            return $rows;
        }
        if ( 'delete' === $write ) {
            $rows['flags']   = array();
            $rows['aliases'] = array();
        } elseif ( 'update' === $write && array() !== array_merge( $rows['flags'], $rows['aliases'] ) ) {
            $rows['flags']   = $fill( $rows['flags'] );
            $rows['aliases'] = $fill( $rows['aliases'] );
        } elseif ( self::WOODY_ACTIVE === $sent ) {
            $rows['flags'][] = $value;
        } else {
            $rows['aliases'][] = $value;
        }
        return $rows;
    }

    private static function same_meta( int $id, string $key, $value ): bool {
        $stored = \get_post_meta( $id, $key, false );
        return is_array( $stored ) && 1 === count( $stored ) && Stored_Meta::form( $stored[0] ) === Stored_Meta::form( $value );
    }

    private static function cache_entries( $value ): array {
        $entries = array();
        foreach ( is_array( $value ) ? $value : array() as $location => $snippets ) {
            foreach ( is_array( $snippets ) ? $snippets : array() as $snippet ) {
                if ( is_int( $snippet ) ) {
                    $entry = array( 'post' => $snippet );
                } elseif ( is_array( $snippet ) ) {
                    $entry = array_intersect_key( $snippet, array_flip( self::WPCODE_RUN_KEYS ) );
                    ksort( $entry );
                } elseif ( is_object( $snippet ) ) {
                    $entry = array( 'object' => $snippet );
                } else {
                    continue;
                }
                $entries[] = \maybe_serialize( array( (string) $location, $entry ) );
            }
        }
        return $entries;
    }

    private static function more_copies( array $new, array $old ): array {
        $before = array_count_values( $old );
        $added  = array();
        foreach ( array_count_values( $new ) as $entry => $copies ) {
            if ( $copies > ( $before[ $entry ] ?? 0 ) ) {
                $added[] = (string) $entry;
            }
        }
        return $added;
    }

    private static function ids( $value ): array {
        return is_array( $value ) ? array_map( 'strval', array_values( array_filter( $value, 'is_scalar' ) ) ) : array();
    }

    private static function refuse( string $vendor, string $what ) {
        $message = Refusal_Text::fit( 'The call was stopped at a write to %1$s: %2$s runs that code, and no person approved this call.', array( $what, $vendor ) );
        $frame   = self::$frames[0];
        $remedy  = is_object( $frame['tool'] ) && $frame['tool'] instanceof \Easy_MCP_AI\Tools\Base_Tool
            ? ' ' . Unapproved_Call::remedy( $frame['tool'], $frame['arguments'] )
            : '';
        throw new Detailed_Runtime_Error( $message, $message . $remedy ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }
}
