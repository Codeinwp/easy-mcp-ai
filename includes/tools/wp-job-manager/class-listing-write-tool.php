<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Listing_Write_Tool extends Base_Tool {

    use Job_Manager_Tool;

    public function get_required_capability() {
        return 'edit_job_listings';
    }

    protected static function listing_properties( array $statuses, string $status ): array {
        return array(
            'title'       => array(
                'type'        => 'string',
                'description' => 'The job title.',
            ),
            'description' => array(
                'type'        => 'string',
                'description' => 'The job description, HTML or blocks.',
            ),
            'status'      => array(
                'type'        => 'string',
                'enum'        => $statuses,
                'description' => $status,
            ),
            'types'       => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'string' ),
                'description' => 'Job types by name, slug or ID, e.g. ["Full Time"]; it replaces the list, [] clears it. One, unless the site allows several.',
            ),
            'categories'  => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'string' ),
                'description' => 'Job categories by name, slug or ID; it replaces the list, [] clears it. Only while the site uses job categories.',
            ),
            'logo_id'     => array(
                'type'        => 'integer',
                'description' => 'Attachment ID of the company logo; 0 removes it.',
            ),
            'fields'      => array(
                'type'        => 'object',
                'description' => 'Field name => value: job_location, application (the email or web address people apply at), company_name, company_website, company_tagline, company_twitter, company_video, filled (true/false), featured (true/false), job_expires (YYYY-MM-DD, "" for never), and while the site shows them remote_position (true/false), job_salary, job_salary_currency, job_salary_unit (YEAR, MONTH, WEEK, DAY, HOUR), plus any field an add-on or theme adds.',
            ),
        );
    }

    protected function wanted( array $arguments, int $id, string $status ): array {
        $wanted = array();
        if ( isset( $arguments['title'] ) ) {
            $wanted['title'] = self::text_arg( $arguments, 'title' );
            if ( '' === $wanted['title'] ) {
                throw new \InvalidArgumentException( 'title must not be empty. Nothing was changed.' );
            }
            $this->validate_title_length( $wanted['title'] );
        }
        if ( isset( $arguments['description'] ) ) {
            $wanted['description'] = self::markup_arg( $arguments, 'description' );
        }
        foreach ( array_keys( Job_Listings::TERMS ) as $argument ) {
            if ( isset( $arguments[ $argument ] ) ) {
                $wanted[ $argument ] = Job_Listings::checked_terms( $argument, $arguments[ $argument ] );
            }
        }
        if ( isset( $arguments['logo_id'] ) ) {
            $wanted['logo_id'] = self::optional_id_arg( $arguments['logo_id'], 'logo_id', 'the attachment ID of an image, or 0 for none' );
            if ( $wanted['logo_id'] > 0 && ! wp_attachment_is_image( $wanted['logo_id'] ) ) {
                throw new \InvalidArgumentException( sprintf( 'logo_id: no image in the media library has ID %d. Nothing was changed.', $wanted['logo_id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( isset( $arguments['fields'] ) ) {
            $fields  = is_string( $arguments['fields'] ) ? $this->parse_json_param( $arguments['fields'], 'fields' ) : $arguments['fields'];
            $wanted += Job_Listings::checked_fields( $fields, $id );
        }
        if ( isset( $arguments['status'] ) ) {
            $wanted['status'] = (string) $arguments['status'];
        }
        if ( 'publish' === ( $wanted['status'] ?? $status ) && Job_Listings::has_passed( (string) ( $wanted['job_expires'] ?? '' ) ) ) {
            $wanted['status'] = 'expired';
        }
        return $wanted;
    }

    protected static function with_expiry_notice( array $reply, array $arguments, array $wanted ): array {
        if ( 'publish' !== ( $arguments['status'] ?? null ) || 'expired' !== ( $wanted['status'] ?? null ) || 'expired' !== $reply['listing']['status'] ) {
            return $reply;
        }
        $sentence        = sprintf( 'job_expires %s has passed, so the listing is expired, not on the job board; send a later date with status publish to put it there.', $wanted['job_expires'] );
        if ( false === ( $reply['updated'] ?? null ) ) {
            $reply['notice'] = 'Nothing was changed. ' . $sentence;
        } else {
            $reply['notice'] = isset( $reply['notice'] ) ? $reply['notice'] . ' ' . $sentence : $sentence;
        }
        return $reply;
    }

    protected static function rest_params( array $values ): array {
        $params = array();
        foreach ( array(
            'title'       => 'title',
            'description' => 'content',
            'status'      => 'status',
            'logo_id'     => 'featured_media',
        ) as $name => $param ) {
            if ( array_key_exists( $name, $values ) ) {
                $params[ $param ] = $values[ $name ];
            }
        }
        foreach ( Job_Listings::TERMS as $argument => $taxonomy ) {
            if ( isset( $values[ $argument ] ) ) {
                $object           = get_taxonomy( $taxonomy[0] );
                $base             = is_object( $object ) && ! empty( $object->rest_base ) ? (string) $object->rest_base : $taxonomy[0];
                $params[ $base ]  = $values[ $argument ];
            }
        }
        return $params;
    }

    protected static function field_values( array $values ): array {
        return array_diff_key( $values, array_flip( array( 'title', 'description', 'status', 'logo_id', 'types', 'categories' ) ) );
    }

    protected static function differences( array $wanted, int $id ): array {
        $stored = Job_Listings::values( $id );
        $names  = array();
        foreach ( $wanted as $name => $value ) {
            if ( ( $stored[ $name ] ?? null ) !== $value ) {
                $names[] = (string) $name;
            }
        }
        return array() === $names ? array() : array(
            'stored_differently' => $names,
            'notice'             => sprintf( 'WordPress or a plugin stored %s other than sent; `listing` shows what is stored.', implode( ', ', $names ) ),
        );
    }
}
