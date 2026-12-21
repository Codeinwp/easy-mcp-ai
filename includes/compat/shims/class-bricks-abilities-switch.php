<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Bricks_Abilities;
use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\MCP\Server;
use Easy_MCP_AI\Tools\Dynamic_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Bricks_Abilities_Switch extends Compat_Shim {

    private $manager;

    private $may_use;

    public function __construct( string $manager = Bricks_Abilities::MANAGER_CLASS, ?callable $may_use = null ) {
        $this->manager = $manager;
        $this->may_use = $may_use ?? array( Server::class, 'current_call_may_use' );
    }

    public function id(): string {
        return 'bricks-abilities-switch';
    }

    public function applies_to( $tool ): bool {
        return $tool instanceof Dynamic_Tool && 0 === strpos( (string) $tool->get_ability(), Bricks_Abilities::PREFIX );
    }

    public function is_needed(): bool {
        return (int) get_current_user_id() > 0 && Bricks_Abilities::settled() && is_callable( array( $this->manager, 'reset_settings_cache' ) );
    }

    public function enter( array $arguments = array(), $tool = null ): \stdClass {
        $may_use  = $this->may_use;
        $settings = null;
        $answer   = static function () use ( $may_use, &$settings ): array {
            if ( null === $settings ) {
                $settings = Bricks_Abilities::call_settings( $may_use );
            }
            return $settings;
        };
        add_filter( 'pre_option_' . Bricks_Abilities::SETTINGS_OPTION, $answer, PHP_INT_MAX );
        call_user_func( array( $this->manager, 'reset_settings_cache' ) );
        return (object) array( 'answer' => $answer );
    }

    public function leave( $state = null ): void {
        if ( ! $state instanceof \stdClass || ! is_callable( $state->answer ?? null ) ) {
            return;
        }
        remove_filter( 'pre_option_' . Bricks_Abilities::SETTINGS_OPTION, $state->answer, PHP_INT_MAX );
        if ( is_callable( array( $this->manager, 'reset_settings_cache' ) ) ) {
            call_user_func( array( $this->manager, 'reset_settings_cache' ) );
        }
    }
}
