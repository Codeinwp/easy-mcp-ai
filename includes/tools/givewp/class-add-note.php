<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Add_Note extends Base_Tool {

    use Givewp_Rest;
    use Givewp_Notes;

    public function get_name() {
        return 'wp_givewp_add_note';
    }

    public function get_description() {
        return 'Adds a note to a GiveWP donation, donor or subscription. Required: `of` ("donation", "donor" or "subscription"), `id`, `content` (plain text: GiveWP removes HTML and line breaks). Optional: `type` ("admin", the default, a private note; "donor", only for a donor\'s own notes, which GiveWP\'s routes allow only there). Returns { created, note }, the note read back. No email is sent. Requires GiveWP active.';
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
                    'content' => array(
                        'type'        => 'string',
                        'description' => 'The note, plain text.',
                    ),
                    'type'    => array(
                        'type'        => 'string',
                        'enum'        => array( 'admin', 'donor' ),
                        'description' => 'admin (default): a private note. donor: only with of "donor".',
                    ),
                )
            ),
            'required'   => array( 'of', 'id', 'content' ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'of', 'id', 'content' ) );
        $of        = $this->note_of( $arguments );
        $parent_id = self::parse_givewp_id( $arguments['id'], 'id' );
        $content   = is_string( $arguments['content'] ) ? $arguments['content'] : '';
        if ( '' === trim( $content ) ) {
            throw new \InvalidArgumentException( 'content must be text that is not empty. Nothing was added.' );
        }
        $type = isset( $arguments['type'] ) && is_string( $arguments['type'] ) && '' !== $arguments['type'] ? $arguments['type'] : 'admin';
        $this->refuse_unless_one_of( 'type', $type, array( 'admin', 'donor' ), $type, 'admin or donor' );
        if ( 'donor' === $type && 'donor' !== $of ) {
            throw new \InvalidArgumentException( sprintf( 'type "donor" is taken only for a donor\'s notes: GiveWP\'s %s note route adds private (admin) notes only. Nothing was added.', $of ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'donation' === $of ) {
            $record = '/donations/' . $parent_id;
        } elseif ( 'donor' === $of ) {
            $record = '/donors/' . $parent_id;
        } else {
            $record = '/subscriptions/' . $parent_id;
        }
        if ( null === $this->givewp_find( $record, self::read_params( false, self::note_parents()[ $of ]['kind'] ) ) ) {
            throw self::missing_record( $of, $parent_id, 'Nothing was added.' );
        }

        $created = $this->givewp_write(
            'POST',
            $record . '/notes',
            array(
                'content' => $content,
                'type'    => $type,
            )
        );
        $note_id = is_array( $created ) && isset( $created['id'] ) ? (int) $created['id'] : 0;
        $note    = $note_id > 0 ? $this->givewp_find( $record . '/notes/' . $note_id ) : null;
        if ( null === $note ) {
            throw new \RuntimeException( sprintf( 'GiveWP answered the new note, but it could not be read back from %1$s %2$d. Check its notes before adding it again.%3$s', $of, $parent_id, self::hint( 'wp_givewp_list_notes', 'List them with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $result = array(
            'created' => true,
            'note'    => $note,
        );
        if ( ( $note['content'] ?? null ) !== $content ) {
            $result['note_on_content'] = 'GiveWP stored the text differently from what was sent (it removes HTML and line breaks): `note.content` is what it holds.';
        }
        return $result;
    }
}
