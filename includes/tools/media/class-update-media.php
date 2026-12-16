<?php
namespace Easy_MCP_AI\Tools\Media;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Media extends Base_Tool {

    public function get_name() {
        return 'wp_update_media';
    }

    public function get_description() {
        return 'Updates metadata of an existing WordPress media attachment (PATCH semantics — does NOT replace the file). Required: `media_id`. Optional: `title`, `alt_text` (important for accessibility and SEO), `caption`, `description`. Returns { id, title, alt_text, caption, description, source_url }, each as stored. An `alt_text` WordPress did not store (a plugin or the database refused it) is an error that says what else the call sent. To replace the file itself, delete and re-upload. Passing an empty string for a text field (`title`, `alt_text`, `caption`, `description`) preserves the existing value (it is not cleared) — omit the field, or edit in wp-admin, to blank it. A call that changes only `alt_text` writes just that and does not save the attachment itself (its modified date, caption and description stay as they are); send `resave: true` to save the whole attachment too.';
    }

    public function get_category() {
        return 'media';
    }

    public function get_required_capability() {
        return 'upload_files';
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
            'properties' => array(
                'media_id'    => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the media item to update.',
                ),
                'title'       => array(
                    'type'        => 'string',
                    'description' => 'The new title for the media item.',
                ),
                'alt_text'    => array(
                    'type'        => 'string',
                    'description' => 'The new alt text for the media item.',
                ),
                'caption'     => array(
                    'type'        => 'string',
                    'description' => 'The new caption for the media item. HTML WordPress would remove for your account (a script, an iframe, an event handler) is refused, naming it, and nothing is saved.',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'The new description for the media item. HTML WordPress would remove for your account (a script, an iframe, an event handler) is refused, naming it, and nothing is saved.',
                ),
                'resave'      => self::resave_property( 'the alt text' ),
            ),
            'required'   => array( 'media_id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'media_id' ) );

        $media_id = $this->parse_required_id( $arguments['media_id'], 'media_id' );
        $params   = array();

        if ( isset( $arguments['title'] ) && '' !== $arguments['title'] ) {
            $params['title'] = sanitize_text_field( $arguments['title'] );
        }

        if ( isset( $arguments['alt_text'] ) && '' !== $arguments['alt_text'] ) {
            $params['alt_text'] = sanitize_text_field( $arguments['alt_text'] );
        }

        if ( isset( $arguments['caption'] ) && '' !== $arguments['caption'] ) {
            $params['caption'] = self::markup_arg( $arguments, 'caption' );
        }

        if ( isset( $arguments['description'] ) && '' !== $arguments['description'] ) {
            $params['description'] = self::markup_arg( $arguments, 'description' );
        }

        $resave = ! empty( $arguments['resave'] );
        $update = function () use ( $media_id, $params, $resave ) {
            return $this->rest_post_update( 'POST', '/wp/v2/media/' . $media_id, $params, null, $media_id, $resave );
        };
        $data = isset( $params['alt_text'] ) ? Alt_Text_Write::check( $media_id, $params['alt_text'], self::sent_besides_alt_text( $params, $resave ), $update ) : $update();

        return array(
            'id'          => $data['id'],
            'title'       => $data['title']['raw'] ?? $data['title']['rendered'],
            'alt_text'    => $data['alt_text'] ?? '',
            'caption'     => self::stored_text( $data['caption'] ?? '' ),
            'description' => self::stored_text( $data['description'] ?? '' ),
            'source_url'  => $data['source_url'],
        );
    }

    private static function sent_besides_alt_text( array $params, bool $resave ): string {
        $others = array_keys( array_diff_key( $params, array( 'alt_text' => true ) ) );
        if ( $resave ) {
            $others[] = 'resave';
        }
        if ( array() === $others ) {
            return 'Nothing else was sent.';
        }
        return 'Also sent: ' . implode( ', ', $others ) . '; the attachment may have been saved first.';
    }

    private static function stored_text( $value ): string {
        if ( is_array( $value ) ) {
            return isset( $value['raw'] ) ? (string) $value['raw'] : trim( wp_strip_all_tags( (string) ( $value['rendered'] ?? '' ) ) );
        }
        return (string) $value;
    }
}
