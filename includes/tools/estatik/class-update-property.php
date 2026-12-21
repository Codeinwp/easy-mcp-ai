<?php

namespace Easy_MCP_AI\Tools\Estatik;

use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Property extends Base_Tool {

    use Estatik_Tool;

    const LOCK = 'easy_mcp_ai_estatik_lock';

    const LOCK_TTL = 60;

    const LOCK_WAIT = 10;

    public function get_name() {
        return 'wp_estatik_update_property';
    }

    public function get_description() {
        return 'Writes an Estatik real estate property\'s own fields (price, area, bedrooms, address, features, gallery …) through Estatik\'s own save, so its location terms, search keywords and labels follow. Fields not sent keep their values. Required: `post_id`, `values`: field names and values, e.g. { "price": 250000, "bedrooms": 3, "city": "Springfield", "es_amenity": ["Pool", 12], "is_open_house": true }.' . ( Post_Type_Tool_Hint::may_describe( 'wp_estatik_list_fields' ) ? ' The names, and what each takes, come from wp_estatik_list_fields.' : '' ) . ' Taxonomy fields take existing term IDs or names, media fields a list of attachment IDs (it replaces the list; the first gallery image becomes the featured image), location fields a place name. Removing an attachment that no other property uses deletes it for good in Estatik, so such a write is refused unless `delete_removed_attachments` is true. The title, description and status are the post\'s own: change them, or create or delete a property, with the custom post type tools (rest_base "properties"). Returns { updated, post_id, fields, stored_differently?, deleted_attachments?, notice? }. Requires Estatik active and permission to edit the property.';
    }

    public function get_covers(): string {
        return 'real estate listing price, property fields, Estatik';
    }

    public function get_annotations() {
        return $this->estatik_annotations( 'write' );
    }

    public function get_approval_policy( array $arguments ) {
        return true === ( $arguments['delete_removed_attachments'] ?? false ) ? 'always' : 'inherit';
    }

    public function describe( array $arguments ) {
        $summary = parent::describe( $arguments );
        if ( true !== ( $arguments['delete_removed_attachments'] ?? false ) ) {
            return $summary;
        }
        try {
            Property_Fields::require_available();
            $post_id = $this->parse_required_id( $arguments['post_id'] ?? null, 'post_id' );
            Property_Fields::property( $post_id );
            $deleted = Property_Fields::prepare( $post_id, self::values( $arguments['values'] ?? null ), Property_Fields::fields(), true )['deleted'];
        } catch ( \Exception $e ) {
            return $summary;
        }
        if ( array() === $deleted ) {
            return $summary . ' ' . __( 'Estatik deletes no attachment.', 'easy-mcp-ai' );
        }
        $named = array_map(
            static function ( int $id ): string {
                return sprintf( "%d '%s'", $id, get_the_title( $id ) );
            },
            $deleted
        );
        /* translators: %s: attachment IDs and titles */
        return $summary . ' ' . sprintf( __( 'Estatik permanently deletes attachment %s, file included.', 'easy-mcp-ai' ), implode( ', ', $named ) );
    }

    public function approval_details( array $arguments ): array {
        return Base_Tool::generic_details( $this, $arguments );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'post_id'                    => array(
                    'type'        => 'integer',
                    'description' => 'The property\'s post ID.',
                ),
                'values'                     => array(
                    'type'        => 'object',
                    'description' => 'Field name => value: text, a number, true/false, a list of term IDs or names, a list of attachment IDs, or a list of rows for a repeater.',
                ),
                'delete_removed_attachments' => array(
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Allow a media write that removes attachments Estatik then deletes for good (file included). Default false: such a write is refused, naming them.',
                ),
            ),
            'required'   => array( 'post_id', 'values' ),
        );
    }

    public function execute( array $arguments ) {
        Property_Fields::require_available();
        $post_id  = $this->parse_required_id( $arguments['post_id'] ?? null, 'post_id' );
        Property_Fields::property( $post_id );
        $values   = self::values( $arguments['values'] ?? null );
        $lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, $this->get_name() );
        try {
            return $this->update( $post_id, $values, true === ( $arguments['delete_removed_attachments'] ?? false ) );
        } finally {
            Option_Lock::release( self::LOCK, $lock );
        }
    }

    private function update( int $post_id, array $values, bool $delete_confirmed ): array {
        $fields   = Property_Fields::fields();
        $prepared = Property_Fields::prepare( $post_id, $values, $fields, $delete_confirmed );
        $sent     = array_intersect_key( $prepared['data'], $values );
        $infos    = array_intersect_key( $fields, $sent );
        if ( array() === Property_Fields::differing( $post_id, $sent, $fields ) ) {
            return array(
                'updated' => false,
                'post_id' => $post_id,
                'fields'  => Property_Fields::read( $post_id, $infos, true ),
                'notice'  => 'Every field sent already holds that value, so nothing was saved.',
            );
        }
        $before = Property_Fields::stored_values( $post_id, array_keys( $sent ), $fields );
        Property_Fields::save( $post_id, $prepared['data'], $prepared['location'] );
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return array(
                'updated' => true,
                'post_id' => $post_id,
                'notice'  => 'Estatik saved the values, but this account can no longer edit the property (edit_post), so they were not read back.',
            );
        }
        $gone = array_values(
            array_filter(
                $prepared['deleted'],
                static function ( $attachment_id ) {
                    return null === get_post( $attachment_id );
                }
            )
        );
        $media = Property_Fields::media_note( $post_id, $sent, $fields );
        if ( array() === $gone && Property_Fields::stored_values( $post_id, array_keys( $sent ), $fields ) === $before ) {
            return array(
                'updated' => false,
                'post_id' => $post_id,
                'fields'  => Property_Fields::read( $post_id, $infos, true ),
                'notice'  => trim( 'Estatik stored every field sent as it already was (its own cleaning, or a hook), so nothing changed. ' . $media ),
            );
        }
        $result = array(
            'updated' => true,
            'post_id' => $post_id,
            'fields'  => Property_Fields::read( $post_id, $infos, true ),
        );
        $differ = Property_Fields::differing( $post_id, $sent, $fields );
        $notes  = array();
        if ( array() !== $differ ) {
            $result['stored_differently'] = array_values( $differ );
            $notes[]                      = 'Estatik stored ' . implode( ', ', $differ ) . ' other than sent (its own cleaning, or a hook); `fields` shows what it stored.';
        }
        if ( '' !== $media ) {
            $notes[] = $media;
        }
        if ( array() !== $notes ) {
            $result['notice'] = implode( ' ', $notes );
        }
        if ( array() !== $gone ) {
            $result['deleted_attachments'] = $gone;
        }
        return $result;
    }

    private static function values( $values ): array {
        if ( is_string( $values ) ) {
            $values = json_decode( $values, true );
        }
        if ( ! is_array( $values ) || ( array() !== $values && array_keys( $values ) === range( 0, count( $values ) - 1 ) ) ) {
            throw new \InvalidArgumentException( 'values must be an object of field names and values, e.g. { "price": 250000 }. Nothing was changed.' );
        }
        return $values;
    }
}
