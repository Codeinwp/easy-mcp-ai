<?php
namespace Easy_MCP_AI\Tools\Media;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Media extends Base_Tool {

    public function get_name() {
        return 'wp_delete_media';
    }

    public function get_description() {
        return 'Permanently deletes a WordPress media attachment by ID. Required: `media_id`. Optional: `force` (boolean, default true). Media items bypass the trash — deletion is immediate and irreversible. Leave `force` at its default: passing `force=false` asks WordPress to trash the item instead, which fails with a 501 error on a default install, because trashing attachments requires the `MEDIA_TRASH` constant to be enabled in wp-config.php (it is off by default). The physical file on disk is also deleted along with all generated image sizes. Posts that reference this attachment via `featured_media` or inline `<img>` tags will show broken images. Returns { deleted: true, status, id }: `status` is "deleted" when the attachment no longer exists and "trash" when it was moved to the Trash (force=false with MEDIA_TRASH on), read from what WordPress did, not from `force`; if a plugin stops the trash or the delete, the call is an error.';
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
                    'description' => 'Whether to permanently delete rather than trash. Default true, and it should be left at true: attachments only support the trash when the MEDIA_TRASH constant is enabled in wp-config.php (off by default), so force=false returns a 501 rest_trash_not_supported error on a default install.',
                    'default'     => true,
                ),
            ),
            'required'   => array( 'media_id' ),
        );
    }

    public function describe( array $arguments ) {
        $id = isset( $arguments['media_id'] ) ? (int) $arguments['media_id'] : 0;
        $media = $id > 0 ? $this->peek( '/wp/v2/media/' . $id, 'id,title,source_url,mime_type' ) : null;
        if ( ! $media ) {
            return '';
        }
        $file = isset( $media['source_url'] ) ? basename( (string) $media['source_url'] ) : '';
        return sprintf(
            /* translators: 1: media title, 2: file name, 3: media id */
            __( "Permanently delete media '%1\$s' (%2\$s, ID %3\$d) and its file.", 'easy-mcp-ai' ),
            self::rest_title( $media ), '' !== $file ? $file : __( 'unknown file', 'easy-mcp-ai' ), $id
        );
    }

    public function precheck( array $arguments ): void {
        self::boolean_arg( $arguments, 'force', true, 'Nothing was deleted.' );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'media_id' ) );

        $media_id = $this->parse_required_id( $arguments['media_id'], 'media_id' );
        $force    = self::boolean_arg( $arguments, 'force', true, 'Nothing was deleted.' );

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
}
