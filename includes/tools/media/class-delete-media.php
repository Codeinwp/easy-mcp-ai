<?php
namespace Easy_MCP_AI\Tools\Media;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Delete_Outcome;
use Easy_MCP_AI\Tools\Trash_State;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Media extends Base_Tool {

    public function get_name() {
        return 'wp_delete_media';
    }

    public function get_description() {
        return 'Deletes a WordPress media attachment by ID. Required: `media_id`. Optional: `force` (boolean, default false). With `force` false, WordPress moves the item to the Trash, which it does for attachments only while the `MEDIA_TRASH` constant is on in wp-config.php (off by default); otherwise the call is refused and deletes nothing. `force: true` deletes the item for good: the file on disk and all its generated image sizes are removed, history cannot bring them back, and posts that use it via `featured_media` or inline `<img>` tags show broken images. Send `force: true` only when the user asked to delete the item permanently. Returns { deleted: true, status, id }: `status` is "deleted" when the attachment no longer exists and "trash" when it was moved to the Trash, read from what WordPress did, not from `force`; if a plugin stops the trash or the delete, the call is an error.';
    }

    public function get_category() {
        return 'media';
    }

    public function get_required_capability() {
        return 'delete_posts';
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
            'properties' => array(
                'media_id' => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the media item to delete.',
                ),
                'force'    => array(
                    'type'        => 'boolean',
                    'description' => 'true deletes the item and its files for good; false (default) moves it to the Trash; while MEDIA_TRASH is off (the default) that is refused and nothing is deleted. Send true only when the user asked for a permanent delete.',
                    'default'     => false,
                ),
            ),
            'required'   => array( 'media_id' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            $force = self::boolean_arg( $arguments, 'force', false, '' );
        } catch ( \InvalidArgumentException $e ) {
            return '';
        }
        $id = isset( $arguments['media_id'] ) ? (int) $arguments['media_id'] : 0;
        $media = $id > 0 ? $this->peek( '/wp/v2/media/' . $id, 'id,title,source_url,mime_type' ) : null;
        if ( ! $media ) {
            return '';
        }
        $file  = isset( $media['source_url'] ) ? basename( (string) $media['source_url'] ) : '';
        $title = self::rest_title( $media );
        $file  = '' !== $file ? $file : __( 'unknown file', 'easy-mcp-ai' );
        if ( $force ) {
            /* translators: 1: media title, 2: file name, 3: media id */
            return sprintf( __( "Permanently delete media '%1\$s' (%2\$s, ID %3\$d) and its file.", 'easy-mcp-ai' ), $title, $file, $id );
        }
        /* translators: 1: media title, 2: file name, 3: media id */
        return sprintf( __( "Move media '%1\$s' (%2\$s, ID %3\$d) to the Trash.", 'easy-mcp-ai' ), $title, $file, $id );
    }

    public function precheck( array $arguments ): void {
        $force = self::boolean_arg( $arguments, 'force', false, 'Nothing was deleted.' );
        if ( ! $force && isset( $arguments['media_id'] ) ) {
            self::refuse_without_trash( (int) $arguments['media_id'] );
        }
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'media_id' ) );

        $media_id = $this->parse_required_id( $arguments['media_id'], 'media_id' );
        $force    = self::boolean_arg( $arguments, 'force', false, 'Nothing was deleted.' );
        if ( ! $force ) {
            self::refuse_without_trash( $media_id );
        }

        $data    = $this->rest_request( 'DELETE', '/wp/v2/media/' . $media_id, array( 'force' => $force ) );
        $outcome = Delete_Outcome::of_post( $data, $media_id, 'media item ' . $media_id );

        $result = array(
            'deleted' => true,
            'status'  => $outcome['status'],
            'id'      => $outcome['item']['id'] ?? null,
        );
        $kept = class_exists( Attachment_Delete_Guard::class, false ) ? Attachment_Delete_Guard::kept( $media_id ) : array();
        if ( array() !== $kept ) {
            $result['files_kept'] = $kept;
            $result['notice']     = 'The media item was deleted. ' . count( $kept ) . ' file(s) its stored data named outside this site\'s uploads folder were left in place: ' . implode( ', ', $kept ) . '.';
        }
        return $result;
    }

    public static function refuse_without_trash( int $media_id ): void {
        $post = $media_id > 0 ? get_post( $media_id ) : null;
        if ( ! is_object( $post ) || 'attachment' !== ( $post->post_type ?? '' ) || ! current_user_can( 'delete_post', $media_id ) ) {
            return;
        }
        $trash_on  = (bool) Trash_State::empty_trash_days();
        $trashable = $trash_on && defined( 'MEDIA_TRASH' ) && MEDIA_TRASH;
        if ( $trash_on && apply_filters( 'rest_attachment_trashable', $trashable, $post ) ) {
            return;
        }
        throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error(
            sprintf( 'Media item %d was not deleted: this site cannot move media to the Trash, so the only delete left removes its file and every image size for good. Send force: true only if the user asked.', $media_id ),
            'WordPress moves media to the Trash only while EMPTY_TRASH_DAYS is above 0 and MEDIA_TRASH is on in wp-config.php, or a rest_attachment_trashable filter allows it; with EMPTY_TRASH_DAYS at 0 a trash deletes for good whatever a filter says.'
        );
    }
}
