<?php
namespace Easy_MCP_AI\Tools\Revisions;

use Easy_MCP_AI\Builders\Builder_Registry;
use Easy_MCP_AI\Builders\Elementor_Template_Meta;
use Easy_MCP_AI\Builders\Layout_Adapter;
use Easy_MCP_AI\Builders\Layout_Lock;
use Easy_MCP_AI\Cache\Cache_Purger;
use Easy_MCP_AI\Cache\Purge_Request;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Html_Loss_Guard;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Content_Hash;
use Easy_MCP_AI\Tools\Mailster_Campaigns;
use Easy_MCP_AI\Tools\Posts\Replace_In_Post;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Restore_Revision extends Base_Tool {

    private $purger = null;

    public function get_name() {
        return 'wp_restore_revision';
    }

    public function get_description() {
        return 'Restores a post to a specific revision. The current post state becomes a new revision (so the restore is itself undoable). Required: `revision_id`. Returns { restored, post_id, revision_id, ' . Content_Hash::WRITE_FIELDS . ' }, plus `content_filtered: true` when WordPress filtered HTML out of the restored content because you cannot post unfiltered HTML. Note: WordPress core\'s `wp_restore_post_revision()` returns the parent post ID, not a revision ID. If you need the latest revision ID created as a side effect, call `wp_list_revisions` after this tool. Verifies edit_post capability on the parent post before restoring, and refuses, with nothing written, while another user has the post open in an editor (as WordPress\'s own restore does) or when the page builder that made the post does not let this account edit it. On an Elementor page it also clears Elementor\'s CSS and element cache for that page, which would otherwise keep showing the old version for up to a day, and reports it as `elementor_cache`. On a Breakdance or Oxygen 6 page it also puts back the layout kept in the revision, through the builder\'s own save, and on a Brizy page has Brizy compile the layout Brizy put back on Brizy\'s compile server, so the page shows it, and on a Themify Builder page saves the layout kept in the revision through Themify, and on a Cornerstone page Cornerstone puts back the copy it kept in the revision; each is reported as `layout` (an Oxygen Classic page keeps its layout, which WordPress revisions do not hold); `restored` is false when that layout could not be put back (`layout.note` says why). A post a plugin stores its own settings in (a WPForms form or template, a Meta Box or ACF definition) is refused, with nothing written, for an account without the unfiltered_html capability: WordPress would rewrite any HTML in it on save, which can leave those settings unreadable.';
    }

    public function get_category() {
        return 'revisions';
    }

    public function get_required_capability() {
        return 'edit_posts';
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
                'revision_id' => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the revision to restore.',
                ),
            ),
            'required'   => array( 'revision_id' ),
        );
    }

    public function precheck( array $arguments ): void {
        try {
            $revision_id = $this->parse_required_id( $arguments['revision_id'] ?? null, 'revision_id' );
        } catch ( \InvalidArgumentException $e ) {
            return;
        }
        $revision  = wp_get_post_revision( $revision_id );
        $parent_id = is_object( $revision ) ? (int) $revision->post_parent : 0;
        $post      = $parent_id > 0 && current_user_can( 'edit_post', $parent_id ) ? get_post( $parent_id ) : null;
        $refusal   = is_object( $post ) ? self::stored_settings_refusal( $post, $revision_id ) : null;
        if ( null !== $refusal ) {
            throw $refusal;
        }
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'revision_id' ) );
        $revision_id = $this->parse_required_id( $arguments['revision_id'], 'revision_id' );
        $revision    = wp_get_post_revision( $revision_id );
        if ( ! $revision ) {
            throw new \RuntimeException( 'Revision not found.' );
        }
        $parent_id = (int) $revision->post_parent;
        if ( ! $parent_id || ! current_user_can( 'edit_post', $parent_id ) ) {
            throw new \RuntimeException( 'You do not have permission to restore this revision.' );
        }
        $post = get_post( $parent_id );
        $this->refuse_switched_off_post_update( $post );
        $refusal = is_object( $post ) ? self::stored_settings_refusal( $post, $revision_id ) : null;
        if ( null !== $refusal ) {
            throw $refusal;
        }
        $returning = Builder_Registry::for_post( $revision );
        $returning = null !== $returning && $returning->restores_with_revision() ? $returning : null;
        $adapter   = ( is_object( $post ) ? Builder_Registry::for_post( $post ) : null ) ?? $returning;
        $lock      = null === $adapter ? '' : Layout_Lock::acquire( $parent_id );
        if ( null !== $adapter && '' === $lock ) {
            throw new \RuntimeException( sprintf( 'Another edit of post %d is being saved, so revision %d was not restored and nothing was written. Try again once it is saved.', $parent_id, $revision_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $held = static function () use ( $parent_id, $lock ): bool {
            return Layout_Lock::holds( $parent_id, $lock );
        };
        try {
            if ( '' !== $lock ) {
                wp_cache_delete( $parent_id, 'post_meta' );
            }
            $editing = Layout_Adapter::editing_user( $parent_id );
            if ( null !== $editing ) {
                throw new Detailed_Tool_Error( sprintf( 'Revision %1$d was not restored, and nothing was written: another user has post %2$d open in an editor, and their next save there would replace it. Try again once they close it.', $revision_id, $parent_id ), sprintf( '%1$s has post %2$d open in an editor.', $editing, $parent_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $refusal = is_object( $post ) ? self::builder_access_refusal( $post, $revision ) : null;
            if ( null === $refusal && is_object( $post ) ) {
                $refusal = Builder_Registry::restore_refusal( $post, $revision_id );
            }
            foreach ( array( Elementor_Template_Meta::CONDITIONS, Elementor_Template_Meta::POPUP_SETTINGS ) as $key ) {
                if ( null === $refusal && Elementor_Template_Meta::holds_unreadable( $key, (array) get_post_meta( $revision_id, $key ) ) ) {
                    $refusal = sprintf( 'the revision holds a value Elementor cannot read in `%s`, which can break pages of the site.', $key );
                }
            }
            if ( null !== $refusal ) {
                throw new Detailed_Tool_Error( sprintf( 'Revision %d was not restored, and nothing was written; the reason follows.', $revision_id ), ucfirst( $refusal ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( '' !== $lock && ! $held() ) {
                throw new \RuntimeException( sprintf( 'This restore of post %d ran longer than %d seconds and another edit took over, so revision %d was not restored and nothing was written.', $parent_id, Layout_Lock::TTL, $revision_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $revision = get_post( $revision_id );
            if ( is_object( $revision ) ) {
                Html_Loss_Guard::copied( (string) $revision->post_content, (string) $revision->post_excerpt );
            }
            $result = Mailster_Campaigns::while_held(
                $parent_id,
                static function () use ( $revision_id ) {
                    return wp_restore_post_revision( $revision_id );
                }
            );
            if ( false === $result ) {
                throw new \RuntimeException( 'Restore failed.' );
            }
            $reply = array( 'restored' => true, 'post_id' => $parent_id, 'revision_id' => $revision_id );
            $saved = get_post( $parent_id );
            if ( is_object( $revision ) && is_object( $saved ) && (string) $saved->post_content !== (string) $revision->post_content ) {
                $reply['content_filtered'] = true;
            }
            $layer = $this->clear_elementor_caches( $parent_id );
            if ( null !== $layer ) {
                $reply['elementor_cache'] = $layer;
            }
            $layout = $this->restore_builder_layout( $parent_id, $revision_id, '' === $lock ? null : $held );
            if ( null !== $layout ) {
                $reply['restored'] = $layout['restored'];
                $reply['layout']   = $layout;
            }
            return $reply + Content_Hash::of_post( $parent_id, true );
        } finally {
            if ( '' !== $lock ) {
                Layout_Lock::release( $parent_id, $lock );
            }
        }
    }

    private static function builder_access_refusal( object $post, object $revision ): ?string {
        if ( ! Builder_Registry::any_present() ) {
            return null;
        }
        $restored               = clone $post;
        $restored->post_content = (string) $revision->post_content;
        return Builder_Registry::access_refusal( $post, array( $restored ), $revision );
    }

    private static function stored_settings_refusal( object $post, int $revision_id ): ?Detailed_Tool_Error {
        $owner = Replace_In_Post::STORED_SETTINGS_TYPES[ (string) $post->post_type ][0] ?? '';
        return Replace_In_Post::unfiltered_save_refusal(
            $post,
            'Restoring it',
            'A restore saves the revision through WordPress',
            'WPForms' === $owner ? 'WPForms\' own Revisions panel does the same for this account.' : '',
            sprintf( 'restore revision %d', $revision_id )
        );
    }

    private function clear_elementor_caches( int $post_id ): ?array {
        if ( 'builder' !== get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
            return null;
        }
        $request         = new Purge_Request( Purge_Request::SCOPE_POSTS, array(), array( $post_id ) );
        $request->caches = array( 'elementor' );
        foreach ( $this->purger()->run( $request )['layers'] as $layer ) {
            if ( 'elementor' === ( $layer['id'] ?? '' ) ) {
                return $layer;
            }
        }
        return null;
    }

    private function restore_builder_layout( int $post_id, int $revision_id, ?callable $still_held ): ?array {
        $post = get_post( $post_id );
        return is_object( $post ) ? Builder_Registry::restore_layout( $post, $revision_id, $still_held ) : null;
    }

    public function with_purger( Cache_Purger $purger ): self {
        $this->purger = $purger;
        return $this;
    }

    private function purger(): Cache_Purger {
        if ( null === $this->purger ) {
            $this->purger = new Cache_Purger();
        }
        return $this->purger;
    }
}
