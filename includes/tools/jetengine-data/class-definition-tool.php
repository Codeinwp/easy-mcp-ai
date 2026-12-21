<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\Drafts\Strict_Refusal;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Admin_Ajax_Handler;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Definition_Tool extends Base_Tool {

    use JetEngine_Data_Tool;

    const NS = '/jet-engine/v2/';

    const KINDS = array(
        'post_type'          => array(
            'label'  => 'post type',
            'routes' => array( 'list' => 'get-post-types', 'get' => 'get-post-type', 'add' => 'add-post-type', 'edit' => 'edit-post-type', 'delete' => 'delete-post-type' ),
            'table'  => 'post_types',
            'status' => 'publish',
        ),
        'built_in_post_type' => array(
            'label'   => 'post type JetEngine did not register',
            'routes'  => array( 'get' => 'get-built-in-post-type', 'edit' => 'edit-built-in-post-type', 'delete' => 'reset-built-in-post-type' ),
            'table'   => 'post_types',
            'status'  => 'built-in',
            'by_slug' => true,
        ),
        'taxonomy'           => array(
            'label'  => 'taxonomy',
            'routes' => array( 'list' => 'get-taxonomies', 'get' => 'get-taxonomy', 'add' => 'add-taxonomy', 'edit' => 'edit-taxonomy', 'delete' => 'delete-taxonomy' ),
            'table'  => 'taxonomies',
            'status' => 'publish',
        ),
        'built_in_taxonomy'  => array(
            'label'   => 'taxonomy JetEngine did not register',
            'routes'  => array( 'get' => 'get-built-in-tax', 'edit' => 'edit-built-in-tax', 'delete' => 'reset-built-in-tax' ),
            'table'   => 'taxonomies',
            'status'  => 'built-in',
            'by_slug' => true,
        ),
        'meta_box'           => array(
            'label'  => 'meta box',
            'routes' => array( 'list' => 'get-meta-boxes', 'get' => 'get-meta-box', 'add' => 'add-meta-box', 'edit' => 'edit-meta-box', 'delete' => 'delete-meta-box' ),
            'option' => 'jet_engine_meta_boxes',
        ),
        'options_page'       => array(
            'label'  => 'options page',
            'routes' => array( 'list' => 'get-options-pages', 'get' => 'get-options-page', 'add' => 'add-options-page', 'edit' => 'edit-options-page', 'delete' => 'delete-options-page' ),
            'table'  => 'post_types',
            'status' => 'page',
        ),
        'relation'           => array(
            'label'  => 'relation',
            'routes' => array( 'list' => 'get-relations', 'get' => 'get-relation', 'add' => 'add-relation', 'edit' => 'edit-relation', 'delete' => 'delete-relation' ),
            'table'  => 'post_types',
            'status' => 'relation',
        ),
        'query'              => array(
            'label'  => 'query',
            'routes' => array( 'list' => 'get-queries', 'get' => 'get-query', 'add' => 'add-query', 'edit' => 'edit-query', 'delete' => 'delete-query' ),
            'table'  => 'post_types',
            'status' => 'query',
        ),
        'content_type'       => array(
            'label'  => 'Custom Content Type',
            'routes' => array( 'list' => 'get-content-types', 'get' => 'get-content-type', 'add' => 'add-content-type', 'edit' => 'edit-content-type', 'delete' => 'delete-content-type' ),
            'table'  => 'post_types',
            'status' => 'content-type',
            'module' => 'custom-content-types',
        ),
        'admin_page'         => array(
            'label'  => 'admin page',
            'routes' => array( 'list' => 'get-admin-pages', 'get' => 'get-admin-page', 'add' => 'add-admin-page', 'edit' => 'edit-admin-page', 'delete' => 'delete-admin-page' ),
            'table'  => 'post_types',
            'status' => 'admin-page',
            'module' => 'admin-pages',
        ),
        'glossary'           => array(
            'label'  => 'glossary',
            'routes' => array(),
            'table'  => 'post_types',
            'status' => 'glossary',
        ),
    );

    const CCT_MODULE = 'Jet_Engine\\Modules\\Custom_Content_Types\\Module';

    const GLOSSARY_SAVE   = 'jet_engine_glossary_save';
    const GLOSSARY_DELETE = 'jet_engine_glossary_delete';
    const GLOSSARY_NONCE  = 'jet-engine-glossaries';

    const EXCLUDED_BUILT_IN = array(
        'built_in_post_type' => array( 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block', 'jet-engine', 'jet-theme-core' ),
        'built_in_taxonomy'  => array( 'link_category', 'wp_theme', 'post_format', 'nav_menu' ),
    );

    private static $notices_seen = array();

    protected static function kind_property( array $kinds ): array {
        return array(
            'type'        => 'string',
            'enum'        => $kinds,
            'description' => 'What to work on. built_in_post_type and built_in_taxonomy are JetEngine\'s edits to a type it did not register (WordPress\'s or another plugin\'s); content_type needs JetEngine\'s Custom Content Types module and admin_page its Admin Pages module.',
        );
    }

    protected static function id_property(): array {
        return array(
            'type'        => 'string',
            'description' => 'The definition' . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_list_definitions' ) ? ', as wp_jetengine_list_definitions gives it' : '' ) . ': a number, meta-N for a meta box, or the type\'s slug for built_in_post_type and built_in_taxonomy.',
        );
    }

    protected static function kind( array $arguments, array $kinds ): string {
        $kind = $arguments['kind'] ?? null;
        if ( ! is_string( $kind ) || ! in_array( $kind, $kinds, true ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'kind must be one of %s. Nothing was changed.', implode( ', ', $kinds ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $engine = self::jet_engine();
        $module = self::KINDS[ $kind ]['module'] ?? null;
        if ( null !== $module && ! ( isset( $engine->modules ) && is_object( $engine->modules ) && $engine->modules->is_module_active( $module ) ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'A %1$s needs JetEngine\'s %2$s module, which is off%3$s. Nothing was read or changed.', self::KINDS[ $kind ]['label'], $module, Post_Type_Tool_Hint::may_reach( 'wp_jetengine_update_modules' ) ? ' (switch it on with wp_jetengine_update_modules)' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'glossary' === $kind && ! ( isset( $engine->glossaries ) && is_object( $engine->glossaries ) && \has_action( 'wp_ajax_' . self::GLOSSARY_SAVE ) ) ) {
            throw self::changed( 'its glossary handlers' );
        }
        if ( 'content_type' === $kind ) {
            self::content_types_data();
        }
        return $kind;
    }

    protected static function route( string $kind, string $op ): string {
        $name = self::KINDS[ $kind ]['routes'][ $op ] ?? '';
        if ( '' === $name ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'JetEngine has no way to %1$s a %2$s. Nothing was changed.', array( 'add' => 'create', 'edit' => 'change', 'delete' => 'delete' )[ $op ] ?? 'read', self::KINDS[ $kind ]['label'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $prefix = self::NS . $name;
        foreach ( array_keys( \rest_get_server()->get_routes() ) as $route ) {
            if ( $route === $prefix || 0 === strpos( $route, $prefix . '/' ) ) {
                return $name;
            }
        }
        throw self::changed( 'its ' . $name . ' route' );
    }

    protected static function require_definition( string $kind, $id ): string {
        $label = self::KINDS[ $kind ]['label'];
        if ( ! is_scalar( $id ) || '' === trim( (string) $id ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'id must name the %s. Nothing was changed.', $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $id = trim( (string) $id );
        if ( ! empty( self::KINDS[ $kind ]['by_slug'] ) ) {
            if ( ! isset( self::built_in_types( $kind )[ $id ] ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( 'JetEngine offers no %1$s with the slug "%2$s".%3$s Nothing was changed.', $label, $id, self::list_hint( $kind ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return $id;
        }
        if ( isset( self::KINDS[ $kind ]['option'] ) ) {
            $boxes = \get_option( self::KINDS[ $kind ]['option'], array() );
            if ( ! is_array( $boxes ) || ! isset( $boxes[ $id ] ) || ! is_array( $boxes[ $id ] ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( 'There is no %1$s %2$s.%3$s Nothing was changed.', $label, $id, self::list_hint( $kind ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return $id;
        }
        if ( ! ctype_digit( $id ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'id must be the %s\'s number. Nothing was changed.', $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $row = self::row( (string) self::KINDS[ $kind ]['table'], (int) $id );
        if ( null === $row ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'There is no %1$s %2$s.%3$s Nothing was changed.', $label, $id, self::list_hint( $kind ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ( $row['status'] ?? '' ) !== self::KINDS[ $kind ]['status'] ) {
            $other = self::kind_of( (string) self::KINDS[ $kind ]['table'], (string) ( $row['status'] ?? '' ) );
            throw Detailed_Runtime_Error::for_validation( sprintf( '%1$s is not a %2$s but %3$s. Nothing was changed.', $id, $label, null === $other ? 'a definition of another kind' : 'a ' . self::KINDS[ $other ]['label'] . ' (kind ' . $other . ')' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $id;
    }

    protected static function row( string $table, int $id ): ?array {
        $rows = self::jet_engine()->db->query( $table, array( 'id' => $id ), null, false );
        return is_array( $rows ) && isset( $rows[0] ) && is_array( $rows[0] ) ? $rows[0] : null;
    }

    private static function kind_of( string $table, string $status ): ?string {
        foreach ( self::KINDS as $kind => $spec ) {
            if ( ( $spec['table'] ?? '' ) === $table && ( $spec['status'] ?? '' ) === $status ) {
                return $kind;
            }
        }
        return null;
    }

    protected static function built_in_types( string $kind ): array {
        $taxonomy = 'built_in_taxonomy' === $kind;
        $filter   = $taxonomy ? 'jet-engine/taxonomies/excluded-built-in-types' : 'jet-engine/cpt/excluded-built-in-types';
        $excluded = \apply_filters( $filter, self::EXCLUDED_BUILT_IN[ $kind ] );
        $excluded = is_array( $excluded ) ? $excluded : self::EXCLUDED_BUILT_IN[ $kind ];
        $own      = array();
        foreach ( self::jet_engine()->db->query( $taxonomy ? 'taxonomies' : 'post_types', array( 'status' => 'publish' ), null, false ) as $row ) {
            if ( is_array( $row ) && isset( $row['slug'] ) && is_string( $row['slug'] ) ) {
                $own[ $row['slug'] ] = true;
            }
        }
        $types = array();
        foreach ( $taxonomy ? \get_taxonomies( array(), 'objects' ) : \get_post_types( array(), 'objects' ) as $object ) {
            if ( ! in_array( $object->name, $excluded, true ) && ! isset( $own[ $object->name ] ) ) {
                $types[ $object->name ] = (string) $object->label;
            }
        }
        return $types;
    }

    protected function read( string $kind, string $id ): array {
        self::clear_caches();
        if ( 'glossary' === $kind ) {
            $item = self::jet_engine()->glossaries->data->get_item_for_edit( (int) $id );
            if ( ! is_array( $item ) || array() === $item ) {
                throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine did not return glossary %s.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            unset( $item['id'], $item['slug'] );
            return $item;
        }
        if ( 'content_type' === $kind ) {
            $item = self::content_types_data()->get_item_for_edit( (int) $id );
            if ( ! is_array( $item ) ) {
                throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine did not return Custom Content Type %s.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return self::to_settings( $kind, $item );
        }
        $data = $this->call( 'GET', self::route( $kind, 'get' ) . '/' . rawurlencode( $id ), array() );
        if ( ! is_array( $data['data'] ?? null ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine did not return %1$s %2$s.', self::KINDS[ $kind ]['label'], $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return self::to_settings( $kind, $data['data'] );
    }

    private static function content_types_data(): object {
        $module  = self::CCT_MODULE;
        $manager = class_exists( $module, false ) ? $module::instance()->manager : null;
        if ( ! is_object( $manager ) || ! isset( $manager->data ) || ! is_object( $manager->data ) || ! method_exists( $manager->data, 'get_item_for_edit' ) ) {
            throw self::changed( 'its Custom Content Types data' );
        }
        return $manager->data;
    }

    protected function call( string $method, string $path, array $params ): array {
        $data = $this->rest_request( $method, self::NS . $path, $params );
        $data = is_array( $data ) ? $data : array();
        if ( true !== ( $data['success'] ?? false ) ) {
            $notices = self::fresh_notices( $path, $data['notices'] ?? null );
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine refused: %s', array() === $notices ? 'it gave no reason.' : implode( ' ', $notices ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        self::fresh_notices( $path, $data['notices'] ?? null );
        return $data;
    }

    protected static function save_glossary( array $item, ?string $id ): int {
        $post = array(
            'action' => self::GLOSSARY_SAVE,
            'nonce'  => \wp_create_nonce( self::GLOSSARY_NONCE ),
            'item'   => \wp_slash( $item ),
        );
        if ( null !== $id ) {
            $post['item_id'] = $id;
        }
        $json = self::glossary_reply( self::GLOSSARY_SAVE, $post );
        $done = $json['data']['item_id'] ?? null;
        if ( null === $id && ! ( is_int( $done ) || ( is_string( $done ) && ctype_digit( $done ) ) ) ) {
            throw Detailed_Runtime_Error::fitted( 'JetEngine answered that it saved the glossary without naming it.' );
        }
        return null === $id ? (int) $done : (int) $id;
    }

    protected static function glossary_reply( string $action, array $post ): array {
        $hook  = 'wp_ajax_' . $action;
        $reply = Admin_Ajax_Handler::run(
            static function () use ( $hook ): void {
                \do_action( $hook );
            },
            array(
                '_POST'    => $post,
                '_REQUEST' => array_merge( $_REQUEST, $post ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ),
            'JetEngine\'s ' . $action
        );
        $json  = json_decode( $reply['output'], true );
        if ( ! $reply['replied'] || ! is_array( $json ) || ! isset( $json['success'] ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine\'s %1$s handler did not answer with its reply, so whether it saved is unknown. It printed: "%2$s".', $action, trim( (string) preg_replace( '/\s+/', ' ', \wp_strip_all_tags( substr( $reply['output'], 0, 200 ) ) ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( true !== $json['success'] ) {
            $message = is_array( $json['data'] ?? null ) && is_string( $json['data']['message'] ?? null ) ? $json['data']['message'] : '';
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine refused: %s Nothing was changed.', '' === $message ? 'it gave no reason.' : rtrim( $message, '.' ) . '.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $json;
    }

    private static function fresh_notices( string $path, $notices ): array {
        if ( ! is_array( $notices ) ) {
            return array();
        }
        $notices = array_values( $notices );
        if ( ! self::is_component_list( $notices ) ) {
            return self::notice_messages( $notices );
        }
        $list    = self::notice_list( $path );
        $seen    = self::$notices_seen[ $list ] ?? 0;
        $added                        = count( $notices ) >= $seen ? array_slice( $notices, $seen ) : $notices;
        self::$notices_seen[ $list ] = count( $notices );
        return self::notice_messages( $added );
    }

    private static function is_component_list( array $notices ): bool {
        foreach ( $notices as $notice ) {
            if ( ! is_array( $notice ) || ! array_key_exists( 'type', $notice ) ) {
                return false;
            }
        }
        return true;
    }

    private static function notice_messages( array $notices ): array {
        $messages = array();
        foreach ( $notices as $notice ) {
            $message = is_array( $notice ) && is_string( $notice['message'] ?? null ) ? trim( \wp_strip_all_tags( $notice['message'] ) ) : '';
            if ( '' !== $message ) {
                $messages[] = rtrim( $message, '.' ) . '.';
            }
        }
        return $messages;
    }

    private static function notice_list( string $path ): string {
        $route = explode( '/', ltrim( $path, '/' ) )[0];
        foreach ( self::KINDS as $kind => $spec ) {
            if ( in_array( $route, $spec['routes'], true ) ) {
                return str_replace( 'built_in_', '', $kind );
            }
        }
        return $route;
    }

    protected static function clear_caches(): void {
        foreach ( array( 'alloptions', 'notoptions', (string) self::KINDS['meta_box']['option'] ) as $cached ) {
            \wp_cache_delete( $cached, 'options' );
        }
        $engine = self::jet_engine();
        if ( isset( $engine->db ) && is_object( $engine->db ) && is_array( $engine->db->query_cache ) ) {
            $engine->db->query_cache = array();
        }
        foreach ( array( 'meta_boxes', 'relations', 'cpt', 'taxonomies', 'options_pages' ) as $component ) {
            if ( isset( $engine->$component->data ) && is_object( $engine->$component->data ) && method_exists( $engine->$component->data, 'reset_raw_cache' ) ) {
                $engine->$component->data->reset_raw_cache();
            }
        }
        if ( isset( $engine->glossaries->data ) && is_object( $engine->glossaries->data ) ) {
            $engine->glossaries->data->found_items = array();
        }
    }

    protected static function to_settings( string $kind, array $data ): array {
        switch ( $kind ) {
            case 'relation':
                return is_array( $data['args'] ?? null ) ? $data['args'] : array();
            case 'query':
                unset( $data['id'] );
                return $data;
            case 'content_type':
                return array(
                    'general_settings' => is_array( $data['args'] ?? null ) ? $data['args'] : array(),
                    'meta_fields'      => is_array( $data['meta_fields'] ?? null ) ? $data['meta_fields'] : array(),
                );
            case 'admin_page':
                return array( 'general_settings' => is_array( $data['args'] ?? null ) ? $data['args'] : array() );
        }
        return $data;
    }

    protected static function to_payload( string $kind, array $settings ): array {
        switch ( $kind ) {
            case 'relation':
                return array( 'args' => $settings );
            case 'query':
                return array( 'general_settings' => $settings );
        }
        return $settings;
    }

    protected static function merge( array $stored, array $sent ): array {
        foreach ( $sent as $key => $value ) {
            if ( self::merges_into( $value, $stored[ $key ] ?? null ) ) {
                $stored[ $key ] = self::merge( $stored[ $key ], $value );
                continue;
            }
            $stored[ $key ] = $value;
        }
        return $stored;
    }

    protected static function merges_into( $sent, $stored ): bool {
        return self::is_object_like( $stored ) && ( array() === $sent || self::is_object_like( $sent ) );
    }

    protected static function is_object_like( $value ): bool {
        if ( ! is_array( $value ) || array() === $value ) {
            return false;
        }
        return array_keys( $value ) !== range( 0, count( $value ) - 1 );
    }

    protected static function changed_paths( array $before, array $after ): array {
        $paths = array();
        foreach ( array_unique( array_merge( array_keys( $before ), array_keys( $after ) ) ) as $key ) {
            $was = $before[ $key ] ?? null;
            $now = $after[ $key ] ?? null;
            if ( self::is_object_like( $was ) && self::is_object_like( $now ) ) {
                foreach ( array_unique( array_merge( array_keys( $was ), array_keys( $now ) ) ) as $sub ) {
                    if ( ! self::same( $was[ $sub ] ?? null, $now[ $sub ] ?? null ) ) {
                        $paths[] = $key . '.' . $sub;
                    }
                }
            } elseif ( ! self::same( $was, $now ) ) {
                $paths[] = (string) $key;
            }
        }
        return $paths;
    }

    protected static function adjusted( array $sent, array $after, string $prefix = '' ): array {
        $adjusted = array();
        foreach ( $sent as $key => $value ) {
            $stored = $after[ $key ] ?? null;
            if ( self::merges_into( $value, $stored ) ) {
                $adjusted = array_merge( $adjusted, self::adjusted( $value, $stored, $prefix . $key . '.' ) );
            } elseif ( ! self::same( $value, $stored ) ) {
                $adjusted[] = array(
                    'path'   => $prefix . $key,
                    'sent'   => $value,
                    'stored' => $stored,
                );
            }
        }
        return $adjusted;
    }

    protected static function same( $a, $b ): bool {
        if ( is_array( $a ) || is_array( $b ) ) {
            if ( ! is_array( $a ) || ! is_array( $b ) || count( $a ) !== count( $b ) ) {
                return false;
            }
            if ( self::is_object_like( $a ) ) {
                ksort( $a );
                ksort( $b );
            }
            if ( array_keys( $a ) !== array_keys( $b ) ) {
                return false;
            }
            foreach ( $a as $key => $value ) {
                if ( ! self::same( $value, $b[ $key ] ) ) {
                    return false;
                }
            }
            return true;
        }
        if ( is_bool( $a ) || is_bool( $b ) ) {
            $switch = is_bool( $a ) ? $a : $b;
            $other  = is_bool( $a ) ? $b : $a;
            return $switch === filter_var( $other, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
        }
        return ( null === $a ? '' : (string) $a ) === ( null === $b ? '' : (string) $b );
    }

    protected static function field_names( string $kind, array $settings ): array {
        $fields = 'options_page' === $kind ? ( $settings['fields'] ?? array() ) : ( $settings['meta_fields'] ?? array() );
        $names  = array();
        foreach ( is_array( $fields ) ? $fields : array() as $field ) {
            if ( ! is_array( $field ) || ! is_string( $field['name'] ?? null ) || '' === $field['name'] ) {
                continue;
            }
            if ( ( ! empty( $field['object_type'] ) && 'field' !== $field['object_type'] ) || 'html' === ( $field['type'] ?? '' ) ) {
                continue;
            }
            $names[] = $field['name'];
        }
        return $names;
    }

    protected static function values_held( string $kind, array $settings, array $before, array $names ): ?int {
        global $wpdb;
        if ( array() === $names ) {
            return 0;
        }
        $general = is_array( $before['general_settings'] ?? null ) ? $before['general_settings'] : array();
        $slug    = is_string( $general['slug'] ?? null ) ? $general['slug'] : '';
        $deletes = ! empty( $settings['general_settings']['delete_metadata'] );
        switch ( $kind ) {
            case 'content_type':
                return self::column_values( $wpdb->prefix . 'jet_cct_' . $slug, $names );
            case 'post_type':
                $count = 0;
                if ( ! empty( $general['custom_storage'] ) && class_exists( '\Jet_Engine\CPT\Custom_Tables\Manager' ) ) {
                    $columns = self::column_values( \Jet_Engine\CPT\Custom_Tables\Manager::instance()->get_db_instance( $slug, array() )->table(), $names );
                    if ( null === $columns ) {
                        return null;
                    }
                    $count += $columns;
                }
                if ( $deletes ) {
                    $meta = self::count( "SELECT COUNT(*) AS n FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type = %s AND m.meta_key IN (" . self::marks( $names ) . ')', array_merge( array( $slug ), $names ) );
                    return null === $meta ? null : $count + $meta;
                }
                return $count;
            case 'taxonomy':
                return $deletes ? self::count( "SELECT COUNT(*) AS n FROM {$wpdb->termmeta} m JOIN {$wpdb->term_taxonomy} t ON t.term_id = m.term_id WHERE t.taxonomy = %s AND m.meta_key IN (" . self::marks( $names ) . ')', array_merge( array( $slug ), $names ) ) : 0;
            case 'meta_box':
                if ( ! $deletes ) {
                    return 0;
                }
                return self::meta_box_values( $general, $names );
        }
        return 0;
    }

    private static function meta_box_values( array $general, array $names ): ?int {
        global $wpdb;
        $type = $general['object_type'] ?? '';
        if ( 'user' === $type ) {
            return self::count( "SELECT COUNT(*) AS n FROM {$wpdb->usermeta} WHERE meta_key IN (" . self::marks( $names ) . ')', $names );
        }
        if ( 'post' === $type ) {
            $sql   = "SELECT COUNT(*) AS n FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} o ON o.ID = m.post_id WHERE m.meta_key IN (" . self::marks( $names ) . ')';
            $scope = $general['allowed_post_type'] ?? array();
            $col   = 'o.post_type';
        } elseif ( 'taxonomy' === $type ) {
            $sql   = "SELECT COUNT(*) AS n FROM {$wpdb->termmeta} m JOIN {$wpdb->term_taxonomy} o ON o.term_id = m.term_id WHERE m.meta_key IN (" . self::marks( $names ) . ')';
            $scope = $general['allowed_tax'] ?? array();
            $col   = 'o.taxonomy';
        } else {
            return 0;
        }
        $scope = array_values(
            array_filter(
                is_array( $scope ) ? $scope : array( $scope ),
                static function ( $value ): bool {
                    return is_string( $value ) && '' !== $value;
                }
            )
        );
        if ( array() !== $scope ) {
            $sql .= " AND {$col} IN (" . self::marks( $scope ) . ')';
        }
        return self::count( $sql, array_merge( $names, $scope ) );
    }

    private static function column_values( string $table, array $columns ): ?int {
        $held = array();
        foreach ( $columns as $column ) {
            $name   = '`' . str_replace( '`', '``', $column ) . '`';
            $held[] = "( {$name} IS NOT NULL AND {$name} <> '' )";
        }
        return self::count( 'SELECT COUNT(*) AS n FROM `' . str_replace( '`', '``', $table ) . '` WHERE ' . implode( ' OR ', $held ), array() );
    }

    protected static function count( string $sql, array $args ): ?int {
        global $wpdb;
        $query = array() === $args ? $sql : $wpdb->prepare( $sql, $args ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- placeholders only.
        if ( false === $wpdb->query( $query ) || '' !== (string) ( $wpdb->last_error ?? '' ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
            return null;
        }
        return isset( $wpdb->last_result[0]->n ) ? (int) $wpdb->last_result[0]->n : null;
    }

    private static function marks( array $values ): string {
        return implode( ', ', array_fill( 0, count( $values ), '%s' ) );
    }

    protected static function require_safe_query( array $settings ): void {
        if ( 'sql' === ( $settings['query_type'] ?? null ) ) {
            throw Detailed_Runtime_Error::for_validation( 'An SQL query reads any table of the site, so these tools do not create or change one: build it in JetEngine › Query Builder. Nothing was changed.' );
        }
        if ( ! filter_var( $settings['api_endpoint'] ?? false, FILTER_VALIDATE_BOOLEAN ) ) {
            return;
        }
        $access = $settings['api_access'] ?? '';
        $roles  = is_array( $settings['api_access_role'] ?? null ) ? array_filter( $settings['api_access_role'] ) : array();
        $caps   = is_string( $settings['api_access_cap'] ?? null ) ? array_filter( array_map( 'trim', explode( ',', $settings['api_access_cap'] ) ) ) : array();
        if ( ( in_array( $access, array( '', null, 'role' ), true ) && array() !== $roles ) || ( 'cap' === $access && array() !== $caps ) ) {
            return;
        }
        throw Detailed_Runtime_Error::for_validation( 'Nothing restricts this query\'s REST endpoint, so anyone can read its rows. Set api_access "role" with api_access_role, or "cap" with api_access_cap, or leave api_endpoint off. Nothing was changed.' );
    }

    protected static function require_strict_allows( string $slug, ?array $after ): void {
        if ( ! \Easy_MCP_AI\Drafts\Draft_Mode::strict() || '' === $slug ) {
            return;
        }
        $was = \Easy_MCP_AI\Drafts\Strict_Ceiling::is_content_type( $slug );
        if ( null === $after ) {
            $becomes = $was;
            $verb    = 'delete its definition, so its published items would stop showing';
        } else {
            $object = \get_post_type_object( $slug );
            $now    = ( ! empty( $after['publicly_queryable'] ) || ( is_object( $object ) && ! empty( $object->_builtin ) && ! empty( $after['public'] ) ) ) && empty( $after['exclude_from_search'] );
            $becomes = ! $was && $now;
            $verb    = 'make its published items public';
        }
        if ( ! $becomes ) {
            return;
        }
        global $wpdb;
        $statuses = \Easy_MCP_AI\Drafts\Strict_Ceiling::live_statuses();
        $live     = self::count( "SELECT COUNT(*) AS n FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN (" . self::marks( $statuses ) . ')', array_merge( array( $slug ), $statuses ) );
        if ( null === $live ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Draft mode is Strict, and the published, scheduled or private items of post type "%1$s" could not be counted (the database answered an error), so whether this call would %2$s is unknown. Nothing was changed. Try again.', $slug, $verb ) );
        }
        if ( 0 === $live ) {
            return;
        }
        throw new Strict_Refusal(
            Strict_Refusal::LEAD . ' A person changes it in JetEngine. Nothing was changed.',
            sprintf( 'Post type "%1$s" has %2$d published, scheduled or private item(s), and this call would %3$s. %4$s', $slug, $live, $verb, Strict_Refusal::SCOPE )
        );
    }

    protected static function settings_argument( array $arguments, bool $required ): array {
        $settings = $arguments['settings'] ?? array();
        if ( ! is_array( $settings ) || ( array() !== $settings && ! self::is_object_like( $settings ) ) || ( $required && array() === $settings ) ) {
            throw Detailed_Runtime_Error::for_validation( 'settings must be an object of JetEngine\'s settings' . ( Post_Type_Tool_Hint::may_reach( 'wp_jetengine_get_definition' ) ? ', in the shape wp_jetengine_get_definition returns them' : '' ) . '. Nothing was changed.' );
        }
        return $settings;
    }

    protected static function list_hint( string $kind ): string {
        return Post_Type_Tool_Hint::may_reach( 'wp_jetengine_list_definitions' ) ? sprintf( ' List them with wp_jetengine_list_definitions (kind %s).', $kind ) : '';
    }

    protected static function changed( string $what ): \RuntimeException {
        $version = defined( 'JET_ENGINE_VERSION' ) ? (string) constant( 'JET_ENGINE_VERSION' ) : 'on this site';
        return Detailed_Runtime_Error::fitted( sprintf( 'JetEngine %1$s no longer offers %2$s, which these tools were built against (JetEngine 3.9.2). Nothing was changed.', $version, $what ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }
}
