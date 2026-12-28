<?php
namespace Easy_MCP_AI\Tools\WooCommerce;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Delete_Outcome;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Product_Attribute extends Base_Tool {

    use Store_Setup;

    const COUNT_FAILED = 'A database error stopped the %s of %s being counted, so the attribute was not deleted.';

    const PRODUCTS_NOTE = 'products counts only the products you may read; products you may not read may have held its terms too.';

    public function get_name() {
        return 'wp_wc_delete_product_attribute';
    }

    public function get_description() {
        return 'Permanently deletes a global WooCommerce product attribute (Products › Attributes, e.g. pa_color) and every term of it. Required: `id`' . ( Post_Type_Tool_Hint::may_describe( 'wp_wc_list_product_attributes' ) ? ' (wp_wc_list_product_attributes)' : '' ) . '. Products that used the attribute lose it; the variations of a variable product that varied by it are kept and still name it, so set that product\'s attributes again or delete those variations. There is no trash and no undo. Returns { deleted: true, id, name, slug, terms_deleted, products }, where `products` is how many of the products you may read held one of its terms (with `note` when you may not read them all), and `terms_left` when some of its terms are still stored after the delete. An ID that names no attribute is refused. Requires WooCommerce active.';
    }

    public function get_category() {
        return 'woocommerce';
    }

    public function get_required_capability() {
        return 'manage_product_terms';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id' => array(
                    'type'        => 'integer',
                    'description' => 'Attribute id' . ( Post_Type_Tool_Hint::may_describe( 'wp_wc_list_product_attributes' ) ? ', from wp_wc_list_product_attributes' : '' ) . '.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            $id        = $this->parse_required_id( $arguments['id'] ?? null, 'id' );
            $attribute = $this->existing_attribute( $id );
            $taxonomy  = \wc_attribute_taxonomy_name( $attribute['attribute_name'] );
            if ( self::reads_every_product() ) {
                /* translators: 1: attribute name, 2: taxonomy name such as pa_color, 3: attribute id, 4: number of terms, 5: number of products */
                $preview = __( "Permanently delete product attribute '%1\$s' (%2\$s, ID %3\$d) and its %4\$d term(s); %5\$d product(s) will lose it.", 'easy-mcp-ai' );
            } else {
                /* translators: 1: attribute name, 2: taxonomy name such as pa_color, 3: attribute id, 4: number of terms, 5: number of products the connected account may read */
                $preview = __( "Permanently delete product attribute '%1\$s' (%2\$s, ID %3\$d) and its %4\$d term(s); %5\$d product(s) this account may read will lose it, and products it may not read may lose it too.", 'easy-mcp-ai' );
            }
            return sprintf(
                $preview,
                $attribute['attribute_label'],
                $taxonomy,
                $id,
                $this->count_terms( $taxonomy, sprintf( self::COUNT_FAILED, 'terms', $taxonomy ) ),
                $this->count_products( $taxonomy )
            );
        } catch ( \Throwable $e ) {
            return '';
        }
    }

    public function execute( array $arguments ) {
        $this->require_woocommerce();
        $this->validate_required( $arguments, array( 'id' ) );
        $id        = $this->parse_required_id( $arguments['id'], 'id' );
        $attribute = $this->existing_attribute( $id );
        $taxonomy  = \wc_attribute_taxonomy_name( $attribute['attribute_name'] );
        $terms     = $this->count_terms( $taxonomy, sprintf( self::COUNT_FAILED, 'terms', $taxonomy ) );
        $products  = $this->count_products( $taxonomy );

        $this->rest_request( 'DELETE', '/wc/v3/products/attributes/' . $id, array( 'force' => true ) );
        if ( null !== $this->stored_attribute( $id, 'WooCommerce answered that product attribute %d was deleted, but a database error stopped its table being read to confirm it. Check it under Products › Attributes.' ) ) {
            throw Delete_Outcome::still_exists( 'product attribute ' . $id );
        }
        $left = $this->count_terms( $taxonomy, sprintf( 'WooCommerce deleted product attribute %d, but a database error stopped its terms (%s) being counted afterwards, so whether they were deleted with it is not known.', $id, $taxonomy ) );

        $result = array(
            'deleted'       => true,
            'id'            => $id,
            'name'          => $attribute['attribute_label'],
            'slug'          => $taxonomy,
            'terms_deleted' => max( 0, $terms - $left ),
            'products'      => $products,
        );
        if ( $left > 0 ) {
            $result['terms_left'] = $left;
        }
        if ( ! self::reads_every_product() ) {
            $result['note'] = self::PRODUCTS_NOTE;
        }
        return $result;
    }

    private function existing_attribute( int $id ): array {
        $attribute = $this->stored_attribute( $id, 'A database error stopped WooCommerce\'s attribute table being read, so product attribute %d was not deleted.' );
        if ( null === $attribute ) {
            $list = Post_Type_Tool_Hint::may_reach( 'wp_wc_list_product_attributes' ) ? ' wp_wc_list_product_attributes lists them.' : '';
            throw new \InvalidArgumentException( sprintf( 'Product attribute %d not found.%s Nothing was deleted.', $id, $list ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $attribute;
    }

    private function stored_attribute( int $id, string $failed ): ?array {
        global $wpdb;
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the stored row is the answer; the table is WooCommerce's own.
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT attribute_name, attribute_label FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_id = %d", $id ), ARRAY_A );
        if ( $read->failed() ) {
            throw new \RuntimeException( sprintf( $failed, $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! is_array( $row ) ) {
            return null;
        }
        return array(
            'attribute_name'  => (string) $row['attribute_name'],
            'attribute_label' => (string) $row['attribute_label'],
        );
    }

    private function count_terms( string $taxonomy, string $failed ): int {
        global $wpdb;
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a count of the rows the delete removes.
        $count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $taxonomy ) );
        return $this->read_count( $read, $count, $failed );
    }

    private function count_products( string $taxonomy ): int {
        global $wpdb;
        list( $readable, $values ) = self::readable_products();
        $read                      = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- products holding a term the delete removes; $readable holds only placeholders, its values are prepared with the rest.
        $count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT tr.object_id) FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id WHERE tt.taxonomy = %s AND p.post_type = 'product'" . $readable, array_merge( array( $taxonomy ), $values ) ) );
        return $this->read_count( $read, $count, sprintf( self::COUNT_FAILED, 'products', $taxonomy ) );
    }

    private static function readable_products(): array {
        if ( self::reads_every_product() ) {
            return array( '', array() );
        }
        $caps = self::product_caps();
        if ( ! isset( $caps->edit_posts ) || ! current_user_can( (string) $caps->edit_posts ) ) {
            $public = array_values( get_post_stati( array( 'public' => true ) ) );
            return array( ' AND p.post_status IN (' . implode( ', ', array_fill( 0, count( $public ), '%s' ) ) . ')', $public );
        }
        return array( " AND ( p.post_status <> 'private' OR p.post_author = %d )", array( get_current_user_id() ) );
    }

    private static function reads_every_product(): bool {
        $caps = self::product_caps();
        return isset( $caps->edit_posts, $caps->read_private_posts )
            && current_user_can( (string) $caps->edit_posts )
            && current_user_can( (string) $caps->read_private_posts );
    }

    private static function product_caps() {
        $type = get_post_type_object( 'product' );
        return is_object( $type ) && isset( $type->cap ) && is_object( $type->cap ) ? $type->cap : null;
    }

    private function read_count( Database_Read $read, $count, string $failed ): int {
        if ( $read->failed() || ! is_numeric( $count ) ) {
            throw new \RuntimeException( $failed ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return (int) $count;
    }
}
