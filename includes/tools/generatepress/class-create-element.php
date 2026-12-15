<?php
namespace Easy_MCP_AI\Tools\GeneratePress;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Element extends Element_Write_Tool {

    public function get_name() {
        return 'wp_gp_create_element';
    }

    public function get_description() {
        return 'Creates one GP Premium Element (Appearance › Elements) as its screen does: core creates the post, and GP Premium\'s own save handler saves its type, hook and conditions. Required: title and type (hook: content printed on a hook; block: block content; header: a page hero; layout: sidebar and layout settings). A hook element takes content, hook (or "custom" with custom_hook), priority and the switches; a block element its block markup as content, hook, custom_hook and priority; header and layout elements take only the shared fields here, and their own settings are set on GP Premium\'s screen. display_conditions says where it shows (none: nowhere). Hooks and rules must be ones GP Premium offers on this site. The element is saved as a draft and then published if status is publish (default draft); while Draft mode saves new content as drafts it stays a draft (force_draft: true). PHP execution is never turned on. Returns { element_id, created, element }. Requires GeneratePress with GP Premium\'s Elements module, and the capability GP Premium\'s Elements screen asks (manage_options by default).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        $properties                     = self::element_properties();
        $properties['status']['default'] = 'draft';
        return array(
            'type'       => 'object',
            'properties' => array_merge(
                array(
                    'type' => array(
                        'type'        => 'string',
                        'enum'        => GP_Elements::TYPES,
                        'description' => 'The element type; it cannot be changed later.',
                    ),
                ),
                $properties
            ),
            'required'   => array( 'title', 'type' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->checked( $arguments );
    }

    public function execute( array $arguments ) {
        list( $type, $plan ) = $this->checked( $arguments );
        GP_Elements::require_save();
        $created = $this->rest_request( 'POST', self::route(), array_merge( $plan['core'], array( 'status' => 'draft' ) ) );
        $id      = is_array( $created ) && isset( $created['id'] ) ? (int) $created['id'] : 0;
        if ( $id <= 0 ) {
            throw new \RuntimeException( 'WordPress did not return the new Element\'s ID, so GP Premium\'s settings were not saved.' );
        }
        $post = \get_post( $id );
        if ( ! is_object( $post ) || GP_Elements::POST_TYPE !== ( $post->post_type ?? '' ) || 'draft' !== ( $post->post_status ?? '' ) ) {
            throw new \RuntimeException( sprintf( 'WordPress answered the create with post %d, which is not a draft GP Premium Element, so GP Premium\'s settings were not saved on it.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $plan['core'] = array();
        try {
            $element = $this->apply( self::route( $id ), $id, $type, $plan );
        } catch ( \Exception $e ) {
            throw self::stopped_after( sprintf( 'Element %d was created as a draft, but: ', $id ), $e );
        }
        $reply = array(
            'element_id' => $id,
            'created'    => true,
            'element'    => $element,
        );
        if ( $plan['drafted'] ) {
            $reply['force_draft'] = true;
        }
        return $reply;
    }

    private function checked( array $arguments ): array {
        self::require_elements();
        $this->validate_required( $arguments, array( 'title', 'type' ) );
        $type = self::text( $arguments, 'type' );
        if ( ! in_array( $type, GP_Elements::TYPES, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'type must be one of %s, not "%s". Nothing was changed.', implode( ', ', GP_Elements::TYPES ), $type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( '' === trim( self::text( $arguments, 'title' ) ) ) {
            throw new \InvalidArgumentException( 'title must not be empty. Nothing was changed.' );
        }
        $object = \get_post_type_object( GP_Elements::POST_TYPE );
        if ( ! \current_user_can( is_object( $object ) && isset( $object->cap->create_posts ) ? (string) $object->cap->create_posts : 'edit_posts' ) ) {
            throw new \RuntimeException( 'This account may not create Elements. Nothing was changed.' );
        }
        return array( $type, $this->plan( $arguments, $type, null ) );
    }
}
