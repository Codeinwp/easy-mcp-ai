<?php
namespace Easy_MCP_AI\Tools\WooCommerce;

use Easy_MCP_AI\Ascii;
use Easy_MCP_AI\Builders\Builder_Presence;
use Easy_MCP_AI\Cli_Router\Meta_Command;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Meta\Meta_Exposure;
use Easy_MCP_AI\Meta\Unregistered_Meta;
use Easy_MCP_AI\Rest_Routes\Dedicated_Tools;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Product_Meta {

    private static $meta_arguments = array(
        '_visibility'            => array( 'catalog_visibility' ),
        '_price'                 => array( 'regular_price' ),
        '_sale_price_dates_from' => array( 'date_on_sale_from' ),
        '_sale_price_dates_to'   => array( 'date_on_sale_to' ),
        '_stock'                 => array( 'stock_quantity' ),
        '_length'                => array( 'dimensions' ),
        '_width'                 => array( 'dimensions' ),
        '_height'                => array( 'dimensions' ),
        '_crosssell_ids'         => array( 'cross_sell_ids' ),
        '_product_attributes'    => array( 'attributes' ),
        '_variation_description' => array( 'description' ),
        '_thumbnail_id'          => array( 'images', 'image' ),
        '_image_id'              => array( 'images', 'image' ),
        '_product_image_gallery' => array( 'images', 'gallery_image_ids' ),
        '_gallery_image_ids'     => array( 'images', 'gallery_image_ids' ),
        '_category_ids'          => array( 'categories' ),
        '_tag_ids'               => array( 'tags' ),
    );

    protected static function meta_data_schema( bool $stored ): array {
        $entry = array(
            'key'   => array(
                'type'        => 'string',
                'description' => 'The field\'s name (its meta key).',
            ),
            'value' => array(
                'description' => 'Text, a number, a list or an object, stored whole.' . ( $stored ? ' null deletes the field.' : '' ),
            ),
        );
        if ( $stored ) {
            $entry['id'] = array(
                'type'        => 'integer',
                'description' => 'The stored row\'s id, needed only when the key has several values.',
            );
        }
        return array(
            'type'        => 'array',
            'description' => 'Custom fields other plugins or the theme keep on the item. Fields not sent stay as they are. Refused before anything is saved: a field WooCommerce, an SEO plugin, ACF or a page builder has its own argument or tool for, true or false (send the text the plugin stores, such as "yes" or "1")' . ( $stored ? ', and text over a stored list or object or the reverse.' : '.' ),
            'items'       => array(
                'type'       => 'object',
                'properties' => $entry,
                'required'   => array( 'key', 'value' ),
            ),
        );
    }

    protected function precheck_meta_data( array $arguments, string $id_key, string $type ): void {
        if ( ! class_exists( 'WooCommerce' ) || ! isset( $arguments['meta_data'] ) ) {
            return;
        }
        $id = 0;
        if ( '' !== $id_key ) {
            try {
                $id = $this->parse_required_id( $arguments[ $id_key ] ?? null, $id_key );
            } catch ( \InvalidArgumentException $e ) {
                return;
            }
        }
        $this->checked_meta_data( $arguments['meta_data'], $id, $type );
    }

    protected function checked_meta_data( $value, int $id, string $type ): array {
        $sent = $this->parse_json_param( $value, 'meta_data' );
        if ( array() === $sent && $id > 0 ) {
            throw new \InvalidArgumentException( 'Nothing was changed: meta_data is empty, which clears no field. Leave it out, or send { key, value: null } for each field to delete.' );
        }
        $entries = array();
        $reasons = array();
        $stored  = $this->stored_meta( $id );
        $own     = self::own_meta_keys( $type );
        foreach ( $sent as $entry ) {
            if ( ! is_array( $entry ) || ! isset( $entry['key'] ) || ! ( is_string( $entry['key'] ) || is_int( $entry['key'] ) ) ) {
                throw new \InvalidArgumentException( 'Nothing was changed: meta_data must be a list of { key, value } objects, one for each field.' );
            }
            $key    = (string) $entry['key'];
            $row_id = $id > 0 && isset( $entry['id'] ) ? $this->parse_required_id( $entry['id'], 'meta_data id' ) : 0;
            $reason = $this->meta_key_refusal( $key, $id, $type, $own ) ?? self::meta_value_refusal( $key, $entry, $id );
            if ( null === $reason && null !== $stored ) {
                $reason = self::stored_meta_refusal( $key, $entry['value'], $row_id, $stored );
            }
            if ( null !== $reason ) {
                $reasons[] = $reason;
                continue;
            }
            $entries[] = array(
                'key'   => $key,
                'value' => is_int( $entry['value'] ) || is_float( $entry['value'] ) ? (string) wp_json_encode( $entry['value'] ) : $entry['value'],
            ) + ( $row_id > 0 ? array( 'id' => $row_id ) : array() );
        }
        if ( array() !== $reasons ) {
            throw new Detailed_Tool_Error( 'Nothing was changed: meta_data cannot be saved as sent. The details say why.', implode( ' ', $reasons ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $item = array(
            'id'        => $id,
            'meta_data' => $entries,
        );
        WC_Meta_Data::refuse_in_object( $item, '', true );
        $this->refuse_builder_owned_product_writes( array( $item ) );
        return $entries;
    }

    private function meta_key_refusal( string $key, int $id, string $type, array $own ): ?string {
        if ( '' === $key ) {
            return Unregistered_Meta::MSG_EMPTY;
        }
        if ( Meta_Command::unsafe_key( $key ) || false !== strpos( $key, '\\' ) ) {
            return sprintf( Unregistered_Meta::MSG_BYTES, $key );
        }
        $lower        = Ascii::lower( $key );
        $is_attribute = 'product_variation' === $type && 0 === strpos( $lower, 'attribute_' );
        if ( $is_attribute || in_array( $lower, $own, true ) ) {
            $names    = $is_attribute ? array( 'attributes' ) : ( self::$meta_arguments[ $lower ] ?? array( substr( $lower, 1 ) ) );
            $argument = array_values( array_intersect( $names, array_keys( $this->get_input_schema()['properties'] ) ) )[0] ?? '';
            return sprintf( '"%1$s" is WooCommerce\'s own field: %2$s.', $key, '' === $argument ? 'this tool does not write it' : 'send ' . $argument . ' instead' );
        }
        if ( Unregistered_Meta::is_core_key( $lower ) ) {
            return sprintf( '"%s" is WordPress\'s own bookkeeping, which this tool does not write.', $key );
        }
        if ( 0 === strpos( $lower, 'wp_' ) ) {
            return sprintf( '"%s" starts with wp_: WooCommerce never reads such a field back, so each save would add another copy of it.', $key );
        }
        $provider = Meta_Exposure::provider_for_key( $lower );
        $tool     = Dedicated_Tools::INTEGRATION_META_KEYS[ $lower ] ?? ( null === $provider ? '' : $provider->write_tool_for( $lower ) );
        if ( null !== $provider || '' !== $tool ) {
            return sprintf( '"%1$s" belongs to %2$s%3$s.', $key, null === $provider ? 'an SEO plugin' : $provider->get_label(), '' !== $tool && Post_Type_Tool_Hint::may_reach( $tool ) ? ': write it with ' . $tool : ', and this tool does not write it' );
        }
        if ( in_array( $lower, array_merge( ...array_values( Builder_Presence::LAYOUT_KEYS ) ), true ) ) {
            return sprintf( '"%1$s" holds a page builder\'s layout, which this tool does not write%2$s.', $key, Post_Type_Tool_Hint::may_reach( 'wp_update_page_layout' ) ? ': edit an item built with it with wp_update_page_layout' : '' );
        }
        if ( Unregistered_Meta::is_acf_field( $key, $id ) ) {
            return Post_Type_Tool_Hint::may_use( 'wp_acf_update_fields' ) ? sprintf( Unregistered_Meta::MSG_ACF, $key ) : sprintf( '"%s" is saved by another plugin with rules of its own, so this tool does not write it.', $key );
        }
        return null;
    }

    private static function meta_value_refusal( string $key, array $entry, int $id ): ?string {
        if ( ! array_key_exists( 'value', $entry ) ) {
            return sprintf( '"%s" was sent without a value, which WooCommerce reads as a deletion. Send its value%s.', $key, $id > 0 ? ', or null to delete the field' : '' );
        }
        if ( is_bool( $entry['value'] ) ) {
            return sprintf( '"%1$s" was sent %2$s, which WordPress stores as %3$s. Send the text the plugin stores, such as "yes" or "1".', $key, $entry['value'] ? 'true' : 'false', $entry['value'] ? '"1"' : 'empty text' );
        }
        if ( false === wp_json_encode( $entry['value'] ) ) {
            return sprintf( '"%s" was sent a number too large to store. Send it as text.', $key );
        }
        return null === $entry['value'] && 0 === $id ? sprintf( '"%s" was sent null, and a new item has no field to delete.', $key ) : null;
    }

    private static function stored_meta_refusal( string $key, $value, int $row_id, array $stored ): ?string {
        $rows = $stored[ $key ] ?? array();
        if ( $row_id > 0 && ! array_key_exists( $row_id, $rows ) ) {
            return sprintf( 'Row %1$d is not a value of "%2$s" on this item.', $row_id, $key );
        }
        if ( 0 === $row_id && count( $rows ) > 1 ) {
            return sprintf( '"%1$s" has %2$d values on this item: name the one to change by its id (%3$s).', $key, count( $rows ), implode( ', ', array_keys( $rows ) ) );
        }
        if ( array() === $rows ) {
            return null === $value ? sprintf( '"%s" is not stored on this item, so there is nothing to delete.', $key ) : null;
        }
        $held = $row_id > 0 ? $rows[ $row_id ] : reset( $rows );
        if ( null === $value || '' === $held ) {
            return null;
        }
        if ( Unregistered_Meta::holds_object( $held ) ) {
            return sprintf( Unregistered_Meta::MSG_STORED_OBJECT, $key );
        }
        if ( is_array( $value ) === is_array( $held ) ) {
            return null;
        }
        return is_array( $held )
            ? sprintf( Unregistered_Meta::MSG_STORED, $key, Unregistered_Meta::describe( $held ) ) . Unregistered_Meta::MSG_SEND_ARRAY
            : sprintf( Unregistered_Meta::MSG_STORED_TEXT, $key, Unregistered_Meta::describe( $held ) );
    }

    private function stored_meta( int $id ): ?array {
        $product = $id > 0 && current_user_can( 'edit_post', $id ) ? wc_get_product( $id ) : null;
        if ( ! is_object( $product ) ) {
            return null;
        }
        $stored = array();
        foreach ( $product->get_meta_data() as $meta ) {
            $row = $meta->get_data();
            $stored[ (string) $row['key'] ][ (int) $row['id'] ] = $row['value'];
        }
        return $stored;
    }

    private static function own_meta_keys( string $type ): array {
        $variation = 'product_variation' === $type;
        $keys      = \WC_Data_Store::load( $variation ? 'product-variation' : 'product' )->get_internal_meta_keys();
        $items     = $variation ? array( new \WC_Product_Variation() ) : array( new \WC_Product_Grouped(), new \WC_Product_External() );
        foreach ( $items as $item ) {
            foreach ( $item->get_data_keys() as $property ) {
                $keys[] = '_' . $property;
            }
        }
        return array_values( array_unique( $keys ) );
    }

    protected function with_saved_meta( array $reply, array $params, array $data, string $route ): array {
        if ( empty( $params['meta_data'] ) ) {
            return $reply;
        }
        $rows  = self::reply_meta( $data );
        $again = array();
        foreach ( $params['meta_data'] as $entry ) {
            $row = self::meta_row( $entry, $rows );
            if ( is_array( $entry['value'] ) && null !== $row && ! self::same_meta( $entry['value'], $row['value'] ) && self::same_meta( wp_unslash( $entry['value'] ), $row['value'] ) ) {
                $again[] = array( 'id' => $row['id'] ) + $entry;
            }
        }
        if ( array() !== $again ) {
            foreach ( array( 'PUT' => array( 'meta_data' => $again ), 'GET' => array() ) as $method => $request ) {
                try {
                    $rows = self::reply_meta( $this->rest_request( $method, $route, $request ) );
                    break;
                } catch ( \Throwable $e ) {
                    unset( $e );
                }
            }
        }
        $saved   = array();
        $deleted = array();
        $differ  = array();
        foreach ( $params['meta_data'] as $entry ) {
            $row = self::meta_row( $entry, $rows );
            if ( null === $entry['value'] && null === $row ) {
                $deleted[] = $entry['key'];
                continue;
            }
            if ( null !== $row ) {
                $saved[] = $row;
            }
            if ( null === $row || ! self::same_meta( $entry['value'], $row['value'] ) ) {
                $differ[] = $entry['key'];
            }
        }
        return $reply + array_filter(
            array(
                'meta_data'               => $saved,
                'meta_deleted'            => $deleted,
                'meta_stored_differently' => $differ,
            )
        );
    }

    private static function reply_meta( array $data ): array {
        return (array) json_decode( (string) wp_json_encode( $data['meta_data'] ?? array() ), true );
    }

    private static function meta_row( array $entry, array $rows ): ?array {
        foreach ( $rows as $row ) {
            if ( $row['key'] === $entry['key'] && ( ! isset( $entry['id'] ) || (int) $row['id'] === $entry['id'] ) ) {
                return $row;
            }
        }
        return null;
    }

    private static function same_meta( $a, $b ): bool {
        return wp_json_encode( $a ) === wp_json_encode( $b );
    }
}
