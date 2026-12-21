<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Note extends Base_Tool {

    use Givewp_Rest;
    use Givewp_Notes;

    public function get_name() {
        return 'wp_givewp_delete_note';
    }

    public function get_description() {
        return 'Deletes a GiveWP note for good: GiveWP keeps no trash for notes. Required: `of` ("donation", "donor" or "subscription"), `id`, `note_id`. Returns { deleted, note }, the note as it was. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'edit_give_payments';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array_merge(
                self::note_parent_properties(),
                array(
                    'note_id' => array(
                        'type'        => 'integer',
                        'description' => 'The note id.',
                    ),
                )
            ),
            'required'   => array( 'of', 'id', 'note_id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'of', 'id', 'note_id' ) );
        $of        = $this->note_of( $arguments );
        $parent_id = self::parse_givewp_id( $arguments['id'], 'id' );
        $note_id   = self::parse_givewp_id( $arguments['note_id'], 'note_id' );
        if ( 'donation' === $of ) {
            $record = '/donations/' . $parent_id;
        } elseif ( 'donor' === $of ) {
            $record = '/donors/' . $parent_id;
        } else {
            $record = '/subscriptions/' . $parent_id;
        }
        if ( null === $this->givewp_find( $record, self::read_params( false, self::note_parents()[ $of ]['kind'] ) ) ) {
            throw self::missing_record( $of, $parent_id, 'Nothing was deleted.' );
        }
        $before = $this->givewp_find( $record . '/notes/' . $note_id );
        if ( null === $before ) {
            throw self::missing_note( $of, $parent_id, $note_id, 'Nothing was deleted.' );
        }

        $this->givewp_write( 'DELETE', $record . '/notes/' . $note_id );

        if ( null !== $this->givewp_find( $record . '/notes/' . $note_id ) ) {
            throw new \RuntimeException( sprintf( 'GiveWP answered the delete, but note %1$d can still be read.%2$s', $note_id, self::hint( 'wp_givewp_list_notes', 'Check the notes with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'deleted' => true,
            'note'    => $before,
            'notice'  => 'Deleted for good: GiveWP keeps no trash for notes.',
        );
    }
}
