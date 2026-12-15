<?php
namespace Easy_MCP_AI\Tools\GeneratePress;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Element extends Element_Write_Tool {

    public function get_name() {
        return 'wp_gp_update_element';
    }

    public function get_description() {
        return 'Changes one GP Premium Element (Appearance › Elements) as its screen does: core saves the title, status and a block element\'s content, and GP Premium\'s own save handler saves the rest, so its checks apply. Required: element_id. Send only what changes; a field left out keeps its value, and a condition list sent replaces the whole list. Hook fields: hook, custom_hook, priority and the switches for a hook element; hook, custom_hook and priority for a block element printed on a hook. Hooks and rules must be ones GP Premium offers on this site, and an object an existing item or term. PHP execution is never turned on; an element that runs PHP is changed only together with execute_php: false. A loop content template takes its display rules from the parent element its conditions_from names. Returns { element_id, updated, changed: [fields], element }; updated is false when nothing changed. Requires GeneratePress with GP Premium\'s Elements module, and the capability GP Premium\'s Elements screen asks (manage_options by default).';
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
            'properties' => array_merge(
                array(
                    'element_id' => array(
                        'type'        => 'integer',
                        'description' => 'The Element\'s ID.',
                    ),
                ),
                self::element_properties()
            ),
            'required'   => array( 'element_id' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->checked( $arguments );
    }

    public function execute( array $arguments ) {
        list( $before, $plan ) = $this->checked( $arguments );
        $after   = $this->apply( self::route( $before['id'] ), $before['id'], $before['type'], $plan );
        $changed = array();
        foreach ( $after as $field => $value ) {
            if ( $before[ $field ] !== $value ) {
                $changed[] = $field;
            }
        }
        return array(
            'element_id' => $before['id'],
            'updated'    => array() !== $changed,
            'changed'    => $changed,
            'element'    => $after,
        );
    }

    private function checked( array $arguments ): array {
        self::require_elements();
        $before = self::element( $this->element_target( $arguments ) );
        if ( ! in_array( $before['type'], GP_Elements::TYPES, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'Element %d has no type GP Premium knows ("%s"), so its screen would not save it either. Nothing was changed.', $before['id'], $before['type'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( array() === array_diff( array_keys( $arguments ), array( 'element_id' ) ) ) {
            throw new \InvalidArgumentException( 'Send at least one field to change. Nothing was changed.' );
        }
        return array( $before, $this->plan( $arguments, $before['type'], $before ) );
    }
}
