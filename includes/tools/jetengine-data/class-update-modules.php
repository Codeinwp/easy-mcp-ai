<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Modules extends Base_Tool {

    use JetEngine_Data_Tool;

    public function get_name() {
        return 'wp_jetengine_update_modules';
    }

    public function get_description() {
        return 'Switches JetEngine modules on or off by id'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_list_modules' ) ? ' (as wp_jetengine_list_modules gives them)' : '' )
            . ', through JetEngine\'s own module switches. A module switched off keeps what it stored (a Custom Content Type\'s items, an admin page\'s values) but stops showing it. The change takes effect from the next request. Returns { updated, activated, deactivated, active, notice }; updated is false when every module was already as asked. Requires JetEngine and manage_options.';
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
                'activate'   => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Module ids to switch on.',
                ),
                'deactivate' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Module ids to switch off.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        return $this->while_locked( fn() => $this->switch_modules( $arguments ) );
    }

    private function switch_modules( array $arguments ): array {
        foreach ( array( 'alloptions', 'notoptions', 'jet_engine_modules' ) as $cached ) {
            \wp_cache_delete( $cached, 'options' );
        }
        $known      = array_column( List_Modules::modules(), 'active', 'id' );
        $activate   = self::ids( $arguments, 'activate', $known );
        $deactivate = self::ids( $arguments, 'deactivate', $known );
        if ( array() === $activate && array() === $deactivate ) {
            throw Detailed_Runtime_Error::for_validation( 'Send module ids in activate or deactivate. Nothing was changed.' );
        }
        $both = array_intersect( $activate, $deactivate );
        if ( array() !== $both ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s is both in activate and in deactivate. Nothing was changed.', implode( ', ', $both ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $on  = array_values( array_filter( $activate, static fn( string $id ): bool => ! $known[ $id ] ) );
        $off = array_values( array_filter( $deactivate, static fn( string $id ): bool => $known[ $id ] ) );
        if ( array() === $on && array() === $off ) {
            return array(
                'updated'     => false,
                'activated'   => array(),
                'deactivated' => array(),
                'active'      => self::active(),
                'notice'      => 'Every module was already as asked. Nothing was changed.',
            );
        }
        $manager = self::jet_engine()->modules;
        $this->keep_lock();
        foreach ( $on as $id ) {
            $manager->activate_module( $id );
        }
        foreach ( $off as $id ) {
            $manager->deactivate_module( $id );
        }
        \wp_cache_delete( 'jet_engine_modules', 'options' );
        $active  = self::active();
        $missing = array_merge( array_diff( $on, $active ), array_intersect( $off, $active ) );
        if ( array() !== $missing ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine did not store the switch of %s; its stored module list reads as before for them. Open JetEngine\'s Modules screen and save the list there once.', implode( ', ', $missing ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'updated'     => true,
            'activated'   => $on,
            'deactivated' => $off,
            'active'      => $active,
            'notice'      => 'JetEngine loads the modules as switched from the next request.',
        );
    }

    private static function ids( array $arguments, string $name, array $known ): array {
        $ids = $arguments[ $name ] ?? array();
        if ( ! is_array( $ids ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be a list of module ids. Nothing was changed.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( $ids as $id ) {
            if ( ! is_string( $id ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%1$s must be a list of module ids, and it holds a %2$s. Nothing was changed.', $name, gettype( $id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( ! isset( $known[ $id ] ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( 'JetEngine has no module "%1$s". Its modules are %2$s. Nothing was changed.', $id, implode( ', ', array_keys( $known ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        return array_values( array_unique( $ids ) );
    }

    private static function active(): array {
        return array_values( array_map( 'strval', self::jet_engine()->modules->get_active_modules() ) );
    }
}
