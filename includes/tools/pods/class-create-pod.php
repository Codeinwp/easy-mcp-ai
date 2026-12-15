<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Pod extends Base_Tool {

    use Pods_Tool;

    const CREATE_TYPES = array( 'post_type', 'taxonomy', 'pod', 'settings' );

    const EXTEND_TYPES = array( 'post_type', 'taxonomy', 'user', 'media', 'comment' );

    const MAX_IDENTIFIER = 64;

    public function get_name() {
        return 'wp_pods_create_pod';
    }

    public function get_description() {
        return 'Creates a pod with the Pods plugin, as its Add New wizard does. `mode: "create"` (default) makes a new custom post type (`type: "post_type"`), taxonomy (`"taxonomy"`), Advanced Content Type (`"pod"`: items in a table of their own' . self::item_tools() . ') or settings page (`"settings"`); `mode: "extend"` adds Pods fields to an existing post type or taxonomy (`name` is its name, e.g. "post", "page", "category") or to users, media or comments. Required: `type`, and `name` except when extending users, media or comments. Optional: `label_singular`, `label_plural`, `storage` ("meta", default, or "table"), `public` (default true), and `options`: further Pods settings saved after creation (e.g. { "rest_enable": 1, "supports_thumbnail": 1, "menu_icon": "dashicons-book" }); `update_count_callback` is refused. Returns { created: true, pod: { id, name, label, type, storage, object, groups } }. A table pod is refused when its table (pods_<name> after the table prefix) already exists, since Pods would drop it.' . ( Post_Type_Tool_Hint::may_describe( 'wp_pods_create_field' ) ? ' Then add fields with wp_pods_create_field.' : '' ) . ' Requires Pods 3.1+ and a Pods administrator.';
    }

    public function get_required_capability() {
        return Pods_Api::admin_capability();
    }

    public function get_annotations() {
        return $this->pods_annotations( 'write' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'mode'           => array(
                    'type'        => 'string',
                    'enum'        => array( 'create', 'extend' ),
                    'description' => '"create" a new content type (default) or "extend" an existing one.',
                ),
                'type'           => array(
                    'type'        => 'string',
                    'enum'        => array( 'post_type', 'taxonomy', 'pod', 'settings', 'user', 'media', 'comment' ),
                    'description' => 'create: post_type, taxonomy, pod (Advanced Content Type) or settings. extend: post_type, taxonomy, user, media or comment.',
                ),
                'name'           => array(
                    'type'        => 'string',
                    'description' => 'create: the new pod\'s name (lowercase letters, digits and underscores). extend: the post type or taxonomy to extend.',
                ),
                'label_singular' => array(
                    'type'        => 'string',
                    'description' => 'create: the singular label (the settings page title for a settings pod).',
                ),
                'label_plural'   => array(
                    'type'        => 'string',
                    'description' => 'create: the plural label.',
                ),
                'storage'        => array(
                    'type'        => 'string',
                    'enum'        => array( 'meta', 'table' ),
                    'description' => 'Where field values are stored for a post type, taxonomy, user or comment pod: "meta" (default) or "table" (a table of its own, named pods_<name> after the table prefix).',
                ),
                'public'         => array(
                    'type'        => 'boolean',
                    'description' => 'create: whether the post type, taxonomy or Advanced Content Type is public and publicly queryable (default true).',
                ),
                'options'        => array(
                    'type'        => 'object',
                    'description' => 'Further Pods settings of the pod by their Pods names, saved after it is created. update_count_callback, name, type, storage and object are refused.',
                ),
            ),
            'required'   => array( 'type' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $mode    = isset( $arguments['mode'] ) ? self::text_arg( $arguments, 'mode' ) : 'create';
        $this->refuse_unless_one_of( 'mode', $mode, array( 'create', 'extend' ), $arguments['mode'] ?? '', 'create or extend' );
        $type    = self::name_arg( $arguments, 'type' );
        $allowed = 'create' === $mode ? self::CREATE_TYPES : self::EXTEND_TYPES;
        $this->refuse_unless_one_of( 'type', $type, $allowed, $arguments['type'], implode( ', ', $allowed ) . ' with mode ' . $mode );
        $storage = isset( $arguments['storage'] ) ? self::text_arg( $arguments, 'storage' ) : 'meta';
        $this->refuse_unless_one_of( 'storage', $storage, array( 'meta', 'table' ), $arguments['storage'] ?? '', 'meta or table' );
        $public  = self::boolean_arg( $arguments, 'public', true, 'Nothing was changed.' );
        $options = Pods_Api::options( $arguments, Pods_Api::REFUSED_POD_OPTIONS );
        $params  = 'create' === $mode
            ? self::create_params( $type, $arguments, $storage, $public )
            : self::extend_params( $type, $arguments, $storage );
        $table = self::table_of( $mode, $type, $storage, $arguments );
        if ( 'create' === $mode ) {
            self::refuse_altered_name( $type, self::name_arg( $arguments, 'name' ), null !== $table );
        }
        self::refuse_table_trouble( $table );

        $id = (int) Pods_Api::run(
            static function () use ( $params ) {
                return \pods_api()->add_pod( $params );
            },
            'create the pod'
        );
        if ( $id < 1 ) {
            throw new \RuntimeException( 'Pods did not create the pod and gave no reason. Nothing was changed.' );
        }
        $created = array( 'created' => true );
        if ( array() !== $options ) {
            try {
                Pods_Api::run(
                    static function () use ( $id, $options ) {
                        return \pods_api()->save_pod( array_merge( $options, array( 'id' => $id ) ) );
                    },
                    'save the pod\'s options'
                );
            } catch ( \RuntimeException $e ) {
                $created['options_saved'] = false;
                $created['notice']        = $e->getMessage() . ' The pod was created without them' . ( Post_Type_Tool_Hint::may_reach( 'wp_pods_update_pod' ) ? '; set them with wp_pods_update_pod.' : '.' );
            }
        }
        $pod            = Pods_Api::run(
            static function () use ( $id ) {
                return \pods_api()->load_pod( array( 'id' => $id ), false );
            },
            'read the new pod'
        );
        $created['pod'] = is_object( $pod ) ? List_Pods::summary( $pod ) : array( 'id' => $id );
        return $created;
    }

    private static function item_tools(): string {
        $tools = array_values( array_filter( array( 'wp_pods_list_items', 'wp_pods_create_item', 'wp_pods_update_item', 'wp_pods_delete_item' ), array( Post_Type_Tool_Hint::class, 'may_describe' ) ) );
        $last  = array_pop( $tools );
        if ( null === $last ) {
            return '';
        }
        return ', managed with ' . ( array() === $tools ? $last : implode( ', ', $tools ) . ' and ' . $last );
    }

    private static function table_of( string $mode, string $type, string $storage, array $arguments ): ?string {
        if ( 'settings' === $type || ( 'pod' !== $type && 'table' !== $storage ) ) {
            return null;
        }
        $name = 'extend' === $mode && in_array( $type, array( 'user', 'media', 'comment' ), true ) ? $type : self::name_arg( $arguments, 'name' );
        return 'pods_' . $name;
    }

    private static function refuse_altered_name( string $type, string $name, bool $tabled ): void {
        global $wpdb;
        $limits = array(
            'post_type' => array( 20, ' for a post type' ),
            'taxonomy'  => array( 32, ' for a taxonomy' ),
        );
        list( $limit, $why ) = $limits[ $type ] ?? array( 200, '' );
        $room                = self::MAX_IDENTIFIER - strlen( $wpdb->prefix . 'pods_' );
        if ( $tabled && $room < 1 ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( 'The table prefix of this site (%1$s) leaves no room for a pod\'s table name within the %2$s characters MySQL and MariaDB take. Nothing was changed.', array( $wpdb->prefix, (string) self::MAX_IDENTIFIER ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( $tabled && $room < $limit ) {
            $limit = $room;
            $why   = ' for a pod kept in a table, whose table name ' . $wpdb->prefix . 'pods_<name> takes at most ' . self::MAX_IDENTIFIER;
        }
        if ( ! empty( $name ) && \pods_clean_name( $name ) === $name && trim( $name, '-' ) === $name && strlen( $name ) <= $limit ) {
            return;
        }
        $suggested = trim( substr( (string) \pods_clean_name( $name ), 0, $limit ), '-' );
        $rule      = sprintf( 'A name must be lower case letters, digits, _ and - (no - at either end, none twice in a row, not "0"), at most %1$d characters%2$s. Pods cleans any other name for the pod but builds its table under the name sent.', $limit, $why );
        $refusal   = 'name is not one Pods keeps as sent for the pod and its table. Nothing was changed.';
        if ( ! empty( $suggested ) && Refusal_Text::scrubbed( $suggested ) === $suggested ) {
            $line = sprintf( 'name is not one Pods keeps as sent for the pod and its table; for example "%s". Nothing was changed.', $suggested );
            if ( Refusal_Text::fits( $line ) ) {
                $refusal = $line;
            } else {
                $rule .= sprintf( ' For example "%s".', $suggested );
            }
        }
        throw new Detailed_Tool_Error( $refusal, $rule ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function refuse_table_trouble( ?string $table ): void {
        global $wpdb;
        if ( null === $table ) {
            return;
        }
        if ( function_exists( 'pods_tableless' ) && \pods_tableless() ) {
            throw new \InvalidArgumentException( 'This site runs Pods without tables of its own (PODS_TABLELESS), so it cannot keep an Advanced Content Type or table storage: Pods would make a post type kept in meta instead. Nothing was changed.' );
        }
        $name = $wpdb->prefix . $table;
        if ( strlen( $name ) > self::MAX_IDENTIFIER ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( 'The table Pods would build for the pod, %1$s, is longer than the %2$s characters MySQL and MariaDB take for a table name. Nothing was changed.', array( $name, (string) self::MAX_IDENTIFIER ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- whether the table exists now, never cached.
        if ( null === $found && '' !== (string) $wpdb->last_error ) {
            throw new \RuntimeException( Refusal_Text::fit( 'Whether the table %s already exists could not be read (the database refused the query), and Pods would drop it. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( \Easy_MCP_AI\Schema_Guard::table_found( $found, $name ) ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( 'The table %s already exists, and Pods would drop it with every row in it to build the pod\'s table. Choose another name, or remove the table first. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function create_params( string $type, array $arguments, string $storage, bool $public ): array {
        $name     = self::name_arg( $arguments, 'name' );
        $singular = self::text_arg( $arguments, 'label_singular' );
        $plural   = self::text_arg( $arguments, 'label_plural' );
        if ( 'settings' === $type ) {
            return array(
                'create_extend'       => 'create',
                'create_pod_type'     => 'settings',
                'create_setting_name' => $name,
                'create_label_title'  => '' !== $singular ? $singular : $plural,
            );
        }
        return array(
            'create_extend'             => 'create',
            'create_pod_type'           => $type,
            'create_name'               => $name,
            'create_label_singular'     => $singular,
            'create_label_plural'       => $plural,
            'create_storage'            => $storage,
            'create_public'             => $public ? 1 : 0,
            'create_publicly_queryable' => $public ? 1 : 0,
            'create_rest_api'           => 1,
        );
    }

    private static function extend_params( string $type, array $arguments, string $storage ): array {
        $params = array(
            'create_extend'   => 'extend',
            'extend_pod_type' => $type,
            'extend_storage'  => $storage,
        );
        if ( 'post_type' === $type ) {
            $name = self::name_arg( $arguments, 'name' );
            if ( ! post_type_exists( $name ) ) {
                throw new \InvalidArgumentException( Refusal_Text::fit( 'No post type is named "%s", so it cannot be extended. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $params['extend_post_type'] = $name;
        } elseif ( 'taxonomy' === $type ) {
            $name = self::name_arg( $arguments, 'name' );
            if ( ! taxonomy_exists( $name ) ) {
                throw new \InvalidArgumentException( Refusal_Text::fit( 'No taxonomy is named "%s", so it cannot be extended. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $params['extend_taxonomy']         = $name;
            $params['extend_storage_taxonomy'] = $storage;
        }
        return $params;
    }
}
