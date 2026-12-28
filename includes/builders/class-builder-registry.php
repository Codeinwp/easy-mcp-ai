<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Builder_Registry {

    private static ?array $adapters = null;

    private static array $built = array();

    public static function all(): array {
        return self::$adapters ?? array_map( array( self::class, 'adapter' ), array_keys( Builder_Presence::ADAPTERS ) );
    }

    private static function adapter( string $id ): Layout_Adapter {
        if ( ! isset( self::$built[ $id ] ) ) {
            $class              = Builder_Presence::ADAPTERS[ $id ];
            self::$built[ $id ] = new $class();
        }
        return self::$built[ $id ];
    }

    public static function present(): array {
        if ( null === self::$adapters ) {
            return array_map( array( self::class, 'adapter' ), Builder_Presence::ids() );
        }
        return array_values(
            array_filter(
                self::$adapters,
                static function ( Layout_Adapter $adapter ): bool {
                    return $adapter->is_present();
                }
            )
        );
    }

    public static function any_present(): bool {
        return null === self::$adapters ? array() !== Builder_Presence::ids() : array() !== self::present();
    }

    public static function any_writes_here(): bool {
        foreach ( self::present() as $adapter ) {
            if ( $adapter->writes_here() ) {
                return true;
            }
        }
        return false;
    }

    public static function for_post( object $post ): ?Layout_Adapter {
        foreach ( self::present() as $adapter ) {
            if ( $adapter->owns( $post ) ) {
                return $adapter;
            }
        }
        return null;
    }

    public static function builder_off( object $post ): ?string {
        $divi4 = self::get( 'divi4' );
        return $divi4 instanceof Divi4_Adapter ? $divi4->builder_off( $post ) : null;
    }

    public static function layout_in_content( object $post ): ?Layout_Adapter {
        foreach ( self::present() as $adapter ) {
            if ( $adapter->content_holds_layout( $post ) ) {
                return $adapter;
            }
        }
        return null;
    }

    public static function unread_layout( object $post ): ?string {
        $adapter = self::layout_in_content( $post );
        return null === $adapter ? null : sprintf( 'The content of post %1$d is a %2$s layout (a header, footer, template or component), which is not read or edited here. Change it in %2$s itself, never by editing its content as text.', (int) $post->ID, $adapter->label() );
    }

    public static function starters(): array {
        return array_values(
            array_filter(
                self::present(),
                static function ( Layout_Adapter $adapter ): bool {
                    return $adapter instanceof Layout_Starter;
                }
            )
        );
    }

    public static function start_version( object $post ): string {
        $starters = self::starters();
        return array() === $starters ? Layout_Adapter::unbuilt_version( $post ) : $starters[0]->start_version( $post );
    }

    public static function access_refusal( object $post, array $restored, ?object $revision = null ): ?string {
        if ( ! self::any_present() ) {
            return null;
        }
        foreach ( self::present() as $adapter ) {
            $states = array_merge( array( $post ), $restored );
            if ( null !== $revision && $adapter->restores_with_revision() ) {
                $states[] = $revision;
            }
            foreach ( $states as $state ) {
                if ( $adapter->owns( $state ) ) {
                    $refusal = $adapter->access_refusal( $post );
                    if ( null !== $refusal ) {
                        return $refusal;
                    }
                    break;
                }
            }
        }
        return null;
    }

    public static function restore_refusal( object $post, int $revision_id ): ?string {
        $owner = self::for_post( $post );
        foreach ( self::present() as $adapter ) {
            $refusal = $adapter === $owner || $adapter->restores_with_revision() ? $adapter->restore_refusal( $post, $revision_id ) : null;
            if ( null !== $refusal ) {
                return $refusal;
            }
        }
        return null;
    }

    public static function restore_layout( object $post, int $revision_id, ?callable $still_held ): ?array {
        $owner = self::for_post( $post );
        $reply = null;
        foreach ( self::present() as $adapter ) {
            $layout = $adapter === $owner || $adapter->restores_with_revision() ? $adapter->restore_layout( $post, $revision_id, $still_held ) : null;
            if ( null !== $layout && ( null === $reply || ( $reply['restored'] && ! $layout['restored'] ) ) ) {
                $reply = array( 'builder' => $adapter->id() ) + $layout;
            }
        }
        return $reply;
    }

    public static function layout_write_refusal( ?object $post, array $meta ): ?string {
        $owner = null === $post ? null : self::for_post( $post );
        foreach ( self::layout_writers( array_keys( $meta ) ) as $adapter ) {
            $keys = array_map( array( self::class, 'table_key' ), $adapter->layout_meta_keys() );
            $hit  = array();
            $sets = array();
            foreach ( $meta as $key => $value ) {
                if ( in_array( self::table_key( (string) $key ), $keys, true ) ) {
                    $hit[] = (string) $key;
                    if ( null !== $value ) {
                        $sets[] = (string) $key;
                    }
                }
            }
            if ( $adapter === $owner && array() !== $hit ) {
                $refusal = sprintf( 'Post %d is built with %s: writing %s directly leaves the page showing its old layout.', (int) $post->ID, $adapter->label(), implode( ', ', $hit ) );
                return $refusal . self::layout_pointer( $adapter, $post );
            }
            if ( $adapter !== $owner && array() !== $sets && ! \current_user_can( 'unfiltered_html' ) ) {
                return \Easy_MCP_AI\MCP\Refusal_Text::fit( 'Nothing was changed: %2$s renders %1$s on %3$s unfiltered, and %4$s.', array( implode( ', ', $sets ), $adapter->label(), null === $post ? 'a new post' : 'post ' . (int) $post->ID, \Easy_MCP_AI\Html_Loss::short_reason() ) );
            }
        }
        return null;
    }

    private static function layout_writers( array $keys ): array {
        if ( null !== self::$adapters ) {
            return self::$adapters;
        }
        $sent = array_map(
            static function ( $key ): string {
                return self::table_key( (string) $key );
            },
            $keys
        );
        $ids  = Builder_Presence::ids();
        foreach ( Builder_Presence::LAYOUT_KEYS as $id => $layout ) {
            if ( ! in_array( $id, $ids, true ) && array() !== array_intersect( array_map( array( self::class, 'table_key' ), $layout ), $sent ) ) {
                $ids[] = $id;
            }
        }
        return array_map( array( self::class, 'adapter' ), $ids );
    }

    private static function layout_pointer( Layout_Adapter $adapter, object $post ): string {
        $nodes = $adapter->nodes( $post );
        $route = $adapter->vendor_route( $post, $nodes );
        $route = null !== $route && 'atomic' === ( $route['elements'] ?? null ) && is_string( $route['tool'] ?? null ) ? $route['tool'] : null;
        $tools = array();
        if ( null === $route || array() === $nodes || self::has_unrouted( $nodes ) ) {
            $tools[] = 'wp_update_page_layout';
        }
        if ( null !== $route ) {
            $tools[] = $route;
        }
        $tools = array_values( array_filter( $tools, array( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::class, 'may_reach' ) ) );
        if ( array() === $tools ) {
            return '';
        }
        return 1 === count( $tools ) ? sprintf( ' Edit the layout with %s.', $tools[0] ) : sprintf( ' Edit the layout with %s, and its V4 elements with %s.', $tools[0], $tools[1] );
    }

    private static function has_unrouted( array $nodes ): bool {
        foreach ( $nodes as $node ) {
            if ( ! in_array( 'atomic', $node['flags'], true ) || self::has_unrouted( $node['children'] ) ) {
                return true;
            }
        }
        return false;
    }

    private static function table_key( string $key ): string {
        return strtolower( rtrim( \wp_unslash( $key ), ' ' ) );
    }

    public static function get( string $id ): ?Layout_Adapter {
        foreach ( self::present() as $adapter ) {
            if ( $adapter->id() === $id ) {
                return $adapter;
            }
        }
        return null;
    }

    public static function set_adapters( ?array $adapters ): void {
        self::$adapters = $adapters;
    }
}
