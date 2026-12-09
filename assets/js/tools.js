/**
 * Sharks SEO & GEO Toolkit — front-end tools (no dependencies).
 *
 * @package SharksSeoGeo
 */
( function () {
	'use strict';

	var cfg = window.SharksSeoGeo || { restUrl: '', i18n: {} };
	var T = cfg.i18n;

	/* ------------------------------------------------------------ helpers */

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function el( html ) {
		var d = document.createElement( 'div' );
		d.innerHTML = html.trim();
		return d.firstChild;
	}

	function field( label, name, type, extra ) {
		var id = 'ssg-' + name + '-' + Math.random().toString( 36 ).slice( 2, 7 );
		var input = type === 'textarea'
			? '<textarea id="' + id + '" name="' + name + '" rows="3" ' + ( extra || '' ) + '></textarea>'
			: '<input id="' + id + '" name="' + name + '" type="' + ( type || 'text' ) + '" ' + ( extra || '' ) + '>';
		return '<label class="ssg-field" for="' + id + '"><span>' + esc( label ) + '</span>' + input + '</label>';
	}

	function copyText( text, btn ) {
		var done = function () {
			var old = btn.textContent;
			btn.textContent = T.copied;
			setTimeout( function () { btn.textContent = old; }, 1500 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done );
		} else {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			document.body.appendChild( ta );
			ta.select();
			document.execCommand( 'copy' );
			document.body.removeChild( ta );
			done();
		}
	}

	/* ------------------------------------------------------------ analyzer */

	function analyzerTool() {
		var root = el(
			'<div class="ssg-tool">' +
				'<form class="ssg-row">' +
					'<input type="url" name="url" required placeholder="' + esc( T.urlPlaceholder ) + '" aria-label="' + esc( T.url ) + '">' +
					'<button type="submit" class="ssg-btn">' + esc( T.analyze ) + '</button>' +
				'</form>' +
				'<div class="ssg-out" aria-live="polite"></div>' +
			'</div>'
		);
		var form = root.querySelector( 'form' );
		var out = root.querySelector( '.ssg-out' );
		var btn = form.querySelector( 'button' );

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var url = form.querySelector( '[name="url"]' ).value.trim();
			if ( ! url ) {
				return;
			}
			btn.disabled = true;
			out.innerHTML = '<p class="ssg-loading"><span class="ssg-spinner"></span>' + esc( T.analyzing ) + '</p>';

			fetch( cfg.restUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( { url: url } ),
				credentials: 'same-origin'
			} )
				.then( function ( r ) {
					return r.json().then( function ( data ) { return { ok: r.ok, data: data }; } );
				} )
				.then( function ( res ) {
					if ( ! res.ok ) {
						throw new Error( ( res.data && res.data.message ) || T.error );
					}
					out.innerHTML = renderReport( res.data );
				} )
				.catch( function ( err ) {
					out.innerHTML = '<p class="ssg-error">' + esc( err.message || T.error ) + '</p>';
				} )
				.finally( function () {
					btn.disabled = false;
				} );
		} );
		return root;
	}

	function gauge( label, score ) {
		var cls = score >= 80 ? 'good' : ( score >= 50 ? 'ok' : 'bad' );
		return '<div class="ssg-gauge ssg-' + cls + '" style="--p:' + score + '">' +
			'<div class="ssg-gauge-ring"><span>' + score + '</span></div>' +
			'<div class="ssg-gauge-label">' + esc( label ) + '</div></div>';
	}

	function checkList( checks, group ) {
		var order = { fail: 0, warn: 1, pass: 2 };
		var items = checks.filter( function ( c ) { return c.group === group; } )
			.sort( function ( a, b ) { return order[ a.status ] - order[ b.status ]; } );
		return '<ul class="ssg-checks">' + items.map( function ( c ) {
			var value = typeof c.value === 'string' && c.value ? '<code>' + esc( c.value ) + '</code>' : '';
			return '<li class="ssg-check ssg-' + c.status + '">' +
				'<span class="ssg-badge">' + esc( T[ c.status ] ) + '</span>' +
				'<div><strong>' + esc( c.title ) + '</strong><p>' + esc( c.message ) + '</p>' + value + '</div></li>';
		} ).join( '' ) + '</ul>';
	}

	function renderReport( r ) {
		var crawlers = '<table class="ssg-table"><thead><tr><th>' + esc( T.bot ) + '</th><th>' + esc( T.owner ) + '</th><th>' +
			esc( T.purpose ) + '</th><th>' + esc( T.access ) + '</th></tr></thead><tbody>' +
			r.crawlers.map( function ( c ) {
				return '<tr><td><code>' + esc( c.bot ) + '</code></td><td>' + esc( c.owner ) + '</td><td>' + esc( T[ c.purpose ] || c.purpose ) +
					'</td><td class="' + ( c.allowed ? 'ssg-yes' : 'ssg-no' ) + '">' + esc( c.allowed ? T.allowed : T.blocked ) + '</td></tr>';
			} ).join( '' ) + '</tbody></table>';

		return '<div class="ssg-report">' +
			'<p class="ssg-url">' + esc( r.title || r.url ) + '<br><small>' + esc( r.url ) + '</small></p>' +
			'<div class="ssg-gauges">' + gauge( T.seoScore, r.scores.seo ) + gauge( T.geoScore, r.scores.geo ) + '</div>' +
			'<h3>' + esc( T.geoChecks ) + '</h3>' + checkList( r.checks, 'geo' ) +
			'<h4>' + esc( T.crawlers ) + '</h4>' + crawlers +
			'<h3>' + esc( T.seoChecks ) + '</h3>' + checkList( r.checks, 'seo' ) +
			'</div>';
	}

	/* ------------------------------------------------------------ SERP preview */

	function serpTool() {
		var root = el(
			'<div class="ssg-tool ssg-grid">' +
				'<div>' +
					field( T.title, 'title', 'text', 'maxlength="120"' ) + '<small class="ssg-count" data-for="title"></small>' +
					field( T.url, 'url', 'url', 'placeholder="https://example.com/page"' ) +
					field( T.description, 'desc', 'textarea', 'maxlength="320"' ) + '<small class="ssg-count" data-for="desc"></small>' +
					'<div class="ssg-toggle"><button type="button" data-mode="desktop" class="is-active">' + esc( T.desktop ) + '</button>' +
					'<button type="button" data-mode="mobile">' + esc( T.mobile ) + '</button></div>' +
				'</div>' +
				'<div class="ssg-serp"><div class="ssg-serp-url"></div><div class="ssg-serp-title"></div><div class="ssg-serp-desc"></div></div>' +
			'</div>'
		);
		var q = function ( n ) { return root.querySelector( '[name="' + n + '"]' ); };
		var serp = root.querySelector( '.ssg-serp' );
		var mobile = false;

		function truncate( text, px, font ) {
			var c = document.createElement( 'canvas' ).getContext( '2d' );
			c.font = font;
			if ( c.measureText( text ).width <= px ) {
				return text;
			}
			var s = text;
			while ( s.length && c.measureText( s + ' …' ).width > px ) {
				s = s.slice( 0, -1 );
			}
			return s.trim() + ' …';
		}

		function update() {
			var title = q( 'title' ).value || T.title;
			var desc = q( 'desc' ).value || T.description;
			var url = q( 'url' ).value || 'https://example.com';
			var crumbs = url.replace( /^https?:\/\//, '' ).replace( /\/$/, '' ).split( '/' ).join( ' › ' );
			var width = mobile ? 330 : 600;
			serp.classList.toggle( 'is-mobile', mobile );
			serp.querySelector( '.ssg-serp-url' ).textContent = crumbs;
			serp.querySelector( '.ssg-serp-title' ).textContent = truncate( title, width, '20px Arial' );
			serp.querySelector( '.ssg-serp-desc' ).textContent = truncate( desc, width * ( mobile ? 3 : 2 ), '14px Arial' );
			[ [ 'title', 60 ], [ 'desc', 160 ] ].forEach( function ( p ) {
				var n = q( p[ 0 ] ).value.length;
				var counter = root.querySelector( '[data-for="' + p[ 0 ] + '"]' );
				counter.textContent = n + ' / ' + p[ 1 ] + ' ' + T.chars;
				counter.classList.toggle( 'ssg-over', n > p[ 1 ] );
			} );
		}

		root.addEventListener( 'input', update );
		root.querySelectorAll( '.ssg-toggle button' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				mobile = b.dataset.mode === 'mobile';
				root.querySelectorAll( '.ssg-toggle button' ).forEach( function ( x ) { x.classList.toggle( 'is-active', x === b ); } );
				update();
			} );
		} );
		setTimeout( update );
		return root;
	}

	/* ------------------------------------------------------------ schema generator */

	var SCHEMA_FORMS = {
		faq: function () {
			return '<div class="ssg-faq-items"></div><button type="button" class="ssg-btn ssg-secondary ssg-add">' + esc( T.addQuestion ) + '</button>';
		},
		article: function () {
			return field( T.headline, 'headline' ) + field( T.description, 'description', 'textarea' ) + field( T.image, 'image', 'url' ) +
				field( T.authorName, 'author' ) + field( T.authorUrl, 'authorUrl', 'url' ) +
				field( T.published, 'datePublished', 'date' ) + field( T.modified, 'dateModified', 'date' ) +
				field( T.publisher, 'publisher' ) + field( T.logo, 'logo', 'url' );
		},
		localBusiness: function () {
			return field( T.name, 'name' ) + field( T.description, 'description', 'textarea' ) + field( T.url, 'url', 'url' ) +
				field( T.image, 'image', 'url' ) + field( T.phone, 'telephone', 'tel' ) + field( T.street, 'street' ) +
				field( T.city, 'city' ) + field( T.country, 'country', 'text', 'maxlength="2"' ) + field( T.priceRange, 'priceRange' ) +
				field( T.sameAs, 'sameAs', 'textarea' );
		},
		organization: function () {
			return field( T.name, 'name' ) + field( T.url, 'url', 'url' ) + field( T.logo, 'logo', 'url' ) +
				field( T.description, 'description', 'textarea' ) + field( T.sameAs, 'sameAs', 'textarea' );
		}
	};

	function clean( obj ) {
		Object.keys( obj ).forEach( function ( k ) {
			var v = obj[ k ];
			if ( v && typeof v === 'object' && ! Array.isArray( v ) ) {
				clean( v );
				var keys = Object.keys( v ).filter( function ( x ) { return x !== '@type'; } );
				if ( ! keys.length ) {
					delete obj[ k ];
				}
			} else if ( v === '' || v == null || ( Array.isArray( v ) && ! v.length ) ) {
				delete obj[ k ];
			}
		} );
		return obj;
	}

	function buildSchema( type, form ) {
		var v = function ( n ) {
			var f = form.querySelector( '[name="' + n + '"]' );
			return f ? f.value.trim() : '';
		};
		var lines = function ( n ) { return v( n ).split( /\n+/ ).map( function ( s ) { return s.trim(); } ).filter( Boolean ); };
		var data;
		if ( type === 'faq' ) {
			var items = [];
			form.querySelectorAll( '.ssg-faq-item' ).forEach( function ( row ) {
				var qv = row.querySelector( '[name="q"]' ).value.trim();
				var av = row.querySelector( '[name="a"]' ).value.trim();
				if ( qv && av ) {
					items.push( { '@type': 'Question', name: qv, acceptedAnswer: { '@type': 'Answer', text: av } } );
				}
			} );
			data = { '@context': 'https://schema.org', '@type': 'FAQPage', mainEntity: items };
		} else if ( type === 'article' ) {
			data = {
				'@context': 'https://schema.org', '@type': 'Article',
				headline: v( 'headline' ), description: v( 'description' ), image: v( 'image' ),
				author: { '@type': 'Person', name: v( 'author' ), url: v( 'authorUrl' ) },
				datePublished: v( 'datePublished' ), dateModified: v( 'dateModified' ),
				publisher: { '@type': 'Organization', name: v( 'publisher' ), logo: { '@type': 'ImageObject', url: v( 'logo' ) } }
			};
		} else if ( type === 'localBusiness' ) {
			data = {
				'@context': 'https://schema.org', '@type': 'LocalBusiness',
				name: v( 'name' ), description: v( 'description' ), url: v( 'url' ), image: v( 'image' ),
				telephone: v( 'telephone' ), priceRange: v( 'priceRange' ),
				address: { '@type': 'PostalAddress', streetAddress: v( 'street' ), addressLocality: v( 'city' ), addressCountry: v( 'country' ).toUpperCase() },
				sameAs: lines( 'sameAs' )
			};
		} else {
			data = {
				'@context': 'https://schema.org', '@type': 'Organization',
				name: v( 'name' ), url: v( 'url' ), logo: v( 'logo' ), description: v( 'description' ), sameAs: lines( 'sameAs' )
			};
		}
		return '<script type="application/ld+json">\n' + JSON.stringify( clean( data ), null, 2 ) + '\n</script>';
	}

	function schemaTool() {
		var root = el(
			'<div class="ssg-tool ssg-grid">' +
				'<form>' +
					'<label class="ssg-field"><span>' + esc( T.schemaType ) + '</span><select name="type">' +
						'<option value="faq">' + esc( T.faq ) + '</option>' +
						'<option value="article">' + esc( T.article ) + '</option>' +
						'<option value="localBusiness">' + esc( T.localBusiness ) + '</option>' +
						'<option value="organization">' + esc( T.organization ) + '</option>' +
					'</select></label>' +
					'<div class="ssg-schema-fields"></div>' +
				'</form>' +
				'<div><pre class="ssg-code" dir="ltr"></pre><button type="button" class="ssg-btn ssg-copy">' + esc( T.copy ) + '</button>' +
				'<p class="ssg-hint">' + esc( T.schemaHint ) + '</p></div>' +
			'</div>'
		);
		var form = root.querySelector( 'form' );
		var typeSelect = form.querySelector( '[name="type"]' );
		var fields = root.querySelector( '.ssg-schema-fields' );
		var code = root.querySelector( '.ssg-code' );

		function addFaq() {
			var row = el( '<div class="ssg-faq-item">' + field( T.question, 'q' ) + field( T.answer, 'a', 'textarea' ) +
				'<button type="button" class="ssg-link ssg-remove">' + esc( T.remove ) + '</button></div>' );
			root.querySelector( '.ssg-faq-items' ).appendChild( row );
		}

		function render() {
			var type = typeSelect.value;
			fields.innerHTML = SCHEMA_FORMS[ type ]();
			if ( type === 'faq' ) {
				addFaq();
				addFaq();
			}
			update();
		}

		function update() {
			code.textContent = buildSchema( typeSelect.value, form );
		}

		typeSelect.addEventListener( 'change', render );
		form.addEventListener( 'input', update );
		form.addEventListener( 'click', function ( e ) {
			if ( e.target.classList.contains( 'ssg-add' ) ) {
				addFaq();
				update();
			} else if ( e.target.classList.contains( 'ssg-remove' ) ) {
				e.target.closest( '.ssg-faq-item' ).remove();
				update();
			}
		} );
		root.querySelector( '.ssg-copy' ).addEventListener( 'click', function ( e ) {
			copyText( code.textContent, e.target );
		} );
		render();
		return root;
	}

	/* ------------------------------------------------------------ keyword density */

	var STOP = ( 'في من على إلى الى عن مع هذا هذه ذلك تلك التي الذي الذين هو هي هم أن ان إن أو او ثم كما قد لا ما لم لن كل بعض كان كانت يكون ' +
		'بين حتى عند أي اي أنه انه إذا اذا لكن بل وهو وهي فقط أيضا ايضا منذ خلال حول بعد قبل غير يمكن تم أكثر اكثر ' +
		'the a an and or of to in on for is are was were be been it its this that with as at by from but not you your we our they their ' +
		'i he she his her them can will would should could has have had do does did so if than then there these those which who what when how' ).split( ' ' );

	function normalizeArabic( s ) {
		return s
			.replace( /[ً-ٰٟـ]/g, '' ) // Tashkeel and tatweel.
			.replace( /[إأآٱ]/g, 'ا' )
			.replace( /ى/g, 'ي' )
			.replace( /ة/g, 'ه' );
	}

	function tokenize( text ) {
		return ( normalizeArabic( text.toLowerCase() ).match( /[\p{L}\p{N}]+/gu ) || [] );
	}

	function ngrams( tokens, n ) {
		var counts = {};
		for ( var i = 0; i + n <= tokens.length; i++ ) {
			var slice = tokens.slice( i, i + n );
			if ( STOP.indexOf( slice[ 0 ] ) !== -1 || STOP.indexOf( slice[ n - 1 ] ) !== -1 ) {
				continue;
			}
			if ( n === 1 && slice[ 0 ].length < 2 ) {
				continue;
			}
			var key = slice.join( ' ' );
			counts[ key ] = ( counts[ key ] || 0 ) + 1;
		}
		return Object.keys( counts ).map( function ( k ) { return [ k, counts[ k ] ]; } )
			.filter( function ( p ) { return n === 1 || p[ 1 ] > 1; } )
			.sort( function ( a, b ) { return b[ 1 ] - a[ 1 ]; } )
			.slice( 0, 15 );
	}

	function countPhrase( tokens, phrase ) {
		var p = tokenize( phrase );
		if ( ! p.length ) {
			return 0;
		}
		var c = 0;
		for ( var i = 0; i + p.length <= tokens.length; i++ ) {
			if ( tokens.slice( i, i + p.length ).join( ' ' ) === p.join( ' ' ) ) {
				c++;
			}
		}
		return c;
	}

	function densityTool() {
		var root = el(
			'<div class="ssg-tool">' +
				field( T.focusKeyword, 'kw' ) +
				'<label class="ssg-field"><span class="screen-reader-text">' + esc( T.pasteText ) + '</span><textarea name="text" rows="8" placeholder="' + esc( T.pasteText ) + '"></textarea></label>' +
				'<div class="ssg-out"></div>' +
			'</div>'
		);
		var text = root.querySelector( '[name="text"]' );
		var kw = root.querySelector( '[name="kw"]' );
		var out = root.querySelector( '.ssg-out' );

		function table( label, rows, total ) {
			return '<div><h4>' + esc( label ) + '</h4><table class="ssg-table"><thead><tr><th>' + esc( T.phrase ) + '</th><th>' + esc( T.count ) +
				'</th><th>' + esc( T.density ) + '</th></tr></thead><tbody>' + rows.map( function ( r ) {
					return '<tr><td>' + esc( r[ 0 ] ) + '</td><td>' + r[ 1 ] + '</td><td>' + ( 100 * r[ 1 ] / total ).toFixed( 2 ) + '%</td></tr>';
				} ).join( '' ) + '</tbody></table></div>';
		}

		function update() {
			var tokens = tokenize( text.value );
			var total = tokens.length;
			if ( ! total ) {
				out.innerHTML = '';
				return;
			}
			var unique = {};
			tokens.forEach( function ( t ) { unique[ t ] = 1; } );
			var stats = '<div class="ssg-stats">' +
				'<div><b>' + total + '</b><span>' + esc( T.words ) + '</span></div>' +
				'<div><b>' + Object.keys( unique ).length + '</b><span>' + esc( T.uniqueWords ) + '</span></div>' +
				'<div><b>' + Math.max( 1, Math.round( total / 200 ) ) + '</b><span>' + esc( T.readTime ) + '</span></div>';
			var note = '';
			if ( kw.value.trim() ) {
				var uses = countPhrase( tokens, kw.value );
				var d = 100 * uses * tokenize( kw.value ).length / total;
				stats += '<div><b>' + uses + ' · ' + d.toFixed( 2 ) + '%</b><span>' + esc( T.keywordUses ) + '</span></div>';
				var cls = d > 3 ? 'warn' : ( d < 0.5 ? 'warn' : 'pass' );
				note = '<p class="ssg-note ssg-' + cls + '">' + esc( d > 3 ? T.densityHigh : ( d < 0.5 ? T.densityLow : T.densityOk ) ) + '</p>';
			}
			stats += '</div>';
			out.innerHTML = stats + note + '<div class="ssg-cols">' +
				table( T.oneWord, ngrams( tokens, 1 ), total ) +
				table( T.twoWords, ngrams( tokens, 2 ), total ) +
				table( T.threeWords, ngrams( tokens, 3 ), total ) + '</div>';
		}

		root.addEventListener( 'input', update );
		return root;
	}

	/* ------------------------------------------------------------ mount */

	var TOOLS = {
		analyzer: [ 'tabAnalyzer', analyzerTool ],
		serp: [ 'tabSerp', serpTool ],
		schema: [ 'tabSchema', schemaTool ],
		density: [ 'tabDensity', densityTool ]
	};

	function mount( container ) {
		var names = ( container.dataset.tools || '' ).split( ',' ).filter( function ( n ) { return TOOLS[ n ]; } );
		if ( ! names.length ) {
			return;
		}
		container.innerHTML = '';
		if ( names.length === 1 ) {
			container.appendChild( TOOLS[ names[ 0 ] ][ 1 ]() );
			return;
		}
		var tabs = el( '<div class="ssg-tabs" role="tablist"></div>' );
		var panels = [];
		names.forEach( function ( name, i ) {
			var tab = el( '<button type="button" role="tab" class="ssg-tab">' + esc( T[ TOOLS[ name ][ 0 ] ] ) + '</button>' );
			var panel = el( '<div class="ssg-panel" role="tabpanel"></div>' );
			panel.appendChild( TOOLS[ name ][ 1 ]() );
			panel.hidden = i !== 0;
			tab.setAttribute( 'aria-selected', i === 0 ? 'true' : 'false' );
			tab.addEventListener( 'click', function () {
				panels.forEach( function ( p, j ) {
					p.hidden = j !== i;
					tabs.children[ j ].setAttribute( 'aria-selected', j === i ? 'true' : 'false' );
				} );
			} );
			tabs.appendChild( tab );
			panels.push( panel );
		} );
		container.appendChild( tabs );
		panels.forEach( function ( p ) { container.appendChild( p ); } );
	}

	function init() {
		document.querySelectorAll( '.ssg[data-tools]' ).forEach( mount );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}

	// Exposed for tests.
	window.SharksSeoGeoTools = { tokenize: tokenize, normalizeArabic: normalizeArabic, ngrams: ngrams, countPhrase: countPhrase, buildSchema: buildSchema };
}() );
