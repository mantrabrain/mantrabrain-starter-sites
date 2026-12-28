<?php
/**
 * How the site is, for an app to explain to its owner. It reads what WordPress knows already, asks nobody else and changes
 * nothing. Of messages it says how many wait, and never what is in them or who has sent them.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Builder\Sites;
use Mantrio\Forms\Messages;

defined( 'ABSPATH' ) || exit;

/**
 * Health class.
 */
final class Health {

	/**
	 * @return array to_do, good, numbers.
	 */
	public static function look() {
		$todo = array();
		$good = array();
		$say  = static function ( $is_good, $text, $bad ) use ( &$todo, &$good ) {
			if ( $is_good ) {
				$good[] = $text;
			} else {
				$todo[] = $bad;
			}
		};

		$core    = get_site_transient( 'update_core' );
		$newer   = is_object( $core ) && ! empty( $core->updates[0] ) && 'upgrade' === $core->updates[0]->response ? $core->updates[0]->version : '';
		$plugins = self::waiting( 'update_plugins' );
		$themes  = self::waiting( 'update_themes' );
		$plugin_names = $plugins ? self::names( $plugins ) : array();

		$say( '' === $newer, 'WordPress ' . get_bloginfo( 'version' ) . ' is up to date.', "WordPress $newer is there, this site has " . get_bloginfo( 'version' ) . '. The owner updates under Dashboard, Updates, after a backup.' );
		$say( ! $plugins, 'All plugins are up to date.', count( $plugins ) . ' plugins wait for an update: ' . implode( ', ', array_slice( $plugin_names, 0, 12 ) ) . '. Under Dashboard, Updates.' );
		$say( ! $themes, 'All themes are up to date.', count( $themes ) . ' themes wait for an update, under Dashboard, Updates.' );
		$say( version_compare( PHP_VERSION, '8.3', '>=' ), 'PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ' gets security updates.', 'PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ' is old. The host can switch to a newer one, often with one click. Ask whether all plugins work with it.' );
		$say( 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ), 'The address begins with https.', 'The address does not begin with https. Browsers warn visitors, and forms are not safe. The host can give a certificate, mostly free.' );
		$say( (bool) get_option( 'blog_public' ), 'Search engines may show the site.', 'Search engines are asked to stay away, under Settings, Reading. Right while the site is being built, wrong afterwards.' );
		$say( (bool) get_option( 'permalink_structure' ), 'Addresses have words in them.', 'Addresses are numbers such as ?p=12. Under Settings, Permalinks, "Post name" is better for people and search engines.' );
		$say( ! ( defined( 'WP_DEBUG' ) && WP_DEBUG && ( ! defined( 'WP_DEBUG_DISPLAY' ) || WP_DEBUG_DISPLAY ) ), 'Visitors see no error messages of PHP.', 'WP_DEBUG is on and shows errors to visitors. The host or a developer can switch it off in wp-config.php.' );

		$live = 0;
		foreach ( Sites::for_screen() as $site ) {
			$live += $site['public'] ? 1 : 0;
		}

		$photos = Asks::bare_photos( 1 );

		return array(
			'to_do'   => $todo,
			'good'    => $good,
			'numbers' => array(
				'websites_in_studio'         => count( Sites::all() ),
				'launched'                   => $live,
				'published_pages'            => (int) wp_count_posts( 'page' )->publish,
				'published_articles'         => (int) wp_count_posts( 'post' )->publish,
				'unread_messages'            => Messages::unread(),
				'photos_without_description' => $photos['all'],
				'wishes_waiting_for_yes'     => Asks::count(),
			),
			'waiting' => Asks::waiting(),
			'note'    => 'You cannot do any of this from here. Say what matters most and where the owner finds it. What stands in the messages, only the owner sees, under Mantrio, Messages.',
		);
	}

	/**
	 * @param string $name
	 * @return string[] Files or folders with an update.
	 */
	private static function waiting( $name ) {
		$data = get_site_transient( $name );

		return is_object( $data ) && ! empty( $data->response ) ? array_keys( (array) $data->response ) : array();
	}

	/**
	 * @param string[] $files
	 * @return string[]
	 */
	private static function names( $files ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$all = get_plugins();

		return array_map(
			static function ( $file ) use ( $all ) {
				return isset( $all[ $file ]['Name'] ) ? $all[ $file ]['Name'] : dirname( $file );
			},
			$files
		);
	}
}
