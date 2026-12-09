<?php
/**
 * [sharks_seo_geo] shortcode and front-end assets.
 *
 * @package SharksSeoGeo
 */

namespace Sharks_SEO_GEO;

defined( 'ABSPATH' ) || exit;

/**
 * Usage:
 *   [sharks_seo_geo]                  all tools in tabs
 *   [sharks_seo_geo tool="analyzer"]  SEO + GEO page analyzer
 *   [sharks_seo_geo tool="serp"]      Google result preview
 *   [sharks_seo_geo tool="schema"]    JSON-LD schema generator
 *   [sharks_seo_geo tool="density"]   keyword density (Arabic aware)
 */
class Shortcode {

	const TOOLS = array( 'analyzer', 'serp', 'schema', 'density' );

	/**
	 * Hook up.
	 */
	public static function init() {
		add_shortcode( 'sharks_seo_geo', array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register (not enqueue) assets; they load only where the shortcode is used.
	 */
	public static function register_assets() {
		wp_register_style( 'sharks-seo-geo', SHARKS_SEO_GEO_URL . 'assets/css/tools.css', array(), SHARKS_SEO_GEO_VERSION );
		wp_register_script( 'sharks-seo-geo', SHARKS_SEO_GEO_URL . 'assets/js/tools.js', array(), SHARKS_SEO_GEO_VERSION, true );
		wp_localize_script(
			'sharks-seo-geo',
			'SharksSeoGeo',
			array(
				'restUrl' => esc_url_raw( rest_url( Rest::NS . '/analyze' ) ),
				'i18n'    => self::strings(),
			)
		);
	}

	/**
	 * Strings used by the JavaScript UI (translatable through the .po file).
	 *
	 * @return array
	 */
	public static function strings() {
		return array(
			'tabAnalyzer'    => __( 'SEO & GEO analyzer', 'sharks-seo-geo' ),
			'tabSerp'        => __( 'SERP preview', 'sharks-seo-geo' ),
			'tabSchema'      => __( 'Schema generator', 'sharks-seo-geo' ),
			'tabDensity'     => __( 'Keyword density', 'sharks-seo-geo' ),
			'urlPlaceholder' => __( 'https://example.com/page', 'sharks-seo-geo' ),
			'analyze'        => __( 'Analyze', 'sharks-seo-geo' ),
			'analyzing'      => __( 'Analyzing… this can take up to 30 seconds.', 'sharks-seo-geo' ),
			'seoScore'       => __( 'SEO score', 'sharks-seo-geo' ),
			'geoScore'       => __( 'GEO score (AI search)', 'sharks-seo-geo' ),
			'seoChecks'      => __( 'Search engine optimization', 'sharks-seo-geo' ),
			'geoChecks'      => __( 'Generative engine optimization', 'sharks-seo-geo' ),
			'crawlers'       => __( 'AI crawler access (robots.txt)', 'sharks-seo-geo' ),
			'bot'            => __( 'Bot', 'sharks-seo-geo' ),
			'owner'          => __( 'Company', 'sharks-seo-geo' ),
			'purpose'        => __( 'Purpose', 'sharks-seo-geo' ),
			'access'         => __( 'Access', 'sharks-seo-geo' ),
			'allowed'        => __( 'Allowed', 'sharks-seo-geo' ),
			'blocked'        => __( 'Blocked', 'sharks-seo-geo' ),
			'training'       => __( 'Model training', 'sharks-seo-geo' ),
			'search'         => __( 'AI search', 'sharks-seo-geo' ),
			'user'           => __( 'User requests', 'sharks-seo-geo' ),
			'pass'           => __( 'Pass', 'sharks-seo-geo' ),
			'warn'           => __( 'Improve', 'sharks-seo-geo' ),
			'fail'           => __( 'Fix', 'sharks-seo-geo' ),
			'error'          => __( 'Something went wrong. Please try again.', 'sharks-seo-geo' ),
			'title'          => __( 'Title', 'sharks-seo-geo' ),
			'description'    => __( 'Description', 'sharks-seo-geo' ),
			'url'            => __( 'URL', 'sharks-seo-geo' ),
			'chars'          => __( 'characters', 'sharks-seo-geo' ),
			'desktop'        => __( 'Desktop', 'sharks-seo-geo' ),
			'mobile'         => __( 'Mobile', 'sharks-seo-geo' ),
			'schemaType'     => __( 'Schema type', 'sharks-seo-geo' ),
			'faq'            => __( 'FAQ page', 'sharks-seo-geo' ),
			'article'        => __( 'Article', 'sharks-seo-geo' ),
			'localBusiness'  => __( 'Local business', 'sharks-seo-geo' ),
			'organization'   => __( 'Organization', 'sharks-seo-geo' ),
			'question'       => __( 'Question', 'sharks-seo-geo' ),
			'answer'         => __( 'Answer', 'sharks-seo-geo' ),
			'addQuestion'    => __( '+ Add question', 'sharks-seo-geo' ),
			'remove'         => __( 'Remove', 'sharks-seo-geo' ),
			'headline'       => __( 'Headline', 'sharks-seo-geo' ),
			'authorName'     => __( 'Author name', 'sharks-seo-geo' ),
			'authorUrl'      => __( 'Author profile URL', 'sharks-seo-geo' ),
			'image'          => __( 'Image URL', 'sharks-seo-geo' ),
			'published'      => __( 'Date published', 'sharks-seo-geo' ),
			'modified'       => __( 'Date modified', 'sharks-seo-geo' ),
			'publisher'      => __( 'Publisher name', 'sharks-seo-geo' ),
			'logo'           => __( 'Logo URL', 'sharks-seo-geo' ),
			'name'           => __( 'Name', 'sharks-seo-geo' ),
			'phone'          => __( 'Phone', 'sharks-seo-geo' ),
			'street'         => __( 'Street address', 'sharks-seo-geo' ),
			'city'           => __( 'City', 'sharks-seo-geo' ),
			'country'        => __( 'Country code (e.g. SA, EG)', 'sharks-seo-geo' ),
			'priceRange'     => __( 'Price range (e.g. $$)', 'sharks-seo-geo' ),
			'sameAs'         => __( 'Social profiles (one URL per line)', 'sharks-seo-geo' ),
			'copy'           => __( 'Copy code', 'sharks-seo-geo' ),
			'copied'         => __( 'Copied!', 'sharks-seo-geo' ),
			'schemaHint'     => __( 'Paste this into the page <head> or use your SEO plugin\'s custom schema field. Validate it at validator.schema.org.', 'sharks-seo-geo' ),
			'pasteText'      => __( 'Paste your article text here…', 'sharks-seo-geo' ),
			'focusKeyword'   => __( 'Focus keyword (optional)', 'sharks-seo-geo' ),
			'words'          => __( 'Words', 'sharks-seo-geo' ),
			'uniqueWords'    => __( 'Unique words', 'sharks-seo-geo' ),
			'readTime'       => __( 'Reading time (min)', 'sharks-seo-geo' ),
			'keywordUses'    => __( 'Focus keyword uses', 'sharks-seo-geo' ),
			'density'        => __( 'Density', 'sharks-seo-geo' ),
			'phrase'         => __( 'Phrase', 'sharks-seo-geo' ),
			'count'          => __( 'Count', 'sharks-seo-geo' ),
			'oneWord'        => __( '1 word', 'sharks-seo-geo' ),
			'twoWords'       => __( '2 words', 'sharks-seo-geo' ),
			'threeWords'     => __( '3 words', 'sharks-seo-geo' ),
			'densityHigh'    => __( 'Over 3% can read as keyword stuffing. Use synonyms and related terms instead.', 'sharks-seo-geo' ),
			'densityLow'     => __( 'Under 0.5% — mention the keyword in the intro, a heading and the conclusion.', 'sharks-seo-geo' ),
			'densityOk'      => __( 'Natural keyword density.', 'sharks-seo-geo' ),
		);
	}

	/**
	 * Render the shortcode.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function render( $atts = array() ) {
		$atts = shortcode_atts( array( 'tool' => 'all' ), $atts, 'sharks_seo_geo' );
		$tool = sanitize_key( $atts['tool'] );
		$list = in_array( $tool, self::TOOLS, true ) ? array( $tool ) : self::TOOLS;

		wp_enqueue_style( 'sharks-seo-geo' );
		wp_enqueue_script( 'sharks-seo-geo' );

		return sprintf(
			'<div class="ssg" dir="%1$s" data-tools="%2$s"><noscript>%3$s</noscript></div>',
			is_rtl() ? 'rtl' : 'ltr',
			esc_attr( implode( ',', $list ) ),
			esc_html__( 'Please enable JavaScript to use these tools.', 'sharks-seo-geo' )
		);
	}
}
