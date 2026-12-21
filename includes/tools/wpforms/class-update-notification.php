<?php

namespace Easy_MCP_AI\Tools\WPForms;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Notification extends Base_Tool {

    use WPForms_Tool;

    const KEYS = array( 'email', 'carboncopy', 'subject', 'sender_name', 'sender_address', 'replyto', 'message' );

    const CARBON_COPY_SETTING = 'email-carbon-copy';

    public function get_name() {
        return 'wp_wpforms_update_notification';
    }

    public function get_description() {
        return 'Changes an email notification of a WPForms form, as WPForms builder › Settings › Notifications followed by Save. Required: `form_id`; `notification_id` defaults to the form\'s first notification' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_ability_wpforms_get_form' ) ? ' (WPForms\' wpforms/get-form ability lists them)' : '' ) . '. Send only what changes: `email` (Send To, addresses or smart tags such as {admin_email}, comma-separated), `carboncopy` (CC, only while WPForms › Settings › Email › Carbon Copy is on), `subject`, `sender_name`, `sender_address` (one address, {admin_email}, {user_email} or a field\'s smart tag), `replyto` (the same, or "Name <address>"), `message` ({all_fields} lists the entry; "" for a subject, name or message sends WPForms\' default), and `notifications_enabled`, the form\'s switch for all its notifications. An address WPForms would drop or replace when it mails is refused. WPForms Lite sends only the first notification, so another one is refused there. Returns { updated, form_id, notification_id, notifications_enabled, notification, also_changed }: updated is false when everything sent was already stored (nothing is saved), notification is as WPForms stored it, and also_changed lists what WPForms\' own save changed besides, as paths in the form\'s data. A form holding HTML, or HTML sent, is refused for an account without unfiltered_html, since WPForms would strip it from the whole form. Requires the capability WPForms requires to manage forms (manage_options by default).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'form_id'               => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
                'notification_id'       => array(
                    'type'        => 'integer',
                    'description' => 'The notification\'s ID (WPForms numbers them from 1). Default: the form\'s first notification.',
                ),
                'notifications_enabled' => array(
                    'type'        => 'boolean',
                    'description' => 'The form\'s switch for all its notifications: false sends none.',
                ),
                'email'                 => array(
                    'type'        => 'string',
                    'description' => 'Send To: addresses or smart tags (such as {admin_email} or {field_id="2"}), comma-separated.',
                ),
                'carboncopy'            => array(
                    'type'        => 'string',
                    'description' => 'CC: addresses or smart tags, comma-separated; "" for none. Only while WPForms › Settings › Email › Carbon Copy is on.',
                ),
                'subject'               => array(
                    'type'        => 'string',
                    'description' => 'The email subject; smart tags allowed.',
                ),
                'sender_name'           => array(
                    'type'        => 'string',
                    'description' => 'From Name; smart tags allowed.',
                ),
                'sender_address'        => array(
                    'type'        => 'string',
                    'description' => 'From Email: one address, {admin_email}, {user_email} or a field\'s smart tag such as {field_id="2"}.',
                ),
                'replyto'               => array(
                    'type'        => 'string',
                    'description' => 'Reply-To: an address, {admin_email}, {user_email} or a field\'s smart tag, or one of those as "Name <address>"; "" for none.',
                ),
                'message'               => array(
                    'type'        => 'string',
                    'description' => 'The email message; {all_fields} lists every field of the entry.',
                ),
            ),
            'required'   => array( 'form_id' ),
        );
    }

    public function describe( array $arguments ) {
        $id = isset( $arguments['form_id'] ) && is_numeric( $arguments['form_id'] ) ? (int) $arguments['form_id'] : 0;
        $changes = array_values( array_intersect( self::KEYS, array_keys( $arguments ) ) );
        $parts   = array();
        try {
            $form         = WPForms_Store::require_form( $id );
            $notification = $this->notification_id( $arguments, $id, $form['data'] );
            if ( array() !== $changes ) {
                $parts[] = sprintf( 'change email notification #%d (%s)', $notification, implode( ', ', $changes ) );
            }
            if ( isset( $arguments['notifications_enabled'] ) ) {
                $parts[] = self::boolean_arg( $arguments, 'notifications_enabled', true, WPForms_Store::NOTHING_CHANGED ) ? 'turn on the form\'s switch for email notifications' : 'turn off the form\'s switch for email notifications, so none is sent';
            }
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return self::generic_description( $this, $arguments );
        }
        if ( array() === $parts ) {
            return self::generic_description( $this, $arguments );
        }
        return sprintf( 'On WPForms form #%d "%s", %s', (int) $form['post']->ID, $form['post']->post_title, implode( ' and ', $parts ) );
    }

    public function approval_details( array $arguments ): ?array {
        try {
            $plan = $this->plan( $arguments );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return null;
        }
        $details = array();
        foreach ( $plan['sent'] as $path => $value ) {
            $stored = self::at( $plan['current'], $path );
            if ( 'settings.notification_enable' === $path ) {
                $details[] = array(
                    'label'  => 'notifications_enabled',
                    'after'  => '1' === $value ? 'on' : 'off',
                    'before' => empty( $stored ) ? 'off' : 'on',
                );
                continue;
            }
            $details[] = array(
                'label'  => substr( $path, strrpos( $path, '.' ) + 1 ),
                'after'  => $value,
                'before' => is_string( $stored ) ? $stored : '',
            );
        }
        return $details;
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        return WPForms_Store::locked(
            $this->form_id_argument( $arguments ),
            static::lock_wait(),
            function ( string $lock ) use ( $arguments ): array {
                return $this->update( $arguments, $lock );
            }
        );
    }

    private function update( array $arguments, string $lock ): array {
        $plan  = $this->plan( $arguments );
        $reply = self::reply( $plan['form_id'], $plan['notification_id'], $plan['current'] );
        if ( $plan['data'] === $plan['current'] ) {
            return $reply;
        }
        $saved  = WPForms_Store::save_form( $plan['form_id'], $plan['data'], $lock );
        $stored = $saved['data'];
        foreach ( $plan['sent'] as $path => $value ) {
            $kept = is_array( $stored ) ? self::at( $stored, $path ) : null;
            if ( $kept !== $value ) {
                throw new \RuntimeException( sprintf( 'WPForms stored %s of form %d as %s, not as sent. %s', $path, $plan['form_id'], null === $kept ? 'nothing' : wp_json_encode( $kept ), WPForms_Store::read_again() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        return array_merge(
            self::reply( $plan['form_id'], $plan['notification_id'], $stored ),
            array(
                'updated'      => true,
                'also_changed' => $saved['also_changed'],
            )
        );
    }

    private static function reply( int $form_id, int $notification_id, array $data ): array {
        $notification = self::at( $data, 'settings.notifications.' . $notification_id );
        return array(
            'updated'               => false,
            'form_id'               => $form_id,
            'notification_id'       => $notification_id,
            'notifications_enabled' => ! empty( $data['settings']['notification_enable'] ),
            'notification'          => is_array( $notification ) ? $notification : array(),
            'also_changed'          => array(),
        );
    }

    private function plan( array $arguments ): array {
        $form_id = $this->form_id_argument( $arguments );
        $form    = WPForms_Store::require_form( $form_id );
        $data    = $form['data'];
        $id      = $this->notification_id( $arguments, $form_id, $data );
        $sent    = array();
        if ( isset( $arguments['notifications_enabled'] ) ) {
            $sent['settings.notification_enable'] = self::boolean_arg( $arguments, 'notifications_enabled', true, WPForms_Store::NOTHING_CHANGED ) ? '1' : '0';
        }
        foreach ( self::KEYS as $key ) {
            if ( array_key_exists( $key, $arguments ) ) {
                $raw = self::text( $arguments, $key );
                WPForms_Store::require_savable( $form_id, array( $raw ) );
                $sent[ 'settings.notifications.' . $id . '.' . $key ] = $this->value( self::as_stored( $raw ), $key, $form_id, $data );
            }
        }
        if ( array() === $sent ) {
            throw new \InvalidArgumentException( sprintf( 'Send at least one of notifications_enabled, %s. %s', implode( ', ', self::KEYS ), WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $planned = self::written( $data, $sent );
        if ( $planned !== $data ) {
            WPForms_Store::require_savable( $form_id, $planned );
        }
        return array(
            'form_id'         => $form_id,
            'notification_id' => $id,
            'current'         => $data,
            'data'            => $planned,
            'sent'            => $sent,
        );
    }

    private static function written( array $data, array $values ): array {
        foreach ( $values as $path => $value ) {
            $keys = explode( '.', $path );
            if ( 2 === count( $keys ) ) {
                $data[ $keys[0] ][ $keys[1] ] = $value;
            } else {
                $data[ $keys[0] ][ $keys[1] ][ $keys[2] ][ $keys[3] ] = $value;
            }
        }
        return $data;
    }

    private static function as_stored( string $value ): string {
        return current_user_can( 'unfiltered_html' ) ? $value : wp_strip_all_tags( $value );
    }

    private static function text( array $arguments, string $key ): string {
        if ( ! is_string( $arguments[ $key ] ) ) {
            throw new \InvalidArgumentException( sprintf( '%s must be text, not %s. %s', $key, wp_json_encode( $arguments[ $key ] ), WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $arguments[ $key ];
    }

    private function notification_id( array $arguments, int $form_id, array $data ): int {
        $notifications = isset( $data['settings']['notifications'] ) && is_array( $data['settings']['notifications'] ) ? $data['settings']['notifications'] : array();
        $ids           = array();
        foreach ( $notifications as $key => $notification ) {
            if ( is_array( $notification ) && is_int( $key ) ) {
                $ids[] = $key;
            }
        }
        if ( WPForms_Store::keeps_legacy_notification( isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array() ) ) {
            throw new \InvalidArgumentException( sprintf( 'Form %d keeps its notification as WPForms did before version 1.4.3 (notification_email and the other notification_* settings), which this tool does not change. %s', $form_id, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( array() === $ids ) {
            throw new \InvalidArgumentException( sprintf( 'Form %d has no notification. Open it in the WPForms builder under Settings › Notifications, which adds one. %s', $form_id, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $id = array_key_exists( 'notification_id', $arguments ) ? $this->parse_required_id( $arguments['notification_id'], 'notification_id' ) : $ids[0];
        if ( ! in_array( $id, $ids, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'Form %d has no notification %d; its notifications are %s. %s', $form_id, $id, implode( ', ', $ids ), WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( $id !== $ids[0] && WPForms_Store::sends_first_notification_only() ) {
            throw new \InvalidArgumentException( sprintf( 'WPForms Lite sends only a form\'s first notification (%d on form %d), so notification %d is never mailed. %s', $ids[0], $form_id, $id, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $id;
    }

    private function value( string $value, string $key, int $form_id, array $data ): string {
        switch ( $key ) {
            case 'email':
                $problem = '' === trim( $value ) ? 'is empty, so WPForms would mail no one. To stop the notification, send notifications_enabled: false' : Notification_Addresses::list_problem( $value, $data );
                break;
            case 'carboncopy':
                if ( '' !== trim( $value ) && ! self::carbon_copy_on() ) {
                    throw new \InvalidArgumentException( sprintf( 'WPForms sends a CC only while WPForms › Settings › Email › Carbon Copy is on, and it is off. Switch it on there first. %s', WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $problem = '' === trim( $value ) ? null : Notification_Addresses::list_problem( $value, $data );
                break;
            case 'sender_address':
                $problem = Notification_Addresses::is_from( $value, $data ) ? null : 'is not one address, {admin_email}, {user_email} or a field\'s smart tag, so WPForms would send from the site\'s admin email instead';
                break;
            case 'replyto':
                $problem = '' === $value || Notification_Addresses::is_reply_to( $value, $data ) ? null : 'is not an address, {admin_email}, {user_email}, a field\'s smart tag or one of those as "Name <address>", so WPForms would send no Reply-To';
                break;
            default:
                $problem = '0' === $value ? 'is "0", which WPForms reads as empty, so it would send its default instead; send "" for that' : null;
        }
        if ( null !== $problem ) {
            throw new \InvalidArgumentException( sprintf( '%s of form %d %s. %s', $key, $form_id, $problem, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    private static function carbon_copy_on(): bool {
        return function_exists( 'wpforms_setting' ) && ! empty( \wpforms_setting( self::CARBON_COPY_SETTING ) );
    }

    private static function at( array $data, string $path ) {
        $value = $data;
        foreach ( explode( '.', $path ) as $key ) {
            if ( ! is_array( $value ) || ! array_key_exists( $key, $value ) ) {
                return null;
            }
            $value = $value[ $key ];
        }
        return $value;
    }
}
