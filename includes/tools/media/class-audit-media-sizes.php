<?php
namespace Easy_MCP_AI\Tools\Media;

use Easy_MCP_AI\MCP\Reply_Limit;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Audit_Media_Sizes extends Base_Tool {

    use Local_Image;
    use Missing_Subsizes;
    use Meta_Prime;

    const DEFAULT_BATCH = 50;

    const MAX_BATCH = 200;

    const MAX_IDS = 100;

    const TIME_BUDGET = 5.0;

    const REPLY_NEAR = 40000;

    const OFFLOAD_MIN = 5;

    public function get_name() {
        return 'wp_audit_media_sizes';
    }

    public function get_description() {
        return 'Finds images in the media library with a problem on disk or in their metadata, a batch at a time, without changing anything. For each image you can edit it checks: the registered image sizes WordPress would make for it and has not (`missing_sizes`), the size and companion files its metadata records that are not on disk (`missing_files`, by role: size:<name>, original_image, backup:<key>, ...), whether its own file is on disk (`file_missing`), and whether its metadata has no width or height (`no_metadata`). Only images with a problem are returned. Optional: `media_ids` (up to 100 attachment IDs: check only these), or `after_id` and `batch` (1-200, default 50) to walk the whole library by ascending ID. Returns { checked, images: [{ id, title, file, missing_sizes, missing_files, file_missing, no_metadata, editor_cannot_process? }], registered_sizes, skipped_not_editable, remaining, complete, next_after_id?, unchecked?, retry_ids?, notes }; send `next_after_id` back as `after_id` to continue, and `retry_ids` (left unread when the reply filled up) back as `media_ids`. `file` is relative to the uploads folder. When many images have no local file, the site may keep media on a CDN or cloud storage, where that is not a fault; `notes` says so.';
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
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'media_ids' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'integer' ),
                    'minItems'    => 1,
                    'maxItems'    => self::MAX_IDS,
                    'description' => 'Check only these image attachment IDs. Not with after_id.',
                ),
                'after_id'  => array(
                    'type'        => 'integer',
                    'minimum'     => 0,
                    'description' => 'Continue after this attachment ID: the next_after_id of the previous reply. Default 0, the start.',
                ),
                'batch'     => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_BATCH,
                    'default'     => self::DEFAULT_BATCH,
                    'description' => 'How many images to read in this call.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        $ids = $this->read_ids( $arguments );
        $this->load_image_functions();
        $registered = array_map( 'strval', array_keys( $this->registered_subsizes() ) );

        if ( null !== $ids ) {
            $walk = $this->check_listed( $ids );
        } else {
            $after = $this->read_number( $arguments, 'after_id', 0, 0, PHP_INT_MAX );
            $batch = $this->read_number( $arguments, 'batch', self::DEFAULT_BATCH, 1, self::MAX_BATCH );
            $walk  = $this->check_from( $after, $batch );
        }

        $reply = array(
            'checked'              => $walk['checked'],
            'images'               => $walk['images'],
            'registered_sizes'     => $registered,
            'skipped_not_editable' => $walk['skipped'],
        );
        if ( null === $ids ) {
            $remaining = $this->images_after( $walk['last'] );
            if ( null === $remaining ) {
                throw new \RuntimeException( 'The media library could not be counted, so this walk cannot say where it ends. Nothing is wrong with the images; call again.' );
            }
            $reply['remaining'] = $remaining;
            $reply['complete']  = 0 === $remaining;
            if ( ! $reply['complete'] ) {
                $reply['next_after_id'] = $walk['last'];
            }
        } else {
            $reply['unchecked'] = $walk['unchecked'];
            if ( isset( $walk['retry_ids'] ) ) {
                $reply['retry_ids'] = $walk['retry_ids'];
            }
        }
        $reply['notes'] = $this->notes( $walk );
        return $reply;
    }

    private function read_ids( array $arguments ): ?array {
        if ( ! isset( $arguments['media_ids'] ) ) {
            return null;
        }
        if ( isset( $arguments['after_id'] ) ) {
            throw new \InvalidArgumentException( 'Send media_ids or after_id, not both. Nothing was read.' );
        }
        $value = $arguments['media_ids'];
        if ( ! is_array( $value ) || array() === $value || count( $value ) > self::MAX_IDS ) {
            throw new \InvalidArgumentException( sprintf( 'media_ids must be a list of 1 to %d attachment IDs.', self::MAX_IDS ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ids = array();
        foreach ( array_values( $value ) as $i => $id ) {
            $ids[] = $this->parse_required_id( $id, 'media_ids[' . $i . ']' );
        }
        return array_values( array_unique( $ids ) );
    }

    private function read_number( array $arguments, string $name, int $default, int $min, int $max ): int {
        if ( ! isset( $arguments[ $name ] ) ) {
            return $default;
        }
        $value = $arguments[ $name ];
        if ( is_string( $value ) && '' !== $value && ctype_digit( $value ) ) {
            $value = (int) $value;
        }
        if ( ! is_int( $value ) || $value < $min || $value > $max ) {
            throw new \InvalidArgumentException( sprintf( '%1$s must be a whole number from %2$d to %3$d.', $name, $min, $max ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    private function check_from( int $after, int $batch ): array {
        $walk    = self::empty_walk( $after );
        $started = microtime( true );
        $ids     = $this->image_ids( $after, $batch );
        if ( null === $ids ) {
            throw new \RuntimeException( 'The media library could not be read. Nothing was checked; call again.' );
        }
        $this->prime( $ids );
        foreach ( $ids as $id ) {
            if ( $walk['checked'] + $walk['skipped'] > 0 && microtime( true ) - $started > self::TIME_BUDGET ) {
                break;
            }
            $before = $walk;
            $this->check_one( $id, $walk );
            if ( $before['checked'] + $before['skipped'] > 0 && $walk['bytes'] > $this->reply_budget() ) {
                $walk = $before;
                break;
            }
            $walk['last'] = $id;
        }
        unset( $walk['bytes'] );
        return $walk;
    }

    private function check_listed( array $ids ): array {
        $this->prime( $ids );
        $walk = self::empty_walk( 0 );
        $budget = $this->reply_budget() - strlen( implode( ',', $ids ) );
        foreach ( $ids as $i => $id ) {
            $post   = \get_post( $id );
            $reason = null;
            if ( ! $post || 'attachment' !== $post->post_type || ! \current_user_can( 'edit_post', $id ) ) {
                $reason = 'not found, or not an attachment you can edit';
            } elseif ( ! $this->is_image( $id ) && 0 !== stripos( $this->mime_of( $id ), 'image/' ) ) {
                $reason = 'not an image';
            }
            $before = $walk;
            if ( null !== $reason ) {
                $walk['unchecked'][] = array(
                    'id'     => $id,
                    'reason' => $reason,
                );
                $walk['bytes']      += strlen( (string) \wp_json_encode( end( $walk['unchecked'] ) ) );
            } else {
                $this->check_one( $id, $walk );
            }
            if ( $i > 0 && $walk['bytes'] > $budget ) {
                $walk              = $before;
                $walk['retry_ids'] = array_slice( $ids, $i );
                break;
            }
        }
        unset( $walk['bytes'] );
        return $walk;
    }

    private static function empty_walk( int $after ): array {
        return array(
            'checked'      => 0,
            'images'       => array(),
            'skipped'      => 0,
            'last'         => $after,
            'file_missing' => 0,
            'unchecked'    => array(),
            'bytes'        => 0,
        );
    }

    private function check_one( int $id, array &$walk ): void {
        if ( ! \current_user_can( 'edit_post', $id ) ) {
            ++$walk['skipped'];
            return;
        }
        ++$walk['checked'];
        $problem = $this->problem( $id );
        if ( null === $problem ) {
            return;
        }
        if ( $problem['file_missing'] ) {
            ++$walk['file_missing'];
        }
        $walk['images'][] = $problem;
        $walk['bytes']   += strlen( (string) \wp_json_encode( $problem ) );
    }

    protected function reply_budget(): int {
        return intdiv( Reply_Limit::budget( self::REPLY_NEAR ) * 3, 4 );
    }

    private function problem( int $id ): ?array {
        $stored   = (string) $this->stored_meta( $id, '_wp_attached_file' );
        $meta     = $this->attachment_metadata( $id );
        $meta     = is_array( $meta ) ? $meta : array();
        $basedir  = rtrim( $this->uploads_basedir(), '/' );
        $original = $this->original_image_path( $id );
        $current  = $this->current_image_path( $id, $original );

        $attached     = $this->attached_file( $id );
        $file_missing = ! is_string( $attached ) || '' === $attached || ! $this->file_exists( $attached );
        $source_gone  = ! is_string( $current ) || '' === $current || ! $this->file_exists( $current );
        $no_metadata  = empty( $meta['width'] ) || empty( $meta['height'] );

        $missing_files = array();
        $missing_sizes = array();
        foreach ( Attachment_Files::of( $stored, $meta, $this->stored_meta( $id, '_wp_attachment_backup_sizes' ), $basedir ) as $file ) {
            if ( 'file' !== $file['role'] && ! $this->file_exists( $basedir . '/' . $file['path'] ) ) {
                $missing_files[] = $file['role'];
            }
        }
        if ( ! $no_metadata && ! $file_missing && ! $source_gone ) {
            $source        = array(
                'path'     => $current,
                'original' => is_string( $original ) && '' !== $original ? $original : $current,
                'mime'     => $this->mime_of( $id ),
                'meta'     => $meta,
            );
            $missing = $this->reading_current_image(
                $id,
                $source,
                function () use ( $id, $source ) {
                    return $this->missing_subsizes( $id, $source );
                }
            );
            $missing_sizes = array_map( 'strval', array_keys( $missing ) );
        }
        if ( array() === $missing_sizes && array() === $missing_files && ! $file_missing && ! $no_metadata ) {
            return null;
        }

        $problem = array(
            'id'            => $id,
            'title'         => (string) \get_the_title( $id ),
            'file'          => Attachment_Files::relative( $stored, $basedir ) ?? basename( str_replace( '\\', '/', $stored ) ),
            'missing_sizes' => $missing_sizes,
            'missing_files' => $missing_files,
            'file_missing'  => $file_missing,
            'no_metadata'   => $no_metadata,
        );
        if ( ( array() !== $missing_sizes || array() !== $missing_files ) && ! $this->editor_supports( $this->mime_of( $id ) ) ) {
            $problem['editor_cannot_process'] = true;
        }
        return $problem;
    }

    private function notes( array $walk ): array {
        $notes = array();
        if ( $walk['file_missing'] >= self::OFFLOAD_MIN && $walk['file_missing'] * 2 > $walk['checked'] ) {
            $notes[] = sprintf( '%d of the %d images checked have no file on this server. If this site keeps its media on a CDN or cloud storage, that is expected and not a fault.', $walk['file_missing'], $walk['checked'] );
        }
        if ( array() === $walk['images'] ) {
            return $notes;
        }
        if ( Post_Type_Tool_Hint::may_reach( 'wp_regenerate_media_sizes' ) ) {
            $notes[] = 'Make missing_sizes with wp_regenerate_media_sizes (one media_id per call). A missing_files entry size:<name> is made again by the same tool with mode "all" and sizes [<name>], while that size is still registered; no other role (original_image, backup:<key>, thumb, source_image, animated_video...) can be made again. An image with no_metadata whose metadata is empty is rebuilt whole by the same tool; one whose metadata only lacks its dimensions is refused by it. An image marked editor_cannot_process cannot be resized on this server.';
        } else {
            $notes[] = 'Missing sizes, and the missing files of a size still registered, are made again by regenerating the image\'s sizes, which this connection cannot do. No other missing file can be made again.';
        }
        $notes[] = 'An image whose own file is missing cannot be repaired: it has to be uploaded again.';
        return $notes;
    }

    protected function image_ids( int $after, int $limit ): ?array {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- an ID-ordered walk WP_Query cannot express; nothing to cache between calls.
        $ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status <> 'trash' AND post_mime_type LIKE %s AND ID > %d ORDER BY ID ASC LIMIT %d", 'image/%', $after, $limit ) );
        return is_array( $ids ) && '' === $wpdb->last_error ? array_map( 'intval', $ids ) : null;
    }

    protected function images_after( int $after ): ?int {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- counts the rest of image_ids()'s walk.
        $count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status <> 'trash' AND post_mime_type LIKE %s AND ID > %d", 'image/%', $after ) );
        return null === $count || '' !== $wpdb->last_error ? null : (int) $count;
    }

    protected function stored_meta( int $id, string $key ) {
        return \get_post_meta( $id, $key, true );
    }

    protected function prime( array $ids ): void {
        foreach ( array_chunk( $ids, 100 ) as $chunk ) {
            $this->prime_meta( $chunk, 'The metadata of the media library could not be read. Nothing was checked; call again.' );
        }
    }

    private function mime_of( int $id ): string {
        $post = \get_post( $id );
        return $post ? (string) $post->post_mime_type : '';
    }
}
