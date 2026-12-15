<?php

namespace Easy_MCP_AI\Tools\Custom_Post_Type_UI;

use Easy_MCP_AI\Drafts\Draft_Mode;
use Easy_MCP_AI\Drafts\Strict_Ceiling;
use Easy_MCP_AI\Drafts\Strict_Refusal;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Delete_Outcome;
use Easy_MCP_AI\Tools\Hidden_Post_Types;
use Easy_MCP_AI\Tools\Post_Type_Rest_Base;
use Easy_MCP_AI\Tools\Registration_Slug;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Cptui_Definitions {

    const GROUP = 'custom-post-type-ui';

    const LOCK = 'easy_mcp_ai_cptui_lock_';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const KINDS = array(
        'post_type' => array(
            'reader'   => 'cptui_get_post_type_data',
            'option'   => 'cptui_post_types',
            'save'     => 'cptui_update_post_type',
            'delete'   => 'cptui_delete_post_type',
            'reserved' => 'cptui_reserved_post_types',
            'main'     => 'cpt_custom_post_type',
            'labels'   => 'cpt_labels',
            'status'   => 'cpt_type_status',
            'original' => 'cpt_original',
            'override' => 'cptui_post_types_override',
            'pre_save' => 'cptui_pre_save_post_type',
            'storage'  => array( 'cptui_post_type_update_save', 'cptui_post_type_delete_type', 'cptui_get_post_type_data' ),
        ),
        'taxonomy'  => array(
            'reader'   => 'cptui_get_taxonomy_data',
            'option'   => 'cptui_taxonomies',
            'save'     => 'cptui_update_taxonomy',
            'delete'   => 'cptui_delete_taxonomy',
            'reserved' => 'cptui_reserved_taxonomies',
            'main'     => 'cpt_custom_tax',
            'labels'   => 'cpt_tax_labels',
            'status'   => 'cpt_tax_status',
            'original' => 'tax_original',
            'override' => 'cptui_taxonomies_override',
            'pre_save' => 'cptui_pre_save_taxonomy',
            'storage'  => array( 'cptui_taxonomy_update_save', 'cptui_taxonomy_delete_tax', 'cptui_get_taxonomy_data' ),
        ),
    );

    const BOOLEANS = array(
        'post_type' => array(
            'public'              => true,
            'publicly_queryable'  => true,
            'show_ui'             => true,
            'show_in_nav_menus'   => true,
            'delete_with_user'    => false,
            'show_in_rest'        => true,
            'has_archive'         => false,
            'exclude_from_search' => false,
            'hierarchical'        => false,
            'can_export'          => false,
            'rewrite'             => true,
            'rewrite_withfront'   => true,
            'query_var'           => true,
            'show_in_menu'        => true,
        ),
        'taxonomy'  => array(
            'public'               => true,
            'publicly_queryable'   => true,
            'hierarchical'         => false,
            'show_ui'              => true,
            'show_in_menu'         => true,
            'show_in_nav_menus'    => true,
            'query_var'            => true,
            'rewrite'              => true,
            'rewrite_withfront'    => true,
            'rewrite_hierarchical' => false,
            'show_admin_column'    => false,
            'show_in_rest'         => true,
            'show_tagcloud'        => false,
            'show_in_quick_edit'   => false,
            'sort'                 => false,
        ),
    );

    const TEXTS = array(
        'post_type' => array(
            'label'               => '',
            'singular_label'      => '',
            'description'         => '',
            'rest_base'           => '',
            'rest_namespace'      => '',
            'has_archive_string'  => '',
            'capability_type'     => 'post',
            'rewrite_slug'        => '',
            'query_var_slug'      => '',
            'menu_position'       => '',
            'show_in_menu_string' => '',
            'menu_icon'           => '',
            'custom_supports'     => '',
            'enter_title_here'    => '',
        ),
        'taxonomy'  => array(
            'label'          => '',
            'singular_label' => '',
            'description'    => '',
            'query_var_slug' => '',
            'rewrite_slug'   => '',
            'rest_base'      => '',
            'rest_namespace' => '',
            'default_term'   => '',
        ),
    );

    const CALLBACKS = array(
        'post_type' => array( 'register_meta_box_cb', 'rest_controller_class' ),
        'taxonomy'  => array( 'rest_controller_class', 'meta_box_cb' ),
    );

    const LISTS = array(
        'post_type' => array(
            'supports'   => array( 'cpt_supports', 'supports' ),
            'taxonomies' => array( 'cpt_addon_taxes', 'taxonomies' ),
        ),
        'taxonomy'  => array(
            'post_types' => array( 'cpt_post_types', 'object_types' ),
        ),
    );

    const ERROR_HOOK = 'cptui_custom_error_message';

    const ERROR_MESSAGES = array( 'cptui_slug_has_quotes', 'cptui_slug_matches_post_type', 'cptui_slug_matches_page', 'cptui_slug_matches_taxonomy', 'cptui_empty_cpt_on_taxonomy' );

    const DEFAULT_SUPPORTS = array( 'title', 'editor', 'thumbnail' );

    const SUPPORTS = array( 'title', 'editor', 'thumbnail', 'excerpt', 'trackbacks', 'custom-fields', 'comments', 'revisions', 'author', 'page-attributes', 'post-formats', 'none' );

    const LABELS = array(
        'post_type' => array( 'menu_name', 'all_items', 'add_new', 'add_new_item', 'edit_item', 'new_item', 'view_item', 'view_items', 'search_items', 'not_found', 'not_found_in_trash', 'parent', 'featured_image', 'set_featured_image', 'remove_featured_image', 'use_featured_image', 'archives', 'insert_into_item', 'uploaded_to_this_item', 'filter_items_list', 'filter_by_date', 'items_list_navigation', 'items_list', 'attributes', 'name_admin_bar', 'item_published', 'item_published_privately', 'item_reverted_to_draft', 'item_trashed', 'item_scheduled', 'item_updated', 'template_name' ),
        'taxonomy'  => array( 'menu_name', 'all_items', 'edit_item', 'view_item', 'update_item', 'add_new_item', 'new_item_name', 'parent_item', 'parent_item_colon', 'search_items', 'popular_items', 'separate_items_with_commas', 'add_or_remove_items', 'choose_from_most_used', 'not_found', 'no_terms', 'filter_by_item', 'items_list_navigation', 'items_list', 'back_to_items', 'name_field_description', 'parent_field_description', 'slug_field_description', 'desc_field_description', 'template_name' ),
    );

    const PARENT_LABEL = 'parent';

    const EMPTY_DEFAULTED = array(
        'post_type' => array( 'publicly_queryable', 'exclude_from_search', 'show_in_nav_menus', 'delete_with_user', 'can_export' ),
        'taxonomy'  => array( 'public', 'publicly_queryable', 'show_in_menu', 'show_in_nav_menus', 'show_tagcloud' ),
    );

    const UNSLASHED = array(
        'post_type' => array( 'label', 'singular_label' ),
        'taxonomy'  => array( 'label', 'singular_label', 'description' ),
    );

    const SETTING_DESCRIPTIONS = array(
        'public'               => 'Visible on the front end and in the admin.',
        'publicly_queryable'   => 'Front-end queries and URLs reach its items.',
        'show_ui'              => 'Has admin screens.',
        'show_in_nav_menus'    => 'Selectable in Appearance > Menus.',
        'delete_with_user'     => 'Delete a user\'s items with the user.',
        'show_in_rest'         => 'Shown in the REST API and the block editor. Off, the CPT tools still reach a public post type that has admin screens.',
        'has_archive'          => 'Has an archive page.',
        'exclude_from_search'  => 'Left out of front-end search.',
        'hierarchical'         => 'Items can have parents.',
        'can_export'           => 'Included in Tools > Export.',
        'rewrite'              => 'Has pretty URLs.',
        'rewrite_withfront'    => 'URLs start with the front base of the permalink structure.',
        'rewrite_hierarchical' => 'URLs include the parent terms.',
        'query_var'            => 'Queryable by its query var.',
        'show_in_menu'         => 'Shown in the admin menu.',
        'show_admin_column'    => 'A column on the list screens of its post types.',
        'show_tagcloud'        => 'Available to the Tag Cloud widget.',
        'show_in_quick_edit'   => 'In Quick Edit and Bulk Edit.',
        'sort'                 => 'Keep the order in which terms are added to an item.',
        'label'                => 'Plural name, e.g. Books.',
        'singular_label'       => 'Singular name, e.g. Book.',
        'description'          => 'Description.',
        'rest_base'            => 'REST route base; empty uses the slug.',
        'rest_namespace'       => 'REST namespace; empty uses wp/v2.',
        'has_archive_string'   => 'Archive slug; empty uses the slug.',
        'capability_type'      => 'Capability type: post, page, or a custom singular,plural pair. Decides who can edit its items.',
        'rewrite_slug'         => 'URL slug; empty uses the slug.',
        'query_var_slug'       => 'Its own query var; empty uses the slug.',
        'menu_position'        => 'Admin menu position, a number.',
        'show_in_menu_string'  => 'A parent admin menu (e.g. tools.php) to show it under, instead of a top-level entry.',
        'menu_icon'            => 'A dashicon class (dashicons-book) or an image URL.',
        'custom_supports'      => 'Further supports, comma-separated.',
        'enter_title_here'     => 'Placeholder of the title field.',
        'default_term'         => 'Default term: name, slug and description, comma-separated.',
        'supports'             => 'Editor features.',
        'taxonomies'           => 'Registered taxonomies attached to it.',
        'post_types'           => 'Registered post types it is attached to; at least one.',
        'labels'               => 'Label texts by key.',
    );

    public static function setting_properties( string $kind ): array {
        $properties = array();
        foreach ( array_keys( self::BOOLEANS[ $kind ] ) as $key ) {
            $properties[ $key ] = array(
                'type'        => 'boolean',
                'description' => self::SETTING_DESCRIPTIONS[ $key ],
            );
        }
        foreach ( array_keys( self::TEXTS[ $kind ] ) as $key ) {
            $properties[ $key ] = array(
                'type'        => 'string',
                'description' => self::SETTING_DESCRIPTIONS[ $key ],
            );
        }
        if ( 'post_type' === $kind ) {
            $properties['description']['description'] = 'Description, as HTML: stored as sent once WordPress\'s post filter (wp_kses_post), which Custom Post Type UI applies, would keep it unchanged, so send & as &amp;.';
        }
        foreach ( array_keys( self::LISTS[ $kind ] ) as $key ) {
            $properties[ $key ] = array(
                'type'        => 'array',
                'description' => self::SETTING_DESCRIPTIONS[ $key ],
                'items'       => 'supports' === $key
                    ? array( 'type' => 'string', 'enum' => self::SUPPORTS )
                    : array( 'type' => 'string' ),
            );
        }
        $labels = array();
        foreach ( self::LABELS[ $kind ] as $key ) {
            $labels[ $key ] = array( 'type' => 'string' );
        }
        $properties['labels'] = array(
            'type'        => 'object',
            'description' => self::SETTING_DESCRIPTIONS['labels'],
            'properties'  => $labels,
        );
        return $properties;
    }

    public static function require_available(): void {
        foreach ( self::KINDS as $kind ) {
            foreach ( array( $kind['reader'], $kind['save'], $kind['delete'] ) as $function ) {
                if ( ! \function_exists( $function ) ) {
                    throw Detailed_Runtime_Error::for_validation( sprintf( 'Custom Post Type UI is not active, or this version lacks %s(). Activate Custom Post Type UI 1.19 or later.', $function ) );
                }
            }
        }
        $screen_cap = \apply_filters( 'cptui_required_capabilities', 'manage_options' );
        if ( is_string( $screen_cap ) && '' !== $screen_cap && ! \current_user_can( $screen_cap ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'Custom Post Type UI\'s screens require the %s capability on this site, which this account lacks.', $screen_cap ) );
        }
    }

    public static function require_own_storage( string $kind ): void {
        $hooked = array_values( array_filter( self::KINDS[ $kind ]['storage'], static fn( string $hook ): bool => false !== \has_filter( $hook ) ) );
        if ( array() !== $hooked ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'Another plugin stores Custom Post Type UI\'s definitions on this site (it hooks %s), such as CPT UI Extended or Pro. These tools write only CPT UI\'s own option, so they do not change definitions here; use CPT UI\'s screens. Nothing was changed.', implode( ', ', $hooked ) ) );
        }
    }

    public static function require_keeps_addon_settings( string $kind, array $entry ): void {
        $own   = array_merge( array( 'name', 'labels' ), array_keys( self::BOOLEANS[ $kind ] ), array_keys( self::TEXTS[ $kind ] ), self::CALLBACKS[ $kind ], array_column( self::LISTS[ $kind ], 1 ) );
        $added = array_values( array_diff( array_map( 'strval', array_keys( $entry ) ), $own ) );
        if ( array() === $added || false !== \has_filter( self::KINDS[ $kind ]['pre_save'] ) ) {
            return;
        }
        throw Detailed_Runtime_Error::for_validation(
            sprintf(
                'This %1$s holds settings another plugin added (%2$s), and no active plugin keeps them: Custom Post Type UI would remove them on any save, its own screen\'s too. Activate the plugin that added them (WPGraphQL adds show_in_graphql), then try again. Nothing was changed.',
                Registration_Slug::label( $kind ),
                implode( ', ', $added )
            )
        );
    }

    public static function require_current_form( string $kind, string $slug, array $entry, ?array $changes ): void {
        $label = Registration_Slug::label( $kind );
        if ( strtolower( $slug ) !== $slug ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'The %1$s "%2$s" was stored by an older Custom Post Type UI with capital letters in its slug; CPT UI renames it to "%3$s" on any save and finds no "%2$s" to delete. Change it in Custom Post Type UI. Nothing was changed.', $label, $slug, strtolower( $slug ) ) );
        }
        if ( null === $changes ) {
            return;
        }
        $missing = array();
        $empty   = array();
        foreach ( array_keys( self::BOOLEANS[ $kind ] ) as $key ) {
            if ( array_key_exists( $key, $changes ) ) {
                continue;
            }
            if ( ! array_key_exists( $key, $entry ) ) {
                $missing[] = $key;
            } elseif ( in_array( $key, self::EMPTY_DEFAULTED[ $kind ], true ) && 'false' !== $entry[ $key ] && ! self::truthy( $entry[ $key ] ) ) {
                $empty[] = $key;
            }
        }
        if ( array() !== $missing ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'This %1$s was stored by an older Custom Post Type UI without %2$s; a save would store each as false. Send each of them (true or false) with this call. Nothing was changed.', $label, implode( ', ', $missing ) ) );
        }
        if ( array() !== $empty ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'This %1$s holds %2$s empty, not as true or false (as an import may leave it); CPT UI registers it by its default, but a save would store each as false. Send each of them (true or false) with this call. Nothing was changed.', $label, implode( ', ', $empty ) ) );
        }
    }

    public static function stored( string $kind ): array {
        $data = \call_user_func( self::KINDS[ $kind ]['reader'] );
        if ( ! is_array( $data ) ) {
            return array();
        }
        return array_filter( $data, 'is_array' );
    }

    const UNREAD_WRITE = 'Refused: %s, so a save could write over them. Nothing was changed. Try again.';

    const UNREAD_READ = 'Refused: %s, so what Custom Post Type UI holds is unknown. Try again.';

    public static function known( string $kind, string $format ): array {
        $option = self::KINDS[ $kind ]['option'];
        $hook   = self::KINDS[ $kind ]['reader'];
        $given   = array();
        $capture = static function ( $value ) use ( &$given ) {
            $given = $value;
            return $value;
        };
        \add_filter( $hook, $capture, PHP_INT_MIN );
        try {
            $now = self::stored( $kind );
        } finally {
            \remove_filter( $hook, $capture, PHP_INT_MIN );
        }
        $row = Delete_Outcome::stored_option( $option );
        if ( null === $row ) {
            throw Detailed_Runtime_Error::fitted( sprintf( $format, sprintf( 'the stored %s could not be read from the database', self::plural( $kind ) ) ) );
        }
        $none = array() === self::definitions_in( $given ) || array() === self::definitions_in( \get_option( $option, array() ) );
        if ( $none && $row[0] && array() !== self::definitions_in( $row[1] ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( $format, sprintf( 'WordPress read the stored %s as none while the database holds some (a failed read, a cache, or a filter answering reads of the option)', self::plural( $kind ) ) ) );
        }
        return $now;
    }

    private static function definitions_in( $value ): array {
        return is_array( $value ) ? array_filter( $value, 'is_array' ) : array();
    }

    private static function pinned( string $kind, array $basis, callable $call ) {
        $option = self::KINDS[ $kind ]['option'];
        $row    = Delete_Outcome::stored_option( $option );
        if ( null === $row ) {
            throw Detailed_Runtime_Error::fitted( sprintf( self::UNREAD_WRITE, sprintf( 'the stored %s could not be read from the database', self::plural( $kind ) ) ) );
        }
        $value = $row[0] ? $row[1] : array();
        if ( ! self::same( self::definitions_in( $value ), $basis ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Refused: the stored %1$s in the database differ from the ones WordPress read (another request saved them, or a cache or filter answers reads of the option), so a save could write over them. Nothing was changed. Read the %1$s again and send the change once more; refused again with no other save in between, a cache or filter answers reads of the option differently from the database.', self::plural( $kind ) ) );
        }
        if ( array() === $basis ) {
            return $call();
        }
        $site    = \get_current_blog_id();
        $answer  = static function ( $pre, $name = '' ) use ( $option, $value, $site ) {
            return $option === $name && \get_current_blog_id() === $site ? $value : $pre;
        };
        $release = static function ( $name ) use ( $option, $answer, $site, &$release ): void {
            if ( $option === $name && \get_current_blog_id() === $site ) {
                \remove_filter( 'pre_option_' . $option, $answer, PHP_INT_MAX );
                \remove_filter( 'pre_option', $answer, PHP_INT_MAX );
                \remove_action( 'update_option', $release, PHP_INT_MIN );
            }
        };
        \add_filter( 'pre_option_' . $option, $answer, PHP_INT_MAX, 2 );
        \add_filter( 'pre_option', $answer, PHP_INT_MAX, 2 );
        \add_action( 'update_option', $release, PHP_INT_MIN, 1 );
        try {
            return $call();
        } finally {
            $release( $option );
        }
    }

    public static function require_definition( string $kind, $slug, ?array $stored = null ): array {
        if ( ! is_string( $slug ) || '' === $slug ) {
            throw Detailed_Runtime_Error::for_validation( 'slug is required: the slug of a post type or taxonomy Custom Post Type UI holds.' );
        }
        $stored = $stored ?? self::known( $kind, self::UNREAD_READ );
        if ( ! isset( $stored[ $slug ] ) ) {
            $why = Registration_Slug::is_registered( $kind, $slug )
                ? sprintf( ' A %s of that name is registered, but by code or another plugin, not by CPT UI.', Registration_Slug::label( $kind ) )
                : '';
            throw Detailed_Runtime_Error::for_validation( sprintf( 'Custom Post Type UI holds no %1$s named "%2$s".%3$s Nothing was changed.', Registration_Slug::label( $kind ), $slug, $why ) );
        }
        return $stored[ $slug ];
    }

    public static function present( string $kind, string $slug, array $entry ): array {
        $settings = array();
        foreach ( array_keys( self::BOOLEANS[ $kind ] ) as $key ) {
            $settings[ $key ] = isset( $entry[ $key ] ) ? self::truthy( $entry[ $key ] ) : null;
        }
        foreach ( array_keys( self::TEXTS[ $kind ] ) as $key ) {
            $settings[ $key ] = self::is_html( $kind, $key ) ? (string) ( $entry[ $key ] ?? '' ) : self::decoded( $entry[ $key ] ?? '' );
        }
        foreach ( self::LISTS[ $kind ] as $argument => $field ) {
            $settings[ $argument ] = array_values( array_map( 'strval', (array) ( $entry[ $field[1] ] ?? array() ) ) );
        }
        $labels = array();
        foreach ( (array) ( $entry['labels'] ?? array() ) as $key => $value ) {
            if ( in_array( $key, self::LABELS[ $kind ], true ) && is_scalar( $value ) ) {
                $labels[ $key ] = self::decoded( $value );
            }
        }
        $colon = $entry['labels']['parent_item_colon'] ?? null;
        if ( 'post_type' === $kind && ! isset( $labels[ self::PARENT_LABEL ] ) && is_scalar( $colon ) ) {
            $labels[ self::PARENT_LABEL ] = self::decoded( $colon );
        }
        $settings['labels'] = $labels;

        $callbacks = array();
        foreach ( self::CALLBACKS[ $kind ] as $key ) {
            $callbacks[ $key ] = self::decoded( $entry[ $key ] ?? '' );
        }

        $definition = array(
            'slug'       => $slug,
            'settings'   => $settings,
            'code_names' => $callbacks,
            'registered' => Registration_Slug::is_registered( $kind, $slug ),
        );
        if ( 'post_type' === $kind ) {
            $definition['content_tools'] = self::content_tools( $slug );
        }
        return $definition;
    }

    private static function content_tools( string $slug ): array {
        $object = \get_post_type_object( $slug );
        if ( ! is_object( $object ) ) {
            return array(
                'reachable' => false,
                'why'       => 'it is not registered on this request',
            );
        }
        $found = Post_Type_Rest_Base::inspect( $slug, $object );
        if ( Post_Type_Rest_Base::HIDDEN === $found['reason'] ) {
            return array( 'reachable' => true );
        }
        if ( Post_Type_Rest_Base::OK === $found['reason'] ) {
            $served = Post_Type_Rest_Base::served_type( $found['base'] );
            if ( null !== $served && $slug === (string) $served[0] ) {
                try {
                    Post_Type_Rest_Base::require_own_route( 'GET', $found['base'], '/wp/v2/' . $found['base'] );
                    return array( 'reachable' => true );
                } catch ( \InvalidArgumentException $e ) {
                    return array(
                        'reachable' => false,
                        'why'       => sprintf( 'no route of its own answers at /wp/v2/%s on this site', $found['base'] ),
                    );
                }
            }
            $why = null === $served
                ? sprintf( 'WordPress serves no route at /wp/v2/%s for it (its REST controller does not load)', $found['base'] )
                : sprintf( 'post type "%1$s" has the same REST base and WordPress serves it first (rest_base "%2$s")', $served[0], $found['base'] );
        } elseif ( Post_Type_Rest_Base::NOT_REST === $found['reason'] ) {
            $closed = Hidden_Post_Types::closed_reason( $slug, $object );
            $why    = 'it is not shown in the REST API (show_in_rest is false)' . ( '' !== $closed ? ', and the tools do not open it: ' . $closed : '' );
        } elseif ( Post_Type_Rest_Base::FOREIGN_NAMESPACE === $found['reason'] ) {
            $why = sprintf( 'its REST routes are under %s, and the item tools address only /wp/v2', $found['namespace'] );
        } elseif ( Post_Type_Rest_Base::SHARED_BASE === $found['reason'] ) {
            $why = sprintf( 'post type "%1$s" has the same REST base and WordPress serves it first (rest_base "%2$s")', $found['owner'], $found['base'] );
        } else {
            $why = sprintf( 'its REST base "%s" is not one the item tools can address safely', $found['base'] );
        }
        return array(
            'reachable' => false,
            'why'       => $why,
        );
    }

    public static function overridden( string $kind ): bool {
        $override = \apply_filters( self::KINDS[ $kind ]['override'], array() );
        return is_array( $override ) && array() !== $override;
    }

    public static function notice( string $kind ): string {
        $notice = 'WordPress registers the change from the next request, and rebuilds the rewrite rules then.';
        if ( self::overridden( $kind ) ) {
            $notice .= sprintf( ' Code on this site replaces Custom Post Type UI\'s stored %1$s (the %2$s filter), so the definition is stored but not registered.', 'taxonomy' === $kind ? 'taxonomies' : 'post types', self::KINDS[ $kind ]['override'] );
        }
        return $notice;
    }

    public static function check_changes( string $kind, array $changes ): void {
        $refusals = array();
        foreach ( $changes as $argument => $value ) {
            if ( isset( self::BOOLEANS[ $kind ][ $argument ] ) ) {
                if ( ! is_bool( $value ) ) {
                    $refusals[] = sprintf( '%s must be true or false.', $argument );
                }
            } elseif ( isset( self::TEXTS[ $kind ][ $argument ] ) ) {
                $why = is_string( $value ) ? self::text_refusal( $kind, $argument, $value ) : 'must be text';
                if ( null === $why && in_array( $argument, array( 'label', 'singular_label' ), true ) && in_array( $value, array( '', '0' ), true ) ) {
                    $why = 'must not be empty or 0 (Custom Post Type UI stores a name made from the slug in its place)';
                }
                if ( null !== $why ) {
                    $refusals[] = $argument . ' ' . $why . '.';
                }
            } elseif ( isset( self::LISTS[ $kind ][ $argument ] ) ) {
                $why = self::list_refusal( $kind, $argument, $value );
                if ( null !== $why ) {
                    $refusals[] = $why;
                }
            } elseif ( 'labels' === $argument ) {
                foreach ( self::label_refusals( $kind, $value ) as $why ) {
                    $refusals[] = $why;
                }
            }
        }
        if ( array() !== $refusals ) {
            throw Detailed_Runtime_Error::for_validation( implode( ' ', $refusals ) . ' Nothing was changed.' );
        }
    }

    private static function text_refusal( string $kind, string $argument, string $value ): ?string {
        $html = self::is_html( $kind, $argument );
        if ( ! $html && trim( $value ) !== $value ) {
            return 'must not start or end with white space (Custom Post Type UI trims it)';
        }
        if ( ! $html && preg_match( '/[\x00-\x1F\x7F]/', $value ) ) {
            return 'must not hold line breaks or other control characters';
        }
        if ( ! $html && preg_match( '/&(#\d+|#x[0-9a-f]+|[a-z][a-z0-9]*);/i', $value ) ) {
            return 'must not hold an HTML entity such as &amp;: send the character itself';
        }
        if ( in_array( $argument, array( 'label', 'singular_label' ), true ) ) {
            if ( false !== strpos( $value, '"' ) ) {
                return 'must not hold " (Custom Post Type UI removes it from labels)';
            }
            if ( \PHP_VERSION_ID < 80100 && false !== strpos( $value, "'" ) ) {
                return 'must not hold \' on this server\'s PHP (below 8.1, Custom Post Type UI stores it in a label as the text &#39;)';
            }
        }
        if ( 'rewrite_slug' === $argument && preg_match( '/[\'"]/', $value ) ) {
            return 'must not hold quotes (Custom Post Type UI refuses them)';
        }
        if ( 'description' === $argument ) {
            if ( 'post_type' === $kind && '0' === $value ) {
                return 'must not be 0 (Custom Post Type UI stores an empty description in its place)';
            }
            if ( 'post_type' === $kind && \wp_kses_post( $value ) !== $value ) {
                return sprintf( 'would be stored as %s: WordPress\'s post filter (wp_kses_post), which Custom Post Type UI applies, changes it, so send that', \wp_json_encode( \wp_kses_post( $value ) ) );
            }
        }
        return null;
    }

    private static function list_refusal( string $kind, string $argument, $value ): ?string {
        if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
            return sprintf( '%s must be a list.', $argument );
        }
        foreach ( $value as $item ) {
            if ( ! is_string( $item ) || '' === $item ) {
                return sprintf( '%s must be a list of names.', $argument );
            }
            if ( 'supports' === $argument && ! in_array( $item, self::SUPPORTS, true ) ) {
                return sprintf( 'supports takes %1$s, not "%2$s" (put other features in custom_supports).', implode( ', ', self::SUPPORTS ), $item );
            }
            if ( 'taxonomies' === $argument && ! \taxonomy_exists( $item ) ) {
                return sprintf( 'taxonomies names "%s", which is not a registered taxonomy.', $item );
            }
            if ( 'post_types' === $argument && ! \post_type_exists( $item ) ) {
                return sprintf( 'post_types names "%s", which is not a registered post type.', $item );
            }
        }
        if ( 'post_types' === $argument && array() === $value ) {
            return 'post_types must name at least one post type: Custom Post Type UI refuses a taxonomy attached to none.';
        }
        return null;
    }

    private static function label_refusals( string $kind, $labels ): array {
        if ( ! is_array( $labels ) || ( array() !== $labels && array_values( $labels ) === $labels ) ) {
            return array( 'labels must be an object of label texts, e.g. { "menu_name": "Books" }.' );
        }
        $refusals = array();
        foreach ( $labels as $key => $value ) {
            if ( ! in_array( $key, self::LABELS[ $kind ], true ) ) {
                $refusals[] = sprintf( 'labels.%1$s is not a label Custom Post Type UI sets; it sets %2$s.', $key, implode( ', ', self::LABELS[ $kind ] ) );
                continue;
            }
            $why = is_string( $value ) ? self::text_refusal( $kind, 'label', $value ) : 'must be text';
            if ( null === $why && 'post_type' === $kind && self::PARENT_LABEL === $key && false !== strpos( $value, '\\' ) ) {
                $why = 'must not hold \\ (Custom Post Type UI removes it from the parent label it registers)';
            }
            if ( null !== $why ) {
                $refusals[] = sprintf( 'labels.%1$s %2$s.', $key, $why );
            }
        }
        return $refusals;
    }

    public static function differing( string $kind, array $entry, array $changes ): array {
        $current  = self::present( $kind, (string) ( $entry['name'] ?? '' ), $entry )['settings'];
        $differ   = array();
        foreach ( $changes as $argument => $value ) {
            if ( 'labels' === $argument ) {
                foreach ( $value as $key => $text ) {
                    if ( ( $current['labels'][ $key ] ?? '' ) !== $text ) {
                        $differ[] = 'labels.' . $key;
                    }
                }
            } elseif ( $current[ $argument ] !== $value ) {
                $differ[] = $argument;
            }
        }
        return $differ;
    }

    public static function require_strict_allows( string $slug, array $entry, ?array $after ): void {
        if ( ! Draft_Mode::strict() ) {
            return;
        }
        $merged = $entry;
        foreach ( array( 'public', 'publicly_queryable', 'exclude_from_search' ) as $key ) {
            $flag           = ( null !== $after && array_key_exists( $key, $after ) ) ? (bool) $after[ $key ] : self::truthy( $entry[ $key ] ?? null );
            $merged[ $key ] = $flag ? 'true' : 'false';
        }
        $object = \post_type_exists( $slug ) ? \get_post_type_object( $slug ) : null;
        if ( is_object( $object ) ) {
            $was_content = Strict_Ceiling::is_content_type( $slug );
            $changed     = clone $object;
            $flags_now   = self::registration_flags( $entry );
            foreach ( self::registration_flags( $merged ) as $key => $flag ) {
                if ( $flags_now[ $key ] !== $flag ) {
                    $changed->$key = $flag;
                }
            }
            $now_content = \is_post_type_viewable( $changed ) && empty( $changed->exclude_from_search );
        } else {
            $was_content = self::is_content( $entry );
            $now_content = self::is_content( $merged );
        }
        if ( null === $after ) {
            $becomes = $was_content;
            $verb    = 'delete its definition, so its published items would stop showing';
        } else {
            $becomes = ! $was_content && $now_content;
            $verb    = 'make its published items public';
        }
        if ( ! $becomes ) {
            return;
        }
        $live = self::live_count( $slug );
        if ( null === $live ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Draft mode is Strict, and the published, scheduled or private items of post type "%1$s" could not be counted (the database answered an error), so whether this call would %2$s is unknown. Nothing was changed. Try again.', $slug, $verb ) );
        }
        if ( 0 === $live ) {
            return;
        }
        throw new Strict_Refusal(
            Strict_Refusal::LEAD . ' A person changes it in Custom Post Type UI. Nothing was changed.',
            sprintf( 'Post type "%1$s" has %2$d published, scheduled or private item(s), and this call would %3$s. %4$s', $slug, $live, $verb, Strict_Refusal::SCOPE )
        );
    }

    private static function is_content( array $entry ): bool {
        $flags = self::registration_flags( $entry );
        return $flags['publicly_queryable'] && ! $flags['exclude_from_search'];
    }

    private static function registration_flags( array $entry ): array {
        $public = self::truthy( $entry['public'] ?? null );
        return array(
            'public'              => $public,
            'publicly_queryable'  => ! empty( $entry['publicly_queryable'] ) ? self::truthy( $entry['publicly_queryable'] ) : $public,
            'exclude_from_search' => ! empty( $entry['exclude_from_search'] ) ? self::truthy( $entry['exclude_from_search'] ) : ! $public,
        );
    }

    private static function live_count( string $slug ): ?int {
        global $wpdb;
        $statuses = Strict_Ceiling::live_statuses();
        $marks    = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $marks is a list of %s placeholders.
        $rows = self::rows( $wpdb->prepare( "SELECT COUNT(*) AS n FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ($marks)", array_merge( array( $slug ), $statuses ) ) );
        return isset( $rows[0]->n ) ? (int) $rows[0]->n : null;
    }

    private static function rows( $sql ): ?array {
        global $wpdb;
        if ( false === $wpdb->query( $sql ) || '' !== (string) ( $wpdb->last_error ?? '' ) ) {
            return null;
        }
        return is_array( $wpdb->last_result ) ? $wpdb->last_result : null;
    }

    public static function content_left( string $kind, string $slug ): ?array {
        global $wpdb;
        if ( 'taxonomy' === $kind ) {
            $rows = self::rows( $wpdb->prepare( "SELECT COUNT(*) AS n FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $slug ) );
            return isset( $rows[0]->n ) ? array( 'terms' => (int) $rows[0]->n ) : null;
        }
        $rows = self::rows( $wpdb->prepare( "SELECT post_status, COUNT(*) AS n FROM {$wpdb->posts} WHERE post_type = %s GROUP BY post_status", $slug ) );
        if ( null === $rows ) {
            return null;
        }
        $counts = array();
        foreach ( $rows as $row ) {
            if ( 'auto-draft' !== $row->post_status ) {
                $counts[ (string) $row->post_status ] = (int) $row->n;
            }
        }
        return $counts;
    }

    public static function save( string $kind, string $slug, array $changes, bool $is_new, array $basis ): array {
        return self::locked(
            $kind,
            static function ( callable $entering ) use ( $kind, $slug, $changes, $is_new, $basis ): array {
                return self::save_locked( $kind, $slug, $changes, $is_new, $basis, $entering );
            }
        );
    }

    private static function save_locked( string $kind, string $slug, array $changes, bool $is_new, array $basis, callable $entering ): array {
        self::require_unchanged( $kind, $slug, $basis );
        $entry  = $is_new ? array() : (array) ( $basis[ $slug ] ?? array() );
        $form   = self::form( $kind, $slug, $entry, $changes, $is_new );
        $default_term = 'taxonomy' === $kind ? 'default_term_' . $slug : '';
        $removed      = false;
        $listener     = static function () use ( &$removed ): void {
            $removed = true;
        };
        if ( '' !== $default_term ) {
            \add_action( 'delete_option_' . $default_term, $listener );
        }
        try {
            $result = self::pinned(
                $kind,
                $basis,
                static function () use ( $kind, $form, $entering ): array {
                    return self::run_save( $kind, $form, $entering );
                }
            );
        } finally {
            if ( '' !== $default_term ) {
                \remove_action( 'delete_option_' . $default_term, $listener );
            }
        }
        if ( ! in_array( $result['returned'], array( 'add_success', 'update_success' ), true ) ) {
            $why  = '' !== $result['message'] ? $result['message'] : 'it answered ' . ( is_string( $result['returned'] ) ? '"' . $result['returned'] . '"' : 'with no result' );
            $what = 'Nothing was changed.';
            if ( $removed ) {
                $what = sprintf( 'The definition was not changed, but Custom Post Type UI had already removed the option %s (the default term\'s ID).', $default_term );
            }
            throw Detailed_Runtime_Error::for_validation( sprintf( 'Custom Post Type UI refused the %1$s: %2$s %3$s', Registration_Slug::label( $kind ), $why, $what ) );
        }
        $stale = self::clear_rewrite_rules();
        return self::noting_rules(
            $stale,
            sprintf( 'Custom Post Type UI saved the %1$s "%2$s"', Registration_Slug::label( $kind ), $slug ),
            sprintf( 'the URLs of the %1$s "%2$s" may answer 404 until the permalinks are saved again (Settings > Permalinks)', Registration_Slug::label( $kind ), $slug ),
            static function () use ( $kind, $slug, $entry, $changes, $is_new ): array {
                $after = self::known( $kind, 'Custom Post Type UI answered success, but %s afterwards, so whether it stored the change is unknown. Read the definitions again.' );
                if ( ! isset( $after[ $slug ] ) ) {
                    throw Detailed_Runtime_Error::fitted( sprintf( 'Custom Post Type UI answered success but holds no %1$s named "%2$s" afterwards.', Registration_Slug::label( $kind ), $slug ) );
                }
                self::verify( $kind, $slug, $entry, $after[ $slug ], $changes, $is_new );
                return $after[ $slug ];
            }
        );
    }

    private static function clear_rewrite_rules(): string {
        for ( $attempt = 0; $attempt < 2; $attempt++ ) {
            \delete_option( 'rewrite_rules' );
            $row = Delete_Outcome::stored_option( 'rewrite_rules' );
            if ( null === $row ) {
                return 'whether the stored rewrite rules were removed could not be read from the database';
            }
            if ( ! $row[0] || empty( $row[1] ) ) {
                return '';
            }
        }
        return 'the stored rewrite rules could not be removed (deleted twice, they were still there, or rebuilt by another request that may not have seen this change)';
    }

    private static function noting_rules( string $stale, string $done, string $effect, callable $readback ) {
        if ( '' === $stale ) {
            return $readback();
        }
        try {
            $readback();
        } catch ( Detailed_Runtime_Error $e ) {
            $whole = '' !== $e->get_details() ? $e->get_details() : $e->getMessage();
            throw Detailed_Runtime_Error::fitted( sprintf( '%1$s Also, %2$s, so %3$s.', $whole, $stale, $effect ) );
        }
        throw Detailed_Runtime_Error::fitted( sprintf( '%1$s, but %2$s, so %3$s.', $done, $stale, $effect ) );
    }

    public static function delete( string $kind, string $slug, array $basis ): void {
        self::locked(
            $kind,
            static function ( callable $entering ) use ( $kind, $slug, $basis ) {
                self::require_unchanged( $kind, $slug, $basis );
                $returned = self::pinned(
                    $kind,
                    $basis,
                    static function () use ( $kind, $slug, $entering ) {
                        $entering();
                        return \call_user_func( self::KINDS[ $kind ]['delete'], array( 'name' => $slug ) );
                    }
                );
                $stale = self::clear_rewrite_rules();
                return self::noting_rules(
                    $stale,
                    sprintf( 'Custom Post Type UI deleted the %1$s "%2$s"', Registration_Slug::label( $kind ), $slug ),
                    sprintf( 'the rules may keep the URLs of the %1$s "%2$s" until the permalinks are saved again (Settings > Permalinks)', Registration_Slug::label( $kind ), $slug ),
                    static function () use ( $kind, $slug, $returned ) {
                        $left = self::known( $kind, str_replace( '%', '%%', sprintf( 'Custom Post Type UI answered %s', is_string( $returned ) ? '"' . $returned . '"' : 'nothing' ) ) . ', but %s afterwards, so whether the definition was deleted is unknown. Read the definitions again.' );
                        if ( isset( $left[ $slug ] ) ) {
                            throw Detailed_Runtime_Error::fitted( sprintf( 'Custom Post Type UI answered %1$s and still holds the %2$s "%3$s".', is_string( $returned ) ? '"' . $returned . '"' : 'nothing', Registration_Slug::label( $kind ), $slug ) );
                        }
                        return null;
                    }
                );
            }
        );
    }

    private static function locked( string $kind, callable $write ) {
        $name   = self::LOCK . $kind;
        $holder = sprintf( 'Custom Post Type UI %s write', Registration_Slug::label( $kind ) );
        $lock   = Option_Lock::acquire_waiting( $name, self::LOCK_TTL, self::LOCK_WAIT, $holder );
        try {
            $result = $write(
                static function () use ( $name, $holder, $kind, &$lock ): void {
                    $renewed = Option_Lock::renew( $name, $lock );
                    if ( '' === $renewed ) {
                        throw Detailed_Runtime_Error::fitted( sprintf( '%1$s before Custom Post Type UI was called, so nothing was changed. Read the %2$s again and send the change once more.', Option_Lock::lost_cause( $holder, self::LOCK_TTL ), self::plural( $kind ) ) );
                    }
                    $lock = $renewed;
                }
            );
            if ( ! Option_Lock::holds( $name, $lock ) ) {
                global $wpdb;
                if ( '' !== (string) ( $wpdb->last_error ?? '' ) ) {
                    throw Detailed_Runtime_Error::fitted( sprintf( 'This change was saved, but whether this call still held its lock afterwards could not be read (the database answered an error), so it may have put back a change another call made to the %1$s meanwhile. Read the %1$s again and check them.', self::plural( $kind ) ) );
                }
                throw Detailed_Runtime_Error::fitted( sprintf( 'This change was saved, but another %1$s call took this call\'s lock over after Custom Post Type UI was called (possible only after this call held it for %2$d seconds), so this save may have put back the %3$s that call had just changed. Read the %3$s again and check both changes.', $holder, self::LOCK_TTL, self::plural( $kind ) ) );
            }
            return $result;
        } finally {
            Option_Lock::release( $name, $lock );
        }
    }

    public static function require_unchanged( string $kind, string $slug, array $basis ): void {
        self::forget_cached_option( self::KINDS[ $kind ]['option'] );
        $now = self::known( $kind, self::UNREAD_WRITE );
        if ( self::same( $now, $basis ) ) {
            return;
        }
        throw Detailed_Runtime_Error::fitted( sprintf( 'Refused: the stored %1$s changed after this call read them (%2$s), so saving would put back the values read before. Nothing was changed. Read the %3$s again and send the change once more.', self::plural( $kind ), self::changed_since( $slug, $basis, $now ), Registration_Slug::label( $kind ) ) );
    }

    private static function forget_cached_option( string $option ): void {
        \wp_cache_delete( $option, 'options' );
        \wp_cache_delete( 'alloptions', 'options' );
        \wp_cache_delete( 'notoptions', 'options' );
    }

    private static function changed_since( string $slug, $read, $now ): string {
        $read  = is_array( $read ) ? $read : array();
        $now   = is_array( $now ) ? $now : array();
        $parts = array();
        foreach ( array_unique( array_merge( array_keys( $read ), array_keys( $now ) ) ) as $key ) {
            if ( self::same( $read[ $key ] ?? null, $now[ $key ] ?? null ) ) {
                continue;
            }
            if ( (string) $key !== $slug ) {
                $parts[] = (string) $key;
                continue;
            }
            $was      = is_array( $read[ $key ] ?? null ) ? $read[ $key ] : array();
            $is       = is_array( $now[ $key ] ?? null ) ? $now[ $key ] : array();
            $settings = array();
            foreach ( array_unique( array_merge( array_keys( $was ), array_keys( $is ) ) ) as $setting ) {
                if ( self::same( $was[ $setting ] ?? null, $is[ $setting ] ?? null ) ) {
                    continue;
                }
                if ( 'labels' === $setting && is_array( $was['labels'] ?? null ) && is_array( $is['labels'] ?? null ) ) {
                    foreach ( array_unique( array_merge( array_keys( $was['labels'] ), array_keys( $is['labels'] ) ) ) as $label ) {
                        if ( ! self::same( $was['labels'][ $label ] ?? null, $is['labels'][ $label ] ?? null ) ) {
                            $settings[] = 'labels.' . $label;
                        }
                    }
                    continue;
                }
                $settings[] = (string) $setting;
            }
            array_unshift( $parts, $settings ? $slug . ': ' . implode( ', ', $settings ) : $slug );
        }
        return $parts ? implode( '; ', $parts ) : 'their order';
    }

    private static function same( $a, $b ): bool {
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- compared, never stored.
        return serialize( $a ) === serialize( $b );
    }

    private static function plural( string $kind ): string {
        return 'taxonomy' === $kind ? 'taxonomies' : 'post types';
    }

    private static function form( string $kind, string $slug, array $entry, array $changes, bool $is_new ): array {
        $spec = self::KINDS[ $kind ];
        $main = array();
        if ( $is_new ) {
            foreach ( self::BOOLEANS[ $kind ] as $key => $default ) {
                $main[ $key ] = $default ? '1' : '0';
            }
            $main = array_merge( $main, self::TEXTS[ $kind ], array_fill_keys( self::CALLBACKS[ $kind ], '' ) );
            $labels = array_fill_keys( self::LABELS[ $kind ], '' );
            $lists  = array( 'supports' => self::DEFAULT_SUPPORTS );
        } else {
            $list_keys = array_column( self::LISTS[ $kind ], 1 );
            foreach ( $entry as $key => $value ) {
                if ( 'name' === $key || 'labels' === $key || in_array( $key, $list_keys, true ) ) {
                    continue;
                }
                if ( self::is_html( $kind, (string) $key ) ) {
                    $main[ $key ] = (string) $value;
                } elseif ( is_scalar( $value ) || null === $value ) {
                    $main[ $key ] = self::decoded( $value );
                } else {
                    $main[ $key ] = $value;
                }
            }
            $labels = array_fill_keys( self::LABELS[ $kind ], '' );
            foreach ( (array) ( $entry['labels'] ?? array() ) as $key => $value ) {
                if ( ! is_scalar( $value ) && null !== $value ) {
                    continue;
                }
                if ( 'post_type' === $kind && 'parent_item_colon' === $key ) {
                    if ( ! isset( $entry['labels'][ self::PARENT_LABEL ] ) ) {
                        $labels[ self::PARENT_LABEL ] = self::decoded( $value );
                    }
                    continue;
                }
                $labels[ (string) $key ] = self::decoded( $value );
            }
            $lists = array();
            foreach ( self::LISTS[ $kind ] as $argument => $field ) {
                $lists[ $argument ] = array_values( (array) ( $entry[ $field[1] ] ?? array() ) );
            }
        }
        foreach ( $changes as $argument => $value ) {
            if ( isset( self::BOOLEANS[ $kind ][ $argument ] ) ) {
                $main[ $argument ] = $value ? '1' : '0';
            } elseif ( isset( self::TEXTS[ $kind ][ $argument ] ) ) {
                $main[ $argument ] = $value;
            } elseif ( isset( self::LISTS[ $kind ][ $argument ] ) ) {
                $lists[ $argument ] = $value;
            } elseif ( 'labels' === $argument ) {
                $labels = array_merge( $labels, $value );
            }
        }
        $main['name'] = $slug;
        foreach ( self::UNSLASHED[ $kind ] as $key ) {
            if ( isset( $main[ $key ] ) && is_string( $main[ $key ] ) ) {
                $main[ $key ] = str_replace( '\\', '\\\\', $main[ $key ] );
            }
        }
        foreach ( $labels as $key => $value ) {
            if ( is_string( $value ) && ! ( 'post_type' === $kind && self::PARENT_LABEL === $key ) ) {
                $labels[ $key ] = str_replace( '\\', '\\\\', $value );
            }
        }

        $form = array(
            $spec['main']     => $main,
            $spec['labels']   => $labels,
            $spec['status']   => $is_new ? 'new' : 'edit',
            $spec['original'] => $is_new ? '' : $slug,
        );
        foreach ( self::LISTS[ $kind ] as $argument => $field ) {
            $form[ $field[0] ] = $lists[ $argument ] ?? array();
        }
        return $form;
    }

    private static function run_save( string $kind, array $form, callable $entering ): array {
        $data = array();
        foreach ( $form as $field => $value ) {
            $cleaned = self::screen_filter( $value );
            if ( $cleaned ) {
                $data[ $field ] = $cleaned;
            }
        }
        $hooked = array_filter( self::ERROR_MESSAGES, static fn( string $callback ): bool => false !== \has_filter( self::ERROR_HOOK, $callback ) );
        $saved_post = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- restored below; never read for input.
        $_POST      = \wp_slash( $form ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $message    = '';
        try {
            $entering();
            $returned = \call_user_func( self::KINDS[ $kind ]['save'], $data );
            if ( ! in_array( $returned, array( 'add_success', 'update_success' ), true ) ) {
                $message = trim( \wp_strip_all_tags( (string) \apply_filters( self::ERROR_HOOK, '' ) ) );
            }
        } finally {
            $_POST = $saved_post;
            foreach ( array_diff( self::ERROR_MESSAGES, $hooked ) as $callback ) {
                \remove_filter( self::ERROR_HOOK, $callback );
            }
        }
        return array(
            'returned' => $returned,
            'message'  => $message,
        );
    }

    private static function screen_filter( $value ) {
        if ( is_array( $value ) ) {
            return array_map( array( self::class, 'screen_filter' ), $value );
        }
        if ( ! is_scalar( $value ) && null !== $value ) {
            return $value;
        }
        return filter_var( (string) $value, FILTER_SANITIZE_SPECIAL_CHARS );
    }

    private static function verify( string $kind, string $slug, array $before, array $after, array $changes, bool $is_new ): void {
        $read  = self::present( $kind, $slug, $after )['settings'];
        $wrong = array();
        foreach ( $changes as $argument => $value ) {
            if ( 'labels' === $argument ) {
                foreach ( $value as $key => $text ) {
                    $stored_key = ( 'post_type' === $kind && self::PARENT_LABEL === $key ) ? 'parent_item_colon' : $key;
                    $stored     = self::decoded( $after['labels'][ $stored_key ] ?? '' );
                    if ( ! array_key_exists( $stored_key, (array) ( $after['labels'] ?? array() ) ) ) {
                        $wrong[] = sprintf( 'labels.%s (not stored)', $key );
                    } elseif ( $stored !== $text ) {
                        $wrong[] = sprintf( 'labels.%1$s ("%2$s")', $key, $stored );
                    }
                }
            } elseif ( ( isset( self::TEXTS[ $kind ][ $argument ] ) || isset( self::BOOLEANS[ $kind ][ $argument ] ) ) && ! array_key_exists( $argument, $after ) ) {
                $wrong[] = sprintf( '%s (not stored)', $argument );
            } elseif ( $read[ $argument ] !== $value ) {
                $wrong[] = sprintf( '%1$s (%2$s)', $argument, \wp_json_encode( $read[ $argument ] ) );
            }
        }
        if ( ! $is_new ) {
            foreach ( array_unique( array_merge( array_keys( $before ), array_keys( $after ) ) ) as $key ) {
                if ( 'labels' === $key || array_key_exists( $key, $changes ) || self::list_argument( $kind, $key, $changes ) ) {
                    continue;
                }
                $vanished = array_key_exists( $key, $before ) && ! array_key_exists( $key, $after );
                $differs  = self::is_html( $kind, (string) $key )
                    ? (string) ( $before[ $key ] ?? '' ) !== (string) ( $after[ $key ] ?? '' )
                    : self::as_shown( $before[ $key ] ?? null ) !== self::as_shown( $after[ $key ] ?? null );
                if ( $vanished ) {
                    $wrong[] = sprintf( '%s, which this call did not send, was removed', $key );
                } elseif ( $differs ) {
                    $wrong[] = sprintf( '%s, which this call did not send', $key );
                }
            }
            $sent_labels = isset( $changes['labels'] ) ? array_keys( $changes['labels'] ) : array();
            if ( 'post_type' === $kind && in_array( self::PARENT_LABEL, $sent_labels, true ) ) {
                $sent_labels[] = 'parent_item_colon';
            }
            foreach ( array_unique( array_merge( array_keys( (array) ( $before['labels'] ?? array() ) ), array_keys( (array) ( $after['labels'] ?? array() ) ) ) ) as $key ) {
                $was = $before['labels'][ $key ] ?? null;
                if ( in_array( $key, $sent_labels, true ) ) {
                    continue;
                }
                $had = array_key_exists( $key, (array) ( $before['labels'] ?? array() ) );
                if ( ( $had && ! array_key_exists( $key, (array) ( $after['labels'] ?? array() ) ) ) || self::as_shown( $was ) !== self::as_shown( $after['labels'][ $key ] ?? null ) ) {
                    $wrong[] = sprintf( 'labels.%s, which this call did not send', $key );
                }
            }
        }
        if ( array() !== $wrong ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Custom Post Type UI saved the %1$s "%2$s", but stored these otherwise than sent: %3$s. Read it with the get tool and send them again.', Registration_Slug::label( $kind ), $slug, implode( '; ', $wrong ) ) );
        }
    }

    private static function list_argument( string $kind, string $key, array $changes ): bool {
        foreach ( self::LISTS[ $kind ] as $argument => $field ) {
            if ( $field[1] === $key && array_key_exists( $argument, $changes ) ) {
                return true;
            }
        }
        return false;
    }

    private static function as_shown( $value ) {
        return ( is_scalar( $value ) || null === $value ) ? self::decoded( $value ) : serialize( $value ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- a comparison key, never stored.
    }

    private static function is_html( string $kind, string $key ): bool {
        return 'post_type' === $kind && 'description' === $key;
    }

    private static function decoded( $value ): string {
        return null === $value ? '' : html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    }

    private static function truthy( $value ): bool {
        $text = (string) $value;
        return ! ( '' === $text || '0' === $text || 'false' === $text );
    }
}
