<?php

namespace Easy_MCP_AI\Tools\Avada_Forms;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Fluentform\Fluentform_Store;
use Easy_MCP_AI\Tools\Forminator\Forminator_Store;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Form_Settings extends Base_Tool {

    use Avada_Forms_Tool;

    public function get_name() {
        return 'wp_avada_update_form_settings';
    }

    public function get_description() {
        return 'Changes an Avada form\'s settings and keeps every setting not sent, as changing them in the settings of Avada\'s form builder followed by Save. Required: `form_id` and `settings`, the settings to set by key' . ( Post_Type_Tool_Hint::may_describe( 'wp_avada_get_form' ) ? ' (wp_avada_get_form lists the keys by section)' : '' ) . ': e.g. { "form_type": "ajax", "form_actions": ["database"], "redirect_url": "/thanks/" }. A choice takes one of its values, a multiple choice a list, true or false a yes or no; "" resets a setting to Avada\'s default. A repeater (notifications, custom_headers) is a list of rows laid over the stored rows by position: an object changes that row\'s keys, null removes the row, a row past the last is added. The code fields tab and conditional logic are left to Avada\'s builder. A value Avada would store otherwise for this account (HTML it may not post) is refused before anything is saved. Returns { changed, form_id, settings, also_changed }: settings holds each sent setting as stored, changed is false when every value sent was already stored (nothing is saved), and also_changed lists settings Avada\'s save changed besides. Requires Avada\'s permission to edit the form\'s page options.';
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
                'form_id'  => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'The settings to set by key; "" resets one to Avada\'s default.',
                ),
            ),
            'required'   => array( 'form_id', 'settings' ),
        );
    }

    public function precheck( array $arguments ): void {
        $form = self::writable_form( $this->form_id_argument( $arguments ) );
        $this->plan( $form, $arguments );
    }

    public function execute( array $arguments ) {
        $form_id = $this->form_id_argument( $arguments );
        return Avada_Forms_Store::locked(
            $form_id,
            function ( string $lock ) use ( $form_id, $arguments ): array {
                $form   = self::writable_form( $form_id );
                $plan   = $this->plan( $form, $arguments );
                $schema = $plan['schema'];
                $stored = $form['settings'];
                $saved  = false;
                if ( self::changes( $plan, $stored ) ) {
                    $result = Avada_Forms_Store::save_settings( $form_id, $form['settings'], $plan['settings'], $lock );
                    if ( ! $result['saved'] ) {
                        throw new \RuntimeException( sprintf( 'Avada did not save the settings of form %d: %s %s', $form_id, wp_strip_all_tags( $result['message'] ), Avada_Forms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                    }
                    self::require_planned( $form_id, $plan, $result['stored'] );
                    $stored = $result['stored'];
                    $saved  = true;
                }
                $shown = array();
                foreach ( $plan['sent'] as $key ) {
                    $shown[ $key ] = array_key_exists( $key, $stored ) ? Avada_Forms_Store::shown_settings( array( $key => $stored[ $key ] ), $schema )[ $key ] : '';
                }
                $also = array();
                foreach ( array_unique( array_merge( array_keys( $form['settings'] ), array_keys( $stored ) ) ) as $key ) {
                    if ( ! in_array( (string) $key, $plan['sent'], true ) && ( $form['settings'][ $key ] ?? null ) !== ( $stored[ $key ] ?? null ) ) {
                        $also[] = (string) $key;
                    }
                }
                return array(
                    'changed'      => $saved,
                    'form_id'      => $form_id,
                    'settings'     => array() === $shown ? new \stdClass() : $shown,
                    'also_changed' => $also,
                );
            }
        );
    }

    private static function writable_form( int $form_id ): array {
        $form = Avada_Forms_Store::require_form( $form_id );
        Avada_Forms_Store::require_area( $form_id, 'page_options' );
        Avada_Forms_Store::require_not_open( $form_id );
        return $form;
    }

    private function plan( array $form, array $arguments ): array {
        $this->validate_required( $arguments, array( 'settings' ) );
        $sent = $arguments['settings'];
        if ( is_string( $sent ) ) {
            $decoded = json_decode( $sent, true );
            $sent    = is_array( $decoded ) ? $decoded : $sent;
        }
        if ( ! Fluentform_Store::is_object_value( $sent ) ) {
            throw new \InvalidArgumentException( 'settings must be an object of the settings to set by key, such as { "form_type": "ajax" }. ' . Avada_Forms_Store::NOTHING_CHANGED );
        }
        $schema = Avada_Forms_Store::settings_schema( $form['id'] );
        if ( array() === $schema ) {
            throw new \RuntimeException( 'Avada\'s form settings could not be read: the Avada theme\'s page options are not loaded on this site. ' . Avada_Forms_Store::NOTHING_CHANGED );
        }
        $settings  = Avada_Forms_Store::merged_settings( $form['settings'], $sent, $schema );
        $predicted = Avada_Forms_Store::predicted_settings( $settings );
        $altered   = array();
        foreach ( $settings as $key => $value ) {
            $removed = '' === $value || 'default' === $value;
            if ( ! $removed && ( $predicted[ $key ] ?? null ) !== $value ) {
                $altered[] = (string) $key;
            }
        }
        if ( array() !== $altered ) {
            throw Forminator_Store::refusal( 'When this account saves, Avada strips HTML it may not post, which would change %s. Send them without HTML. ' . Avada_Forms_Store::NOTHING_CHANGED, array( implode( ', ', $altered ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'settings'  => $settings,
            'predicted' => $predicted,
            'sent'      => array_map( 'strval', array_keys( $sent ) ),
            'schema'    => $schema,
        );
    }

    private static function changes( array $plan, array $stored ): bool {
        foreach ( $plan['sent'] as $key ) {
            $now = $stored[ $key ] ?? null;
            if ( ( '' === $now || 'default' === $now ) && 'form_type' !== $key ) {
                $now = null;
            }
            if ( ( $plan['predicted'][ $key ] ?? null ) !== $now ) {
                return true;
            }
        }
        return false;
    }

    private static function require_planned( int $form_id, array $plan, array $stored ): void {
        $differ = array();
        foreach ( array_unique( array_merge( array_keys( $plan['predicted'] ), array_keys( $stored ) ) ) as $key ) {
            if ( ( $plan['predicted'][ $key ] ?? null ) !== ( $stored[ $key ] ?? null ) ) {
                $differ[] = $key . ' holds ' . ( array_key_exists( $key, $stored ) ? Forminator_Store::json( $stored[ $key ] ) : 'nothing' );
            }
        }
        if ( array() !== $differ ) {
            throw Forminator_Store::refusal( 'Avada saved the settings of form ' . $form_id . ', but not as planned: %s. Avada keeps a value this account may not set (a registration role it may not grant, for one).' . ( Post_Type_Tool_Hint::may_reach( 'wp_avada_get_form' ) ? ' Read the form with wp_avada_get_form.' : '' ), array( implode( '; ', $differ ) ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }
}
