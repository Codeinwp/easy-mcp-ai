<?php
namespace Easy_MCP_AI\Tools\Polylang;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Set_Missing_Languages extends Base_Tool {

    use Polylang_Setup;

    const MAX_ITEMS = 500;

    const MAX_LOOKED_AT = 2000;

    const SKIPPED_LISTED = 100;

    public function get_name() {
        return 'wp_polylang_set_missing_languages';
    }

    public function get_description() {
        return 'Gives a Polylang language to the posts and terms of translated types that have none, such as content saved before the first language was added. Optional: `lang` (default: the default language), `content` (posts, terms or both; default both), `dry_run` (default true: only counts), `limit` (1-500, default 500 items per call; `more` is true while an item past this batch is left). An item this account may not edit is skipped (the first 100 listed) and not counted toward the limit; a call looks at 2,000 items of a type at most, and `stopped_at_limit` says it stopped there: a call that sets nothing then looks at the same items again. Returns { lang, dry_run, posts: { found, set }, terms: { found, set }, failed: [{ type, id }], skipped: [{ type, id }], skipped_count, more, stopped_at_limit, changed }; failed lists what Polylang did not read back in the language; one still without a language is tried again by the next call.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'lang'    => array(
                    'type'        => 'string',
                    'description' => 'Code of the language to give; default the default language.',
                ),
                'content' => array(
                    'type'        => 'string',
                    'enum'        => array( 'both', 'posts', 'terms' ),
                    'description' => 'What to give a language to. Default both.',
                ),
                'dry_run' => array(
                    'type'        => 'boolean',
                    'description' => 'Default true: count what has no language and change nothing. false to set it.',
                ),
                'limit'   => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_ITEMS,
                    'description' => 'Most items to give a language to in this call. Default 500.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_polylang();
        $code    = isset( $arguments['lang'] ) && '' !== $arguments['lang'] ? (string) $arguments['lang'] : $this->default_code();
        $code    = $this->polylang_language( $code, 'lang' )['code'];
        $content = isset( $arguments['content'] ) && '' !== $arguments['content'] ? (string) $arguments['content'] : 'both';
        $this->refuse_unless_one_of( 'content', $content, array( 'both', 'posts', 'terms' ), $content, 'both, posts or terms' );
        $dry_run = self::boolean_arg( $arguments, 'dry_run', true, 'Nothing was changed.' );
        $limit   = isset( $arguments['limit'] ) ? max( 1, min( self::MAX_ITEMS, (int) $arguments['limit'] ) ) : self::MAX_ITEMS;
        $types   = 'both' === $content ? array( 'post', 'term' ) : array( 'posts' === $content ? 'post' : 'term' );

        list( $batch, $skipped, $more, $stopped ) = self::batch( $types, $limit );
        $set    = array(
            'posts' => 0,
            'terms' => 0,
        );
        $failed = array();
        foreach ( $dry_run ? array() : array( 'post' => 'posts', 'term' => 'terms' ) as $type => $key ) {
            foreach ( $batch[ $key ] as $id ) {
                if ( self::give_language( $type, $id, $code ) ) {
                    ++$set[ $key ];
                } else {
                    $failed[] = array( 'type' => $type, 'id' => $id );
                }
            }
        }
        return array(
            'lang'             => $code,
            'dry_run'          => $dry_run,
            'posts'            => array( 'found' => count( $batch['posts'] ), 'set' => $set['posts'] ),
            'terms'            => array( 'found' => count( $batch['terms'] ), 'set' => $set['terms'] ),
            'failed'           => $failed,
            'skipped'          => array_slice( $skipped, 0, self::SKIPPED_LISTED ),
            'skipped_count'    => count( $skipped ),
            'more'             => $more,
            'stopped_at_limit' => $stopped,
            'changed'          => $set['posts'] + $set['terms'] > 0,
        );
    }

    private static function batch( array $types, int $limit ): array {
        $window = $limit + 1;
        while ( true ) {
            $found   = \PLL()->model->get_objects_with_no_lang( $window, $types );
            $found   = is_array( $found ) ? $found : array();
            $batch   = array(
                'posts' => array(),
                'terms' => array(),
            );
            $skipped = array();
            $all     = true;
            foreach ( array( 'post' => 'posts', 'term' => 'terms' ) as $type => $key ) {
                $ids = array_map( 'intval', (array) ( $found[ $key ] ?? array() ) );
                $all = $all && count( $ids ) < $window;
                foreach ( array_slice( $ids, 0, self::MAX_LOOKED_AT ) as $id ) {
                    if ( ! current_user_can( 'edit_' . $type, $id ) ) {
                        $skipped[] = array( 'type' => $type, 'id' => $id );
                    } elseif ( count( $batch['posts'] ) + count( $batch['terms'] ) < $limit ) {
                        $batch[ $key ][] = $id;
                    } else {
                        return array( $batch, $skipped, true, false );
                    }
                }
            }
            if ( $all ) {
                return array( $batch, $skipped, false, false );
            }
            if ( $window > self::MAX_LOOKED_AT ) {
                return array( $batch, $skipped, true, true );
            }
            $window = min( $window * 4, self::MAX_LOOKED_AT + 1 );
        }
    }

    private static function give_language( string $type, int $id, string $code ): bool {
        if ( 'post' === $type ) {
            \pll_set_post_language( $id, $code );
            return \pll_get_post_language( $id ) === $code;
        }
        \pll_set_term_language( $id, $code );
        return \pll_get_term_language( $id ) === $code;
    }

    private function default_code(): string {
        foreach ( $this->polylang_languages() as $language ) {
            if ( $language['default'] ) {
                return $language['code'];
            }
        }
        throw new \InvalidArgumentException( sprintf( 'Polylang has no language yet, so there is none to give.%s Nothing was changed.', \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_polylang_add_language' ) ? ' Add one with wp_polylang_add_language first.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }
}
