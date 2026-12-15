<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Items extends Base_Tool {

    use Pods_Tool;

    const MAX_LIMIT = 100;

    public function get_name() {
        return 'wp_pods_list_items';
    }

    public function get_description() {
        return 'Lists the items of an Advanced Content Type of the Pods plugin (a pod of type "pod", whose items live in a table of their own and no post tool reaches), with every field value; relationship and file fields as ids. Required: `pod` (its name). Optional: `search` (Pods\' own search of the pod\'s title field), `limit` (1–100, default 20), `page` (default 1). Returns { items: [ { id, fields: { name: value } } ], total, page, limit }. Posts of a post-type pod are listed by the post and CPT tools. Requires Pods 3.1+ and Pods\' read access to the pod.';
    }

    public function get_required_capability() {
        return 'read';
    }

    public function get_annotations() {
        return $this->pods_annotations( 'read' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'pod'    => array(
                    'type'        => 'string',
                    'description' => 'The name of an Advanced Content Type (a pod of type "pod").',
                ),
                'search' => array(
                    'type'        => 'string',
                    'description' => 'Text to search for in the pod\'s title field.',
                ),
                'limit'  => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_LIMIT,
                    'description' => 'Items per page, 1–100 (default 20).',
                ),
                'page'   => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'The page, from 1 (default 1).',
                ),
            ),
            'required'   => array( 'pod' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_available();
        $pod   = Pods_Api::content_type( self::name_arg( $arguments, 'pod' ) );
        $name  = (string) $pod->get_arg( 'name' );
        $limit = isset( $arguments['limit'] ) ? $this->parse_required_id( $arguments['limit'], 'limit' ) : 20;
        $page  = isset( $arguments['page'] ) ? $this->parse_required_id( $arguments['page'], 'page' ) : 1;
        if ( $limit > self::MAX_LIMIT ) {
            throw new \InvalidArgumentException( sprintf( 'limit must be at most %d.', self::MAX_LIMIT ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        Pods_Api::require_item_access( $name, 'read', null );
        $search = self::text_arg( $arguments, 'search' );
        if ( '0' === $search ) {
            throw new \InvalidArgumentException( 'Pods cannot search for "0": it reads it as no search at all. Search for a longer text.' );
        }
        $params = array(
            'limit'        => $limit,
            'page'         => $page,
            'orderby'      => '`t`.`id` ASC',
            'search'       => '' !== $search,
            'search_query' => '' !== $search ? $search : null,
            'pagination'   => true,
        );
        $hidden = array();
        $result = Pods_Api::run(
            static function () use ( $name, $pod, $params, $page, $limit, &$hidden ) {
                $found    = \pods( $name )->find( $params );
                $items    = array();
                $withheld = 0;
                while ( $found->fetch() ) {
                    $id = (int) $found->id();
                    if ( ! Pods_Api::may_read_item( $name, $id ) ) {
                        ++$withheld;
                        continue;
                    }
                    $access = Pods_Api::readable( $pod, $id, $found );
                    self::refuse_moved( $found, $id );
                    $fields = Pods_Api::read(
                        $found,
                        $pod,
                        $access['readable'],
                        static function () use ( $found, $id ): void {
                            self::refuse_moved( $found, $id );
                        }
                    );
                    $hidden  = array_merge( $hidden, $access['hidden'] );
                    $items[] = array(
                        'id'     => $id,
                        'fields' => $fields,
                    );
                }
                $listed = array(
                    'items' => $items,
                    'total' => (int) $found->total_found(),
                    'page'  => $page,
                    'limit' => $limit,
                );
                if ( $withheld > 0 ) {
                    $listed['withheld'] = $withheld;
                    $listed['notice']   = sprintf( 'Pods\' access check refused this account %d item(s) of this page, which are left out; total counts them.', $withheld );
                }
                return $listed;
            },
            'list the items'
        );
        if ( array() !== $hidden ) {
            $result['hidden_fields'] = array_values( array_unique( $hidden ) );
        }
        return Pods_Api::masked( $result, $pod, array( 'items.*.fields' ) );
    }

    private static function refuse_moved( $found, int $id ): void {
        if ( (int) $found->id() !== $id ) {
            throw new \RuntimeException( sprintf( 'A site filter moved the listing off item %d while it was read, so the listing stopped rather than show another item\'s values under it.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }
}
