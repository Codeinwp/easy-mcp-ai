<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Donor extends Base_Tool {

    use Givewp_Rest;

    const FIELDS = array(
        'first_name' => 'firstName',
        'last_name'  => 'lastName',
        'prefix'     => 'prefix',
        'email'      => 'email',
        'phone'      => 'phone',
        'company'    => 'company',
    );

    const ADDRESS_KEYS = array( 'address1', 'address2', 'city', 'state', 'zip', 'country' );

    public function get_name() {
        return 'wp_givewp_update_donor';
    }

    public function get_description() {
        return 'Updates a GiveWP donor. Only what you send changes; GiveWP replaces the whole list of additional emails and of addresses on every update, so this tool sends the stored lists back with your changes applied. Required: `id`. Optional: `first_name`, `last_name`, `prefix`, `email` (the primary email), `phone`, `company`, `add_additional_emails`, `remove_additional_emails`, `addresses` (each { address1, address2, city, state, zip, country }: with `index`, changes only the keys sent of that stored address; without, adds one), `remove_address_indexes`, `include_sensitive_data` (for the reply). Address indexes are the positions in the donor\'s stored `addresses` list, from 0. Returns { updated, changed_fields, donor }, read back from GiveWP; `updated: false` means nothing changed. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'edit_give_payments';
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
        $address = array(
            'index' => array(
                'type'        => 'integer',
                'description' => 'The stored address to change (0-based). Leave out to add an address.',
            ),
        );
        foreach ( self::ADDRESS_KEYS as $key ) {
            $address[ $key ] = array( 'type' => 'string' );
        }
        return array(
            'type'       => 'object',
            'properties' => array_merge(
                array(
                    'id'                       => array(
                        'type'        => 'integer',
                        'description' => 'The donor id.',
                    ),
                    'first_name'               => array( 'type' => 'string' ),
                    'last_name'                => array( 'type' => 'string' ),
                    'prefix'                   => array( 'type' => 'string' ),
                    'email'                    => array( 'type' => 'string' ),
                    'phone'                    => array( 'type' => 'string' ),
                    'company'                  => array( 'type' => 'string' ),
                    'add_additional_emails'    => array(
                        'type'  => 'array',
                        'items' => array( 'type' => 'string' ),
                    ),
                    'remove_additional_emails' => array(
                        'type'  => 'array',
                        'items' => array( 'type' => 'string' ),
                    ),
                    'addresses'                => array(
                        'type'  => 'array',
                        'items' => array(
                            'type'       => 'object',
                            'properties' => $address,
                        ),
                    ),
                    'remove_address_indexes'   => array(
                        'type'  => 'array',
                        'items' => array( 'type' => 'integer' ),
                    ),
                ),
                self::sensitive_property()
            ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'id' ) );
        $id        = self::parse_givewp_id( $arguments['id'], 'id' );
        $sensitive = self::wants_sensitive( $arguments );

        $body = array();
        foreach ( self::FIELDS as $argument => $field ) {
            if ( self::sent( $arguments, $argument ) ) {
                $body[ $field ] = $arguments[ $argument ];
            }
        }
        self::refuse_non_text( $arguments, array_keys( self::FIELDS ), 'Nothing was changed.' );
        self::refuse_non_list( $arguments, 'add_additional_emails', 'text', 'Nothing was changed.' );
        self::refuse_non_list( $arguments, 'remove_additional_emails', 'text', 'Nothing was changed.' );
        self::refuse_non_list( $arguments, 'addresses', 'an object', 'Nothing was changed.' );
        self::refuse_non_list( $arguments, 'remove_address_indexes', 'a whole number', 'Nothing was changed.' );
        $emails_sent    = self::sent( $arguments, 'add_additional_emails' ) || self::sent( $arguments, 'remove_additional_emails' );
        $addresses_sent = self::sent( $arguments, 'addresses' ) || self::sent( $arguments, 'remove_address_indexes' );
        if ( array() === $body && ! $emails_sent && ! $addresses_sent ) {
            throw new \InvalidArgumentException( 'Nothing to update: send at least one field besides id. Nothing was changed.' );
        }

        $before = $this->givewp_find( '/donors/' . $id, self::read_params( true, 'donor' ) );
        if ( null === $before ) {
            throw new \InvalidArgumentException( sprintf( 'No GiveWP donor with id %d. Nothing was changed.%s', $id, self::hint( 'wp_givewp_list_donors', 'List donors with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( $emails_sent ) {
            $body['additionalEmails'] = self::merged_emails( $before, $arguments );
        }
        if ( $addresses_sent ) {
            $body['addresses'] = self::merged_addresses( $before, $arguments );
        }

        $this->givewp_write( 'PATCH', '/donors/' . $id, $body );

        $after = $this->givewp_find( '/donors/' . $id, self::read_params( true, 'donor' ) );
        if ( null === $after ) {
            throw new \RuntimeException( sprintf( 'GiveWP donor %d could not be read back after the update. Check it under GiveWP › Donors.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $changed = self::changed_fields( $before, $after );
        $shown   = $sensitive ? $after : $this->givewp_find( '/donors/' . $id, self::read_params( false, 'donor' ) );
        $result  = array_merge(
            array(
                'updated'        => ! empty( $changed ),
                'changed_fields' => $changed,
                'donor'          => null === $shown ? array( 'id' => $id ) : $shown,
            ),
            self::sensitive_fields( $sensitive )
        );
        if ( empty( $changed ) ) {
            $result['note'] = 'Nothing changed: the donor already had these values.';
        }
        return $result;
    }

    private static function merged_emails( array $before, array $arguments ): array {
        $stored = array_values( array_filter( is_array( $before['additionalEmails'] ?? null ) ? $before['additionalEmails'] : array(), 'is_string' ) );
        $remove = self::string_list( $arguments, 'remove_additional_emails' );
        $add    = self::string_list( $arguments, 'add_additional_emails' );
        $lower  = array_map( 'strtolower', $stored );
        $absent = array_values(
            array_filter(
                $remove,
                static function ( string $email ) use ( $lower ): bool {
                    return ! in_array( strtolower( $email ), $lower, true );
                }
            )
        );
        if ( array() !== $absent ) {
            throw new \InvalidArgumentException( sprintf( 'remove_additional_emails names %s, which the donor does not have as an additional email. Nothing was changed.', implode( ', ', $absent ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $remove_lower = array_map( 'strtolower', $remove );
        $kept         = array_values(
            array_filter(
                $stored,
                static function ( string $email ) use ( $remove_lower ): bool {
                    return ! in_array( strtolower( $email ), $remove_lower, true );
                }
            )
        );
        foreach ( $add as $email ) {
            if ( ! in_array( strtolower( $email ), array_map( 'strtolower', $kept ), true ) ) {
                $kept[] = $email;
            }
        }
        return $kept;
    }

    private static function merged_addresses( array $before, array $arguments ): array {
        $stored = array();
        foreach ( is_array( $before['addresses'] ?? null ) ? array_values( $before['addresses'] ) : array() as $address ) {
            $row = array();
            foreach ( self::ADDRESS_KEYS as $key ) {
                $row[ $key ] = is_array( $address ) && is_scalar( $address[ $key ] ?? null ) ? (string) $address[ $key ] : '';
            }
            $stored[] = $row;
        }
        $count   = count( $stored );
        $added   = array();
        $entries = self::sent( $arguments, 'addresses' ) ? $arguments['addresses'] : array();
        foreach ( is_array( $entries ) ? $entries : array() as $entry ) {
            if ( ! is_array( $entry ) ) {
                throw new \InvalidArgumentException( 'Each item of addresses must be an object. Nothing was changed.' );
            }
            $fields = array();
            foreach ( self::ADDRESS_KEYS as $key ) {
                if ( ! array_key_exists( $key, $entry ) || null === $entry[ $key ] ) {
                    continue;
                }
                if ( ! is_string( $entry[ $key ] ) && ! is_int( $entry[ $key ] ) && ! is_float( $entry[ $key ] ) ) {
                    throw new \InvalidArgumentException( sprintf( 'addresses %s must be text, not %s. Nothing was changed.', $key, wp_json_encode( $entry[ $key ] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $fields[ $key ] = (string) $entry[ $key ];
            }
            if ( array_key_exists( 'index', $entry ) && null !== $entry['index'] ) {
                $index = self::whole_number( $entry['index'] );
                if ( $index < 0 || $index >= $count ) {
                    throw new \InvalidArgumentException( sprintf( 'The donor has no address at index %s (it has %d). Nothing was changed.', wp_json_encode( $entry['index'] ), $count ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $stored[ $index ] = array_merge( $stored[ $index ], $fields );
                continue;
            }
            $added[] = array_merge( array_fill_keys( self::ADDRESS_KEYS, '' ), $fields );
        }
        $remove = self::sent( $arguments, 'remove_address_indexes' ) && is_array( $arguments['remove_address_indexes'] ) ? $arguments['remove_address_indexes'] : array();
        foreach ( $remove as $index ) {
            if ( ! is_numeric( $index ) || (int) $index < 0 || (int) $index >= $count ) {
                throw new \InvalidArgumentException( sprintf( 'The donor has no address at index %s (it has %d). Nothing was changed.', wp_json_encode( $index ), $count ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            unset( $stored[ (int) $index ] );
        }
        return array_merge( array_values( $stored ), $added );
    }

    private static function string_list( array $arguments, string $key ): array {
        $value = self::sent( $arguments, $key ) ? $arguments[ $key ] : array();
        if ( ! is_array( $value ) ) {
            throw new \InvalidArgumentException( sprintf( '%s must be a list of emails. Nothing was changed.', $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $out = array();
        foreach ( $value as $item ) {
            if ( is_string( $item ) && '' !== trim( $item ) ) {
                $out[] = trim( $item );
            }
        }
        return $out;
    }
}
