<?php
namespace Easy_MCP_AI\Tools\Taxonomy;

use Easy_MCP_AI\Meta\Meta_Write_Watch;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Stored_Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Term_Meta extends Base_Tool {

    use Term_Meta_Auth_Guard;
    use Term_Meta_Write_Rules;

    public function get_name() {
        return 'wp_update_term_meta';
    }

    public function get_description() {
        return 'Updates a single term meta key/value. Required: `term_id`, `key`, `value`. Optional: `value_format` (auto/plaintext/json, default auto). Returns { updated, unchanged, term_id, taxonomy, key } — `updated` is true when WordPress stored the value, `unchanged` is true when the key already held exactly this value so nothing was written; both false means WordPress did not store it, with a `notice` when a plugin answered the write as done and stored nothing. Scalars are stored as sent, backslashes included; an array or object (repeater rows, a settings blob), sent as JSON or as JSON-encoded text, is stored serialised — wp_get_term_meta returns it structured again. With value_format plaintext a string is stored exactly as sent, backslashes included, even when it looks like JSON; with json the string is decoded as JSON first (any JSON value but null). Authorization is WordPress\'s own: the per-term `edit_term` capability, and core\'s `edit_term_meta` check for that term and key — the key\'s registered auth callback plus any auth_term_meta filters, for every key (a key a plugin registered with a rule that denies is refused, administrators included); a protected key nothing has registered needs administrator privileges. A key containing a backslash is refused (WordPress removes it before it stores or matches the key). Not for Yoast SEO: Yoast keeps category and tag SEO in its own settings and never reads _yoast_wpseo_* term meta, so those keys are refused here, and the refusal names the tool that writes them. A Pods field Pods keeps outside the meta rows (a relationship or file field other than a simple list\'s, or any other field of a pod with table storage) is refused: the write would leave Pods reading the old value.';
    }

    public function get_category() {
        return 'taxonomy';
    }

    public function get_required_capability() {
        return 'read';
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
                'term_id' => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the term.',
                ),
                'key'     => array(
                    'type'        => 'string',
                    'description' => 'Meta key to update.',
                ),
                'value'   => array(
                    'description' => 'Meta value to set: a string, number, boolean, array or object (null is refused). Scalars: for booleans use "1" / "0" (WordPress meta storage semantics). Arrays and objects — repeater rows, a settings blob — are stored serialised and wp_get_term_meta returns them structured; JSON-encoded text starting with "[" or "{" is decoded the same way. Consequence: with the default value_format a string that is itself valid JSON for an array or object cannot be stored as literal text; send value_format plaintext for that.',
                ),
                'value_format' => array(
                    'type'        => 'string',
                    'description' => 'How `value` is read. auto (default): as described for `value`. plaintext: a string is stored exactly as sent, backslashes included, and never decoded; arrays and objects are refused. json: `value` is JSON text and is decoded first — any JSON value except null, so "[1]" stores an array and "\\"[1]\\"" the text [1]; invalid JSON is refused.',
                    'enum'        => array( 'auto', 'plaintext', 'json' ),
                    'default'     => 'auto',
                ),
            ),
            'required'   => array( 'term_id', 'key', 'value' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'term_id', 'key' ) );
        $this->refuse_missing_value( $arguments );
        $format  = $this->value_format_arg( $arguments );
        $term_id = $this->parse_required_id( $arguments['term_id'], 'term_id' );
        $key     = $this->meta_key_arg( $arguments );
        $term    = $this->editable_term( $term_id );
        $this->refuse_blocked_key( $key );
        $this->assert_term_meta_key_allowed( $key, $term, 'edit_term_meta' );
        \Easy_MCP_AI\Meta\Pods_Fields::refuse( 'term', (string) $term->taxonomy, $key, false );
        \Easy_MCP_AI\Meta\Ase_Fields::refuse( 'term', $term_id, $key, false );

        $to_store  = $this->value_to_store( $arguments['value'], $format );
        $unslashed = wp_unslash( $to_store );
        list( $result, $dropped ) = Meta_Write_Watch::dropped(
            'term',
            $term_id,
            $key,
            $unslashed,
            function () use ( $term_id, $key, $to_store ) {
                return $this->write_term_meta( $term_id, $key, $to_store );
            }
        );
        if ( is_wp_error( $result ) ) {
            throw new \RuntimeException( $result->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $unchanged = ( false === $result ) && $this->already_stored( $term_id, $key, $unslashed, (string) $term->taxonomy );

        return array_merge(
            array(
                'updated'   => false !== $result && ! $dropped,
                'unchanged' => $unchanged,
                'term_id'   => $term_id,
                'taxonomy'  => $term->taxonomy,
                'key'       => $key,
            ),
            $dropped ? array( 'notice' => sprintf( Meta_Write_Watch::REASON, $key ) ) : array()
        );
    }

    private function refuse_missing_value( array $arguments ): void {
        if ( ! array_key_exists( 'value', $arguments ) ) {
            throw new \InvalidArgumentException( 'Missing required parameter: value' );
        }
        if ( null === $arguments['value'] ) {
            throw new \InvalidArgumentException( 'Parameter value cannot be null. Use wp_delete_term_meta to remove the key.' );
        }
    }

    private function value_format_arg( array $arguments ): string {
        $format = 'auto';
        if ( array_key_exists( 'value_format', $arguments ) && null !== $arguments['value_format'] ) {
            $format = is_string( $arguments['value_format'] ) ? strtolower( $arguments['value_format'] ) : '';
            $this->refuse_unless_one_of( 'value_format', $format, array( 'auto', 'plaintext', 'json' ), $arguments['value_format'], 'auto, plaintext or json' );
        }
        return $format;
    }

    protected function write_term_meta( int $term_id, string $key, $value ) {
        return update_term_meta( $term_id, $key, $value );
    }

    private function value_to_store( $value, string $format ) {
        if ( 'plaintext' === $format ) {
            if ( is_array( $value ) || is_object( $value ) ) {
                throw new \InvalidArgumentException( 'value_format plaintext stores text as sent; an array or object cannot be plain text. Send it with value_format auto or json.' );
            }
            return wp_slash( $value );
        }
        if ( 'json' === $format ) {
            if ( is_string( $value ) ) {
                $decoded = json_decode( $value, true );
                if ( null === $decoded ) {
                    throw new \InvalidArgumentException( 'value_format json: value is not valid JSON, or is JSON null (there is no null meta value to store; use wp_delete_term_meta to remove the key).' );
                }
                $value = $decoded;
            } elseif ( is_object( $value ) ) {
                $value = json_decode( wp_json_encode( $value ), true );
            }
            return wp_slash( $value );
        }
        return wp_slash( $this->normalize_value( $value ) );
    }

    private function already_stored( int $term_id, string $key, $value, string $taxonomy ): bool {
        $rows = get_term_meta( $term_id, $key, false );
        if ( ! is_array( $rows ) || empty( $rows ) ) {
            return false;
        }
        $intended = Stored_Meta::form( sanitize_meta( $key, $value, 'term', $taxonomy ) );
        foreach ( $rows as $row ) {
            if ( Stored_Meta::form( $row ) !== $intended ) {
                return false;
            }
        }
        return true;
    }

    private function normalize_value( $value ) {
        if ( is_object( $value ) ) {
            $value = json_decode( wp_json_encode( $value ), true );
        }
        if ( is_array( $value ) ) {
            return $value;
        }
        if ( ! is_string( $value ) ) {
            return $value;
        }
        $lead = ltrim( $value );
        if ( '' === $lead || ( '[' !== $lead[0] && '{' !== $lead[0] ) ) {
            return $value;
        }
        $decoded = json_decode( $value, true );
        return is_array( $decoded ) ? $decoded : $value;
    }
}
