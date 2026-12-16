<?php

namespace Easy_MCP_AI\Tools\Menus;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Menu_Item_Update {

    protected function update_menu_item( int $id, array $item, array $params ) {
        $lent    = Menu_Item_Stored_Fields::lend( $item, $params );
        $order   = Menu_Item_Stored_Fields::stored_order( $id );
        $request = self::build_rest_request( 'POST', '/wp/v2/menu-items/' . $id, $params + $lent, array( 'id' ) );
        $writes  = new Menu_Item_Meta_Writes();
        $data    = Menu_Write_Stop::existing(
            function () use ( $writes, $request, $lent ) {
                return $writes->during(
                    function () use ( $request, $lent ) {
                        return Menu_Item_Stored_Fields::around(
                            function () use ( $request ) {
                                return $this->dispatch_rest_request( $request );
                            },
                            $request,
                            array_keys( $lent )
                        );
                    }
                );
            },
            $this->get_name(),
            $id,
            'saving'
        );
        $mismatch = Menu_Item_Stored_Fields::save_mismatch( $id, $params + array( 'menu_order' => $order ), $writes );
        if ( null !== $mismatch ) {
            throw new \RuntimeException( sprintf( 'WordPress answered the save of menu item %1$d, but %2$s.', $id, $mismatch ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $data;
    }
}
