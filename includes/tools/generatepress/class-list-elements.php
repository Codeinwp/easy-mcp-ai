<?php
namespace Easy_MCP_AI\Tools\GeneratePress;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Elements extends Base_Tool {

    use GP_Elements_Tool;

    const LIMIT = 500;

    public function get_name() {
        return 'wp_gp_list_elements';
    }

    public function get_description() {
        return 'Lists GP Premium Elements (Appearance › Elements): hooks, block elements, headers and layouts, published or draft. Optional: type, status. Returns { elements: [{ id, title, status, type, hook, priority, block_type?, conditions_from?, display_conditions, php_runs? }], choices? }; a loop content template\'s display rules are those of the parent its conditions_from names. include_choices: true adds choices: { types, hooks (where a hook element can be printed), location_rules and user_rules (rule: label, the values display_conditions, exclude_conditions and user_conditions take on this site) }. Only published elements run. Requires GeneratePress with GP Premium\'s Elements module, and the capability GP Premium\'s Elements screen asks (manage_options by default).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'type'            => array(
                    'type'        => 'string',
                    'enum'        => GP_Elements::TYPES,
                    'description' => 'Only elements of this type.',
                ),
                'status'          => array(
                    'type'        => 'string',
                    'enum'        => array( 'any', 'publish', 'draft' ),
                    'default'     => 'any',
                    'description' => 'Only published or only draft elements. Default any.',
                ),
                'include_choices' => array(
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Also return the hooks and display rules GP Premium offers on this site.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        self::require_elements();
        $type     = isset( $arguments['type'] ) ? (string) $arguments['type'] : '';
        $status   = isset( $arguments['status'] ) ? (string) $arguments['status'] : 'any';
        $choices  = self::boolean_arg( $arguments, 'include_choices', false, 'Nothing was read.' );
        if ( '' !== $type && ! in_array( $type, GP_Elements::TYPES, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'type must be one of %s, not "%s".', implode( ', ', GP_Elements::TYPES ), $type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! in_array( $status, array( 'any', 'publish', 'draft' ), true ) ) {
            throw new \InvalidArgumentException( sprintf( 'status must be any, publish or draft, not "%s".', $status ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $query = array(
            'post_type'        => GP_Elements::POST_TYPE,
            'post_status'      => 'any' === $status ? array( 'publish', 'draft', 'pending', 'private', 'future' ) : $status,
            'numberposts'      => self::LIMIT,
            'orderby'          => 'ID',
            'order'            => 'ASC',
            'suppress_filters' => false,
        );
        if ( '' !== $type ) {
            $query['meta_query'] = array(
                array(
                    'key'   => GP_Elements::TYPE_KEY,
                    'value' => $type,
                ),
            );
        }
        $elements = array();
        foreach ( (array) \get_posts( $query ) as $post ) {
            if ( ! is_object( $post ) || ! \current_user_can( 'edit_post', (int) $post->ID ) ) {
                continue;
            }
            $element = self::element( $post );
            if ( '' === $type || $type === $element['type'] ) {
                $elements[] = self::row( $element );
            }
        }
        $reply = array( 'elements' => $elements );
        if ( $choices ) {
            $reply['choices'] = array(
                'types'          => GP_Elements::TYPES,
                'hooks'          => GP_Elements::hooks(),
                'location_rules' => GP_Elements::location_rules(),
                'user_rules'     => GP_Elements::user_rules(),
            );
        }
        return $reply;
    }

    private static function row( array $element ): array {
        $row = array(
            'id'                 => $element['id'],
            'title'              => $element['title'],
            'status'             => $element['status'],
            'type'               => $element['type'],
            'hook'               => $element['hook']['hook'] ?? null,
            'priority'           => $element['hook']['priority'] ?? null,
            'display_conditions' => array_map(
                static function ( array $condition ): string {
                    return '' === $condition['object'] ? $condition['rule'] : $condition['rule'] . ':' . $condition['object'];
                },
                $element['display_conditions']
            ),
        );
        if ( 'custom' === $row['hook'] ) {
            $row['hook'] = 'custom:' . (string) $element['hook']['custom_hook'];
        }
        if ( isset( $element['block_type'] ) ) {
            $row['block_type'] = $element['block_type'];
        }
        if ( isset( $element['conditions_from'] ) ) {
            $row['conditions_from'] = $element['conditions_from'];
        }
        if ( isset( $element['php_runs'] ) ) {
            $row['php_runs'] = $element['php_runs'];
        }
        return $row;
    }
}
