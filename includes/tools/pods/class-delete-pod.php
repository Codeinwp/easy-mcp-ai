<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Pod extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_delete_pod';
    }

    public function get_description() {
        return 'Deletes a pod of the Pods plugin with its groups and field definitions. What goes with it depends on the pod: an Advanced Content Type, or any pod stored in a table, loses its own table (pods_<name> after the table prefix) and every item and value in it; a post type or taxonomy the pod created keeps its posts or terms in the database, but they are no longer registered, so WordPress no longer shows or serves them; an extended post type, taxonomy, user, media or comment keeps its own objects, and values stored in meta stay there unread. Relationship fields of other pods paired with its fields are unpaired and can lose their values, and fields relating to it as an Advanced Content Type are left relating to no pod; `removed` names them. Posts, terms and users are never deleted by this tool. Required: `pod` (its name). Returns { deleted: true, pod: { name, type, storage, object }, removed }. Requires Pods 3.1+ and a Pods administrator.';
    }

    public function get_required_capability() {
        return Pods_Api::admin_capability();
    }

    public function get_annotations() {
        return $this->pods_annotations( 'delete' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'pod' => array(
                    'type'        => 'string',
                    'description' => 'The pod\'s name.',
                ),
            ),
            'required'   => array( 'pod' ),
        );
    }

    public function describe( array $arguments ) {
        if ( null !== Pods_Api::unavailable() ) {
            return '';
        }
        try {
            $pod = Pods_Api::pod( self::text_arg( $arguments, 'pod' ) );
            /* translators: 1: pod name, 2: what is removed with it */
            return sprintf( __( 'Delete pod "%1$s". %2$s', 'easy-mcp-ai' ), (string) $pod->get_arg( 'name' ), self::removed( $pod ) );
        } catch ( \Exception $e ) {
            return '';
        }
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $pod     = Pods_Api::pod( self::name_arg( $arguments, 'pod' ) );
        $removed = self::removed( $pod );
        $id      = (int) $pod->get_arg( 'id' );
        $deleted = Pods_Api::run(
            static function () use ( $id ) {
                return \pods_api()->delete_pod( array( 'id' => $id ), true, false );
            },
            'delete the pod'
        );
        if ( true !== $deleted ) {
            throw new \RuntimeException( sprintf( 'Pods did not delete pod "%s" and gave no reason.', $pod->get_arg( 'name' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        Pods_Api::require_deleted( $id, sprintf( 'pod "%s"', $pod->get_arg( 'name' ) ), $removed );
        return array(
            'deleted' => true,
            'pod'     => array(
                'name'    => (string) $pod->get_arg( 'name' ),
                'type'    => (string) $pod->get_arg( 'type' ),
                'storage' => (string) $pod->get_arg( 'storage' ),
                'object'  => (string) $pod->get_arg( 'object' ),
            ),
            'removed' => $removed,
        );
    }

    private static function removed( $pod ): string {
        global $wpdb;
        $name  = (string) $pod->get_arg( 'name' );
        $type  = (string) $pod->get_arg( 'type' );
        $parts = array( 'Its groups and field definitions are deleted.' );
        if ( 'table' === (string) $pod->get_arg( 'storage' ) ) {
            $parts[] = sprintf( 'Its table %1$spods_%2$s is dropped with every %3$s stored in it.', $wpdb->prefix, $name, 'pod' === $type ? 'item' : 'value' );
        }
        $ids  = array_values( array_map( static function ( $field ): int { return (int) $field->get_arg( 'id' ); }, Pods_Api::fields( $pod ) ) );
        $rows = (bool) Pods_Api::run(
            static function (): bool {
                return ! \pods_tableless() && \pods_podsrel_enabled( null, 'PodsAPI::delete_pod' );
            },
            'read whether Pods keeps relationship rows'
        );
        $parts[] = Pods_Api::paired_text( Pods_Api::paired_fields( $ids, (int) $pod->get_arg( 'id' ) ), 'its fields', $rows );
        $parts[] = self::relating_text( $pod );
        $extends = '' !== (string) $pod->get_arg( 'object' ) || in_array( $type, array( 'user', 'media', 'comment' ), true );
        if ( $extends ) {
            $parts[] = 'The WordPress objects it extends stay; values Pods stored in their meta stay there, unread.';
        } elseif ( 'post_type' === $type || 'taxonomy' === $type ) {
            $parts[] = sprintf( 'The %1$s stay in the database but the %2$s "%3$s" is no longer registered, so WordPress no longer shows or serves them.', 'post_type' === $type ? 'posts' : 'terms', 'post_type' === $type ? 'post type' : 'taxonomy', $name );
        } elseif ( 'settings' === $type ) {
            $parts[] = 'Its saved settings stay in the options table, unread.';
        }
        return implode( ' ', array_filter( $parts ) );
    }

    private static function relating_text( $pod ): string {
        $target = (string) $pod->get_arg( 'object' );
        $target = '' === $target ? (string) $pod->get_arg( 'name' ) : $target;
        $same   = static function ( $value, string $text ): bool {
            return is_scalar( $value ) && 0 === strcasecmp( rtrim( (string) $value, ' ' ), rtrim( $text, ' ' ) );
        };
        $names  = array();
        foreach ( Pods_Api::all_pods() as $other ) {
            if ( (int) $other->get_arg( 'id' ) === (int) $pod->get_arg( 'id' ) ) {
                continue;
            }
            foreach ( Pods_Api::fields( $other ) as $name => $field ) {
                $args = $field->get_args();
                if ( $same( $args['pick_object'] ?? '', 'pod' ) && $same( $args['pick_val'] ?? '', $target ) ) {
                    $names[] = $other->get_arg( 'name' ) . '.' . $name;
                }
            }
        }
        return array() === $names ? '' : sprintf( 'These relationship fields of other pods relate to it and are left relating to no pod: %s.', implode( ', ', $names ) );
    }
}
