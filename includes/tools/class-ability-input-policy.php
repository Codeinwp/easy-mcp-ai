<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Ability_Input_Policy {

    const REFUSED_PATHS = array(
        'scf/create-post-type'     => array( 'register_meta_box_cb', 'rest_controller_class' ),
        'scf/update-post-type'     => array( 'register_meta_box_cb', 'rest_controller_class' ),
        'scf/import-post-type'     => array( 'register_meta_box_cb', 'rest_controller_class' ),
        'scf/create-taxonomy'      => array( 'meta_box_cb', 'meta_box_sanitize_cb', 'rest_controller_class' ),
        'scf/update-taxonomy'      => array( 'meta_box_cb', 'meta_box_sanitize_cb', 'rest_controller_class' ),
        'scf/import-taxonomy'      => array( 'meta_box_cb', 'meta_box_sanitize_cb', 'rest_controller_class' ),
        'meta-box/create-post-type' => array( 'settings.register_meta_box_cb', 'settings.rest_controller_class' ),
        'meta-box/update-post-type' => array( 'settings.register_meta_box_cb', 'settings.rest_controller_class' ),
        'meta-box/create-taxonomy'  => array( 'settings.meta_box_cb', 'settings.meta_box_sanitize_cb', 'settings.update_count_callback', 'settings.rest_controller_class' ),
        'meta-box/update-taxonomy'  => array( 'settings.meta_box_cb', 'settings.meta_box_sanitize_cb', 'settings.update_count_callback', 'settings.rest_controller_class' ),
        'acpt/save-taxonomy'        => array( 'settings.rest_controller_class' ),
    );

    const ITEM_IDS = array(
        'cartflows/update-checkout-products' => array( 'products', 'product', 'product_id' ),
    );

    const SLUG_GUARDED = array(
        'meta-box/create-post-type' => 'post_type',
        'meta-box/update-post-type' => 'post_type',
        'meta-box/create-taxonomy'  => 'taxonomy',
        'meta-box/update-taxonomy'  => 'taxonomy',
    );

    const ROCKET_SETTER = 'wp-rocket/set-option';

    const ELEMENTOR_SITE_PARTS = 'elementor/manage-site-parts';

    public static function applies_to( $slug ) {
        return isset( self::REFUSED_PATHS[ $slug ] ) || isset( self::SLUG_GUARDED[ $slug ] );
    }

    public static function refused_paths( $slug ) {
        return isset( self::REFUSED_PATHS[ $slug ] ) ? self::REFUSED_PATHS[ $slug ] : array();
    }

    public static function strip_schema( $slug, $schema ) {
        $paths = self::refused_paths( $slug );
        if ( empty( $paths ) || ! is_array( $schema ) ) {
            return $schema;
        }
        foreach ( $paths as $path ) {
            $schema = self::remove_path_from_schema( $schema, explode( '.', $path ) );
        }
        return $schema;
    }

    public static function describe( $slug ) {
        $parts = array();
        $paths = self::refused_paths( $slug );
        if ( ! empty( $paths ) ) {
            $keys    = array();
            foreach ( $paths as $path ) {
                $segments = explode( '.', $path );
                $keys[]   = end( $segments );
            }
            $parts[] = 'Easy MCP AI refuses PHP callback and REST controller settings (' . implode( ', ', array_unique( $keys ) ) . ').';
        }
        if ( isset( self::ITEM_IDS[ $slug ] ) ) {
            list( $list, $key ) = self::ITEM_IDS[ $slug ];
            $parts[]            = sprintf( 'Every %s item needs %s, a positive ID; an item without one is refused.', $list, $key );
        }
        if ( isset( self::SLUG_GUARDED[ $slug ] ) ) {
            $kind    = self::SLUG_GUARDED[ $slug ];
            $parts[] = sprintf(
                'settings.slug must be a lowercase key (a-z, 0-9, _ -, at most %d characters) that is not an existing or reserved %s name.',
                Registration_Slug::MAX_LENGTH[ $kind ],
                'taxonomy' === $kind ? 'taxonomy' : 'post type'
            );
        }
        $saves = self::is_surerank( $slug ) ? \Easy_MCP_AI\Compat\Surerank_Replies::describe( $slug ) : '';
        if ( '' !== $saves ) {
            $parts[] = $saves;
        }
        if ( self::ROCKET_SETTER === $slug ) {
            $parts[] = \Easy_MCP_AI\Compat\Wp_Rocket_Replies::describe();
        }
        if ( self::ELEMENTOR_SITE_PARTS === $slug ) {
            $parts[] = \Easy_MCP_AI\Compat\Elementor_Bulk_Replies::RULE;
        }
        return implode( ' ', $parts );
    }

    public static function violation( $slug, $arguments ) {
        if ( ! is_array( $arguments ) ) {
            return null;
        }

        $callback = self::callback_violation( $slug, $arguments );
        if ( null !== $callback ) {
            return $callback;
        }

        if ( isset( self::SLUG_GUARDED[ $slug ] ) ) {
            return self::slug_violation( $slug, self::SLUG_GUARDED[ $slug ], $arguments );
        }

        if ( isset( self::ITEM_IDS[ $slug ] ) ) {
            return self::item_id_violation( self::ITEM_IDS[ $slug ], $arguments );
        }

        if ( self::is_surerank( $slug ) ) {
            return \Easy_MCP_AI\Compat\Surerank_Replies::input_refusal( $slug, $arguments );
        }

        if ( self::ROCKET_SETTER === $slug ) {
            return \Easy_MCP_AI\Compat\Wp_Rocket_Replies::input_refusal( $arguments );
        }

        if ( self::ELEMENTOR_SITE_PARTS === $slug ) {
            return \Easy_MCP_AI\Compat\Elementor_Bulk_Replies::input_refusal( $arguments['operations'] ?? null );
        }

        return null;
    }

    private static function is_surerank( $slug ): bool {
        return is_string( $slug ) && 0 === strpos( $slug, 'surerank/' );
    }

    private static function item_id_violation( array $rule, array $arguments ): ?string {
        list( $list, $key, $read_key ) = $rule;
        if ( ! isset( $arguments[ $list ] ) || ! is_array( $arguments[ $list ] ) ) {
            return null;
        }
        foreach ( $arguments[ $list ] as $index => $item ) {
            $id = is_array( $item ) && isset( $item[ $key ] ) && is_scalar( $item[ $key ] ) ? (int) $item[ $key ] : 0;
            if ( $id <= 0 ) {
                return sprintf(
                    'Refused: %1$s[%2$s] has no %3$s ID. The plugin would skip it and save the other items over the stored list. Send the ID as %3$s, not %4$s. Nothing was changed.',
                    $list,
                    $index,
                    $key,
                    $read_key
                );
            }
        }
        return null;
    }

    public static function callback_violation( $slug, array $arguments ): ?string {
        foreach ( self::refused_paths( $slug ) as $path ) {
            if ( self::path_is_present( $arguments, explode( '.', $path ) ) ) {
                return sprintf(
                    "Refused: '%s' names a PHP callback or REST controller class. Easy MCP AI does not accept callback or controller-class settings through MCP; set them in the plugin's own admin screen if they are genuinely needed.",
                    $path
                );
            }
        }
        return null;
    }

    private static function slug_violation( $slug, $kind, array $arguments ) {
        $label     = Registration_Slug::label( $kind );
        $is_create = 0 === strpos( $slug, 'meta-box/create-' );
        $settings  = isset( $arguments['settings'] ) && is_array( $arguments['settings'] ) ? $arguments['settings'] : array();

        if ( ! array_key_exists( 'slug', $settings ) ) {
            return $is_create
                ? sprintf( "Refused: 'settings.slug' is required — a %s definition without a slug cannot be registered.", $label )
                : null;
        }

        $candidate = $settings['slug'];
        $refusal   = Registration_Slug::shape_violation( $kind, $candidate, 'settings.slug' );
        if ( null !== $refusal ) {
            return $refusal;
        }

        if ( 0 === strpos( $slug, 'meta-box/update-' ) && self::is_current_slug_of_definition( $arguments, $candidate ) ) {
            return null;
        }

        if ( Registration_Slug::is_registered( $kind, $candidate ) ) {
            return sprintf( "Refused: a %s named '%s' is already registered on this site.", $label, $candidate );
        }

        return null;
    }

    private static function is_current_slug_of_definition( array $arguments, $candidate ) {
        if ( empty( $arguments['id'] ) || ! \function_exists( 'get_post' ) ) {
            return false;
        }
        $post = \get_post( (int) $arguments['id'] );
        if ( ! $post || ! isset( $post->post_content ) || ! is_string( $post->post_content ) ) {
            return false;
        }
        $stored = json_decode( $post->post_content, true );
        return is_array( $stored ) && isset( $stored['slug'] ) && $stored['slug'] === $candidate;
    }

    private static function path_is_present( array $arguments, array $segments ) {
        $node = $arguments;
        foreach ( $segments as $segment ) {
            if ( ! is_array( $node ) || ! array_key_exists( $segment, $node ) ) {
                return false;
            }
            $node = $node[ $segment ];
        }
        return true;
    }

    private static function remove_path_from_schema( array $schema, array $segments ) {
        $key = array_shift( $segments );
        if ( ! isset( $schema['properties'] ) || ! is_array( $schema['properties'] ) || ! array_key_exists( $key, $schema['properties'] ) ) {
            return $schema;
        }
        if ( empty( $segments ) ) {
            unset( $schema['properties'][ $key ] );
            if ( isset( $schema['required'] ) && is_array( $schema['required'] ) ) {
                $schema['required'] = array_values( array_diff( $schema['required'], array( $key ) ) );
                if ( empty( $schema['required'] ) ) {
                    unset( $schema['required'] );
                }
            }
            return $schema;
        }
        if ( is_array( $schema['properties'][ $key ] ) ) {
            $schema['properties'][ $key ] = self::remove_path_from_schema( $schema['properties'][ $key ], $segments );
        }
        return $schema;
    }
}
