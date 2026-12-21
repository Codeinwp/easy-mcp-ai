<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Campaign extends Base_Tool {

    use Givewp_Rest;

    const FIELDS = array(
        'title'             => 'title',
        'status'            => 'status',
        'short_description' => 'shortDescription',
        'long_description'  => 'longDescription',
        'goal'              => 'goal',
        'goal_type'         => 'goalType',
        'primary_color'     => 'primaryColor',
        'secondary_color'   => 'secondaryColor',
        'image'             => 'image',
        'logo'              => 'logo',
    );

    public function get_name() {
        return 'wp_givewp_update_campaign';
    }

    public function get_description() {
        return 'Updates a GiveWP campaign. Only the fields you send change. Required: `id`. Optional: `title` (3-128 characters), `status` ("active" or "archived": archiving sets the campaign\'s published forms and its page to draft, and making it active again publishes only its default form), `short_description` (up to 120 characters), `long_description`, `goal`, `goal_type`, `primary_color`, `secondary_color`, `image`, `logo`. GiveWP takes a campaign\'s dates only when it is created. Returns { updated, changed_fields, campaign, posts_changed: [{ id, kind: "form"|"page", from, to }] }, read back from GiveWP; `updated: false` means the campaign already had those values. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'edit_give_forms';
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
                'id'                => array(
                    'type'        => 'integer',
                    'description' => 'The campaign id.',
                ),
                'title'             => array( 'type' => 'string' ),
                'status'            => array(
                    'type'        => 'string',
                    'enum'        => array( 'active', 'archived' ),
                    'description' => 'archived sets the campaign\'s published forms and page to draft.',
                ),
                'short_description' => array( 'type' => 'string' ),
                'long_description'  => array( 'type' => 'string' ),
                'goal'              => array( 'type' => 'integer' ),
                'goal_type'         => array(
                    'type' => 'string',
                    'enum' => Create_Campaign::GOAL_TYPES,
                ),
                'primary_color'     => array(
                    'type'        => 'string',
                    'description' => 'Hex color, e.g. #0b72d9.',
                ),
                'secondary_color'   => array(
                    'type'        => 'string',
                    'description' => 'Hex color.',
                ),
                'image'             => array(
                    'type'        => 'string',
                    'description' => 'Image URL.',
                ),
                'logo'              => array(
                    'type'        => 'string',
                    'description' => 'Logo URL.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            $id       = self::parse_givewp_id( $arguments['id'] ?? null, 'id' );
            $campaign = $this->givewp_find( '/campaigns/' . $id );
        } catch ( \Throwable $e ) {
            return '';
        }
        if ( null === $campaign ) {
            return '';
        }
        $sent = array_intersect_key( $arguments, self::FIELDS );
        $text = sprintf(
            /* translators: 1: campaign id, 2: campaign title, 3: JSON of the fields being set */
            __( 'Update GiveWP campaign #%1$d (%2$s): set %3$s', 'easy-mcp-ai' ),
            $id,
            is_string( $campaign['title'] ?? null ) ? $campaign['title'] : '',
            wp_json_encode( $sent )
        );
        if ( 'archived' === ( $arguments['status'] ?? null ) && 'archived' !== ( $campaign['status'] ?? null ) ) {
            $text .= ' ' . __( 'Archiving sets the campaign\'s published donation forms and its page to draft.', 'easy-mcp-ai' );
        }
        return $text;
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'id' ) );
        $id   = self::parse_givewp_id( $arguments['id'], 'id' );
        $body = array();
        foreach ( self::FIELDS as $argument => $field ) {
            if ( self::sent( $arguments, $argument ) ) {
                $body[ $field ] = $arguments[ $argument ];
            }
        }
        if ( array() === $body ) {
            throw new \InvalidArgumentException( 'Nothing to update: send at least one field besides id. Nothing was changed.' );
        }
        if ( isset( $body['goal'] ) ) {
            $body['goal'] = self::whole_number( $body['goal'] );
            if ( $body['goal'] < 1 ) {
                throw new \InvalidArgumentException( 'goal must be a whole number above 0. Nothing was changed.' );
            }
        }
        if ( isset( $body['status'] ) ) {
            $this->refuse_unless_one_of( 'status', $body['status'], array( 'active', 'archived' ), $body['status'], 'active or archived' );
        }
        if ( isset( $body['goalType'] ) ) {
            $this->refuse_unless_one_of( 'goal_type', $body['goalType'], Create_Campaign::GOAL_TYPES, $body['goalType'], implode( ', ', Create_Campaign::GOAL_TYPES ) );
        }

        $before = $this->givewp_find( '/campaigns/' . $id );
        if ( null === $before ) {
            throw new \InvalidArgumentException( sprintf( 'No GiveWP campaign with id %d. Nothing was changed.%s', $id, self::hint( 'wp_givewp_list_campaigns', 'List campaigns with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $posts_before = $this->campaign_posts( $id, $before );

        $this->givewp_write( 'PATCH', '/campaigns/' . $id, $body );

        $after = $this->givewp_find( '/campaigns/' . $id );
        if ( null === $after ) {
            throw new \RuntimeException( sprintf( 'GiveWP campaign %d could not be read back after the update. Check it under GiveWP › Campaigns.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $changed = self::changed_fields( $before, $after );
        $posts   = array();
        foreach ( $this->campaign_posts( $id, $after ) + $posts_before as $post_id => $row ) {
            $from = $posts_before[ $post_id ]['status'] ?? null;
            if ( 'page' === $row['kind'] ) {
                wp_cache_delete( $post_id, 'posts' );
            }
            $to = get_post_status( $post_id );
            if ( null !== $from && $from !== $to ) {
                $posts[] = array(
                    'id'   => $post_id,
                    'kind' => $row['kind'],
                    'from' => $from,
                    'to'   => false === $to ? 'deleted' : $to,
                );
            }
        }
        $result = array(
            'updated'        => ! empty( $changed ) || ! empty( $posts ),
            'changed_fields' => $changed,
            'campaign'       => $after,
            'posts_changed'  => $posts,
        );
        $not_applied = array_values(
            array_filter(
                array_keys( $body ),
                static function ( string $field ) use ( $changed, $before, $body ): bool {
                    return ! in_array( $field, $changed, true ) && wp_json_encode( $before[ $field ] ?? null ) !== wp_json_encode( $body[ $field ] );
                }
            )
        );
        if ( empty( $result['updated'] ) ) {
            $result['note'] = 'Nothing changed: the campaign already had these values.';
        } elseif ( array() !== $not_applied ) {
            $result['note'] = 'GiveWP did not store: ' . implode( ', ', $not_applied ) . '. Compare `campaign` with what was sent.';
        }
        return $result;
    }

    private function campaign_posts( int $id, array $campaign ): array {
        $posts = array();
        foreach ( Givewp_Campaign_Forms::form_ids( $id ) as $form_id ) {
            $posts[ $form_id ] = array(
                'kind'   => 'form',
                'status' => get_post_status( $form_id ),
            );
        }
        if ( isset( $campaign['pageId'] ) && is_numeric( $campaign['pageId'] ) && (int) $campaign['pageId'] > 0 ) {
            $posts[ (int) $campaign['pageId'] ] = array(
                'kind'   => 'page',
                'status' => get_post_status( (int) $campaign['pageId'] ),
            );
        }
        return $posts;
    }
}
