<?php
namespace Easy_MCP_AI\Tools\Polylang;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Language extends Base_Tool {

    use Polylang_Setup;

    public function get_name() {
        return 'wp_polylang_delete_language';
    }

    public function get_description() {
        return 'Deletes one of Polylang\'s languages. Required: `language` (its code). Its posts (of every status) and terms are kept but lose their language and their translation links, and Polylang clears every user\'s admin language filter. The default language is refused while another exists: make another the default first' . ( Post_Type_Tool_Hint::may_describe( 'wp_polylang_update_settings' ) ? ' with wp_polylang_update_settings' : '' ) . '. Returns { deleted, language, posts_without_language, terms_without_language, default_language }.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'language' => array(
                    'type'        => 'string',
                    'description' => 'The code of the language to delete.',
                ),
            ),
            'required'   => array( 'language' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->require_polylang();
        if ( isset( $arguments['language'] ) && is_string( $arguments['language'] ) ) {
            $this->deletable( $arguments['language'] );
        }
    }

    public function execute( array $arguments ) {
        $this->require_polylang();
        $this->validate_required( $arguments, array( 'language' ) );
        $language = $this->deletable( (string) $arguments['language'] );
        $term_id  = $this->language_term_id( $language['code'] );
        $posts    = self::posts_in( $term_id );
        $loaded   = self::polylang_options();
        $this->rest_request( 'DELETE', '/pll/v1/languages/' . $term_id );
        $refusal  = self::save_refusal( self::save_polylang_options( $loaded ), '%2$s The language "%1$s" was deleted all the same.', $language['code'] );
        if ( null !== $refusal ) {
            throw $refusal;
        }
        $default = null;
        foreach ( $this->polylang_languages() as $left ) {
            if ( $left['code'] === $language['code'] ) {
                throw new \RuntimeException( sprintf( 'Polylang answered that it deleted "%s", but still lists it.', $language['code'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( $left['default'] ) {
                $default = $left['code'];
            }
        }
        return array(
            'deleted'                => true,
            'language'               => $language,
            'posts_without_language' => $posts,
            'terms_without_language' => $language['terms'],
            'default_language'       => $default,
        );
    }

    private static function posts_in( int $term_id ): int {
        $ids = get_objects_in_term( $term_id, 'language' );
        return is_array( $ids ) ? count( $ids ) : 0;
    }

    private function deletable( string $code ): array {
        $language = $this->polylang_language( $code, 'language' );
        if ( $language['default'] && count( $this->polylang_languages() ) > 1 ) {
            throw new \InvalidArgumentException(
                sprintf( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                    '"%1$s" is the default language: make another language the default first%2$s, or Polylang picks one when it is deleted. Nothing was changed.',
                    $code,
                    Post_Type_Tool_Hint::may_reach( 'wp_polylang_update_settings' ) ? ' (wp_polylang_update_settings, default_language)' : ''
                )
            );
        }
        return $language;
    }
}
