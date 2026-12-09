<?php
/**
 * Fetches a page plus its robots.txt and llms.txt safely.
 *
 * @package SharksSeoGeo
 */

namespace Sharks_SEO_GEO;

defined( 'ABSPATH' ) || exit;

/**
 * Remote fetching with SSRF protection (wp_safe_remote_get) and caching.
 */
class Fetcher {

	const MAX_BYTES = 3145728; // 3 MB.

	/**
	 * Normalise and validate a user-supplied URL.
	 *
	 * @param string $url Raw input.
	 * @return string|\WP_Error
	 */
	public static function normalize_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return new \WP_Error( 'empty_url', __( 'Please enter a URL.', 'sharks-seo-geo' ) );
		}
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			$url = 'https://' . $url;
		}
		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( ! $url || ! wp_http_validate_url( $url ) ) {
			return new \WP_Error( 'invalid_url', __( 'This URL is not valid or points to a private address.', 'sharks-seo-geo' ) );
		}
		return $url;
	}

	/**
	 * Request arguments.
	 *
	 * @return array
	 */
	private static function args() {
		return array(
			'timeout'             => 15,
			'redirection'         => 5,
			'limit_response_size' => self::MAX_BYTES,
			'user-agent'          => 'Mozilla/5.0 (compatible; SharksSEOGEO/' . SHARKS_SEO_GEO_VERSION . '; +https://github.com/arabysoft705/sharks-seo-geo)',
			'headers'             => array( 'Accept' => 'text/html,application/xhtml+xml,text/plain;q=0.9,*/*;q=0.8' ),
		);
	}

	/**
	 * Fetch everything needed for an analysis.
	 *
	 * @param string $url Validated URL.
	 * @return array|\WP_Error [ html, final_url, robots, has_llms_txt ].
	 */
	public static function fetch( $url ) {
		$response = wp_safe_remote_get( $url, self::args() );
		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'fetch_failed', sprintf( /* translators: %s: error message. */ __( 'Could not fetch the page: %s', 'sharks-seo-geo' ), $response->get_error_message() ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 400 ) {
			return new \WP_Error( 'http_error', sprintf( /* translators: %d: HTTP status code. */ __( 'The page returned HTTP %d.', 'sharks-seo-geo' ), $code ) );
		}

		$type = (string) wp_remote_retrieve_header( $response, 'content-type' );
		if ( '' !== $type && false === stripos( $type, 'html' ) ) {
			return new \WP_Error( 'not_html', __( 'The URL is not an HTML page.', 'sharks-seo-geo' ) );
		}

		$final = $url;
		if ( isset( $response['http_response'] ) && is_object( $response['http_response'] ) && method_exists( $response['http_response'], 'get_response_object' ) ) {
			$obj = $response['http_response']->get_response_object();
			if ( ! empty( $obj->url ) ) {
				$final = $obj->url;
			}
		}

		$parts  = wp_parse_url( $final );
		$origin = $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );

		$robots   = null;
		$robots_r = wp_safe_remote_get( $origin . '/robots.txt', self::args() );
		if ( ! is_wp_error( $robots_r ) && 200 === (int) wp_remote_retrieve_response_code( $robots_r ) ) {
			$robots = (string) wp_remote_retrieve_body( $robots_r );
		}

		$llms   = wp_safe_remote_get( $origin . '/llms.txt', self::args() );
		$has_lt = ! is_wp_error( $llms )
			&& 200 === (int) wp_remote_retrieve_response_code( $llms )
			&& false === stripos( (string) wp_remote_retrieve_header( $llms, 'content-type' ), 'html' );

		return array(
			'html'         => (string) wp_remote_retrieve_body( $response ),
			'final_url'    => $final,
			'robots'       => $robots,
			'has_llms_txt' => $has_lt,
		);
	}

	/**
	 * Fetch and analyse, with a one-hour cache per URL.
	 *
	 * @param string $url Raw URL.
	 * @return array|\WP_Error Report.
	 */
	public static function analyze( $url ) {
		$url = self::normalize_url( $url );
		if ( is_wp_error( $url ) ) {
			return $url;
		}

		$key    = 'sharks_seo_geo_' . md5( $url );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$data = self::fetch( $url );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$analyzer = new Analyzer( $data['html'], $data['final_url'], $data['robots'], $data['has_llms_txt'] );
		$report   = $analyzer->analyze();
		$report['analyzedAt'] = gmdate( 'c' );

		set_transient( $key, $report, HOUR_IN_SECONDS );
		return $report;
	}
}
