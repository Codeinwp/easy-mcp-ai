<?php

namespace Easy_MCP_AI\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Check_Discovery {

    const TIMEOUT = 5;

    const MAX_BODY_BYTES = 262144;

    const CACHE_HIT_HEADERS = array( 'cf-cache-status', 'x-cache', 'x-cache-status', 'x-litespeed-cache', 'x-proxy-cache' );

    const TEMPORARY_STATUSES = array( 429, 503 );

    const REPLY_CAUSES = array( 'wrapped', 'outdated', 'cached', 'slash', 'temporary', 'redirected' );

    public static function run() {
        try {
            $mirrors = array();
            $roots   = array();
            foreach ( self::mirror_urls() as $name => $url ) {
                $mirrors[ $name ] = self::read_mirror( $url, self::MIRROR_ROUTE . $name );
            }
            $slashed = array();
            foreach ( self::root_urls() as $name => $url ) {
                $roots[ $name ] = self::probe( $url );
                if ( self::is_trailing_slash_redirect( $roots[ $name ], $url ) ) {
                    $slashed[ $name ] = self::probe( $url . '/' );
                }
            }
            foreach ( self::mirror_urls() as $name => $url ) {
                if ( self::needs_second_read( $mirrors[ $name ] ?? null, $roots[ $name ] ?? null, $slashed[ $name ] ?? null ) ) {
                    $again = self::probe( $mirrors[ $name ]['read_url'] ?? $url );
                    if ( self::is_our_document( $again ) && self::only_self_changing_keys_differ( $mirrors[ $name ], $again ) ) {
                        $mirrors[ $name ] = $again + array_intersect_key( $mirrors[ $name ], array_flip( array( 'read_url', 'pretty_status' ) ) );
                    }
                }
            }
        } catch ( \Throwable $e ) {
            return array( self::unknown( __( 'The discovery test could not run on this site.', 'easy-mcp-ai' ) ) );
        }

        $result      = self::evaluate( $mirrors, $roots, $slashed );
        $mcp_path    = null;
        $mcp_replies = array();
        if ( true === self::root_blocked_verdict( $result ) ) {
            try {
                $probes = array();
                foreach ( self::mcp_path_urls() as $name => $url ) {
                    $probes[ $name ] = self::probe( $url );
                }
                $failed   = self::mcp_path_failures( $probes, \rest_url( 'easy-mcp-ai/v1/mcp' ) );
                $mcp_path = array() === $failed;
                if ( ! $mcp_path ) {
                    $mcp_replies = self::reply_kinds( $failed, $probes );
                }
            } catch ( \Throwable $e ) {
                $mcp_path = null;
            }
        }
        self::record( $result, $mcp_path );
        if ( defined( 'EASY_MCP_AI_PLUGIN_DIR' ) ) {
            $result = self::with_workaround(
                $result,
                \Easy_MCP_AI\OAuth\Root_Fallback::mode(),
                \Easy_MCP_AI\OAuth\Root_Fallback::is_armed(),
                $mcp_path,
                '' === (string) \get_option( 'permalink_structure' ),
                $mcp_replies
            );
        }
        return array( $result );
    }

    public static function with_workaround( Diagnostic_Result $result, $mode, $armed, $mcp_path, $plain, array $mcp_replies = array() ) {
        $evidence = (array) $result->evidence();
        if ( Diagnostic_Result::STATUS_FAIL !== $result->status() || ! isset( $evidence['reason'] ) || 'blocked' !== $evidence['reason'] ) {
            return $result;
        }

        if ( 'off' === $mode ) {
            $evidence['workaround'] = 'off';
            return Diagnostic_Result::fail(
                'a10',
                Diagnostic_Result::TIER_BLOCKER,
                $result->label(),
                $result->detail() . ' ' . __( 'This plugin\'s workaround for blocked hosts is switched off on this site (EASY_MCP_AI_OAUTH_ROOT_FALLBACK).', 'easy-mcp-ai' ),
                $result->fix(),
                $evidence
            );
        }

        if ( ! $armed || $plain || ! is_bool( $mcp_path ) ) {
            return $result;
        }

        $mcp_wrapped  = $mcp_path ? array() : ( $mcp_replies['wrapped'] ?? array() );
        $mcp_outdated = $mcp_path ? array() : array_values( array_diff( $mcp_replies['outdated'] ?? array(), $mcp_replies['cached'] ?? array() ) );
        $mcp_cached   = $mcp_path ? array() : ( $mcp_replies['cached'] ?? array() );
        list( $refusal_detail, $refusal_steps, $refusal_evidence ) = $mcp_path ? array( '', array(), array() ) : self::mcp_refusal_notes( $mcp_replies );
        if ( array() !== array_filter( array_intersect_key( $evidence, array_flip( self::REPLY_CAUSES ) ) ) || array() !== array_merge( $mcp_wrapped, $mcp_outdated, $mcp_cached ) ) {
            $evidence['workaround'] = $mcp_path ? 'mcp_path' : 'root';
            $detail                 = $result->detail();
            $mcp_steps              = array();
            if ( array() !== array_merge( $mcp_wrapped, $mcp_outdated, $mcp_cached ) ) {
                $evidence['mcp_path_replies'] = array_filter( array( 'wrapped' => $mcp_wrapped, 'outdated' => $mcp_outdated, 'cached' => $mcp_cached ) );
                /* translators: %s: comma-separated document name(s). */
                $detail .= ' ' . sprintf( __( 'Under this site\'s AI connection address, %s did not come back as clients can use it either.', 'easy-mcp-ai' ), implode( ', ', array_unique( array_merge( $mcp_wrapped, $mcp_outdated, $mcp_cached ) ) ) );
                if ( array() !== $mcp_wrapped ) {
                    /* translators: %s: comma-separated document name(s). */
                    $detail .= ' ' . sprintf( __( 'This site\'s own code answered with %s there, but other text was printed around it.', 'easy-mcp-ai' ), implode( ', ', $mcp_wrapped ) );
                    if ( empty( $evidence['wrapped'] ) ) {
                        $mcp_steps[] = self::wrapped_step();
                    }
                }
                if ( array() !== $mcp_outdated ) {
                    /* translators: %s: comma-separated document name(s). */
                    $detail .= ' ' . sprintf( __( 'This site answered with %s there, but that copy names a different address from the one this check expects.', 'easy-mcp-ai' ), implode( ', ', $mcp_outdated ) );
                }
                if ( array() !== $mcp_cached ) {
                    /* translators: %s: comma-separated document name(s). */
                    $detail     .= ' ' . sprintf( __( 'The reply for %s there came from a cache.', 'easy-mcp-ai' ), implode( ', ', $mcp_cached ) );
                    $mcp_steps[] = __( 'Purge your page cache or CDN, and exclude this site\'s AI connection address and the addresses under it from it.', 'easy-mcp-ai' );
                }
            }
            return Diagnostic_Result::warn(
                'a10',
                Diagnostic_Result::TIER_WARNING,
                $result->label(),
                $detail . $refusal_detail . ' ' . ( $mcp_path
                    ? __( 'Meanwhile this plugin points AI clients at copies served under this site\'s /wp-json/ address, and ChatGPT and Claude connect through them.', 'easy-mcp-ai' )
                    : __( 'Meanwhile Claude and most other clients should connect through this plugin\'s workaround at the site root; ChatGPT and Codex cannot until this is fixed.', 'easy-mcp-ai' ) ),
                implode( ' ', array_merge( $mcp_steps, $refusal_steps, array( $result->fix() ) ) ),
                $refusal_evidence + $evidence
            );
        }

        if ( ! empty( $evidence['trailing_slash'] ) ) {
            $evidence['workaround'] = $mcp_path ? 'mcp_path' : 'root';
            return Diagnostic_Result::warn(
                'a10',
                Diagnostic_Result::TIER_WARNING,
                $result->label(),
                sprintf(
                    /* translators: %s: comma-separated document name(s). */
                    __( 'Your server redirects the address of %s at your domain root to the same address with a slash added. This site answers there, so a client that follows the redirect connects, and this plugin points AI clients at copies that need no redirect. A client that only looks at the domain root and does not follow redirects can still fail.', 'easy-mcp-ai' ),
                    implode( ', ', (array) $evidence['trailing_slash'] )
                ) . $refusal_detail,
                implode( ' ', array_merge( $refusal_steps, array( self::slash_fix() ) ) ),
                $refusal_evidence + $evidence
            );
        }

        $answered = ! empty( $evidence['answered'] );
        $silent   = ! empty( $evidence['silent'] );

        if ( $mcp_path ) {
            $evidence['workaround'] = 'mcp_path';
            return Diagnostic_Result::warn(
                'a10',
                Diagnostic_Result::TIER_WARNING,
                $result->label(),
                ( $silent || $answered
                    ? __( 'Clients cannot read every sign-in document at your domain root, and this plugin is working around it: it points AI clients at copies served under this site\'s /wp-json/ address instead; ChatGPT and Claude connect through them. A client that only looks at the domain root can still fail.', 'easy-mcp-ai' ) . self::root_reply_notes( $evidence )
                    : __( 'Your host intercepts /.well-known/, and this plugin is working around it. The sign-in documents at your domain root never reach WordPress, so this plugin points AI clients at copies served under this site\'s /wp-json/ address instead; ChatGPT and Claude connect through them. A client that only looks at the domain root can still fail.', 'easy-mcp-ai' ) ),
                $answered
                    ? __( 'Nothing is needed for ChatGPT or Claude. To make every client work, first purge your page cache or CDN and exclude the addresses starting /.well-known/oauth- from it, then run these checks again; if they still fail, ask your host to let /.well-known/ reach WordPress, or at least the two addresses starting /.well-known/oauth-. Full instructions: https://easymcpai.com/well-known', 'easy-mcp-ai' )
                    : __( 'Nothing is needed for ChatGPT or Claude. To make every client work, ask your host to let /.well-known/ reach WordPress, or at least the two addresses starting /.well-known/oauth-. Full instructions: https://easymcpai.com/well-known', 'easy-mcp-ai' ),
                $evidence
            );
        }

        $evidence['workaround'] = 'root';
        $host_fix               = ( $answered ? self::answered_purge_step() . ' ' : '' )
            . __( 'Ask your host to let /.well-known/ reach WordPress. A rule that refuses every path containing /. (common in nginx configurations) blocks it too. Full instructions: https://easymcpai.com/well-known', 'easy-mcp-ai' );
        $roots = self::root_reply_notes( $evidence );
        return Diagnostic_Result::warn(
            'a10',
            Diagnostic_Result::TIER_WARNING,
            $result->label(),
            __( 'ChatGPT and Codex can\'t connect: they read the sign-in documents only at your domain root and under this site\'s AI connection address, and at neither address did every document come back.', 'easy-mcp-ai' ) . $roots . $refusal_detail . ' '
            . __( 'Claude and most other clients should still connect through this plugin\'s workaround at the site root.', 'easy-mcp-ai' ),
            implode( ' ', array_merge( empty( $mcp_replies['temporary'] ) ? array() : array( self::temporary_step() ), array( $host_fix ) ) ),
            $refusal_evidence + $evidence
        );
    }

    private static function redirects( array $probes ): int {
        $count = 0;
        foreach ( $probes as $probe ) {
            if ( is_array( $probe ) && (int) $probe['status'] >= 300 && (int) $probe['status'] < 400 ) {
                ++$count;
            }
        }
        return $count;
    }

    private static function root_reply_notes( array $evidence ): string {
        $notes = '';
        if ( ! empty( $evidence['answered'] ) ) {
            /* translators: %s: comma-separated document name(s). */
            $notes .= ' ' . sprintf( __( 'At your domain root, something other than this site\'s own code answered for %s: usually a rule of your host\'s server, or a page cache that does not say it answered.', 'easy-mcp-ai' ), implode( ', ', (array) $evidence['answered'] ) );
        }
        if ( ! empty( $evidence['silent'] ) ) {
            /* translators: %s: comma-separated document name(s). */
            $notes .= ' ' . sprintf( __( 'At your domain root, the request for %s got no reply; a firewall rule, a timeout or a DNS problem on that address are the usual causes.', 'easy-mcp-ai' ), implode( ', ', (array) $evidence['silent'] ) );
        }
        return $notes;
    }

    private static function mcp_refusal_notes( array $mcp_replies ): array {
        $detail   = '';
        $steps    = array();
        $evidence = array();
        $answered = $mcp_replies['answered'] ?? array();
        $silent   = $mcp_replies['silent'] ?? array();
        $paused   = $mcp_replies['temporary'] ?? array();
        if ( array() !== $answered ) {
            $evidence['mcp_path_refused'] = $answered;
            /* translators: %s: comma-separated document name(s). */
            $detail .= ' ' . sprintf( __( 'Under this site\'s AI connection address, %s did not reach this site\'s own code: something refused that path, usually a rule of your host\'s server.', 'easy-mcp-ai' ), implode( ', ', $answered ) );
        }
        if ( array() !== $silent ) {
            $evidence['mcp_path_silent'] = $silent;
            /* translators: %s: comma-separated document name(s). */
            $detail .= ' ' . sprintf( __( 'Under this site\'s AI connection address, the request for %s got no reply; a firewall rule, a timeout or a DNS problem on that address are the usual causes.', 'easy-mcp-ai' ), implode( ', ', $silent ) );
        }
        if ( array() !== $paused ) {
            $evidence['mcp_path_temporary'] = $paused;
            /* translators: %s: comma-separated document name(s). */
            $detail .= ' ' . sprintf( __( 'Under this site\'s AI connection address, the request for %s was refused for now (HTTP 429 or 503): a rate limit or maintenance mode, which a plugin inside WordPress can send as well.', 'easy-mcp-ai' ), implode( ', ', $paused ) );
            $steps[] = self::temporary_step();
        }
        if ( array() !== array_merge( $answered, $silent ) ) {
            $steps[] = __( 'Ask your host to let /.well-known/ reach WordPress under this site\'s AI connection address too. A rule that refuses every path containing /. (common in nginx configurations) blocks it. Full instructions: https://easymcpai.com/well-known', 'easy-mcp-ai' );
        }
        return array( $detail, $steps, $evidence );
    }

    public static function mcp_path_urls() {
        return array(
            'oauth-protected-resource'   => \rest_url( 'easy-mcp-ai/v1/mcp/.well-known/oauth-protected-resource' ),
            'oauth-authorization-server' => \rest_url( 'easy-mcp-ai/v1/mcp/.well-known/oauth-authorization-server' ),
            'openid-configuration'       => \rest_url( 'easy-mcp-ai/v1/mcp/.well-known/openid-configuration' ),
        );
    }

    public static function mcp_path_verdict( array $probes, $mcp_url ) {
        return array() === self::mcp_path_failures( $probes, $mcp_url );
    }

    public static function mcp_path_failures( array $probes, $mcp_url ): array {
        $failed = array();
        foreach ( array_keys( self::mcp_path_urls() ) as $name ) {
            $probe = isset( $probes[ $name ] ) ? $probes[ $name ] : null;
            $data  = is_array( $probe ) && 200 === (int) $probe['status'] ? json_decode( (string) $probe['body'], true ) : null;
            $named = null;
            if ( is_array( $data ) ) {
                $named = 'oauth-protected-resource' === $name
                    ? ( isset( $data['authorization_servers'] ) ? $data['authorization_servers'] : null )
                    : ( isset( $data['issuer'] ) ? array( $data['issuer'] ) : null );
            }
            if ( array( (string) $mcp_url ) !== $named ) {
                $failed[] = $name;
            }
        }
        return $failed;
    }

    public static function root_blocked_verdict( Diagnostic_Result $result ): ?bool {
        $evidence = (array) $result->evidence();
        $reason   = isset( $evidence['reason'] ) ? $evidence['reason'] : '';
        if ( 'blocked' === $reason && Diagnostic_Result::STATUS_UNKNOWN !== $result->status() ) {
            return true;
        }
        if ( Diagnostic_Result::STATUS_PASS === $result->status() || 'stale' === $reason || Diagnostic_Result::STATUS_WARN === $result->status() ) {
            return false;
        }
        return null;
    }

    private static function record( Diagnostic_Result $result, $mcp_path = null ): void {
        $blocked = self::root_blocked_verdict( $result );
        if ( null === $blocked || ! defined( 'EASY_MCP_AI_PLUGIN_DIR' ) ) {
            return;
        }
        \Easy_MCP_AI\OAuth\Root_Fallback::record_root_discovery( $blocked, $mcp_path );
    }

    const SELF_CHANGING_KEYS = array( 'client_id_metadata_document_supported' );

    const SIGN_IN_FIELDS = array(
        'issuer',
        'resource',
        'authorization_servers',
        'authorization_endpoint',
        'token_endpoint',
        'registration_endpoint',
        'revocation_endpoint',
    );

    public static function root_urls() {
        return array(
            'oauth-protected-resource'   => \home_url( '/.well-known/oauth-protected-resource' ),
            'oauth-authorization-server' => \home_url( '/.well-known/oauth-authorization-server' ),
        );
    }

    public static function mirror_urls() {
        return array(
            'oauth-protected-resource'   => \rest_url( self::MIRROR_ROUTE . 'oauth-protected-resource' ),
            'oauth-authorization-server' => \rest_url( self::MIRROR_ROUTE . 'oauth-authorization-server' ),
        );
    }

    const MIRROR_ROUTE = 'easy-mcp-ai/v1/discovery/';

    public static function copy_url( string $name, array $evidence ): string {
        $url = self::mirror_urls()[ $name ];
        if ( isset( $evidence[ $name . '_mirror_read' ] ) && 'rest_route' === $evidence[ $name . '_mirror_read' ] ) {
            $form = \Easy_MCP_AI\Rest_Route_Form::of( $url, self::MIRROR_ROUTE . $name );
            if ( '' !== $form ) {
                return $form;
            }
        }
        return $url;
    }

    private static function read_mirror( string $url, string $route ): ?array {
        $first = self::probe( $url );
        if ( ! self::wants_rest_route_retry( $first ) ) {
            return $first;
        }
        $form = \Easy_MCP_AI\Rest_Route_Form::of( $url, $route );
        if ( '' === $form ) {
            return $first;
        }
        $second = self::probe( $form );
        if ( self::is_our_document( $second ) ) {
            return $second + array( 'read_url' => $form, 'pretty_status' => (int) $first['status'] );
        }
        return $first + array( 'rest_route_status' => is_array( $second ) ? (int) $second['status'] : 'no response' );
    }

    public static function wants_rest_route_retry( $result ): bool {
        if ( ! is_array( $result ) || (int) $result['status'] < 400 || (int) $result['status'] >= 500 || self::is_our_document( $result ) ) {
            return false;
        }
        $data = json_decode( (string) $result['body'], true );
        return ! ( is_array( $data ) && isset( $data['code'], $data['message'] ) && is_string( $data['code'] ) );
    }

    public static function sign_in_fields_that_differ( array $root, array $mirror ) {
        $differ = array();
        foreach ( self::SIGN_IN_FIELDS as $field ) {
            $a = isset( $root[ $field ] ) ? $root[ $field ] : null;
            $b = isset( $mirror[ $field ] ) ? $mirror[ $field ] : null;
            if ( $a !== $b ) {
                $differ[] = $field;
            }
        }
        return $differ;
    }

    public static function expected_marker() {
        return \home_url();
    }

    public static function is_our_document( $result ) {
        if ( ! is_array( $result ) || 200 !== (int) $result['status'] ) {
            return false;
        }

        $data = json_decode( (string) $result['body'], true );
        if ( ! is_array( $data ) ) {
            return false;
        }

        $marker = self::expected_marker();
        foreach ( array( 'issuer', 'resource' ) as $field ) {
            if ( isset( $data[ $field ] ) && is_string( $data[ $field ] )
                && 0 === strpos( $data[ $field ], $marker ) ) {
                return true;
            }
        }

        return isset( $data['authorization_servers'][0] )
            && $data['authorization_servers'][0] === $marker;
    }

    public static function looks_like_our_document( $result ) {
        if ( ! is_array( $result ) || 200 !== (int) $result['status'] ) {
            return false;
        }

        $data = json_decode( (string) $result['body'], true );
        if ( ! is_array( $data ) ) {
            return false;
        }

        return isset( $data['resource'] ) || isset( $data['issuer'] );
    }

    public static function evaluate( array $mirrors, array $roots, array $slashed = array() ) {
        $label = self::label();

        $blocked  = array();
        $stale    = array();
        $measured = 0;
        $evidence = array();

        foreach ( self::root_urls() as $name => $unused ) {
            $mirror = isset( $mirrors[ $name ] ) ? $mirrors[ $name ] : null;
            $root   = isset( $roots[ $name ] ) ? $roots[ $name ] : null;

            $evidence[ $name ] = is_array( $root )
                ? (int) $root['status'] . ( '' !== $root['type'] ? ' ' . $root['type'] : '' )
                : 'no response';

            if ( ! self::is_our_document( $mirror ) ) {
                $evidence[ $name . '_mirror' ] = is_array( $mirror ) ? $mirror['status'] : 'no response';
                if ( is_array( $mirror ) && isset( $mirror['rest_route_status'] ) ) {
                    $evidence[ $name . '_mirror_rest_route' ] = $mirror['rest_route_status'];
                }
                continue;
            }
            if ( isset( $mirror['pretty_status'] ) ) {
                $evidence[ $name . '_mirror' ]            = $mirror['pretty_status'];
                $evidence[ $name . '_mirror_rest_route' ] = (int) $mirror['status'];
                $evidence[ $name . '_mirror_read' ] = 'rest_route';
            }
            ++$measured;

            if ( ! self::looks_like_our_document( $root ) ) {
                $blocked[] = $name;
                continue;
            }

            $a = json_decode( (string) $root['body'], true );
            $b = json_decode( (string) $mirror['body'], true );
            self::ksort_recursive( $a );
            self::ksort_recursive( $b );
            if ( $a !== $b ) {
                $stale[ $name ] = self::sign_in_fields_that_differ( $a, $b );
            }
        }

        if ( 0 === $measured ) {
            $root_urls   = self::root_urls();
            $slash_roots = array();
            $other_roots = array();
            foreach ( (array) $roots as $name => $probe ) {
                if ( isset( $root_urls[ $name ] ) && self::is_trailing_slash_redirect( $probe, $root_urls[ $name ] ) ) {
                    $slash_roots[] = $name;
                } else {
                    $other_roots[] = $probe;
                }
            }
            $scanned      = array_merge( array_values( (array) $mirrors ), $other_roots );
            $redirected   = self::redirects( $scanned );
            $mirrors_sent = self::redirects( array_values( (array) $mirrors ) ) > 0;
            $roots_sent   = self::redirects( $other_roots ) > 0;

            if ( array() !== $slash_roots || ( $redirected > 0 && $redirected < count( $scanned ) ) ) {
                $sentences = array();
                if ( $mirrors_sent && $roots_sent ) {
                    $sentences[] = __( 'Some test requests, both under this site\'s /wp-json/ address and at your domain root, were redirected to another address.', 'easy-mcp-ai' );
                } elseif ( $mirrors_sent ) {
                    $sentences[] = __( 'The test requests under this site\'s /wp-json/ address were redirected to another address.', 'easy-mcp-ai' );
                } elseif ( $roots_sent ) {
                    $sentences[] = __( 'Test requests at your domain root were redirected to another address.', 'easy-mcp-ai' );
                }
                if ( array() !== $slash_roots ) {
                    /* translators: %s: comma-separated document name(s). */
                    $sentences[] = sprintf( __( 'At your domain root, the address of %s is redirected to the same address with a slash added: a rule of your server or of a redirect or SEO plugin, not a wrong site address.', 'easy-mcp-ai' ), implode( ', ', $slash_roots ) );
                }
                $sentences[] = __( 'This site\'s own copy of the sign-in documents could not be fetched, so nothing was compared.', 'easy-mcp-ai' );
                if ( $roots_sent ) {
                    $sentences[] = __( 'If the address in Settings → General does not match the one the server serves (http:// where the server forces https://, or the bare domain where it adds www), correct it there, then run these checks again.', 'easy-mcp-ai' );
                }
                return self::unknown( implode( ' ', $sentences ), $evidence );
            }

            if ( $redirected > 0 ) {
                return self::unknown(
                    __( 'This site\'s own address redirects somewhere else, so nothing could be checked. Every test request was sent away rather than answered. The usual cause is the address in Settings → General not matching the one the server actually serves — http:// where the server forces https://, or the bare domain where it adds www. Correct it there, or ask your host which address is the real one, then run these checks again.', 'easy-mcp-ai' ),
                    $evidence
                );
            }

            return self::unknown(
                __( 'The test request did not reach this site\'s own code, so the result would not mean anything. Some hosts stop a site from calling its own address; on its own that is not a fault.', 'easy-mcp-ai' ),
                $evidence
            );
        }

        $partial = '';
        if ( $measured < count( self::root_urls() ) ) {
            $unmeasured = array();
            foreach ( self::root_urls() as $name => $unused ) {
                if ( ! self::is_our_document( isset( $mirrors[ $name ] ) ? $mirrors[ $name ] : null ) ) {
                    $unmeasured[] = $name;
                }
            }
            $partial = ' ' . sprintf(
                /* translators: %s: comma-separated document name(s) not checked. */
                __( 'Note that %s could not be checked at all, because this site could not fetch its own copy of it — nothing is known about that one either way.', 'easy-mcp-ai' ),
                implode( ', ', $unmeasured )
            );
        }

        if ( ! empty( $blocked ) ) {
            $evidence['reason'] = 'blocked';
            $causes = self::reply_kinds( $blocked, $roots, $slashed, $mirrors );
            if ( count( $causes['slash'] ) === count( $blocked ) ) {
                $evidence['trailing_slash'] = array_values( $blocked );
                return Diagnostic_Result::fail(
                    'a10',
                    Diagnostic_Result::TIER_BLOCKER,
                    $label,
                    self::slash_detail( $evidence['trailing_slash'] ) . $partial,
                    self::slash_fix(),
                    $evidence
                );
            }
            if ( array() !== array_merge( $causes['wrapped'], $causes['outdated'], $causes['cached'], $causes['slash'], $causes['temporary'], $causes['redirected'] ) ) {
                $evidence += array_filter( array_intersect_key( $causes, array_flip( array_merge( self::REPLY_CAUSES, array( 'answered', 'silent' ) ) ) ) );
                return Diagnostic_Result::fail(
                    'a10',
                    Diagnostic_Result::TIER_BLOCKER,
                    $label,
                    self::reply_detail( $causes ) . $partial,
                    self::reply_fix( $causes ),
                    $evidence
                );
            }
            $evidence += array_filter( array_intersect_key( $causes, array_flip( array( 'answered', 'silent' ) ) ) );
            return Diagnostic_Result::fail(
                'a10',
                Diagnostic_Result::TIER_BLOCKER,
                $label,
                self::blocked_detail( $blocked, $roots ) . $partial,
                ( empty( $causes['answered'] ) ? '' : self::answered_purge_step() . ' ' )
                . __( 'Ask your host to let /.well-known/ reach WordPress, or at least the two addresses starting /.well-known/oauth-. The plugin cannot move these addresses, because the standards AI clients follow define them as sitting at your domain root. If your host will not change it, they can instead place the two documents in the .well-known folder of your site as ordinary files — copy each one from the /wp-json/ address that still works. Full instructions: https://easymcpai.com/well-known', 'easy-mcp-ai' ),
                $evidence
            );
        }

        if ( ! empty( $stale ) ) {
            $critical = array_filter( $stale );
            $names    = implode( ', ', array_keys( $stale ) );
            $fix      = __( 'Replace the out-of-date copy. Open the matching /wp-json/easy-mcp-ai/v1/discovery/ address on this site, which always shows the current version, and save it over the file in your .well-known folder.', 'easy-mcp-ai' );

            if ( ! empty( $critical ) ) {
                $evidence['reason'] = 'stale';
                return Diagnostic_Result::fail(
                    'a10',
                    Diagnostic_Result::TIER_BLOCKER,
                    $label,
                    sprintf(
                        /* translators: 1: document name(s), 2: comma-separated field names. */
                        __( 'The sign-in details published at this site\'s address are out of date, and the parts that differ are the ones a client needs to sign in: %2$s (in %1$s). These addresses are being served from a saved copy rather than by WordPress, and the copy no longer matches this site.', 'easy-mcp-ai' ),
                        implode( ', ', array_keys( $critical ) ),
                        implode( ', ', array_unique( call_user_func_array( 'array_merge', array_values( $critical ) ) ) )
                    ),
                    $fix,
                    $evidence
                );
            }

            return Diagnostic_Result::warn(
                'a10',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %s: document name(s). */
                    __( 'The sign-in details published at this site\'s address can be read, but they no longer match what this site would produce (%s). Signing in should still work; the list of permissions an AI client is offered may be out of date. These addresses are being served from a saved copy rather than by WordPress.', 'easy-mcp-ai' ),
                    $names
                ),
                $fix,
                $evidence
            );
        }

        $total = count( self::root_urls() );
        if ( $measured < $total ) {
            $unmeasured = array();
            foreach ( self::root_urls() as $name => $unused ) {
                if ( ! self::is_our_document( isset( $mirrors[ $name ] ) ? $mirrors[ $name ] : null ) ) {
                    $unmeasured[] = $name;
                }
            }

            return self::unknown(
                sprintf(
                    /* translators: %s: comma-separated document name(s) that could not be checked. */
                    __( 'Only part of the sign-in details could be checked. What was checked is being served correctly, but this site could not fetch its own copy of %s, so nothing is known about that one either way. Some hosts stop a site from calling its own address; on its own that is not a fault. Run the checks again, and if it keeps happening ask your host whether the site can reach itself.', 'easy-mcp-ai' ),
                    implode( ', ', $unmeasured )
                ),
                $evidence
            );
        }

        return Diagnostic_Result::pass(
            'a10',
            Diagnostic_Result::TIER_BLOCKER,
            $label,
            __( 'Both sign-in documents are readable at this site\'s address and match what this site publishes, as AI clients require.', 'easy-mcp-ai' ),
            $evidence
        );
    }

    public static function is_trailing_slash_redirect( ?array $result, string $url ): bool {
        if ( null === $result ) {
            return false;
        }
        if ( (int) $result['status'] < 300 || (int) $result['status'] >= 400 || empty( $result['location'] ) ) {
            return false;
        }
        $target = \wp_parse_url( $url . '/' );
        $to     = \wp_parse_url( (string) $result['location'] );
        if ( ! is_array( $target ) || ! is_array( $to ) || ! isset( $to['path'] ) || isset( $to['query'] ) || isset( $to['fragment'] ) ) {
            return false;
        }
        if ( isset( $to['host'] ) ) {
            foreach ( array( 'scheme', 'host', 'port' ) as $part ) {
                if ( strtolower( (string) ( $target[ $part ] ?? '' ) ) !== strtolower( (string) ( $to[ $part ] ?? '' ) ) ) {
                    return false;
                }
            }
        }
        return isset( $target['path'] ) && $target['path'] === $to['path'];
    }

    private static function slash_form_is_current( ?array $slashed, ?array $mirror ): bool {
        return self::looks_like_our_document( $slashed ) && self::is_our_document( $mirror )
            && self::same_document( $slashed, $mirror );
    }

    public static function needs_second_read( ?array $mirror, ?array $root, ?array $slashed = null ): bool {
        if ( ! self::is_our_document( $mirror ) ) {
            return false;
        }
        foreach ( array( $root, $slashed ) as $copy ) {
            if ( self::looks_like_our_document( $copy ) && ! self::same_document( $copy, $mirror ) ) {
                return true;
            }
        }
        return false;
    }

    public static function only_self_changing_keys_differ( array $first, array $second ): bool {
        $a = json_decode( (string) $first['body'], true );
        $b = json_decode( (string) $second['body'], true );
        if ( ! is_array( $a ) || ! is_array( $b ) ) {
            return false;
        }
        foreach ( self::SELF_CHANGING_KEYS as $key ) {
            unset( $a[ $key ], $b[ $key ] );
        }
        self::ksort_recursive( $a );
        self::ksort_recursive( $b );
        return $a === $b;
    }

    private static function same_document( array $a, array $b ): bool {
        $x = json_decode( (string) $a['body'], true );
        $y = json_decode( (string) $b['body'], true );
        self::ksort_recursive( $x );
        self::ksort_recursive( $y );
        return $x === $y;
    }

    public static function reply_kinds( array $blocked, array $roots, array $slashed = array(), array $mirrors = array() ): array {
        $kinds = array(
            'slash'    => array(),
            'wrapped'  => array(),
            'outdated' => array(),
            'cached'   => array(),
            'temporary'  => array(),
            'answered'   => array(),
            'silent'     => array(),
            'redirected' => array(),
        );
        foreach ( $blocked as $name ) {
            if ( self::slash_form_is_current( $slashed[ $name ] ?? null, $mirrors[ $name ] ?? null ) ) {
                $kinds['slash'][] = $name;
                continue;
            }
            $redirected = array_key_exists( $name, $slashed );
            if ( $redirected ) {
                $kinds['redirected'][] = $name;
            }
            $reply = $redirected ? $slashed[ $name ] : ( $roots[ $name ] ?? null );
            if ( ! is_array( $reply ) ) {
                $kinds['silent'][] = $name;
                continue;
            }
            $explained = false;
            if ( self::is_wrapped_document( $reply ) ) {
                $kinds['wrapped'][] = $name;
                $explained          = true;
            } elseif ( self::looks_like_our_document( $reply ) ) {
                $kinds['outdated'][] = $name;
                $explained           = true;
            } elseif ( in_array( (int) $reply['status'], self::TEMPORARY_STATUSES, true ) ) {
                $kinds['temporary'][] = $name;
                $explained            = true;
            }
            if ( ! empty( $reply['cache_hit'] ) ) {
                $kinds['cached'][] = $name;
            } elseif ( ! $explained ) {
                $kinds['answered'][] = $name;
            }
        }
        return $kinds;
    }

    private static function is_wrapped_document( array $result ): bool {
        $body  = (string) $result['body'];
        $start = strpos( $body, '{' );
        $end   = strrpos( $body, '}' );
        if ( 200 !== (int) $result['status'] || false === $start || false === $end || self::looks_like_our_document( $result ) ) {
            return false;
        }
        return self::looks_like_our_document( array( 'body' => substr( $body, $start, $end - $start + 1 ) ) + $result );
    }

    private static function reply_detail( array $causes ): string {
        $sentences = array(
            /* translators: %s: comma-separated document name(s). */
            'wrapped'  => __( 'This site\'s own code answered with %s, but other text was printed around it, so a client cannot read it.', 'easy-mcp-ai' ),
            /* translators: %s: comma-separated document name(s). */
            'outdated' => __( 'The address of %s answers with a saved copy that no longer matches this site.', 'easy-mcp-ai' ),
            /* translators: %s: comma-separated document name(s). */
            'cached'   => __( 'The reply for %s came from a cache, so it may be one saved before this address worked, rather than what this site answers now.', 'easy-mcp-ai' ),
            /* translators: %s: comma-separated document name(s). */
            'slash'    => __( 'Your server redirects the address of %s to the same address with a slash added; this site answers there, but a client that does not follow redirects cannot read it.', 'easy-mcp-ai' ),
            /* translators: %s: comma-separated document name(s). */
            'answered' => __( 'Something other than this site\'s own code answered for %s: a rule of your host\'s server, or a page cache that does not say it answered.', 'easy-mcp-ai' ),
            /* translators: %s: comma-separated document name(s). */
            'silent'     => __( 'The request for %s got no reply at all; a firewall rule, a timeout or a DNS problem on that address are the usual causes.', 'easy-mcp-ai' ),
            /* translators: %s: comma-separated document name(s). */
            'temporary'  => __( 'The request for %s was refused for now (HTTP 429 or 503): a rate limit or maintenance mode, which a plugin inside WordPress can send as well.', 'easy-mcp-ai' ),
            /* translators: %s: comma-separated document name(s). */
            'redirected' => __( 'Your server redirects the address of %s to the same address with a slash added, and what is described here is the reply there.', 'easy-mcp-ai' ),
        );
        $detail = __( 'Before an AI client can sign in, it has to read two small documents from this site\'s address. The reply there is not a document a client can read.', 'easy-mcp-ai' );
        foreach ( $sentences as $kind => $sentence ) {
            if ( ! empty( $causes[ $kind ] ) ) {
                $detail .= ' ' . sprintf( $sentence, implode( ', ', $causes[ $kind ] ) );
            }
        }
        return $detail;
    }

    private static function reply_fix( array $causes ): string {
        $steps = array();
        if ( ! empty( $causes['wrapped'] ) ) {
            $steps[] = self::wrapped_step();
        }
        if ( ! empty( $causes['outdated'] ) ) {
            $steps[] = __( 'Replace the out-of-date copy: open the matching /wp-json/easy-mcp-ai/v1/discovery/ address on this site, which always shows the current version, and save it over the saved file, or remove the file so WordPress answers.', 'easy-mcp-ai' );
        }
        if ( ! empty( $causes['cached'] ) || ! empty( $causes['answered'] ) ) {
            $steps[] = self::purge_step();
        }
        if ( ! empty( $causes['temporary'] ) ) {
            $steps[] = self::temporary_step();
        }
        if ( ! empty( $causes['slash'] ) || ! empty( $causes['redirected'] ) ) {
            $steps[] = __( 'Exclude /.well-known/ from the rule that adds a trailing slash to addresses; the rule is in your server configuration, in .htaccess, or in a redirect or SEO plugin.', 'easy-mcp-ai' );
        }
        $steps[] = ( empty( $causes['cached'] ) && empty( $causes['answered'] ) && empty( $causes['silent'] ) )
            ? __( 'Then run these checks again.', 'easy-mcp-ai' )
            : __( 'Then run these checks again. If an address still fails, ask your host to let /.well-known/ reach WordPress. Full instructions: https://easymcpai.com/well-known', 'easy-mcp-ai' );
        return implode( ' ', $steps );
    }

    private static function temporary_step(): string {
        return __( 'If a security plugin, your CDN or your host limits requests or has maintenance mode on, let these addresses through or wait until it ends.', 'easy-mcp-ai' );
    }

    private static function wrapped_step(): string {
        return __( 'Find what printed the extra text into the reply; the text around the document usually names it. A PHP notice, warning or deprecation message stops being printed when WP_DEBUG_DISPLAY is false in wp-config.php (or display_errors is off); a plugin or theme printing its own output needs updating or reporting to its author.', 'easy-mcp-ai' );
    }

    private static function answered_purge_step(): string {
        return __( 'If you use a page cache or CDN, purge it and exclude the addresses starting /.well-known/oauth- from it, then run these checks again. If they still fail:', 'easy-mcp-ai' );
    }

    private static function purge_step(): string {
        return __( 'Purge your page cache or CDN, and exclude the addresses starting /.well-known/oauth- from it.', 'easy-mcp-ai' );
    }

    private static function slash_detail( array $names ): string {
        return sprintf(
            /* translators: %s: comma-separated document name(s). */
            __( 'Before an AI client can sign in, it has to read two small documents from this site\'s address. Your server redirects the address of %s to the same address with a slash added. This site answers there, so a client that follows the redirect connects, but a client that does not follow redirects cannot begin.', 'easy-mcp-ai' ),
            implode( ', ', $names )
        );
    }

    private static function slash_fix(): string {
        return __( 'Exclude /.well-known/ from the rule that adds a trailing slash to addresses. The rule is in your server configuration, in .htaccess, or in a redirect or SEO plugin; your host can tell you which. Nothing else is needed.', 'easy-mcp-ai' );
    }

    public static function blocked_detail( array $blocked, array $roots = array() ) {
        $answered = array();
        $silent   = array();
        foreach ( $blocked as $name ) {
            if ( isset( $roots[ $name ] ) && is_array( $roots[ $name ] ) ) {
                $answered[] = $name;
            } else {
                $silent[] = $name;
            }
        }

        if ( array() !== $answered && array() !== $silent ) {
            return __( 'Before an AI client can sign in, it has to read two small documents from this site\'s address. Neither reached this site\'s own code, so connecting will fail at the first step. The same documents are served correctly on a different address, which is how this was measured — so nothing is wrong with the plugin or with WordPress.', 'easy-mcp-ai' )
                . self::root_reply_notes( array( 'answered' => $answered, 'silent' => $silent ) );
        }

        if ( 1 === count( $blocked ) ) {
            return sprintf(
                array() !== $answered
                    /* translators: %s: the name of the blocked discovery document, e.g. oauth-authorization-server. */
                    ? __( 'Before an AI client can sign in, it has to read two small documents from this site\'s address. Something other than this site\'s own code answered for %s: usually a rule of your host\'s server, or a page cache that does not say it answered. The same document is served correctly on a different address, which is how this was measured — so nothing is wrong with the plugin or with WordPress.', 'easy-mcp-ai' )
                    /* translators: %s: the name of the blocked discovery document, e.g. oauth-authorization-server. */
                    : __( 'Before an AI client can sign in, it has to read two small documents from this site\'s address. The request for %s got no reply at all, so a client cannot begin. The same document is served correctly on a different address, which is how this was measured — so nothing is wrong with the plugin or with WordPress. A firewall rule, a timeout or a DNS problem on that address are the usual causes.', 'easy-mcp-ai' ),
                $blocked[0]
            );
        }

        $intro = array() !== $answered
            ? __( 'Before an AI client can sign in, it has to read two small documents from this site\'s address. Something other than this site\'s own code is answering for them: usually a rule of your host\'s server, or a page cache that does not say it answered. The same documents are served correctly on a different address, which is how this was measured — so nothing is wrong with the plugin or with WordPress.', 'easy-mcp-ai' )
            : __( 'Before an AI client can sign in, it has to read two small documents from this site\'s address. Those requests got no reply at all, so a client cannot begin. The same documents are served correctly on a different address, which is how this was measured — so nothing is wrong with the plugin or with WordPress. A firewall rule, a timeout or a DNS problem on that address are the usual causes.', 'easy-mcp-ai' );

        return $intro . ' ' . __( 'Both documents are affected, so connecting will fail at the first step.', 'easy-mcp-ai' );
    }

    private static function probe( $url ): ?array {
        if ( ! function_exists( 'wp_remote_get' ) ) {
            return null;
        }

        $response = \wp_remote_get(
            $url,
            array(
                'timeout'     => self::TIMEOUT,
                'redirection' => 0,
                'limit_response_size' => self::MAX_BODY_BYTES,
                'sslverify'   => false,
            )
        );

        if ( \is_wp_error( $response ) ) {
            return null;
        }

        return array(
            'status'    => (int) \wp_remote_retrieve_response_code( $response ),
            'type'      => (string) \wp_remote_retrieve_header( $response, 'content-type' ),
            'body'      => (string) \wp_remote_retrieve_body( $response ),
            'location'  => (string) \wp_remote_retrieve_header( $response, 'location' ),
            'cache_hit' => self::is_cache_hit( $response ),
        );
    }

    private static function is_cache_hit( array $response ): bool {
        foreach ( self::CACHE_HIT_HEADERS as $header ) {
            $value = \wp_remote_retrieve_header( $response, $header );
            $words = preg_split( '/[\s,;]+/', strtoupper( is_array( $value ) ? implode( ',', $value ) : (string) $value ) );
            foreach ( (array) $words as $word ) {
                if ( 'HIT' === $word || 'REFRESHHIT' === $word || '_HIT' === substr( $word, -4 ) ) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function label() {
        return __( 'AI clients can read this site\'s sign-in details', 'easy-mcp-ai' );
    }

    private static function unknown( $reason, array $evidence = array() ) {
        return Diagnostic_Result::unknown( 'a10', Diagnostic_Result::TIER_BLOCKER, self::label(), $reason, $evidence );
    }

    private static function ksort_recursive( &$value ) {
        if ( ! is_array( $value ) ) {
            return;
        }

        foreach ( $value as &$child ) {
            self::ksort_recursive( $child );
        }
        unset( $child );

        if ( array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) {
            ksort( $value );
        }
    }
}
