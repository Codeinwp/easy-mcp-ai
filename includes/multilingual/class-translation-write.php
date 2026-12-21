<?php

namespace Easy_MCP_AI\Multilingual;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\Tools\Site_Conditions;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Translation_Write {

    const LOCK = 'easy_mcp_ai_translation_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    private ?Translation_Adapter $adapter;

    private ?Translation_Subject $subject;

    private string $code;

    private array $others;

    private ?string $code_before;

    private array $group_before;

    private string $lock = '';

    private function __construct( ?Translation_Adapter $adapter, ?Translation_Subject $subject = null, string $code = '', array $others = array(), ?string $code_before = null, array $group_before = array(), string $lock = '' ) {
        $this->adapter      = $adapter;
        $this->subject      = $subject;
        $this->code         = $code;
        $this->others       = $others;
        $this->code_before  = $code_before;
        $this->group_before = $group_before;
        $this->lock         = $lock;
    }

    public function __destruct() {
        $this->release();
    }

    public static function properties(): array {
        $adapter = Translation_Registry::active();
        if ( null === $adapter ) {
            return array();
        }
        return array(
            'lang'           => array(
                'type'        => 'string',
                'enum'        => $adapter->codes(),
                'description' => sprintf( 'Language of this post, one of the site\'s %1$s languages (%2$s; default %3$s). On create without it %1$s gives the post its default language.', $adapter->label(), implode( ', ', $adapter->codes() ), $adapter->default_code() ),
            ),
            'translation_of' => array(
                'type'        => 'integer',
                'description' => 'ID of an existing post of the same type that this post translates: the post joins that post\'s translation group, in the language `lang` names (required on create). Refused when the group already has a post in that language.',
            ),
        );
    }

    public static function term_properties(): array {
        if ( ! Site_Conditions::holds( Site_Conditions::TRANSLATIONS ) ) {
            return array();
        }
        $adapter = Translation_Registry::active();
        if ( null === $adapter || ! $adapter->translates_terms() ) {
            return array();
        }
        return array(
            'lang'           => array(
                'type'        => 'string',
                'enum'        => $adapter->codes(),
                'description' => sprintf( 'Language of this term, one of the site\'s %1$s languages (%2$s; default %3$s). On create without it %1$s gives the term its default language.', $adapter->label(), implode( ', ', $adapter->codes() ), $adapter->default_code() ),
            ),
            'translation_of' => array(
                'type'        => 'integer',
                'description' => 'ID of an existing term of the same taxonomy that this term translates: the term joins that term\'s translation group, in the language `lang` names (required on create). Refused when the group already has a term in that language. A `parent` is the parent term in this term\'s own language.',
            ),
        );
    }

    public static function term_description(): string {
        if ( ! Site_Conditions::holds( Site_Conditions::TRANSLATIONS ) ) {
            return '';
        }
        $adapter = Translation_Registry::active();
        return null === $adapter || ! $adapter->translates_terms() ? '' : sprintf( ' This site keeps translations with %s: send `lang` to set the term\'s language and `translation_of` to link it as the translation of another term. The reply then carries `translation`: { language, translations, changed }.', $adapter->label() );
    }

    public static function description(): string {
        $adapter = Translation_Registry::active();
        return null === $adapter ? '' : sprintf( ' This site keeps translations with %s: send `lang` to set the post\'s language and `translation_of` to link it as the translation of another post (wp_get_translations shows a post\'s group, wp_link_translations links existing posts). The reply then carries `translation`: { language, translations, changed }.', $adapter->label() );
    }

    public static function asked( array $arguments ): bool {
        return self::sent( $arguments, 'lang' ) || self::sent( $arguments, 'translation_of' );
    }

    public static function plan( array $arguments, string $post_type, ?int $post_id, bool $hold = false ): self {
        return self::plan_of( Post_Subject::class, $arguments, $post_type, $post_id, $hold );
    }

    public static function plan_term( array $arguments, string $taxonomy, ?int $term_id, bool $hold = false ): self {
        return self::plan_of( Term_Subject::class, $arguments, $taxonomy, $term_id, $hold );
    }

    private static function plan_of( string $subject_class, array $arguments, string $type, ?int $id, bool $hold ): self {
        if ( ! self::asked( $arguments ) ) {
            return new self( null );
        }
        $sends_lang = self::sent( $arguments, 'lang' );
        $adapter    = Translation_Registry::active();
        if ( null === $adapter ) {
            throw new \InvalidArgumentException( 'lang and translation_of need WPML or Polylang, and neither is active on this site. Nothing was changed.' );
        }
        $subject = new $subject_class( $adapter, $type );
        if ( ! $subject->is_translated() ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( '%1$s does not translate the %2$s "%3$s", so it takes no lang or translation_of. Nothing was changed.', array( $adapter->label(), $subject->kind(), $type ), 2 ) );
        }
        $code = $sends_lang ? self::code( $adapter, $arguments['lang'] ) : null;
        $lock = $hold ? self::lock() : '';
        try {
            if ( '' !== $lock ) {
                $subject->forget( self::read_ids( $arguments, $id ) );
            }
            $plan = self::checked( $adapter, $subject, $arguments, $id, $code, $lock );
            $lock = '';
            return $plan;
        } finally {
            if ( '' !== $lock ) {
                Option_Lock::release( self::LOCK, $lock );
            }
        }
    }

    private static function read_ids( array $arguments, ?int $id ): array {
        $ids = null === $id ? array() : array( $id );
        $of  = $arguments['translation_of'] ?? null;
        if ( is_int( $of ) || ( is_string( $of ) && ctype_digit( $of ) ) ) {
            $ids[] = (int) $of;
        }
        return array_values( array_unique( array_filter( $ids ) ) );
    }

    private static function checked( Translation_Adapter $adapter, Translation_Subject $subject, array $arguments, ?int $id, ?string $code, string $lock ): self {
        $code_before  = null === $id ? null : $subject->language_of( $id );
        $group_before = null === $id ? array() : $subject->translations_of( $id );
        $others       = self::others_of( $group_before, $id );
        if ( self::sent( $arguments, 'translation_of' ) ) {
            list( $code, $others ) = self::join( $adapter, $subject, $arguments['translation_of'], $id, $code ?? $code_before, $others );
        }
        $code = (string) $code;
        self::require_editable( $subject, array_merge( array_values( $others ), array_values( $group_before ), null === $id ? array() : array( $id ) ) );
        if ( isset( $others[ $code ] ) ) {
            $noun = $subject->noun();
            throw new \InvalidArgumentException( Refusal_Text::fit( '%1$s %2$d is already the %3$s translation in this group: change its language first, or link the %4$ss%5$s. Nothing was changed.', array( ucfirst( $noun ), $others[ $code ], $code, $noun, self::with_tool( 'wp_link_translations' ) ), 2 ) );
        }
        $refusal = $adapter->refusal( $code ) ?? self::fixed( $subject, $id, $code_before, $code );
        if ( null !== $refusal ) {
            throw new \InvalidArgumentException( $refusal . ' Nothing was changed.' );
        }
        return new self( $adapter, $subject, $code, $others, $code_before, $group_before, $lock );
    }

    public static function fixed( Translation_Subject $subject, ?int $id, ?string $before, string $after ): ?string {
        return null === $id || null === $before || $before === $after ? null : $subject->fixed_language( $id );
    }

    public function alone( array $params, array $arguments ): bool {
        return null !== $this->adapter && array() === $params && empty( $arguments['resave'] );
    }

    public function create_params(): array {
        return null === $this->adapter ? array() : $this->adapter->create_params( $this->code );
    }

    public function save( callable $save, int $parent = 0 ) {
        return null === $this->subject ? $save() : $this->subject->while_creating( $this->code, $parent, $save );
    }

    public function finish( int $id ): array {
        if ( null === $this->adapter || null === $this->subject ) {
            return array();
        }
        $noun = $this->subject->noun();
        try {
            if ( '' !== $this->lock ) {
                $kept = self::keep( $this->lock, $cause );
                if ( '' === $kept ) {
                    throw Detailed_Runtime_Error::fitted( sprintf( '%1$s %2$d was saved, but it was not linked: %3$s. Check its group%4$s, then link it%5$s.', ucfirst( $noun ), $id, $cause, self::with_tool( 'wp_get_translations' ), self::with_tool( 'wp_link_translations' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $this->lock = $kept;
            }
            $recorded = $this->record( $this->adapter, $this->subject, $id );
            $overlap  = '' === $this->lock ? null : self::overlap( $this->lock );
            if ( null !== $overlap ) {
                throw Detailed_Runtime_Error::fitted( sprintf( '%1$s %2$d was saved and linked, but %3$s', ucfirst( $noun ), $id, $overlap ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return $recorded;
        } finally {
            $this->release();
        }
    }

    private function release(): void {
        if ( '' !== $this->lock ) {
            Option_Lock::release( self::LOCK, $this->lock );
            $this->lock = '';
        }
    }

    public static function overlap( string $lock ): ?string {
        global $wpdb;
        if ( Option_Lock::holds( self::LOCK, $lock ) ) {
            return null;
        }
        $error = is_object( $wpdb ) ? (string) ( $wpdb->last_error ?? '' ) : '';
        if ( '' !== $error ) {
            return 'the database refused the check that this call still held the translation lock, so whether another call changed the group at the same time is unknown. Check the group' . self::with_tool( 'wp_get_translations' ) . '.';
        }
        return sprintf( 'the write took longer than the translation lock lasts (%1$d seconds) and another call took the lock over meanwhile, so that call may have changed the group at the same time. Check the group%2$s.', self::LOCK_TTL, self::with_tool( 'wp_get_translations' ) );
    }

    public static function keep( string $lock, ?string &$cause = null ): string {
        $cause = null;
        if ( time() - (int) $lock >= self::LOCK_TTL ) {
            $cause = sprintf( 'this call held the translation lock longer than it lasts (%d seconds), so another call may have changed the group since it was read', self::LOCK_TTL );
            return '';
        }
        $kept = Option_Lock::renew( self::LOCK, $lock );
        if ( '' === $kept ) {
            $cause = lcfirst( Option_Lock::lost_cause( 'translation write', self::LOCK_TTL ) );
        }
        return $kept;
    }

    public static function lock(): string {
        return Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, 'translation write' );
    }

    private function record( Translation_Adapter $adapter, Translation_Subject $subject, int $id ): array {
        $group   = $this->others + array( $this->code => $id );
        $changed = $this->code_before !== $this->code || ! self::same_group( $this->group_before, $group );
        if ( $changed ) {
            $subject->assign( $group );
        }
        $language = $subject->language_of( $id );
        $recorded = $subject->translations_of( $id );
        if ( $language !== $this->code || ! self::same_group( $recorded, $group ) ) {
            throw Detailed_Runtime_Error::fitted(
                sprintf(
                    '%7$s %1$d was saved, but %2$s recorded it as %3$s in the group %4$s instead of %5$s in %6$s. Check the %8$s\'s language in %2$s before trying again.',
                    $id,
                    $adapter->label(),
                    $language ?? 'no language',
                    (string) wp_json_encode( (object) $recorded ),
                    $this->code,
                    (string) wp_json_encode( (object) $group ),
                    ucfirst( $subject->noun() ),
                    $subject->noun()
                )
            );
        }
        ksort( $recorded );
        $out = array(
            'translation' => array(
                'language'     => $this->code,
                'translations' => $recorded,
                'changed'      => $changed,
            ),
        );
        $link = $this->code_before !== $this->code ? $subject->link( $id ) : '';
        if ( '' !== $link ) {
            $out['link'] = $link;
        }
        return $out;
    }

    private static function sent( array $arguments, string $key ): bool {
        return isset( $arguments[ $key ] ) && '' !== $arguments[ $key ];
    }

    private static function with_tool( string $tool ): string {
        return Post_Type_Tool_Hint::may_reach( $tool ) ? ' with ' . $tool : '';
    }

    public static function code( Translation_Adapter $adapter, $value ): string {
        $codes = $adapter->codes();
        if ( ! is_string( $value ) || ! in_array( $value, $codes, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'lang must be one of %1$s (the languages %2$s has on this site), not %3$s. Nothing was changed.', implode( ', ', $codes ), $adapter->label(), is_string( $value ) ? '"' . $value . '"' : 'that value' ) );
        }
        return $value;
    }

    private static function others_of( array $group, ?int $self ): array {
        return array_filter(
            $group,
            static function ( int $id ) use ( $self ): bool {
                return $id !== $self;
            }
        );
    }

    private static function join( Translation_Adapter $adapter, Translation_Subject $subject, $value, ?int $id, ?string $code, array $others ): array {
        $noun = $subject->noun();
        $of   = is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) ? (int) $value : 0;
        if ( $of <= 0 ) {
            throw new \InvalidArgumentException( sprintf( 'translation_of must be the ID of an existing %s. Nothing was changed.', $noun ) );
        }
        if ( $of === $id ) {
            throw new \InvalidArgumentException( sprintf( 'translation_of names the %1$s being updated; it must name the %1$s this one translates. Nothing was changed.', $noun ) );
        }
        $type = $subject->type_of( $of );
        if ( null === $type ) {
            throw new \InvalidArgumentException( sprintf( 'translation_of: %s. Nothing was changed.', $subject->missing( $of ) ) );
        }
        self::require_editable( $subject, array( $of ) );
        if ( $type !== $subject->type() ) {
            throw new \InvalidArgumentException( sprintf( 'translation_of: %1$s %2$d is a %3$s, and a translation must be of the same %4$s (%5$s). Nothing was changed.', $noun, $of, $type, $subject->kind(), $subject->type() ) );
        }
        $source_code = $subject->language_of( $of );
        if ( null === $source_code ) {
            throw new \InvalidArgumentException( sprintf( 'translation_of: %1$s %2$d has no language in %3$s yet. Give it one first (update it with lang), then link this %1$s to it. Nothing was changed.', $noun, $of, $adapter->label() ) );
        }
        if ( null === $code ) {
            throw new \InvalidArgumentException( sprintf( 'translation_of needs lang: the language this %s is written in. Nothing was changed.', $noun ) );
        }
        if ( $code === $source_code ) {
            throw new \InvalidArgumentException( sprintf( 'translation_of: %1$s %2$d is already in %3$s, and a translation must be in another language. Nothing was changed.', $noun, $of, $code ) );
        }
        $target = $subject->translations_of( $of );
        $target = array() === $target ? array( $source_code => $of ) : $target;
        if ( null !== $id && ! in_array( $id, $target, true ) && array() !== $others ) {
            self::require_editable( $subject, array_values( $others ) );
            throw new \InvalidArgumentException( Refusal_Text::fit( '%1$s %2$d is already linked with %3$s. Linking it to %4$s %5$d would unlink those, so link the whole group at once%6$s. Nothing was changed.', array( ucfirst( $noun ), $id, (string) wp_json_encode( (object) $others ), $noun, $of, self::with_tool( 'wp_link_translations' ) ), 2 ) );
        }
        return array( $code, self::others_of( $target, $id ) );
    }

    public static function require_editable( Translation_Subject $subject, array $ids ): void {
        foreach ( array_unique( $ids ) as $id ) {
            if ( ! $subject->can_edit( $id ) ) {
                throw new \InvalidArgumentException( sprintf( 'This changes the language or translation group of %1$s %2$d, which this account cannot edit. Nothing was changed.', $subject->noun(), $id ) );
            }
        }
    }

    public static function same_group( array $a, array $b ): bool {
        ksort( $a );
        ksort( $b );
        return $a === $b;
    }
}
