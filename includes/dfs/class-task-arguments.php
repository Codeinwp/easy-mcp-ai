<?php
namespace Easy_MCP_AI\DFS;

use Easy_MCP_AI\External_Data_Flag;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Task_Arguments {

	const MAX_CONDITIONS = 8;

	const MAX_SORTING_RULES = 3;

	public static function backlinks_list( array $arguments, array $condition ): array {
		$task = array();
		if ( isset( $arguments['limit'] ) ) {
			$task['limit'] = self::whole( 'limit', $arguments['limit'], 1, 1000 );
		}
		if ( isset( $arguments['backlinks_status_type'] ) ) {
			$task['backlinks_status_type'] = self::one_of( 'backlinks_status_type', $arguments['backlinks_status_type'], array( 'all', 'live', 'lost' ) );
		}
		if ( isset( $arguments['rank_scale'] ) ) {
			$task['rank_scale'] = self::one_of( 'rank_scale', $arguments['rank_scale'], array( 'one_hundred', 'one_thousand' ) );
		}
		$broken  = isset( $arguments['broken_only'] ) && External_Data_Flag::read( 'broken_only', $arguments['broken_only'] );
		$filters = self::filters( $arguments['filters'] ?? null, $broken ? $condition : null );
		if ( array() !== $filters ) {
			$task['filters'] = $filters;
		}
		if ( isset( $arguments['order_by'] ) ) {
			$task['order_by'] = self::order_by( $arguments['order_by'] );
		}
		foreach ( array( 'include_subdomains', 'exclude_internal_backlinks' ) as $flag ) {
			if ( isset( $arguments[ $flag ] ) ) {
				$task[ $flag ] = External_Data_Flag::read( $flag, $arguments[ $flag ] );
			}
		}
		return $task;
	}

	public static function filters( $filters, ?array $condition ): array {
		$filters = null === $filters ? array() : self::items( 'filters', $filters );
		$own     = null === $condition ? 0 : 1;
		$count   = self::count_conditions( $filters );
		if ( $count + $own > self::MAX_CONDITIONS ) {
			throw new \InvalidArgumentException(
				sprintf(
					'filters may hold at most %d conditions%s; it holds %d.',
					self::MAX_CONDITIONS - $own,
					$own ? ' with broken_only' : '',
					$count
				)
			);
		}
		if ( null === $condition ) {
			return $filters;
		}
		if ( array() === $filters ) {
			return $condition;
		}
		return array( $condition, 'and', $filters );
	}

	public static function order_by( $order_by ): array {
		$refusal = 'order_by must be a list of at most 3 sorting rules such as "rank,desc".';
		if ( ! is_array( $order_by ) || count( $order_by ) > self::MAX_SORTING_RULES ) {
			throw new \InvalidArgumentException( $refusal );
		}
		foreach ( $order_by as $rule ) {
			if ( ! is_string( $rule ) ) {
				throw new \InvalidArgumentException( $refusal );
			}
		}
		return array_values( $order_by );
	}

	public static function items( string $name, $value ): array {
		if ( ! is_array( $value ) ) {
			throw new \InvalidArgumentException( $name . ' must be a list.' );
		}
		return array_values( $value );
	}

	public static function one_of( string $name, $value, array $allowed ): string {
		if ( ! is_scalar( $value ) || ! in_array( (string) $value, $allowed, true ) ) {
			throw new \InvalidArgumentException( $name . ' must be one of: ' . implode( ', ', $allowed ) . '.' );
		}
		return (string) $value;
	}

	public static function text( string $name, $value ): string {
		if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) {
			throw new \InvalidArgumentException( sprintf( '%s must be text.', $name ) );
		}
		return (string) $value;
	}

	public static function whole( string $name, $value, ?int $min = null, ?int $max = null ): int {
		if ( is_string( $value ) && preg_match( '/^-?\d+$/', trim( $value ) ) ) {
			$value = trim( $value ) + 0;
		} elseif ( is_float( $value ) && floor( $value ) === $value && abs( $value ) < PHP_INT_MAX ) {
			$value = (int) $value;
		}
		if ( ! is_int( $value ) ) {
			throw new \InvalidArgumentException( sprintf( '%s must be a whole number.', $name ) );
		}
		if ( ( null !== $min && $value < $min ) || ( null !== $max && $value > $max ) ) {
			throw new \InvalidArgumentException(
				null === $max
					? sprintf( '%s must be %d or more.', $name, $min )
					: sprintf( '%s must be between %d and %d.', $name, $min, $max )
			);
		}
		return $value;
	}

	public static function decimal( string $name, $value ): float {
		if ( is_string( $value ) && is_numeric( trim( $value ) ) ) {
			$value = (float) trim( $value );
		}
		if ( ! is_int( $value ) && ! is_float( $value ) ) {
			throw new \InvalidArgumentException( sprintf( '%s must be a number.', $name ) );
		}
		return (float) $value;
	}

	private static function count_conditions( array $filters ): int {
		if ( isset( $filters[0] ) && is_string( $filters[0] ) ) {
			return 1;
		}
		$count = 0;
		foreach ( $filters as $part ) {
			if ( is_array( $part ) ) {
				$count += self::count_conditions( $part );
			}
		}
		return $count;
	}
}
