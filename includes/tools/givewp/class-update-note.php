<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Note extends Base_Tool {

    use Givewp_Rest;
    use Givewp_Notes;

    public function get_name() {
        return 'wp_givewp_update_note';
    }

    public function get_description() {
        return 'Changes a GiveWP note\'s text, or a donor\'s private note into one shown to the donor. Required: `of` ("donation", "donor" or "subscription"), `id`, `note_id`, and `content` or `type`. The note keeps its stored type unless `type` is sent. Refused: a note shown to the donor turned private (GiveWP never stores that change; delete and add it again instead), and type "donor" on a donation or subscription note. Returns { updated, note, changed_fields }, the note read back; updated is false when nothing changed. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'edit_give_payments';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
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
                    'content' => array(
                        'type'        => 'string',
                        'description' => 'The new text, plain text.',
                    ),
                    'type'    => array(
                        'type'        => 'string',
                        'enum'        => array( 'admin', 'donor' ),
                        'description' => 'Leave out to keep the stored type.',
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
        $has_text  = self::sent( $arguments, 'content' );
        $has_type  = self::sent( $arguments, 'type' );
        if ( ! $has_text && ! $has_type ) {
            throw new \InvalidArgumentException( 'Send content or type. Nothing was changed.' );
        }
        $content = $has_text && is_string( $arguments['content'] ) ? $arguments['content'] : '';
        if ( $has_text && '' === trim( $content ) ) {
            throw new \InvalidArgumentException( 'content must be text that is not empty. Nothing was changed.' );
        }

        if ( 'donation' === $of ) {
            $record = '/donations/' . $parent_id;
        } elseif ( 'donor' === $of ) {
            $record = '/donors/' . $parent_id;
        } else {
            $record = '/subscriptions/' . $parent_id;
        }
        if ( null === $this->givewp_find( $record, self::read_params( false, self::note_parents()[ $of ]['kind'] ) ) ) {
            throw self::missing_record( $of, $parent_id, 'Nothing was changed.' );
        }
        $before = $this->givewp_find( $record . '/notes/' . $note_id );
        if ( null === $before ) {
            throw self::missing_note( $of, $parent_id, $note_id, 'Nothing was changed.' );
        }
        $stored = is_string( $before['type'] ?? null ) ? $before['type'] : 'admin';
        $type   = $stored;
        if ( $has_type ) {
            $type = is_string( $arguments['type'] ) ? $arguments['type'] : '';
            $this->refuse_unless_one_of( 'type', $type, array( 'admin', 'donor' ), $type, 'admin or donor' );
        }
        if ( $type !== $stored ) {
            if ( 'donor' === $stored ) {
                throw new \InvalidArgumentException( sprintf( 'Note %1$d is shown to the donor, and GiveWP never makes it private again. Nothing was changed. Delete it and add a private note instead.%2$s', $note_id, self::hint( 'wp_givewp_delete_note', 'Delete with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( 'donor' !== $of ) {
                throw new \InvalidArgumentException( sprintf( 'type "donor" is taken only for a donor\'s notes: GiveWP\'s %s note route keeps notes private. Nothing was changed.', $of ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }

        if ( ( ! $has_text || $content === ( $before['content'] ?? null ) ) && $type === $stored ) {
            return array(
                'updated'        => false,
                'note'           => $before,
                'changed_fields' => array(),
                'note_on_result' => 'Nothing changed: the note already reads so. Nothing was sent to GiveWP.',
            );
        }

        $body = array();
        if ( $has_text ) {
            $body['content'] = $content;
        }
        if ( 'donor' === $of ) {
            $body['type'] = $type;
        }
        $this->givewp_write( 'PATCH', $record . '/notes/' . $note_id, $body );

        $after = $this->givewp_find( $record . '/notes/' . $note_id );
        if ( null === $after ) {
            throw new \RuntimeException( sprintf( 'GiveWP answered the change, but note %d could not be read back.', $note_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $changed = self::changed_fields( $before, $after, array( 'updatedAt' ) );
        $result  = array(
            'updated'        => array() !== $changed,
            'note'           => $after,
            'changed_fields' => $changed,
        );
        if ( array() === $changed ) {
            $result['note_on_result'] = 'GiveWP answered the change, but the note reads as before.';
        } elseif ( $has_text && ( $after['content'] ?? null ) !== $content ) {
            $result['note_on_result'] = 'GiveWP stored the text differently from what was sent (it removes HTML and line breaks): `note.content` is what it holds.';
        }
        return $result;
    }
}
