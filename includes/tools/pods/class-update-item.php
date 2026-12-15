<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Item extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_update_item';
    }

    public function get_description() {
        return 'Changes field values of an item of an Advanced Content Type of the Pods plugin, validated and saved by Pods; fields not sent keep their values. Required: `pod`, `id` (an item id), `values`: field names and values (relationship and file fields take a list of ids, which replaces the current list). An unknown field name is refused. Returns { updated, item: { id, fields? }, hidden_fields?, stored_differently?, notice? } where updated is false, with a notice, when every value sent already reads as stored, and stored_differently lists any field Pods saved as another value; fields is left out, with a notice, when Pods lets this account edit the item but not read it. Requires Pods 3.1+ and Pods\' edit access to the item (pods_edit_<pod>, and pods_edit_others_<pod> for an item another user authored).';
    }

    public function get_required_capability() {
        return 'read';
    }

    public function get_annotations() {
        return $this->pods_annotations( 'write' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'pod'    => array(
                    'type'        => 'string',
                    'description' => 'The Advanced Content Type\'s name.',
                ),
                'id'     => array(
                    'type'        => 'integer',
                    'description' => 'The item\'s id.',
                ),
                'values' => array(
                    'type'        => 'object',
                    'description' => 'Field name => value. Text, numbers, true/false, null, or a list of ids for relationship and file fields.',
                ),
            ),
            'required'   => array( 'pod', 'id', 'values' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_available();
        $pod    = Pods_Api::content_type( self::name_arg( $arguments, 'pod' ) );
        $id     = $this->parse_required_id( $arguments['id'] ?? null, 'id' );
        $item   = Get_Item::item( $pod, $id );
        $values = Pods_Api::values( $arguments, $pod, 'an item\'s id cannot be changed', $id );
        Pods_Api::require_item_access( (string) $pod->get_arg( 'name' ), 'edit', $id );
        $before = Pods_Api::read( $item, $pod, array_map( 'strval', array_keys( $values ) ) );
        if ( Pods_Api::already_stored( $pod, $values, $before ) ) {
            return self::reply( 'updated', false, 'Every field sent already holds that value, so nothing was saved.', $pod, $id, $item, array() );
        }
        $saved = (int) Pods_Api::save(
            static function () use ( $item, $values ) {
                return $item->save( $values );
            },
            'save the item',
            $pod,
            $values
        );
        if ( $saved !== $id ) {
            throw new \RuntimeException( sprintf( 'Pods answered item %1$d for a save of item %2$d%3$s.', $saved, $id, Post_Type_Tool_Hint::may_reach( 'wp_pods_get_item' ) ? '; check both with wp_pods_get_item' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return self::saved( 'updated', $pod, $id, $values, $before );
    }

    public static function saved( string $done, $pod, int $id, array $values, ?array $before = null ): array {
        $readable = null === $before ? Pods_Api::may_read_item( (string) $pod->get_arg( 'name' ), $id ) : null;
        if ( false === $readable ) {
            return self::unread( $done, true, null, $id );
        }
        $item    = Get_Item::item( $pod, $id );
        $stored  = Pods_Api::read( $item, $pod, array_map( 'strval', array_keys( $values ) ) );
        $answer  = null === $before ? array( 'updated' => true, 'notice' => null ) : Pods_Api::after_save( $pod, $before, $stored );
        return self::reply( $done, $answer['updated'], $answer['notice'], $pod, $id, $item, Pods_Api::stored_differently( $values, $stored ), $readable );
    }

    private static function reply( string $done, bool $changed, ?string $notice, $pod, int $id, $item, array $differ, ?bool $readable = null ): array {
        if ( ! ( $readable ?? Pods_Api::may_read_item( (string) $pod->get_arg( 'name' ), $id ) ) ) {
            return self::unread( $done, $changed, $notice, $id );
        }
        $result = array( $done => $changed ) + Get_Item::shown( $item, $pod, $id );
        if ( null !== $notice ) {
            $result['notice'] = $notice;
        }
        $differ = array_intersect_key( $differ, $result['item']['fields'] );
        if ( array() !== $differ ) {
            $result['stored_differently'] = $differ;
        }
        return Pods_Api::masked( $result, $pod, array( 'item.fields', 'stored_differently' ) );
    }

    private static function unread( string $done, bool $changed, ?string $notice, int $id ): array {
        return array(
            $done    => $changed,
            'item'   => array( 'id' => $id ),
            'notice' => trim( $notice . ' Pods\' access check does not let this account read the item, so its values are not shown.' ),
        );
    }
}
