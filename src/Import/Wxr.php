<?php
/**
 * Reads a WordPress export file.
 *
 * @package Blocklify
 */

namespace Blocklify\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Wxr class.
 */
final class Wxr {

	/**
	 * Read an export file.
	 *
	 * @param string $xml
	 * @return array|\WP_Error url, terms, posts.
	 */
	public static function parse( $xml ) {
		$bad = new \WP_Error( 'bad_export', __( 'The content file of this site could not be read.', 'mantrabrain-starter-sites' ) );

		if ( ! class_exists( 'SimpleXMLElement' ) ) {
			return new \WP_Error( 'no_xml', __( 'Your server has no SimpleXML extension for PHP. Ask your host to switch it on.', 'mantrabrain-starter-sites' ) );
		}

		// A document type is never part of an export, but could be used to read files of the server. It can only stand before the first element.
		$start = strpos( $xml, '<rss' );

		if ( false === $start || false !== strpos( substr( $xml, 0, $start ), '<!DOCTYPE' ) || false !== strpos( substr( $xml, 0, $start ), '<!ENTITY' ) ) {
			return $bad;
		}

		// Texts pasted from other programs carry control characters that stop every XML reader.
		if ( preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $xml ) ) {
			$xml = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $xml );
		}

		$before = libxml_use_internal_errors( true );
		$root   = simplexml_load_string( $xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $before );

		if ( ! $root || ! isset( $root->channel ) ) {
			return $bad;
		}

		$channel = $root->channel;
		$info    = $channel->children( 'wp', true );

		if ( ! preg_match( '/^\d+\.\d+$/', trim( (string) $info->wxr_version ) ) ) {
			return $bad;
		}

		$url  = trim( (string) $info->base_blog_url );
		$data = array(
			'url'   => untrailingslashit( $url ? $url : trim( (string) $info->base_site_url ) ),
			'about' => trim( html_entity_decode( (string) $channel->description, ENT_QUOTES ) ),
			'terms' => array(),
			'posts' => array(),
		);

		foreach ( $info->category as $t ) {
			$data['terms'][] = self::term( $t, 'category', 'cat_name', 'category_nicename', 'category_parent', 'category_description' );
		}
		foreach ( $info->tag as $t ) {
			$data['terms'][] = self::term( $t, 'post_tag', 'tag_name', 'tag_slug', '', 'tag_description' );
		}
		foreach ( $info->term as $t ) {
			$data['terms'][] = self::term( $t, (string) $t->term_taxonomy, 'term_name', 'term_slug', 'term_parent', 'term_description' );
		}

		foreach ( $channel->item as $item ) {
			$data['posts'][] = self::post( $item );
		}

		return $data;
	}

	/**
	 * @param \SimpleXMLElement $t
	 * @param string            $taxonomy
	 * @param string            $name
	 * @param string            $slug
	 * @param string            $parent
	 * @param string            $description
	 * @return array
	 */
	private static function term( $t, $taxonomy, $name, $slug, $parent, $description ) {
		return array(
			'id'          => (int) $t->term_id,
			'taxonomy'    => $taxonomy,
			'name'        => html_entity_decode( (string) $t->$name, ENT_QUOTES ),
			'slug'        => (string) $t->$slug,
			'parent'      => $parent ? (string) $t->$parent : '',
			'description' => (string) $t->$description,
			'meta'        => self::meta( $t->termmeta ),
		);
	}

	/**
	 * @param \SimpleXMLElement $rows
	 * @return array[] key, value.
	 */
	private static function meta( $rows ) {
		$meta = array();

		foreach ( $rows as $row ) {
			$meta[] = array( (string) $row->meta_key, (string) $row->meta_value );
		}

		return $meta;
	}

	/**
	 * @param \SimpleXMLElement $item
	 * @return array
	 */
	private static function post( $item ) {
		$wp   = $item->children( 'wp', true );
		$post = array(
			'id'       => (int) $wp->post_id,
			'title'    => (string) $item->title,
			'guid'     => (string) $item->guid,
			'content'  => (string) $item->children( 'content', true )->encoded,
			'excerpt'  => (string) $item->children( 'excerpt', true )->encoded,
			'date'     => (string) $wp->post_date,
			'date_gmt' => (string) $wp->post_date_gmt,
			'comment'  => (string) $wp->comment_status,
			'ping'     => (string) $wp->ping_status,
			'name'     => urldecode( (string) $wp->post_name ),
			'status'   => (string) $wp->status,
			'parent'   => (int) $wp->post_parent,
			'order'    => (int) $wp->menu_order,
			'type'     => (string) $wp->post_type,
			'password' => (string) $wp->post_password,
			'sticky'   => (int) $wp->is_sticky,
			'file'     => (string) $wp->attachment_url,
			'terms'    => array(),
			'meta'     => self::meta( $wp->postmeta ),
			'comments' => array(),
		);

		foreach ( $item->category as $c ) {
			if ( isset( $c['nicename'] ) ) {
				$post['terms'][] = array( (string) $c['domain'], (string) $c['nicename'], html_entity_decode( (string) $c, ENT_QUOTES ) );
			}
		}

		foreach ( $wp->comment as $c ) {
			$post['comments'][] = array(
				'id'      => (int) $c->comment_id,
				'author'  => (string) $c->comment_author,
				'content' => (string) $c->comment_content,
				'date'    => (string) $c->comment_date,
				'parent'  => (int) $c->comment_parent,
				'type'    => (string) $c->comment_type,
				'ok'      => '1' === (string) $c->comment_approved,
				'meta'    => self::meta( $c->commentmeta ),
			);
		}

		return $post;
	}
}
