<?php
namespace Easy_MCP_AI\Tools\CPT;

use Easy_MCP_AI\Multilingual\Translation_Write;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Blocks\Vendor_Block_Rules;
use Easy_MCP_AI\Tools\Content_Hash;
use Easy_MCP_AI\Tools\Hidden_Post_Types;
use Easy_MCP_AI\Tools\Mailster_Campaigns;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\Tools\Posts\Update_Post;
use Easy_MCP_AI\Tools\WooCommerce\Product_Author;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_CPT_Item extends Base_Tool {

    public function get_name() {
        return 'wp_update_cpt_item';
    }

    public function get_description() {
        return 'Updates an existing custom post type (CPT) item, also of a type hidden from the REST API that these tools open. Required: `rest_base` (the CPT\'s rest_base, or its post_type slug; a hidden type by its slug) + `item_id`. Only fields you provide are changed (PATCH semantics). Common: `title`, `content`, `status` (publish/draft/pending/private/future or a custom status registered on this site; "trash" is not accepted' . ( Post_Type_Tool_Hint::may_describe( 'wp_delete_cpt_item' ) ? ' — use `wp_delete_cpt_item`' : '' ) . '), `slug`, `excerpt`, `meta` (only keys registered with `show_in_rest=true` persist; dropped keys are reported back as `meta_ignored` with a `notice`; refused when the CPT does not support "custom-fields"). Also: `date` (site time, ISO 8601) or `date_gmt` (UTC) — never both, `author` (user ID), `parent` (hierarchical types only, 0 = top level), `menu_order`, `comment_status` / `ping_status` (open/closed), `password` (an empty string removes it), `featured_media` (attachment ID, 0 removes it), `template`, `tax_input` ({ taxonomy slug: [term IDs] }, replacing that taxonomy\'s terms) and `clear` (list of title/content/excerpt to set to an empty string, the same as sending them empty here). A field the CPT does not support (`title`, `content` and `excerpt` included) is refused, naming the missing support, and `rest_base` must name a post type these tools reach. Status transitions follow normal WordPress rules. Note: unlike `wp_update_post`/`wp_update_page`, passing an empty string for `title`, `content`, or `excerpt` here DOES blank the field rather than preserving the existing value. Menu items (`menu-items`) are refused: their route would refill or refuse fields not sent. Discover the CPT\'s `rest_base` via `wp_get_post_types`. Returns { id, title, status, link, ' . Content_Hash::WRITE_FIELDS . ' }, plus `meta_ignored` and `notice` when sent meta keys were dropped. WordPress enforces the CPT\'s own write capability (edit_posts, or a custom one such as WooCommerce\'s edit_products), so a caller may see a permission error although the tool is listed.' . Translation_Write::description();
    }

    public function get_category() {
        return 'cpt';
    }

    public function get_required_capability() {
        return 'read';
    }

    public function get_redacted_arguments() {
        return array( 'password' );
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
        $schema = array(
            'type'       => 'object',
            'properties' => array(
                'rest_base' => array(
                    'type'        => 'string',
                    'description' => 'The post type\'s REST base (e.g. "product", "books"); its post type slug (e.g. "book") is also accepted.',
                ),
                'item_id'   => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the item to update.',
                ),
                'title'     => array(
                    'type'        => 'string',
                    'description' => 'New title for the item. Refused when the post type does not support "title".',
                ),
                'content'   => array(
                    'type'        => 'string',
                    'description' => 'New content for the item. Refused when the post type does not support "editor".' . Vendor_Block_Rules::description( true ),
                ),
                'status'    => array(
                    'type'        => 'string',
                    'description' => 'New status for the item: any status the REST API accepts on this site (core: publish, draft, pending, private, future; plus custom statuses plugins registered).' . ( Post_Type_Tool_Hint::may_describe( 'wp_delete_cpt_item' ) ? ' To move an item to trash, use wp_delete_cpt_item instead.' : '' ),
                    'enum'        => Create_CPT_Item::status_enum(),
                ),
                'excerpt'   => array(
                    'type'        => 'string',
                    'description' => 'New excerpt for the item. HTML is accepted; markup WordPress would remove for your account is refused, naming it. Refused when the post type does not support "excerpt".',
                ),
                'slug'      => array(
                    'type'        => 'string',
                    'description' => 'URL-friendly slug for the item.',
                ),
                'meta'      => array(
                    'type'        => 'object',
                    'description' => 'Meta key-value pairs to set. Only keys registered with show_in_rest=true for this post type persist; dropped keys are reported back as meta_ignored. Refused when the post type does not support "custom-fields".',
                ),
                'date'      => array(
                    'type'        => 'string',
                    'description' => 'New publication date in the site\'s timezone, ISO 8601. Do not send together with date_gmt.',
                ),
                'date_gmt'  => array(
                    'type'        => 'string',
                    'description' => 'New publication date in UTC, ISO 8601. Do not send together with date: WordPress uses date and ignores date_gmt when both are present.',
                ),
                'author'    => array(
                    'type'        => 'integer',
                    'description' => 'Reassign the item to this user ID. Refused when the post type does not support "author", except a WooCommerce product, whose author is saved with the whole product; its reply then adds `author` and `author_changed` (false when it already had that author). Another user needs edit_others_products.',
                ),
                'parent'    => array(
                    'type'        => 'integer',
                    'description' => 'New parent item ID (0 = top level). Refused when the post type is not hierarchical.',
                ),
                'menu_order' => array(
                    'type'        => 'integer',
                    'description' => 'New order in menus and lists. Refused when the post type does not support "page-attributes".',
                ),
                'comment_status' => array(
                    'type'        => 'string',
                    'description' => 'Whether comments are open or closed. Refused when the post type does not support "comments".',
                    'enum'        => array( 'open', 'closed' ),
                ),
                'ping_status' => array(
                    'type'        => 'string',
                    'description' => 'Whether pingbacks/trackbacks are open or closed. Refused when the post type does not support "comments".',
                    'enum'        => array( 'open', 'closed' ),
                ),
                'password'  => array(
                    'type'        => 'string',
                    'description' => 'New password protecting the item\'s content and excerpt; an empty string removes the password.',
                ),
                'featured_media' => array(
                    'type'        => 'integer',
                    'description' => 'Attachment ID of the featured image; 0 removes it. Refused when the post type does not support "thumbnail".',
                ),
                'template'  => array(
                    'type'        => 'string',
                    'description' => 'Theme template file for the item; WordPress refuses one the theme does not offer for this post type. Empty string = default template.',
                ),
                'tax_input' => array(
                    'type'        => 'object',
                    'description' => 'Terms to set, as { taxonomy slug: [term IDs] }, e.g. {"genre": [12]}. Each listed taxonomy\'s terms are replaced by the list given; an empty list removes them all. Only taxonomies registered for this post type and shown in the REST API (or, for a hidden post type, its hidden taxonomies with an admin screen) are accepted; every term ID must exist in that taxonomy.',
                ),
                'clear'     => array(
                    'type'        => 'array',
                    'items'       => array(
                        'type' => 'string',
                        'enum' => array( 'title', 'content', 'excerpt' ),
                    ),
                    'description' => 'Fields to set to an empty string: any of title, content, excerpt (here the same as sending the field as an empty string; kept for the same contract as wp_update_post and wp_update_page). A field listed here must not also be sent with a value.',
                ),
                'resave'    => self::resave_property( 'meta, terms, the featured image, sticky, template or format' ),
                Content_Hash::EXPECTED => Content_Hash::expected_property(),
            ),
            'required'   => array( 'rest_base', 'item_id' ),
        );
        $schema['properties'] += Translation_Write::properties();
        return $schema;
    }

    public function precheck( array $arguments ): void {
        Hidden_Post_Types::run_for(
            $arguments['rest_base'] ?? null,
            function () use ( $arguments ): void {
                if ( isset( $arguments['rest_base'] ) && '' !== $arguments['rest_base'] ) {
                    $rest_base = $this->resolve_post_type_rest_base( $arguments['rest_base'], 'rest_base' );
                    self::refuse_menu_item( $rest_base, $arguments['item_id'] ?? null );
                    $this->refuse_switched_off_dedicated_tool( $rest_base );
                    $params = array();
                    if ( $this->apply_meta_argument( $arguments, $params ) ) {
                        self::refuse_meta_without_support( $rest_base );
                    }
                }
                $rest_base = $this->precheck_post_type_route( $arguments, 'rest_base', '', 'item_id', 'POST' );
                $this->refuse_switched_off_dedicated_tool( $rest_base );
                $this->precheck_featured_media( $arguments );
                if ( null !== $rest_base ) {
                    self::refuse_text_without_support( $arguments, $rest_base );
                }
                if ( null !== $rest_base && isset( $arguments['status'] ) ) {
                    $this->precheck_kept_status( $arguments, $rest_base );
                }
                if ( null !== $rest_base && isset( $arguments['author'] ) ) {
                    $this->precheck_product_author( $arguments, $rest_base );
                }
                if ( isset( $arguments['rest_base'], $arguments['item_id'] ) && Translation_Write::asked( $arguments ) ) {
                    $rest_base = $this->resolve_post_type_rest_base( $arguments['rest_base'], 'rest_base' );
                    Translation_Write::plan( $arguments, Create_CPT_Item::post_type_for_rest_base( $rest_base )[0], $this->parse_required_id( $arguments['item_id'], 'item_id' ) );
                }
            }
        );
    }

    private function precheck_featured_media( array $arguments ): void {
        if ( ! isset( $arguments['featured_media'], $arguments['rest_base'] ) || '' === $arguments['rest_base'] ) {
            return;
        }
        $id = Create_CPT_Item::parse_non_negative_int( $arguments['featured_media'], 'featured_media' );
        list( $post_type, $post_type_object ) = Create_CPT_Item::post_type_for_rest_base( $this->resolve_post_type_rest_base( $arguments['rest_base'], 'rest_base' ) );
        Create_CPT_Item::refuse_unsupported_fields( array( 'featured_media' ), $post_type_object, $post_type );
        if ( $id > 0 ) {
            Update_Post::refuse_unusable_featured_media( $id );
        }
    }

    public function execute( array $arguments ) {
        return Hidden_Post_Types::run_for(
            $arguments['rest_base'] ?? null,
            function () use ( $arguments ): array {
                return $this->update( $arguments );
            }
        );
    }

    private function update( array $arguments ): array {
        $this->validate_required( $arguments, array( 'rest_base', 'item_id' ) );
        $this->validate_title_length( isset( $arguments['title'] ) ? $arguments['title'] : null );

        $rest_base = $this->resolve_post_type_rest_base( $arguments['rest_base'], 'rest_base' );
        self::refuse_menu_item( $rest_base, $arguments['item_id'] );
        $this->refuse_switched_off_dedicated_tool( $rest_base );
        $item_id   = $this->parse_required_id( $arguments['item_id'], 'item_id' );
        $params         = self::content_params( $arguments );
        $meta_sent      = $this->apply_meta_argument( $arguments, $params );
        $meta_post_type = $meta_sent ? self::refuse_meta_without_support( $rest_base ) : '';
        \Easy_MCP_AI\Meta\Sent_Meta_Keys::refuse_one_row_twice( $params['meta'] ?? array(), 'post', $meta_post_type );
        $this->refuse_other_post_type_base( $item_id, $rest_base, 'rest_base' );

        $post_type      = Create_CPT_Item::post_type_for_rest_base( $rest_base )[0];
        self::refuse_text_without_support( $arguments, $rest_base );
        Mailster_Campaigns::refuse_status( $post_type, $params['status'] ?? null, $item_id );
        self::take_kept_status( $params, $post_type, $item_id );
        $translation    = Translation_Write::plan( $arguments, $post_type, $item_id, true );
        $this->apply_post_type_fields( $arguments, $rest_base, $params );
        $this->refuse_builder_owned_write( $item_id, array_key_exists( 'content', $params ), (array) ( $params['meta'] ?? array() ) );
        $vendor_blocks = $this->settle_vendor_blocks( $params, $item_id );

        $alone          = $translation->alone( $params, $arguments );
        $product_author = null;
        $author_changed = false;
        if ( isset( $arguments['author'] ) && Product_Author::handles( $post_type ) ) {
            $product_author = (int) $params['author'];
            unset( $params['author'] );
            Product_Author::check( $item_id, $product_author );
        }
        if ( $alone ) {
            Content_Hash::refuse_if_changed( $item_id, $arguments );
        }
        list( $data, $unstored ) = $alone
            ? array( self::item_as_read( $item_id, $post_type ), array() )
            : $this->with_meta_watched(
                $params,
                'post',
                $post_type,
                $item_id,
                function () use ( $rest_base, $item_id, $params, $arguments, $post_type, $product_author, &$author_changed ) {
                    return Content_Hash::while_unchanged(
                        $item_id,
                        $arguments,
                        function () use ( $rest_base, $item_id, $params, $arguments, $post_type, $product_author, &$author_changed ) {
                            $data = null !== $product_author && array() === $params && empty( $arguments['resave'] )
                                ? self::item_as_read( $item_id, $post_type )
                                : $this->update_item( $rest_base, $item_id, $params, ! empty( $arguments['resave'] ) );
                            if ( null !== $product_author ) {
                                $author_changed = Product_Author::write( $item_id, $product_author );
                            }
                            if ( $author_changed ) {
                                $data = array_merge( $data, self::item_as_read( $item_id, $post_type ) );
                            }
                            return $data;
                        }
                    );
                }
            );

        $result = array(
            'id'     => $data['id'],
            'title'  => $data['title']['raw'] ?? $data['title']['rendered'] ?? '',
            'status' => Status_Taxonomy::status_of( $data ),
            'link'   => $data['link'] ?? '',
        ) + Content_Hash::of_post( $item_id, true );
        if ( null !== $product_author ) {
            $result['author']         = $product_author;
            $result['author_changed'] = $author_changed;
        }
        if ( $meta_sent ) {
            $result = array_merge( $result, $this->ignored_meta_report( $params['meta'], $data['meta'] ?? null, $unstored, 'post', $meta_post_type ) );
        }

        return array_merge( $result, $translation->finish( $item_id ) ) + $vendor_blocks;
    }

    private function precheck_kept_status( array $arguments, string $rest_base ): void {
        try {
            $item_id = $this->parse_required_id( $arguments['item_id'] ?? null, 'item_id' );
        } catch ( \InvalidArgumentException $e ) {
            return;
        }
        $params    = self::content_params( $arguments );
        $post_type = Create_CPT_Item::post_type_for_rest_base( $rest_base )[0];
        Mailster_Campaigns::refuse_status( $post_type, $params['status'] ?? null, $item_id );
        self::take_kept_status( $params, $post_type, $item_id );
    }

    private function precheck_product_author( array $arguments, string $rest_base ): void {
        if ( ! Product_Author::handles( Create_CPT_Item::post_type_for_rest_base( $rest_base )[0] ) ) {
            return;
        }
        try {
            $item_id = $this->parse_required_id( $arguments['item_id'] ?? null, 'item_id' );
            $author  = $this->parse_required_id( $arguments['author'], 'author' );
        } catch ( \InvalidArgumentException $e ) {
            return;
        }
        Product_Author::check( $item_id, $author );
    }

    private static function take_kept_status( array &$params, string $post_type, int $item_id ): string {
        $post  = get_post( $item_id );
        $known = is_object( $post ) && $post_type === $post->post_type && current_user_can( 'edit_post', $item_id );
        $kept  = $known ? (string) $post->post_status : (string) ( $params['status'] ?? '' );
        return Status_Taxonomy::take_status( $params, $post_type, $kept, sprintf( 'Item %1$d keeps its status "%2$s"', $item_id, $kept ), 'Send no status. Nothing was changed.' );
    }

    private static function refuse_menu_item( string $rest_base, $item_id ): void {
        if ( 'nav_menu_item' !== Create_CPT_Item::post_type_for_rest_base( $rest_base )[0] ) {
            return;
        }
        $id   = is_numeric( $item_id ) ? (int) $item_id : 0;
        $next = array();
        if ( Post_Type_Tool_Hint::may_reach( 'wp_update_menu_item' ) ) {
            $next[] = 'wp_update_menu_item' . ( $id > 0 ? ' (item_id ' . $id . ')' : '' ) . ' to edit it';
        }
        if ( Post_Type_Tool_Hint::may_reach( 'wp_reorder_menu_items' ) ) {
            $next[] = 'wp_reorder_menu_items to move it among the others';
        }
        throw new \InvalidArgumentException(
            'Nothing was changed: wp_update_cpt_item does not update menu items.' . ( array() === $next ? '' : ' Use ' . implode( ', or ', $next ) . '.' ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        );
    }

    private static function refuse_meta_without_support( string $rest_base ): string {
        list( $post_type, $post_type_object ) = Create_CPT_Item::post_type_for_rest_base( $rest_base );
        Create_CPT_Item::refuse_unsupported_fields( array( 'meta' ), $post_type_object, $post_type );
        return $post_type;
    }

    private static function refuse_text_without_support( array $arguments, string $rest_base ): void {
        list( $post_type, $post_type_object ) = Create_CPT_Item::post_type_for_rest_base( $rest_base );
        $sent = array_values( array_filter( Create_CPT_Item::TEXT_FIELDS, static function ( string $field ) use ( $arguments ): bool {
            return isset( $arguments[ $field ] );
        } ) );
        Create_CPT_Item::refuse_unsupported_fields( $sent, $post_type_object, $post_type );
    }

    private static function content_params( array $arguments ): array {
        $params = array();
        if ( isset( $arguments['title'] ) ) {
            $params['title'] = sanitize_text_field( $arguments['title'] );
        }
        if ( isset( $arguments['content'] ) ) {
            $params['content'] = $arguments['content'];
        }
        if ( isset( $arguments['status'] ) ) {
            $params['status'] = sanitize_text_field( $arguments['status'] );
        }
        if ( isset( $arguments['excerpt'] ) ) {
            $params['excerpt'] = $arguments['excerpt'];
        }
        if ( ! empty( $arguments['slug'] ) ) {
            $params['slug'] = sanitize_title( $arguments['slug'] );
        }
        return $params;
    }

    private function apply_post_type_fields( array $arguments, string $rest_base, array &$params ): void {
        $sent = Create_CPT_Item::apply_post_fields( $arguments, $params );
        if ( isset( $arguments['author'] ) ) {
            $params['author'] = $this->parse_required_id( $arguments['author'], 'author' );
            $sent[]           = 'author';
        }
        $clear = Create_CPT_Item::clear_fields( $arguments );
        foreach ( $clear as $field ) {
            $params[ $field ] = '';
        }
        $has_tax_input = isset( $arguments['tax_input'] );
        if ( ! $sent && ! $clear && ! $has_tax_input ) {
            return;
        }
        list( $post_type, $post_type_object ) = Create_CPT_Item::post_type_for_rest_base( $rest_base );
        if ( Product_Author::handles( $post_type ) ) {
            $sent = array_values( array_diff( $sent, array( 'author' ) ) );
        }
        Create_CPT_Item::refuse_unsupported_fields( $sent, $post_type_object, $post_type );
        Create_CPT_Item::refuse_unsupported_fields( $clear, $post_type_object, $post_type, 'clear' );
        if ( isset( $params['featured_media'] ) && $params['featured_media'] > 0 ) {
            Update_Post::refuse_unusable_featured_media( (int) $params['featured_media'] );
        }
        if ( $has_tax_input ) {
            $params += Create_CPT_Item::tax_input_params( $arguments['tax_input'], $post_type, $params );
        }
    }

    private static function item_as_read( int $item_id, string $post_type ): array {
        $post = get_post( $item_id );
        if ( ! is_object( $post ) || $post->post_type !== $post_type ) {
            throw new \InvalidArgumentException( sprintf( 'There is no %1$s item with ID %2$d. Nothing was changed.', $post_type, $item_id ) );
        }
        return array(
            'id'     => $item_id,
            'title'  => array( 'raw' => (string) $post->post_title ),
            'status' => (string) $post->post_status,
            'link'   => (string) get_permalink( $item_id ),
        );
    }

    private function update_item( string $rest_base, int $item_id, array $params, bool $resave ): array {
        $request = new \WP_REST_Request( 'POST', self::post_type_route( $rest_base, $item_id, 'POST' ) );
        foreach ( $params as $key => $value ) {
            $request->set_param( $key, $value );
        }

        $response = $this->dispatch_post_update( $request, $item_id, $resave );

        if ( $response->is_error() ) {
            $wp_error = $response->as_error();
            if ( 'rest_no_route' === $wp_error->get_error_code() ) {
                throw new \RuntimeException( Post_Type_Tool_Hint::no_route( $rest_base ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            Elementor_Templates::refuse_admin_only( $request->get_route(), $wp_error );
            throw self::rest_error_exception( $wp_error, sprintf( 'Failed to update item in "%s": ', $rest_base ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        return $response->get_data();
    }
}
