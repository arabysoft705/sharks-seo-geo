<?php
/**
 * SEO + GEO page analyzer.
 *
 * Works on raw HTML with no WordPress dependency so it can be unit-tested
 * and reused outside WordPress.
 *
 * @package SharksSeoGeo
 */

namespace Sharks_SEO_GEO;

/**
 * Translate through WordPress when it is loaded; plain string otherwise.
 *
 * @param string $text Text.
 * @return string
 */
function t( $text ) {
	return function_exists( '__' ) ? __( $text, 'sharks-seo-geo' ) : $text; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

/**
 * Analyzes one page for classic SEO and for GEO (visibility in AI answer engines).
 */
class Analyzer {

	/**
	 * AI crawlers checked in robots.txt: token => [ owner, purpose ].
	 */
	const AI_CRAWLERS = array(
		'GPTBot'          => array( 'OpenAI', 'training' ),
		'OAI-SearchBot'   => array( 'OpenAI', 'search' ),
		'ChatGPT-User'    => array( 'OpenAI', 'user' ),
		'ClaudeBot'       => array( 'Anthropic', 'training' ),
		'Claude-SearchBot' => array( 'Anthropic', 'search' ),
		'Claude-User'     => array( 'Anthropic', 'user' ),
		'PerplexityBot'   => array( 'Perplexity', 'search' ),
		'Google-Extended' => array( 'Google', 'training' ),
		'Bingbot'         => array( 'Microsoft', 'search' ),
		'CCBot'           => array( 'Common Crawl', 'training' ),
	);

	const STATUS_PASS = 'pass';
	const STATUS_WARN = 'warn';
	const STATUS_FAIL = 'fail';

	/** @var string */
	private $url;
	/** @var \DOMDocument */
	private $dom;
	/** @var \DOMXPath */
	private $xpath;
	/** @var string|null */
	private $robots;
	/** @var bool|null */
	private $has_llms_txt;
	/** @var array */
	private $checks = array();
	/** @var string */
	private $text = '';
	/** @var array */
	private $json_ld = array();

	/**
	 * Constructor.
	 *
	 * @param string      $html         Page HTML.
	 * @param string      $url          Final page URL.
	 * @param string|null $robots       robots.txt body, or null if missing.
	 * @param bool|null   $has_llms_txt Whether /llms.txt exists (null = unknown).
	 */
	public function __construct( $html, $url, $robots = null, $has_llms_txt = null ) {
		$this->url          = (string) $url;
		$this->robots       = $robots;
		$this->has_llms_txt = $has_llms_txt;

		$this->dom = new \DOMDocument();
		$previous  = libxml_use_internal_errors( true );
		// Force UTF-8 so Arabic text is decoded correctly.
		$this->dom->loadHTML( '<?xml encoding="UTF-8">' . (string) $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$this->xpath = new \DOMXPath( $this->dom );
	}

	/**
	 * Run every check.
	 *
	 * @return array Report with scores and checks.
	 */
	public function analyze() {
		$this->checks = array();
		$this->extract_text();
		$this->extract_json_ld();

		$this->check_title();
		$this->check_meta_description();
		$this->check_h1();
		$this->check_heading_order();
		$this->check_canonical();
		$this->check_indexable();
		$this->check_lang();
		$this->check_viewport();
		$this->check_https();
		$this->check_images_alt();
		$this->check_word_count();
		$this->check_links();
		$this->check_open_graph();

		$this->check_ai_crawlers();
		$this->check_llms_txt();
		$this->check_structured_data();
		$this->check_author();
		$this->check_dates();
		$this->check_question_headings();
		$this->check_structure_blocks();
		$this->check_answer_paragraphs();
		$this->check_facts_and_sources();
		$this->check_faq();

		return array(
			'url'       => $this->url,
			'title'     => $this->first_text( '//title' ),
			'scores'    => array(
				'seo' => $this->score( 'seo' ),
				'geo' => $this->score( 'geo' ),
			),
			'checks'    => $this->checks,
			'crawlers'  => $this->crawler_table(),
			'schemas'   => $this->schema_types(),
			'wordCount' => $this->word_count(),
		);
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Record a check result.
	 *
	 * @param string $group   seo|geo.
	 * @param string $id      Machine id.
	 * @param string $status  pass|warn|fail.
	 * @param int    $weight  Points.
	 * @param string $title   Short label.
	 * @param string $message Explanation / fix.
	 * @param mixed  $value   Measured value.
	 */
	private function add( $group, $id, $status, $weight, $title, $message, $value = null ) {
		$this->checks[] = array(
			'group'   => $group,
			'id'      => $id,
			'status'  => $status,
			'weight'  => $weight,
			'title'   => $title,
			'message' => $message,
			'value'   => $value,
		);
	}

	/**
	 * Score a group 0–100 (pass = full weight, warn = half).
	 *
	 * @param string $group Group.
	 * @return int
	 */
	private function score( $group ) {
		$total = 0;
		$got   = 0;
		foreach ( $this->checks as $check ) {
			if ( $check['group'] !== $group ) {
				continue;
			}
			$total += $check['weight'];
			if ( self::STATUS_PASS === $check['status'] ) {
				$got += $check['weight'];
			} elseif ( self::STATUS_WARN === $check['status'] ) {
				$got += $check['weight'] / 2;
			}
		}
		return $total ? (int) round( 100 * $got / $total ) : 0;
	}

	/**
	 * Text of the first node matching an XPath query.
	 *
	 * @param string $query XPath.
	 * @return string
	 */
	private function first_text( $query ) {
		$nodes = $this->xpath->query( $query );
		return ( $nodes && $nodes->length ) ? self::clean( $nodes->item( 0 )->textContent ) : '';
	}

	/**
	 * Attribute value of the first matching node.
	 *
	 * @param string $query XPath.
	 * @param string $attr  Attribute.
	 * @return string
	 */
	private function first_attr( $query, $attr ) {
		$nodes = $this->xpath->query( $query );
		if ( $nodes && $nodes->length && $nodes->item( 0 ) instanceof \DOMElement ) {
			return trim( $nodes->item( 0 )->getAttribute( $attr ) );
		}
		return '';
	}

	/**
	 * Meta tag content by name or property (case-insensitive).
	 *
	 * @param string $name Name or property.
	 * @return string
	 */
	private function meta( $name ) {
		$name = strtolower( $name );
		$q    = "//meta[translate(@name,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')='$name' or translate(@property,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')='$name']";
		return $this->first_attr( $q, 'content' );
	}

	/**
	 * Collapse whitespace.
	 *
	 * @param string $s String.
	 * @return string
	 */
	private static function clean( $s ) {
		return trim( preg_replace( '/\s+/u', ' ', (string) $s ) );
	}

	/**
	 * Multibyte-safe length.
	 *
	 * @param string $s String.
	 * @return int
	 */
	private static function len( $s ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $s, 'UTF-8' ) : strlen( utf8_decode( $s ) );
	}

	/**
	 * Count words (Unicode aware, works for Arabic).
	 *
	 * @param string $s Text.
	 * @return int
	 */
	private static function count_words( $s ) {
		return (int) preg_match_all( '/[\p{L}\p{N}][\p{L}\p{N}\p{Mn}\'’-]*/u', $s );
	}

	/**
	 * Visible text of <body>, without scripts, styles and navigation chrome.
	 */
	private function extract_text() {
		$body = $this->xpath->query( '//body' );
		if ( ! $body || ! $body->length ) {
			$this->text = '';
			return;
		}
		$clone = $body->item( 0 )->cloneNode( true );
		$doc   = new \DOMDocument();
		$doc->appendChild( $doc->importNode( $clone, true ) );
		$xp = new \DOMXPath( $doc );
		foreach ( $xp->query( '//script|//style|//noscript|//template|//svg|//nav|//header|//footer' ) as $node ) {
			$node->parentNode->removeChild( $node );
		}
		$this->text = self::clean( $doc->textContent );
	}

	/**
	 * Main content element (article/main/body).
	 *
	 * @return \DOMNode|null
	 */
	private function content_root() {
		foreach ( array( '//article', '//main', '//*[@role="main"]', '//body' ) as $q ) {
			$n = $this->xpath->query( $q );
			if ( $n && $n->length ) {
				return $n->item( 0 );
			}
		}
		return null;
	}

	/**
	 * Word count of visible text.
	 *
	 * @return int
	 */
	private function word_count() {
		return self::count_words( $this->text );
	}

	/**
	 * Parse every JSON-LD block, flattening @graph arrays.
	 */
	private function extract_json_ld() {
		$this->json_ld = array();
		foreach ( $this->xpath->query( '//script[@type="application/ld+json"]' ) as $node ) {
			$data = json_decode( trim( $node->textContent ), true );
			if ( ! is_array( $data ) ) {
				continue;
			}
			$items = isset( $data['@graph'] ) && is_array( $data['@graph'] ) ? $data['@graph'] : ( isset( $data[0] ) ? $data : array( $data ) );
			foreach ( $items as $item ) {
				if ( is_array( $item ) ) {
					$this->json_ld[] = $item;
				}
			}
		}
	}

	/**
	 * All schema.org types found.
	 *
	 * @return string[]
	 */
	private function schema_types() {
		$types = array();
		foreach ( $this->json_ld as $item ) {
			if ( isset( $item['@type'] ) ) {
				foreach ( (array) $item['@type'] as $type ) {
					$types[] = (string) $type;
				}
			}
		}
		foreach ( $this->xpath->query( '//*[@itemtype]' ) as $node ) {
			$types[] = basename( $node->getAttribute( 'itemtype' ) );
		}
		return array_values( array_unique( $types ) );
	}

	/**
	 * Find a property in any JSON-LD item.
	 *
	 * @param string $prop Property.
	 * @return mixed|null
	 */
	private function json_ld_prop( $prop ) {
		foreach ( $this->json_ld as $item ) {
			if ( ! empty( $item[ $prop ] ) ) {
				return $item[ $prop ];
			}
		}
		return null;
	}

	/**
	 * Path of the analysed URL.
	 *
	 * @return string
	 */
	private function path() {
		$path = parse_url( $this->url, PHP_URL_PATH );
		return $path ? $path : '/';
	}

	/**
	 * Host of the analysed URL.
	 *
	 * @return string
	 */
	private function host() {
		return strtolower( (string) parse_url( $this->url, PHP_URL_HOST ) );
	}

	/* ------------------------------------------------------------------ */
	/* SEO checks                                                         */
	/* ------------------------------------------------------------------ */

	private function check_title() {
		$title = $this->first_text( '//head/title' );
		if ( '' === $title ) {
			$title = $this->first_text( '//title' );
		}
		$len = self::len( $title );
		if ( 0 === $len ) {
			$this->add( 'seo', 'title', self::STATUS_FAIL, 10, t( 'Title tag' ), t( 'The page has no <title>. Add a unique title of 30–60 characters with the main keyword near the start.' ), '' );
		} elseif ( $len < 30 || $len > 60 ) {
			/* translators: %d: number of characters. */
			$this->add( 'seo', 'title', self::STATUS_WARN, 10, t( 'Title tag' ), sprintf( t( 'Title is %d characters. Aim for 30–60 so it is not cut off in search results.' ), $len ), $title );
		} else {
			/* translators: %d: number of characters. */
			$this->add( 'seo', 'title', self::STATUS_PASS, 10, t( 'Title tag' ), sprintf( t( 'Good length (%d characters).' ), $len ), $title );
		}
	}

	private function check_meta_description() {
		$desc = $this->meta( 'description' );
		$len  = self::len( $desc );
		if ( 0 === $len ) {
			$this->add( 'seo', 'meta_description', self::STATUS_FAIL, 8, t( 'Meta description' ), t( 'No meta description. Write 70–160 characters that summarise the page and invite the click.' ), '' );
		} elseif ( $len < 70 || $len > 160 ) {
			/* translators: %d: number of characters. */
			$this->add( 'seo', 'meta_description', self::STATUS_WARN, 8, t( 'Meta description' ), sprintf( t( 'Description is %d characters. Aim for 70–160.' ), $len ), $desc );
		} else {
			/* translators: %d: number of characters. */
			$this->add( 'seo', 'meta_description', self::STATUS_PASS, 8, t( 'Meta description' ), sprintf( t( 'Good length (%d characters).' ), $len ), $desc );
		}
	}

	private function check_h1() {
		$nodes = $this->xpath->query( '//h1' );
		$count = $nodes ? $nodes->length : 0;
		if ( 0 === $count ) {
			$this->add( 'seo', 'h1', self::STATUS_FAIL, 8, t( 'H1 heading' ), t( 'No H1 found. Add one H1 that states the main topic of the page.' ), 0 );
		} elseif ( $count > 1 ) {
			/* translators: %d: number of H1 headings. */
			$this->add( 'seo', 'h1', self::STATUS_WARN, 8, t( 'H1 heading' ), sprintf( t( '%d H1 headings found. Keep a single H1 and use H2/H3 for sections.' ), $count ), $count );
		} else {
			$this->add( 'seo', 'h1', self::STATUS_PASS, 8, t( 'H1 heading' ), t( 'Exactly one H1.' ), self::clean( $nodes->item( 0 )->textContent ) );
		}
	}

	private function check_heading_order() {
		$prev    = 0;
		$skipped = array();
		foreach ( $this->xpath->query( '//h1|//h2|//h3|//h4|//h5|//h6' ) as $node ) {
			$level = (int) substr( $node->nodeName, 1 );
			if ( $prev && $level > $prev + 1 ) {
				$skipped[] = 'H' . $prev . '→H' . $level;
			}
			$prev = $level;
		}
		if ( $skipped ) {
			/* translators: %s: list of skipped heading levels. */
			$this->add( 'seo', 'heading_order', self::STATUS_WARN, 4, t( 'Heading hierarchy' ), sprintf( t( 'Heading levels are skipped (%s). Use H2 under H1, H3 under H2, and so on.' ), implode( ', ', array_unique( $skipped ) ) ), $skipped );
		} else {
			$this->add( 'seo', 'heading_order', self::STATUS_PASS, 4, t( 'Heading hierarchy' ), t( 'Headings follow a logical order.' ) );
		}
	}

	private function check_canonical() {
		$canonical = $this->first_attr( "//link[translate(@rel,'CANONICAL','canonical')='canonical']", 'href' );
		if ( '' === $canonical ) {
			$this->add( 'seo', 'canonical', self::STATUS_WARN, 5, t( 'Canonical URL' ), t( 'No canonical tag. Add <link rel="canonical"> to avoid duplicate-content issues.' ), '' );
		} else {
			$this->add( 'seo', 'canonical', self::STATUS_PASS, 5, t( 'Canonical URL' ), t( 'Canonical tag present.' ), $canonical );
		}
	}

	private function check_indexable() {
		$robots = strtolower( $this->meta( 'robots' ) . ',' . $this->meta( 'googlebot' ) );
		if ( false !== strpos( $robots, 'noindex' ) ) {
			$this->add( 'seo', 'indexable', self::STATUS_FAIL, 10, t( 'Indexable' ), t( 'The page has a noindex directive, so search engines and AI search will not show it.' ), $robots );
		} else {
			$this->add( 'seo', 'indexable', self::STATUS_PASS, 10, t( 'Indexable' ), t( 'No noindex directive.' ) );
		}
	}

	private function check_lang() {
		$lang = $this->first_attr( '//html', 'lang' );
		if ( '' === $lang ) {
			$this->add( 'seo', 'lang', self::STATUS_WARN, 3, t( 'Language attribute' ), t( 'Add a lang attribute to <html> (e.g. lang="ar") so engines know the page language.' ), '' );
		} else {
			$this->add( 'seo', 'lang', self::STATUS_PASS, 3, t( 'Language attribute' ), t( 'Language declared.' ), $lang );
		}
	}

	private function check_viewport() {
		if ( '' === $this->meta( 'viewport' ) ) {
			$this->add( 'seo', 'viewport', self::STATUS_FAIL, 5, t( 'Mobile viewport' ), t( 'No viewport meta tag. The page may not be mobile-friendly.' ) );
		} else {
			$this->add( 'seo', 'viewport', self::STATUS_PASS, 5, t( 'Mobile viewport' ), t( 'Viewport meta tag present.' ) );
		}
	}

	private function check_https() {
		if ( 0 === stripos( $this->url, 'https://' ) ) {
			$this->add( 'seo', 'https', self::STATUS_PASS, 5, t( 'HTTPS' ), t( 'The page is served over HTTPS.' ) );
		} else {
			$this->add( 'seo', 'https', self::STATUS_FAIL, 5, t( 'HTTPS' ), t( 'The page is not on HTTPS. Install an SSL certificate and redirect HTTP to HTTPS.' ) );
		}
	}

	private function check_images_alt() {
		$total   = 0;
		$missing = 0;
		foreach ( $this->xpath->query( '//img' ) as $img ) {
			++$total;
			if ( ! $img->hasAttribute( 'alt' ) ) {
				++$missing;
			}
		}
		if ( 0 === $total ) {
			$this->add( 'seo', 'images_alt', self::STATUS_PASS, 4, t( 'Image alt text' ), t( 'No images on the page.' ), 0 );
		} elseif ( $missing ) {
			/* translators: 1: images missing alt, 2: total images. */
			$this->add( 'seo', 'images_alt', $missing / $total > 0.3 ? self::STATUS_FAIL : self::STATUS_WARN, 4, t( 'Image alt text' ), sprintf( t( '%1$d of %2$d images have no alt attribute. Describe each image in a few words.' ), $missing, $total ), $missing );
		} else {
			/* translators: %d: number of images. */
			$this->add( 'seo', 'images_alt', self::STATUS_PASS, 4, t( 'Image alt text' ), sprintf( t( 'All %d images have alt text.' ), $total ), 0 );
		}
	}

	private function check_word_count() {
		$words = $this->word_count();
		if ( $words < 300 ) {
			/* translators: %d: number of words. */
			$this->add( 'seo', 'word_count', $words < 100 ? self::STATUS_FAIL : self::STATUS_WARN, 6, t( 'Content length' ), sprintf( t( 'Only %d words of visible text. Thin pages rarely rank or get cited; cover the topic fully.' ), $words ), $words );
		} else {
			/* translators: %d: number of words. */
			$this->add( 'seo', 'word_count', self::STATUS_PASS, 6, t( 'Content length' ), sprintf( t( '%d words of visible text.' ), $words ), $words );
		}
	}

	private function check_links() {
		$internal = 0;
		$external = 0;
		$host     = preg_replace( '/^www\./', '', $this->host() );
		foreach ( $this->xpath->query( '//a[@href]' ) as $a ) {
			$href = trim( $a->getAttribute( 'href' ) );
			if ( '' === $href || '#' === $href[0] || preg_match( '/^(mailto|tel|javascript):/i', $href ) ) {
				continue;
			}
			$link_host = preg_replace( '/^www\./', '', strtolower( (string) parse_url( $href, PHP_URL_HOST ) ) );
			if ( '' === $link_host || $link_host === $host ) {
				++$internal;
			} else {
				++$external;
			}
		}
		$value = array(
			'internal' => $internal,
			'external' => $external,
		);
		if ( $internal < 3 ) {
			/* translators: %d: number of internal links. */
			$this->add( 'seo', 'internal_links', self::STATUS_WARN, 5, t( 'Internal links' ), sprintf( t( 'Only %d internal links. Link to related pages to spread authority and help crawlers.' ), $internal ), $value );
		} else {
			/* translators: 1: internal links, 2: external links. */
			$this->add( 'seo', 'internal_links', self::STATUS_PASS, 5, t( 'Internal links' ), sprintf( t( '%1$d internal and %2$d external links.' ), $internal, $external ), $value );
		}
	}

	private function check_open_graph() {
		$missing = array();
		foreach ( array( 'og:title', 'og:description', 'og:image' ) as $tag ) {
			if ( '' === $this->meta( $tag ) ) {
				$missing[] = $tag;
			}
		}
		if ( $missing ) {
			/* translators: %s: missing tags. */
			$this->add( 'seo', 'open_graph', self::STATUS_WARN, 3, t( 'Open Graph tags' ), sprintf( t( 'Missing: %s. These control how the page looks when shared.' ), implode( ', ', $missing ) ), $missing );
		} else {
			$this->add( 'seo', 'open_graph', self::STATUS_PASS, 3, t( 'Open Graph tags' ), t( 'og:title, og:description and og:image are set.' ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* GEO checks                                                         */
	/* ------------------------------------------------------------------ */

	/**
	 * Per-crawler access table.
	 *
	 * @return array
	 */
	private function crawler_table() {
		$parser = new Robots_Parser( (string) $this->robots );
		$rows   = array();
		foreach ( self::AI_CRAWLERS as $token => $info ) {
			$rows[] = array(
				'bot'     => $token,
				'owner'   => $info[0],
				'purpose' => $info[1],
				'allowed' => null === $this->robots ? true : $parser->is_allowed( $token, $this->path() ),
				'named'   => null === $this->robots ? false : $parser->names_agent( $token ),
			);
		}
		return $rows;
	}

	private function check_ai_crawlers() {
		$blocked_search = array();
		$blocked_other  = array();
		foreach ( $this->crawler_table() as $row ) {
			if ( ! $row['allowed'] ) {
				if ( 'training' === $row['purpose'] ) {
					$blocked_other[] = $row['bot'];
				} else {
					$blocked_search[] = $row['bot'];
				}
			}
		}
		if ( $blocked_search ) {
			/* translators: %s: list of bots. */
			$this->add( 'geo', 'ai_crawlers', self::STATUS_FAIL, 15, t( 'AI search crawlers' ), sprintf( t( 'robots.txt blocks AI search/answer bots: %s. These pages cannot be fetched or cited in their answers.' ), implode( ', ', $blocked_search ) ), $blocked_search );
		} elseif ( $blocked_other ) {
			/* translators: %s: list of bots. */
			$this->add( 'geo', 'ai_crawlers', self::STATUS_WARN, 15, t( 'AI search crawlers' ), sprintf( t( 'AI search bots are allowed. Training bots are blocked (%s) — fine if that is your choice, but it can reduce how well models know your brand.' ), implode( ', ', $blocked_other ) ), $blocked_other );
		} else {
			$this->add( 'geo', 'ai_crawlers', self::STATUS_PASS, 15, t( 'AI search crawlers' ), t( 'robots.txt allows the major AI crawlers to read this page.' ) );
		}
	}

	private function check_llms_txt() {
		if ( null === $this->has_llms_txt ) {
			return;
		}
		if ( $this->has_llms_txt ) {
			$this->add( 'geo', 'llms_txt', self::STATUS_PASS, 5, t( 'llms.txt' ), t( '/llms.txt found — a curated map of your site for language models.' ) );
		} else {
			$this->add( 'geo', 'llms_txt', self::STATUS_WARN, 5, t( 'llms.txt' ), t( 'No /llms.txt. It is an emerging convention, not a ranking factor; this plugin can generate one for you.' ) );
		}
	}

	private function check_structured_data() {
		$types = $this->schema_types();
		if ( ! $types ) {
			$this->add( 'geo', 'structured_data', self::STATUS_FAIL, 12, t( 'Structured data' ), t( 'No schema.org markup. Add JSON-LD (Article, Organization, FAQPage, Product, LocalBusiness…) so machines understand the entities on the page.' ), array() );
		} else {
			/* translators: %s: schema types. */
			$this->add( 'geo', 'structured_data', self::STATUS_PASS, 12, t( 'Structured data' ), sprintf( t( 'Found: %s.' ), implode( ', ', $types ) ), $types );
		}
	}

	private function check_author() {
		$author = $this->meta( 'author' );
		if ( '' === $author ) {
			$schema_author = $this->json_ld_prop( 'author' );
			if ( is_array( $schema_author ) ) {
				$author = isset( $schema_author['name'] ) ? $schema_author['name'] : ( isset( $schema_author[0]['name'] ) ? $schema_author[0]['name'] : 'schema' );
			} elseif ( is_string( $schema_author ) ) {
				$author = $schema_author;
			}
		}
		if ( '' === $author ) {
			$author = $this->first_text( '//*[@rel="author"]|//*[contains(concat(" ",normalize-space(@class)," ")," author ") or contains(@class,"byline") or contains(@class,"author-name")]' );
		}
		if ( '' === $author ) {
			$this->add( 'geo', 'author', self::STATUS_WARN, 8, t( 'Author (E-E-A-T)' ), t( 'No clear author. Show who wrote the page, with a short bio and credentials, and add author to the schema.' ) );
		} else {
			$this->add( 'geo', 'author', self::STATUS_PASS, 8, t( 'Author (E-E-A-T)' ), t( 'Author is identified.' ), self::clean( $author ) );
		}
	}

	private function check_dates() {
		$modified  = $this->meta( 'article:modified_time' );
		$published = $this->meta( 'article:published_time' );
		if ( '' === $modified && is_string( $this->json_ld_prop( 'dateModified' ) ) ) {
			$modified = $this->json_ld_prop( 'dateModified' );
		}
		if ( '' === $published && is_string( $this->json_ld_prop( 'datePublished' ) ) ) {
			$published = $this->json_ld_prop( 'datePublished' );
		}
		if ( '' === $published ) {
			$published = $this->first_attr( '//time[@datetime]', 'datetime' );
		}
		$date = '' !== $modified ? $modified : $published;
		if ( '' === $date ) {
			$this->add( 'geo', 'freshness', self::STATUS_WARN, 6, t( 'Content freshness' ), t( 'No publish or update date found. Show the date and add datePublished/dateModified to the schema; AI answers favour fresh sources.' ) );
			return;
		}
		$ts = strtotime( $date );
		if ( $ts && $ts < time() - 365 * 86400 ) {
			/* translators: %s: date. */
			$this->add( 'geo', 'freshness', self::STATUS_WARN, 6, t( 'Content freshness' ), sprintf( t( 'Last dated %s — over a year old. Review and update the content.' ), gmdate( 'Y-m-d', $ts ) ), $date );
		} else {
			$this->add( 'geo', 'freshness', self::STATUS_PASS, 6, t( 'Content freshness' ), t( 'Content is dated within the last year.' ), $date );
		}
	}

	private function check_question_headings() {
		$total     = 0;
		$questions = 0;
		$starts    = '/^(how|what|why|when|where|which|who|can|does|is|are|should|كيف|ما|ماذا|لماذا|متى|أين|اين|هل|من|كم|أي|اي)\b/iu';
		foreach ( $this->xpath->query( '//h2|//h3' ) as $h ) {
			$text = self::clean( $h->textContent );
			if ( '' === $text ) {
				continue;
			}
			++$total;
			if ( preg_match( '/[?؟]\s*$/u', $text ) || preg_match( $starts, $text ) ) {
				++$questions;
			}
		}
		if ( 0 === $total ) {
			$this->add( 'geo', 'question_headings', self::STATUS_FAIL, 7, t( 'Question-style headings' ), t( 'No H2/H3 subheadings. Break the content into sections titled with the questions people ask.' ), 0 );
		} elseif ( 0 === $questions ) {
			$this->add( 'geo', 'question_headings', self::STATUS_WARN, 7, t( 'Question-style headings' ), t( 'No subheading is phrased as a question. Turn some into real user questions (How…? What is…?) — that is how people prompt AI assistants.' ), 0 );
		} else {
			/* translators: 1: question headings, 2: total headings. */
			$this->add( 'geo', 'question_headings', self::STATUS_PASS, 7, t( 'Question-style headings' ), sprintf( t( '%1$d of %2$d subheadings match how people ask questions.' ), $questions, $total ), $questions );
		}
	}

	private function check_structure_blocks() {
		$lists  = $this->xpath->query( '//ul[li]|//ol[li]' );
		$tables = $this->xpath->query( '//table' );
		$l      = $lists ? $lists->length : 0;
		$tb     = $tables ? $tables->length : 0;
		// Ignore menus: only count lists outside nav/header/footer.
		$content_lists = $this->xpath->query( '//ul[li][not(ancestor::nav) and not(ancestor::header) and not(ancestor::footer)]|//ol[li][not(ancestor::nav) and not(ancestor::header) and not(ancestor::footer)]' );
		$l             = $content_lists ? $content_lists->length : $l;
		$value         = array(
			'lists'  => $l,
			'tables' => $tb,
		);
		if ( 0 === $l && 0 === $tb ) {
			$this->add( 'geo', 'structure_blocks', self::STATUS_WARN, 6, t( 'Lists and tables' ), t( 'No lists or tables in the content. Steps, comparisons and specs in lists/tables are easy for AI engines to extract and quote.' ), $value );
		} else {
			/* translators: 1: lists, 2: tables. */
			$this->add( 'geo', 'structure_blocks', self::STATUS_PASS, 6, t( 'Lists and tables' ), sprintf( t( '%1$d lists and %2$d tables give the content extractable structure.' ), $l, $tb ), $value );
		}
	}

	private function check_answer_paragraphs() {
		$root = $this->content_root();
		if ( ! $root ) {
			return;
		}
		$total = 0;
		$long  = 0;
		foreach ( $this->xpath->query( './/p', $root ) as $p ) {
			$words = self::count_words( $p->textContent );
			if ( $words < 8 ) {
				continue;
			}
			++$total;
			if ( $words > 120 ) {
				++$long;
			}
		}
		if ( 0 === $total ) {
			$this->add( 'geo', 'answer_paragraphs', self::STATUS_WARN, 6, t( 'Concise answer paragraphs' ), t( 'No text paragraphs found in the main content.' ) );
		} elseif ( $long / $total > 0.3 ) {
			/* translators: 1: long paragraphs, 2: total paragraphs. */
			$this->add( 'geo', 'answer_paragraphs', self::STATUS_WARN, 6, t( 'Concise answer paragraphs' ), sprintf( t( '%1$d of %2$d paragraphs exceed 120 words. Open each section with a direct 40–60 word answer, then expand.' ), $long, $total ), $long );
		} else {
			$this->add( 'geo', 'answer_paragraphs', self::STATUS_PASS, 6, t( 'Concise answer paragraphs' ), t( 'Paragraphs are short enough to be quoted as answers.' ) );
		}
	}

	private function check_facts_and_sources() {
		$numbers  = (int) preg_match_all( '/\d+(?:[.,٫]\d+)?\s*(?:%|٪)?|[٠-٩]+/u', $this->text );
		$external = 0;
		$root     = $this->content_root();
		$host     = preg_replace( '/^www\./', '', $this->host() );
		if ( $root ) {
			foreach ( $this->xpath->query( './/a[@href]', $root ) as $a ) {
				if ( $a->parentNode && in_array( strtolower( $a->parentNode->nodeName ), array( 'nav', 'footer', 'header' ), true ) ) {
					continue;
				}
				$link_host = preg_replace( '/^www\./', '', strtolower( (string) parse_url( $a->getAttribute( 'href' ), PHP_URL_HOST ) ) );
				if ( '' !== $link_host && $link_host !== $host ) {
					++$external;
				}
			}
		}
		$value = array(
			'numbers' => $numbers,
			'sources' => $external,
		);
		if ( $numbers >= 3 && $external >= 1 ) {
			$this->add( 'geo', 'facts_sources', self::STATUS_PASS, 8, t( 'Facts and cited sources' ), t( 'The content includes specific figures and links out to sources — the kind of material AI engines like to cite.' ), $value );
		} else {
			$this->add( 'geo', 'facts_sources', self::STATUS_WARN, 8, t( 'Facts and cited sources' ), t( 'Add concrete numbers, statistics or examples and link to the original sources. Verifiable facts make a page more quotable.' ), $value );
		}
	}

	private function check_faq() {
		$types   = $this->schema_types();
		$has_faq = in_array( 'FAQPage', $types, true ) || in_array( 'QAPage', $types, true );
		if ( ! $has_faq ) {
			$has_faq = $this->xpath->query( '//details/summary' )->length > 1;
		}
		if ( $has_faq ) {
			$this->add( 'geo', 'faq', self::STATUS_PASS, 5, t( 'FAQ section' ), t( 'The page answers frequent questions in a dedicated block.' ) );
		} else {
			$this->add( 'geo', 'faq', self::STATUS_WARN, 5, t( 'FAQ section' ), t( 'No FAQ block. A short FAQ with real questions (and FAQPage schema) gives engines ready-made answers.' ) );
		}
	}
}
