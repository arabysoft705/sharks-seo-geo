<?php
/**
 * Settings page: Settings → SEO & GEO Toolkit.
 *
 * @package SharksSeoGeo
 */

namespace Sharks_SEO_GEO;

defined( 'ABSPATH' ) || exit;

/**
 * Options storage and admin screen.
 */
class Admin {

	const OPTION = 'sharks_seo_geo_settings';
	const SLUG   = 'sharks-seo-geo';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'llms_enabled'    => 1,
			'llms_intro'      => '',
			'llms_post_types' => array( 'page', 'post' ),
			'llms_limit'      => 50,
			'rate_limit'      => 10,
		);
	}

	/**
	 * Read one setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$opts = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		return isset( $opts[ $key ] ) ? $opts[ $key ] : null;
	}

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SHARKS_SEO_GEO_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Settings', 'sharks-seo-geo' ) . '</a>' );
		return $links;
	}

	/**
	 * Add the page.
	 */
	public static function menu() {
		add_options_page(
			__( 'SEO & GEO Toolkit', 'sharks-seo-geo' ),
			__( 'SEO & GEO Toolkit', 'sharks-seo-geo' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Register the option with sanitization.
	 */
	public static function register_settings() {
		register_setting(
			self::SLUG,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = (array) $input;
		$types = array();
		if ( ! empty( $input['llms_post_types'] ) && is_array( $input['llms_post_types'] ) ) {
			foreach ( $input['llms_post_types'] as $type ) {
				$type = sanitize_key( $type );
				if ( post_type_exists( $type ) ) {
					$types[] = $type;
				}
			}
		}
		Llms_Txt::flush_cache();
		return array(
			'llms_enabled'    => empty( $input['llms_enabled'] ) ? 0 : 1,
			'llms_intro'      => isset( $input['llms_intro'] ) ? sanitize_textarea_field( $input['llms_intro'] ) : '',
			'llms_post_types' => $types,
			'llms_limit'      => isset( $input['llms_limit'] ) ? min( 500, max( 1, absint( $input['llms_limit'] ) ) ) : 50,
			'rate_limit'      => isset( $input['rate_limit'] ) ? min( 1000, absint( $input['rate_limit'] ) ) : 10,
		);
	}

	/**
	 * Render the settings page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$opts     = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		$name     = self::OPTION;
		$types    = get_post_types( array( 'public' => true ), 'objects' );
		$llms_url = home_url( '/llms.txt' );
		$physical = file_exists( trailingslashit( ABSPATH ) . 'llms.txt' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SEO & GEO Toolkit', 'sharks-seo-geo' ); ?></h1>
			<p><?php esc_html_e( 'Free tools for search engines (SEO) and AI answer engines (GEO). Add them to any page with the shortcode below.', 'sharks-seo-geo' ); ?></p>

			<h2><?php esc_html_e( 'Shortcodes', 'sharks-seo-geo' ); ?></h2>
			<table class="widefat striped" style="max-width:760px">
				<tbody>
					<tr><td><code>[sharks_seo_geo]</code></td><td><?php esc_html_e( 'All tools in tabs', 'sharks-seo-geo' ); ?></td></tr>
					<tr><td><code>[sharks_seo_geo tool="analyzer"]</code></td><td><?php esc_html_e( 'SEO & GEO page analyzer', 'sharks-seo-geo' ); ?></td></tr>
					<tr><td><code>[sharks_seo_geo tool="serp"]</code></td><td><?php esc_html_e( 'Google result preview', 'sharks-seo-geo' ); ?></td></tr>
					<tr><td><code>[sharks_seo_geo tool="schema"]</code></td><td><?php esc_html_e( 'Schema (JSON-LD) generator', 'sharks-seo-geo' ); ?></td></tr>
					<tr><td><code>[sharks_seo_geo tool="density"]</code></td><td><?php esc_html_e( 'Keyword density (Arabic aware)', 'sharks-seo-geo' ); ?></td></tr>
				</tbody>
			</table>

			<form method="post" action="options.php">
				<?php settings_fields( self::SLUG ); ?>
				<h2><?php esc_html_e( 'llms.txt', 'sharks-seo-geo' ); ?></h2>
				<?php if ( $physical ) : ?>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'A physical llms.txt file exists in your site root; your web server will serve it instead of the generated one.', 'sharks-seo-geo' ); ?></p></div>
				<?php endif; ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Generate /llms.txt', 'sharks-seo-geo' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[llms_enabled]" value="1" <?php checked( $opts['llms_enabled'] ); ?>> <?php esc_html_e( 'Serve an automatic llms.txt that lists your key content for AI models', 'sharks-seo-geo' ); ?></label>
							<p class="description"><a href="<?php echo esc_url( $llms_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $llms_url ); ?></a></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ssg-intro"><?php esc_html_e( 'Introduction', 'sharks-seo-geo' ); ?></label></th>
						<td><textarea id="ssg-intro" class="large-text" rows="4" name="<?php echo esc_attr( $name ); ?>[llms_intro]"><?php echo esc_textarea( $opts['llms_intro'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'A few sentences on who you are, what you offer and where you operate.', 'sharks-seo-geo' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Content types', 'sharks-seo-geo' ); ?></th>
						<td>
							<?php foreach ( $types as $type ) : ?>
								<?php
								if ( 'attachment' === $type->name ) {
									continue;
								}
								?>
								<label style="display:inline-block;margin-inline-end:16px"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[llms_post_types][]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, (array) $opts['llms_post_types'], true ) ); ?>> <?php echo esc_html( $type->labels->name ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ssg-limit"><?php esc_html_e( 'Items per type', 'sharks-seo-geo' ); ?></label></th>
						<td><input id="ssg-limit" type="number" min="1" max="500" name="<?php echo esc_attr( $name ); ?>[llms_limit]" value="<?php echo esc_attr( $opts['llms_limit'] ); ?>"></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Analyzer', 'sharks-seo-geo' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ssg-rate"><?php esc_html_e( 'Analyses per visitor', 'sharks-seo-geo' ); ?></label></th>
						<td><input id="ssg-rate" type="number" min="0" max="1000" name="<?php echo esc_attr( $name ); ?>[rate_limit]" value="<?php echo esc_attr( $opts['rate_limit'] ); ?>">
						<p class="description"><?php esc_html_e( 'Maximum analyses per IP address every 10 minutes (0 = unlimited). Administrators are never limited.', 'sharks-seo-geo' ); ?></p></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Try it', 'sharks-seo-geo' ); ?></h2>
			<div style="max-width:960px"><?php echo Shortcode::render( array( 'tool' => 'all' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside render(). ?></div>
		</div>
		<?php
	}
}
