<?php

namespace Easy_MCP_AI\Multilingual;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Translation_Subject {

    protected Translation_Adapter $adapter;

    protected string $type;

    final public function __construct( Translation_Adapter $adapter, string $type ) {
        $this->adapter = $adapter;
        $this->type    = $type;
    }

    public function type(): string {
        return $this->type;
    }

    final public function of_type( string $type ): self {
        return new static( $this->adapter, $type );
    }

    abstract public function noun(): string;

    abstract public function kind(): string;

    abstract public function is_translated(): bool;

    abstract public function type_of( int $id ): ?string;

    abstract public function missing( int $id ): string;

    abstract public function can_edit( int $id ): bool;

    abstract public function language_of( int $id ): ?string;

    abstract public function translations_of( int $id ): array;

    abstract public function assign( array $group ): void;

    abstract public function while_creating( string $code, int $parent, callable $save );

    abstract public function forget( array $ids ): void;

    public function link( int $id ): string {
        unset( $id );
        return '';
    }

    public function fixed_language( int $id ): ?string {
        unset( $id );
        return null;
    }
}
