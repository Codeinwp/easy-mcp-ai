<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

use Easy_MCP_AI\Builders\Addons\Stored_Option;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Settings extends Base_Tool {

    use Job_Manager_Tool;

    const LOCK = 'easy_mcp_ai_jobmanager_settings_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 5;

    public function get_name() {
        return 'wp_jobmanager_update_settings';
    }

    public function get_description() {
        return 'Changes WP Job Manager\'s settings, saved as its settings page saves them. Send `settings`, an object of key => value with only what changes, e.g. { "job_manager_submission_duration": 60, "job_manager_enable_categories": true, "job_manager_email_admin_expiring_job": { "enabled": true, "notice_period_days": 3 } }' . ( Post_Type_Tool_Hint::may_describe( 'wp_jobmanager_get_settings' ) ? '; wp_jobmanager_get_settings lists the keys and what each takes' : '' ) . '. A checkbox takes true or false, a choice one of its options, a number a whole number (null for no limit where the setting has one), a page a published page\'s ID (0 for none), a visibility setting a list of role slugs or capabilities ([] for everyone), an email an object of what changes in it. Every value is checked first and one refused value changes nothing. An API or secret key is write-only: it is never returned or logged. Returns { updated, changed: [{ key, before, after }], unchanged, notice? }, read back; before is null for a setting that was not stored yet, and a key shows only its name. Requires WP Job Manager active and the capability to manage options.';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return $this->job_annotations( false, true );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'Setting key => new value, e.g. {"job_manager_hide_expired": true}.',
                ),
            ),
            'required'   => array( 'settings' ),
        );
    }

    public function redact_for_record( array $arguments ) {
        if ( array_key_exists( 'settings', $arguments ) ) {
            $arguments['settings'] = Job_Settings::masked( $arguments['settings'] );
        }
        return $arguments;
    }

    public function describe( array $arguments ) {
        return self::generic_description( $this, $this->redact_for_record( $arguments ) );
    }

    public function approval_details( array $arguments ): ?array {
        return self::generic_details( $this, $this->redact_for_record( $arguments ) );
    }

    public function precheck( array $arguments ): void {
        Job_Settings::require_available();
        $this->wanted( $arguments, Job_Settings::all() );
    }

    public function execute( array $arguments ) {
        Job_Settings::require_available();
        $lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, $this->get_name() );
        try {
            $settings = Job_Settings::all();
            Stored_Option::forget( array_keys( $settings ) );
            $wanted = $this->wanted( $arguments, $settings );
            $before = array();
            $absent = array();
            foreach ( array_keys( $wanted ) as $key ) {
                if ( Job_Settings::is_stored( $settings[ $key ] ) ) {
                    $before[ $key ] = Job_Settings::value( $settings[ $key ] );
                } else {
                    $before[ $key ] = null;
                    $absent[]       = $key;
                }
            }
            $changes = array_filter(
                $wanted,
                static function ( $value, $key ) use ( $before, $absent ) {
                    return $before[ $key ] !== $value || in_array( $key, $absent, true );
                },
                ARRAY_FILTER_USE_BOTH
            );
            if ( array() === $changes ) {
                return array(
                    'updated'   => false,
                    'changed'   => array(),
                    'unchanged' => array_keys( $wanted ),
                    'notice'    => 'Every value sent was already so. Nothing was changed.',
                );
            }
            $sent = $this->sent( $arguments );
            return $this->reply( $wanted, $before, $absent, Job_Settings::save( $changes, $settings, $sent ), $settings, $sent );
        } finally {
            Option_Lock::release( self::LOCK, $lock );
        }
    }

    private function wanted( array $arguments, array $settings ): array {
        $sent     = $this->sent( $arguments );
        $wanted   = array();
        $problems = array();
        foreach ( $sent as $key => $value ) {
            $problem = isset( $settings[ $key ] ) ? Job_Settings::problem( $settings[ $key ], $value ) : 'is not a setting of WP Job Manager\'s page';
            if ( null !== $problem ) {
                $problems[] = $key . ' ' . $problem;
                continue;
            }
            $wanted[ $key ] = Job_Settings::wanted( $settings[ $key ], $value );
        }
        if ( array() !== $problems ) {
            $message = 'Nothing was changed: ' . implode( '; ', $problems ) . '.';
            $details = implode( "\n", $problems ) . "\nSettings: " . implode( ', ', array_keys( $settings ) ) . '.';
            throw new Detailed_Tool_Error( strlen( $message ) <= Detailed_Tool_Error::MAX_MESSAGE ? $message : sprintf( 'Nothing was changed: %d of the settings sent are refused; the details name them.', count( $problems ) ), $details ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $wanted;
    }

    private function sent( array $arguments ): array {
        $sent = $arguments['settings'] ?? null;
        $sent = is_string( $sent ) ? $this->parse_json_param( $sent, 'settings' ) : $sent;
        if ( ! is_array( $sent ) || array() === $sent ) {
            throw new \InvalidArgumentException( 'settings must be an object of at least one setting key => value. Nothing was changed.' );
        }
        return $sent;
    }

    private function reply( array $wanted, array $before, array $absent, string $rules, array $settings, array $sent ): array {
        $changed   = array();
        $unchanged = array();
        $other     = array();
        foreach ( $wanted as $key => $value ) {
            $after = Job_Settings::value( $settings[ $key ] );
            $part  = 'group' === $settings[ $key ]['kind'] ? (array) $sent[ $key ] : null;
            if ( ( null === $part ? $after : array_intersect_key( $after, $part ) ) !== ( null === $part ? $value : array_intersect_key( $value, $part ) ) ) {
                $other[] = $key;
            } elseif ( $after === $before[ $key ] && ! in_array( $key, $absent, true ) ) {
                $unchanged[] = $key;
            } else {
                $changed[] = array( 'key' => $key ) + ( $settings[ $key ]['secret'] ? array() : array(
                    'before' => $before[ $key ],
                    'after'  => $after,
                ) );
            }
        }
        if ( array() !== $other ) {
            throw new \RuntimeException( sprintf( 'WP Job Manager\'s settings were saved, but %1$s does not read back as sent: another plugin or the database changed it.%2$s', implode( ', ', $other ), array() === $changed ? '' : ' Saved: ' . implode( ', ', array_column( $changed, 'key' ) ) . '.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $reply = array(
            'updated'   => true,
            'changed'   => $changed,
            'unchanged' => $unchanged,
        );
        return '' === $rules ? $reply : $reply + array( 'notice' => $rules );
    }
}
