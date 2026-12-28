<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Customizer_Registration_Shim extends Compat_Shim {

    const TOOLS = array( 'wp_get_theme_mods', 'wp_update_theme_mod', 'wp_delete_theme_mod', 'wp_update_custom_css', 'wp_cli_run' );

    private $hooked = null;

    abstract protected function callbacks(): array;

    abstract protected function restore(): void;

    public function applies_to( $tool ): bool {
        return is_object( $tool ) && method_exists( $tool, 'get_name' ) && in_array( $tool->get_name(), self::TOOLS, true );
    }

    public function enter( array $arguments = array(), $tool = null ): ?\stdClass {
        if ( null !== $this->hooked ) {
            return null;
        }
        $this->hooked = $this->callbacks();
        foreach ( $this->hooked as $priority => $callback ) {
            add_action( 'customize_register', $callback, $priority );
        }
        return new \stdClass();
    }

    public function leave( $state = null ): void {
        if ( null === $this->hooked || ! $state instanceof \stdClass ) {
            return;
        }
        foreach ( $this->hooked as $priority => $callback ) {
            remove_action( 'customize_register', $callback, $priority );
        }
        $this->hooked = null;
        $this->restore();
    }
}
