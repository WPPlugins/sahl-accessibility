/**
 * Sahl Accessibility settings screen.
 *
 * jQuery is fine here: WordPress's color picker needs it and it is already
 * loaded in wp-admin. The visitor widget stays free of it.
 *
 * Three things happen here: the color picker, the searchable page picker and
 * the live preview.
 */
( function ( $ ) {
	'use strict';

	var admin = window.easyAccessAdmin || { i18n: {} };
	var i18n = admin.i18n;

	function say( node, message ) {
		node.text( message );
	}

	/* ---------- searchable page picker ---------- */

	// The field is a plain multi-select holding only the chosen items. This
	// hides it, shows the choices as removable chips and searches the rest
	// of the site over AJAX.
	function picker( $box ) {
		var $select = $box.find( 'select' );
		var $chips = $( '<ul class="easy-access-picker__chips"></ul>' );
		var $search = $( '<input type="search" class="easy-access-picker__search" autocomplete="off">' );
		var $results = $( '<ul class="easy-access-picker__results" hidden></ul>' );
		var $status = $( '<p class="screen-reader-text" role="status" aria-live="polite"></p>' );
		var searchId = $select.attr( 'id' ) + '-search';
		var $label = $( '<label class="screen-reader-text"></label>' ).attr( 'for', searchId );
		var timer = 0;
		var request = null;

		$label.text( $select.closest( '.easy-access-field' ).find( '.easy-access-field__label' ).first().text() );
		$search.attr( 'id', searchId );
		$select.prop( 'hidden', true );
		$box.append( $chips, $label, $search, $results, $status );

		function selected() {
			return $select.find( 'option' ).map( function () {
				return this.value;
			} ).get();
		}

		function drawChips() {
			$chips.empty();
			$select.find( 'option' ).each( function () {
				var $option = $( this );
				var title = $option.text();
				var $remove = $( '<button type="button" class="easy-access-picker__remove"></button>' )
					.attr( 'aria-label', i18n.remove.replace( '%s', title ) )
					.text( '×' );

				$remove.on( 'click', function () {
					$option.remove();
					drawChips();
					$select.trigger( 'change' );
					$search.trigger( 'focus' );
				} );

				$chips.append(
					$( '<li class="easy-access-picker__chip"></li>' )
						.append( $( '<span></span>' ).text( title ), $( '<small></small>' ).text( $option.data( 'type' ) ), $remove )
				);
			} );
		}

		function add( item ) {
			$( '<option selected></option>' ).val( item.id ).attr( 'data-type', item.type ).text( item.title ).appendTo( $select );
			drawChips();
			$select.trigger( 'change' );
			say( $status, i18n.added );
		}

		function drawResults( items ) {
			var chosen = selected();
			var shown = items.filter( function ( item ) {
				return chosen.indexOf( String( item.id ) ) < 0;
			} );

			$results.empty();
			shown.forEach( function ( item ) {
				var $btn = $( '<button type="button" class="easy-access-picker__result"></button>' )
					.append( $( '<span></span>' ).text( item.title ), $( '<small></small>' ).text( item.type ) );
				$btn.on( 'click', function () {
					add( item );
					$( this ).closest( 'li' ).remove();
					$search.trigger( 'focus' );
				} );
				$results.append( $( '<li></li>' ).append( $btn ) );
			} );

			$results.prop( 'hidden', ! shown.length );
			say( $status, shown.length ? ( 1 === shown.length ? i18n.foundOne : i18n.found.replace( '%d', shown.length ) ) : i18n.none );
		}

		function search() {
			if ( request ) {
				request.abort();
			}
			say( $status, i18n.searching );
			request = $.getJSON( $box.data( 'ajax' ), {
				action: $box.data( 'action' ),
				nonce: $box.data( 'nonce' ),
				q: $.trim( $search.val() )
			} ).done( function ( response ) {
				if ( response && response.success ) {
					drawResults( response.data.results );
				}
			} ).fail( function ( xhr, status ) {
				if ( 'abort' !== status ) {
					say( $status, i18n.failed );
				}
			} );
		}

		$search.on( 'input focus', function () {
			window.clearTimeout( timer );
			timer = window.setTimeout( search, 250 );
		} );

		// Arrow keys move between the search box and the results.
		$box.on( 'keydown', function ( event ) {
			var $buttons = $results.find( 'button' );
			var index = $buttons.index( document.activeElement );

			if ( 'Escape' === event.key ) {
				$results.prop( 'hidden', true );
				$search.trigger( 'focus' );
			} else if ( 'ArrowDown' === event.key && $buttons.length ) {
				$buttons.eq( Math.min( index + 1, $buttons.length - 1 ) ).trigger( 'focus' );
				event.preventDefault();
			} else if ( 'ArrowUp' === event.key && index > -1 ) {
				( index > 0 ? $buttons.eq( index - 1 ) : $search ).trigger( 'focus' );
				event.preventDefault();
			}
		} );

		$( document ).on( 'click', function ( event ) {
			if ( ! $( event.target ).closest( $box ).length ) {
				$results.prop( 'hidden', true );
			}
		} );

		drawChips();
	}

	/* ---------- live preview ---------- */

	// The site is loaded in an iframe with the form's values in the address.
	// The server cleans them like a real save, nothing is stored. Each change
	// reloads the frame after a short pause.
	function preview( $form ) {
		var $frame = $( '#easy-access-preview-frame' );
		var $stage = $frame.parent();
		var $note = $( '#easy-access-preview-status' );
		var note = $note.text();
		var size = 'desktop';
		var timer = 0;
		var SIZES = { desktop: [ 1000, 720 ], phone: [ 390, 760 ] };

		if ( ! $frame.length ) {
			return;
		}

		function fit() {
			var box = SIZES[ size ];
			// Never taller than about 560px on screen, so it fits beside the form.
			var scale = Math.min( 1, $stage.width() / box[ 0 ], 560 / box[ 1 ] );

			$frame.css( { width: box[ 0 ], height: box[ 1 ], transform: 'scale(' + scale + ')' } );
			$stage.css( 'height', Math.round( box[ 1 ] * scale ) );
		}

		function load() {
			var values = $form.serializeArray().filter( function ( field ) {
				return 0 === field.name.indexOf( admin.optionName + '[' );
			} );
			var url = new window.URL( admin.previewUrl );

			url.searchParams.set( 'easy_access_preview', admin.previewNonce );
			url.searchParams.set( 'ea', $.param( values ) );
			say( $note, i18n.loading );
			$frame.attr( 'src', url.toString() );
		}

		function later() {
			window.clearTimeout( timer );
			timer = window.setTimeout( load, 600 );
		}

		$frame.on( 'load', function () {
			say( $note, note );
		} );

		$form.on( 'input change', later );

		$( '.easy-access-preview__size' ).on( 'click', function () {
			size = $( this ).data( 'size' );
			$( '.easy-access-preview__size' ).attr( 'aria-pressed', 'false' );
			$( this ).attr( 'aria-pressed', 'true' );
			fit();
		} );

		$( window ).on( 'resize', fit );

		fit();
		load();
	}

	$( function () {
		var $form = $( '.easy-access-admin__form' );

		$( '.easy-access-color' ).wpColorPicker( {
			// The picker updates its input a moment after this fires.
			change: function () {
				window.setTimeout( function () {
					$form.trigger( 'change' );
				}, 30 );
			},
			clear: function () {
				window.setTimeout( function () {
					$form.trigger( 'change' );
				}, 30 );
			}
		} );

		$( '.easy-access-picker' ).each( function () {
			picker( $( this ) );
		} );

		preview( $form );
	} );
}( jQuery ) );
