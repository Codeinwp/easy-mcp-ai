<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Campaign extends Base_Tool {

    use Givewp_Rest;

    const GOAL_TYPES = array( 'amount', 'donations', 'donors', 'amountFromSubscriptions', 'subscriptions', 'donorsFromSubscriptions' );

    public function get_name() {
        return 'wp_givewp_create_campaign';
    }

    public function get_description() {
        return 'Creates a GiveWP campaign. GiveWP creates it active, with its own donation form. Required: `title` (3-128 characters), `goal` (a whole number: an amount in the site currency, or a count of donations, donors or subscriptions). Optional: `goal_type` (default "amount"), `short_description` (up to 120 characters), `image` (URL), `start_date` and `end_date` (ISO 8601 date-time). Returns { created: true, campaign }, read back from GiveWP, with `defaultFormId`. Requires GiveWP active.';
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
                'title'             => array(
                    'type'        => 'string',
                    'description' => 'Campaign title, 3-128 characters.',
                ),
                'goal'              => array(
                    'type'        => 'integer',
                    'description' => 'The goal: an amount in the site currency for goal_type "amount", otherwise a count.',
                ),
                'goal_type'         => array(
                    'type'        => 'string',
                    'enum'        => self::GOAL_TYPES,
                    'description' => 'What the goal counts. Default "amount".',
                ),
                'short_description' => array(
                    'type'        => 'string',
                    'description' => 'Up to 120 characters.',
                ),
                'image'             => array(
                    'type'        => 'string',
                    'description' => 'Image URL.',
                ),
                'start_date'        => array(
                    'type'        => 'string',
                    'description' => 'ISO 8601 date-time, e.g. 2027-01-31T09:00:00. Default: now.',
                ),
                'end_date'          => array(
                    'type'        => 'string',
                    'description' => 'ISO 8601 date-time. Default: none.',
                ),
            ),
            'required'   => array( 'title', 'goal' ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'title', 'goal' ) );
        $goal_type = self::sent( $arguments, 'goal_type' ) ? $arguments['goal_type'] : 'amount';
        $this->refuse_unless_one_of( 'goal_type', $goal_type, self::GOAL_TYPES, $goal_type, implode( ', ', self::GOAL_TYPES ) );
        $goal = self::whole_number( $arguments['goal'] );
        if ( $goal < 1 ) {
            throw new \InvalidArgumentException( 'goal must be a whole number above 0. Nothing was created.' );
        }
        self::refuse_non_text( $arguments, array( 'start_date', 'end_date' ), 'Nothing was created.' );
        $body = array(
            'title'    => is_string( $arguments['title'] ) ? trim( $arguments['title'] ) : $arguments['title'],
            'goal'     => $goal,
            'goalType' => $goal_type,
        );
        $map = array(
            'short_description' => 'shortDescription',
            'image'             => 'image',
            'start_date'        => 'startDateTime',
            'end_date'          => 'endDateTime',
        );
        foreach ( $map as $argument => $field ) {
            if ( self::sent( $arguments, $argument ) && '' !== $arguments[ $argument ] ) {
                $body[ $field ] = 'image' === $argument || 'short_description' === $argument ? $arguments[ $argument ] : self::site_time( $arguments[ $argument ] );
            }
        }
        $created = $this->givewp_write( 'POST', '/campaigns', $body );
        $id      = is_array( $created ) && isset( $created['id'] ) && is_numeric( $created['id'] ) ? (int) $created['id'] : 0;
        $campaign = $id > 0 ? $this->givewp_find( '/campaigns/' . $id ) : null;
        if ( null === $campaign ) {
            throw new \RuntimeException( 'GiveWP answered the create without a campaign that can be read back. Check GiveWP › Campaigns before trying again, so as not to create it twice.' );
        }
        return array(
            'created'  => true,
            'campaign' => $campaign,
        );
    }

    private static function site_time( string $value ): string {
        if ( 1 !== preg_match( '/(?:Z|[+-]\d+:?\d+)$/', $value ) || false === rest_parse_date( $value, true ) ) {
            return $value;
        }
        $time = strtotime( $value );
        return false === $time ? $value : ( new \DateTime( '@' . $time ) )->setTimezone( wp_timezone() )->format( 'Y-m-d\TH:i:s' );
    }
}
