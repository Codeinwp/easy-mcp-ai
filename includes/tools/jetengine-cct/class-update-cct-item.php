<?php

namespace Easy_MCP_AI\Tools\JetEngine_Cct;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\JetEngine_Data\Field_Value;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Cct_Item extends Cct_Item_Tool {

    public function get_name() {
        return 'wp_jetengine_update_cct_item';
    }

    public function get_description() {
        return 'Changes an item of a JetEngine Custom Content Type, saved by JetEngine itself. Required: `type` (the type\'s slug), `id` (the item\'s _ID), and `fields`: field names and new values, e.g. { "price": 25 } (fields not sent keep their values), or `status` (publish or draft), or both. An id the type does not have is refused (JetEngine would create a new item for it), and so is an unknown field name or the item id, author or dates, which JetEngine sets. When the type has a single page, JetEngine also updates its post. Returns { updated, type, item: { id, status, author_id, created, modified, single_post_id?, fields }, changed, stored_differently? }: updated is false and nothing is saved when every value sent is already stored; changed names what the save changed; stored_differently lists any field JetEngine saved as another value. Requires JetEngine\'s Custom Content Types module and the type\'s own access capability (manage_options unless the type names another).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'type'   => self::type_property(),
                'id'     => self::id_property(),
                'fields' => self::fields_property( 'A field not sent keeps its value.' ),
                'status' => self::status_property(),
            ),
            'required'   => array( 'type', 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $factory = self::factory( $arguments );
        $id      = self::id( $arguments );
        $sent    = self::sent_fields( $factory, $arguments );
        $status  = self::sent_status( $arguments );
        if ( array() === $sent && null === $status ) {
            throw Detailed_Runtime_Error::for_validation( 'Send `fields`, `status` or both: the call names nothing to change. Nothing was changed.' );
        }
        $stored = self::require_item( $factory, $id );
        $before = self::shaped( $factory, $stored );
        $was    = (string) ( $stored['cct_status'] ?? '' );
        self::require_strict_allows( $factory, $id, $was, $status ?? $was );

        $slug = (string) $factory->get_arg( 'slug' );
        if ( array() === self::stored_differently( $sent, $before['fields'] ) && ( null === $status || $status === $was ) ) {
            return array(
                'updated' => false,
                'type'    => $slug,
                'item'    => $before,
                'changed' => array(),
                'notice'  => 'Every value sent is already stored, so nothing was saved.',
            );
        }

        $item = $sent + array( '_ID' => $id );
        if ( null !== $status ) {
            $item['cct_status'] = $status;
        }
        $saved = self::save( $factory, $item );
        if ( $saved !== $id ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine saved item %1$d of Custom Content Type "%2$s" instead of updating item %3$d.', $saved, $slug, $id ) );
        }
        $after = self::shaped( $factory, self::require_item( $factory, $id ) );

        $changed = array();
        foreach ( $after['fields'] as $name => $value ) {
            if ( ! Field_Value::same( $before['fields'][ $name ] ?? null, $value ) ) {
                $changed[] = $name;
            }
        }
        if ( ( $before['status'] ?? null ) !== ( $after['status'] ?? null ) ) {
            $changed[] = 'status';
        }
        $result = array(
            'updated' => array() !== $changed,
            'type'    => $slug,
            'item'    => $after,
            'changed' => $changed,
        );
        $differ = self::stored_differently( $sent, $after['fields'] );
        if ( array() !== $differ ) {
            $result['stored_differently'] = $differ;
        }
        if ( array() === $changed ) {
            $result['notice'] = 'JetEngine saved the item, but every value it stored was already stored.';
        }
        return $result;
    }
}
