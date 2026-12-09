<?php
/**
 * Dependency-free test runner: php tests/run.php
 *
 * @package SharksSeoGeo
 */

require __DIR__ . '/../includes/class-robots-parser.php';
require __DIR__ . '/../includes/class-analyzer.php';

use Sharks_SEO_GEO\Analyzer;
use Sharks_SEO_GEO\Robots_Parser;

$failures = 0;
$count    = 0;

function check( $label, $cond ) {
	global $failures, $count;
	++$count;
	if ( $cond ) {
		echo "  ✓ $label\n";
	} else {
		++$failures;
		echo "  ✗ $label\n";
	}
}

function status_of( array $report, $id ) {
	foreach ( $report['checks'] as $c ) {
		if ( $c['id'] === $id ) {
			return $c['status'];
		}
	}
	return null;
}

echo "Robots parser\n";
$robots = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nUser-agent: GPTBot\nUser-agent: CCBot\nDisallow: /\n\nUser-agent: PerplexityBot\nDisallow:\n";
$p      = new Robots_Parser( $robots );
check( 'GPTBot blocked everywhere', ! $p->is_allowed( 'GPTBot', '/blog/' ) );
check( 'CCBot shares the GPTBot group', ! $p->is_allowed( 'CCBot', '/' ) );
check( 'ClaudeBot falls back to * and may read /', $p->is_allowed( 'ClaudeBot', '/' ) );
check( 'ClaudeBot blocked from /wp-admin/', ! $p->is_allowed( 'ClaudeBot', '/wp-admin/options.php' ) );
check( 'Longest match: admin-ajax allowed', $p->is_allowed( 'ClaudeBot', '/wp-admin/admin-ajax.php' ) );
check( 'Empty Disallow allows all', $p->is_allowed( 'PerplexityBot', '/wp-admin/' ) );
check( 'names_agent finds GPTBot', $p->names_agent( 'GPTBot' ) );
check( 'Wildcard and $ patterns', Robots_Parser::path_matches( '/*.pdf$', '/files/a.pdf' ) && ! Robots_Parser::path_matches( '/*.pdf$', '/files/a.pdf?x' ) );
check( 'Case-insensitive agent match', ! ( new Robots_Parser( "user-agent: gptbot\ndisallow: /" ) )->is_allowed( 'GPTBot', '/' ) );

echo "\nAnalyzer — good Arabic article\n";
$good = ( new Analyzer( file_get_contents( __DIR__ . '/fixtures/good-ar.html' ), 'https://example.sa/roof-insulation/', "User-agent: *\nDisallow: /wp-admin/\n", true ) )->analyze();
foreach ( array( 'title', 'meta_description', 'h1', 'canonical', 'indexable', 'lang', 'viewport', 'https', 'images_alt', 'open_graph', 'ai_crawlers', 'llms_txt', 'structured_data', 'author', 'freshness', 'question_headings', 'structure_blocks', 'faq', 'facts_sources', 'internal_links' ) as $id ) {
	check( "$id passes", 'pass' === status_of( $good, $id ) );
}
check( 'Schema types include Article and FAQPage', in_array( 'Article', $good['schemas'], true ) && in_array( 'FAQPage', $good['schemas'], true ) );
check( 'Arabic words counted', $good['wordCount'] > 100 );
check( 'GEO score is high', $good['scores']['geo'] >= 85 );
check( 'Title decoded as UTF-8', false !== strpos( $good['title'], 'عزل' ) );

echo "\nAnalyzer — weak page\n";
$bad = ( new Analyzer( file_get_contents( __DIR__ . '/fixtures/bad.html' ), 'http://shop.test/', "User-agent: OAI-SearchBot\nDisallow: /\n", false ) )->analyze();
check( 'Missing title fails', 'fail' === status_of( $bad, 'title' ) );
check( 'noindex fails', 'fail' === status_of( $bad, 'indexable' ) );
check( 'Two H1 warns', 'warn' === status_of( $bad, 'h1' ) );
check( 'Skipped heading level warns', 'warn' === status_of( $bad, 'heading_order' ) );
check( 'HTTP fails', 'fail' === status_of( $bad, 'https' ) );
check( 'Missing alt fails', 'fail' === status_of( $bad, 'images_alt' ) );
check( 'Blocked AI search bot fails', 'fail' === status_of( $bad, 'ai_crawlers' ) );
check( 'No schema fails', 'fail' === status_of( $bad, 'structured_data' ) );
check( 'No llms.txt warns', 'warn' === status_of( $bad, 'llms_txt' ) );
check( 'SEO score is low', $bad['scores']['seo'] < 40 );

echo "\nAnalyzer — unknown robots/llms\n";
$unknown = ( new Analyzer( '<html><body><p>x</p></body></html>', 'https://x.test/' ) )->analyze();
check( 'Missing robots.txt means crawlers allowed', 'pass' === status_of( $unknown, 'ai_crawlers' ) );
check( 'Unknown llms.txt is skipped', null === status_of( $unknown, 'llms_txt' ) );

echo "\n$count checks, $failures failed\n";
exit( $failures ? 1 : 0 );
