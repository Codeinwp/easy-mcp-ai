<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\Tools\WPForms\Notification_Addresses;
use Easy_MCP_AI\Tools\WPForms\WPForms_Store;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wpforms_Replies {

    const GET_FORM = 'wpforms/get-form';

    const LEGACY_KEYS = array(
        'email'          => 'notification_email',
        'subject'        => 'notification_subject',
        'sender_name'    => 'notification_fromname',
        'sender_address' => 'notification_fromaddress',
        'replyto'        => 'notification_replyto',
    );

    public static function reply( string $slug, $input, $result ) {
        if ( self::GET_FORM !== $slug || ! is_array( $result ) || ! isset( $result['id'] ) || ! is_numeric( $result['id'] ) ) {
            return $result;
        }
        $form_id = (int) $result['id'];
        $data    = self::form( $form_id );
        if ( null === $data || $form_id !== self::form_id( $input ) ) {
            return $result;
        }
        if ( isset( $result['fields'] ) && is_array( $result['fields'] ) ) {
            $result['fields'] = self::with_settings( $result['fields'], WPForms_Store::fields( $data ) );
        }
        if ( ! \wpforms_current_user_can( 'edit_form_single', $form_id ) ) {
            return $result;
        }
        $settings = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();
        $enabled  = ! empty( $settings['notification_enable'] );
        return $result + array(
            'notifications_enabled' => $enabled,
            'notifications'         => self::notifications( $settings, $data, $enabled ),
            'confirmations'         => self::numbered( $settings, 'confirmations' ),
        );
    }

    private static function with_settings( array $entries, array $fields ): array {
        foreach ( $entries as $index => $entry ) {
            if ( ! is_array( $entry ) || ! isset( $entry['id'] ) || ! is_numeric( $entry['id'] ) || ! isset( $fields[ (int) $entry['id'] ] ) ) {
                continue;
            }
            $field = $fields[ (int) $entry['id'] ];
            if ( isset( $field['choices'] ) && is_array( $field['choices'] ) ) {
                $field['choices'] = self::choices( $field['choices'] );
            }
            $entries[ $index ] = $entry + $field;
        }
        return $entries;
    }

    private static function choices( array $choices ): array {
        $list = array();
        foreach ( array_values( $choices ) as $index => $choice ) {
            $choice            = is_array( $choice ) ? $choice : array();
            $choice['default'] = isset( $choice['default'] );
            $list[]            = array( 'position' => $index + 1 ) + $choice;
        }
        return $list;
    }

    private static function notifications( array $settings, array $data, bool $enabled ): array {
        $list       = WPForms_Store::keeps_legacy_notification( $settings ) ? array( self::legacy_notification( $settings ) ) : self::numbered( $settings, 'notifications' );
        $first_only = WPForms_Store::sends_first_notification_only();
        foreach ( $list as $index => $notification ) {
            $own                    = ! isset( $notification['enable'] ) || 0 !== (int) $notification['enable'];
            $to                     = isset( $notification['email'] ) && is_string( $notification['email'] ) && Notification_Addresses::sends_to_someone( $notification['email'], $data );
            $list[ $index ]['sent'] = $enabled && $own && $to && ( ! $first_only || 0 === $index );
        }
        return $list;
    }

    private static function legacy_notification( array $settings ): array {
        $notification = array( 'id' => 1 );
        foreach ( self::LEGACY_KEYS as $key => $legacy ) {
            $notification[ $key ] = isset( $settings[ $legacy ] ) && is_string( $settings[ $legacy ] ) ? $settings[ $legacy ] : '';
        }
        return $notification + array( 'message' => '{all_fields}' );
    }

    private static function numbered( array $settings, string $key ): array {
        $list = array();
        foreach ( isset( $settings[ $key ] ) && is_array( $settings[ $key ] ) ? $settings[ $key ] : array() as $id => $entry ) {
            if ( is_array( $entry ) ) {
                $list[] = array( 'id' => $id ) + $entry;
            }
        }
        return $list;
    }

    private static function form( int $form_id ): ?array {
        if ( ! function_exists( 'wpforms_decode' ) ) {
            return null;
        }
        $post = get_post( $form_id );
        if ( ! is_object( $post ) || ! isset( $post->post_type, $post->post_content ) || ! in_array( $post->post_type, WPForms_Store::post_types(), true ) ) {
            return null;
        }
        $data = \wpforms_decode( $post->post_content );
        return is_array( $data ) && array() !== $data ? $data : null;
    }

    private static function form_id( $input ): int {
        $value = is_array( $input ) ? ( $input['form_id'] ?? null ) : null;
        return is_numeric( $value ) ? absint( $value ) : 0;
    }
}
