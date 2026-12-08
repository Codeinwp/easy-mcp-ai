<?php
namespace Easy_MCP_AI\Cli_Router\Adapters;

use Easy_MCP_AI\Cli_Router\Command_Handler;
use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\Cli_Router\Invocation;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Sidebar_Adapter extends Command_Handler {

    const FIELDS = array( 'name', 'id', 'description' );

    public function list_sidebars( Invocation $inv, Context $ctx ): void {
        $sidebars = array_values( self::sidebars( $ctx ) );

        $assoc = $inv->assoc;
        if ( ! empty( $assoc['format'] ) && 'ids' === $assoc['format'] ) {
            $ids = array();
            foreach ( $sidebars as $sidebar ) {
                $ids[] = isset( $sidebar['id'] ) ? $sidebar['id'] : null;
            }
            $sidebars = $ids;
        }
        $this->formatter( $ctx, $assoc, self::FIELDS )->display_items( $sidebars );
    }

    public function get( Invocation $inv, Context $ctx ): void {
        $sidebars = self::sidebars( $ctx );
        $id       = (string) $inv->args[0];
        if ( ! array_key_exists( $id, $sidebars ) ) {
            $ctx->out->error( "Sidebar '{$id}' does not exist." );
        }
        $this->formatter( $ctx, $inv->assoc, self::FIELDS )->display_item( $sidebars[ $id ] );
    }

    public function exists( Invocation $inv, Context $ctx ): void {
        $ctx->out->halt( array_key_exists( (string) $inv->args[0], self::sidebars( $ctx ) ) ? 0 : 1 );
    }

    private static function sidebars( Context $ctx ): array {
        $result = $ctx->delegate( 'wp_list_sidebars', array( 'include_markup' => true ) );
        if ( ! $result['ok'] ) {
            $ctx->out->error( (string) $result['error'] );
        }
        $sidebars = array();
        foreach ( Widget_Adapter::registered_sidebars() as $id => $registered ) {
            if ( Widget_Adapter::INACTIVE !== (string) $id ) {
                $sidebars[ (string) $id ] = $registered;
            }
        }
        $sidebars[ Widget_Adapter::INACTIVE ] = self::inactive_row();
        return $sidebars;
    }

    public static function inactive_row(): array {
        return array(
            // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- core's own string, looked up as WP-CLI looks it up.
            'name'           => function_exists( '__' ) ? \__( 'Inactive Widgets' ) : 'Inactive Widgets',
            'id'             => Widget_Adapter::INACTIVE,
            // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- core's own string, looked up as WP-CLI looks it up.
            'description'    => function_exists( '__' ) ? \__( 'Drag widgets here to remove them from the sidebar but keep their settings.' ) : 'Drag widgets here to remove them from the sidebar but keep their settings.',
            'class'          => 'inactive-sidebar',
            'before_widget'  => '',
            'after_widget'   => '',
            'before_title'   => '',
            'after_title'    => '',
            'before_sidebar' => '',
            'after_sidebar'  => '',
            'show_in_rest'   => false,
        );
    }
}
