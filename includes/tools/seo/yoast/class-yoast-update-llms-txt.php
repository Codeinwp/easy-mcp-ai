<?php
namespace Easy_MCP_AI\Tools\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;

class Yoast_Update_Llms_Txt extends Base_Tool {

	const LOCK = 'easy_mcp_ai_yoast_llms_txt_lock';

	const LOCK_TTL = 30;

	const LOCK_WAIT = 10;

	public function get_name() {
		return 'wp_yoast_update_llms_txt';
	}

	public function get_description() {
		return 'Updates Yoast SEO\'s llms.txt settings, as Yoast\'s Settings screen does; Yoast then writes the file again at once. Send only what changes. enabled switches the file on (Yoast\'s default is off) or off, which deletes it. selection_mode is auto (Yoast lists cornerstone and recently changed pages) or manual (only the selected pages). about_us_page_id, contact_page_id, terms_page_id, privacy_policy_page_id and shop_page_id each select one page, 0 clears it; other_page_ids is the whole list of other pages, so send every page to keep; [] clears it. Selected pages are used only in manual mode. Only published pages can be selected: one that is missing, unpublished, password protected or noindex, an ID of another post type, or a page selected twice is refused, and nothing is changed. The selection covers pages only: Yoast always picks the posts, other post types and terms of the file itself and has no list of excluded items; set an item to noindex to leave it out. Returns { updated, changed_fields, unchanged_fields, not_saved, removed_pages, settings }: updated is false when nothing changed; not_saved lists settings that do not hold the value sent after the save; removed_pages lists pages selected earlier that Yoast can no longer list, taken out in manual mode; settings is what is stored now, and its file.status says whether Yoast wrote the file: not_written means the settings are stored but the public file is unchanged, and file.message says why. Not available on a multisite network, where Yoast has no llms.txt. Requires Yoast\'s wpseo_manage_options capability (administrators and SEO managers).';
	}

	public function get_category() {
		return 'yoast-seo';
	}

	public function get_required_capability() {
		return 'wpseo_manage_options';
	}

	public function get_annotations() {
		return array(
			'title'           => $this->get_title(),
			'readOnlyHint'    => false,
			'destructiveHint' => false,
			'openWorldHint'   => false,
		);
	}

	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'enabled'                => array( 'type' => 'boolean', 'description' => 'true has Yoast write llms.txt and keep it up to date; false deletes the file Yoast wrote.' ),
				'selection_mode'         => array( 'type' => 'string', 'enum' => Yoast_Llms_Txt::MODES, 'description' => 'auto: Yoast picks the pages. manual: only the selected pages are listed.' ),
				'about_us_page_id'       => self::page_property( 'the About us page' ),
				'contact_page_id'        => self::page_property( 'the Contact page' ),
				'terms_page_id'          => self::page_property( 'the Terms page' ),
				'privacy_policy_page_id' => self::page_property( 'the Privacy policy page' ),
				'shop_page_id'           => self::page_property( 'the Shop page' ),
				'other_page_ids'         => array(
					'type'        => 'array',
					'items'       => array( 'type' => 'integer', 'minimum' => 1 ),
					'description' => 'IDs of the other published pages to list, in the file\'s order. Replaces the whole list; [] clears it. Yoast stores at most 100.',
				),
			),
		);
	}

	private static function page_property( string $which ): array {
		return array(
			'type'        => 'integer',
			'minimum'     => 0,
			'description' => sprintf( 'ID of the published page listed as %s; 0 clears it.', $which ),
		);
	}

	public function execute( array $arguments ) {
		$instance = Yoast_Llms_Txt::instance();
		$sent     = $this->sent( $arguments, (int) $instance->get_other_included_pages_limit() );

		$lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, $this->get_name() );
		try {
			$before    = $this->stored();
			$selection = array_merge( $before, $sent );
			$this->refuse_repeated_pages( $selection, $sent );
			$removed = 'manual' === $selection['selection_mode'] ? $this->remove_unlisted( $selection ) : array();
			if ( $selection !== $before ) {
				$renewed = Option_Lock::renew( self::LOCK, $lock );
				if ( '' === $renewed ) {
					throw new \RuntimeException( Option_Lock::lost_cause( $this->get_name(), self::LOCK_TTL ) . ', so nothing was changed. Call again.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}
				$lock = $renewed;
				$this->save( $selection, $before );
			}
			$after = $this->stored();
		} finally {
			Option_Lock::release( self::LOCK, $lock );
		}

		$changed   = array();
		$unchanged = array();
		$not_saved = array();
		foreach ( array_keys( $sent ) as $argument ) {
			if ( $after[ $argument ] !== $before[ $argument ] ) {
				$changed[] = $argument;
			} elseif ( $before[ $argument ] === $sent[ $argument ] ) {
				$unchanged[] = $argument;
			}
			if ( $after[ $argument ] !== $sent[ $argument ] ) {
				$not_saved[] = $argument;
			}
		}
		$removed = array_udiff( $removed, Yoast_Llms_Txt::pages( $after ), static function ( array $a, array $b ): int {
			return array( $a['argument'], $a['id'] ) <=> array( $b['argument'], $b['id'] );
		} );
		return array(
			'updated'          => $after !== $before,
			'changed_fields'   => $changed,
			'unchanged_fields' => $unchanged,
			'not_saved'        => $not_saved,
			'removed_pages'    => array_values( $removed ),
			'settings'         => Yoast_Llms_Txt::read( $instance ),
		);
	}

	private function save( array $wanted, array $before ): void {
		if ( $before['enabled'] && ! $wanted['enabled'] ) {
			\WPSEO_Options::set( Yoast_Llms_Txt::SWITCH_KEY, false );
		}
		$selection = array_diff_key( $wanted, array( 'enabled' => true ) );
		$stored    = array_diff_key( $before, array( 'enabled' => true ) ) === $selection
			|| update_option( Yoast_Llms_Txt::OPTION, Yoast_Llms_Txt::option_value( $selection ) );
		if ( $stored && $wanted['enabled'] && ! $before['enabled'] ) {
			\WPSEO_Options::set( Yoast_Llms_Txt::SWITCH_KEY, true );
		}
	}

	private function stored(): array {
		foreach ( array( 'alloptions', Yoast_Llms_Txt::OPTION, Yoast_Llms_Txt::SWITCH_OPTION ) as $name ) {
			wp_cache_delete( $name, 'options' );
		}
		return array( 'enabled' => Yoast_Llms_Txt::enabled() ) + Yoast_Llms_Txt::selection( get_option( Yoast_Llms_Txt::OPTION ) );
	}

	private function sent( array $arguments, int $limit ): array {
		$sent = array();
		if ( array_key_exists( 'enabled', $arguments ) ) {
			if ( ! is_bool( $arguments['enabled'] ) ) {
				throw new \InvalidArgumentException( 'enabled must be true or false. Nothing was changed.' );
			}
			$sent['enabled'] = $arguments['enabled'];
		}
		if ( array_key_exists( 'selection_mode', $arguments ) ) {
			if ( ! in_array( $arguments['selection_mode'], Yoast_Llms_Txt::MODES, true ) ) {
				throw new \InvalidArgumentException( 'selection_mode must be auto or manual. Nothing was changed.' );
			}
			$sent['selection_mode'] = $arguments['selection_mode'];
		}
		foreach ( array_keys( Yoast_Llms_Txt::NAMED_PAGES ) as $argument ) {
			if ( array_key_exists( $argument, $arguments ) ) {
				$sent[ $argument ] = 0 === $arguments[ $argument ] ? 0 : $this->page( $arguments[ $argument ], $argument );
			}
		}
		if ( array_key_exists( Yoast_Llms_Txt::OTHER_PAGES, $arguments ) ) {
			$ids = $arguments[ Yoast_Llms_Txt::OTHER_PAGES ];
			if ( ! is_array( $ids ) || array_values( $ids ) !== $ids ) {
				throw new \InvalidArgumentException( 'other_page_ids must be a list of page IDs. Nothing was changed.' );
			}
			if ( count( $ids ) > $limit ) {
				throw new \InvalidArgumentException( sprintf( 'other_page_ids takes at most %d pages; Yoast SEO stores no more. Nothing was changed.', $limit ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			$sent[ Yoast_Llms_Txt::OTHER_PAGES ] = array();
			foreach ( $ids as $i => $id ) {
				$sent[ Yoast_Llms_Txt::OTHER_PAGES ][] = $this->page( $id, sprintf( 'other_page_ids[%d]', $i ) );
			}
		}
		if ( ! $sent ) {
			throw new \InvalidArgumentException( 'Nothing to update: pass at least one of enabled, selection_mode, about_us_page_id, contact_page_id, terms_page_id, privacy_policy_page_id, shop_page_id or other_page_ids.' );
		}
		return $sent;
	}

	private function page( $value, string $where ): int {
		if ( ! is_int( $value ) || $value < 1 ) {
			throw new \InvalidArgumentException( sprintf( '%s must be the ID of a published page. Nothing was changed.', $where ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		$post = get_post( $value );
		if ( ! $post || ! current_user_can( 'read_post', $value ) ) {
			throw new \InvalidArgumentException( sprintf( '%s: page %d was not found. Nothing was changed.', $where, $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		if ( 'page' !== $post->post_type ) {
			throw new \InvalidArgumentException( sprintf( '%s: %d is a %s, not a page. Yoast SEO selects pages only and picks other content itself. Nothing was changed.', $where, $value, $post->post_type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		$problem = Yoast_Llms_Txt::page_problem( $value );
		if ( '' !== $problem ) {
			throw new \InvalidArgumentException( sprintf( '%s: page %d %s, so Yoast SEO cannot list it in llms.txt. Nothing was changed.', $where, $value, $problem ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		return $value;
	}

	private function refuse_repeated_pages( array $selection, array $sent ): void {
		$selected_by = array();
		foreach ( Yoast_Llms_Txt::pages( $selection ) as $page ) {
			$first = $selected_by[ $page['id'] ] ?? '';
			if ( '' !== $first && ( isset( $sent[ $first ] ) || isset( $sent[ $page['argument'] ] ) ) ) {
				throw new \InvalidArgumentException( sprintf( 'Page %d would be selected twice, by %s and by %s, and Yoast SEO would list it twice. Select it once. Nothing was changed.', $page['id'], $first, $page['argument'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			$selected_by[ $page['id'] ] = $page['argument'];
		}
	}

	private function remove_unlisted( array &$selection ): array {
		$removed = array();
		foreach ( Yoast_Llms_Txt::pages( $selection ) as $page ) {
			$problem = Yoast_Llms_Txt::problem_told( $page['id'] );
			if ( '' === $problem ) {
				continue;
			}
			$argument               = $page['argument'];
			$selection[ $argument ] = Yoast_Llms_Txt::OTHER_PAGES === $argument ? array_values( array_diff( $selection[ $argument ], array( $page['id'] ) ) ) : 0;
			$removed[]              = $page + array( 'reason' => sprintf( 'Page %d %s.', $page['id'], $problem ) );
		}
		return $removed;
	}
}
