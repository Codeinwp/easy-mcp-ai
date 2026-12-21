<?php

namespace Easy_MCP_AI\Skills;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Skill_Trust {

    const FORMAT = 1;

    const POST_QUANTUM_ALG = 'ML-DSA-65';

    const ROOTS = array(
        array(
            'keyid'      => 'root-2026',
            'public_key' => 'vLp0Sl2xnmmW2srDsyGOQ+A2drn+5rOTKUtUucbJqXo=',
        ),
        array(
            'keyid'      => 'root-pq-2027',
            'alg'        => self::POST_QUANTUM_ALG,
            'public_key' => 'MIIHsjALBglghkgBZQMEAxIDggehAL1dJcNFnBcyMneooV19lvobI7uvt9OjdGeEopoXo4k9fvMLlAaphsZJwb3rjLElnStFaekU'
                   . 'qWMT0WEQy3jovYlZMzg2DUxeYt1NgUGw1V/prCP756WpGEixWIIFB63edvmT9GTSVuqgfzt3y8GUMq6Z9DN8xlgd+jc/NNtEbIjy'
                   . '4i5kkK0GdNVPNtBM9AjHhJSeyDsPhNy/ewHGpMhBQdFbtqm6AqE3n5uRyBpBJ0gU8cSAMjy5nhWuOMFtOpmuyzstfXxeDxnaP6B5'
                   . 'kC//A1jEgZ4pfCE4/Wz5lBVVDYMV2IEliL4j8aaJFRJGODGmPuWL1G0faiteXURdB1GHELT3x++12iW74s/EttR1+/kfNAf53jiQ'
                   . 'VgimeldeCYPsQzfhjWB+IiEApEOlAk/GjWi7LrUN2ND+R/FizhS9mG1+NMogntrlT+F8LjB//IdHmA2AWbo52jyDCM7H8cETlhtT'
                   . 'vfA8vBzweqGEOVBb2dun4P8WKBMp//etHZmwLwEuKROXQ0J3nP0Z+dNuG/81zFPMfgmhALMB0ftXDgcMNKCCs/Q2TgA0aTVNI4h1'
                   . 'fJa+GNyaNJwwJmO01gt3JvfEBvo+gghFqIv9oj0PVAgea9LvCHguUB7NG4re2Gzng5IHA7KvEVqcd9ROHqGOkXkdK72PcQtJorEt'
                   . '521151xfBf5yxReihym+6rK0GGKSTby6vgGjAL4nPJnGv/h09GZg13QArSDN9/8chxZ9abyijc6iJiLjDaNOO01FuOtj6yQEbQ2i'
                   . 'DnFscFa0WqFz28YIuhN4rhMSFB9KfGjirJScF9XOOvl+zWQ6J7+DMAJ1OCcy1R8HNbNhUfsrt+9tmF/UMK2KBFa0P5ayFoj2VwEC'
                   . 'mtwk6tYwDEJ5bxD5I8mcggmcBAqGIjheJ2OPuLklSz6/1EzyDrH1LcAbSJ09tkDvzmlhuf4SXfpTtVR0brKl4wV4HOkCU6hbPvpC'
                   . 'wcex+khF05TbprNM6Gr9SNbyPHlGZmPZ2yZoQQ0XmBkzqaiHR0BA3OXIz78OZXP2X9/JHVUvXE1JDQr1zE8c1LqFYYvF3TTKnWg6'
                   . 'WVVozaHCO8nfQfhCOvQFwMt2sQGzTAH8Jghq00lkrk2c4oj0gHPIUqLMLqpdffu2UhLMZ4bXWY/+++fOoBAtZbWhQPadgjzVZJkY'
                   . 'tNV54i0wQH95Zx1zZel/TPAK+PzfEwZdEiqU0hSjOCYkKsqv+0DTfNmkG8Q7CbZq1mhe3AKMjNfL0zAGRbvP7dWf30k2JtUDg2b0'
                   . 'LLZNUg683Oa35ffYBwyFW9BgF9eIeLPtpLifE0o6DeA+LAtLfh1noMNVdY7m/QjYVg5UMKRZty5Dq9drS0LNQnu5GzghvGflnDja'
                   . 'fHft693HA4tmDmMXFLVdazby38TcZr0kJZluywIK1MTon2CrfuAfD/yw4r8e++2FoJoJV6WKPABitzaVTk0++QjBZXPQjKaIem8z'
                   . 'BytSMc0ZmiTFqUr0IrjrtXmIgfKVg5BMjsssnXeu7mg9OjRvwpiZ/SAk0PI+DnN+zHOcpk+/SbqpRaj5iphI0qOfylQ60aP3RRcg'
                   . 'agdHKMwrvCOIf6lk9s5st2kfBYpIMeTQX+UlexPxG+ov6gk//51p0nz49nsfCN2yyIOPPjC3NfO0TeXJIX9yvphBy82HGNPCScNm'
                   . 'RwtqwcYMZzV+tLuch+NAloMX+qzvwSUKn4K6JP1VmTFnGewIQ9rPJviGhPOuyUlE/kMTr34q5tGarvnN9nvhQ3crLOaN6AKylUpT'
                   . 'mlxQ5+cPG5PidlnqM2wEcUeiw3OG62J/iEo4O/q8EM1s9hXPqVPdOQ1SyqL1W6tTJYTjzg0XsvLEzKfFTzGXSOCM6iP4IAKmqieZ'
                   . 'DX2KXcmkBUN3jDiuhBcE3qco1WPRwXANkA2MGTY72BOYrXrCwpQnp+hkNAff/jZNUmOFVGxXP0Wl6DW4U526txWHl0mrOntuMMaf'
                   . 'fxywCRp9+Bpn3Qn6xXNzwMF4klqP8FmMSA2B7m2gJa1rCwDFWPXcqmnhScr4T4nF/EqL7WEnLEzIU8uA/Il9SCEhq9g+qDPzGv6E'
                   . 'pxuT1MGX655gOCrv8sgdtE5CB0UAXfSlDeiBrVPYF5pa+DcKSggvSSTV8sKtFCVvjlSw6Il3SJS6q4SyFGYxIU20iFsyD5qFQbRA'
                   . 'ARwIv4WZZ98lSEY+LcuLTSAseK/TN+CSDXBVEVnGC3UNMZSa8jqzPGuhNhbBd8s1EVoq2XKpEj9PqHHzvZBELtU49oNgpRLqybUp'
                   . 'tKg4G4xBgnj3cpIwxLO/LrojxryDJT2z5jlE9FXdpj15sMpMezwrHu3ABmtwsNSiPZhYjdap6IJSPFsmOpWthxHEeYJVJAC6HsVt'
                   . 'Y0deZC2EkpocH34D3NNXIgNJWnz7m+cgTPFQ53ngU979F/gfFfGnaAWD6v4/AHnviRq/LP+FPzjd8cPZNy+nhCqr+sPXziBJnpJz'
                   . 'K39e1zvZfZB/TDIAIIeWVFC7sHoxPSC7AVnZcMMJsXlGBlj7PqGJg5xmbXPTsABU8exQxGpESsvHJsd0hgBbG5eJkp4TGW5/fYm0'
                   . 'Tg4Yb/+mixrzdIgeOBSwxJCnvXwtbN+Q',
        ),
    );

    private static $roots = null;

    public static function roots(): array {
        return null === self::$roots ? self::ROOTS : self::$roots;
    }

    public static function root( array $roots, string $alg, $keyid ): ?array {
        foreach ( $roots as $root ) {
            if ( $root['keyid'] === $keyid && ( $root['alg'] ?? 'Ed25519' ) === $alg ) {
                return $root;
            }
        }
        return null;
    }

    const SKILL_MAX_FILES = 512;
    const SKILL_MAX_BYTES = 16777216;

    const RELEASE_MAX_BYTES = 1048576;
    const SIGNATURE_MAX_BYTES = 65536;

    public static function release_envelope( $serial, string $sha256 ): string {
        return 'easymcp-skills-release:v' . self::FORMAT . "\n"
            . 'serial:' . $serial . "\n"
            . 'sha256:' . $sha256 . "\n";
    }

    public static function delegation_statement( array $d ): string {
        return 'easymcp-skills-delegation:v' . self::FORMAT . "\n"
            . 'root:' . self::field( $d, 'root' ) . "\n"
            . 'keyid:' . self::field( $d, 'keyid' ) . "\n"
            . 'public_key:' . self::field( $d, 'public_key' ) . "\n"
            . 'not_before:' . self::field( $d, 'not_before' ) . "\n"
            . 'not_after:' . self::field( $d, 'not_after' ) . "\n";
    }

    public static function revocation_statement( array $r ): string {
        $keys = array();
        foreach ( isset( $r['revoked'] ) && is_array( $r['revoked'] ) ? $r['revoked'] : array() as $entry ) {
            $keys[] = is_array( $entry ) ? self::field( $entry, 'public_key' ) : '';
        }
        sort( $keys, SORT_STRING );
        $out = 'easymcp-skills-revocations:v' . self::FORMAT . "\n"
            . 'root:' . self::field( $r, 'root' ) . "\n"
            . 'issued:' . self::field( $r, 'issued' ) . "\n";
        foreach ( $keys as $key ) {
            $out .= 'revoke:' . $key . "\n";
        }
        return $out;
    }

    private static function field( array $data, string $name ): string {
        if ( ! isset( $data[ $name ] ) || ! is_scalar( $data[ $name ] ) || is_bool( $data[ $name ] ) ) {
            return '';
        }
        return (string) $data[ $name ];
    }
}
