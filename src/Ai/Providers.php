<?php
/**
 * List of the AI providers.
 *
 * @package Blocklify
 */

namespace Blocklify\Ai;

use Blocklify\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Providers class.
 */
final class Providers {

	/**
	 * @var string[]
	 */
	private static $added = array();

	/**
	 * @var Provider[]
	 */
	private static $made = array();

	/**
	 * @param string $id
	 * @param string $class
	 * @return bool
	 */
	public static function add( $id, $class ) {
		$id = sanitize_key( $id );

		if ( ! $id || ! is_subclass_of( $class, Provider::class ) ) {
			_doing_it_wrong( __METHOD__, 'An AI provider is a class that extends Blocklify\Ai\Provider.', '2.0.0' );

			return false;
		}

		self::$added[ $id ] = $class;

		return true;
	}

	/**
	 * @return Provider[] id => provider.
	 */
	public static function all() {
		$classes = array_merge(
			array(
				'wordpress' => Providers\Core::class,
				'anthropic' => Providers\Anthropic::class,
				'openai'    => Providers\OpenAi::class,
				'google'    => Providers\Google::class,
				'custom'    => Providers\Compatible::class,
			),
			self::$added
		);

		foreach ( $classes as $id => $class ) {
			if ( ! isset( self::$made[ $id ] ) ) {
				self::$made[ $id ] = new $class();
			}
		}

		return array_filter(
			array_intersect_key( self::$made, $classes ),
			static function ( $provider ) {
				return $provider->is_available();
			}
		);
	}

	/**
	 * @param Provider $provider
	 * @return string
	 */
	public static function id_of( $provider ) {
		return (string) array_search( $provider, self::$made, true );
	}

	/**
	 * @param string $id
	 * @return Provider|null
	 */
	public static function get( $id ) {
		$all = self::all();

		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Provider that is chosen and ready to work.
	 *
	 * @return Provider|null
	 */
	public static function active() {
		$provider = self::get( (string) Settings::get( 'ai_provider' ) );

		return $provider && self::is_ready( $provider ) ? $provider : null;
	}

	/**
	 * @param Provider $provider
	 * @return bool
	 */
	public static function is_ready( $provider ) {
		return ( ! $provider->needs_key() || '' !== Keys::get( self::id_of( $provider ) ) )
			&& ( ! $provider->needs_url() || '' !== (string) Settings::get( 'ai_base_url' ) )
			&& ( '' !== self::model( $provider ) || 'wordpress' === self::id_of( $provider ) );
	}

	/**
	 * Chosen model of a provider.
	 *
	 * @param Provider $provider
	 * @return string
	 */
	public static function model( $provider ) {
		$models = (array) Settings::get( 'ai_model' );
		$id     = self::id_of( $provider );

		return ! empty( $models[ $id ] ) ? $models[ $id ] : $provider->default_model();
	}

	/**
	 * For the settings. Never holds a key, only its last letters.
	 *
	 * @return array[]
	 */
	public static function for_screen() {
		$list = array();

		foreach ( self::all() as $id => $provider ) {
			$list[] = array(
				'id'        => $id,
				'label'     => $provider->label(),
				'help'      => $provider->help(),
				'needs_key' => $provider->needs_key(),
				'needs_url' => $provider->needs_url(),
				'key_url'   => $provider->key_url(),
				'key'       => Keys::hint( $id ),
				'key_fixed' => Keys::is_fixed( $id ),
				'model'     => self::model( $provider ),
				'ready'     => self::is_ready( $provider ),
			);
		}

		return $list;
	}
}
