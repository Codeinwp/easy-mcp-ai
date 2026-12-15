<?php

namespace Easy_MCP_AI\Tools\Fluentform;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Fluentform_Tool {

    public function get_category() {
        return 'fluentform';
    }

    public function get_required_capability() {
        return Fluentform_Store::capability();
    }

    public function records_database_writes(): bool {
        $annotations = $this->get_annotations();
        return empty( $annotations['readOnlyHint'] );
    }

    protected function form_id_argument( array $arguments ): int {
        $this->validate_required( $arguments, array( 'form_id' ) );
        return $this->parse_required_id( $arguments['form_id'], 'form_id' );
    }

    protected function field_argument( array $arguments ): string {
        $this->validate_required( $arguments, array( 'field' ) );
        if ( ! is_string( $arguments['field'] ) || '' === trim( $arguments['field'] ) ) {
            throw new \InvalidArgumentException( sprintf( 'field must be the field\'s name (its key) or, for a field without one, its uniqElKey%s. %s', \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_fluentform_get_form_fields' ) ? ', as wp_fluentform_get_form_fields lists them' : '', Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $arguments['field'];
    }

    protected function object_argument( array $arguments, string $name ): array {
        if ( ! array_key_exists( $name, $arguments ) || null === $arguments[ $name ] ) {
            return array();
        }
        $value = $arguments[ $name ];
        if ( is_string( $value ) ) {
            $decoded = json_decode( $value, true );
            $value   = is_array( $decoded ) ? $decoded : $value;
        }
        if ( ! is_array( $value ) || ( array() !== $value && Fluentform_Store::is_list( $value ) ) ) {
            throw new \InvalidArgumentException( sprintf( '%s must be an object of keys to set. %s', $name, Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    protected function position_argument( array $arguments, int $last, int $form_id ): ?int {
        if ( ! isset( $arguments['position'] ) ) {
            return null;
        }
        $raw      = $arguments['position'];
        $position = is_int( $raw ) || ( is_string( $raw ) && ctype_digit( $raw ) ) ? (int) $raw : 0;
        if ( $position < 1 || $position > $last ) {
            throw new \InvalidArgumentException( sprintf( 'position must be from 1 to %d for form %d. %s', $last, $form_id, Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $position;
    }

    protected function change_fields( int $form_id, callable $change ): array {
        return Fluentform_Store::locked(
            $form_id,
            static function () use ( $form_id, $change ): array {
                $form = Fluentform_Store::require_form( $form_id );
                Fluentform_Store::require_single_step( $form );
                $plan  = $change( $form );
                $reply = array_merge(
                    array(
                        'changed' => false,
                        'form_id' => $form_id,
                    ),
                    $plan['reply'],
                    array( 'also_changed' => array() )
                );
                if ( null === $plan['fields'] ) {
                    $reply['fields'] = Fluentform_Store::summaries( $form['form_fields']['fields'] );
                    return $reply;
                }
                $sent           = $form['form_fields'];
                $sent['fields'] = $plan['fields'];
                $saved          = Fluentform_Store::save_fields( $form, $sent );
                $reply['changed']      = true;
                $reply['fields']       = Fluentform_Store::summaries( $saved['form_fields']['fields'] ?? array() );
                $reply['also_changed'] = $saved['also_changed'];
                $reply['_stored']      = $saved['form_fields'];
                return $reply;
            }
        );
    }
}
