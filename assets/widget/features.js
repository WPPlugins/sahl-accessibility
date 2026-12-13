/**
 * Sahl Accessibility: applies the visitor's choices to the page.
 *
 * widget.js builds the panel and keeps the choices. Every change arrives here
 * as an "easyaccess:change" event, and this file turns it into real changes on
 * the page: text size, spacing, colors, highlighted links, stopped motion, a
 * large cursor, a readable font, the reading guide, reading aloud and the
 * skip link.
 *
 * Most of it is classes on <html> that features.css reacts to. Text size is
 * the exception, see the comment on applySize().
 *
 * Plain JavaScript, no dependencies, no build step.
 */
( function () {
	'use strict';

	var api = window.easyAccess;
	var config = window.easyAccessConfig;

	if ( ! api || ! config ) {
		return;
	}

	var html = document.documentElement;
	var applied = { size: 100, flatLines: true };
	var scaled = [];
	var watcher = null;
	var watchTimer = 0;
	var lastRun = 0;
	var current = api.getState();

	/* ---------- what the admin allows ---------- */

	// A choice saved earlier must not apply if the admin has since switched
	// that feature off.
	function allowed( list, feature ) {
		return config.features[ list ].indexOf( feature ) > -1;
	}

	function setClass( name, on ) {
		html.classList.toggle( name, !! on );
	}

	/* ---------- text size ---------- */

	// Themes set sizes in px, em, rem and vw, so changing the root font size
	// only moves some of the page. Instead each element that has text of its
	// own gets its real size multiplied, and the original is put back when the
	// size goes back to 100%. All sizes are read first and written second, so
	// the browser lays the page out once, not once per element.
	var SKIP_TAGS = { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, SVG: 1, TEMPLATE: 1, IFRAME: 1, CANVAS: 1 };
	var FORM_TAGS = { INPUT: 1, TEXTAREA: 1, SELECT: 1, BUTTON: 1 };

	function ownText( node ) {
		var kid = node.firstChild;
		while ( kid ) {
			if ( 3 === kid.nodeType && /\S/.test( kid.nodeValue ) ) {
				return true;
			}
			kid = kid.nextSibling;
		}
		return false;
	}

	function textElements() {
		var found = [];
		var walker = document.createTreeWalker( document.body, NodeFilter.SHOW_ELEMENT, {
			acceptNode: function ( node ) {
				if ( SKIP_TAGS[ node.tagName.toUpperCase() ] || 'easy-access' === node.id || 'wpadminbar' === node.id || 'ea-guide' === node.id ) {
					return NodeFilter.FILTER_REJECT;
				}
				return FORM_TAGS[ node.tagName ] || ownText( node ) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
			}
		} );

		while ( walker.nextNode() ) {
			found.push( walker.currentNode );
		}
		return found;
	}

	function restoreSizes() {
		scaled.forEach( function ( item ) {
			item.el.style.removeProperty( 'font-size' );
			item.el.style.removeProperty( 'line-height' );
			if ( item.fs ) {
				item.el.style.setProperty( 'font-size', item.fs, item.fsPriority );
			}
			if ( item.lh ) {
				item.el.style.setProperty( 'line-height', item.lh, item.lhPriority );
			}
		} );
		scaled = [];
	}

	// keepLines: while Spacing is on, line height comes from the stylesheet as
	// a multiple of the font size, so it already follows the bigger text.
	function applySize( percent, keepLines ) {
		var factor = percent / 100;
		var items;

		// Themes often animate font-size (transition: all). A size read in the
		// middle of that animation is not the real one, so transitions are
		// switched off while measuring and writing.
		html.classList.add( 'ea-measuring' );
		restoreSizes();
		applied.size = percent;
		applied.flatLines = keepLines;

		if ( percent <= 100 ) {
			settle();
			return;
		}

		items = textElements().map( function ( node ) {
			var cs = window.getComputedStyle( node );
			return {
				el: node,
				size: parseFloat( cs.fontSize ),
				line: cs.lineHeight,
				fs: node.style.getPropertyValue( 'font-size' ),
				fsPriority: node.style.getPropertyPriority( 'font-size' ),
				lh: node.style.getPropertyValue( 'line-height' ),
				lhPriority: node.style.getPropertyPriority( 'line-height' )
			};
		} );

		items.forEach( function ( item ) {
			if ( ! item.size ) {
				return;
			}
			item.el.style.setProperty( 'font-size', ( item.size * factor ) + 'px', 'important' );
			if ( keepLines && /px$/.test( item.line ) ) {
				item.el.style.setProperty( 'line-height', ( parseFloat( item.line ) * factor ) + 'px', 'important' );
			}
		} );

		scaled = items;
		settle();
	}

	// Lets the new sizes take effect while transitions are still off, then
	// turns transitions back on. Without the forced layout the theme would
	// animate from the old size to the new one.
	function settle() {
		void document.body.offsetHeight; // eslint-disable-line no-void
		html.classList.remove( 'ea-measuring' );
	}

	/* ---------- colors ---------- */

	function readableOn( hex ) {
		var n = parseInt( hex.slice( 1 ), 16 );
		var c = [ n >> 16, ( n >> 8 ) & 255, n & 255 ].map( function ( v ) {
			v /= 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ] > 0.179 ? '#0a0a09' : '#ffffff';
	}

	function palette( id ) {
		var accent = /^#[0-9a-f]{6}$/i.test( config.design.accent ) ? config.design.accent : '#daff3d';
		var fg = readableOn( accent );
		var all = {
			contrast: { bg: '#000000', fg: '#ffe14d', link: '#6ee7ff' },
			night: { bg: '#14171f', fg: '#e6e9f2', link: '#8ab4ff' },
			cream: { bg: '#fff4d6', fg: '#0a0a09', link: '#0b3fb3' },
			accent: { bg: accent, fg: fg, link: fg }
		};
		return all[ id ] || null;
	}

	function applyColors( id ) {
		var p = allowed( 'tools', 'colors' ) ? palette( id ) : null;

		[ 'bg', 'fg', 'link' ].forEach( function ( name ) {
			if ( p ) {
				html.style.setProperty( '--ea-page-' + name, p[ name ] );
			} else {
				html.style.removeProperty( '--ea-page-' + name );
			}
		} );
		setClass( 'ea-colors', p );
	}

	/* ---------- stop animations ---------- */

	function stopMedia() {
		Array.prototype.forEach.call( document.querySelectorAll( 'video' ), function ( video ) {
			if ( video.autoplay || ! video.paused ) {
				video.removeAttribute( 'autoplay' );
				video.pause();
			}
		} );
		Array.prototype.forEach.call( document.querySelectorAll( 'marquee' ), function ( m ) {
			if ( 'function' === typeof m.stop ) {
				m.stop();
			}
		} );
	}

	/* ---------- reading guide ---------- */

	var guide = null;
	var guideY = null;
	var guideFrame = 0;

	function moveGuide( y ) {
		guideY = y;
		if ( ! guideFrame ) {
			guideFrame = window.requestAnimationFrame( function () {
				guideFrame = 0;
				if ( guide ) {
					guide.style.transform = 'translateY(' + Math.round( guideY - guide.offsetHeight / 2 ) + 'px)';
				}
			} );
		}
	}

	function onPointer( event ) {
		moveGuide( event.clientY );
	}

	function onTouch( event ) {
		if ( event.touches && event.touches[ 0 ] ) {
			moveGuide( event.touches[ 0 ].clientY );
		}
	}

	// Keyboard users move it by tabbing.
	function onFocus( event ) {
		var box;
		if ( event.target && event.target.getBoundingClientRect && ! event.target.closest( '#easy-access' ) ) {
			box = event.target.getBoundingClientRect();
			moveGuide( box.top + box.height / 2 );
		}
	}

	function applyGuide( on ) {
		on = on && allowed( 'reading', 'reading_guide' );

		if ( on && ! guide ) {
			guide = document.createElement( 'div' );
			guide.id = 'ea-guide';
			guide.setAttribute( 'aria-hidden', 'true' );
			document.body.appendChild( guide );
			moveGuide( window.innerHeight / 2 );
			document.addEventListener( 'mousemove', onPointer, { passive: true } );
			document.addEventListener( 'touchmove', onTouch, { passive: true } );
			document.addEventListener( 'touchstart', onTouch, { passive: true } );
			document.addEventListener( 'focusin', onFocus );
		} else if ( ! on && guide ) {
			document.removeEventListener( 'mousemove', onPointer );
			document.removeEventListener( 'touchmove', onTouch );
			document.removeEventListener( 'touchstart', onTouch );
			document.removeEventListener( 'focusin', onFocus );
			guide.remove();
			guide = null;
		}
	}

	/* ---------- read aloud ---------- */

	var synth = window.speechSynthesis;
	var reading = false;
	var queue = [];
	var picked = '';

	// Text the visitor selected before pressing Read. Pressing a button can
	// clear the selection in some browsers, so it is remembered.
	document.addEventListener( 'selectionchange', function () {
		var sel = window.getSelection();
		var text = sel ? String( sel ).trim() : '';
		var node = sel && sel.anchorNode ? ( 3 === sel.anchorNode.nodeType ? sel.anchorNode.parentNode : sel.anchorNode ) : null;

		if ( text && node && ! node.closest( '#easy-access' ) ) {
			picked = text;
		}
	} );

	function visible( node ) {
		return node.checkVisibility ? node.checkVisibility() : null !== node.offsetParent;
	}

	// Visible text of the main content, one line per block.
	function pageText() {
		var root = document.querySelector( 'main, [role="main"], article, #content, #main' ) || document.body;
		var out = [];
		var last = null;
		var walker = document.createTreeWalker( root, NodeFilter.SHOW_TEXT, {
			acceptNode: function ( node ) {
				var p = node.parentNode;
				if ( ! /\S/.test( node.nodeValue ) || ! p || p.closest( '#easy-access, #wpadminbar, script, style, noscript, [aria-hidden="true"]' ) || ! visible( p ) ) {
					return NodeFilter.FILTER_REJECT;
				}
				return NodeFilter.FILTER_ACCEPT;
			}
		} );

		while ( walker.nextNode() ) {
			var parent = walker.currentNode.parentNode;
			if ( parent !== last && 0 !== window.getComputedStyle( parent ).display.indexOf( 'inline' ) ) {
				out.push( '\n' );
			}
			out.push( walker.currentNode.nodeValue.replace( /\s+/g, ' ' ) );
			last = parent;
		}

		return out.join( '' );
	}

	// Short pieces, because some browsers cut off or stall on long speech.
	function pieces( text ) {
		var list = [];
		text.split( /\n+/ ).forEach( function ( line ) {
			var sentences = line.match( /[^.!?؟۔]+[.!?؟۔]*\s*/g ) || [];
			var chunk = '';
			sentences.forEach( function ( s ) {
				if ( chunk && ( chunk + s ).length > 200 ) {
					list.push( chunk.trim() );
					chunk = '';
				}
				chunk += s;
			} );
			if ( chunk.trim() ) {
				list.push( chunk.trim() );
			}
		} );
		return list;
	}

	// Arabic script covers Arabic, Urdu and Persian.
	var ARABIC_SCRIPT = /[\u0600-\u06FF\u0750-\u077F\uFB50-\uFDFF\uFE70-\uFEFF]/g;
	var LETTER = /[A-Za-z\u00C0-\u024F\u0600-\u06FF\u0750-\u077F\uFB50-\uFDFF\uFE70-\uFEFF]/g;
	var missingVoices = [];

	function pageLang() {
		return ( html.getAttribute( 'lang' ) || api.getLang() || 'en' ).slice( 0, 2 ).toLowerCase();
	}

	// Picks the language of one piece of text. A page can mix scripts, like
	// an English page with an Urdu line, and each needs its own voice.
	function langOf( text ) {
		var page = pageLang();
		var arabic = ( text.match( ARABIC_SCRIPT ) || [] ).length;
		var letters = ( text.match( LETTER ) || [] ).length;
		var rtlPage = [ 'ar', 'ur', 'fa' ];
		var widget = String( api.getLang() ).slice( 0, 2 );

		if ( letters && arabic / letters > 0.5 ) {
			if ( rtlPage.indexOf( page ) > -1 ) {
				return page;
			}
			return rtlPage.indexOf( widget ) > -1 ? widget : 'ar';
		}
		if ( rtlPage.indexOf( page ) > -1 ) {
			return rtlPage.indexOf( widget ) > -1 ? 'en' : widget;
		}
		return page;
	}

	function voiceFor( code ) {
		var prefix = String( code ).slice( 0, 2 ).toLowerCase();
		var voices = synth.getVoices();
		var best = null;
		var i;
		for ( i = 0; i < voices.length; i++ ) {
			if ( voices[ i ].lang && voices[ i ].lang.slice( 0, 2 ).toLowerCase() === prefix ) {
				// A voice on the device keeps working offline, so it wins.
				if ( voices[ i ].localService ) {
					return voices[ i ];
				}
				best = best || voices[ i ];
			}
		}
		return best;
	}

	// Chrome fills the voice list a moment after the page loads.
	function withVoices( done ) {
		var waited = false;
		function go() {
			if ( ! waited ) {
				waited = true;
				done();
			}
		}
		if ( synth.getVoices().length ) {
			done();
			return;
		}
		synth.addEventListener( 'voiceschanged', go );
		window.setTimeout( go, 1500 );
	}

	function languageName( code ) {
		try {
			return new Intl.DisplayNames( [ api.getLang() ], { type: 'language' } ).of( code );
		} catch ( e ) {
			return code;
		}
	}

	function tellMissing( code ) {
		if ( missingVoices.indexOf( code ) > -1 ) {
			return;
		}
		missingVoices.push( code );
		api.notice( api.t( 'readNoVoice' ).replace( '%s', languageName( code ) ) );
	}

	function speakNext() {
		var item, utter;

		if ( ! reading ) {
			return;
		}
		if ( ! queue.length ) {
			stopReading();
			api.setTool( 'read', false );
			return;
		}

		item = queue.shift();
		utter = new window.SpeechSynthesisUtterance( item.text );
		utter.lang = item.lang;
		utter.voice = item.voice;
		utter.onend = speakNext;
		utter.onerror = function ( event ) {
			// "canceled" and "interrupted" are what stopping on purpose looks like.
			if ( 'canceled' === event.error || 'interrupted' === event.error ) {
				return;
			}
			if ( 'language-unavailable' === event.error || 'voice-unavailable' === event.error ) {
				tellMissing( item.lang );
				speakNext();
				return;
			}
			stopReading();
			api.setTool( 'read', false );
		};
		synth.speak( utter );
	}

	function startReading() {
		var text;

		if ( reading ) {
			return;
		}
		if ( ! synth || ! window.SpeechSynthesisUtterance ) {
			api.announce( api.t( 'readUnsupported' ) );
			api.notice( api.t( 'readUnsupported' ) );
			api.setTool( 'read', false );
			return;
		}

		text = picked || pageText();
		picked = '';
		reading = true;
		missingVoices = [];
		synth.cancel();

		withVoices( function () {
			if ( ! reading ) {
				return;
			}
			// Only pieces a voice on this device can say are queued; the
			// visitor is told once about each language that has no voice.
			queue = [];
			pieces( text ).forEach( function ( piece ) {
				var code = langOf( piece );
				var voice = voiceFor( code );
				if ( voice ) {
					queue.push( { text: piece, lang: voice.lang, voice: voice } );
				} else {
					tellMissing( code );
				}
			} );

			if ( ! queue.length ) {
				reading = false;
				api.setTool( 'read', false );
				return;
			}

			api.announce( api.t( 'readOn' ) );
			speakNext();
		} );
	}

	function stopReading() {
		if ( reading ) {
			reading = false;
			queue = [];
			if ( synth ) {
				synth.cancel();
			}
			api.announce( api.t( 'readOff' ) );
		}
	}

	window.addEventListener( 'pagehide', function () {
		if ( synth ) {
			synth.cancel();
		}
	} );

	/* ---------- skip link ---------- */

	var skip = null;

	function skipTarget() {
		return document.querySelector( 'main, [role="main"], #main, #content, #primary, .site-main' );
	}

	// Many themes ship their own. A second one would be noise.
	function themeHasSkipLink() {
		return !! document.querySelector( 'a.skip-link, a.skip-to-content, a[href="#content"], a[href="#main"], a[href="#primary"], a[href="#main-content"], a[href="#site-content"]' );
	}

	function addSkipLink() {
		var target = skipTarget();

		if ( ! config.skipLink || skip || ! target || themeHasSkipLink() ) {
			return;
		}

		if ( ! target.id ) {
			target.id = 'ea-main';
		}

		skip = document.createElement( 'a' );
		skip.className = 'ea-skip';
		skip.href = '#' + target.id;
		skip.addEventListener( 'click', function () {
			// The browser jumps to the anchor; this moves keyboard focus there too.
			target.setAttribute( 'tabindex', '-1' );
			window.setTimeout( function () {
				target.focus( { preventScroll: true } );
			}, 0 );
		} );
		document.body.insertBefore( skip, document.body.firstChild );
		labelSkipLink();
	}

	function labelSkipLink() {
		if ( skip ) {
			skip.textContent = api.t( 'skip' );
			skip.setAttribute( 'lang', api.getLang() );
		}
	}

	/* ---------- keeping up with the page ---------- */

	// Themes and builders add content after load: sliders, "load more",
	// popups. Re-run the size and media steps, at most every 1.5 seconds.
	function rerun() {
		watchTimer = 0;
		lastRun = Date.now();
		if ( applied.size > 100 ) {
			applySize( applied.size, applied.flatLines );
		}
		if ( current.tools.still ) {
			stopMedia();
		}
	}

	function schedule() {
		var wait = Math.max( 400, 1500 - ( Date.now() - lastRun ) );
		if ( ! watchTimer ) {
			watchTimer = window.setTimeout( rerun, wait );
		}
	}

	function watch( on ) {
		if ( on && ! watcher && window.MutationObserver ) {
			watcher = new window.MutationObserver( function ( list ) {
				var outside = list.some( function ( m ) {
					return ! ( m.target.closest && m.target.closest( '#easy-access, #ea-guide' ) );
				} );
				if ( outside ) {
					schedule();
				}
			} );
			watcher.observe( document.body, { childList: true, subtree: true } );
		} else if ( ! on && watcher ) {
			watcher.disconnect();
			watcher = null;
		}
	}

	/* ---------- apply everything ---------- */

	function apply( state ) {
		var size = allowed( 'reading', 'text_size' ) ? state.size : 100;
		var spacing = allowed( 'reading', 'spacing' ) ? state.spacing : 0;
		var tools = state.tools;

		current = state;

		setClass( 'ea-sp-1', 1 === spacing );
		setClass( 'ea-sp-2', 2 === spacing );
		setClass( 'ea-links', tools.links && allowed( 'tools', 'highlight_links' ) );
		setClass( 'ea-still', tools.still && allowed( 'tools', 'stop_animations' ) );
		setClass( 'ea-cursor', tools.cursor && allowed( 'tools', 'large_cursor' ) );
		setClass( 'ea-font', tools.font && allowed( 'tools', 'readable_font' ) );

		applyColors( state.color );
		applyGuide( tools.guide );

		if ( size !== applied.size || ( 0 === spacing ) !== applied.flatLines ) {
			applySize( size, 0 === spacing );
		}

		if ( tools.still && allowed( 'tools', 'stop_animations' ) ) {
			stopMedia();
		}

		if ( tools.read && allowed( 'reading', 'read_aloud' ) ) {
			startReading();
		} else {
			stopReading();
		}

		watch( size > 100 || !! tools.still );
		labelSkipLink();
	}

	document.addEventListener( 'easyaccess:change', function ( event ) {
		apply( event.detail );
	} );

	// Late-loading fonts and images change sizes, so measure again once
	// everything has arrived.
	window.addEventListener( 'load', function () {
		if ( applied.size > 100 ) {
			applySize( applied.size, applied.flatLines );
		}
	} );

	addSkipLink();
	apply( current );
}() );
