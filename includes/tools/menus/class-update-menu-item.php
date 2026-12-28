<?php
namespace Easy_MCP_AI\Tools\Menus;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\CPT\Status_Taxonomy;
use Easy_MCP_AI\Tools\Meta\Update_Post_Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Menu_Item extends Base_Tool {

    const UPDATE_FIELDS = array(
        'title'       => array( 'title', 'markup' ),
        'url'         => array( 'url', 'url' ),
        'position'    => array( 'menu_order', 'int' ),
        'parent'      => array( 'parent', 'int' ),
        'menu_id'     => array( 'menus', 'int' ),
        'target'      => array( 'target', 'target' ),
        'classes'     => array( 'classes', 'classes' ),
        'description' => array( 'description', 'text' ),
        'attr_title'  => array( 'attr_title', 'text' ),
        'object_type' => array( 'type', 'text' ),
        'object'      => array( 'object', 'text' ),
        'object_id'   => array( 'object_id', 'int' ),
    );

    const RESULT_DEFAULTS = array(
        'url'         => '',
        'status'      => '',
        'parent'      => 0,
        'menu_order'  => 0,
        'target'      => '',
        'classes'     => array(),
        'description' => '',
        'type'        => '',
        'object'      => '',
        'object_id'   => 0,
        'menus'       => null,
        'attr_title'  => '',
    );

    public function get_name() {
        return 'wp_update_menu_item';
    }

    public function get_description() {
        return 'Updates a menu item; only the fields you send change. Required: `item_id`, the menu item\'s own ID from `wp_list_menu_items` (not the linked post or term ID). `position` sets only this item\'s menu_order and moves no other item, so it can share a place with one; to move items, use `wp_reorder_menu_items`. `meta` sets the fields a theme or plugin stores on the item, such as its mega-menu settings; sent alone, only they are written. To re-link the item, send `object_type`, `object` and `object_id` together. Returns the saved item { id, title, url, status, parent, menu_order, target, classes, description, type, object, object_id, menus, attr_title }, `meta` with the saved keys when you sent it, and `changed`: false when nothing differed (an item whose own fields you sent is still saved again, so its modified date moves). A same-tab `target` reads back as "", not "_self".';
    }

    public function get_category() {
        return 'menus';
    }

    public function get_required_capability() {
        return 'edit_theme_options';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'item_id'  => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the menu item to update.',
                ),
                'title'    => array(
                    'type'        => 'string',
                    'description' => 'New title for the menu item.',
                ),
                'url'      => array(
                    'type'        => 'string',
                    'description' => 'New URL of a custom link. Other item types link to their object\'s own URL, so a URL sent for one is not shown.',
                ),
                'position' => array(
                    'type'        => 'integer',
                    'description' => 'New position (menu order) for this item only; siblings are ordered by menu order ascending. No other item moves, so it can share the position with the item already there; to move an item among the others, use wp_reorder_menu_items.',
                ),
                'parent'   => array(
                    'type'        => 'integer',
                    'description' => 'New parent menu item ID; 0 for the top level.',
                ),
                'menu_id'  => array(
                    'type'        => 'integer',
                    'description' => 'Move the item to a different menu.',
                ),
                'target'   => array(
                    'type'        => 'string',
                    'description' => 'Link target: "_blank" to open in a new tab, or "_self" for the same tab.',
                    'enum'        => array( '_blank', '_self' ),
                ),
                'classes'  => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'CSS class names to apply to the menu item (array of strings).',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'Description text for the menu item (shown by some themes).',
                ),
                'attr_title'  => array(
                    'type'        => 'string',
                    'description' => 'New title attribute of the link (the tooltip some browsers show on hover). "" clears it.',
                ),
                'object_type' => array(
                    'type'        => 'string',
                    'description' => 'When re-linking the item, the family of object it represents: post_type, taxonomy, post_type_archive, or custom. Set together with `object` and `object_id`.',
                ),
                'object'   => array(
                    'type'        => 'string',
                    'description' => 'When re-linking, the specific object type (e.g. page, post, category). Set together with `object_type` and `object_id`.',
                ),
                'object_id' => array(
                    'type'        => 'integer',
                    'description' => 'When re-linking, the database ID of the object this item points to, usually with `object_type` and `object` (the stored ones apply where they are not sent). For a post_type item it must be a post of that post type, for a taxonomy item a term of that taxonomy. A custom link or a post type archive never reads it, so a new one is refused there.',
                ),
                'meta'      => array(
                    'type'        => 'object',
                    'description' => 'Fields a theme or plugin stores on the item, meta key to value, e.g. {"_menu_item_block": "12"}. An array or object replaces the whole stored value; one nothing registers, or such a key starting with _, needs manage_options. WordPress\'s own keys (_menu_item_url) are set by the other arguments. A key this tool refuses changes nothing; one another plugin stops is in `ignored_keys`, the rest saved.',
                ),
            ),
            'required'   => array( 'item_id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'item_id' ) );
        $this->validate_title_length( isset( $arguments['title'] ) ? $arguments['title'] : null );

        $item_id = $this->parse_required_id( $arguments['item_id'], 'item_id' );

        $before = $this->read_item( $item_id );

        self::refuse_unlinked_object_id( $arguments, $before, $item_id );

        $meta  = isset( $arguments['meta'] ) ? $this->parse_json_param( $arguments['meta'], 'meta' ) : array();
        $sent  = array_filter(
            array_intersect_key( $arguments, self::UPDATE_FIELDS ),
            static function ( $value ): bool {
                return null !== $value;
            }
        );
        $saves = ! isset( $arguments['meta'] ) || array() !== $sent;
        if ( array() !== $meta ) {
            ( new Update_Post_Meta() )->refuse_unsaved_menu_item_meta( $item_id, $meta );
        }
        $result = self::item_result( $saves ? $this->save_fields( $item_id, $arguments, $before ) : $before, $before );
        return array() === $meta ? $result : self::with_meta( $result, $item_id, $meta, $saves );
    }

    private static function with_meta( array $result, int $item_id, array $meta, bool $saved ): array {
        $before = get_post_meta( $item_id );
        try {
            $written = ( new Update_Post_Meta() )->execute(
                array(
                    'post_id'   => $item_id,
                    'post_type' => 'menu-items',
                    'meta'      => $meta,
                )
            );
        } catch ( \InvalidArgumentException | \RuntimeException $e ) {
            if ( ! $saved ) {
                throw $e;
            }
            throw Detailed_Runtime_Error::fitted( sprintf( 'The fields of menu item %1$d were saved, but saving its meta failed: %2$s', $item_id, Detailed_Runtime_Error::whole_text( $e ) ), $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $result['meta']    = $written['updated_meta'];
        $result['changed'] = $result['changed'] || get_post_meta( $item_id ) !== $before;
        return array_intersect_key( $written, array_flip( array( 'ignored_keys', 'notice' ) ) ) + $result;
    }

    private function save_fields( int $item_id, array $arguments, array $before ): array {
        $request = new \WP_REST_Request( 'POST', '/wp/v2/menu-items/' . $item_id );
        foreach ( self::UPDATE_FIELDS as $argument => list( $param, $kind ) ) {
            if ( isset( $arguments[ $argument ] ) ) {
                $request->set_param( $param, 'markup' === $kind ? self::markup_arg( $arguments, $argument ) : self::param_value( $kind, $arguments[ $argument ], $argument ) );
            }
        }

        $lent = Menu_Item_Stored_Fields::lend( $before, $request->get_params() );
        foreach ( $lent as $param => $value ) {
            $request->set_param( $param, $value );
        }
        $sent     = $request->get_params();
        $order    = Menu_Item_Stored_Fields::stored_order( $item_id );
        $writes   = new Menu_Item_Meta_Writes();
        $response = Menu_Write_Stop::existing(
            static function () use ( $writes, $request, $lent ) {
                return $writes->during(
                    static function () use ( $request, $lent ) {
                        return Menu_Item_Stored_Fields::around(
                            static function () use ( $request ) {
                                return rest_do_request( $request );
                            },
                            $request,
                            array_keys( $lent )
                        );
                    }
                );
            },
            $this->get_name(),
            $item_id,
            'saving'
        );

        if ( $response->is_error() ) {
            self::throw_rest_error( $response );
        }
        $mismatch = Menu_Item_Stored_Fields::save_mismatch( $item_id, $sent + array( 'menu_order' => $order ), $writes );
        if ( null !== $mismatch ) {
            throw new \RuntimeException( sprintf( 'WordPress answered the update of menu item %1$d, but %2$s. Any other field sent may have been saved; read the item again before retrying.', $item_id, $mismatch ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $data = $response->get_data();
        return is_array( $data ) ? $data : array();
    }

    private static function item_result( array $data, array $before ): array {
        $result = array(
            'id'    => $data['id'],
            'title' => $data['title']['raw'] ?? wp_strip_all_tags( $data['title']['rendered'] ?? '' ),
        );
        foreach ( self::RESULT_DEFAULTS as $field => $default ) {
            $result[ $field ] = $data[ $field ] ?? $default;
        }
        if ( isset( $data['status'] ) ) {
            $result['status'] = Status_Taxonomy::status_of( $data );
        }
        $result['changed'] = self::comparable( $before ) !== self::comparable( $data );
        return $result;
    }

    private static function refuse_unlinked_object_id( array $arguments, array $before, int $item_id ): void {
        if ( ! isset( $arguments['object_id'] ) ) {
            return;
        }
        $object_id     = self::param_value( 'int', $arguments['object_id'], 'object_id' );
        $stored_type   = (string) ( $before['type'] ?? '' );
        $stored_object = (string) ( $before['object'] ?? '' );
        $type          = isset( $arguments['object_type'] ) ? sanitize_text_field( $arguments['object_type'] ) : $stored_type;
        $object = isset( $arguments['object'] ) ? sanitize_key( sanitize_text_field( $arguments['object'] ) ) : $stored_object;
        if ( $type === $stored_type && $object === $stored_object && isset( $before['object_id'] ) && $object_id === (int) $before['object_id'] ) {
            return;
        }
        $shown = strlen( $object ) > 32 ? substr( $object, 0, 32 ) . '…' : $object;
        if ( ( 'post_type' === $type || 'taxonomy' === $type ) && $type !== $stored_type && ! isset( $arguments['object'] ) ) {
            throw new \InvalidArgumentException( sprintf( 'object_id %1$d: send object with object_type %2$s, naming the %3$s the item links to.', $object_id, $type, 'post_type' === $type ? 'post type' : 'taxonomy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'post_type' === $type ) {
            $post = $object_id > 0 ? get_post( $object_id ) : null;
            if ( ! $post ) {
                throw new \InvalidArgumentException( sprintf( 'object_id: post %d not found.', $object_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( '' !== $object && $object !== $post->post_type ) {
                throw new \InvalidArgumentException( sprintf( 'object_id: %1$d is a %2$s, not a %3$s.', $object_id, $post->post_type, $shown ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        } elseif ( 'taxonomy' === $type ) {
            $term = $object_id > 0 ? get_term( $object_id ) : null;
            if ( ! is_object( $term ) || is_wp_error( $term ) ) {
                throw new \InvalidArgumentException( sprintf( 'object_id: term %d not found.', $object_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( '' !== $object && $object !== $term->taxonomy ) {
                throw new \InvalidArgumentException( sprintf( 'object_id: %1$d is a term of %2$s, not of %3$s.', $object_id, $term->taxonomy, $shown ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        } elseif ( $object_id > 0 && ( ( 'custom' === $type && $object_id !== $item_id ) || 'post_type_archive' === $type ) ) {
            throw new \InvalidArgumentException( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                sprintf(
                    'object_id %1$d: WordPress never reads object_id for menu item %2$d, a %3$s. Leave object_id out, or re-link the item with object_type post_type or taxonomy and its object.',
                    $object_id,
                    $item_id,
                    'custom' === $type ? 'custom link' : 'post type archive'
                )
            );
        }
    }

    private static function param_value( string $kind, $value, string $name ) {
        switch ( $kind ) {
            case 'url':
                return esc_url_raw( $value );
            case 'int':
                return self::whole_number_arg( $value, $name, 'a whole number of 0 or more', 0 );
            case 'target':
                $target = sanitize_text_field( $value );
                return '_self' === $target ? '' : $target;
            case 'classes':
                return array_map( 'sanitize_html_class', is_array( $value ) ? $value : array( $value ) );
            default:
                return sanitize_text_field( $value );
        }
    }

    private function read_item( int $item_id ): array {
        $request = new \WP_REST_Request( 'GET', '/wp/v2/menu-items/' . $item_id );
        $request->set_param( 'context', 'edit' );
        $response = rest_do_request( $request );
        if ( $response->is_error() ) {
            self::throw_rest_error( $response );
        }
        $data = $response->get_data();
        return is_array( $data ) ? $data : array();
    }

    private static function throw_rest_error( \WP_REST_Response $response ): void {
        $wp_error = $response->as_error();
        if ( 'rest_no_route' === $wp_error->get_error_code() ) {
            throw new \RuntimeException(
                'Menu endpoints are not available. This requires WordPress 5.9 or later with navigation menu support.'
            );
        }
        throw new \RuntimeException( $wp_error->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function comparable( array $data ): array {
        $title = $data['title'] ?? '';
        if ( is_array( $title ) ) {
            $title = $title['raw'] ?? ( $title['rendered'] ?? '' );
        }
        $out = array( 'title' => (string) $title );
        foreach ( array( 'url', 'status', 'parent', 'menu_order', 'target', 'classes', 'description', 'attr_title', 'type', 'object', 'object_id', 'menus', 'xfn' ) as $key ) {
            $out[ $key ] = $data[ $key ] ?? null;
        }
        return $out;
    }
}
