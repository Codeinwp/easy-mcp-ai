<?php

namespace Easy_MCP_AI\Tools\JetEngine_Cct;

use Easy_MCP_AI\Drafts\Draft_Mode;
use Easy_MCP_AI\Drafts\Strict_Refusal;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\JetEngine_Data\Field_Value;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Cct_Item_Tool extends Base_Tool {

    const MODULE = 'Jet_Engine\\Modules\\Custom_Content_Types\\Module';

    const SERVICE = array(
        '_ID'                => 'id',
        'cct_status'         => 'status',
        'cct_author_id'      => 'author_id',
        'cct_created'        => 'created',
        'cct_modified'       => 'modified',
        'cct_single_post_id' => 'single_post_id',
    );

    const STATUSES = array( 'publish', 'draft' );

    public function get_category() {
        return 'jetengine';
    }

    public function get_required_capability() {
        return 'edit_posts';
    }

    public static function manager(): ?object {
        if ( ! function_exists( 'jet_engine' ) || ! class_exists( self::MODULE, false ) ) {
            return null;
        }
        $module  = call_user_func( array( self::MODULE, 'instance' ) );
        $manager = is_object( $module ) && isset( $module->manager ) ? $module->manager : null;
        return is_object( $manager ) && method_exists( $manager, 'get_content_types' ) ? $manager : null;
    }

    protected static function usable_types(): array {
        $manager = self::manager();
        $types   = array();
        foreach ( null === $manager ? array() : (array) $manager->get_content_types() as $slug => $factory ) {
            if ( is_object( $factory ) && $factory->user_has_access() ) {
                $types[ (string) $slug ] = $factory;
            }
        }
        return $types;
    }

    protected static function factory( array $arguments ): object {
        $manager = self::manager();
        if ( null === $manager ) {
            throw Detailed_Runtime_Error::fitted( 'JetEngine\'s Custom Content Types module is not active on this site. Nothing was read or changed.' );
        }
        $slug = isset( $arguments['type'] ) && is_string( $arguments['type'] ) ? trim( $arguments['type'] ) : '';
        if ( '' === $slug ) {
            throw Detailed_Runtime_Error::for_validation( 'type is required: the slug of a Custom Content Type. Nothing was read or changed.' );
        }
        $factory = $manager->get_content_types( $slug );
        if ( ! is_object( $factory ) ) {
            $known = array_keys( self::usable_types() );
            throw Detailed_Runtime_Error::fitted(
                sprintf( 'There is no Custom Content Type "%1$s"%2$s. Nothing was read or changed.', $slug, array() === $known ? '' : ' (types you can use: ' . implode( ', ', $known ) . ')' )
            );
        }
        if ( ! $factory->user_has_access() ) {
            throw Detailed_Runtime_Error::fitted(
                sprintf( 'Your account cannot use the items of Custom Content Type "%1$s": JetEngine lets only users with the %2$s capability manage them. Nothing was read or changed.', $slug, (string) $factory->user_cap() )
            );
        }
        return $factory;
    }

    protected static function fields( object $factory ): array {
        $fields = array();
        foreach ( (array) $factory->get_formatted_fields() as $name => $field ) {
            if ( ! isset( self::SERVICE[ $name ] ) && is_array( $field ) && 'service_field' !== ( $field['object_type'] ?? 'field' ) ) {
                $fields[ (string) $name ] = $field;
            }
        }
        return $fields;
    }

    protected static function id( array $arguments ): int {
        $id = $arguments['id'] ?? null;
        if ( is_string( $id ) && ctype_digit( $id ) ) {
            $id = (int) $id;
        }
        if ( ! is_int( $id ) || $id < 1 ) {
            throw Detailed_Runtime_Error::for_validation( 'id must be the positive item id (_ID) of an item of the type. Nothing was read or changed.' );
        }
        return $id;
    }

    protected static function stored( object $factory, int $id ): ?array {
        $db = $factory->db;
        $db->reset_found_items_cache();
        $flag = $db->get_format_flag();
        $db->set_format_flag( \ARRAY_A );
        try {
            $item = $db->get_item( $id );
        } finally {
            $db->set_format_flag( $flag );
        }
        return is_array( $item ) ? $item : null;
    }

    protected static function require_item( object $factory, int $id ): array {
        $item = self::stored( $factory, $id );
        if ( null === $item ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Custom Content Type "%1$s" has no item %2$d. Nothing was read or changed.', (string) $factory->get_arg( 'slug' ), $id ) );
        }
        return $item;
    }

    protected static function shaped( object $factory, array $row ): array {
        $item = array();
        foreach ( self::SERVICE as $column => $name ) {
            if ( array_key_exists( $column, $row ) ) {
                $item[ $name ] = in_array( $column, array( '_ID', 'cct_author_id', 'cct_single_post_id' ), true ) && is_numeric( $row[ $column ] ) ? (int) $row[ $column ] : $row[ $column ];
            }
        }
        $item['fields'] = array();
        foreach ( array_keys( self::fields( $factory ) ) as $name ) {
            $item['fields'][ $name ] = $row[ $name ] ?? null;
        }
        return $item;
    }

    protected static function sent_fields( object $factory, array $arguments ): array {
        $sent = $arguments['fields'] ?? array();
        if ( ! is_array( $sent ) || ( array() !== $sent && array_keys( $sent ) === range( 0, count( $sent ) - 1 ) ) ) {
            throw Detailed_Runtime_Error::for_validation( 'fields must be an object of field names and values. Nothing was changed.' );
        }
        $known   = self::fields( $factory );
        $unknown = array_diff( array_map( 'strval', array_keys( $sent ) ), array_keys( $known ) );
        if ( array() !== $unknown ) {
            $service = array_intersect( $unknown, array_keys( self::SERVICE ) );
            throw Detailed_Runtime_Error::for_validation(
                sprintf(
                    '%1$s %2$s not a field of Custom Content Type "%3$s"%4$s (its fields: %5$s). Nothing was changed.',
                    implode( ', ', $unknown ),
                    1 === count( $unknown ) ? 'is' : 'are',
                    (string) $factory->get_arg( 'slug' ),
                    array() === $service ? '' : '; JetEngine sets the item id, author and dates itself, and the status is the `status` argument',
                    array() === $known ? 'none' : implode( ', ', array_keys( $known ) )
                )
            );
        }
        return $sent;
    }

    protected static function sent_status( array $arguments ): ?string {
        if ( ! isset( $arguments['status'] ) ) {
            return null;
        }
        if ( ! in_array( $arguments['status'], self::STATUSES, true ) ) {
            throw Detailed_Runtime_Error::for_validation( 'status must be publish or draft. Nothing was changed.' );
        }
        return $arguments['status'];
    }

    protected static function require_strict_allows( object $factory, int $id, string $was, string $becomes ): void {
        if ( ! Draft_Mode::strict() || ( 'publish' !== $was && 'publish' !== $becomes ) ) {
            return;
        }
        throw new Strict_Refusal(
            Strict_Refusal::LEAD . ' A person changes it in JetEngine. Nothing was changed.',
            sprintf(
                '%1$s of Custom Content Type "%2$s" %3$s. %4$s',
                0 === $id ? 'A new item' : 'Item ' . $id,
                (string) $factory->get_arg( 'slug' ),
                'publish' === $was ? 'is published' : 'would be published',
                Strict_Refusal::SCOPE
            )
        );
    }

    protected static function save( object $factory, array $item ): int {
        $saved = $factory->get_item_handler()->update_item( $item );
        if ( is_wp_error( $saved ) ) {
            throw Detailed_Runtime_Error::fitted( 'JetEngine refused: ' . $saved->get_error_message() );
        }
        if ( ! is_numeric( $saved ) || (int) $saved < 1 ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine saved no item of Custom Content Type "%s" and gave no reason.', (string) $factory->get_arg( 'slug' ) ) );
        }
        return (int) $saved;
    }

    protected static function stored_differently( array $sent, array $stored ): array {
        $differ = array();
        foreach ( $sent as $name => $value ) {
            if ( ! Field_Value::same( $value, $stored[ $name ] ?? null ) ) {
                $differ[ $name ] = $stored[ $name ] ?? null;
            }
        }
        return $differ;
    }

    protected static function type_property(): array {
        return array(
            'type'        => 'string',
            'description' => 'The Custom Content Type\'s slug' . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_list_cct_items' ) ? ' (wp_jetengine_list_cct_items without a type lists the ones you can use)' : '' ) . '.',
        );
    }

    protected static function id_property(): array {
        return array(
            'type'        => 'integer',
            'minimum'     => 1,
            'description' => 'The item id (its _ID).',
        );
    }

    protected static function fields_property( string $what ): array {
        return array(
            'type'        => 'object',
            'description' => 'Field names and values, e.g. { "title": "Spring sale", "price": 20, "tags": ["a", "b"] }. ' . $what . ' Checkbox, gallery, repeater and multiple-choice fields take a list; a repeater a list of objects.',
        );
    }

    protected static function status_property(): array {
        return array(
            'type'        => 'string',
            'enum'        => self::STATUSES,
            'description' => 'publish or draft.',
        );
    }
}
