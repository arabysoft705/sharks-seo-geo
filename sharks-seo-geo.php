<?php
/**
 * Plugin Name:       Sharks SEO & GEO Toolkit
 * Plugin URI:        https://github.com/arabysoft705/sharks-seo-geo
 * Description:       Free, open-source SEO and GEO (Generative Engine Optimization) tools for any WordPress site: page analyzer, AI-crawler access check, llms.txt generator, SERP preview, schema generator and Arabic-aware keyword density.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Eslam Ramadan — SEO Sharks
 * Author URI:        https://seosharks.net
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       sharks-seo-geo
 * Domain Path:       /languages
 *
 * @package SharksSeoGeo
 */

defined( 'ABSPATH' ) || exit;

define( 'SHARKS_SEO_GEO_VERSION', '1.0.0' );
define( 'SHARKS_SEO_GEO_FILE', __FILE__ );
define( 'SHARKS_SEO_GEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'SHARKS_SEO_GEO_URL', plugin_dir_url( __FILE__ ) );

require_once SHARKS_SEO_GEO_DIR . 'includes/class-robots-parser.php';
require_once SHARKS_SEO_GEO_DIR . 'includes/class-analyzer.php';
require_once SHARKS_SEO_GEO_DIR . 'includes/class-fetcher.php';
require_once SHARKS_SEO_GEO_DIR . 'includes/class-rest.php';
require_once SHARKS_SEO_GEO_DIR . 'includes/class-shortcode.php';
require_once SHARKS_SEO_GEO_DIR . 'includes/class-llms-txt.php';
require_once SHARKS_SEO_GEO_DIR . 'includes/class-admin.php';

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'sharks-seo-geo', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

		Sharks_SEO_GEO\Rest::init();
		Sharks_SEO_GEO\Shortcode::init();
		Sharks_SEO_GEO\Llms_Txt::init();
		Sharks_SEO_GEO\Admin::init();
	}
);

register_activation_hook(
	__FILE__,
	static function () {
		Sharks_SEO_GEO\Llms_Txt::add_rewrite_rule();
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		flush_rewrite_rules();
	}
);
