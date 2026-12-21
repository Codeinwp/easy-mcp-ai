<?php
namespace Easy_MCP_AI\Tools\Polylang;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Language_Fields {

    protected static function language_properties(): array {
        return array(
            'locale'    => array(
                'type'        => 'string',
                'description' => 'WordPress locale, e.g. de_DE, fr_FR, pt_BR. On create Polylang fills the name, code, direction and flag of a locale it knows.',
            ),
            'name'      => array(
                'type'        => 'string',
                'description' => 'The name shown to visitors, e.g. Deutsch.',
            ),
            'code'      => array(
                'type'        => 'string',
                'description' => 'The language code used in URLs and as `lang` everywhere, e.g. de: a lowercase letter, then lowercase letters, digits, `_` and single hyphens inside, at most 200 characters; not `all`, which means every language. Changing it rewrites every translation group, widget and menu location that names it.',
            ),
            'rtl'       => array(
                'type'        => 'boolean',
                'description' => 'true: written right to left.',
            ),
            'flag_code' => array(
                'type'        => 'string',
                'description' => 'Polylang\'s flag code, e.g. de or gb; an empty string shows no flag.',
            ),
            'order'     => array(
                'type'        => 'integer',
                'description' => 'Position in the language switcher, lowest first.',
            ),
        );
    }

    protected static function language_params( array $arguments ): array {
        if ( isset( $arguments['code'] ) && is_string( $arguments['code'] ) ) {
            if ( 1 !== preg_match( '/^[a-z][a-z0-9_]*(?:-[a-z0-9_]+)*\z/', $arguments['code'] ) || strlen( $arguments['code'] ) > 200 ) {
                throw new \InvalidArgumentException( 'code must be a lowercase letter, then lowercase letters, digits, _ and single inner hyphens, at most 200 characters; WordPress or Polylang changes or refuses any other. Nothing was changed.' );
            }
            if ( 'all' === $arguments['code'] ) {
                throw new \InvalidArgumentException( 'code may not be "all": Polylang and the lang argument of every tool read "all" as every language, so no list could pick this one. Nothing was changed.' );
            }
        }
        $names  = array(
            'locale'    => 'locale',
            'name'      => 'name',
            'code'      => 'slug',
            'rtl'       => 'is_rtl',
            'flag_code' => 'flag_code',
            'order'     => 'term_group',
        );
        $params = array();
        foreach ( $names as $ours => $theirs ) {
            if ( array_key_exists( $ours, $arguments ) && null !== $arguments[ $ours ] ) {
                $params[ $theirs ] = $arguments[ $ours ];
            }
        }
        return $params;
    }
}
