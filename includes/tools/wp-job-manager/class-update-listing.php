<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Listing extends Listing_Write_Tool {

    public function get_name() {
        return 'wp_jobmanager_update_listing';
    }

    public function get_description() {
        return 'Changes a WP Job Manager job listing. Required: `id`. Send only what changes: `title`, `description`, `status`, `types`, `categories`, `logo_id`, or `fields`, e.g. { "filled": true }, { "featured": true } or { "job_expires": "2027-03-31" }. status publish puts a draft or an expired listing live; without a later `job_expires` of its own it gets the site\'s Listing Duration from today, as in wp-admin. A `job_expires` that has passed takes a live listing, or one sent with status publish, off the board at once (status expired; a call that sent publish gets a notice saying so). Every value is checked first and one refused value changes nothing: a field this site does not show, a date that is not a real YYYY-MM-DD, an application contact that is neither an email nor a web address or is not the kind the site accepts, an unknown type or category. After a new location, WP Job Manager asks Google\'s geocoder about it; a change to a listing promoted on wpjobmanager.com is reported there. Returns { updated, changed, unchanged, listing, stored_differently?, notice? }: changed and unchanged name what was sent, changed also what WP Job Manager changed with it. Requires WP Job Manager active and permission to edit the listing; `featured` and `job_expires` need its manage_job_listings capability.';
    }

    public function get_covers(): string {
        return 'mark a job filled, feature a job, extend or relist an expired job, WP Job Manager';
    }

    public function get_annotations() {
        return $this->job_annotations( false, true, true );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id' => array(
                    'type'        => 'integer',
                    'description' => 'The listing\'s ID.',
                ),
            ) + self::listing_properties( array( 'draft', 'pending', 'publish', 'expired' ), 'publish puts it on the job board, expired takes it off, draft and pending hide it.' ),
            'required'   => array( 'id' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->checked( $arguments );
    }

    private function checked( array $arguments ): array {
        Job_Listings::require_available();
        $post   = Job_Listings::listing( $this->parse_required_id( $arguments['id'] ?? null, 'id' ) );
        $wanted = $this->wanted( $arguments, (int) $post->ID, (string) $post->post_status );
        if ( array() === $wanted ) {
            throw new \InvalidArgumentException( 'Send at least one value to change, e.g. fields { "filled": true }. Nothing was changed.' );
        }
        if ( isset( $wanted['description'] ) ) {
            $this->refuse_builder_owned_write( (int) $post->ID, true );
        }
        return array( $post, $wanted );
    }

    public function execute( array $arguments ) {
        list( $post, $wanted ) = $this->checked( $arguments );

        $id      = (int) $post->ID;
        $before  = Job_Listings::values( $id );
        $changes = array_filter(
            $wanted,
            static function ( $value, $name ) use ( $before ) {
                return ( $before[ $name ] ?? null ) !== $value;
            },
            ARRAY_FILTER_USE_BOTH
        );
        if ( array() === $changes ) {
            $reply = array(
                'updated'   => false,
                'changed'   => array(),
                'unchanged' => array_keys( $wanted ),
                'listing'   => Job_Listings::read( $id ),
                'notice'    => 'Every value sent was already so. Nothing was changed.',
            );
            return self::with_expiry_notice( $reply, $arguments, $wanted );
        }
        $goes_live = 'publish' === ( $changes['status'] ?? '' );
        if ( $goes_live && isset( $wanted['job_expires'] ) ) {
            $changes['job_expires'] = $wanted['job_expires'];
        }
        $blocks = isset( $changes['description'] ) ? $this->refuse_broken_vendor_blocks( $changes['description'], $id ) : array();
        $params = self::rest_params( $changes );
        $fields = self::field_values( $changes );
        if ( array() !== $params ) {
            $this->rest_post_update( 'POST', self::post_type_route( Job_Listings::REST_BASE, $id, 'POST' ), $params, 'id', $id, false );
        }
        if ( array() !== $fields ) {
            Job_Listings::save_fields( $id, $fields );
            $this->clear_page_cache( array( $id ) );
        }
        if ( $goes_live && ! isset( $wanted['job_expires'] ) ) {
            Job_Listings::ensure_expiry( $id );
        }
        $after   = Job_Listings::values( $id );
        $changed = array();
        foreach ( $after as $name => $value ) {
            if ( ( $before[ $name ] ?? null ) !== $value ) {
                $changed[] = $name;
            }
        }
        $reply = array(
            'updated'   => array() !== $changed,
            'changed'   => $changed,
            'unchanged' => array_values( array_diff( array_keys( $wanted ), $changed ) ),
            'listing'   => Job_Listings::read( $id ),
        ) + self::differences( $wanted, $id ) + $blocks;
        return self::with_expiry_notice( $reply, $arguments, $wanted );
    }
}
