<?php
namespace Easy_MCP_AI\Tools\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Easy_MCP_AI\Tools\Integration_State;

final class Yoast_Llms_Txt {

	const OPTION = 'wpseo_llmstxt';

	const SWITCH_OPTION = 'wpseo';
	const SWITCH_KEY    = 'enable_llms_txt';

	const FAILURE_OPTION = 'wpseo_llms_txt_file_failure';
	const HASH_OPTION    = 'wpseo_llms_txt_content_hash';

	const MODE_KEY = 'llms_txt_selection_mode';
	const MODES    = array( 'auto', 'manual' );

	const NAMED_PAGES = array(
		'about_us_page_id'       => 'about_us_page',
		'contact_page_id'        => 'contact_page',
		'terms_page_id'          => 'terms_page',
		'privacy_policy_page_id' => 'privacy_policy_page',
		'shop_page_id'           => 'shop_page',
	);

	const OTHER_PAGES     = 'other_page_ids';
	const OTHER_PAGES_KEY = 'other_included_pages';

	public static function instance(): object {
		if ( ! class_exists( 'WPSEO_Options' ) ) {
			throw new \RuntimeException( 'Yoast SEO is not active on this site. Please install and activate Yoast SEO to use this tool.' );
		}
		if ( is_multisite() ) {
			throw new \RuntimeException( 'Yoast SEO does not offer llms.txt on a multisite network.' );
		}
		if ( Integration_State::yoast_llms_txt_unavailable() ) {
			throw new \RuntimeException( 'This version of Yoast SEO rebuilds llms.txt only when its settings are saved in wp-admin; Yoast SEO 26.6 and later do so here too.' );
		}
		return \WPSEO_Options::get_option_instance( self::OPTION );
	}

	public static function enabled(): bool {
		$stored = get_option( self::SWITCH_OPTION );
		return is_array( $stored ) && true === ( $stored[ self::SWITCH_KEY ] ?? false );
	}

	public static function selection( $stored ): array {
		$stored    = is_array( $stored ) ? $stored : array();
		$selection = array( 'selection_mode' => 'manual' === ( $stored[ self::MODE_KEY ] ?? '' ) ? 'manual' : 'auto' );
		foreach ( self::NAMED_PAGES as $argument => $key ) {
			$selection[ $argument ] = self::page_id( $stored[ $key ] ?? 0 );
		}
		$others = $stored[ self::OTHER_PAGES_KEY ] ?? array();
		$others = is_array( $others ) ? array_map( array( __CLASS__, 'page_id' ), $others ) : array();

		$selection[ self::OTHER_PAGES ] = array_values( array_filter( $others ) );
		return $selection;
	}

	public static function option_value( array $selection ): array {
		$value = array( self::MODE_KEY => $selection['selection_mode'] );
		foreach ( self::NAMED_PAGES as $argument => $key ) {
			$value[ $key ] = $selection[ $argument ];
		}
		$value[ self::OTHER_PAGES_KEY ] = $selection[ self::OTHER_PAGES ];
		return $value;
	}

	public static function pages( array $selection ): array {
		$pages = array();
		foreach ( array_keys( self::NAMED_PAGES ) as $argument ) {
			if ( $selection[ $argument ] > 0 ) {
				$pages[] = array(
					'argument' => $argument,
					'id'       => $selection[ $argument ],
				);
			}
		}
		foreach ( $selection[ self::OTHER_PAGES ] as $id ) {
			$pages[] = array(
				'argument' => self::OTHER_PAGES,
				'id'       => $id,
			);
		}
		return $pages;
	}

	public static function page_problem( int $id ): string {
		$post = get_post( $id );
		if ( ! $post ) {
			return 'was not found';
		}
		if ( 'publish' !== $post->post_status ) {
			return sprintf( 'is not published (its status is %s)', $post->post_status );
		}
		if ( '' !== (string) $post->post_password ) {
			return 'is password protected';
		}
		if ( 1 === (int) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ) ) {
			return 'is kept out of search results by its own Yoast setting (noindex)';
		}
		return '';
	}

	public static function problem_told( int $id ): string {
		$problem = self::page_problem( $id );
		return '' === $problem || current_user_can( 'read_post', $id ) ? $problem : 'was not found';
	}

	public static function read( object $instance ): array {
		$selection = self::selection( get_option( self::OPTION ) );
		$pages     = array();
		foreach ( self::pages( $selection ) as $page ) {
			$post  = get_post( $page['id'] );
			$post  = $post && current_user_can( 'read_post', $page['id'] ) ? $post : null;
			$entry = array(
				'argument' => $page['argument'],
				'id'       => $page['id'],
				'title'    => $post ? (string) $post->post_title : '',
				'url'      => $post ? (string) get_permalink( $page['id'] ) : '',
			);
			$problem = self::problem_told( $page['id'] );
			if ( '' !== $problem ) {
				$entry['problem'] = sprintf( 'Page %d %s, so Yoast does not list it.', $page['id'], $problem );
			}
			$pages[] = $entry;
		}
		return array(
			'enabled'              => self::enabled(),
			'selection_mode'       => $selection['selection_mode'],
			'pages'                => $pages,
			self::OTHER_PAGES      => $selection[ self::OTHER_PAGES ],
			'other_page_ids_limit' => (int) $instance->get_other_included_pages_limit(),
			'file'                 => self::file(),
			'notices'              => self::notices( $selection ),
		);
	}

	private static function file(): array {
		$failure = (string) get_option( self::FAILURE_OPTION, '' );
		$written = '' !== (string) get_option( self::HASH_OPTION, '' );
		if ( ! self::enabled() ) {
			$status  = $written ? 'left_behind' : 'off';
			$message = $written
				? 'llms.txt is switched off in Yoast, but Yoast could not delete the file it wrote: it was edited since, or the server does not let WordPress delete it. Delete it by hand.'
				: 'llms.txt is switched off in Yoast, so Yoast writes no file. The page selection is stored and used once it is switched on.';
		} elseif ( 'not_managed_by_yoast_seo' === $failure ) {
			$status  = 'not_written';
			$message = 'Yoast did not write the file: the site already has an llms.txt that Yoast did not write, or that was edited since, and Yoast does not overwrite it. Delete that file, then switch llms.txt off and on again to have Yoast write its own.';
		} elseif ( '' !== $failure ) {
			$status  = 'not_written';
			$message = 'Yoast could not write the file: the server does not let WordPress write it. Once its file permissions are fixed, switch llms.txt off and on again to have Yoast write it.';
		} elseif ( $written ) {
			$status  = 'written';
			$message = 'Yoast wrote the file with these settings. It writes it again when they change, and once a week.';
		} else {
			$status  = 'pending';
			$message = 'Yoast has not written the file yet; it does so once a week, and when these settings change.';
		}
		return array(
			'url'     => home_url( 'llms.txt' ),
			'status'  => $status,
			'message' => $message,
		);
	}

	private static function notices( array $selection ): array {
		$notices = array();
		$pages   = self::pages( $selection );
		if ( 'auto' === $selection['selection_mode'] && $pages ) {
			$notices[] = 'The selected pages are not used while selection_mode is auto: Yoast picks the pages itself.';
		}
		if ( 'manual' === $selection['selection_mode'] && ! $pages ) {
			$notices[] = 'selection_mode is manual and no page is selected, so llms.txt lists no pages.';
		}
		$titles = get_option( Yoast_Site_Settings::TITLES );
		if ( is_array( $titles ) && ! empty( $titles['noindex-page'] ) ) {
			$notices[] = 'Yoast keeps every page of this site out of search results (its setting for the Pages content type), so llms.txt lists no pages, whichever are selected.';
		}
		return $notices;
	}

	private static function page_id( $value ): int {
		return is_numeric( $value ) && (int) $value > 0 ? (int) $value : 0;
	}
}
