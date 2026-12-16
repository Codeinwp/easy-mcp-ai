<?php

namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\Html_Loss;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Html_Loss_Guard {

    const FIELDS = array(
        'post_content' => 'content_save_pre',
        'post_excerpt' => 'excerpt_save_pre',
    );

    const HOOKS = array( 'wp_insert_post_data', 'wp_insert_attachment_data' );

    const LABELS = array(
        'post_content' => 'content',
        'post_excerpt' => 'excerpt',
    );

    const ATTACHMENT_LABELS = array(
        'post_content' => 'description',
        'post_excerpt' => 'caption',
    );

    private static $frames = array();

    public static function arm(): void {
        if ( array() === self::$frames ) {
            foreach ( self::HOOKS as $hook ) {
                \add_filter( $hook, array( self::class, 'guard_save' ), PHP_INT_MAX, 3 );
            }
        }
        self::$frames[] = array(
            'refused'  => null,
            'released' => array(),
            'copied'   => array(),
        );
    }

    public static function release(): void {
        array_pop( self::$frames );
        if ( array() === self::$frames ) {
            foreach ( self::HOOKS as $hook ) {
                \remove_filter( $hook, array( self::class, 'guard_save' ), PHP_INT_MAX );
            }
        }
    }

    public static function refused(): ?Detailed_Tool_Error {
        $frame = end( self::$frames );
        return false === $frame ? null : $frame['refused'];
    }

    public static function released( int $post_id ): void {
        if ( array() !== self::$frames ) {
            self::$frames[ count( self::$frames ) - 1 ]['released'][ $post_id ] = true;
        }
    }

    public static function copied( string ...$values ): void {
        if ( array() !== self::$frames ) {
            $last = count( self::$frames ) - 1;
            self::$frames[ $last ]['copied'] = array_merge( self::$frames[ $last ]['copied'], $values );
        }
    }

    public static function guard_save( $data, $postarr, $unsanitized_postarr = array() ) {
        $type       = is_array( $data ) ? ( $data['post_type'] ?? null ) : null;
        $post_id    = is_array( $postarr ) && isset( $postarr['ID'] ) && is_numeric( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
        $attachment = 'attachment' === $type;
        if ( self::copies_a_save( $data ) || ( $attachment && $post_id < 1 ) || ! is_array( $unsanitized_postarr ) ) {
            return $data;
        }
        $stored = $post_id > 0 ? \get_post( $post_id ) : null;
        $parent = 'revision' === $type && ! empty( $data['post_parent'] ) ? \get_post( (int) $data['post_parent'] ) : null;
        $lost   = array();
        foreach ( self::FIELDS as $field => $filter ) {
            $raw = $unsanitized_postarr[ $field ] ?? null;
            if ( ! is_string( $raw ) || false === \has_filter( $filter, 'wp_filter_post_kses' ) ) {
                continue;
            }
            $sent = \wp_unslash( $raw );
            if ( is_object( $stored ) && $sent === (string) $stored->$field ) {
                continue;
            }
            $saved = isset( $data[ $field ] ) && is_string( $data[ $field ] ) ? \wp_unslash( $data[ $field ] ) : '';
            $removed        = array_intersect( Html_Loss::removed( $sent ), Html_Loss::lost( $sent, $saved ) );
            $lost[ $field ] = array_values( array_diff( $removed, self::held( is_object( $stored ) ? (string) $stored->$field : '', is_object( $parent ) ? (string) $parent->$field : '' ) ) );
        }
        $refusal = self::refusal( $lost, $post_id, $attachment );
        if ( null === $refusal || self::builder_owned( $post_id ) ) {
            return $data;
        }
        if ( array() !== self::$frames ) {
            self::$frames[ count( self::$frames ) - 1 ]['refused'] = $refusal;
        }
        throw $refusal;
    }

    private static function copies_a_save( $data ): bool {
        return is_array( $data ) && 'revision' === ( $data['post_type'] ?? null )
            && false === strpos( (string) ( $data['post_name'] ?? '' ), '-autosave-v' );
    }

    private static function held( string ...$stored ): array {
        $held = array();
        foreach ( array_merge( $stored, ...array_column( self::$frames, 'copied' ) ) as $value ) {
            $held = array_merge( $held, Html_Loss::removed( $value ) );
        }
        return $held;
    }

    public static function refuse_attachment_fields( array $fields ): void {
        $lost = array();
        foreach ( self::FIELDS as $field => $filter ) {
            if ( isset( $fields[ $field ] ) && false !== \has_filter( $filter, 'wp_filter_post_kses' ) ) {
                $lost[ $field ] = Html_Loss::removed( $fields[ $field ] );
            }
        }
        $refusal = self::refusal( $lost, 0, true );
        if ( null !== $refusal ) {
            throw $refusal;
        }
    }

    private static function refusal( array $lost, int $post_id, bool $attachment ): ?Detailed_Tool_Error {
        $named = array();
        foreach ( $lost as $field => $items ) {
            if ( array() !== $items ) {
                $named[] = sprintf( '%1$s from the %2$s', Html_Loss::listed( $items ), ( $attachment ? self::ATTACHMENT_LABELS : self::LABELS )[ $field ] );
            }
        }
        if ( array() === $named ) {
            return null;
        }
        $noun   = $attachment ? 'attachment' : 'post';
        $target = $post_id > 0 ? sprintf( '%s %d', $noun, $post_id ) : 'the new ' . $noun;
        return new Detailed_Tool_Error(
            Refusal_Text::fit( '%1$s was not saved: WordPress would remove %2$s, because %3$s. Send it without that markup.', array( ucfirst( $target ), implode( ' and ', $named ), Html_Loss::short_reason() ), 1 ),
            sprintf(
                'WordPress would remove %1$s of %2$s when saving it, because %3$s. Send it without that markup, or ask someone whose account may add it.',
                implode( ' and ', $named ),
                $target,
                Html_Loss::reason()
            )
        );
    }

    private static function builder_owned( int $post_id ): bool {
        $frame = end( self::$frames );
        if ( $post_id < 1 || isset( $frame['released'][ $post_id ] ) || ! \Easy_MCP_AI\Builders\Builder_Registry::any_present() ) {
            return false;
        }
        $post = \get_post( $post_id );
        if ( ! is_object( $post ) ) {
            return false;
        }
        $adapter = \Easy_MCP_AI\Builders\Builder_Registry::for_post( $post );
        return null !== $adapter && ! $adapter->renders_post_content( $post );
    }
}
