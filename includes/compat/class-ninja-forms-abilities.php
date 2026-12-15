<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ninja_Forms_Abilities {

    const PREFIX = 'ninjaforms/';

    const UPDATES = array(
        'ninjaforms/update-form'       => array( 'form', 'form_id', '' ),
        'ninjaforms/update-field'      => array( 'field', 'field_id', 'form_id' ),
        'ninjaforms/update-action'     => array( 'action', 'action_id', 'form_id' ),
        'ninjaforms/update-submission' => array( 'submission', 'submission_id', '' ),
    );

    const MODELS = array(
        'form'   => 'NF_Database_Models_Form',
        'field'  => 'NF_Database_Models_Field',
        'action' => 'NF_Database_Models_Action',
    );

    const MIRRORS = array( 'form_title', 'field_label', 'field_key' );

    const SUBMISSION_FIELD = '_field_';

    const UNCHANGED = 'Nothing changed: every value sent was already stored.';

    const NO_REASON = 'Ninja Forms did not carry out the call and gave no reason.';

    public static function before( string $slug, $input ): ?array {
        return self::stored( $slug, $input );
    }

    public static function reply( string $slug, $input, $result, ?array $before ) {
        if ( 0 !== strpos( $slug, self::PREFIX ) || ! is_array( $result ) ) {
            return $result;
        }
        if ( array_key_exists( 'success', $result ) && false === $result['success'] ) {
            throw self::refusal( $result );
        }
        if ( null === $before ) {
            return $result;
        }
        $after = self::stored( $slug, $input );
        if ( null === $after ) {
            return $result;
        }
        $changed = self::changed_keys( $before, $after );
        if ( 'submission' === self::UPDATES[ $slug ][0] ) {
            $changed = array_map(
                static function ( $key ) {
                    return substr( $key, strlen( self::SUBMISSION_FIELD ) );
                },
                $changed
            );
            $list = array( 'changed_fields' => $changed );
        } else {
            $list = array( 'changed_settings' => $changed );
        }
        $reply = array( 'changed' => array() !== $changed ) + $list + $result;
        if ( array() === $changed ) {
            $reply['message'] = self::UNCHANGED;
        }
        return $reply;
    }

    private static function refusal( array $result ): Detailed_Runtime_Error {
        $message = isset( $result['message'] ) && is_string( $result['message'] ) && '' !== trim( $result['message'] )
            ? trim( $result['message'] )
            : self::NO_REASON;
        $error   = Detailed_Runtime_Error::fitted( $message );
        $rest    = array_diff_key( $result, array( 'success' => true, 'message' => true ) );
        if ( array() === $rest ) {
            return $error;
        }
        $whole   = '' !== $error->get_details() ? $error->get_details() : $message;
        $encoded = function_exists( 'wp_json_encode' )
            ? wp_json_encode( $result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT )
            : json_encode( $result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
        return new Detailed_Runtime_Error( $error->getMessage(), $whole . "\n\nNinja Forms' whole reply:\n" . (string) $encoded );
    }

    private static function changed_keys( array $before, array $after ): array {
        $changed = array();
        foreach ( array_keys( $before + $after ) as $key ) {
            $key = (string) $key;
            if ( in_array( $key, self::MIRRORS, true ) ) {
                continue;
            }
            $was = array_key_exists( $key, $before ) ? serialize( $before[ $key ] ) : null; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- an exact comparison, never stored.
            $now = array_key_exists( $key, $after ) ? serialize( $after[ $key ] ) : null; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
            if ( $was !== $now ) {
                $changed[] = $key;
            }
        }
        sort( $changed, SORT_STRING );
        return $changed;
    }

    private static function stored( string $slug, $input ): ?array {
        if ( ! isset( self::UPDATES[ $slug ] ) || ! is_array( $input ) ) {
            return null;
        }
        list( $kind, $id_key, $parent_key ) = self::UPDATES[ $slug ];
        $id     = self::positive_int( $input[ $id_key ] ?? null );
        $parent = '' === $parent_key ? 0 : self::positive_int( $input[ $parent_key ] ?? null );
        if ( null === $id || null === $parent ) {
            return null;
        }
        try {
            return 'submission' === $kind ? self::submission_values( $id ) : self::model_settings( $kind, $id, $parent );
        } catch ( \Throwable $e ) {
            unset( $e );
            return null;
        }
    }

    private static function model_settings( string $kind, int $id, int $parent ): ?array {
        $class = self::MODELS[ $kind ];
        if ( ! class_exists( $class ) || ! method_exists( $class, 'get_settings' ) ) {
            return null;
        }
        global $wpdb;
        $model    = 0 === $parent ? new $class( $wpdb, $id ) : new $class( $wpdb, $id, $parent );
        $settings = $model->get_settings();
        return is_array( $settings ) ? $settings : array();
    }

    private static function submission_values( int $id ): ?array {
        if ( ! function_exists( 'get_post_type' ) || 'nf_sub' !== get_post_type( $id ) ) {
            return null;
        }
        $values = array();
        foreach ( (array) get_post_meta( $id ) as $key => $value ) {
            if ( 0 === strpos( (string) $key, self::SUBMISSION_FIELD ) ) {
                $values[ (string) $key ] = $value;
            }
        }
        return $values;
    }

    private static function positive_int( $value ): ?int {
        $value = is_string( $value ) ? trim( $value ) : $value;
        $id    = is_numeric( $value ) ? (int) $value : 0;
        return $id > 0 ? $id : null;
    }
}
