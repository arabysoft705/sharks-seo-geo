/**
 * UI smoke test for assets/js/tools.js. Run: npm install && npm test
 */
const fs = require( 'fs' );
const path = require( 'path' );
const assert = require( 'assert' );
const { JSDOM } = require( 'jsdom' );

const code = fs.readFileSync( path.join( __dirname, '../assets/js/tools.js' ), 'utf8' );
const dom = new JSDOM( '<div class="ssg" data-tools="analyzer,serp,schema,density"></div>', { runScripts: 'outside-only' } );
const { window } = dom;
window.SharksSeoGeo = { restUrl: '/wp-json/sharks-seo-geo/v1/analyze', i18n: { tabAnalyzer: 'Analyzer', tabSerp: 'SERP', tabSchema: 'Schema', tabDensity: 'Density', copy: 'Copy' } };
window.HTMLCanvasElement.prototype.getContext = () => ( { measureText: ( s ) => ( { width: String( s ).length * 8 } ), font: '' } );
window.eval( code );

const doc = window.document;
const run = () => {
const tools = window.SharksSeoGeoTools;
let passed = 0;
const test = ( name, fn ) => { fn(); passed++; console.log( '  ✓ ' + name ); };

test( 'renders four tabs and panels', () => {
	assert.strictEqual( doc.querySelectorAll( '.ssg-tab' ).length, 4 );
	assert.strictEqual( doc.querySelectorAll( '.ssg-panel' ).length, 4 );
	assert.strictEqual( doc.querySelectorAll( '.ssg-panel:not([hidden])' ).length, 1 );
} );

test( 'normalizes Arabic letters and diacritics', () => {
	assert.strictEqual( tools.normalizeArabic( 'أَحْمَدُ إِلَى مَدْرَسَةٍ' ), 'احمد الي مدرسه' );
} );

test( 'tokenizes mixed Arabic and English', () => {
	assert.deepStrictEqual( Array.from( tools.tokenize( 'عزل الأسطح SEO 2026!' ) ), [ 'عزل', 'الاسطح', 'seo', '2026' ] );
} );

test( 'counts phrases after normalization', () => {
	const t = tools.tokenize( 'عزل الأسطح مهم. عزل الاسطح يوفر الطاقة' );
	assert.strictEqual( tools.countPhrase( t, 'عزل الأسطح' ), 2 );
} );

test( 'n-grams skip stop words', () => {
	const grams = tools.ngrams( tools.tokenize( 'عزل الأسطح في الرياض عزل الأسطح في جدة' ), 2 );
	assert.deepStrictEqual( Array.from( grams[ 0 ] ), [ 'عزل الاسطح', 2 ] );
} );

test( 'schema generator outputs valid FAQPage JSON-LD', () => {
	const panel = doc.querySelectorAll( '.ssg-panel' )[ 2 ];
	const items = panel.querySelectorAll( '.ssg-faq-item' );
	items[ 0 ].querySelector( '[name="q"]' ).value = 'كم سعر العزل؟';
	items[ 0 ].querySelector( '[name="a"]' ).value = 'من 25 إلى 60 ريالاً للمتر.';
	panel.querySelector( 'form' ).dispatchEvent( new window.Event( 'input', { bubbles: true } ) );
	const out = panel.querySelector( '.ssg-code' ).textContent;
	const json = JSON.parse( out.replace( /^<script[^>]*>/, '' ).replace( /<\/script>$/, '' ) );
	assert.strictEqual( json[ '@type' ], 'FAQPage' );
	assert.strictEqual( json.mainEntity.length, 1 );
	assert.strictEqual( json.mainEntity[ 0 ].acceptedAnswer.text, 'من 25 إلى 60 ريالاً للمتر.' );
} );

test( 'density tool shows stats', () => {
	const panel = doc.querySelectorAll( '.ssg-panel' )[ 3 ];
	const ta = panel.querySelector( '[name="text"]' );
	ta.value = 'عزل الأسطح يحمي المنزل. عزل الأسطح يوفر الكهرباء.';
	ta.dispatchEvent( new window.Event( 'input', { bubbles: true } ) );
	assert.ok( panel.querySelector( '.ssg-stats' ) );
} );

// Analyzer: mock the REST call with a hostile page title and check it is escaped.
window.fetch = () => Promise.resolve( {
	ok: true,
	json: () => Promise.resolve( {
		url: 'https://x.test/',
		title: '<img src=x onerror=alert(1)>',
		scores: { seo: 72, geo: 40 },
		checks: [ { group: 'geo', id: 'faq', status: 'warn', title: 'FAQ', message: 'Add FAQ', value: null } ],
		crawlers: [ { bot: 'GPTBot', owner: 'OpenAI', purpose: 'training', allowed: false } ]
	} )
} );
const panel = doc.querySelectorAll( '.ssg-panel' )[ 0 ];
panel.querySelector( 'input[name="url"]' ).value = 'https://x.test/';
panel.querySelector( 'form' ).dispatchEvent( new window.Event( 'submit', { cancelable: true } ) );
setTimeout( () => {
	test( 'analyzer renders report and escapes page content', () => {
		assert.ok( panel.querySelector( '.ssg-gauges' ) );
		assert.strictEqual( panel.querySelectorAll( '.ssg-check' ).length, 1 );
		assert.strictEqual( panel.querySelector( '.ssg-report img' ), null );
		assert.ok( panel.querySelector( '.ssg-no' ) );
	} );
	console.log( `\n${ passed } JS tests passed` );
}, 50 );
};
if ( doc.readyState === 'loading' ) {
	doc.addEventListener( 'DOMContentLoaded', run );
} else {
	run();
}
