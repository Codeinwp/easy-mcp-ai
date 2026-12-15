<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Astra_Starter_Settings extends Compat_Shim {

    const TOOLS = array( 'wp_update_custom_css', 'wp_update_theme_mod' );

    const HOOK = 'customize_save_after';

    const STARTER_CLASS = 'Astra_Starter_Content';

    const CALLBACK = 'save_astra_settings';

    public function id() {
        return 'astra-starter-settings';
    }

    public function applies_to( $tool ) {
        return is_object( $tool ) && method_exists( $tool, 'get_name' ) && in_array( $tool->get_name(), self::TOOLS, true );
    }

    public function is_needed() {
        return array() !== self::hooked();
    }

    public function enter( array $arguments = array(), $tool = null ) {
        $hooked = self::hooked();
        foreach ( $hooked as $entry ) {
            remove_action( self::HOOK, $entry['callback'], $entry['priority'] );
        }
        $state         = new \stdClass();
        $state->hooked = $hooked;
        return $state;
    }

    public function leave( $state = null ): void {
        if ( ! $state instanceof \stdClass || empty( $state->hooked ) ) {
            return;
        }
        foreach ( $state->hooked as $entry ) {
            add_action( self::HOOK, $entry['callback'], $entry['priority'], $entry['accepted_args'] );
        }
    }

    private static function hooked(): array {
        $hook = $GLOBALS['wp_filter'][ self::HOOK ] ?? null;
        if ( ! is_object( $hook ) || ! isset( $hook->callbacks ) || ! is_array( $hook->callbacks ) ) {
            return array();
        }
        $found = array();
        foreach ( $hook->callbacks as $priority => $callbacks ) {
            foreach ( (array) $callbacks as $entry ) {
                $function = $entry['function'] ?? null;
                if ( is_array( $function ) && isset( $function[0], $function[1] ) && is_a( $function[0], self::STARTER_CLASS ) && self::CALLBACK === $function[1] ) {
                    $found[] = array(
                        'callback'      => $function,
                        'priority'      => (int) $priority,
                        'accepted_args' => (int) ( $entry['accepted_args'] ?? 1 ),
                    );
                }
            }
        }
        return $found;
    }
}
