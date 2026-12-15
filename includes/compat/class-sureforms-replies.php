<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Sureforms_Replies {

    const GET_FORM = 'sureforms/get-form';

    const UPDATE_FORM = 'sureforms/update-form';

    const POST_TYPE = 'sureforms_form';

    const NOTIFICATIONS = '_srfm_email_notification';

    const CONFIRMATIONS = '_srfm_form_confirmation';

    const UNCHANGED = "Nothing changed: the form's title, status, fields and settings are as they were before the call.";

    const META_PREFIX = '_srfm_';

    const NOT_SETTINGS = array( '_srfm_form_views', '_srfm_block_config' );

    const PARTS = array(
        'title'  => 'title',
        'status' => 'status',
        'fields' => 'fields',
    );

    public static function before( string $slug, $input ): ?array {
        if ( self::UPDATE_FORM !== $slug ) {
            return null;
        }
        $form_id = self::form_id( $input );
        return null === $form_id ? null : self::stored( $form_id );
    }

    public static function reply( string $slug, $input, $result, ?array $before ) {
        if ( ! is_array( $result ) ) {
            return $result;
        }
        if ( self::GET_FORM === $slug ) {
            return self::with_messages( $input, $result );
        }
        if ( self::UPDATE_FORM !== $slug || null === $before ) {
            return $result;
        }
        $form_id = self::form_id( $input );
        $after   = null === $form_id ? null : self::stored( $form_id );
        if ( null === $after ) {
            return $result;
        }
        $changed                 = self::changed_keys( $before, $after );
        $reply                   = array(
            'changed'          => array() !== $changed,
            'changed_settings' => $changed,
        ) + $result;
        $reply['updated_fields'] = self::parts( $changed );
        if ( array() === $changed ) {
            $reply['message'] = self::UNCHANGED;
        }
        return $reply;
    }

    private static function with_messages( $input, array $result ): array {
        $form_id = self::form_id( $input );
        if ( null === $form_id || ! self::is_form( $form_id ) ) {
            return $result;
        }
        return $result + array(
            'email_notifications' => self::list_meta( $form_id, self::NOTIFICATIONS ),
            'confirmations'       => self::list_meta( $form_id, self::CONFIRMATIONS ),
        );
    }

    private static function list_meta( int $form_id, string $key ): array {
        $value = get_post_meta( $form_id, $key, true );
        return is_array( $value ) && array_values( $value ) === $value ? $value : array();
    }

    private static function parts( array $changed ): array {
        $parts = array();
        foreach ( $changed as $key ) {
            $parts[] = self::PARTS[ $key ] ?? 'metadata';
        }
        return array_values( array_unique( $parts ) );
    }

    private static function changed_keys( array $before, array $after ): array {
        $changed = array();
        foreach ( array_keys( $before + $after ) as $key ) {
            $key = (string) $key;
            if ( ( $before[ $key ] ?? null ) !== ( $after[ $key ] ?? null ) ) {
                $changed[] = $key;
            }
        }
        sort( $changed, SORT_STRING );
        return $changed;
    }

    private static function stored( int $form_id ): ?array {
        $post = get_post( $form_id );
        if ( ! is_object( $post ) || ! self::is_form( $form_id ) ) {
            return null;
        }
        $stored = array(
            'title'  => (string) $post->post_title,
            'status' => (string) $post->post_status,
            'fields' => (string) $post->post_content,
        );
        foreach ( (array) get_post_meta( $form_id ) as $key => $values ) {
            $key = (string) $key;
            if ( self::is_setting( $key ) ) {
                $stored[ $key ] = array_values( (array) $values );
            }
        }
        return $stored;
    }

    private static function is_setting( string $key ): bool {
        return 0 === strpos( $key, self::META_PREFIX ) && ! in_array( $key, self::NOT_SETTINGS, true );
    }

    private static function is_form( int $form_id ): bool {
        return self::POST_TYPE === get_post_type( $form_id );
    }

    private static function form_id( $input ): ?int {
        $value = is_array( $input ) ? ( $input['form_id'] ?? null ) : null;
        $value = is_string( $value ) ? trim( $value ) : $value;
        $id    = is_numeric( $value ) ? (int) $value : 0;
        return $id > 0 ? $id : null;
    }
}
