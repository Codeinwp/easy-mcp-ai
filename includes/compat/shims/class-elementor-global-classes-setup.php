<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Registry;
use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\Tools\Dynamic_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Global_Classes_Setup extends Compat_Shim {

    const UPDATER = 'Elementor\\Modules\\GlobalClasses\\Database\\Global_Classes_Database_Updater';

    const CAPABILITY = 'elementor_global_classes_update_class';

    const ROLE = 'administrator';

    const CAPABILITY_STEP = 1;

    const FEATURE = 'e_atomic_elements';

    const ABILITIES = array( 'elementor/manage-classes', 'elementor/reorder-classes' );

    private $updater;

    public function __construct( string $updater = self::UPDATER ) {
        $this->updater = $updater;
    }

    public function id(): string {
        return 'elementor-global-classes-setup';
    }

    public function applies_to( $tool ): bool {
        return $tool instanceof Dynamic_Tool && in_array( $tool->get_ability(), self::ABILITIES, true );
    }

    public function is_needed(): bool {
        return current_user_can( 'manage_options' )
            && ! current_user_can( self::CAPABILITY )
            && self::v4_active()
            && $this->pending();
    }

    public function enter( array $arguments = array(), $tool = null ) {
        if ( ! $this->pending() ) {
            return null;
        }
        $user = wp_get_current_user();
        if ( Compat_Registry::is_permission_check() ) {
            if ( $this->installed_version() >= self::CAPABILITY_STEP || ! self::setup_would_grant( $user ) ) {
                return null;
            }
            $user->allcaps[ self::CAPABILITY ] = true;
            return (object) array( 'user' => $user );
        }
        try {
            $updater = $this->updater;
            ( new $updater() )->up();
        } catch ( \Throwable $e ) {
            error_log( sprintf( 'Easy MCP AI: Elementor\'s global-class setup failed: %s', $e->getMessage() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional debug logging
            return null;
        }
        if ( ! current_user_can( self::CAPABILITY ) && $user instanceof \WP_User ) {
            $user->get_role_caps();
        }
        return null;
    }

    public function leave( $state = null ): void {
        if ( isset( $state->user ) && $state->user instanceof \WP_User ) {
            unset( $state->user->allcaps[ self::CAPABILITY ] );
        }
    }

    private static function setup_would_grant( $user ): bool {
        if ( ! $user instanceof \WP_User || ! in_array( self::ROLE, (array) $user->roles, true ) ) {
            return false;
        }
        $granted = false;
        foreach ( (array) $user->roles as $name ) {
            $role = get_role( $name );
            $caps = $role && isset( $role->capabilities ) && is_array( $role->capabilities ) ? $role->capabilities : array();
            if ( self::ROLE === $name ) {
                $caps[ self::CAPABILITY ] = true;
            }
            if ( array_key_exists( self::CAPABILITY, $caps ) ) {
                $granted = (bool) $caps[ self::CAPABILITY ];
            }
        }
        $own = isset( $user->caps ) && is_array( $user->caps ) ? $user->caps : array();
        return array_key_exists( self::CAPABILITY, $own ) ? (bool) $own[ self::CAPABILITY ] : $granted;
    }

    private function pending(): bool {
        $updater = $this->updater;
        if ( ! class_exists( $updater ) || ! method_exists( $updater, 'up' ) || ! defined( $updater . '::OPTION_NAME' ) || ! defined( $updater . '::DB_VERSION' ) ) {
            return false;
        }
        $method = new \ReflectionMethod( $updater, 'up' );
        if ( ! $method->isPublic() || $method->isStatic() ) {
            return false;
        }
        return $this->installed_version() < (int) constant( $updater . '::DB_VERSION' );
    }

    private function installed_version(): int {
        return (int) get_option( constant( $this->updater . '::OPTION_NAME' ) );
    }

    private static function v4_active(): bool {
        if ( ! class_exists( 'Elementor\\Plugin', false ) || ! isset( \Elementor\Plugin::$instance->experiments ) ) {
            return false;
        }
        $experiments = \Elementor\Plugin::$instance->experiments;
        return is_object( $experiments ) && method_exists( $experiments, 'is_feature_active' ) && (bool) $experiments->is_feature_active( self::FEATURE );
    }
}
