<?php
namespace Easy_MCP_AI\Tools\Variation_Swatches;

use Easy_MCP_AI\Core_Counts;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Attribute extends Base_Tool {

    use Swatches_Tool;

    const MAX_PER_PAGE = 100;

    public function get_name() {
        return 'wp_swatches_get_attribute';
    }

    public function get_description() {
        return 'Reads how Variation Swatches for WooCommerce shows a global product attribute on product pages: its type (select, button, color, image, radio, or WooCommerce\'s own wc-visual) with every type this site accepts, its shape (rounded, squared, or global for the plugin\'s setting), and each term\'s colour and image. Returns { attribute: { id, name, slug, type, type_label, shape_style }, types, shapes, default_to_button, terms: [{ term_id, name, slug, count, color, image_id, image_url }], total_terms, page, per_page, notes }. ' . ( Post_Type_Tool_Hint::may_describe( 'wp_wc_list_product_attributes' ) ? 'Attribute IDs come from wp_wc_list_product_attributes. ' : '' ) . 'Requires WooCommerce and Variation Swatches for WooCommerce, and the capability to manage product attributes.';
    }

    public function get_required_capability() {
        return 'manage_product_terms';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'attribute_id' => array(
                    'type'        => 'integer',
                    'description' => 'The global product attribute\'s ID.',
                ),
                'page'         => array(
                    'type'        => 'integer',
                    'description' => 'Page of terms, from 1. Default 1.',
                    'minimum'     => 1,
                ),
                'per_page'     => array(
                    'type'        => 'integer',
                    'description' => 'Terms per page, 1 to 100. Default 100.',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_PER_PAGE,
                ),
            ),
            'required'   => array( 'attribute_id' ),
        );
    }

    public function execute( array $arguments ) {
        self::require_swatches();
        $attribute = $this->attribute_target( $arguments );
        $page      = isset( $arguments['page'] ) ? $this->parse_required_id( $arguments['page'], 'page' ) : 1;
        $per_page  = isset( $arguments['per_page'] ) ? $this->parse_required_id( $arguments['per_page'], 'per_page' ) : self::MAX_PER_PAGE;
        if ( $per_page > self::MAX_PER_PAGE ) {
            throw new \InvalidArgumentException( sprintf( 'per_page must be 1 to %d.', self::MAX_PER_PAGE ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $types   = Variation_Swatches::types();
        $fields  = Variation_Swatches::fields();
        $stored  = Variation_Swatches::stored_settings();
        $shape   = Variation_Swatches::shape_option( $attribute['id'] );
        $listed  = $this->rest_request(
            'GET',
            '/wc/v3/products/attributes/' . $attribute['id'] . '/terms',
            array(
                'page'     => $page,
                'per_page' => $per_page,
                'orderby'  => 'slug',
                'order'    => 'asc',
            )
        );
        $terms = array();
        foreach ( is_array( $listed ) ? $listed : array() as $term ) {
            if ( is_array( $term ) && isset( $term['id'] ) ) {
                $terms[] = self::term( $term );
            }
        }
        $total = Core_Counts::terms( $attribute['slug'] );
        if ( \is_wp_error( $total ) ) {
            throw new \RuntimeException( $total->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $default_to_button = self::setting_on( $stored, $fields, 'default_to_button' );
        return array(
            'attribute'         => array(
                'id'          => $attribute['id'],
                'name'        => $attribute['name'],
                'slug'        => $attribute['slug'],
                'type'        => $attribute['type'],
                'type_label'  => $types[ $attribute['type'] ] ?? '',
                'shape_style' => is_array( $shape ) && isset( $shape['shape_style'] ) ? (string) $shape['shape_style'] : 'global',
            ),
            'types'             => $types,
            'shapes'            => Variation_Swatches::shapes(),
            'default_to_button' => $default_to_button,
            'terms'             => $terms,
            'total_terms'       => $total,
            'page'              => $page,
            'per_page'          => $per_page,
            'notes'             => self::notes( $attribute['type'], $default_to_button ),
        );
    }

    private static function term( array $term ): array {
        $swatch   = is_array( $term[ Variation_Swatches::TERM_FIELD ] ?? null ) ? $term[ Variation_Swatches::TERM_FIELD ] : array();
        $image_id = (int) ( $swatch['image_id'] ?? 0 );
        $image    = $image_id > 0 ? \wp_get_attachment_image_src( $image_id, (string) ( $swatch['image_size'] ?? 'thumbnail' ) ) : false;
        return array(
            'term_id'   => (int) $term['id'],
            'name'      => (string) ( $term['name'] ?? '' ),
            'slug'      => (string) ( $term['slug'] ?? '' ),
            'count'     => (int) ( $term['count'] ?? 0 ),
            'color'     => (string) ( $swatch['primary_color'] ?? '' ),
            'image_id'  => $image_id,
            'image_url' => is_array( $image ) ? (string) $image[0] : '',
        );
    }

    private static function setting_on( ?array $stored, array $fields, string $key ): bool {
        $value = Variation_Swatches::setting( $stored, $key, $fields[ $key ]['default'] ?? 'no' );
        return Variation_Swatches::is_on( $value );
    }

    private static function notes( string $type, bool $default_to_button ): array {
        $notes = array();
        if ( 'select' === $type ) {
            $notes[] = $default_to_button
                ? 'A select attribute shows as buttons, because the plugin\'s default_to_button setting is on.'
                : 'A select attribute shows as a dropdown, because the plugin\'s default_to_button setting is off.';
        }
        if ( 'wc-visual' === $type ) {
            $notes[] = 'wc-visual is WooCommerce\'s own swatch type: it shows the colours and images of WooCommerce\'s own term fields, not the ones listed here.';
        }
        return $notes;
    }
}
