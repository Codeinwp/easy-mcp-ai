<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\Drafts\Draft_Mode;
use Easy_MCP_AI\Drafts\Strict_Ceiling;
use Easy_MCP_AI\Drafts\Strict_Refusal;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\Tools\Registration_Slug;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Definitions {

    const KINDS = array(
        'post_type'    => array(
            'entity' => 'custom_post_types',
            'type'   => 'asenha_cpt',
            'prefix' => 'cpt_',
            'key'    => 'cpt_key',
            'title'  => 'cpt_plural_name',
            'label'  => 'post type',
            'form'   => 'cpt/cpt-fields-values.php',
        ),
        'taxonomy'     => array(
            'entity' => 'custom_taxonomies',
            'type'   => 'asenha_ctax',
            'prefix' => 'ctax_',
            'key'    => 'ctax_key',
            'title'  => 'ctax_plural_name',
            'label'  => 'taxonomy',
            'form'   => 'ctax/ctax-fields-values.php',
        ),
        'options_page' => array(
            'entity' => 'options_pages',
            'type'   => 'options_page_config',
            'prefix' => 'options_page_',
            'key'    => 'options_page_menu_slug',
            'title'  => 'options_page_title',
            'label'  => 'options page',
            'form'   => 'options-pages/options-page-fields-values.php',
        ),
        'field_group'  => array(
            'entity' => 'custom_field_groups',
            'type'   => 'asenha_cfgroup',
            'prefix' => 'cfgroup_',
            'key'    => '',
            'title'  => '',
            'label'  => 'field group',
            'form'   => '',
        ),
    );

    const SWITCHES = array(
        'query_var_string'        => 'use_custom_query_var_string',
        'has_archive_custom_slug' => 'use_custom_archive_slug',
        'rewrite_custom_slug'     => 'use_custom_rewrite_slug',
        'ep_mask_custom'          => 'ep_mask',
    );

    const NO_POST = PHP_INT_MAX;

    public static function posts( string $kind ): array {
        return array_values( Ase::importer()->get_definition_posts( self::KINDS[ $kind ]['entity'] ) );
    }

    public static function find( int $id ): array {
        $post = \get_post( $id );
        $kind = $post instanceof \WP_Post ? array_search( $post->post_type, array_column( self::KINDS, 'type', null ), true ) : false;
        if ( false === $kind || ! in_array( $post->post_status, array( 'publish', 'draft' ), true ) ) {
            $list = Post_Type_Tool_Hint::may_reach( 'wp_ase_list_definitions' ) ? ' wp_ase_list_definitions lists them.' : '';
            throw Detailed_Runtime_Error::fitted( sprintf( 'There is no published or draft ASE definition with ID %1$d.%2$s Nothing was changed.', $id, $list ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array( array_keys( self::KINDS )[ $kind ], $post );
    }

    public static function read( string $kind, \WP_Post $post ): array {
        return array(
            'id'       => (int) $post->ID,
            'kind'     => $kind,
            'title'    => (string) $post->post_title,
            'status'   => (string) $post->post_status,
            'settings' => 'field_group' === $kind ? Field_Groups::settings( $post->ID ) : self::settings( $kind, self::stored( $kind, $post->ID ) ),
        );
    }

    public static function key( string $kind, \WP_Post $post ): string {
        return 'field_group' === $kind ? '' : (string) \get_post_meta( $post->ID, self::KINDS[ $kind ]['key'], true );
    }

    public static function create( string $kind, array $sent, string $status, callable $keep ): array {
        if ( 'field_group' === $kind ) {
            return Field_Groups::create( $sent, $status, $keep );
        }
        $sent = self::checked( $kind, $sent, array() );
        if ( 'options_page' === $kind ) {
            $sent    += array( 'options_page_menu_title' => (string) ( $sent['options_page_title'] ?? '' ) );
            $required = array( 'options_page_title', 'options_page_menu_slug' );
        } else {
            $prefix   = self::KINDS[ $kind ]['prefix'];
            $required = array( $prefix . 'singular_name', $prefix . 'plural_name', $prefix . 'key' );
        }
        foreach ( $required as $name ) {
            if ( '' === trim( (string) ( $sent[ $name ] ?? '' ) ) ) {
                throw self::refused( sprintf( 'A new %1$s needs %2$s.', self::KINDS[ $kind ]['label'], implode( ', ', $required ) ) );
            }
        }
        $settings = array_merge( self::settings( $kind, $sent ), $sent );
        $settings = array_merge( $settings, self::labels( $kind, $settings ), $sent );
        self::require_new_key( $kind, $settings );
        self::require_consistent( $kind, $settings );
        self::require_strict_allows( $kind, $settings, $status );
        $keep();
        return array( self::save( $kind, null, $settings, (string) $settings[ self::KINDS[ $kind ]['title'] ], $status ), $settings );
    }

    public static function update( string $kind, \WP_Post $post, array $sent, string $status, callable $keep ): ?array {
        $stored = self::stored( $kind, $post->ID );
        $before = self::settings( $kind, $stored );
        $sent   = self::checked( $kind, $sent, $before );
        $after  = array_merge( $before, $sent );
        if ( $after === $before && $status === $post->post_status ) {
            return null;
        }
        $key = self::KINDS[ $kind ]['key'];
        if ( $after[ $key ] !== $before[ $key ] ) {
            throw self::refused( sprintf( 'ASE does not move what a %1$s holds to a new %2$s, so it is not changed here ("%3$s" is stored).', self::KINDS[ $kind ]['label'], $key, $before[ $key ] ) );
        }
        self::require_sole_key( $kind, $post, (string) $before[ $key ] );
        self::require_kept_icon( $kind, $before, $after );
        if ( 'options_page' === $kind && $after['options_page_title'] !== $before['options_page_title'] ) {
            self::require_movable_title( $before, $after );
        }
        self::require_consistent( $kind, $after, $before );
        self::require_strict_allows( $kind, $after, $status );
        $title = $post->post_title === $before[ self::KINDS[ $kind ]['title'] ] ? (string) $after[ self::KINDS[ $kind ]['title'] ] : $post->post_title;
        $keep();
        self::save( $kind, $post, array_merge( $stored, array_intersect_key( $after, $sent ) ), $title, $status );
        return $after;
    }

    public static function changed( array $before, array $after ): array {
        $before  = self::by_setting( $before );
        $after   = self::by_setting( $after );
        $changed = array();
        foreach ( array_keys( $before + $after ) as $name ) {
            if ( ( $before[ $name ] ?? null ) !== ( $after[ $name ] ?? null ) ) {
                $changed[] = (string) $name;
            }
        }
        return $changed;
    }

    public static function stored_differently( array $handed, array $stored ): array {
        $stored = self::by_setting( $stored );
        $differ = array();
        foreach ( self::by_setting( $handed ) as $name => $value ) {
            if ( ! self::holds( $stored[ $name ] ?? null, $value ) ) {
                $differ[] = (string) $name;
            }
        }
        return $differ;
    }

    private static function by_setting( array $settings ): array {
        foreach ( $settings['fields'] ?? array() as $field ) {
            $settings[ 'fields.' . $field['id'] ] = $field;
        }
        unset( $settings['fields'] );
        return $settings;
    }

    private static function holds( $stored, $handed ): bool {
        if ( ! is_array( $handed ) || ! is_array( $stored ) ) {
            return ! is_array( $handed ) && ! is_array( $stored ) && (string) $handed === (string) $stored;
        }
        if ( isset( $handed[0] ) && count( $handed ) !== count( $stored ) ) {
            return false;
        }
        foreach ( $handed as $key => $value ) {
            if ( ! array_key_exists( $key, $stored ) || ! self::holds( $stored[ $key ], $value ) ) {
                return false;
            }
        }
        return true;
    }

    public static function require_strict_allows( string $kind, array $settings, string $status ): void {
        if ( 'post_type' !== $kind || ! Draft_Mode::strict() ) {
            return;
        }
        $slug = (string) $settings['cpt_key'];
        $now  = 'publish' === $status && $settings['cpt_publicly_queryable'] && ! $settings['cpt_exclude_from_search'];
        if ( Strict_Ceiling::is_content_type( $slug ) === $now ) {
            return;
        }
        global $wpdb;
        $statuses = Strict_Ceiling::live_statuses();
        $marks    = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- $marks is a list of %s placeholders.
        $live = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ($marks)", array_merge( array( $slug ), $statuses ) ) );
        if ( '0' === (string) $live ) {
            return;
        }
        $verb = $now ? 'show its published items to visitors' : 'hide its published items from visitors';
        if ( null === $live ) {
            throw self::refused( sprintf( 'Draft mode is Strict, and the live items of post type "%1$s" could not be counted, so whether this call would %2$s is unknown.', $slug, $verb ) );
        }
        throw new Strict_Refusal(
            Strict_Refusal::LEAD . ' A person changes it in ASE. Nothing was changed.',
            sprintf( 'Post type "%1$s" has %2$d published, scheduled or private item(s), and this call would %3$s. %4$s', $slug, (int) $live, $verb, Strict_Refusal::SCOPE ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        );
    }

    public static function refused( string $why ): Detailed_Runtime_Error {
        return Detailed_Runtime_Error::for_validation( $why . ' Nothing was changed.' );
    }

    public static function options_page_values( string $slug, string $title ): ?int {
        global $wpdb;
        $page   = self::options_page_screen( $slug );
        $holder = null === $page
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the post as ASE's own lookup finds it.
            ? $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'asenha_options_page' AND post_title = %s ORDER BY post_date, ID LIMIT 1", $title ) )
            : $page['id'];
        if ( null === $holder ) {
            return '' === (string) ( $wpdb->last_error ?? '' ) ? 0 : null;
        }
        return Ase::count_rows( Ase::VALUES, 'post_id = %d', array( (int) $holder ) );
    }

    public static function options_page_screen( string $slug ): ?array {
        $screens = $GLOBALS['options_pages_screens'] ?? array();
        foreach ( is_array( $screens ) ? $screens : array() as $screen ) {
            if ( is_array( $screen ) && $slug === ( $screen['name'] ?? null ) && ! empty( $screen['id'] ) ) {
                return array(
                    'name'       => $slug,
                    'id'         => (int) $screen['id'],
                    'capability' => (string) ( $screen['capability'] ?? 'manage_options' ),
                );
            }
        }
        return null;
    }

    private static function stored( string $kind, int $id ): array {
        $stored = array();
        foreach ( (array) \get_post_meta( $id ) as $name => $values ) {
            if ( 0 === strpos( (string) $name, self::KINDS[ $kind ]['prefix'] ) ) {
                $stored[ $name ] = \maybe_unserialize( is_array( $values ) ? reset( $values ) : $values );
            }
        }
        return $stored;
    }

    private static function settings( string $kind, array $stored ): array {
        $settings = array_merge( self::run_form( $kind, $stored ), $stored );
        foreach ( self::run_form( $kind, array() ) as $name => $default ) {
            if ( null === $default || is_bool( $default ) ) {
                $settings[ $name ] = (bool) $settings[ $name ];
            } elseif ( is_array( $default ) ) {
                $settings[ $name ] = array_values( array_filter( (array) $settings[ $name ], 'strlen' ) );
            } else {
                $settings[ $name ] = is_scalar( $settings[ $name ] ) ? (string) $settings[ $name ] : '';
            }
        }
        ksort( $settings );
        return $settings;
    }

    private static function run_form( string $kind, array $stored ): array {
        $file = defined( 'ASENHA_PATH' ) ? constant( 'ASENHA_PATH' ) . 'includes/premium/custom-content/' . self::KINDS[ $kind ]['form'] : '';
        if ( ! is_readable( $file ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'ASE %1$s no longer has the file its %2$s settings are read from (%3$s). Nothing was changed.', Ase::version(), self::KINDS[ $kind ]['label'], self::KINDS[ $kind ]['form'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $meta = array();
        foreach ( $stored as $name => $value ) {
            $meta[ $name ] = array( is_array( $value ) ? serialize( $value ) : $value ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- as get_post_custom() returns it.
        }
        $answer   = static function ( $value, $object_id ) use ( $meta ) {
            return self::NO_POST === $object_id ? $meta : $value;
        };
        $was_post = $GLOBALS['post'] ?? null;
        \add_filter( 'get_post_metadata', $answer, PHP_INT_MAX, 2 );
        $GLOBALS['post'] = (object) array( 'ID' => self::NO_POST ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back below.
        try {
            $computed = self::variables_of( $file );
        } finally {
            $GLOBALS['post'] = $was_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
            \remove_filter( 'get_post_metadata', $answer, PHP_INT_MAX );
        }
        $settings = array();
        foreach ( $computed as $name => $value ) {
            if ( 0 === strpos( $name, self::KINDS[ $kind ]['prefix'] ) && 0 !== strpos( $name, 'cpt_supports_' ) ) {
                $settings[ $name ] = $value;
            }
        }
        return $settings;
    }

    private static function variables_of(): array {
        include func_get_arg( 0 );
        return get_defined_vars();
    }

    private static function checked( string $kind, array $sent, array $before ): array {
        $known  = self::settings( $kind, array() );
        $prefix = self::KINDS[ $kind ]['prefix'];
        $clean  = array();
        foreach ( $sent as $name => $value ) {
            $name = (string) $name;
            if ( ! array_key_exists( $name, $known ) ) {
                throw self::refused( sprintf( '"%1$s" is not a setting of an ASE %2$s. Its settings start with %3$s, such as %4$s.', $name, self::KINDS[ $kind ]['label'], $prefix, self::KINDS[ $kind ]['title'] ) );
            }
            $value = self::typed( $name, $value, $known[ $name ] );
            if ( $prefix . 'rest_controller_class' === $name && '' !== $value && ( $before[ $name ] ?? '' ) !== $value ) {
                throw self::refused( sprintf( '%s names a PHP class WordPress would run, so it is set only in ASE\'s own screen.', $name ) );
            }
            if ( false !== strpos( $name, '_menu_icon' ) && '' !== $value && ! self::is_icon( $value ) ) {
                throw self::refused( sprintf( '%s must be a dashicons- name, an image URL or a data:image/svg+xml;base64, value.', $name ) );
            }
            $clean[ $name ] = $value;
        }
        foreach ( self::SWITCHES as $setting => $switch ) {
            if ( '' !== ( $clean[ $prefix . $setting ] ?? '' ) && array_key_exists( $prefix . $switch, $known ) ) {
                $clean += array( $prefix . $switch => true );
            }
        }
        $base = $prefix . 'rest_base';
        $path = $prefix . 'rest_namespace';
        $now  = $clean + $before;
        if ( ( isset( $clean[ $base ] ) || isset( $clean[ $path ] ) ) && '' !== ( $now[ $base ] ?? '' ) && '' === ( $now[ $path ] ?? '' ) ) {
            $clean[ $path ] = 'wp/v2';
        }
        return $clean;
    }

    public static function flag( string $name, $value ): bool {
        $flag = is_scalar( $value ) ? filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE ) : null;
        if ( null === $flag || ( is_string( $value ) && '' === trim( $value ) ) ) {
            throw self::refused( sprintf( '%s must be true or false.', $name ) );
        }
        return $flag;
    }

    private static function typed( string $name, $value, $like ) {
        if ( is_bool( $like ) ) {
            return self::flag( $name, $value );
        }
        if ( is_array( $like ) ) {
            if ( ! is_array( $value ) || array_filter( $value, 'is_string' ) !== $value ) {
                throw self::refused( sprintf( '%s must be a list of names.', $name ) );
            }
            return array_values( $value );
        }
        if ( ! is_string( $value ) && ! is_int( $value ) ) {
            throw self::refused( sprintf( '%s must be text.', $name ) );
        }
        return (string) $value;
    }

    private static function is_icon( string $icon ): bool {
        return 0 === strpos( $icon, 'data:image/svg+xml;base64,' ) || 0 === strpos( $icon, 'dashicons-' ) || false !== filter_var( $icon, FILTER_VALIDATE_URL );
    }

    private static function require_kept_icon( string $kind, array $before, array $after ): void {
        $name = self::KINDS[ $kind ]['prefix'] . 'menu_icon';
        $icon = (string) ( $after[ $name ] ?? '' );
        if ( '' !== $icon && $icon === $before[ $name ] && ! self::is_icon( $icon ) ) {
            throw self::refused( sprintf( 'ASE\'s save would empty the stored %s, which is none of the forms it keeps. Send one with the change: a dashicons- name, an image URL or a data:image/svg+xml;base64, value.', $name ) );
        }
    }

    private static function require_new_key( string $kind, array $settings ): void {
        $name = self::KINDS[ $kind ]['key'];
        $key  = (string) $settings[ $name ];
        if ( 'options_page' === $kind ) {
            self::require_sole_title( (string) $settings['options_page_title'] );
        } else {
            if ( Registration_Slug::is_registered( $kind, $key ) ) {
                throw self::refused( sprintf( 'A %1$s "%2$s" is already registered on this site.', self::KINDS[ $kind ]['label'], $key ) );
            }
            $violation = Registration_Slug::shape_violation( $kind, $key, $name );
            if ( null !== $violation ) {
                throw self::refused( $violation );
            }
        }
        self::require_sole_key( $kind, null, $key );
    }

    private static function require_sole_key( string $kind, ?\WP_Post $own, string $key ): void {
        if ( ! preg_match( '/^[a-z0-9_]+(-[a-z0-9_]+)*\z/', $key ) ) {
            throw self::refused( sprintf( 'ASE\'s save would change the %1$s "%2$s": it keeps lowercase letters, digits and underscores, with single hyphens between them.', self::KINDS[ $kind ]['key'], $key ) );
        }
        foreach ( self::posts( $kind ) as $other ) {
            if ( ( null === $own || $own->ID !== $other->ID ) && $key === (string) \get_post_meta( $other->ID, self::KINDS[ $kind ]['key'], true ) ) {
                throw self::refused( sprintf( 'ASE definition %1$d already has the %2$s "%3$s".', $other->ID, self::KINDS[ $kind ]['key'], $key ) );
            }
        }
    }

    private static function require_movable_title( array $before, array $after ): void {
        $held = self::options_page_values( (string) $before['options_page_menu_slug'], (string) $before['options_page_title'] );
        if ( 0 !== $held ) {
            throw self::refused( sprintf( 'ASE finds an options page\'s values by its title, so a new options_page_title would leave %s behind. Change options_page_menu_title to rename the menu item.', null === $held ? 'the values it holds (they could not be counted)' : sprintf( 'the %d values it holds', $held ) ) );
        }
        self::require_sole_title( (string) $after['options_page_title'] );
    }

    private static function require_sole_title( string $title ): void {
        foreach ( self::posts( 'options_page' ) as $other ) {
            if ( 0 === strcasecmp( $title, (string) \get_post_meta( $other->ID, 'options_page_title', true ) ) ) {
                throw self::refused( sprintf( 'ASE finds an options page\'s values by its title, and definition %1$d is titled "%2$s" too.', $other->ID, $title ) );
            }
        }
    }

    private static function require_consistent( string $kind, array $settings, array $before = array() ): void {
        $prefix = self::KINDS[ $kind ]['prefix'];
        foreach ( self::SWITCHES as $setting => $switch ) {
            $is_unset = static function ( array $settings ) use ( $prefix, $setting, $switch ): bool {
                return ! empty( $settings[ $prefix . $switch ] ) && '' === ( $settings[ $prefix . $setting ] ?? null );
            };
            if ( $is_unset( $settings ) && ! $is_unset( $before ) ) {
                throw self::refused( sprintf( '%1$s is on, but %2$s is empty.', $prefix . $switch, $prefix . $setting ) );
            }
        }
        $links = array(
            'cpt_taxonomies'  => 'taxonomy',
            'ctax_post_types' => 'post_type',
        );
        foreach ( array_intersect_key( $links, $settings ) as $name => $linked ) {
            $defined = array();
            foreach ( self::posts( $linked ) as $other ) {
                $defined[] = (string) \get_post_meta( $other->ID, self::KINDS[ $linked ]['key'], true );
            }
            foreach ( array_diff( $settings[ $name ], $before[ $name ] ?? array() ) as $slug ) {
                if ( ! Registration_Slug::is_registered( $linked, $slug ) && ! in_array( $slug, $defined, true ) ) {
                    throw self::refused( sprintf( '%1$s names "%2$s", but this site has no such %3$s.', $name, $slug, self::KINDS[ $linked ]['label'] ) );
                }
            }
        }
    }

    private static function labels( string $kind, array $settings ): array {
        $source = '\\ASENHA\\Classes\\Custom_Content_Types';
        if ( 'options_page' === $kind || ! method_exists( $source, 'get_label_templates__premium_only' ) ) {
            return array();
        }
        $prefix    = self::KINDS[ $kind ]['prefix'];
        $templates = $source::get_label_templates__premium_only();
        $labels    = array();
        foreach ( $templates[ rtrim( $prefix, '_' ) ] ?? array() as $label => $entry ) {
            $name = (string) $settings[ $prefix . ( 'plural' === $entry['basis'] ? 'plural_name' : 'singular_name' ) ];
            if ( $entry['lowercase'] ) {
                $name = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name, 'UTF-8' ) : strtolower( $name );
            }
            $labels[ $prefix . 'label_' . $label ] = str_replace( '%s', $name, $entry['template'] );
        }
        return $labels;
    }

    private static function save( string $kind, ?\WP_Post $post, array $meta, string $title, string $status ): \WP_Post {
        $key    = (string) $meta[ self::KINDS[ $kind ]['key'] ];
        $record = array(
            'post_id'     => null === $post ? self::other_post_id() : (int) $post->ID,
            'post_title'  => $title,
            'post_name'   => null === $post ? $key : (string) $post->post_name,
            'post_status' => $status,
            'identity'    => $key,
            'meta'        => $meta,
        );
        $answer = Ase::importer()->import_payload(
            Ase::slash(
                array(
                    'format'                        => 'asenha_custom_content_types',
                    'version'                       => 1,
                    self::KINDS[ $kind ]['entity'] => array( $record ),
                )
            )
        );
        if ( \is_wp_error( $answer ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'ASE did not save the %1$s: %2$s', self::KINDS[ $kind ]['label'], $answer->get_error_message() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( self::posts( $kind ) as $saved ) {
            if ( null === $post ? $key === (string) \get_post_meta( $saved->ID, self::KINDS[ $kind ]['key'], true ) : $post->ID === $saved->ID ) {
                return $saved;
            }
        }
        throw Detailed_Runtime_Error::fitted( sprintf( 'ASE answered that it saved the %1$s "%2$s", but no such definition is stored.', self::KINDS[ $kind ]['label'], $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function other_post_id(): int {
        global $wpdb;
        $types = array_column( self::KINDS, 'type' );
        $marks = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- $marks is a list of %s placeholders.
        $id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ($marks) ORDER BY ID LIMIT 1", $types ) );
        return $id > 0 ? $id : 1 + (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    }
}
