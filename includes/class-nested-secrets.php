<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Nested_Secrets {

    const FILTER = 'easy_mcp_ai_credential_keys';

    const MASK = Credential_Options::MASK;

    const FLAGS = array( '0', '1', 'yes', 'no', 'on', 'off', 'true', 'false' );

    const MAX_DECODE_BYTES = Scrub_Bounds::MAX_DECODE_BYTES;

    const MAX_NODES = Scrub_Bounds::MAX_NODES;

    const MAX_DEPTH = Scrub_Bounds::MAX_DEPTH;

    const UNCHECKABLE = '(arguments too large or too deeply nested to check)';

    const UNCHECKABLE_REFUSAL = 'The arguments are too large or too deeply nested to check for [REDACTED], the placeholder a read shows for a secret. Nothing was changed.';

    const KNOWN_NAMES = 4096;

    private static $scrub = null;

    const QUERY_PARAMETER = '/([?&](?:amp;)?)((?:[A-Za-z0-9_.\-+]|%[0-9A-Fa-f]{2}){1,64})=([^&#\s"\'<>]+)/';

    const MAX_PATHS = 50;

    const REPLY_TOOLS = array(
        'wp_get_theme_mods',
        'wp_update_theme_mod',
        'wp_delete_theme_mod',
        'wp_get_page_layout',
        'wp_update_page_layout',
        'wp_get_widget',
        'wp_list_widgets',
        'wp_create_widget',
        'wp_update_widget',
        'wp_rest_read',
        'wp_rest_write',
        'wp_rest_delete',
        'wp_get_post_meta',
        'wp_get_user_meta',
        'wp_get_term_meta',
        'wp_get_post_full',
        'wp_list_cron_events',
        'wp_run_cron_event',
        'wp_wc_list_webhooks',
        'wp_wc_create_webhook',
        'wp_wc_update_webhook',
        'wp_get_post',
        'wp_get_page',
        'wp_wc_get_product',
        'wp_wc_get_product_variation',
        'wp_wc_list_product_variations',
        'wp_wc_create_product',
        'wp_wc_update_product',
        'wp_wc_create_product_variation',
        'wp_wc_update_product_variation',
        'wp_wc_get_order',
        'wp_wc_list_order_refunds',
        'wp_wc_get_customer',
        'wp_wc_get_coupon',
        'wp_wc_list_shipping_methods',
        'wp_wc_add_shipping_method',
        'wp_wc_update_shipping_method',
        'wp_wc_batch_update_products',
        'wp_wc_batch_update_variations',
        'wp_wc_batch_update_orders',
        'wp_wc_set_product_attributes',
        'wp_slimseo_get_post_seo',
        'wp_slimseo_update_post_seo',
        'wp_aioseo_get_post_seo',
        'wp_aioseo_update_post_seo',
        'wp_rm_get_post_seo',
        'wp_rm_update_post_schema',
        'wp_acf_get_fields',
        'wp_acf_get_term_fields',
        'wp_acf_get_user_fields',
        'wp_acf_update_fields',
        'wp_acf_update_term_fields',
        'wp_acf_update_user_fields',
        'wp_update_post_meta',
        'wp_get_user',
        'wp_list_users',
        'wp_pods_get_item',
        'wp_pods_list_items',
        'wp_pods_create_item',
        'wp_pods_update_item',
        'wp_pods_get_field_values',
        'wp_pods_update_field_values',
        'wp_ase_get_field_values',
        'wp_ase_update_field_values',
        'wp_estatik_get_property',
        'wp_estatik_update_property',
        'wp_gp_get_element',
        'wp_gp_create_element',
        'wp_gp_update_element',
        'wp_jobmanager_get_listing',
        'wp_jobmanager_create_listing',
        'wp_jobmanager_update_listing',
        'wp_jobmanager_duplicate_listing',
        'wp_jobmanager_get_settings',
        'wp_jobmanager_update_settings',
        'wp_tablepress_get_table',
        'wp_givewp_list_forms',
        'wp_jetengine_list_cct_items',
        'wp_jetengine_get_cct_item',
        'wp_jetengine_create_cct_item',
        'wp_jetengine_update_cct_item',
        'wp_jetengine_delete_cct_item',
        'wp_jetengine_get_options_page',
        'wp_jetengine_update_options_page',
    );

    const REPLY_MEMBERS = array(
        'wp_get_post_full'              => array( 'meta', 'post.meta' ),
        'wp_get_post'                   => array( 'meta' ),
        'wp_get_page'                   => array( 'meta' ),
        'wp_wc_get_product'             => array( 'meta_data' ),
        'wp_wc_get_product_variation'   => array( 'meta_data' ),
        'wp_wc_list_product_variations' => array( 'variations.*.meta_data' ),
        'wp_wc_create_product'          => array( 'meta_data' ),
        'wp_wc_update_product'          => array( 'meta_data' ),
        'wp_wc_create_product_variation' => array( 'meta_data' ),
        'wp_wc_update_product_variation' => array( 'meta_data' ),
        'wp_wc_get_order'               => array( 'meta_data', 'line_items.*.meta_data', 'shipping_lines.*.meta_data', 'fee_lines.*.meta_data', 'tax_lines.*.meta_data', 'coupon_lines.*.meta_data' ),
        'wp_wc_list_order_refunds'      => array( 'refunds.*.meta_data', 'refunds.*.line_items.*.meta_data' ),
        'wp_wc_get_customer'            => array( 'meta_data' ),
        'wp_wc_get_coupon'              => array( 'meta_data' ),
        'wp_wc_list_shipping_methods'   => array( 'methods.*.settings' ),
        'wp_wc_add_shipping_method'     => array( 'settings' ),
        'wp_wc_update_shipping_method'  => array( 'settings' ),
        'wp_wc_batch_update_products'   => array( 'create.*.meta_data', 'update.*.meta_data' ),
        'wp_wc_batch_update_variations' => array( 'create.*.meta_data', 'update.*.meta_data' ),
        'wp_wc_batch_update_orders'     => array(
            'create.*.meta_data',
            'update.*.meta_data',
            'create.*.line_items.*.meta_data',
            'update.*.line_items.*.meta_data',
            'create.*.shipping_lines.*.meta_data',
            'update.*.shipping_lines.*.meta_data',
            'create.*.fee_lines.*.meta_data',
            'update.*.fee_lines.*.meta_data',
            'create.*.tax_lines.*.meta_data',
            'update.*.tax_lines.*.meta_data',
            'create.*.coupon_lines.*.meta_data',
            'update.*.coupon_lines.*.meta_data',
        ),
        'wp_wc_set_product_attributes'  => array( 'meta_data' ),
        'wp_slimseo_get_post_seo'       => array( 'slim_seo' ),
        'wp_slimseo_update_post_seo'    => array( 'slim_seo' ),
        'wp_aioseo_get_post_seo'        => array( 'aioseo_meta_data' ),
        'wp_aioseo_update_post_seo'     => array( 'aioseo_meta_data' ),
        'wp_rm_get_post_seo'            => array( 'schema.schemas' ),
        'wp_rm_update_post_schema'      => array( 'schema.schemas', 'removed' ),
        'wp_acf_get_fields'             => array( 'acf_fields' ),
        'wp_acf_get_term_fields'        => array( 'acf_fields' ),
        'wp_acf_get_user_fields'        => array( 'acf_fields' ),
        'wp_acf_update_fields'          => array( 'acf_fields' ),
        'wp_acf_update_term_fields'     => array( 'acf_fields' ),
        'wp_acf_update_user_fields'     => array( 'acf_fields' ),
        'wp_update_post_meta'           => array( 'updated_meta' ),
        'wp_pods_get_item'              => array( 'item.fields' ),
        'wp_pods_list_items'            => array( 'items.*.fields' ),
        'wp_pods_create_item'           => array( 'item.fields', 'stored_differently' ),
        'wp_pods_update_item'           => array( 'item.fields', 'stored_differently' ),
        'wp_pods_get_field_values'      => array( 'fields' ),
        'wp_pods_update_field_values'   => array( 'fields', 'stored_differently' ),
        'wp_ase_get_field_values'       => array( 'values' ),
        'wp_ase_update_field_values'    => array( 'values', 'previous', 'dropped_meta' ),
        'wp_estatik_get_property'       => array( 'fields' ),
        'wp_estatik_update_property'    => array( 'fields' ),
        'wp_gp_get_element'             => array( 'other_fields' ),
        'wp_gp_create_element'          => array( 'element.other_fields' ),
        'wp_gp_update_element'          => array( 'element.other_fields' ),
        'wp_jobmanager_get_listing'       => array( 'listing.fields' ),
        'wp_jobmanager_create_listing'    => array( 'listing.fields' ),
        'wp_jobmanager_update_listing'    => array( 'listing.fields' ),
        'wp_jobmanager_duplicate_listing' => array( 'listing.fields' ),
        'wp_jobmanager_get_settings'      => array( 'sections' ),
        'wp_jobmanager_update_settings'   => array( 'changed' ),
        'wp_tablepress_get_table'       => array( 'options' ),
        'wp_givewp_list_forms'          => array( 'forms.*.settings' ),
        'wp_jetengine_list_cct_items'   => array( 'items.*.fields' ),
        'wp_jetengine_get_cct_item'     => array( 'item.fields' ),
        'wp_jetengine_create_cct_item'  => array( 'item.fields', 'stored_differently' ),
        'wp_jetengine_update_cct_item'  => array( 'item.fields', 'stored_differently' ),
        'wp_jetengine_delete_cct_item'  => array( 'item.fields' ),
        'wp_jetengine_get_options_page'    => array( 'values' ),
        'wp_jetengine_update_options_page' => array( 'values', 'stored_differently' ),
    );

    const PLACEHOLDER_REFUSAL = '%s holds [REDACTED], the placeholder a read shows for a secret: writing it would replace the secret. Nothing was changed.';

    const PLACEHOLDER_DETAILS = 'Send only the fields you mean to change and leave out the hidden ones (a widget update keeps the settings it is not sent). A secret a read hides cannot be written back through a tool: the site owner changes it in wp-admin.';

    public static function is_secret_key( string $key ): bool {
        if ( null === self::$scrub ) {
            return self::names_secret( $key, self::filtered() );
        }
        if ( ! isset( self::$scrub['known'][ $key ] ) ) {
            if ( count( self::$scrub['known'] ) >= self::KNOWN_NAMES ) {
                self::$scrub['known'] = array();
            }
            self::$scrub['known'][ $key ] = self::names_secret( $key, self::$scrub['filtered'] );
        }
        return self::$scrub['known'][ $key ];
    }

    private static function names_secret( string $key, array $filtered ): bool {
        return Credential_Names::is_secret( $key, $filtered );
    }

    public static function is_secret_member( string $key, string $parent ): bool {
        if ( self::is_secret_key( $key ) ) {
            return true;
        }
        return Credential_Names::is_parent_key( $key, $parent );
    }

    public static function for_record( $value, ?callable $own = null, bool $in_text = false ) {
        $paths = array();
        return self::scrubbing(
            static function () use ( $value, &$paths ) {
                self::require_fit( $value );
                return self::walk( $value, true, array(), '', 0, $paths );
            },
            static function () {
                return self::MASK;
            },
            $own,
            $in_text
        );
    }

    public static function for_reply( $value, array $values = array(), string $path = '' ): array {
        $paths = array();
        $value = self::scrubbing(
            static function () use ( $value, $values, $path, &$paths ) {
                self::require_fit( $value );
                return self::walk( $value, false, $values, $path, 0, $paths );
            },
            static function () use ( $path, &$paths ) {
                $paths = array( '' === $path ? '(value)' : $path );
                return self::MASK;
            }
        );
        return array( $value, $paths );
    }

    private static function scrubbing( callable $scrub, callable $exhausted, ?callable $own = null, bool $own_in_text = false ) {
        if ( null !== self::$scrub ) {
            return $scrub();
        }
        self::$scrub = array(
            'filtered'    => self::filtered(),
            'known'       => array(),
            'own'         => $own,
            'own_in_text' => $own_in_text,
            'texts'       => 0,
        );
        try {
            return Scrub_Bounds::run( $scrub, $exhausted );
        } finally {
            self::$scrub = null;
        }
    }

    private static function require_fit( $value ): void {
        if ( ! Scrub_Bounds::fits( $value ) ) {
            throw new Scrub_Exhausted( 'The value does not fit the scrub bounds.' );
        }
    }

    public static function listed( array $paths ): array {
        $paths = array_values( array_unique( $paths ) );
        if ( count( $paths ) <= self::MAX_PATHS ) {
            return $paths;
        }
        $more   = count( $paths ) - self::MAX_PATHS;
        $paths  = array_slice( $paths, 0, self::MAX_PATHS );
        $paths[] = sprintf( 'and %d more', $more );
        return $paths;
    }

    public static function placeholder_path( array $arguments ): ?string {
        return Scrub_Bounds::run(
            static function () use ( $arguments ) {
                self::require_fit( $arguments );
                return self::placeholder_in( $arguments, '', 0 );
            },
            static function () {
                return self::UNCHECKABLE;
            }
        );
    }

    public static function holds_placed_mask( string $text ): bool {
        return false !== strpos( $text, self::MASK ) && 0 !== preg_match( '/[A-Za-z0-9_\-=\/:.]\[REDACTED\]|\[REDACTED\]-[a-z]{2}[0-9]/', $text );
    }

    public static function is_structured_text( string $text ): bool {
        return Scrub_Bounds::is_json_text( $text ) || Scrub_Bounds::is_serialized_array( $text );
    }

    private static function walk( $value, bool $record, array $values, string $path, int $depth, array &$paths, string $named = '' ) {
        if ( is_string( $value ) ) {
            return self::text( $value, $record, $values, $path, $depth, $paths, $named );
        }
        if ( ! is_array( $value ) && ! is_object( $value ) ) {
            return $value;
        }
        Scrub_Bounds::spend();
        if ( $depth >= self::MAX_DEPTH ) {
            $paths[] = '' === $path ? '(value)' : $path;
            return self::MASK;
        }
        if ( is_object( $value ) && ! Scrub_Bounds::is_plain_object( $value ) ) {
            $before = count( $paths );
            $masked = self::walk( Scrub_Bounds::json_form( $value ), $record, $values, $path, $depth, $paths, $named );
            return count( $paths ) > $before ? $masked : $value;
        }
        $names   = self::pair_names( $value );
        $pair    = array() !== array_filter( $names, array( self::class, 'is_secret_key' ) );
        $parent  = '' !== $named ? $named : (string) substr( $path, (int) strrpos( '.' . $path, '.' ) );
        $pair_name = $names[0] ?? null;
        $changes = array();
        foreach ( $value as $key => $item ) {
            $at     = '' === $path ? (string) $key : $path . '.' . $key;
            $before = count( $paths );
            $own    = self::own_mask( $key, $item, $depth );
            if ( null !== $own ) {
                $paths[] = $at;
                $masked  = $own;
            } elseif ( ( is_string( $key ) && self::is_secret_member( $key, $parent ) ) || ( $pair && in_array( $key, self::PAIR_VALUES, true ) ) ) {
                $masked = $record ? self::mask_whole( $item, $at, $paths ) : self::mask_leaves( $item, $at, $depth + 1, $paths, $values );
            } else {
                $named_by = null !== $pair_name && in_array( $key, self::PAIR_VALUES, true ) ? $pair_name : '';
                $masked   = self::walk( $item, $record, $values, $at, $depth + 1, $paths, $named_by );
            }
            if ( count( $paths ) > $before ) {
                $changes[ $key ] = $masked;
            }
        }
        return Scrub_Bounds::rebuilt( $value, $changes );
    }

    private static function own_mask( $key, $item, int $depth ): ?string {
        if ( null === self::$scrub || null === self::$scrub['own'] || ( self::$scrub['texts'] > 0 && ! self::$scrub['own_in_text'] ) ) {
            return null;
        }
        return ( self::$scrub['own'] )( $key, $item, $depth );
    }

    private static function own_names( string $name, string $text, int $depth ): bool {
        return null !== self::$scrub && self::$scrub['own_in_text'] && null !== self::own_mask( $name, $text, $depth );
    }

    private static function walk_text( $decoded, bool $record, array $values, string $path, int $depth, array &$paths, string $named ) {
        ++self::$scrub['texts'];
        $masked = self::walk( $decoded, $record, $values, $path, $depth, $paths, $named );
        --self::$scrub['texts'];
        return $masked;
    }

    private static function text( string $value, bool $record, array $values, string $path, int $depth, array &$paths, string $named = '' ): string {
        Scrub_Bounds::spend();
        if ( array() === $values && ! self::may_hold_secret( $value ) ) {
            return $value;
        }
        $here = '' === $path ? '(value)' : $path;
        if ( Scrub_Bounds::is_serialized_array( $value ) || Scrub_Bounds::is_serialized_object( $value ) ) {
            list( $status, $data ) = Scrub_Bounds::read( $value, $depth );
            if ( Scrub_Bounds::READ === $status ) {
                return self::serialized_text( $value, $data, $record, $values, $path, $depth, $paths, $named );
            }
            return self::unproven( $value, $status, $record, $values, $path, $depth, $paths, $named );
        }
        $masked = self::plain( $value, $values );
        if ( $masked !== $value ) {
            $paths[] = $here;
            $value   = $masked;
        }
        if ( ! Scrub_Bounds::is_json_text( $value ) ) {
            return $value;
        }
        list( $status, $decoded ) = Scrub_Bounds::read( $value, $depth );
        if ( Scrub_Bounds::READ === $status ) {
            return self::json_text( $value, $decoded, $record, $values, $path, $depth, $paths, $named );
        }
        return self::unproven( $value, $status, $record, $values, $path, $depth, $paths, $named );
    }

    private static function unproven( string $text, string $status, bool $record, array $values, string $path, int $depth, array &$paths, string $named = '' ): string {
        $here = '' === $path ? '(value)' : $path;
        if ( Scrub_Bounds::UNREADABLE !== $status || ( Scrub_Bounds::holds_member( $text ) && self::raw_holds_secret( $text, $record, $values, $path, $depth, $named ) ) ) {
            $paths[] = $here;
            return self::MASK;
        }
        $masked = self::plain( $text, $values );
        if ( $masked !== $text ) {
            $paths[] = $here;
        }
        return $masked;
    }

    private static function raw_holds_secret( string $text, bool $record, array $values, string $path, int $depth, string $named = '' ): bool {
        $strings = Scrub_Bounds::strings_in( $text );
        if ( null === $strings ) {
            return true;
        }
        $keys    = false;
        $parents = array( '' !== $named ? $named : (string) substr( $path, (int) strrpos( '.' . $path, '.' ) ) );
        foreach ( $strings as $string ) {
            if ( self::is_secret_key( $string ) || self::own_names( $string, $text, $depth ) ) {
                return true;
            }
            $lc = Ascii::lower( $string );
            if ( 'key' === $lc || 'code' === $lc ) {
                $keys = true;
            } elseif ( false !== strpos( $lc, 'licen' ) || false !== strpos( $lc, 'purchase' ) ) {
                $parents[] = $string;
            }
            $found = array();
            self::text( $string, $record, $values, $path, $depth + 1, $found );
            if ( array() !== $found ) {
                return true;
            }
        }
        foreach ( $keys ? $parents : array() as $parent ) {
            if ( Credential_Names::is_parent_key( 'key', $parent ) ) {
                return true;
            }
        }
        return false;
    }

    private static function plain( string $value, array $values ): string {
        $masked = array() === $values ? $value : str_replace( $values, self::MASK, $value );
        $masked = self::url_queries( $masked );
        $shaped = Secret_Shapes::redact( $masked );
        return null === $shaped ? self::MASK : $shaped;
    }

    private static function json_text( string $text, $decoded, bool $record, array $values, string $path, int $depth, array &$paths, string $named = '' ): string {
        $found = array();
        self::walk_text( $decoded, $record, $values, $path, $depth + 1, $found, $named );
        if ( array() === $found ) {
            return $text;
        }
        $before  = count( $paths );
        $scanner = new Nested_Secrets_Json( $text, $record, $values, $path, $depth, $paths, $named );
        $scanned = $scanner->scrubbed();
        list( $status, $again ) = Scrub_Bounds::read( $scanned, $depth );
        $left                   = array();
        if ( Scrub_Bounds::READ === $status ) {
            self::walk_text( $again, $record, $values, $path, $depth + 1, $left, $named );
        }
        if ( Scrub_Bounds::READ === $status && array() === $left ) {
            return $scanned;
        }
        array_splice( $paths, $before );
        $paths[] = '' === $path ? '(value)' : $path;
        return self::MASK;
    }

    private static function serialized_text( string $text, array $data, bool $record, array $values, string $path, int $depth, array &$paths, string $named = '' ): string {
        $before = count( $paths );
        $masked = self::walk_text( $data, $record, $values, $path, $depth + 1, $paths, $named );
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- written back in the form it was read in.
        return count( $paths ) > $before ? serialize( $masked ) : $text;
    }

    private static function url_queries( string $text ): string {
        if ( false === strpos( $text, '://' ) ) {
            return $text;
        }
        $masked = preg_replace_callback(
            self::QUERY_PARAMETER,
            static function ( array $match ): string {
                return self::is_secret_query_name( $match[2] ) && self::MASK !== $match[3] ? $match[1] . $match[2] . '=' . self::MASK : $match[0];
            },
            $text
        );
        return is_string( $masked ) ? $masked : self::MASK;
    }

    public static function is_secret_query_name( string $name ): bool {
        return self::is_secret_key( false === strpbrk( $name, '%+' ) ? $name : urldecode( $name ) );
    }

    private static function mask_whole( $value, string $path, array &$paths ) {
        if ( array() === $value || self::holds_nothing( $value ) || self::is_mask( $value ) ) {
            return $value;
        }
        $paths[] = $path;
        return self::MASK;
    }

    private static function mask_leaves( $value, string $path, int $depth, array &$paths, array $values = array() ) {
        Scrub_Bounds::spend();
        if ( self::holds_nothing( $value ) || self::is_mask( $value ) ) {
            return $value;
        }
        if ( is_string( $value ) || is_int( $value ) || is_float( $value ) ) {
            $paths[] = $path;
            return self::MASK;
        }
        if ( ! is_array( $value ) && ( ! is_object( $value ) || ! Scrub_Bounds::is_plain_object( $value ) ) ) {
            return is_object( $value ) ? self::mask_whole( $value, $path, $paths ) : $value;
        }
        if ( $depth >= self::MAX_DEPTH ) {
            $paths[] = $path;
            return self::MASK;
        }
        $only_value = is_array( $value ) ? array_key_exists( 'value', $value ) : property_exists( $value, 'value' );
        $parent     = (string) substr( $path, (int) strrpos( '.' . $path, '.' ) );
        $changes    = array();
        foreach ( $value as $key => $item ) {
            $at     = $path . '.' . $key;
            $before = count( $paths );
            if ( $only_value && 'value' !== $key && ! ( is_string( $key ) && self::is_secret_member( $key, $parent ) ) ) {
                $masked = self::walk( $item, false, $values, $at, $depth + 1, $paths );
            } else {
                $masked = self::mask_leaves( $item, $at, $depth + 1, $paths, $values );
            }
            if ( count( $paths ) > $before ) {
                $changes[ $key ] = $masked;
            }
        }
        return Scrub_Bounds::rebuilt( $value, $changes );
    }

    public static function holds_nothing( $value ): bool {
        if ( null === $value || is_bool( $value ) || '' === $value ) {
            return true;
        }
        if ( is_int( $value ) ) {
            return 0 === $value || 1 === $value;
        }
        return is_string( $value ) && in_array( Ascii::lower( trim( $value ) ), self::FLAGS, true );
    }

    private static function is_mask( $value ): bool {
        return is_string( $value ) && 0 === strcasecmp( $value, self::MASK );
    }

    const PAIR_VALUES = array( 'value', 'display_value' );

    private static function pair_names( $value ): array {
        $item = (array) $value;
        if ( ! array_key_exists( 'value', $item ) ) {
            return array();
        }
        $names = array();
        foreach ( array( 'key', 'name' ) as $field ) {
            $name = $item[ $field ] ?? null;
            $name = is_object( $name ) ? Scrub_Bounds::json_form( $name ) : $name;
            if ( is_string( $name ) && '' !== $name ) {
                $names[] = $name;
            }
        }
        return $names;
    }

    private static function placeholder_in( $value, string $path, int $depth ): ?string {
        Scrub_Bounds::spend();
        if ( is_string( $value ) ) {
            if ( false === strpos( $value, 'REDACTED' ) && ! ( false !== strpos( $value, '\\u' ) && Scrub_Bounds::is_json_text( $value ) ) ) {
                return null;
            }
            $here = '' === $path ? '(value)' : $path;
            if ( self::MASK === trim( $value ) ) {
                return $here;
            }
            list( $status, $decoded ) = Scrub_Bounds::read( $value, $depth );
            if ( Scrub_Bounds::READ === $status && is_array( $decoded ) ) {
                $found = self::placeholder_in( $decoded, $path, $depth + 1 );
                if ( null !== $found ) {
                    return $found;
                }
            } elseif ( ( Scrub_Bounds::LOSSY === $status || Scrub_Bounds::BOUND === $status || ( Scrub_Bounds::UNREADABLE === $status && Scrub_Bounds::holds_member( $value ) ) ) && self::spells_mask( $value ) ) {
                return $here;
            }
            return self::holds_placed_mask( $value ) ? $here : null;
        }
        if ( ! is_array( $value ) && ! $value instanceof \stdClass ) {
            return null;
        }
        if ( $depth >= self::MAX_DEPTH ) {
            return self::UNCHECKABLE;
        }
        foreach ( $value as $key => $item ) {
            $found = self::placeholder_in( $item, '' === $path ? (string) $key : $path . '.' . $key, $depth + 1 );
            if ( null !== $found ) {
                return $found;
            }
        }
        return null;
    }

    private static function spells_mask( string $text ): bool {
        $strings = Scrub_Bounds::strings_in( $text );
        if ( false !== strpos( $text, self::MASK ) || null === $strings ) {
            return true;
        }
        foreach ( $strings as $string ) {
            if ( false !== strpos( $string, self::MASK ) ) {
                return true;
            }
        }
        return false;
    }

    private static function filtered(): array {
        if ( ! function_exists( 'apply_filters' ) ) {
            return array();
        }
        $extra = \apply_filters( self::FILTER, array() );
        if ( ! is_array( $extra ) ) {
            return array();
        }
        $names = array();
        foreach ( $extra as $name ) {
            if ( is_string( $name ) ) {
                $words = Credential_Names::words( $name );
                if ( array() !== $words ) {
                    $names[] = implode( '_', $words );
                }
            }
        }
        return $names;
    }

    private static function ends_with( string $text, string $end ): bool {
        return strlen( $text ) >= strlen( $end ) && substr( $text, -strlen( $end ) ) === $end;
    }

    private static function may_hold_secret( string $text ): bool {
        return false !== strpos( $text, '://' ) || Scrub_Bounds::is_json_text( $text ) || Scrub_Bounds::is_serialized_array( $text ) || Scrub_Bounds::is_serialized_object( $text ) || Secret_Shapes::may_match( $text );
    }

    public static function json_member_text( string $value, bool $record, array $values, string $path, int $depth, array &$paths ): string {
        return self::text( $value, $record, $values, $path, $depth, $paths );
    }
}
