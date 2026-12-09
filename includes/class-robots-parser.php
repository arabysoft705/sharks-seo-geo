<?php
/**
 * Minimal robots.txt parser following RFC 9309 matching rules.
 *
 * Pure PHP with no WordPress dependency, so it can be unit-tested directly.
 *
 * @package SharksSeoGeo
 */

namespace Sharks_SEO_GEO;

/**
 * Parses robots.txt and answers "may this user agent fetch this path?".
 */
class Robots_Parser {

	/**
	 * Parsed groups: each is [ 'agents' => string[], 'rules' => [ [ 'allow' => bool, 'path' => string ] ] ].
	 *
	 * @var array
	 */
	private $groups = array();

	/**
	 * Constructor.
	 *
	 * @param string $content Raw robots.txt body.
	 */
	public function __construct( $content ) {
		$this->parse( (string) $content );
	}

	/**
	 * Parse robots.txt into groups.
	 *
	 * @param string $content Raw robots.txt body.
	 */
	private function parse( $content ) {
		$lines         = preg_split( '/\r\n|\r|\n/', $content );
		$current       = null;
		$last_was_rule = false;

		foreach ( $lines as $line ) {
			$line = preg_replace( '/#.*$/', '', $line );
			$line = trim( $line );
			if ( '' === $line || false === strpos( $line, ':' ) ) {
				continue;
			}

			list( $key, $value ) = array_map( 'trim', explode( ':', $line, 2 ) );
			$key                 = strtolower( $key );

			if ( 'user-agent' === $key ) {
				// A user-agent line after rules starts a new group.
				if ( null === $current || $last_was_rule ) {
					if ( null !== $current ) {
						$this->groups[] = $current;
					}
					$current = array(
						'agents' => array(),
						'rules'  => array(),
					);
				}
				$current['agents'][] = strtolower( $value );
				$last_was_rule       = false;
			} elseif ( ( 'allow' === $key || 'disallow' === $key ) && null !== $current ) {
				$current['rules'][] = array(
					'allow' => ( 'allow' === $key ),
					'path'  => $value,
				);
				$last_was_rule      = true;
			}
		}

		if ( null !== $current ) {
			$this->groups[] = $current;
		}
	}

	/**
	 * Collect the rules that apply to a user agent (specific groups first, then "*").
	 *
	 * @param string $user_agent Product token, e.g. "GPTBot".
	 * @return array|null Rules, or null when no group applies.
	 */
	private function rules_for( $user_agent ) {
		$ua       = strtolower( $user_agent );
		$specific = array();
		$wildcard = null;

		foreach ( $this->groups as $group ) {
			foreach ( $group['agents'] as $agent ) {
				if ( '*' === $agent ) {
					$wildcard = array_merge( (array) $wildcard, $group['rules'] );
				} elseif ( '' !== $agent && ( $agent === $ua || 0 === strpos( $ua, $agent ) ) ) {
					$specific = array_merge( $specific, $group['rules'] );
				}
			}
		}

		if ( ! empty( $specific ) ) {
			return $specific;
		}

		// A matching group with no rules still overrides "*".
		foreach ( $this->groups as $group ) {
			if ( in_array( $ua, $group['agents'], true ) ) {
				return array();
			}
		}

		return $wildcard;
	}

	/**
	 * Whether a group explicitly names this user agent.
	 *
	 * @param string $user_agent Product token.
	 * @return bool
	 */
	public function names_agent( $user_agent ) {
		$ua = strtolower( $user_agent );
		foreach ( $this->groups as $group ) {
			foreach ( $group['agents'] as $agent ) {
				if ( '*' !== $agent && '' !== $agent && ( $agent === $ua || 0 === strpos( $ua, $agent ) ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Is the path allowed for the user agent? Longest match wins; Allow wins ties.
	 *
	 * @param string $user_agent Product token.
	 * @param string $path       URL path, e.g. "/blog/post".
	 * @return bool
	 */
	public function is_allowed( $user_agent, $path = '/' ) {
		$rules = $this->rules_for( $user_agent );
		if ( empty( $rules ) ) {
			return true;
		}

		$best_len   = -1;
		$best_allow = true;

		foreach ( $rules as $rule ) {
			if ( '' === $rule['path'] ) {
				continue; // "Disallow:" with no value allows everything.
			}
			if ( self::path_matches( $rule['path'], $path ) ) {
				$len = strlen( $rule['path'] );
				if ( $len > $best_len || ( $len === $best_len && $rule['allow'] ) ) {
					$best_len   = $len;
					$best_allow = $rule['allow'];
				}
			}
		}

		return $best_allow;
	}

	/**
	 * Match a robots pattern (supports "*" and trailing "$") against a path.
	 *
	 * @param string $pattern Rule path.
	 * @param string $path    Request path.
	 * @return bool
	 */
	public static function path_matches( $pattern, $path ) {
		$anchored = ( '$' === substr( $pattern, -1 ) );
		if ( $anchored ) {
			$pattern = substr( $pattern, 0, -1 );
		}
		$regex = '#^' . str_replace( '\*', '.*', preg_quote( $pattern, '#' ) ) . ( $anchored ? '$' : '' ) . '#';
		return (bool) preg_match( $regex, $path );
	}
}
