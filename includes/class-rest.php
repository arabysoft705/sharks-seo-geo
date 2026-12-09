<?php
/**
 * REST API endpoint for the analyzer.
 *
 * @package SharksSeoGeo
 */

namespace Sharks_SEO_GEO;

defined( 'ABSPATH' ) || exit;

/**
 * POST /wp-json/sharks-seo-geo/v1/analyze { "url": "https://example.com" }
 */
class Rest {

	const NS = 'sharks-seo-geo/v1';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register routes.
	 */
	public static function register() {
		register_rest_route(
			self::NS,
			'/analyze',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'analyze' ),
				// Public tool for site visitors; abuse is limited by rate limiting below.
				'permission_callback' => '__return_true',
				'args'                => array(
					'url' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Per-IP rate limit (requests per 10 minutes, filterable / set in settings).
	 *
	 * @return bool True when the request may proceed.
	 */
	private static function within_rate_limit() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		$limit = (int) apply_filters( 'sharks_seo_geo_rate_limit', (int) Admin::get( 'rate_limit' ) );
		if ( $limit <= 0 ) {
			return true;
		}
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key   = 'sharks_seo_geo_rl_' . md5( $ip . wp_salt( 'nonce' ) );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Handle an analysis request.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function analyze( \WP_REST_Request $request ) {
		if ( ! self::within_rate_limit() ) {
			return new \WP_Error( 'rate_limited', __( 'Too many analyses from your connection. Please wait a few minutes and try again.', 'sharks-seo-geo' ), array( 'status' => 429 ) );
		}

		$report = Fetcher::analyze( $request->get_param( 'url' ) );
		if ( is_wp_error( $report ) ) {
			$report->add_data( array( 'status' => 400 ) );
			return $report;
		}
		return rest_ensure_response( $report );
	}
}
