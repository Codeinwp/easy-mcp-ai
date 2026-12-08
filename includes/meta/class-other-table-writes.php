<?php
namespace Easy_MCP_AI\Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Other_Table_Writes {

    private $meta_table;

    private $count = 0;

    private $pending = null;

    private $watch = null;

    public static function start( string $meta_type ): self {
        $writes             = new self();
        $writes->meta_table = function_exists( '_get_meta_table' ) ? strtolower( (string) \_get_meta_table( $meta_type ) ) : '';
        $writes->watch      = static function ( $query ) use ( $writes ) {
            $writes->settle();
            $target = is_string( $query ) ? self::written_table( $query ) : null;
            if ( null !== $target && $target !== $writes->meta_table ) {
                $writes->pending = $query;
            }
            return $query;
        };
        \add_filter( 'query', $writes->watch, PHP_INT_MAX );
        return $writes;
    }

    public function count(): int {
        $this->settle();
        return $this->count;
    }

    public function stop(): int {
        if ( null !== $this->watch ) {
            \remove_filter( 'query', $this->watch, PHP_INT_MAX );
            $this->watch = null;
        }
        return $this->count();
    }

    private function settle(): void {
        global $wpdb;
        if ( null === $this->pending || ! is_object( $wpdb ) || $this->pending !== ( $wpdb->last_query ?? null ) ) {
            return;
        }
        if ( '' === (string) $wpdb->last_error ) {
            ++$this->count;
        }
        $this->pending = null;
    }

    private static function written_table( string $query ): ?string {
        $name    = '(?:`[^`]+`|[\w$]+)';
        $pattern = '/^\s*(?:INSERT\s+(?:(?:LOW_PRIORITY|DELAYED|HIGH_PRIORITY|IGNORE)\s+)*(?:INTO\s+)?'
            . '|REPLACE\s+(?:(?:LOW_PRIORITY|DELAYED)\s+)?(?:INTO\s+)?'
            . '|UPDATE\s+(?:(?:LOW_PRIORITY|IGNORE)\s+)*)'
            . '(?:' . $name . '\s*\.\s*)?(' . $name . ')/i';
        return 1 === preg_match( $pattern, $query, $match ) ? strtolower( trim( $match[1], '`' ) ) : null;
    }
}
