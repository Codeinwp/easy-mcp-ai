<?php

namespace Easy_MCP_AI\Tools\Fluentform;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Form_Settings extends Base_Tool {

    use Fluentform_Tool;

    public function get_name() {
        return 'wp_fluentform_get_form_settings';
    }

    public function get_description() {
        return 'Reads a Fluent Forms form\'s title, status (published or unpublished) and its settings as Fluent Forms stores them: the confirmation shown after a submission (confirmation: redirectTo, messageToShow, customPage, customUrl, samePageFormBehavior), the restrictions (entry limits, scheduling, login, empty submissions) and the layout. Required: `form_id`. Returns { form_id, title, status, settings }.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_fluentform_update_form_settings' ) ? ' wp_fluentform_update_form_settings changes the title, the status and the confirmation.' : '' ) . ' Requires Fluent Forms\' permission to manage the form.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'form_id' => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
            ),
            'required'   => array( 'form_id' ),
        );
    }

    public function execute( array $arguments ) {
        $form = Fluentform_Store::require_form( $this->form_id_argument( $arguments ) );
        return array(
            'form_id'  => $form['id'],
            'title'    => $form['title'],
            'status'   => $form['status'],
            'settings' => Fluentform_Store::settings_row( $form['id'] )['value'],
        );
    }
}
