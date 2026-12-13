/**
 * Sahl Accessibility visitor widget: the shell.
 *
 * Builds the edge tab, quick bar and drawer, keeps the visitor's choices in
 * localStorage and announces every change with an "easyaccess:change" event.
 * This file does not change the page itself. features.js listens for that
 * event and applies text size, spacing, colors and the rest.
 *
 * Plain JavaScript, no dependencies, no build step.
 */
( function () {
	'use strict';

	var config = window.easyAccessConfig;

	if ( ! config || document.getElementById( 'easy-access' ) ) {
		return;
	}

	var STORAGE_KEY = 'easyAccess';
	var RTL_LANGS = [ 'ar', 'ur' ];
	var SIZE = { min: 100, max: 200, step: 10, quick: [ 120, 150, 200 ] };
	var SPACING_MAX = 2;

	// Language names stay in their own script, they are not translated.
	var LANGUAGES = [
		{ code: 'en', short: 'EN', name: 'English' },
		{ code: 'es', short: 'ES', name: 'Español' },
		{ code: 'ar', short: 'عربي', name: 'العربية' },
		{ code: 'ur', short: 'اردو', name: 'اردو' }
	];

	// English lives here so the first paint never waits on a request.
	// The other languages are loaded from lang/<code>.js when needed.
	var EN = {
		tab: 'Access',
		quickLabel: 'Quick accessibility tools',
		qText: 'Text',
		qContrast: 'Contrast',
		qRead: 'Read',
		qAll: 'All',
		qTextAria: 'Text size {n}%. Press to make it larger.',
		close: 'Close',
		langLabel: 'Language',
		profilesTitle: 'Quick profiles',
		focus: 'Focus',
		focusD: 'ADHD, no distractions',
		low_vision: 'Low vision',
		low_visionD: 'Big text, high contrast',
		calm: 'Calm',
		calmD: 'Epilepsy safe, no motion',
		dyslexia: 'Dyslexia',
		dyslexiaD: 'Readable font, spacing',
		textTitle: 'Text',
		sizeLabel: 'Size',
		spacingLabel: 'Spacing',
		spacing0: 'Normal',
		spacing1: 'Wide',
		spacing2: 'Wider',
		less: 'Decrease',
		more: 'Increase',
		colorsTitle: 'Colors',
		cDefault: 'Default',
		cContrast: 'High contrast',
		cNight: 'Night',
		cCream: 'Cream',
		cAccent: 'Accent',
		toolsTitle: 'Tools',
		tGuide: 'Reading guide',
		tRead: 'Read aloud',
		tStill: 'Stop animations',
		tLinks: 'Highlight links',
		tCursor: 'Large cursor',
		tFont: 'Readable font',
		skip: 'Skip to main content',
		readOn: 'Reading the page aloud',
		readOff: 'Stopped reading',
		readUnsupported: 'Your browser cannot read aloud.',
		readNoVoice: 'This device has no %s voice, so that text cannot be read aloud. Add the voice in your device\'s speech settings, or try another browser.',
		reset: 'Reset all',
		resetDone: 'All settings were reset'
	};

	// Each profile sets a few controls at once.
	var PROFILES = {
		focus: { size: 110, spacing: 1, color: 'default', tools: { guide: true, still: true } },
		low_vision: { size: 150, spacing: 1, color: 'contrast', tools: { links: true, cursor: true } },
		calm: { size: 100, spacing: 0, color: 'cream', tools: { still: true } },
		dyslexia: { size: 110, spacing: 2, color: 'cream', tools: { guide: true, font: true } }
	};

	// Tool key, which admin list it belongs to, the feature name inside that list.
	var TOOLS = [
		{ key: 'guide', list: 'reading', feature: 'reading_guide', label: 'tGuide' },
		{ key: 'read', list: 'reading', feature: 'read_aloud', label: 'tRead' },
		{ key: 'still', list: 'tools', feature: 'stop_animations', label: 'tStill' },
		{ key: 'links', list: 'tools', feature: 'highlight_links', label: 'tLinks' },
		{ key: 'cursor', list: 'tools', feature: 'large_cursor', label: 'tCursor' },
		{ key: 'font', list: 'tools', feature: 'readable_font', label: 'tFont' }
	];

	var accent = normalizeHex( config.design.accent );
	var COLORS = [
		{ id: 'default', bg: '#ffffff', fg: '#0a0a09', label: 'cDefault' },
		{ id: 'contrast', bg: '#000000', fg: '#ffe14d', label: 'cContrast' },
		{ id: 'night', bg: '#14171f', fg: '#e6e9f2', label: 'cNight' },
		{ id: 'cream', bg: '#fff4d6', fg: '#0a0a09', label: 'cCream' },
		{ id: 'accent', bg: accent, fg: readableOn( accent ), label: 'cAccent' }
	];

	var state = load();
	var lang = resolveLang();
	var mode = 'closed'; // closed, quick or drawer
	var root;
	var refs;

	/* ---------- small helpers ---------- */

	function has( list, feature ) {
		return config.features[ list ].indexOf( feature ) > -1;
	}

	function t( key ) {
		var bank = ( window.easyAccessStrings || {} )[ lang ];
		return ( bank && bank[ key ] ) || EN[ key ] || key;
	}

	function tabLabel() {
		return config.label || t( 'tab' );
	}

	function isRtl() {
		return config.languages.autoRtl && RTL_LANGS.indexOf( lang ) > -1;
	}

	function normalizeHex( hex ) {
		var h = String( hex || '' ).replace( '#', '' );
		if ( 3 === h.length ) {
			h = h.charAt( 0 ) + h.charAt( 0 ) + h.charAt( 1 ) + h.charAt( 1 ) + h.charAt( 2 ) + h.charAt( 2 );
		}
		return /^[0-9a-f]{6}$/i.test( h ) ? '#' + h.toLowerCase() : '#daff3d';
	}

	// Black or white, whichever reads better on the given color.
	function readableOn( hex ) {
		var n = parseInt( hex.slice( 1 ), 16 );
		var c = [ n >> 16, ( n >> 8 ) & 255, n & 255 ].map( function ( v ) {
			v /= 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ] > 0.179 ? '#0a0a09' : '#ffffff';
	}

	function el( tag, attrs, kids ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( name ) {
			node.setAttribute( name, attrs[ name ] );
		} );
		[].concat( kids || [] ).forEach( function ( kid ) {
			node.appendChild( 'string' === typeof kid ? document.createTextNode( kid ) : kid );
		} );
		return node;
	}

	function icon() {
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( ns, 'svg' );
		var path = document.createElementNS( ns, 'path' );
		[ [ 'width', '22' ], [ 'height', '22' ], [ 'viewBox', '0 0 24 24' ], [ 'fill', 'none' ], [ 'stroke', 'currentColor' ],
			[ 'stroke-width', '2.6' ], [ 'stroke-linecap', 'round' ], [ 'stroke-linejoin', 'round' ], [ 'aria-hidden', 'true' ] ]
			.forEach( function ( a ) {
				svg.setAttribute( a[ 0 ], a[ 1 ] );
			} );
		path.setAttribute( 'd', 'M2 12h5l3-7 4 14 3-7h5' );
		svg.appendChild( path );
		return svg;
	}

	// Quick bar symbols are drawn, not typed: a typed ▶ turns into a colour
	// emoji on some phones and desktops.
	function glyph( name ) {
		var paths = {
			play: 'M8 5v14l11-7z',
			contrast: 'M12 3a9 9 0 1 0 0 18V3z',
			more: 'M5 12h.01M12 12h.01M19 12h.01'
		};
		var ns = 'http://www.w3.org/2000/svg';
		var svg, path;

		if ( ! paths[ name ] ) {
			return name;
		}

		svg = document.createElementNS( ns, 'svg' );
		path = document.createElementNS( ns, 'path' );
		svg.setAttribute( 'width', '20' );
		svg.setAttribute( 'height', '20' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'aria-hidden', 'true' );
		path.setAttribute( 'd', paths[ name ] );
		if ( 'more' === name ) {
			svg.setAttribute( 'fill', 'none' );
			svg.setAttribute( 'stroke', 'currentColor' );
			svg.setAttribute( 'stroke-width', '3.4' );
			svg.setAttribute( 'stroke-linecap', 'round' );
		} else {
			svg.setAttribute( 'fill', 'currentColor' );
		}
		svg.appendChild( path );
		return svg;
	}

	/* ---------- saved choices ---------- */

	function defaults() {
		var tools = {};
		TOOLS.forEach( function ( tool ) {
			tools[ tool.key ] = false;
		} );
		return { lang: '', profile: '', size: SIZE.min, spacing: 0, color: 'default', tools: tools };
	}

	// Anything in storage that doesn't look right falls back to the default.
	function load() {
		var s = defaults();
		var saved;

		try {
			saved = JSON.parse( window.localStorage.getItem( STORAGE_KEY ) );
		} catch ( e ) {
			saved = null;
		}

		// The settings preview starts clean every time and keeps nothing.
		if ( config.preview || ! saved || 'object' !== typeof saved ) {
			return s;
		}

		if ( 'string' === typeof saved.lang && config.languages.available.indexOf( saved.lang ) > -1 ) {
			s.lang = saved.lang;
		}
		if ( 'string' === typeof saved.profile && PROFILES[ saved.profile ] ) {
			s.profile = saved.profile;
		}
		if ( 'number' === typeof saved.size ) {
			s.size = clamp( Math.round( saved.size / SIZE.step ) * SIZE.step, SIZE.min, SIZE.max );
		}
		if ( 'number' === typeof saved.spacing ) {
			s.spacing = clamp( Math.round( saved.spacing ), 0, SPACING_MAX );
		}
		if ( COLORS.some( function ( c ) {
			return c.id === saved.color;
		} ) ) {
			s.color = saved.color;
		}
		TOOLS.forEach( function ( tool ) {
			s.tools[ tool.key ] = !! ( saved.tools && true === saved.tools[ tool.key ] );
		} );
		// Reading aloud never starts by itself on the next page. Browsers
		// ignore speech that isn't started by a tap or click anyway.
		s.tools.read = false;

		return s;
	}

	function save() {
		if ( config.preview ) {
			return;
		}
		try {
			window.localStorage.setItem( STORAGE_KEY, JSON.stringify( state ) );
		} catch ( e ) {
			// Private mode or a full quota. The choices still work for this visit.
		}
	}

	function clamp( n, min, max ) {
		return Math.min( max, Math.max( min, n ) );
	}

	function snapshot() {
		return JSON.parse( JSON.stringify( state ) );
	}

	function commit() {
		save();
		sync();
		document.dispatchEvent( new CustomEvent( 'easyaccess:change', { detail: snapshot() } ) );
	}

	/* ---------- language ---------- */

	// A saved choice wins, then the admin's default. On "auto" the site's
	// language comes first, then the browser's.
	function resolveLang() {
		var available = config.languages.available;
		var wanted = state.lang || config.languages.default;
		var candidates = [ config.languages.siteLocale ].concat( window.navigator.languages || [ window.navigator.language ] );
		var i;

		if ( 'auto' !== wanted && available.indexOf( wanted ) > -1 ) {
			return wanted;
		}

		for ( i = 0; i < candidates.length; i++ ) {
			var code = String( candidates[ i ] || '' ).slice( 0, 2 ).toLowerCase();
			if ( available.indexOf( code ) > -1 ) {
				return code;
			}
		}

		return available.indexOf( 'en' ) > -1 ? 'en' : available[ 0 ];
	}

	// Adds a <script> instead of using fetch(), so it works when the plugin
	// files are served from a CDN on another domain. If the file doesn't
	// arrive the widget carries on in English.
	function loadStrings( code, done ) {
		var bank = window.easyAccessStrings = window.easyAccessStrings || {};
		var script;

		if ( 'en' === code || bank[ code ] ) {
			done();
			return;
		}

		script = document.createElement( 'script' );
		script.src = config.langBase + code + '.js?ver=' + encodeURIComponent( config.version );
		script.onload = done;
		script.onerror = done;
		document.head.appendChild( script );
	}

	function setLang( code ) {
		state.lang = code;
		loadStrings( code, function () {
			lang = code;
			fill();
			commit();
			if ( refs.langs[ code ] ) {
				refs.langs[ code ].focus();
			}
		} );
	}

	/* ---------- changing a setting ---------- */

	// Any manual change means the visitor is no longer on a preset.
	function touched() {
		state.profile = '';
	}

	function setSize( value ) {
		state.size = clamp( value, SIZE.min, SIZE.max );
		touched();
		commit();
	}

	function setSpacing( value ) {
		state.spacing = clamp( value, 0, SPACING_MAX );
		touched();
		commit();
	}

	function setColor( id ) {
		state.color = id;
		touched();
		commit();
	}

	function toggleTool( key ) {
		state.tools[ key ] = ! state.tools[ key ];
		touched();
		commit();
	}

	// Cycles through a few larger sizes, then back to normal.
	function cycleSize() {
		var next = SIZE.quick.filter( function ( s ) {
			return s > state.size;
		} )[ 0 ];
		setSize( next || SIZE.min );
	}

	function toggleContrast() {
		setColor( 'contrast' === state.color ? 'default' : 'contrast' );
	}

	// Only touches controls the admin left switched on.
	function applyProfile( id ) {
		var keep = state.lang;
		var preset = PROFILES[ id ];

		if ( state.profile === id ) {
			state = defaults();
			state.lang = keep;
			return commit();
		}

		state = defaults();
		state.lang = keep;
		state.profile = id;

		if ( has( 'reading', 'text_size' ) ) {
			state.size = preset.size;
		}
		if ( has( 'reading', 'spacing' ) ) {
			state.spacing = preset.spacing;
		}
		if ( has( 'tools', 'colors' ) ) {
			state.color = preset.color;
		}
		TOOLS.forEach( function ( tool ) {
			state.tools[ tool.key ] = has( tool.list, tool.feature ) && !! preset.tools[ tool.key ];
		} );

		commit();
	}

	function resetAll() {
		var keep = state.lang;
		state = defaults();
		state.lang = keep;
		commit();
		refs.live.textContent = t( 'resetDone' );
	}

	/* ---------- building the widget ---------- */

	function build() {
		root = el( 'div', { id: 'easy-access', 'class': 'easy-access ea-pos-' + config.position + ' ea-shape-' + config.design.shape + ( 'light' === config.design.theme ? ' easy-access--light' : '' ) } );

		root.style.setProperty( '--ea-accent', accent );
		root.style.setProperty( '--ea-on-accent', readableOn( accent ) );
		root.style.setProperty( '--ea-radius', config.design.radius + 'px' );

		if ( 'system' !== config.design.headingFont ) {
			root.style.setProperty( '--ea-font-heading', window.getComputedStyle( document.body ).fontFamily );
		}

		fill();
		root.addEventListener( 'keydown', onKeydown );
		document.body.appendChild( root );
	}

	// Rebuilds the inside of the widget. Called once at the start and again
	// when the visitor picks another language.
	function fill() {
		refs = { profiles: {}, swatches: {}, switches: {}, langs: {}, quick: {} };

		root.setAttribute( 'lang', lang );
		root.setAttribute( 'dir', isRtl() ? 'rtl' : 'ltr' );
		root.textContent = '';

		refs.scrim = el( 'div', { 'class': 'ea-scrim' } );
		refs.scrim.addEventListener( 'click', function () {
			setMode( 'closed', true );
		} );
		refs.live = el( 'div', { 'class': 'ea-sr', role: 'status' } );
		refs.toast = el( 'div', { 'class': 'ea-toast', role: 'status', hidden: 'hidden' } );

		root.appendChild( refs.scrim );
		root.appendChild( buildTab() );
		root.appendChild( buildQuickBar() );
		root.appendChild( buildDrawer() );
		root.appendChild( refs.live );
		root.appendChild( refs.toast );

		setMode( mode, false );
		sync();
	}

	function buildTab() {
		refs.tab = el( 'button', { type: 'button', 'class': 'ea-tab', 'aria-expanded': 'false' }, [
			icon(),
			el( 'span', { 'class': 'ea-tab-label' }, tabLabel() )
		] );
		refs.tab.addEventListener( 'click', function () {
			if ( 'closed' !== mode ) {
				setMode( 'closed', false );
			} else {
				setMode( config.quickBar ? 'quick' : 'drawer', false );
			}
		} );
		return refs.tab;
	}

	function buildQuickBar() {
		var items = [];

		if ( has( 'reading', 'text_size' ) ) {
			items.push( { id: 'text', glyph: 'A+', label: 'qText', run: cycleSize } );
		}
		if ( has( 'tools', 'colors' ) ) {
			items.push( { id: 'contrast', glyph: 'contrast', label: 'qContrast', run: toggleContrast } );
		}
		if ( has( 'reading', 'read_aloud' ) ) {
			items.push( { id: 'read', glyph: 'play', label: 'qRead', run: function () {
				toggleTool( 'read' );
			} } );
		}
		items.push( { id: 'all', glyph: 'more', label: 'qAll', run: function () {
			setMode( 'drawer', false );
		} } );

		refs.bar = el( 'div', { id: 'ea-quickbar', 'class': 'ea-quickbar', role: 'group', 'aria-label': t( 'quickLabel' ) } );

		items.forEach( function ( item ) {
			var btn = el( 'button', { type: 'button', 'class': 'ea-q' }, [
				el( 'b', { 'aria-hidden': 'true', dir: 'ltr' }, glyph( item.glyph ) ),
				el( 'span', {}, t( item.label ) )
			] );
			btn.addEventListener( 'click', item.run );
			refs.quick[ item.id ] = btn;
			refs.bar.appendChild( btn );
		} );

		return refs.bar;
	}

	function buildDrawer() {
		var sections = [];

		refs.title = el( 'h2', { id: 'ea-title', tabindex: '-1' }, tabLabel() );
		refs.close = el( 'button', { type: 'button', 'class': 'ea-close', 'aria-label': t( 'close' ) }, '×' );
		refs.close.addEventListener( 'click', function () {
			setMode( 'closed', true );
		} );

		refs.drawer = el( 'div', { id: 'ea-drawer', 'class': 'ea-drawer', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'ea-title' } );
		refs.drawer.appendChild( el( 'div', { 'class': 'ea-head' }, [ refs.title, refs.close, buildLangs() ].filter( Boolean ) ) );

		sections.push( buildProfiles(), buildText(), buildColors(), buildTools() );
		sections.filter( Boolean ).forEach( function ( section ) {
			refs.drawer.appendChild( section );
		} );

		refs.reset = el( 'button', { type: 'button', 'class': 'ea-reset' }, t( 'reset' ) );
		refs.reset.addEventListener( 'click', resetAll );
		refs.drawer.appendChild( el( 'div', { 'class': 'ea-foot' }, refs.reset ) );

		return refs.drawer;
	}

	function buildLangs() {
		var wrap;

		if ( ! config.languages.showSwitch || config.languages.available.length < 2 ) {
			return null;
		}

		wrap = el( 'div', { 'class': 'ea-langs', role: 'group', 'aria-label': t( 'langLabel' ) } );

		LANGUAGES.filter( function ( l ) {
			return config.languages.available.indexOf( l.code ) > -1;
		} ).forEach( function ( l ) {
			var btn = el( 'button', { type: 'button', 'class': 'ea-lang', lang: l.code, 'aria-label': l.name, 'aria-pressed': 'false' }, l.short );
			btn.addEventListener( 'click', function () {
				if ( l.code !== lang ) {
					setLang( l.code );
				}
			} );
			refs.langs[ l.code ] = btn;
			wrap.appendChild( btn );
		} );

		return wrap;
	}

	function section( titleKey, body ) {
		return el( 'section', { 'class': 'ea-sec' }, [ el( 'h3', { 'class': 'ea-lbl' }, t( titleKey ) ) ].concat( body ) );
	}

	function buildProfiles() {
		var ids = config.features.profiles.filter( function ( id ) {
			return PROFILES[ id ];
		} );

		if ( ! ids.length ) {
			return null;
		}

		return section( 'profilesTitle', el( 'div', { 'class': 'ea-grid' }, ids.map( function ( id ) {
			var btn = el( 'button', { type: 'button', 'class': 'ea-profile', 'aria-pressed': 'false' }, [
				el( 'b', {}, t( id ) ),
				el( 'small', {}, t( id + 'D' ) )
			] );
			btn.addEventListener( 'click', function () {
				applyProfile( id );
			} );
			refs.profiles[ id ] = btn;
			return btn;
		} ) ) );
	}

	function stepper( id, labelKey, onLess, onMore ) {
		var less = el( 'button', { type: 'button', 'class': 'ea-step', 'aria-label': t( 'less' ) + ' ' + t( labelKey ).toLowerCase() }, '−' );
		var more = el( 'button', { type: 'button', 'class': 'ea-step', 'aria-label': t( 'more' ) + ' ' + t( labelKey ).toLowerCase() }, '+' );
		var out = el( 'span', { 'class': 'ea-val', 'aria-live': 'polite' } );

		less.addEventListener( 'click', onLess );
		more.addEventListener( 'click', onMore );
		refs[ id ] = { less: less, more: more, out: out };

		return el( 'div', { 'class': 'ea-row' }, [
			el( 'span', {}, t( labelKey ) ),
			el( 'div', { 'class': 'ea-st' }, [ less, out, more ] )
		] );
	}

	function buildText() {
		var rows = [];

		if ( has( 'reading', 'text_size' ) ) {
			rows.push( stepper( 'size', 'sizeLabel', function () {
				setSize( state.size - SIZE.step );
			}, function () {
				setSize( state.size + SIZE.step );
			} ) );
		}
		if ( has( 'reading', 'spacing' ) ) {
			rows.push( stepper( 'spacing', 'spacingLabel', function () {
				setSpacing( state.spacing - 1 );
			}, function () {
				setSpacing( state.spacing + 1 );
			} ) );
		}

		return rows.length ? section( 'textTitle', rows ) : null;
	}

	function buildColors() {
		if ( ! has( 'tools', 'colors' ) ) {
			return null;
		}

		return section( 'colorsTitle', el( 'div', { 'class': 'ea-swatches', role: 'group', 'aria-label': t( 'colorsTitle' ) }, COLORS.map( function ( c ) {
			var btn = el( 'button', { type: 'button', 'class': 'ea-sw', 'aria-label': t( c.label ), 'aria-pressed': 'false' }, 'Aa' );
			btn.style.backgroundColor = c.bg;
			btn.style.color = c.fg;
			btn.addEventListener( 'click', function () {
				setColor( c.id );
			} );
			refs.swatches[ c.id ] = btn;
			return btn;
		} ) ) );
	}

	function buildTools() {
		var rows = TOOLS.filter( function ( tool ) {
			return has( tool.list, tool.feature );
		} ).map( function ( tool ) {
			var labelId = 'ea-sw-' + tool.key;
			var btn = el( 'button', { type: 'button', 'class': 'ea-switch', role: 'switch', 'aria-checked': 'false', 'aria-labelledby': labelId } );
			btn.addEventListener( 'click', function () {
				toggleTool( tool.key );
			} );
			refs.switches[ tool.key ] = btn;
			return el( 'div', { 'class': 'ea-row' }, [ el( 'span', { id: labelId }, t( tool.label ) ), btn ] );
		} );

		return rows.length ? section( 'toolsTitle', rows ) : null;
	}

	/* ---------- keeping the screen in step with the state ---------- */

	function sync() {
		Object.keys( refs.langs ).forEach( function ( code ) {
			refs.langs[ code ].setAttribute( 'aria-pressed', String( code === lang ) );
		} );
		Object.keys( refs.profiles ).forEach( function ( id ) {
			refs.profiles[ id ].setAttribute( 'aria-pressed', String( state.profile === id ) );
		} );
		Object.keys( refs.swatches ).forEach( function ( id ) {
			refs.swatches[ id ].setAttribute( 'aria-pressed', String( state.color === id ) );
		} );
		Object.keys( refs.switches ).forEach( function ( key ) {
			refs.switches[ key ].setAttribute( 'aria-checked', String( state.tools[ key ] ) );
		} );

		if ( refs.size ) {
			refs.size.out.textContent = state.size + '%';
			refs.size.less.disabled = state.size <= SIZE.min;
			refs.size.more.disabled = state.size >= SIZE.max;
		}
		if ( refs.spacing ) {
			refs.spacing.out.textContent = t( 'spacing' + state.spacing );
			refs.spacing.less.disabled = state.spacing <= 0;
			refs.spacing.more.disabled = state.spacing >= SPACING_MAX;
		}

		if ( refs.quick.text ) {
			refs.quick.text.setAttribute( 'aria-label', t( 'qTextAria' ).replace( '{n}', state.size ) );
			refs.quick.text.setAttribute( 'aria-pressed', String( state.size > SIZE.min ) );
		}
		if ( refs.quick.contrast ) {
			refs.quick.contrast.setAttribute( 'aria-pressed', String( 'contrast' === state.color ) );
		}
		if ( refs.quick.read ) {
			refs.quick.read.setAttribute( 'aria-pressed', String( state.tools.read ) );
		}
	}

	/* ---------- opening, closing and keyboard ---------- */

	function setMode( next, returnFocus ) {
		var prev = mode;

		mode = next;
		root.classList.toggle( 'is-quick', 'quick' === next );
		root.classList.toggle( 'is-drawer', 'drawer' === next );
		refs.tab.setAttribute( 'aria-expanded', String( 'closed' !== next ) );
		refs.tab.setAttribute( 'aria-controls', 'drawer' === next || ! config.quickBar ? 'ea-drawer' : 'ea-quickbar' );

		document.removeEventListener( 'pointerdown', onOutside );
		if ( 'quick' === next ) {
			document.addEventListener( 'pointerdown', onOutside );
		}

		if ( 'drawer' === next && 'drawer' !== prev ) {
			// In the settings preview, taking focus would pull it out of the form being edited.
			if ( ! config.preview ) {
				refs.title.focus();
			}
		} else if ( returnFocus && 'closed' === next && 'closed' !== prev ) {
			refs.tab.focus();
		}
	}

	function onOutside( event ) {
		if ( ! root.contains( event.target ) ) {
			setMode( 'closed', false );
		}
	}

	function onKeydown( event ) {
		if ( 'Escape' === event.key && 'closed' !== mode ) {
			event.stopPropagation();
			setMode( 'closed', true );
			return;
		}

		if ( 'Tab' === event.key && 'drawer' === mode ) {
			trapFocus( event );
		}
	}

	// Keeps Tab inside the open drawer, wrapping at both ends.
	function trapFocus( event ) {
		var items = refs.drawer.querySelectorAll( 'button:not([disabled])' );
		var first = items[ 0 ];
		var last = items[ items.length - 1 ];
		var active = document.activeElement;

		if ( event.shiftKey && ( active === first || active === refs.title ) ) {
			last.focus();
			event.preventDefault();
		} else if ( ! event.shiftKey && active === last ) {
			first.focus();
			event.preventDefault();
		}
	}

	/* ---------- start ---------- */

	loadStrings( lang, function () {
		build();
		if ( config.preview ) {
			setMode( 'drawer', false );
		}
		sync();
		document.dispatchEvent( new CustomEvent( 'easyaccess:change', { detail: snapshot() } ) );
	} );

	var noticeTimer = 0;

	window.easyAccess = {
		version: config.version,
		getState: snapshot,
		// For features.js: translated text, and a way to flip a tool from code
		// (reading aloud switches itself off when it reaches the end).
		t: t,
		getLang: function () {
			return lang;
		},
		announce: function ( message ) {
			if ( refs && refs.live ) {
				refs.live.textContent = message;
			}
		},
		// A short message people can see, not only hear. Used when something
		// they asked for cannot work, such as reading aloud with no voice.
		notice: function ( message ) {
			if ( ! refs || ! refs.toast ) {
				return;
			}
			window.clearTimeout( noticeTimer );
			refs.toast.textContent = message;
			refs.toast.removeAttribute( 'hidden' );
			noticeTimer = window.setTimeout( function () {
				refs.toast.setAttribute( 'hidden', 'hidden' );
			}, 9000 );
		},
		setTool: function ( key, value ) {
			if ( state.tools.hasOwnProperty( key ) && state.tools[ key ] !== !! value ) {
				state.tools[ key ] = !! value;
				commit();
			}
		},
		open: function () {
			if ( root ) {
				setMode( 'drawer', false );
			}
		},
		close: function () {
			if ( root ) {
				setMode( 'closed', true );
			}
		}
	};
}() );
