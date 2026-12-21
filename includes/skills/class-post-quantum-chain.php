<?php

namespace Easy_MCP_AI\Skills;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Post_Quantum_Chain {

    const SPKI_HEADER = "\x30\x82\x07\xb2\x30\x0b\x06\x09\x60\x86\x48\x01\x65\x03\x04\x03\x12\x03\x82\x07\xa1\x00";
    const SPKI_BYTES  = 1974;

    const KNOWN_KEY       = 'MIIHsjALBglghkgBZQMEAxIDggehAIkTztLFTcYAno1xEqQ1T3M+wVq5tWsuW4RObNnsFu+dfdWiqKVW5saodZPA1N9dH3wJtaDN'
        . 'BvqemGNyrARgA0knpwhogzPRSbw4fELnFS/iMo9y1a145pPmepRyk2fZ9Dj6CoyCaUHygYdAmLqKfUDqI1nlp1CR6LsACUt4b7Kf'
        . 'WgecE+UOXDJJkFFtsLbGe2EucUNDvQCwNNCJ7hvVlUYkI8xT5/9PXxuNcNpFCK4+NIUKP/lkeKMlwlgmFwXHz6rXwwYX2OJsr93t'
        . 'OhEDpHBxZwKUzep4GJ6SgwpxGjBIBlRWNfS7TIS8pt+WdOMrlshDXyYlN042NEFikI7TjBla/AeD6LKCrysymeEASHtY+8Mehn50'
        . 'EmzMtOhMjuK4L1eHE+jXUp9fcSd/BJq1V9E2VW5B1tpDH0rWA3zJZ0TDXY0raDSqLRduNT2oIJ18Hg0+0LJgqi8fFxWqGog2XgQ3'
        . 'ITGqGf3uZW9jZgLyK3GT4GiKypaSZQBnPevU0qb5oRXHGxJ/7vY+Xe1CHNIeHzXie656sm50MvBbiiySNCd6dL/DGSOvdNv1TH1X'
        . '4EU6fLMQ9g/sADqHk0HtK5DfpAwlvb2LnOqsq4ojrB8hV/uf7Ek3EiJSSLFTauQWdJNukN20bLFrUvi0RGatkMvmcU9YaoOOw1Yr'
        . '7+VRe9tKdPfykcsQH59y0sXDJsV+V+CK4bN9fbqv5gAbx5ajs+aE/MJ4SYHyxaNwJ5eus0E7FJX7vJwJpdTp1YV77pVjX/YA09Q2'
        . 'lvOCtLvNzfRYI8uy09FwSHKrm9Kw2I67UyOlf2wm5VYymMJGk46i1Wa3QjVol1o7vcee6AvipX8pHZXpsxb78Oy31VjCpLJchzFr'
        . 'isZ6bPvOHFgRwlthzwxhinzcC+eRlg1w0oZbunOI2RALnK2yXid37JFic5RQZ31KVb5acUu5XJuk4inGaKQWbqSg/MVe9y7PZj10'
        . 'R/icdjBbOS/zvcH0Gywgm3oSk+CMI4C2FgOzLndUjpDMGN0wXL/Ebj7Iutpqf4Ifjh4jF4xdpVCIrwbUsls4Gy1gFrmo4UGdgZqQ'
        . 'WfOf5XseNaN6EOPzaXNcDDLc5sd6C8uXw5J8E1hfsAMuMmq6VSwqQYKS83Z4pZjuTkH3kfRh8qhj+xTh0My/4Zt/ITcACfVTe1B3'
        . 'EVE8Wzb3sPfa9/kTb1IsnEFE73vqE1dWzWqXFanBBJaEoaF0wHVcSGw6r+/vR5E25LG2PXzoGLk1GkGVqjWBJ0z8GU4bu9oDZ0kH'
        . 'a1yWtWVDKp95XlyUBW9EXaPwj0hPy9HPqhbgG+QrdU10RglO/yVu52j/l0IB4EejZqlcyf52JLYFHCrR3WdIehqd2vFoofvKOPbJ'
        . 'xuMANrwy4KyNwb228zKh9wuutjl5loVU+ymklPRHNrImfECyUnfvZnGMEgrpYlhZGcsbPOdrYe+1rjABa/2ka53dRolYH4wD+44H'
        . 'fIEtUyNN7Ty3JFK0KhrXHAI5T5nIOwCY/pi+Kkr1LEFKkAZ4NRLGhpc8W32E+k546NcEJ8cRZ6r4T0n1nRqZ3+Trv3GLo7q2veYc'
        . 'G26dE1EeyFR2TxGLU0SvB7nkDd/gr1vqYC0j91PJVZP2V+hbU5d5rHkg54I13lcznTUIYk5m2EE35ryIKCzcfvE/mmigZT7+TipO'
        . 'ww4GCXgmDFMCEiNkZVcZNxxCp8vW9ozcRWrduDmRSpuDhu15lPc3F4W2mqXT7js9yoy65opx4yp81yyuUrI/z/cKjV/4MQwoTdOC'
        . '3XYvxMD0R2iCcRlIaL3TFsrX0j9JjwhX4g7xhyEPojwIa0Htm15s9i0BrIbPoLbi/KY2aZxohlKy+dyk4WYqj4aT9c3UGr6zAvgf'
        . 'shxxIwdSCdzmPASx0ZiR8XuliKBloXJ1yJqQD5j3UGirOqt6sgYaINBRRFh6pGTA3scH7qjbcmDWeffoXguzxVu/LrbFKzvqaHfN'
        . '3O8Yuj7wYZeEXUgtj8t4QxC5QxylEXzFfO/XGXYmOmOXgsA/yF2PLSYX2l9i0IQSybev0glIw8FjcxNRedaR69QBeKcDhVOTm8JC'
        . 'hBoiHyTyzhqzao7mjJIzdX2vT3FHzMHOQ3D7JyVyvEjwlFSHwZWmvzXHHzrSiWO4TlGYA1vlg7JhdZ2/FMaaze9FabZ+y4Mvtez1'
        . 'e8ROk6T024uDqAQ5pWUfhXzljwdb3HRkrTJQGKdfV8HKDIxPoKcrdIgrCt1hFJzhEpM3EC1tQMVtfPp1eLuVjMpKNmLgChahN24N'
        . 'hOd6wTdnCAv4wIYo/II4V+5pnLkb6Qo5urDJTqMywZQcun1XadA2XVq3nok3zvAmci8Q0W9QNDg2L6dzxrvvp8RT40uCmWqVm7FD'
        . 'f8E/oaLeBbwtYjB0w6Mervv0XJ4JY9exew9B2vgd+7SCiqPUAm8mcB0QnNg5cL+MgfNJOq1aLZ+0PXL/4l74SI2WOdo3JhM61jg/'
        . 'wdHZfhvUXA9iSZCyzJyGNnfea3ruXWqkgIl3WRhbWIqbHiwG+ZLLuZWfBvKdBLeGFT8/xvn7YcV6qZOQf3jUBh53wfPbtatjEBmj'
        . 'KwQ+7dQo1keezFffG/+qmE2feo0UgcXC';
    const KNOWN_MESSAGE   = 'ZWFzeW1jcC1za2lsbHMta25vd24tYW5zd2VyOnYxCmFsZzpNTC1EU0EtNjUK';
    const KNOWN_SIGNATURE = 'H2oSDZKhpnpKSl1+nNZCCavkUSUu25A6zaLAyVKos0oKBSzgb7YBGTZt8PnHDvq19gjb2mjZFQOjiQK3hN5ZZFy2dA7Q2hwNLVw6'
        . 'Lwn/lceBgpoCJZzMLpskHD5Q3hzYMk/kr25YwfyuCtIDt/DH7K6hwtm61Fisynz+Tvo+xg3C3ITUuY9DNDbnaboXf9TQ9xfABgkX'
        . 'Uu9VhgmfyiriBrV8ikJ89m9ruZfRvn6OXC34YWlWr5FDY62SO6SqbYwdoJIV/BNNEKyQ8vg24RmC2ilo5YFFdjAXOSmlsYL+JnRH'
        . 'OFLLQX0XTsXJ405bBxRwTCZhkO5qQz629vGTMH7izrlXb5PYi4+w4iIsVp8XbDaogiDk+PRzarv0ZOgwCunnNa/C3OtIz1pQtwLo'
        . 'mjKMXzVIPVG4EaIoc+zWE728boI822LsjuvFFu5lV89QaZYcSPps5Nz3T0NnI6i0SpumU8aqbi4CYdCJZmZdThss8IXssoxQcD2G'
        . 'abzPVM3UoLMBDB+JV0DuQ1Ww8GHagI5/xfc+ExgPWxHkp6C4cxvbr13dgJw2D8wKXdbwO1KWEgaUF4D482SAAsjglXIruBJjn/fq'
        . 'fFnBkt8T5BfTkPUmSk/RhlPjoAE5TG3IvYlRfaIIQ5NRlyJ/R/PjJjGV3Em5D2jqdyvpdDyr9FA6TvGCFK7Ogb19RmjC1YbevMoC'
        . 'PVl8b9upQ/6OUWWOxb1a/n8KDnxysCO/mLCi4dsrz/hS1xJ1+N6oX8olcX+Zmn1boxNYNVPJA1wUZHm+nCu7GcQT9LwpVyGeZ0D/'
        . 'RizD/5B4/DUD9veKvQr8HGrJ5p7CuWERw0SYC45ivqBOM+1IugLllMItK/Mx+ON9MwCsVgnPvGb6yWKrTmPijk9S3V2ga5ZGIS6T'
        . 'jTC33VzdEk5LnNPtLzY9BycVqf3kfr4KtmIJxTNHYt2MMB0/EgtU4EZq3kqb8oh8iNhWPrp3LAX5qrYZPt8PGrDfRA+goYmk4Z5T'
        . 'reQtRR5YaI81RDuYAXiznMqAJk859qoqI4OqFWSAjoofxv86DoyaVsP0BcSKpzrVYmdFAVRGaWf6UdukGQUJpir0tDuuyfi1RXhi'
        . 'jiZiTGTfBfmmTyFZ+43GBJ8nzmMdqWmYt6sdZQhjhhNHJSAxq5QybaRReKZW84zod3BypJUKU2CjsvCIs1w0iVmkDkBUtojzl07p'
        . 'Ox+qvk6N7JAQwG9nchJZdMN/jQX8Q82gOgG3wC3TzJ1NpcNBP6yPh5zel90lIn/aRuVhMUHejL3Mmv8dM4gjZvveMxmg1SbgNhsh'
        . 'aZVGn5ZiELlMyzxcMmyLCw5aN+pjhBOtqjrPd+FJ5fjip5a8PvdKdew0VjS3u8cGYGlfe0qPl/y+GNYAj5Bje5NuF1vujZ0BQf5q'
        . 'xLWsZ6ii0J0uj0SqYJTOApMBTivM38w0TLIZr/qVuPNkUsbFurijSvksf1z3BxeOewd7Dyh4NjBAZIo/qyVye9bW468Jb19FN6Og'
        . '6ycsl0De2O++0BxURNlFOct+I1t+VumQ1cKEq3rYAC3WeUXskeAals6rBlmqBHDuTrpIXTn/jVLI+C0HeQ7FbYRJNEKNUFN8qW3G'
        . 'ylWCvZNjxj/Te4pbESuIBNTvNb4B73xRQoRp5x4xhKGR2s8LIbGrwYZFdsmXFy15+hAgFitXP7Jo7meex+lABFWer5mwjHhcO2NF'
        . '6f68y6bdwpwyJVMM9I+F/igp8Pgp3vpPWRCGnxyTg2Fml1iyZMza6pyMeTTXUaByXWLIdzteYEXcdLlZLEK6zrS/Sicp5hebKdN6'
        . '8MHs3kTNXbv+T7KVJOgSKEE9SxCLgR2g4jqex36oYWp//Cf56tv5QTHo/yyrzXT5bjM+lv3P+gZ0qr2pY2FWY8i+gKN/zTJcYWfr'
        . 'ZdE4ijqnZdhqgWzYcc36IJ9ZQz28w5MBICssAkw+cGemFejEBBFlBCKlxvuwfJ/8teK/25yzUS5h/nFmkXYIZnIADilMxOvXX04Q'
        . 'hTJs6d6veNYx0ej8cOuOXDpjOzhkO8bP28hCy6VKM8ZAl3jD999Wzldef+TWH25lqgv2Ovh5qK9+6D3YoT7QvKzb3+9/8viY3SuJ'
        . '0ya9UIieIqitvymnCzql5q2fU1YpZn7mDwjzr/v/a7o7jk4afa7x33vaaba3A+dZ6y2uC2YzGES6MZ+S7Ct11xJz6sBnuRQSjIQa'
        . 'V/cXqxcT+0c5WOPMJGUg9fIVvreUPw7vrho8l0RTivFANzThsP71m1R2ULxMzUfXBJ9uLaoz0TRatfioOUqpxj9Av7PP0ZbqUQZ2'
        . 'Xxq0P5ejcw6/dYhXDDGQ+hjB6YarJo2w9pjdFPIOWvTB6dhRtX3wkAsQ797/4sMxh3aJurXBlLjqmd34vZRhw5HTTPrQNKktzOhb'
        . 'thxQ1M+8StYw1IIcv76OkNEGuPZXkJ9eV1Ws0LxHdj54VRWcVHqzAfq2VHAnH4zzgeoroUhddPx5SFJjODoEKM1AUTS8H3n7z52a'
        . 'dk5ZESHPEwx9sHoTOX57jAUj69ZYAfFZ/8qsLNhE6DSGHi9KJlPbi/Ms0wuUydN7IlrM5wVEfRGn/CXiwwmcGOriohcRhFOhqus6'
        . 'CW5LxgCv/iENewkPsykle/lXiODK/g7oAgMGfW6/Tsu3qWxcBzrk7Cx0zloPp8l8aH/GJujo1+zxqN6wadH9ido6R7Nxjwu5vWCx'
        . '71Z4N+j+DAszuOPQ+k1DHkaBn6JXjS6ertyrNWXRmLbVA30DKOz5wb4bjalnR2M3dAy1wFYjcccoAqz5raFOnP6zcZx0oCfNKcR3'
        . 'f5aMgPrd4Fgo1i9CX2KHv2Kqzcm3LnZEXHqPoVn+nSI0JdCrTKlUH1oA7DP15YsPEC31VuEcrSgyJXBu4lV7TbprH981DdEreACJ'
        . 'WEH23FGsx9HmwIr+GEzxUiRw3bi8mzo/2yV/4QOB+MiU1XhtKdOUVft0WnqiRwwXW6DTguxh0jcTEkb2vTg1ACQExL7lbgd3dVMu'
        . '4wnKXRWyA6UFldnbvkf00plY4bMsghLAW4EvYqfDmMgWyCKm1lB+k4JtL1KDnCbeOXOWj+VwGJ6Us4OVNsCLbqt16FPtX3gTki99'
        . 'K2QB3f25n5cvSDuyMPN7ANOYOhx8CqeC7CnnWWecY56NXfQP2hokzPUx9lr3tlB6nJavJA2F4pCLxND3WTQWZK8Ym0U3aGzscPBS'
        . 'sIOBIHVe8vSex2T8g2a+YPgo4hVcrWpFmf7ebXQ4b/cCJm3YWq/a+DGv9gkOPjX6ybIF1Dj6e04NvSiJsBQJp//JwBLYGdPODP1n'
        . 'XXr1m7sJVcXjFQLFB9Sycsk1dAPWfJjw4FuWRhbJq1aLCw8rUXGtnzTvoTxthjWXrMtNfqCN0L61+qpKzYeaNDfAsrjStxMwL0iO'
        . 'xFQLGTd2FE9Rvis/s564PE0S/uqnI5Y2+YZVRc/jdxSxgr4n9rl6cn+KuTlW3ymO2RubSTmA4byL6iQy3obRilMgVaQQ1EnsfxTG'
        . '4E0EYZ4KdfZceC7ErpMBafx/PYf8Qsbhj00R3SGaJohI1rmckSBfV6oykpcQ5e1AKyMJ7UfNJPLuTPgQVnEEqtTxwkTISZG1DxN/'
        . 'JdrkyIN9byMRygeAez0m7yTZ1YfdN1KS0pH4q2abaH75kMihT41L0RqXKyfHTpIqUcV9KueB9EWr0smc6bknjXe10iLfXX+4dYl+'
        . 'O3rYA1eUWUhyV3DegGfUD7lklT0ALsfhZGSP139ivParKauIPfz/NyJDC8vqlNHeOU5FeUR+E3VNQ8y+ltxmwxRYw5lfpckf+cwA'
        . 'JXqnLtSSw9tP/Tmda8BsdJHQw6EhT6G0HGVkSWgYYMKB8+60jTbTrWhncCBolOvIpqJ6nTKjfJIFjBLROgZeZYcIUUMsp1AVDG2F'
        . 'fsyhf+WZtkvNmK98B7m7lwWNqQ+17yMTUa27XS+a0cWVZmKALbvqs9rZm57GNS5z8Lh/55XLifUu/c80HKN1livhnCBIxIDHlFtd'
        . 'rJgjLCDIWObnYX8TYyZ1IbGowCzJxqmNheq1ctGsMmQV7nWd7id9YoN33BVJ6sz2dNajnFuJYzqKpbvX19vVVhtQVpB2uIRyZ9DW'
        . 'efxux2qsQRcWf+Jc89CmeChGYovVH7d1VzZeFz6Di1jqBJfKkaTCgtagNEaNYWLVaA5RyKvHYj/Z+81yF/LyViISVahkBuFdxnFr'
        . 'DvNjsxxqh8n6EjOVxc/2QaRR+LVsvAFGbjQjKN+YnrP62k6YYEe5ND0tMnv3ZXDEgL8uxachCd+KDD3bSj3g0HneJyIWyT4f7YMO'
        . 'CeKIz9ialQ8kSX/wo66HtEZOwrjF3jUCC1Shr9TtRY6Spqjh5AGU+wcKHCBvcZW1U4TF1CCDkAAAAAAAAAAAAAAAAAAAAAAAAAAA'
        . 'AAAABw4RGR0g';

    private static $supported = null;

    public static function supported(): bool {
        if ( null === self::$supported ) {
            $key             = self::bytes( self::KNOWN_KEY );
            $message         = self::bytes( self::KNOWN_MESSAGE );
            $signature       = self::bytes( self::KNOWN_SIGNATURE );
            $changed         = $message;
            $changed[0]      = chr( ord( $changed[0] ) ^ 1 );
            self::$supported = 1 === self::openssl_answer( $key, $message, $signature ) && 0 === self::openssl_answer( $key, $changed, $signature );
        }
        return self::$supported;
    }

    public static function signer( array $file, string $envelope, array $roots, int $now, ?int $min_revocations_issued ): array {
        if ( ! self::supported() ) {
            return self::refuse( 'pq_unsupported' );
        }
        $chain = self::chain( $file );
        if ( ! isset( $chain['signatures'] ) || ! is_array( $chain['signatures'] ) ) {
            return self::refuse( 'pq_missing' );
        }

        $rev      = isset( $chain['revocations'] ) && is_array( $chain['revocations'] ) ? $chain['revocations'] : array();
        $revoked  = self::revoked_keys( $rev['revoked'] ?? null );
        $rev_root = Skill_Trust::root( $roots, Skill_Trust::POST_QUANTUM_ALG, $rev['root'] ?? null );
        if ( null === $revoked || null === $rev_root || ! isset( $rev['issued'] ) || ! is_int( $rev['issued'] )
            || ! self::verify( self::bytes( $rev_root['public_key'] ), self::revocation_statement( $rev_root['keyid'], $rev['issued'], $revoked ), self::bytes( $rev['sig'] ?? null ) ) ) {
            return self::refuse( 'pq_bad_revocations' );
        }
        if ( null !== $min_revocations_issued && $rev['issued'] < $min_revocations_issued ) {
            return self::refuse( 'pq_revocations_rollback' );
        }

        $reasons = array();
        foreach ( $chain['signatures'] as $entry ) {
            $d    = is_array( $entry ) && isset( $entry['delegation'] ) && is_array( $entry['delegation'] ) ? $entry['delegation'] : array();
            $key  = self::bytes( $d['public_key'] ?? null );
            $hash = hash( 'sha256', $key );
            if ( in_array( $hash, $revoked, true ) ) {
                $reasons[] = 'pq_key_revoked';
                continue;
            }
            $root = Skill_Trust::root( $roots, Skill_Trust::POST_QUANTUM_ALG, $d['root'] ?? null );
            if ( null === $root ) {
                $reasons[] = 'pq_unknown_root';
                continue;
            }
            if ( ! isset( $d['keyid'], $d['public_key'], $d['not_before'], $d['not_after'] ) || ! is_string( $d['keyid'] ) || ! is_string( $d['public_key'] )
                || ! is_int( $d['not_before'] ) || ! is_int( $d['not_after'] ) || ( $entry['keyid'] ?? null ) !== $d['keyid']
                || ! self::verify( self::bytes( $root['public_key'] ), self::delegation_statement( $root['keyid'], $d['keyid'], $d['public_key'], $d['not_before'], $d['not_after'] ), self::bytes( $d['sig'] ?? null ) ) ) {
                $reasons[] = 'pq_bad_delegation';
                continue;
            }
            if ( $now < $d['not_before'] ) {
                $reasons[] = 'pq_delegation_not_yet_valid';
                continue;
            }
            if ( $now > $d['not_after'] ) {
                $reasons[] = 'pq_delegation_expired';
                continue;
            }
            if ( ! self::verify( $key, $envelope, self::bytes( $entry['sig'] ?? null ) ) ) {
                $reasons[] = 'pq_bad_signature';
                continue;
            }
            return array(
                'ok'                 => true,
                'keyid'              => $d['keyid'],
                'key_sha256'         => $hash,
                'revocations_issued' => $rev['issued'],
                'revoked'            => $revoked,
            );
        }
        return array(
            'ok'      => false,
            'reasons' => $reasons ? $reasons : array( 'pq_bad_signature' ),
        );
    }

    public static function release_envelope( int $serial, string $sha256 ): string {
        return "easymcp-skills-release:v2\n"
            . 'alg:' . Skill_Trust::POST_QUANTUM_ALG . "\n"
            . 'serial:' . $serial . "\n"
            . 'sha256:' . $sha256 . "\n";
    }

    public static function delegation_statement( string $root, string $keyid, string $public_key, int $not_before, int $not_after ): string {
        return "easymcp-skills-delegation:v2\n"
            . 'alg:' . Skill_Trust::POST_QUANTUM_ALG . "\n"
            . 'root:' . $root . "\n"
            . 'keyid:' . $keyid . "\n"
            . 'public_key:' . $public_key . "\n"
            . 'not_before:' . $not_before . "\n"
            . 'not_after:' . $not_after . "\n";
    }

    public static function revocation_statement( string $root, int $issued, array $revoked ): string {
        sort( $revoked, SORT_STRING );
        $out = "easymcp-skills-revocations:v2\n"
            . 'alg:' . Skill_Trust::POST_QUANTUM_ALG . "\n"
            . 'root:' . $root . "\n"
            . 'issued:' . $issued . "\n";
        foreach ( $revoked as $key ) {
            $out .= 'revoke:' . $key . "\n";
        }
        return $out;
    }

    private static function chain( array $file ): ?array {
        foreach ( isset( $file['chains'] ) && is_array( $file['chains'] ) ? $file['chains'] : array() as $chain ) {
            if ( is_array( $chain ) && Skill_Trust::POST_QUANTUM_ALG === ( $chain['alg'] ?? null ) ) {
                return $chain;
            }
        }
        return null;
    }

    private static function revoked_keys( $entries ): ?array {
        if ( ! is_array( $entries ) ) {
            return null;
        }
        $keys = array();
        foreach ( $entries as $entry ) {
            $key = $entry['public_key_sha256'] ?? null;
            if ( ! is_string( $key ) || 1 !== preg_match( '/\A[0-9a-f]{64}\z/', $key ) ) {
                return null;
            }
            $keys[] = $key;
        }
        return $keys;
    }

    private static function bytes( $value ): string {
        return is_string( $value ) ? (string) base64_decode( $value, true ) : '';
    }

    private static function verify( string $spki, string $message, string $signature ): bool {
        return self::SPKI_BYTES === strlen( $spki ) && 0 === strpos( $spki, self::SPKI_HEADER ) && 1 === self::openssl_answer( $spki, $message, $signature );
    }

    private static function openssl_answer( string $spki, string $message, string $signature ) {
        if ( ! function_exists( 'openssl_verify' ) ) {
            return false;
        }
        $key = openssl_pkey_get_public( "-----BEGIN PUBLIC KEY-----\n" . chunk_split( base64_encode( $spki ), 64, "\n" ) . "-----END PUBLIC KEY-----\n" );
        if ( false === $key ) {
            return false;
        }
        return @openssl_verify( $message, $signature, $key, 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a server that cannot verify ML-DSA-65 warns; false is the answer.
    }

    private static function refuse( string $reason ): array {
        return array(
            'ok'      => false,
            'reasons' => array( $reason ),
        );
    }
}
