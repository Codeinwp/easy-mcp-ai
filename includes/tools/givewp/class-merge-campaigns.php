<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Merge_Campaigns extends Base_Tool {

    use Givewp_Rest;

    public function get_name() {
        return 'wp_givewp_merge_campaigns';
    }

    public function get_description() {
        return 'Merges GiveWP campaigns into one: their donations, revenue and forms move to the campaign `id`, and the merged campaigns are permanently deleted (their pages stay). Required: `id` (the campaign that remains), `campaign_ids` (the campaigns to merge into it; `id` itself is left out if listed). Every campaign must exist, or nothing is merged. Returns { merged: true, campaign (the one that remains, read back), deleted_campaign_ids }. Cannot be undone. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'edit_give_forms';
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
                'id'           => array(
                    'type'        => 'integer',
                    'description' => 'The campaign that remains and receives the others\' donations and forms.',
                ),
                'campaign_ids' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'integer' ),
                    'description' => 'The campaigns to merge into `id` and delete.',
                ),
            ),
            'required'   => array( 'id', 'campaign_ids' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            list( $id, $sources ) = self::plan( $arguments );
        } catch ( \Throwable $e ) {
            return '';
        }
        return sprintf(
            /* translators: 1: comma-separated campaign ids, 2: destination campaign id */
            __( 'Merge GiveWP campaigns %1$s into campaign #%2$d, then permanently delete campaigns %1$s.', 'easy-mcp-ai' ),
            implode( ', ', $sources ),
            $id
        );
    }

    private static function plan( array $arguments ): array {
        $id      = self::parse_givewp_id( $arguments['id'] ?? null, 'id' );
        $sources = array_values(
            array_diff( self::parse_givewp_ids( $arguments['campaign_ids'] ?? null, 'campaign_ids' ), array( $id ) )
        );
        if ( array() === $sources ) {
            throw new \InvalidArgumentException( sprintf( 'campaign_ids lists no campaign other than %d, so there is nothing to merge. Nothing was changed.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array( $id, $sources );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'id', 'campaign_ids' ) );
        list( $id, $sources ) = self::plan( $arguments );

        $missing = array();
        foreach ( array_merge( array( $id ), $sources ) as $campaign_id ) {
            if ( null === $this->givewp_find( '/campaigns/' . $campaign_id ) ) {
                $missing[] = $campaign_id;
            }
        }
        if ( array() !== $missing ) {
            throw new \InvalidArgumentException( sprintf( 'No GiveWP campaign with id %s. Nothing was merged.%s', implode( ', ', $missing ), self::hint( 'wp_givewp_list_campaigns', 'List campaigns with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $this->givewp_write( 'POST', '/campaigns/' . $id . '/merge', array( 'campaignsToMergeIds' => $sources ) );

        $campaign = $this->givewp_find( '/campaigns/' . $id );
        if ( null === $campaign ) {
            throw new \RuntimeException( sprintf( 'GiveWP answered the merge, but campaign %d can no longer be read. Check GiveWP › Campaigns.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $deleted   = array();
        $remaining = array();
        foreach ( $sources as $campaign_id ) {
            if ( null === $this->givewp_find( '/campaigns/' . $campaign_id ) ) {
                $deleted[] = $campaign_id;
            } else {
                $remaining[] = $campaign_id;
            }
        }
        $result = array(
            'merged'               => array() === $remaining,
            'campaign'             => $campaign,
            'deleted_campaign_ids' => $deleted,
        );
        if ( array() !== $remaining ) {
            $result['still_present_campaign_ids'] = $remaining;
            $result['note']                       = sprintf( 'GiveWP answered the merge, but campaigns %s still exist. Check GiveWP › Campaigns.', implode( ', ', $remaining ) );
        }
        return $result;
    }
}
