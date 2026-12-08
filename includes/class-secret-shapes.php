<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Secret_Shapes {

    const MASK = '[REDACTED]';

    const PEM_BODY_BYTES = 16;

    const SHAPES = array(
        'stripe_secret'   => array( array( 'sk_live_', 'sk_test_', 'rk_live_', 'rk_test_' ), '/(?<![A-Za-z0-9_])((?:sk|rk)_(?:live|test)_)[A-Za-z0-9]{20,247}(?![A-Za-z0-9_])/', '$1' . self::MASK ),
        'stripe_webhook'  => array( array( 'whsec_' ), '/(?<![A-Za-z0-9_])(whsec_)[A-Za-z0-9]{20,247}(?![A-Za-z0-9_])/', '$1' . self::MASK ),
        'slack_webhook'   => array( array( 'hooks.slack.com/' ), '#(https://hooks\.slack\.com/(?:services|workflows|triggers)/)[A-Za-z0-9_\-/]{8,256}#', '$1' . self::MASK ),
        'slack_token'     => array( array( 'xoxa-', 'xoxb-', 'xoxo-', 'xoxp-', 'xoxr-', 'xoxs-' ), '/(?<![A-Za-z0-9_\-])(xox[abposr]-)[A-Za-z0-9\-]{10,250}(?![A-Za-z0-9_\-])/', '$1' . self::MASK ),
        'discord_webhook' => array( array( '/api/webhooks/' ), '#(https://(?:ptb\.|canary\.)?discord(?:app)?\.com/api/webhooks/[0-9]{5,25}/)[A-Za-z0-9_\-]{20,128}#', '$1' . self::MASK ),
        'zapier_webhook'  => array( array( 'hooks.zapier.com/' ), '#(https://hooks\.zapier\.com/hooks/catch/)[A-Za-z0-9_\-/]{4,128}#', '$1' . self::MASK ),
        'sendgrid'        => array( array( 'SG.' ), '/(?<![A-Za-z0-9_\-.])(SG\.)[A-Za-z0-9_\-]{16,32}\.[A-Za-z0-9_\-]{32,64}(?![A-Za-z0-9_\-])/', '$1' . self::MASK ),
        'brevo'           => array( array( 'xkeysib-' ), '/(?<![A-Za-z0-9_\-])(xkeysib-)[a-f0-9]{64}-[A-Za-z0-9]{16}(?![A-Za-z0-9_\-])/', '$1' . self::MASK ),
        'mailchimp'       => array( array( '-us' ), '/(?<![A-Za-z0-9_\-])[a-f0-9]{32}(-us[0-9]{1,2})(?![A-Za-z0-9_\-])/', self::MASK . '$1' ),
        'openai_project'  => array( array( 'sk-proj-' ), '/(?<![A-Za-z0-9_\-])(sk-proj-)[A-Za-z0-9_\-]{20,250}(?![A-Za-z0-9_\-])/', '$1' . self::MASK ),
        'anthropic'       => array( array( 'sk-ant-' ), '/(?<![A-Za-z0-9_\-])(sk-ant-)[A-Za-z0-9_\-]{20,250}(?![A-Za-z0-9_\-])/', '$1' . self::MASK ),
        'aws_access_key'  => array( array( 'AKIA', 'ASIA' ), '/(?<![A-Za-z0-9])(AKIA|ASIA)[0-9A-Z]{16}(?![A-Za-z0-9])/', '$1' . self::MASK ),
        'github'          => array( array( 'ghp_', 'gho_', 'ghu_', 'ghs_', 'ghr_', 'github_pat_' ), '/(?<![A-Za-z0-9_])(gh[pousr]_|github_pat_)[A-Za-z0-9_]{22,255}(?![A-Za-z0-9_])/', '$1' . self::MASK ),
        'google_access'   => array( array( 'ya29.' ), '/(?<![A-Za-z0-9_\-.])(ya29\.)[A-Za-z0-9_\-.]{20,2048}(?![A-Za-z0-9_\-])/', '$1' . self::MASK ),
        'google_refresh'  => array( array( '1//0' ), '#(?<![A-Za-z0-9_\-./:])(1//0)[A-Za-z0-9_\-]{20,512}(?![A-Za-z0-9_\-])#', '$1' . self::MASK ),
        'meta_token'      => array( array( 'EAA' ), '/(?<![A-Za-z0-9_])(EAA)[A-Za-z0-9]{80,1024}(?![A-Za-z0-9_])/', '$1' . self::MASK ),
        'woocommerce_key' => array( array( 'ck_', 'cs_' ), '/(?<![A-Za-z0-9_])((?:ck|cs)_)[a-f0-9]{40}(?![A-Za-z0-9_])/', '$1' . self::MASK ),
    );

    public static function redact( string $text ): ?string {
        if ( '' === $text || ! self::may_match( $text ) ) {
            return $text;
        }
        if ( false !== strpos( $text, 'PRIVATE KEY-----' ) ) {
            $text = self::pem( $text );
            if ( null === $text ) {
                return null;
            }
        }
        foreach ( self::SHAPES as $shape ) {
            if ( ! self::holds_any( $text, $shape[0] ) ) {
                continue;
            }
            $text = preg_replace( $shape[1], $shape[2], $text );
            if ( null === $text ) {
                return null;
            }
        }
        return $text;
    }

    private static function pem( string $text ): ?string {
        $out    = '';
        $at     = 0;
        $len    = strlen( $text );
        $marker = -1;
        while ( false !== ( $begin = strpos( $text, '-----BEGIN ', $at ) ) ) {
            if ( $marker < $begin ) {
                $marker = strpos( $text, 'PRIVATE KEY-----', $begin );
                if ( false === $marker ) {
                    break;
                }
            }
            $header = $marker + 16;
            $is_header = $header - $begin > 48 ? 0 : preg_match( '/\A-----BEGIN (?:[A-Z]{2,10} ){0,2}PRIVATE KEY-----\z/', substr( $text, $begin, $header - $begin ) );
            if ( false === $is_header ) {
                return null;
            }
            if ( 1 !== $is_header ) {
                $out .= substr( $text, $at, $begin + 11 - $at );
                $at   = $begin + 11;
                continue;
            }
            if ( ! self::pem_body_follows( $text, $header ) ) {
                $out .= substr( $text, $at, $header - $at );
                $at   = $header;
                continue;
            }
            $out .= substr( $text, $at, $header - $at ) . self::MASK;
            $end  = strpos( $text, '-----END ', $header );
            if ( false === $end ) {
                return $out;
            }
            $at = $end;
        }
        return $out . substr( $text, $at, $len - $at );
    }

    private static function pem_body_follows( string $text, int $at ): bool {
        $len = strlen( $text );
        while ( $at < $len ) {
            $at += strspn( $text, " \t\r\n", $at );
            $escape = strspn( $text, '\\', $at );
            if ( 0 === $escape || $at + $escape >= $len || ( 'n' !== $text[ $at + $escape ] && 'r' !== $text[ $at + $escape ] ) ) {
                break;
            }
            $at += $escape + 1;
        }
        if ( $at >= $len ) {
            return false;
        }
        if ( 'Proc-Type:' === substr( $text, $at, 10 ) ) {
            return true;
        }
        return strspn( $text, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/=', $at, self::PEM_BODY_BYTES ) >= self::PEM_BODY_BYTES;
    }

    public static function may_match( string $text ): bool {
        static $any = null;
        if ( null === $any ) {
            $needles = array( 'PRIVATE KEY-----' );
            foreach ( self::SHAPES as $shape ) {
                $needles = array_merge( $needles, $shape[0] );
            }
            $any = '/' . implode( '|', array_map( static function ( string $needle ): string { return preg_quote( $needle, '/' ); }, array_unique( $needles ) ) ) . '/';
        }
        return 0 !== preg_match( $any, $text );
    }

    private static function holds_any( string $text, array $needles ): bool {
        foreach ( $needles as $needle ) {
            if ( false !== strpos( $text, $needle ) ) {
                return true;
            }
        }
        return false;
    }
}
