( function ( $ ) {
	'use strict';

	var E = window.SFWEngine;
	var D = window.SFW_ADMIN || { ruleSets: [] };

	$( function () {
		$( '.sfw-color' ).wpColorPicker();

		// Add / remove rule sets.
		var counter = Date.now();
		$( '#sfw-add-rs' ).on( 'click', function () {
			var html = $( '#sfw-rs-template' ).html().replace( /__i__/g, 'n' + ( counter++ ) );
			var $el = $( html );
			$( '#sfw-rulesets' ).append( $el );
			$el.attr( 'open', 'open' )[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'center' } );
		} );
		$( document ).on( 'click', '.sfw-remove-rs', function () {
			if ( window.confirm( D.confirm ) ) {
				$( this ).closest( '.sfw-rs' ).remove();
			}
		} );
		$( document ).on( 'input', '.sfw-rs input[name$="[name]"]', function () {
			$( this ).closest( '.sfw-rs' ).children( 'summary' ).text( this.value || 'Rule set' );
		} );

		// Test panel.
		var $out = $( '#sfw-t-out' );
		if ( ! $out.length || ! E ) {
			return;
		}

		function fmt( n ) {
			return Math.round( n * 10 ) / 10;
		}

		function run() {
			var rule = null;
			D.ruleSets.forEach( function ( r ) {
				if ( r.id === $( '#sfw-t-rs' ).val() ) {
					rule = r;
				}
			} );
			if ( ! rule ) {
				return;
			}
			var a = {
				h: parseFloat( $( '#sfw-t-h' ).val() ),
				w: parseFloat( $( '#sfw-t-w' ).val() ),
				a: parseFloat( $( '#sfw-t-a' ).val() ),
				s: $( '#sfw-t-s' ).val(),
				b: $( '#sfw-t-b' ).val(),
				f: $( '#sfw-t-f' ).val(),
				ft: parseFloat( $( '#sfw-t-ft' ).val() )
			};
			if ( rule.estimate !== 'foot' && ( ! a.h || ! a.w || ! a.a ) ) {
				$out.text( '' );
				return;
			}
			var r = E.recommend( rule, a );
			if ( ! r ) {
				$out.text( 'No base size bands defined.' );
				return;
			}
			if ( E.isLetterMode( rule ) ) {
				var want = E.letterFor( rule.letters, r.primary );
				$out.text( ( rule.estimate === 'foot' ? '' : 'BMI ' + fmt( r.bmi ) + ' \u2192 ' ) + ( rule.estimate === 'chest' ? 'garment chest' : ( rule.estimate === 'foot' ? 'foot + room (cm)' : rule.primary_label ) ) + ' ' + fmt( r.primary ) + ' \u2192 picks ' + want.long + ( want.long !== want.short ? ' (' + want.short + ')' : '' ) );
				return;
			}
			var p = rule.primary_sizes.length ? E.nearestInList( rule.primary_sizes, r.primary ) : fmt( r.primary );
			var txt = 'BMI ' + fmt( r.bmi ) + ' \u2192 ' + rule.primary_label + ' ' + fmt( r.primary ) + ' (nearest offered: ' + p + ')';
			if ( rule.secondary_key && r.secondary !== null ) {
				var s = rule.secondary_sizes.length ? E.nearestInList( rule.secondary_sizes, r.secondary ) : fmt( r.secondary );
				txt += ' \u00b7 ' + rule.secondary_label + ' ' + fmt( r.secondary ) + ' (nearest offered: ' + s + ')';
			}
			var lt = E.letterFor( rule.letters, E.nearestInList( rule.primary_sizes.length ? rule.primary_sizes : [ r.primary ], r.primary ) );
			if ( lt ) {
				txt += ' \u00b7 shows as ' + lt.long + ' (' + lt.short + ')';
			}
			$out.text( txt );
		}

		$( '#sfw-test' ).on( 'input change', 'input, select', run );
		run();
	} );

	/* Option pictures */
	$( function () {
		var D = window.SFW_ADMIN || {};
		$( document ).on( 'click', '.sfw-pic-pick', function ( e ) {
			e.preventDefault();
			var $box = $( this ).closest( '.sfw-pic' );
			var frame = wp.media( { title: D.choose, multiple: false, library: { type: 'image' } } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				var url = ( a.sizes && a.sizes.medium ) ? a.sizes.medium.url : a.url;
				$box.find( '.sfw-pic-id' ).val( a.id );
				$box.find( '.sfw-pic-prev' ).empty().append( $( '<img>' ).attr( { src: url, alt: '' } ) );
				$box.find( '.sfw-pic-pick' ).text( D.change );
				$box.find( '.sfw-pic-reset' ).show();
			} );
			frame.open();
		} );
		$( document ).on( 'click', '.sfw-pic-reset', function () {
			var $box = $( this ).closest( '.sfw-pic' );
			$box.find( '.sfw-pic-id' ).val( '' );
			$box.find( '.sfw-pic-prev' ).html( $box.find( '.sfw-pic-prev' ).attr( 'data-default' ) || '' );
			$box.find( '.sfw-pic-pick' ).text( D.choose );
			$( this ).hide();
		} );
	} );
} )( window.jQuery );
