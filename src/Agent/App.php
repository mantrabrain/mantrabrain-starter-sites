<?php
/**
 * A small window inside of a chat that shows the draft of a page, for apps that know MCP Apps. The page comes as text without
 * scripts, so no website is opened in another one. Whoever has no such window gets the link, which is always there.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Builder\Share;
use Mantrio\Builder\Sites;

defined( 'ABSPATH' ) || exit;

/**
 * App class.
 */
final class App {

	const EXTENSION = 'io.modelcontextprotocol/ui';
	/** Apps keep what they have read under this address. Another window needs another one. */
	const URI  = 'ui://mantrio/page-v1';
	const MIME = 'text/html;profile=mcp-app';

	/** Letters of a page that fit into an answer, and how many answers a page may need. */
	const LARGE = 110000;
	const MOST  = 8;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'mantrio_share_site', array( __CLASS__, 'peek' ), 10, 2 );
	}

	/**
	 * @return array[]
	 */
	public static function resources() {
		return array( array( 'uri' => self::URI, 'name' => 'mantrio-page', 'title' => 'Draft of a page', 'mimeType' => self::MIME ) );
	}

	/**
	 * @param string $uri
	 * @return array|\WP_Error
	 */
	public static function read( $uri ) {
		if ( self::URI !== $uri ) {
			return new \WP_Error( 'no_resource', 'There is no such resource.' );
		}

		$parts = wp_parse_url( home_url() );
		$from  = array( $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ) );
		// Photos can live elsewhere, at a service that delivers them faster.
		$media = wp_parse_url( wp_upload_dir( null, false )['baseurl'] );
		if ( ! empty( $media['host'] ) && $media['host'] !== $parts['host'] ) {
			$from[] = ( isset( $media['scheme'] ) ? $media['scheme'] : 'https' ) . '://' . $media['host'];
		}

		return array(
			'uri'      => self::URI,
			'mimeType' => self::MIME,
			'text'     => (string) file_get_contents( MANTRIO_DIR . 'assets/chat.html' ), // phpcs:ignore WordPress.WP.AlternativeFunctions -- A file of the plugin.
			'_meta'    => array( 'ui' => array( 'prefersBorder' => true, 'availableDisplayModes' => array( 'inline', 'fullscreen' ), 'csp' => array( 'resourceDomains' => $from ) ) ),
		);
	}

	/**
	 * @param array $args
	 * @return array|\WP_Error site, page.
	 */
	private static function find( $args ) {
		$site = Sites::get( $args['website'] );

		foreach ( $site ? $site['pages'] : array() as $page ) {
			if ( in_array( preg_replace( '/^page:/', '', $args['page'] ), array( (string) $page['id'], $page['slug'] ), true ) ) {
				return array( $site, $page );
			}
		}

		return $site
			? new \WP_Error( 'no_page', 'There is no such page. There are: ' . implode( ', ', array_column( $site['pages'], 'id' ) ) . '.' )
			: new \WP_Error( 'no_site', 'There is no website with this id. Look at list_websites.' );
	}

	/**
	 * @param array $args
	 * @return array|\WP_Error
	 */
	public static function show_page( $args ) {
		$found = self::find( $args );

		if ( is_wp_error( $found ) ) {
			return $found;
		}

		list( $site, $page ) = $found;

		$share = Share::for_screen( $site['id'] );
		$link  = $share['on'] ? add_query_arg( 'mantrio_page', $page['id'], $share['url'] ) : mantrio_url( 'studio/' . $site['id'] );

		return array(
			'done'  => 'If this app can show windows, the owner sees the draft now. If not, they need the link.',
			'link'  => $link,
			'note'  => $share['on'] ? 'Everybody with this link sees the draft.' : 'The owner has to be signed in to WordPress for this link. For others use preview_link.',
			'_data' => array( 'website' => $site['id'], 'page' => $page['id'], 'title' => $page['title'], 'name' => $site['title'], 'link' => $link ),
		);
	}

	/**
	 * The page as text. The site opens it once at itself, with a secret that lives for a minute.
	 *
	 * @param array $args
	 * @return array|\WP_Error
	 */
	public static function page_html( $args ) {
		$found = self::find( $args );

		if ( is_wp_error( $found ) ) {
			return $found;
		}

		$part = isset( $args['part'] ) ? max( 1, (int) $args['part'] ) : 1;
		$name = 'mantrio_peek_html_' . md5( get_current_user_id() . '|' . $found[0]['id'] );
		$mark = $found[0]['rev'] . '|' . $found[1]['id'];
		$kept = $part > 1 ? get_transient( $name ) : null;
		$html = is_array( $kept ) && $mark === $kept[0] ? $kept[1] : '';

		// The window asks for the parts one after the other.
		if ( '' !== $html ) {
			if ( $part * self::LARGE >= mb_strlen( $html ) ) {
				delete_transient( $name );
			}

			return self::part( $html, $part );
		}

		$key = wp_generate_password( 32, false );
		set_transient( 'mantrio_peek_' . $key, $found[0]['id'], 60 );

		$answer = wp_remote_get(
			add_query_arg( array( 'mantrio_share' => 'peek.' . $key, 'mantrio_page' => $found[1]['id'] ), home_url( '/' ) ),
			array( 'timeout' => 15, 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ) // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Of WordPress.
		);
		delete_transient( 'mantrio_peek_' . $key );

		$html = is_wp_error( $answer ) || 200 !== (int) wp_remote_retrieve_response_code( $answer ) ? '' : self::bare( wp_remote_retrieve_body( $answer ) );

		if ( '' === $html || mb_strlen( $html ) > self::LARGE * self::MOST ) {
			return new \WP_Error( 'no_html', '' === $html ? 'The page could not be drawn here. Open it with the link.' : 'The page is too long for this window. Open it with the link.' );
		}
		if ( mb_strlen( $html ) > self::LARGE ) {
			set_transient( $name, array( $mark, $html ), 120 );
		}

		return self::part( $html, $part );
	}

	/**
	 * @param string $html
	 * @param int    $part
	 * @return array
	 */
	private static function part( $html, $part ) {
		return array( 'done' => 'For the window only.', '_data' => array( 'html' => mb_substr( $html, ( $part - 1 ) * self::LARGE, self::LARGE ), 'parts' => (int) ceil( mb_strlen( $html ) / self::LARGE ) ) );
	}

	/**
	 * Without scripts and everything that only the live page needs.
	 *
	 * @param string $html
	 * @return string
	 */
	private static function bare( $html ) {
		foreach ( array( '~<script\b[^>]*>.*?</script\s*>~is', '~<noscript\b[^>]*>.*?</noscript\s*>~is', '~<!--.*?-->~s', '~<link\b(?![^>]*\brel=["\']?stylesheet)[^>]*>~i', '~<iframe\b[^>]*>.*?</iframe\s*>~is', '~\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\')~i' ) as $what ) {
			$less = preg_replace( $what, '', $html );
			$html = null === $less ? $html : $less;
		}

		return trim( (string) preg_replace( '/>\s+</', '> <', $html ) );
	}

	/**
	 * Let the site itself open the draft.
	 *
	 * @param array|null $site
	 * @param string     $link
	 * @return array|null
	 */
	public static function peek( $site, $link ) {
		$id = is_string( $link ) && preg_match( '/^peek\.([A-Za-z0-9]{32})$/', $link, $m ) ? get_transient( 'mantrio_peek_' . $m[1] ) : false;

		return $id ? Sites::get( $id ) : $site;
	}
}
