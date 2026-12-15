<?php

namespace Easy_MCP_AI\Tools\Fluentform;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Form_Settings extends Base_Tool {

    use Fluentform_Tool;

    const CONFIRMATION_KEYS = array( 'redirectTo', 'messageToShow', 'customPage', 'customUrl', 'samePageFormBehavior' );

    const CONFIRMATION_VALUES = array(
        'redirectTo'           => array( 'samePage', 'customPage', 'customUrl' ),
        'samePageFormBehavior' => array( 'hide_form', 'reset_form' ),
    );

    public function get_name() {
        return 'wp_fluentform_update_form_settings';
    }

    public function get_description() {
        return 'Changes a Fluent Forms form\'s title, its status, and the confirmation shown after a submission, keeping every other setting (restrictions, layout) as stored, as Fluent Forms\' Settings screen followed by Save. Required: `form_id`, and at least one of `title`, `status` (published or unpublished) and `confirmation`, an object merged into the stored confirmation: redirectTo (samePage, customPage or customUrl), messageToShow (the message for samePage), samePageFormBehavior (hide_form or reset_form), customPage (a page ID, for customPage), customUrl (for customUrl).' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_fluentform_get_form_settings' ) ? ' wp_fluentform_get_form_settings reads them.' : '' ) . ' Returns { changed, form_id, title, status, confirmation, also_changed }: changed is false when the form already held every value sent (nothing is saved). Fluent Forms\' own validation messages are passed on. Requires Fluent Forms\' permission to manage the form.';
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
                'form_id'      => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
                'title'        => array(
                    'type'        => 'string',
                    'description' => 'The form\'s new title, as plain text.',
                ),
                'status'       => array(
                    'type'        => 'string',
                    'enum'        => Fluentform_Store::STATUSES,
                    'description' => 'published or unpublished.',
                ),
                'confirmation' => array(
                    'type'        => 'object',
                    'description' => 'Confirmation keys to set, merged into the stored confirmation.',
                    'properties'  => array(
                        'redirectTo'           => array(
                            'type' => 'string',
                            'enum' => array( 'samePage', 'customPage', 'customUrl' ),
                        ),
                        'messageToShow'        => array( 'type' => 'string' ),
                        'samePageFormBehavior' => array(
                            'type' => 'string',
                            'enum' => array( 'hide_form', 'reset_form' ),
                        ),
                        'customPage'           => array( 'type' => 'integer' ),
                        'customUrl'            => array( 'type' => 'string' ),
                    ),
                ),
            ),
            'required'   => array( 'form_id' ),
        );
    }

    public function precheck( array $arguments ): void {
        $form = Fluentform_Store::require_form( $this->form_id_argument( $arguments ) );
        $this->plan( $form, Fluentform_Store::settings_row( $form['id'] ), $arguments );
    }

    public function execute( array $arguments ) {
        $form_id = $this->form_id_argument( $arguments );
        $reply   = Fluentform_Store::locked(
            $form_id,
            function () use ( $form_id, $arguments ): array {
                $form  = Fluentform_Store::require_form( $form_id );
                $row   = Fluentform_Store::settings_row( $form_id );
                $plan  = $this->plan( $form, $row, $arguments );
                $reply = array(
                    'changed'      => false,
                    'form_id'      => $form_id,
                    'title'        => $form['title'],
                    'status'       => $form['status'],
                    'confirmation' => $row['value']['confirmation'] ?? new \stdClass(),
                    'also_changed' => array(),
                );
                if ( null !== $plan['settings'] ) {
                    $saved                 = Fluentform_Store::save_settings( $form_id, $row['id'], $plan['settings'] );
                    $reply['changed']      = true;
                    $reply['confirmation'] = $saved['value']['confirmation'] ?? new \stdClass();
                    $reply['also_changed'] = $saved['also_changed'];
                }
                if ( $plan['title'] !== $form['title'] || $plan['status'] !== $form['status'] ) {
                    $saved            = Fluentform_Store::save_title_status( $form, $plan['title'], $plan['status'] );
                    $reply['changed'] = true;
                    $reply['title']   = $saved['title'];
                    $reply['status']  = $saved['status'];
                }
                return $reply;
            }
        );
        $this->require_stored( $form_id, $reply, $arguments );
        return $reply;
    }

    private function plan( array $form, array $row, array $arguments ): array {
        $confirmation = $this->object_argument( $arguments, 'confirmation' );
        if ( ! isset( $arguments['title'] ) && ! isset( $arguments['status'] ) && array() === $confirmation ) {
            throw new \InvalidArgumentException( 'Send at least one of title, status and confirmation. ' . Fluentform_Store::NOTHING_CHANGED );
        }
        $title = $form['title'];
        if ( isset( $arguments['title'] ) ) {
            $title = $arguments['title'];
            if ( ! is_string( $title ) || '' === trim( $title ) ) {
                throw new \InvalidArgumentException( 'title must be non-empty text. ' . Fluentform_Store::NOTHING_CHANGED );
            }
            if ( sanitize_text_field( $title ) !== $title ) {
                throw new \InvalidArgumentException( sprintf( 'Fluent Forms stores a title as plain text and would store "%s". Send it in that form. %s', sanitize_text_field( $title ), Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $status = $form['status'];
        if ( isset( $arguments['status'] ) ) {
            $status = $arguments['status'];
            if ( ! in_array( $status, Fluentform_Store::STATUSES, true ) ) {
                throw new \InvalidArgumentException( 'status must be published or unpublished. ' . Fluentform_Store::NOTHING_CHANGED );
            }
        }
        $unknown = array_diff( array_keys( $confirmation ), self::CONFIRMATION_KEYS );
        if ( array() !== $unknown ) {
            throw new \InvalidArgumentException( sprintf( 'confirmation has no key %s; its keys are %s. %s', implode( ', ', $unknown ), implode( ', ', self::CONFIRMATION_KEYS ), Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( self::CONFIRMATION_VALUES as $key => $allowed ) {
            if ( array_key_exists( $key, $confirmation ) && ! in_array( $confirmation[ $key ], $allowed, true ) ) {
                throw new \InvalidArgumentException( sprintf( 'confirmation.%s must be %s, not %s. %s', $key, implode( ' or ', $allowed ), is_string( $confirmation[ $key ] ) ? '"' . $confirmation[ $key ] . '"' : wp_json_encode( $confirmation[ $key ] ), Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $settings = null;
        if ( array() !== $confirmation ) {
            $stored = is_array( $row['value']['confirmation'] ?? null ) ? $row['value']['confirmation'] : array();
            $merged = array_merge( $stored, $confirmation );
            if ( array() !== Fluentform_Store::changed_paths( $merged, $stored, '' ) ) {
                $settings                 = $row['value'];
                $settings['confirmation'] = $merged;
            }
        }
        return array(
            'title'    => $title,
            'status'   => $status,
            'settings' => $settings,
        );
    }

    private function require_stored( int $form_id, array $reply, array $arguments ): void {
        $sent = array();
        foreach ( array( 'title', 'status' ) as $key ) {
            if ( isset( $arguments[ $key ] ) ) {
                $sent[ $key ] = array( $arguments[ $key ], $reply[ $key ] );
            }
        }
        $stored = is_array( $reply['confirmation'] ) ? $reply['confirmation'] : array();
        foreach ( $this->object_argument( $arguments, 'confirmation' ) as $key => $value ) {
            $sent[ 'confirmation.' . $key ] = array( $value, array_key_exists( $key, $stored ) ? $stored[ $key ] : null );
        }
        foreach ( $sent as $path => $pair ) {
            if ( ! Fluentform_Store::same_value( $pair[0], $pair[1] ) ) {
                throw new \RuntimeException( sprintf( 'Fluent Forms saved form %d, but it holds %s at %s, not %s as sent.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_fluentform_get_form_settings' ) ? ' Read it with wp_fluentform_get_form_settings.' : '' ), $form_id, wp_json_encode( $pair[1] ), $path, wp_json_encode( $pair[0] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }
}
