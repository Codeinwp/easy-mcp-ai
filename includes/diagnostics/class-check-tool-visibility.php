<?php

namespace Easy_MCP_AI\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Check_Tool_Visibility {

    const ABILITIES_MIN_WP = '6.9';

    const LOW_VISIBILITY_RATIO = 0.25;

    public static function run( $registry = null ) {
        $registry = self::registry( $registry );
        $results  = self::run_with_definitions(
            self::tool_definitions( $registry ),
            self::off_names( $registry ),
            (array) \Easy_MCP_AI\Config::get( 'easy_mcp_ai_allowed_tool_patterns', array() )
        );
        $results[] = self::evaluate_override_names( self::override_names( $registry ) );
        return $results;
    }

    private static function off_names( $registry ) {
        if ( null === $registry ) {
            return (array) \Easy_MCP_AI\Config::get( 'easy_mcp_ai_disabled_tools', array() );
        }
        return \Easy_MCP_AI\Tools\Tool_State::off_names( $registry );
    }

    public static function run_with_definitions( array $defs, array $disabled, array $patterns, ?array $unseen = null ) {
        if ( empty( $defs ) ) {
            $reason = __( 'Could not read the list of registered tools on this request.', 'easy-mcp-ai' );

            return array(
                Diagnostic_Result::unknown( 'd1', Diagnostic_Result::TIER_BLOCKER, __( 'Every API token can see tools', 'easy-mcp-ai' ), $reason ),
                Diagnostic_Result::unknown( 'd2', Diagnostic_Result::TIER_WARNING, __( 'Token users can reach the tools they need', 'easy-mcp-ai' ), $reason ),
                Diagnostic_Result::unknown( 'd3', Diagnostic_Result::TIER_WARNING, __( 'Tool filter patterns match something', 'easy-mcp-ai' ), $reason ),
                Diagnostic_Result::unknown( 'd4', Diagnostic_Result::TIER_WARNING, __( 'All tool categories are available', 'easy-mcp-ai' ), $reason ),
                self::evaluate_grant_scopes( self::grant_rows() ),
                Diagnostic_Result::unknown( 'd6', Diagnostic_Result::TIER_WARNING, __( 'WordPress Abilities available', 'easy-mcp-ai' ), $reason ),
                Diagnostic_Result::unknown( 'd7', Diagnostic_Result::TIER_WARNING, __( 'Plugin ability schemas are client-compatible', 'easy-mcp-ai' ), $reason ),
            );
        }

        $unseen        = null === $unseen ? \Easy_MCP_AI\Compat\Unseen_Abilities::definitions() : $unseen;
        $with_defs     = array_merge( $defs, $unseen );
        $with_disabled = array_merge( $disabled, self::unseen_off( $unseen ) );

        $tokens    = self::token_visibility_rows( $defs, $disabled, $patterns, $unseen );
        $reachable = self::listable_definitions( $defs, $disabled, $patterns );
        $scan      = self::scan_ability_schemas( $reachable );

        $dead      = self::dead_patterns( $defs, $patterns );
        $dead_with = $unseen ? self::dead_patterns( $with_defs, $patterns ) : $dead;
        $off       = self::fully_disabled_categories( $defs, $disabled );
        $off_with  = $unseen ? self::fully_disabled_categories( $with_defs, $with_disabled ) : $off;

        return array(
            self::evaluate_token_visibility( $tokens ),
            self::evaluate_low_capability( $tokens ),
            self::evaluate_dead_patterns( array_values( array_intersect( $dead, $dead_with ) ), array_values( array_diff( $dead, $dead_with ) ) ),
            self::evaluate_disabled_categories( array_values( array_intersect( $off, $off_with ) ), array_values( array_unique( array_merge( array_diff( $off, $off_with ), array_diff( $off_with, $off ) ) ) ) ),
            self::evaluate_grant_scopes( self::grant_rows() ),
            self::evaluate_abilities(
                \get_bloginfo( 'version' ),
                self::count_abilities( $defs ),
                self::count_registered_abilities(),
                self::enabled_vendor_abilities_not_checked()
            ),
            self::evaluate_sanitizer(
                null === $scan ? array() : $scan['rewritten'],
                null === $scan ? array() : $scan['unrepairable'],
                null !== $scan,
                null === $scan ? null : $scan['scanned'],
                self::count_abilities( $defs ) - self::count_abilities( $reachable ),
                array_column( self::listable_definitions( $unseen, self::unseen_off( $unseen ), $patterns ), 'name' )
            ),
        );
    }

    private static function unseen_off( array $unseen ): array {
        return array_values( array_column( array_filter( $unseen, static function ( $def ) {
            return empty( $def['on'] );
        } ), 'name' ) );
    }

    private static function incomplete_note( array $tokens ): string {
        if ( array() === $tokens ) {
            return '';
        }
        return ' ' . sprintf(
            /* translators: 1: comma-separated token names, 2: comma-separated plugin names. */
            __( 'The tool counts of %1$s leave out the abilities of %2$s, which this plugin registers only on its own requests.', 'easy-mcp-ai' ),
            implode( ', ', $tokens ),
            implode( ', ', \Easy_MCP_AI\Compat\Vendor_Abilities::vendors() )
        );
    }

    private static function unseen_note( array $items ): string {
        if ( array() === $items ) {
            return '';
        }
        return ' ' . sprintf(
            /* translators: 1: comma-separated token names, patterns, categories or tool names, 2: comma-separated plugin names. */
            __( 'Not checked on this page: %1$s. The answer depends on the abilities of %2$s, which this plugin registers only on its own requests. Run the diagnostics again from the Easy MCP AI dashboard to check them.', 'easy-mcp-ai' ),
            implode( ', ', $items ),
            implode( ', ', \Easy_MCP_AI\Compat\Vendor_Abilities::vendors() )
        );
    }

    private static function listable_definitions( array $defs, array $disabled, array $patterns ): array {
        return array_values( array_filter( $defs, static function ( $def ) use ( $disabled, $patterns ) {
            $name = isset( $def['name'] ) ? (string) $def['name'] : '';
            if ( in_array( $name, $disabled, true ) ) {
                return false;
            }
            return empty( $patterns ) || self::matches_pattern_filter( $name, $patterns );
        } ) );
    }

    public static function scan_ability_schemas( array $defs ) {
        if ( ! class_exists( '\Easy_MCP_AI\MCP\Gemini_Safe_Schema' ) ) {
            return null;
        }

        $rewritten    = array();
        $unrepairable = array();
        $scanned      = 0;

        foreach ( $defs as $def ) {
            $name = isset( $def['name'] ) ? (string) $def['name'] : '';
            if ( '' === $name || 0 !== strpos( $name, 'wp_ability_' ) ) {
                continue;
            }
            $scanned++;

            if ( ! isset( $def['schema'] ) || ! is_array( $def['schema'] ) ) {
                continue;
            }

            try {
                $result = \Easy_MCP_AI\MCP\Gemini_Safe_Schema::sanitize( $def['schema'] );
            } catch ( \Throwable $e ) {
                continue;
            }

            $map = ( isset( $result['map'] ) && is_array( $result['map'] ) ) ? $result['map'] : array();
            if ( empty( $map ) ) {
                continue;
            }

            $rewritten[ $name ] = count( $map );

            if ( array() !== \Easy_MCP_AI\MCP\Gemini_Safe_Schema::unreachable_paths( $map ) ) {
                $unrepairable[] = $name;
            }
        }

        return array(
            'rewritten'    => $rewritten,
            'unrepairable' => array_values( array_unique( $unrepairable ) ),
            'scanned'      => $scanned,
        );
    }

    public static function resolve( array $defs, array $allowed, array $disabled, array $patterns, callable $can ) {
        $names = array_map( static function ( $d ) {
            return isset( $d['name'] ) ? (string) $d['name'] : '';
        }, $defs );
        $names = array_values( array_filter( $names ) );

        if ( empty( $names ) ) {
            return array( 'visible' => array(), 'zeroed_by' => null, 'eligible' => 0, 'missing_caps' => array() );
        }

        $surviving = array_values( array_filter( $names, static function ( $name ) use ( $allowed ) {
            return \Easy_MCP_AI\Auth\Permission_Guard::allowlist_permits( $allowed, $name );
        } ) );
        if ( empty( $surviving ) ) {
            return array( 'visible' => array(), 'zeroed_by' => 'token_allowlist', 'eligible' => 0, 'missing_caps' => array() );
        }

        if ( ! empty( $disabled ) ) {
            $surviving = array_values( array_filter( $surviving, static function ( $name ) use ( $disabled ) {
                return ! in_array( $name, $disabled, true );
            } ) );
            if ( empty( $surviving ) ) {
                return array( 'visible' => array(), 'zeroed_by' => 'disabled_tools', 'eligible' => 0, 'missing_caps' => array() );
            }
        }

        if ( ! empty( $patterns ) ) {
            $surviving = array_values( array_filter( $surviving, static function ( $name ) use ( $patterns ) {
                return self::matches_pattern_filter( $name, $patterns );
            } ) );
            if ( empty( $surviving ) ) {
                return array( 'visible' => array(), 'zeroed_by' => 'allowed_tool_patterns', 'eligible' => 0, 'missing_caps' => array() );
            }
        }

        $by_name = array();
        foreach ( $defs as $d ) {
            if ( isset( $d['name'] ) ) {
                $by_name[ (string) $d['name'] ] = $d;
            }
        }

        $eligible = count( $surviving );

        $missing_caps = array();

        $surviving = array_values( array_filter( $surviving, static function ( $name ) use ( $by_name, $can, &$missing_caps ) {
            if ( ! isset( $by_name[ $name ] ) ) {
                return true;
            }
            $def = $by_name[ $name ];
            $cap = self::effective_capability(
                isset( $def['category'] ) ? $def['category'] : '',
                isset( $def['capability'] ) ? $def['capability'] : ''
            );
            if ( ! $cap || (bool) call_user_func( $can, $cap ) ) {
                return true;
            }
            $missing_caps[ $cap ] = true;
            return false;
        } ) );

        $missing_caps = array_keys( $missing_caps );

        if ( empty( $surviving ) ) {
            return array( 'visible' => array(), 'zeroed_by' => 'capability', 'eligible' => $eligible, 'missing_caps' => $missing_caps );
        }

        return array( 'visible' => $surviving, 'zeroed_by' => null, 'eligible' => $eligible, 'missing_caps' => $missing_caps );
    }

    public static function evaluate_token_visibility( $tokens ) {
        $label = __( 'Every API token can see tools', 'easy-mcp-ai' );

        if ( ! is_array( $tokens ) ) {
            return Diagnostic_Result::unknown( 'd1', Diagnostic_Result::TIER_BLOCKER, $label, __( 'Could not read the API tokens.', 'easy-mcp-ai' ) );
        }

        $blind       = array();
        $not_checked = array();
        $incomplete  = array();

        foreach ( $tokens as $t ) {
            $name    = isset( $t['name'] ) ? (string) $t['name'] : __( 'unnamed', 'easy-mcp-ai' );
            $visible = (int) ( isset( $t['visible'] ) ? $t['visible'] : 0 );
            $with    = (int) ( isset( $t['visible_with'] ) ? $t['visible_with'] : $visible );
            if ( 0 === $visible && $with > 0 ) {
                $not_checked[] = $name;
            } elseif ( 0 === $visible ) {
                $blind[] = $t;
            } elseif ( $with !== $visible || (int) ( isset( $t['total_with'] ) ? $t['total_with'] : ( $t['total'] ?? 0 ) ) !== (int) ( $t['total'] ?? 0 ) ) {
                $incomplete[] = $name;
            }
        }

        if ( empty( $blind ) && array() !== $not_checked ) {
            return Diagnostic_Result::unknown(
                'd1',
                Diagnostic_Result::TIER_INFO,
                $label,
                trim( self::unseen_note( $not_checked ) . self::incomplete_note( $incomplete ) ),
                array( 'tokens' => $tokens, 'not_checked' => $not_checked, 'incomplete_counts' => $incomplete )
            );
        }

        if ( empty( $blind ) ) {
            return Diagnostic_Result::pass(
                'd1',
                Diagnostic_Result::TIER_BLOCKER,
                $label,
                empty( $tokens ) ? __( 'No API tokens exist yet, so there was nothing to check.', 'easy-mcp-ai' ) : self::describe_counts( $tokens ) . self::incomplete_note( $incomplete ),
                array( 'tokens' => $tokens, 'not_checked' => array(), 'incomplete_counts' => $incomplete )
            );
        }

        $lines = array();
        foreach ( $blind as $t ) {
            $lines[] = sprintf(
                /* translators: 1: token name, 2: WordPress user, 3: explanation of which filter hid the tools. */
                __( '"%1$s" (user %2$s) sees no tools — %3$s', 'easy-mcp-ai' ),
                isset( $t['name'] ) ? $t['name'] : __( 'unnamed', 'easy-mcp-ai' ),
                isset( $t['user'] ) ? $t['user'] : '?',
                self::stage_explanation( isset( $t['zeroed_by'] ) ? $t['zeroed_by'] : null )
            );
        }

        return Diagnostic_Result::fail(
            'd1',
            Diagnostic_Result::TIER_BLOCKER,
            $label,
            implode( ' ', $lines ) . self::unseen_note( $not_checked ),
            self::stage_fix( isset( $blind[0]['zeroed_by'] ) ? $blind[0]['zeroed_by'] : null ),
            array( 'tokens' => $tokens, 'not_checked' => $not_checked, 'incomplete_counts' => $incomplete )
        );
    }

    public static function evaluate_low_capability( $tokens ) {
        $label   = __( 'Token users can reach the tools they need', 'easy-mcp-ai' );

        if ( ! is_array( $tokens ) ) {
            return Diagnostic_Result::unknown( 'd2', Diagnostic_Result::TIER_WARNING, $label, __( 'Could not read the API tokens.', 'easy-mcp-ai' ) );
        }

        $limited     = array();
        $not_checked = array();
        $incomplete  = array();
        $is_limited  = static function ( int $visible, int $eligible ): bool {
            return $visible > 0 && $eligible > 0 && ( $visible / $eligible ) < self::LOW_VISIBILITY_RATIO;
        };

        foreach ( $tokens as $t ) {
            $visible = (int) ( isset( $t['visible'] ) ? $t['visible'] : 0 );

            if ( ! isset( $t['eligible'] ) ) {
                continue;
            }
            $eligible = (int) $t['eligible'];

            $visible_with  = (int) ( isset( $t['visible_with'] ) ? $t['visible_with'] : $visible );
            $eligible_with = (int) ( isset( $t['eligible_with'] ) ? $t['eligible_with'] : $eligible );
            if ( $is_limited( $visible, $eligible ) !== $is_limited( $visible_with, $eligible_with ) ) {
                $not_checked[] = isset( $t['name'] ) ? (string) $t['name'] : __( 'unnamed', 'easy-mcp-ai' );
                continue;
            }
            if ( $visible_with !== $visible || $eligible_with !== $eligible ) {
                $incomplete[] = isset( $t['name'] ) ? (string) $t['name'] : __( 'unnamed', 'easy-mcp-ai' );
            }

            if ( $is_limited( $visible, $eligible ) ) {
                $limited[] = sprintf(
                    '%s (%d/%d%s)',
                    isset( $t['name'] ) ? $t['name'] : __( 'unnamed', 'easy-mcp-ai' ),
                    $visible,
                    $eligible,
                    ! empty( $t['missing_caps'] ) ? '; ' . implode( ', ', (array) $t['missing_caps'] ) : ''
                );
            }
        }

        if ( ! empty( $limited ) ) {
            return Diagnostic_Result::warn(
                'd2',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %s: token names with visible/total counts and missing capabilities. */
                    __( 'These tokens reach only a small part of the tool set because of their WordPress user\'s role: %s.', 'easy-mcp-ai' ),
                    implode( '; ', $limited )
                ) . self::unseen_note( $not_checked ) . self::incomplete_note( $incomplete ),
                __( 'Assign the token to a user with a higher role, or lower the minimum capability for External Data tools under Easy MCP AI → Settings → Advanced.', 'easy-mcp-ai' ),
                array( 'limited_tokens' => $limited, 'not_checked' => $not_checked, 'incomplete_counts' => $incomplete )
            );
        }

        if ( array() !== $not_checked ) {
            return Diagnostic_Result::unknown(
                'd2',
                Diagnostic_Result::TIER_INFO,
                $label,
                trim( self::unseen_note( $not_checked ) ),
                array( 'limited_tokens' => array(), 'not_checked' => $not_checked, 'incomplete_counts' => $incomplete )
            );
        }

        return Diagnostic_Result::pass(
            'd2',
            Diagnostic_Result::TIER_WARNING,
            $label,
            empty( $tokens ) ? __( 'No API tokens exist yet, so there was nothing to check.', 'easy-mcp-ai' ) : trim( self::incomplete_note( $incomplete ) ),
            array( 'limited_tokens' => array(), 'not_checked' => array(), 'incomplete_counts' => $incomplete )
        );
    }

    public static function evaluate_dead_patterns( array $dead, array $not_checked = array() ) {
        $label = __( 'Tool filter patterns match something', 'easy-mcp-ai' );

        if ( ! empty( $dead ) ) {
            return Diagnostic_Result::warn(
                'd3',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %s: comma-separated glob patterns. */
                    __( 'These tool filter patterns match no tool at all: %s. A pattern that matches nothing hides tools without any warning.', 'easy-mcp-ai' ),
                    implode( ', ', $dead )
                ) . self::unseen_note( $not_checked ),
                __( 'Correct or remove the pattern in the allowed tool patterns setting (the easy_mcp_ai_allowed_tool_patterns option or EASY_MCP_AI_ALLOWED_TOOL_PATTERNS).', 'easy-mcp-ai' ),
                array( 'dead_patterns' => $dead, 'not_checked' => $not_checked )
            );
        }

        if ( array() !== $not_checked ) {
            return Diagnostic_Result::unknown( 'd3', Diagnostic_Result::TIER_INFO, $label, trim( self::unseen_note( $not_checked ) ), array( 'dead_patterns' => array(), 'not_checked' => $not_checked ) );
        }

        return Diagnostic_Result::pass( 'd3', Diagnostic_Result::TIER_WARNING, $label, '', array( 'dead_patterns' => array(), 'not_checked' => array() ) );
    }

    public static function evaluate_override_names( $status ): Diagnostic_Result {
        $label = __( 'Every tool EASY_MCP_AI_TOOLS names exists', 'easy-mcp-ai' );

        if ( null === $status ) {
            return Diagnostic_Result::unknown( 'd8', Diagnostic_Result::TIER_WARNING, $label, __( 'Could not read the list of tools this plugin ships.', 'easy-mcp-ai' ) );
        }
        if ( '' === $status['source'] ) {
            return Diagnostic_Result::pass( 'd8', Diagnostic_Result::TIER_WARNING, $label, __( 'EASY_MCP_AI_TOOLS is not set.', 'easy-mcp-ai' ), $status );
        }
        if ( 0 === $status['named'] ) {
            return Diagnostic_Result::pass( 'd8', Diagnostic_Result::TIER_WARNING, $label, __( 'EASY_MCP_AI_TOOLS names no tool.', 'easy-mcp-ai' ), $status );
        }

        $where = 'environment' === $status['source']
            ? __( 'the EASY_MCP_AI_TOOLS environment variable', 'easy-mcp-ai' )
            : __( 'the EASY_MCP_AI_TOOLS constant in wp-config.php', 'easy-mcp-ai' );

        $abilities = '';
        if ( ! empty( $status['abilities'] ) ) {
            $abilities = sprintf(
                /* translators: %s: comma-separated ability tool names. */
                __( 'These ability tools are not registered on this site now: %s. That is expected while the plugin that provides the ability, or a plugin that ability needs, is inactive; otherwise the name is misspelled.', 'easy-mcp-ai' ),
                implode( ', ', $status['abilities'] )
            );
        }

        if ( ! empty( $status['not_checked'] ) ) {
            $not_checked = sprintf(
                /* translators: %s: comma-separated ability tool names. */
                __( 'Not checked on this page: %s. This plugin registers these abilities only on its own requests, so whether they exist shows only there.', 'easy-mcp-ai' ),
                implode( ', ', $status['not_checked'] )
            );
            $abilities = '' === $abilities ? $not_checked : $abilities . ' ' . $not_checked;
        }

        if ( ! empty( $status['unknown'] ) ) {
            $detail = sprintf(
                /* translators: 1: where EASY_MCP_AI_TOOLS is set, 2: comma-separated tool names. */
                __( 'These names in %1$s match no tool: %2$s. A name that matches no tool switches nothing, so the tool you meant is on or off exactly as if the entry were not there.', 'easy-mcp-ai' ),
                $where,
                implode( ', ', $status['unknown'] )
            );
            return Diagnostic_Result::warn(
                'd8',
                Diagnostic_Result::TIER_WARNING,
                $label,
                '' === $abilities ? $detail : $detail . ' ' . $abilities,
                sprintf(
                    /* translators: %s: where EASY_MCP_AI_TOOLS is set. */
                    __( 'Correct the names in %s. Tool names are exact and lower case, for example wp_delete_post.', 'easy-mcp-ai' ),
                    $where
                ),
                $status
            );
        }

        if ( empty( $status['abilities'] ) && '' !== $abilities ) {
            return Diagnostic_Result::unknown( 'd8', Diagnostic_Result::TIER_INFO, $label, $abilities, $status );
        }

        if ( '' !== $abilities ) {
            return Diagnostic_Result::warn(
                'd8',
                Diagnostic_Result::TIER_INFO,
                $label,
                $abilities,
                sprintf(
                    /* translators: %s: where EASY_MCP_AI_TOOLS is set. */
                    __( 'If the plugin and what the ability needs are active, correct the name in %s: an ability tool is named wp_ability_ followed by the ability, as the Tools screen lists it.', 'easy-mcp-ai' ),
                    $where
                ),
                $status
            );
        }

        return Diagnostic_Result::pass(
            'd8',
            Diagnostic_Result::TIER_WARNING,
            $label,
            sprintf(
                /* translators: %d: number of tool names EASY_MCP_AI_TOOLS lists. */
                _n( 'The %d name it lists is a tool.', 'All %d names it lists are tools.', $status['named'], 'easy-mcp-ai' ),
                $status['named']
            ),
            $status
        );
    }

    public static function evaluate_disabled_categories( array $categories, array $not_checked = array() ) {
        $label = __( 'All tool categories are available', 'easy-mcp-ai' );

        if ( ! empty( $categories ) ) {
            return Diagnostic_Result::pass(
                'd4',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %s: comma-separated tool category names. */
                    __( 'Every tool is switched off in: %s. If an AI client cannot do something in these areas, this is why.', 'easy-mcp-ai' ),
                    implode( ', ', $categories )
                ) . self::unseen_note( $not_checked ),
                array( 'disabled_categories' => $categories, 'not_checked' => $not_checked )
            );
        }

        if ( array() !== $not_checked ) {
            return Diagnostic_Result::unknown( 'd4', Diagnostic_Result::TIER_INFO, $label, trim( self::unseen_note( $not_checked ) ), array( 'disabled_categories' => array(), 'not_checked' => $not_checked ) );
        }

        return Diagnostic_Result::pass( 'd4', Diagnostic_Result::TIER_WARNING, $label, '', array( 'disabled_categories' => array(), 'not_checked' => array() ) );
    }

    public static function evaluate_grant_scopes( $grants ) {
        $label = __( 'Approved clients have usable permissions', 'easy-mcp-ai' );

        if ( ! is_array( $grants ) ) {
            return Diagnostic_Result::unknown( 'd5', Diagnostic_Result::TIER_WARNING, $label, __( 'Could not read the approved clients.', 'easy-mcp-ai' ) );
        }

        $empty       = array();
        $not_checked = array();

        foreach ( $grants as $g ) {
            if ( 0 === (int) ( isset( $g['tools'] ) ? $g['tools'] : 0 ) ) {
                $client = isset( $g['client'] ) ? (string) $g['client'] : __( 'unnamed client', 'easy-mcp-ai' );
                if ( ! empty( $g['not_checked'] ) ) {
                    $not_checked[] = $client;
                } else {
                    $empty[] = $client;
                }
            }
        }

        $scope = ! empty( $grants[0]['truncated'] )
            ? ' ' . sprintf(
                /* translators: %d: number of approved clients examined. */
                __( '(Only the first %d approved clients were checked.)', 'easy-mcp-ai' ),
                self::GRANT_SCAN_LIMIT
            )
            : '';

        $unseen = array() === $not_checked ? '' : ' ' . sprintf(
            /* translators: 1: comma-separated OAuth client names, 2: comma-separated plugin names. */
            __( 'Not checked on this page: %1$s. Their permissions name abilities of %2$s, which this plugin registers only on its own requests, so what they reach shows only there.', 'easy-mcp-ai' ),
            implode( ', ', $not_checked ),
            implode( ', ', \Easy_MCP_AI\Compat\Vendor_Abilities::vendors() )
        );
        $evidence = array(
            'empty_grants' => $empty,
            'not_checked'  => $not_checked,
        );

        if ( ! empty( $empty ) ) {
            return Diagnostic_Result::warn(
                'd5',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %s: comma-separated OAuth client names. */
                    __( 'These approved clients were granted permissions that resolve to no tools: %s. When they sign in they will see an empty tool list.', 'easy-mcp-ai' ),
                    implode( ', ', $empty )
                ) . $unseen . $scope,
                __( 'Disconnect the client and reconnect it, approving broader permissions on the consent screen.', 'easy-mcp-ai' ),
                $evidence
            );
        }

        if ( array() !== $not_checked ) {
            return Diagnostic_Result::unknown( 'd5', Diagnostic_Result::TIER_INFO, $label, trim( $unseen . $scope ), $evidence );
        }

        return Diagnostic_Result::pass( 'd5', Diagnostic_Result::TIER_WARNING, $label, trim( $scope ), $evidence );
    }

    public static function evaluate_abilities( $wp_version, $ability_count, $registered_in_wp = null, $not_checked = array() ) {
        $label    = __( 'WordPress Abilities available', 'easy-mcp-ai' );
        $evidence = array(
            'wp_version'       => (string) $wp_version,
            'abilities'        => (int) $ability_count,
            'registered_in_wp' => $registered_in_wp,
            'not_checked'      => array_values( array_filter( array_map( 'strval', (array) $not_checked ) ) ),
        );

        if ( version_compare( (string) $wp_version, self::ABILITIES_MIN_WP, '<' ) ) {
            return Diagnostic_Result::warn(
                'd6',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: 1: current WordPress version, 2: minimum required version. */
                    __( 'This site runs WordPress %1$s. Abilities published by other plugins only become available as MCP tools on WordPress %2$s and later.', 'easy-mcp-ai' ),
                    (string) $wp_version,
                    self::ABILITIES_MIN_WP
                ),
                __( 'Update WordPress to make plugin abilities available to your AI client.', 'easy-mcp-ai' ),
                $evidence
            );
        }

        if ( $evidence['not_checked'] ) {
            $not_checked = $evidence['not_checked'];
            $n           = count( $not_checked );
            $vendors     = array_unique(
                array_filter(
                    array_map(
                        static function ( $slug ) {
                            return \Easy_MCP_AI\Compat\Vendor_Abilities::vendor_of( (string) strstr( $slug, '/', true ) );
                        },
                        $not_checked
                    )
                )
            );
            return Diagnostic_Result::unknown(
                'd6',
                Diagnostic_Result::TIER_INFO,
                $label,
                sprintf(
                    /* translators: 1: number of abilities, 2: comma-separated plugin names, 3: comma-separated ability slugs, 4: what to do next. */
                    \_n(
                        '%1$d ability from %2$s is switched on but could not be checked here, because it is registered only on requests this plugin serves: %3$s. %4$s',
                        '%1$d abilities from %2$s are switched on but could not be checked here, because they are registered only on requests this plugin serves: %3$s. %4$s',
                        $n,
                        'easy-mcp-ai'
                    ),
                    $n,
                    implode( ', ', $vendors ),
                    implode( ', ', $not_checked ),
                    __( 'Run the diagnostics again from the Easy MCP AI dashboard to check them.', 'easy-mcp-ai' )
                ),
                $evidence
            );
        }

        if ( 0 === (int) $ability_count ) {
            if ( is_int( $registered_in_wp ) && $registered_in_wp > 0 ) {
                return Diagnostic_Result::pass(
                    'd6',
                    Diagnostic_Result::TIER_WARNING,
                    $label,
                    sprintf(
                        /* translators: 1: "1 ability" or "N abilities", 2: nothing — the count is already inside %1$s. */
                        __( '%1$s available on this site. None are switched on, which is the default — abilities are opt-in under Easy MCP AI → Tools.', 'easy-mcp-ai' ),
                        sprintf(
                            /* translators: %d: number of abilities registered in WordPress. */
                            \_n( '%d ability is', '%d abilities are', (int) $registered_in_wp, 'easy-mcp-ai' ),
                            (int) $registered_in_wp
                        )
                    ),
                    $evidence
                );
            }

            return Diagnostic_Result::pass(
                'd6',
                Diagnostic_Result::TIER_WARNING,
                $label,
                __( 'Supported, but no installed plugin publishes any abilities yet. Nothing is wrong.', 'easy-mcp-ai' ),
                $evidence
            );
        }

        return Diagnostic_Result::pass(
            'd6',
            Diagnostic_Result::TIER_WARNING,
            $label,
            sprintf(
                /* translators: %d: number of registered abilities. */
                __( '%d abilities registered.', 'easy-mcp-ai' ),
                (int) $ability_count
            ),
            $evidence
        );
    }

    public static function evaluate_sanitizer( array $rewritten, array $unrepairable, $sanitizer_available = true, $scanned_count = null, int $switched_off_count = 0, array $not_checked = array() ): Diagnostic_Result {
        $label = __( 'Plugin ability schemas are client-compatible', 'easy-mcp-ai' );
        $note  = self::unseen_note( $not_checked );

        if ( ! $sanitizer_available ) {
            return Diagnostic_Result::unknown(
                'd7',
                Diagnostic_Result::TIER_WARNING,
                $label,
                __( 'Could not verify — the schema compatibility component is not available on this request.', 'easy-mcp-ai' )
            );
        }

        if ( ! empty( $unrepairable ) ) {
            return Diagnostic_Result::warn(
                'd7',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %s: comma-separated ability names. */
                    __( 'These plugin abilities have an input this plugin reformats for AI clients and cannot convert back: %s. A call can reach the ability with the reformatted value and be refused. The rest of the tool list is not affected.', 'easy-mcp-ai' ),
                    implode( ', ', $unrepairable )
                ) . $note,
                __( 'Report the ability names above to the plugin that provides them. Until it changes, switch the affected tools off on the Tools screen if their calls fail.', 'easy-mcp-ai' ),
                array( 'unrepairable' => $unrepairable, 'rewritten' => $rewritten, 'not_checked' => $not_checked )
            );
        }

        if ( array() !== $not_checked ) {
            return Diagnostic_Result::unknown(
                'd7',
                Diagnostic_Result::TIER_INFO,
                $label,
                trim( $note ),
                array( 'rewritten' => $rewritten, 'unrepairable' => array(), 'not_checked' => $not_checked )
            );
        }

        if ( ! empty( $rewritten ) ) {
            return Diagnostic_Result::pass(
                'd7',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %d: number of abilities adjusted automatically. */
                    __( '%d plugin ability schema(s) are adjusted automatically for client compatibility. No action needed.', 'easy-mcp-ai' ),
                    count( $rewritten )
                ),
                array( 'rewritten' => $rewritten )
            );
        }

        if ( null !== $scanned_count && 0 === (int) $scanned_count && $switched_off_count > 0 ) {
            return Diagnostic_Result::pass(
                'd7',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %d: number of plugin abilities. */
                    _n(
                        '%d plugin ability is registered but switched off or outside the allowed tool patterns, so no AI client receives its tool description. Nothing to check.',
                        '%d plugin abilities are registered but switched off or outside the allowed tool patterns, so no AI client receives their tool descriptions. Nothing to check.',
                        $switched_off_count,
                        'easy-mcp-ai'
                    ),
                    $switched_off_count
                ),
                array( 'rewritten' => array(), 'unrepairable' => array(), 'switched_off' => $switched_off_count )
            );
        }

        if ( null !== $scanned_count && 0 === (int) $scanned_count ) {
            return Diagnostic_Result::pass(
                'd7',
                Diagnostic_Result::TIER_WARNING,
                $label,
                __( 'No plugin abilities are registered, so there was nothing to check.', 'easy-mcp-ai' ),
                array( 'rewritten' => array(), 'unrepairable' => array() )
            );
        }

        return Diagnostic_Result::pass( 'd7', Diagnostic_Result::TIER_WARNING, $label, '', array( 'rewritten' => array(), 'unrepairable' => array() ) );
    }

    private static function matches_pattern_filter( $name, array $patterns ) {
        foreach ( $patterns as $pattern ) {
            $pattern = trim( (string) $pattern );
            if ( '' === $pattern ) {
                continue;
            }
            if ( false === strpos( $pattern, '*' ) && false === strpos( $pattern, '?' ) ) {
                $pattern = '*' . $pattern . '*';
            }
            if ( fnmatch( $pattern, $name ) ) {
                return true;
            }
        }
        return false;
    }

    private static function effective_capability( $category, $default_cap ) {
        if ( class_exists( '\Easy_MCP_AI\MCP\Server' ) ) {
            return \Easy_MCP_AI\MCP\Server::effective_required_capability( $category, $default_cap );
        }
        return $default_cap;
    }

    private static function stage_explanation( $stage ) {
        switch ( $stage ) {
            case 'token_allowlist':
                return __( 'the token is limited to tools that do not exist or are not registered.', 'easy-mcp-ai' );
            case 'disabled_tools':
                return __( 'every tool it is allowed to use has been switched off in Settings.', 'easy-mcp-ai' );
            case 'allowed_tool_patterns':
                return __( 'the tool filter patterns in Settings exclude all of them.', 'easy-mcp-ai' );
            case 'capability':
                return __( 'the WordPress user this token belongs to does not have permission for any of them.', 'easy-mcp-ai' );
            default:
                return __( 'no tools are registered.', 'easy-mcp-ai' );
        }
    }

    private static function stage_fix( $stage ) {
        switch ( $stage ) {
            case 'token_allowlist':
                return __( 'Edit the token under Easy MCP AI → Connections → API tokens and widen the tools it may use.', 'easy-mcp-ai' );
            case 'disabled_tools':
                return __( 'Switch on the tools you need under Easy MCP AI → Tools.', 'easy-mcp-ai' );
            case 'allowed_tool_patterns':
                return __( 'Correct or clear the allowed tool patterns setting (the easy_mcp_ai_allowed_tool_patterns option or EASY_MCP_AI_ALLOWED_TOOL_PATTERNS).', 'easy-mcp-ai' );
            case 'capability':
                return __( 'Assign the token to a WordPress user whose role permits these actions — an Editor or Administrator for most tools.', 'easy-mcp-ai' );
            default:
                return __( 'Check that the plugin is fully activated.', 'easy-mcp-ai' );
        }
    }

    private static function registry( $registry ) {
        if ( null !== $registry ) {
            return $registry;
        }
        if ( ! class_exists( '\Easy_MCP_AI\Tools\Tool_Registry' ) ) {
            return null;
        }
        $registry = new \Easy_MCP_AI\Tools\Tool_Registry();
        if ( method_exists( $registry, 'auto_discover' ) ) {
            $registry->auto_discover();
        }
        return $registry;
    }

    private static function tool_definitions( $registry ) {
        if ( null === $registry || ! method_exists( $registry, 'get_all_definitions' ) ) {
            return array();
        }

        $defs = array();
        foreach ( (array) $registry->get_all_definitions() as $definition ) {
            $name = isset( $definition['name'] ) ? (string) $definition['name'] : '';
            if ( '' === $name ) {
                continue;
            }
            $record = method_exists( $registry, 'get_tool' ) ? \Easy_MCP_AI\Tools\Tool_Registry::record_from( $registry, $name ) : null;
            $access = null === $record ? null : \Easy_MCP_AI\Tools\Tool_Registry::access_from( $registry, $name );
            $defs[] = array(
                'name'       => $name,
                'category'   => null === $record ? '' : $record['category'],
                'capability' => null === $access ? '' : $access['capability'],
                'schema'     => ( isset( $definition['inputSchema'] ) && is_array( $definition['inputSchema'] ) ) ? $definition['inputSchema'] : null,
            );
        }

        return $defs;
    }

    const TOKEN_SCAN_LIMIT = 50;

    public static function decode_allowed_tools( $json ) {
        $decoded = json_decode( (string) $json, true );
        return is_array( $decoded ) ? $decoded : array();
    }

    private static function token_visibility_rows( array $defs, array $disabled, array $patterns, array $unseen = array() ) {
        $wpdb = self::wpdb( 'get_results' );
        if ( null === $wpdb || empty( $defs ) ) {
            return null;
        }

        $table = $wpdb->prefix . 'easy_mcp_ai_tokens';
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table; diagnostics must read live state.
        $rows = $wpdb->get_results(
            "SELECT * FROM `{$table}` WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP()) ORDER BY id",
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if ( ! is_array( $rows ) ) {
            return null;
        }

        $now  = time();
        $rows = array_values( array_filter( $rows, static function ( $row ) use ( $now ) {
            return is_array( $row ) && null === \Easy_MCP_AI\Auth\Usable_Credentials::key_refusal( $row, $now );
        } ) );

        $truncated = count( $rows ) > self::TOKEN_SCAN_LIMIT;
        if ( $truncated ) {
            $rows = array_slice( $rows, 0, self::TOKEN_SCAN_LIMIT );
        }

        $out = array();
        foreach ( $rows as $row ) {
            $user_id = (int) ( isset( $row['wp_user_id'] ) ? $row['wp_user_id'] : 0 );
            $allowed = self::decode_allowed_tools( isset( $row['allowed_tools'] ) ? $row['allowed_tools'] : '' );

            $resolved = self::resolve(
                $defs,
                $allowed,
                $disabled,
                $patterns,
                static function ( $cap ) use ( $user_id ) {
                    return \user_can( $user_id, $cap );
                }
            );

            $with = $resolved;
            if ( array() !== $unseen ) {
                $with = self::resolve(
                    array_merge( $defs, $unseen ),
                    $allowed,
                    array_merge( $disabled, self::unseen_off( $unseen ) ),
                    $patterns,
                    static function ( $cap ) use ( $user_id ) {
                        return \user_can( $user_id, $cap );
                    }
                );
            }

            $stage = 0 === count( $resolved['visible'] ) && 0 === count( $with['visible'] ) ? $with : $resolved;

            $user = \get_userdata( $user_id );
            $out[] = array(
                'name'         => isset( $row['name'] ) ? (string) $row['name'] : '',
                'user'         => ( $user && isset( $user->user_login ) ) ? $user->user_login : (string) $user_id,
                'visible'      => count( $resolved['visible'] ),
                'eligible'     => isset( $resolved['eligible'] ) ? (int) $resolved['eligible'] : 0,
                'total'        => count( $defs ),
                'zeroed_by'    => $stage['zeroed_by'],
                'missing_caps' => isset( $stage['missing_caps'] ) ? (array) $stage['missing_caps'] : array(),
                'truncated'    => $truncated,
                'visible_with'  => count( $with['visible'] ),
                'eligible_with' => isset( $with['eligible'] ) ? (int) $with['eligible'] : 0,
                'total_with'    => count( $defs ) + count( $unseen ),
            );
        }

        return $out;
    }

    private static function dead_patterns( array $defs, array $patterns ) {
        if ( empty( $patterns ) || empty( $defs ) ) {
            return array();
        }

        $dead = array();
        foreach ( $patterns as $pattern ) {
            if ( '' === trim( (string) $pattern ) ) {
                continue;
            }
            $matched = false;
            foreach ( $defs as $def ) {
                if ( self::matches_pattern_filter( (string) $def['name'], array( $pattern ) ) ) {
                    $matched = true;
                    break;
                }
            }
            if ( ! $matched ) {
                $dead[] = (string) $pattern;
            }
        }

        return $dead;
    }

    private static function override_names( $registry ) {
        return self::classify_override_names(
            \Easy_MCP_AI\Tools\Tool_State::override_source(),
            array_keys( \Easy_MCP_AI\Tools\Tool_State::overrides() ),
            static function () use ( $registry ) {
                return self::known_tool_names( $registry );
            }
        );
    }

    public static function classify_override_names( $source, array $named, callable $known ) {
        $named  = array_map( 'strval', $named );
        $status = array(
            'source'    => (string) $source,
            'named'     => count( $named ),
            'unknown'     => array(),
            'abilities'   => array(),
            'not_checked' => array(),
        );
        if ( empty( $named ) ) {
            return $status;
        }

        $known = $known();
        if ( empty( $known ) ) {
            return null;
        }
        foreach ( $named as $name ) {
            if ( isset( $known[ $name ] ) ) {
                continue;
            }
            if ( \Easy_MCP_AI\Compat\Unseen_Abilities::is_tool( $name ) ) {
                $status['not_checked'][] = $name;
            } else {
                $status[ 0 === strpos( $name, 'wp_ability_' ) ? 'abilities' : 'unknown' ][] = $name;
            }
        }
        sort( $status['unknown'] );
        sort( $status['abilities'] );
        sort( $status['not_checked'] );
        return $status;
    }

    private static function known_tool_names( $registry ) {
        $catalogue = new \Easy_MCP_AI\Tools\Tool_Registry();
        $catalogue->auto_discover( true, \Easy_MCP_AI\Tools\Tool_Directories::all() );
        $names = (array) $catalogue->get_all_tool_names();
        if ( empty( $names ) ) {
            return array();
        }
        $names[] = \Easy_MCP_AI\Tools\Feedback\Send_Feedback::NAME;
        if ( null !== $registry && method_exists( $registry, 'get_all_tool_names' ) ) {
            $names = array_merge( $names, (array) $registry->get_all_tool_names() );
        }
        if ( function_exists( 'wp_get_abilities' ) ) {
            $abilities = \wp_get_abilities();
            $abilities = is_array( $abilities ) ? \Easy_MCP_AI\Tools\Excluded_Abilities::without( $abilities ) : array();
            foreach ( array_keys( $abilities ) as $slug ) {
                $names[] = \Easy_MCP_AI\Tools\Dynamic_Tool_Registrar::build_tool_name( (string) $slug );
            }
        }
        return array_fill_keys( array_map( 'strval', $names ), true );
    }

    private static function fully_disabled_categories( array $defs, array $disabled ) {
        if ( empty( $disabled ) || empty( $defs ) ) {
            return array();
        }

        $by_category = array();
        foreach ( $defs as $def ) {
            $category = (string) $def['category'];
            if ( '' === $category ) {
                continue;
            }
            if ( ! isset( $by_category[ $category ] ) ) {
                $by_category[ $category ] = array( 'total' => 0, 'off' => 0 );
            }
            $by_category[ $category ]['total']++;
            if ( in_array( $def['name'], $disabled, true ) ) {
                $by_category[ $category ]['off']++;
            }
        }

        $fully_off = array();
        foreach ( $by_category as $category => $counts ) {
            if ( $counts['total'] > 0 && $counts['total'] === $counts['off'] ) {
                $fully_off[] = $category;
            }
        }

        return $fully_off;
    }

    const GRANT_SCAN_LIMIT = 50;

    private static function grant_rows() {
        $wpdb = self::wpdb( 'get_results' );
        if ( null === $wpdb ) {
            return null;
        }

        if ( ! class_exists( '\Easy_MCP_AI\OAuth\Scope_Map' ) ) {
            return null;
        }

        $consents = $wpdb->prefix . 'easy_mcp_ai_oauth_consents';
        $clients  = $wpdb->prefix . 'easy_mcp_ai_oauth_clients';
        $probe_limit = self::GRANT_SCAN_LIMIT + 1;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned tables; diagnostics must read live state.
        $rows = $wpdb->get_results(
            "SELECT c.client_name AS client_name, s.scope AS scope
             FROM `{$consents}` s LEFT JOIN `{$clients}` c ON c.client_id = s.client_id
             ORDER BY s.id
             LIMIT {$probe_limit}",
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if ( ! is_array( $rows ) ) {
            return null;
        }

        $truncated = count( $rows ) > self::GRANT_SCAN_LIMIT;
        if ( $truncated ) {
            $rows = array_slice( $rows, 0, self::GRANT_SCAN_LIMIT );
        }

        $out = array();
        foreach ( $rows as $row ) {
            $scope = (string) ( isset( $row['scope'] ) ? $row['scope'] : '' );
            $tools = \Easy_MCP_AI\OAuth\Scope_Map::resolve_allowed_tools( $scope );
            $count = is_array( $tools ) ? count( $tools ) : 0;
            $out[] = array(
                'client'      => isset( $row['client_name'] ) ? (string) $row['client_name'] : '',
                'tools'       => $count,
                'truncated'   => $truncated,
                'not_checked' => 0 === $count && array() !== \Easy_MCP_AI\Compat\Unseen_Abilities::in_scope( $scope ),
            );
        }

        return $out;
    }

    private static function count_registered_abilities() {
        if ( ! function_exists( 'wp_get_abilities' ) ) {
            return null;
        }
        $abilities = \wp_get_abilities();
        return is_array( $abilities ) ? count( \Easy_MCP_AI\Tools\Excluded_Abilities::without( $abilities ) ) : null;
    }

    private static function enabled_vendor_abilities_not_checked() {
        if ( ! function_exists( 'wp_get_abilities' ) ) {
            return array();
        }
        $enabled    = \get_option( 'easy_mcp_ai_enabled_abilities', array() );
        $registered = \wp_get_abilities();
        if ( ! is_array( $enabled ) || ! is_array( $registered ) ) {
            return array();
        }
        $skipped = array();
        foreach ( $enabled as $slug ) {
            $slug = (string) $slug;
            if ( '' !== $slug && ! isset( $registered[ $slug ] ) && \Easy_MCP_AI\Compat\Unseen_Abilities::is_slug( $slug ) ) {
                $skipped[] = $slug;
            }
        }
        return $skipped;
    }

    private static function count_abilities( array $defs ) {
        $count = 0;
        foreach ( $defs as $def ) {
            if ( 0 === strpos( (string) $def['name'], 'wp_ability_' ) ) {
                $count++;
            }
        }
        return $count;
    }

    private static function wpdb( $method = 'get_var' ) {
        global $wpdb;
        if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || ! method_exists( $wpdb, $method ) ) {
            return null;
        }
        return $wpdb;
    }

    private static function describe_counts( array $tokens ) {
        $parts = array();
        foreach ( $tokens as $t ) {
            $parts[] = sprintf(
                '%s: %d/%d',
                isset( $t['name'] ) ? $t['name'] : __( 'unnamed', 'easy-mcp-ai' ),
                (int) ( isset( $t['visible'] ) ? $t['visible'] : 0 ),
                (int) ( isset( $t['total'] ) ? $t['total'] : 0 )
            );
        }

        $detail = implode( ', ', $parts );

        if ( ! empty( $tokens[0]['truncated'] ) ) {
            $detail .= ' ' . sprintf(
                /* translators: %d: number of tokens examined. */
                __( '(Only the first %d tokens were checked.)', 'easy-mcp-ai' ),
                self::TOKEN_SCAN_LIMIT
            );
        }

        return $detail;
    }
}
