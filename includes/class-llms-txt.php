<?php
/**
 * Serves an auto-generated /llms.txt (https://llmstxt.org) for the site.
 *
 * @package SharksSeoGeo
 */

namespace Sharks_SEO_GEO;

defined( 'ABSPATH' ) || exit;

/**
 * Builds a Markdown map of the site's key content for language models.
 */
class Llms_Txt {

	const QUERY_VAR = 'sharks_llms_txt';
	const CACHE_KEY = 'sharks_seo_geo_llms_txt';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rule' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 0 );
		add_filter( 'redirect_canonical', array( __CLASS__, 'no_trailing_slash' ), 10, 2 );

		// Rebuild when content changes.
		foreach ( array( 'save_post', 'deleted_post', 'trashed_post' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'flush_cache' ) );
		}
	}

	/**
	 * Rewrite /llms.txt to our query var.
	 */
	public static function add_rewrite_rule() {
		add_rewrite_rule( '^llms\.txt$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
	}

	/**
	 * Register query var.
	 *
	 * @param array $vars Vars.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Stop WordPress adding a trailing slash to /llms.txt.
	 *
	 * @param string $redirect  Redirect URL.
	 * @param string $requested Requested URL.
	 * @return string|false
	 */
	public static function no_trailing_slash( $redirect, $requested ) {
		return get_query_var( self::QUERY_VAR ) ? false : $redirect;
	}

	/**
	 * Clear the cached file.
	 */
	public static function flush_cache() {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * Output /llms.txt.
	 */
	public static function serve() {
		if ( ! get_query_var( self::QUERY_VAR ) ) {
			return;
		}
		if ( ! Admin::get( 'llms_enabled' ) ) {
			status_header( 404 );
			nocache_headers();
			exit;
		}

		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo self::build(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain-text Markdown, built from sanitized values.
		exit;
	}

	/**
	 * One-line Markdown-safe text.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function line( $text ) {
		$text = wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) );
		return trim( preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Build the llms.txt body (cached for 12 hours or until content changes).
	 *
	 * @return string
	 */
	public static function build() {
		$cached = get_transient( self::CACHE_KEY );
		if ( is_string( $cached ) ) {
			return $cached;
		}

		$out   = array();
		$out[] = '# ' . self::line( get_bloginfo( 'name' ) );
		$out[] = '';
		$tag   = self::line( get_bloginfo( 'description' ) );
		if ( '' !== $tag ) {
			$out[] = '> ' . $tag;
			$out[] = '';
		}
		$intro = trim( (string) Admin::get( 'llms_intro' ) );
		if ( '' !== $intro ) {
			$out[] = wp_strip_all_tags( $intro );
			$out[] = '';
		}

		$limit = max( 1, (int) Admin::get( 'llms_limit' ) );
		foreach ( (array) Admin::get( 'llms_post_types' ) as $type ) {
			$obj = get_post_type_object( $type );
			if ( ! $obj || ! $obj->public ) {
				continue;
			}
			$posts = get_posts(
				array(
					'post_type'        => $type,
					'post_status'      => 'publish',
					'posts_per_page'   => $limit,
					'orderby'          => 'page' === $type ? 'menu_order title' : 'modified',
					'order'            => 'page' === $type ? 'ASC' : 'DESC',
					'has_password'     => false,
					'suppress_filters' => false,
				)
			);
			if ( ! $posts ) {
				continue;
			}
			$out[] = '## ' . self::line( $obj->labels->name );
			$out[] = '';
			foreach ( $posts as $post ) {
				$excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( strip_shortcodes( $post->post_content ), 25, '…' );
				$item    = '- [' . self::line( get_the_title( $post ) ) . '](' . esc_url_raw( get_permalink( $post ) ) . ')';
				$excerpt = self::line( $excerpt );
				if ( '' !== $excerpt ) {
					$item .= ': ' . $excerpt;
				}
				$out[] = $item;
			}
			$out[] = '';
		}

		$body = implode( "\n", $out );
		$body = (string) apply_filters( 'sharks_seo_geo_llms_txt', $body );
		set_transient( self::CACHE_KEY, $body, 12 * HOUR_IN_SECONDS );
		return $body;
	}
}
