( function ( $ ) {
	'use strict';
	var D = window.SFW_CHARTS || {};


	/* ---- grid editor: the textarea stays as the saved value, the grid edits it ---- */
	function parse( text ) {
		var rows = [];
		String( text ).split( /\r\n|\r|\n/ ).forEach( function ( line ) {
			if ( ! line.trim() ) { return; }
			var c = line.indexOf( '\t' ) > -1 ? line.split( '\t' ) : ( line.indexOf( '|' ) > -1 ? line.split( '|' ) : line.split( ',' ) );
			rows.push( c.map( function ( x ) { return x.trim(); } ) );
		} );
		return rows;
	}

	function initGrid( $ta ) {
		if ( $ta.data( 'sfwGrid' ) ) { return; }
		$ta.data( 'sfwGrid', 1 );
		var data = parse( $ta.val() );
		if ( ! data.length ) { data = [ [ 'Size', '' ], [ '', '' ] ]; }
		var $wrap = $( '<div class="sfw-grid-wrap"></div>' );
		var $scroll = $( '<div class="sfw-grid-scroll"></div>' );
		var $bar = $( '<p class="sfw-grid-bar"></p>' );
		var $addRow = $( '<button type="button" class="button">' + ( D.addRow || 'Add row' ) + '</button>' );
		var $addCol = $( '<button type="button" class="button">' + ( D.addCol || 'Add column' ) + '</button>' );
		var $text = $( '<button type="button" class="button-link">' + ( D.asText || 'Edit as text' ) + '</button>' );
		$bar.append( $addRow, ' ', $addCol, ' ', $text );
		$wrap.append( $scroll, $bar, $( '<p class="description">' + ( D.gridHelp || 'First row is the heading. You can paste a block of cells straight from Excel or Google Sheets.' ) + '</p>' ) );
		$ta.before( $wrap ).hide();

		function cols() { return Math.max.apply( null, data.map( function ( r ) { return r.length; } ) ); }
		function normalise() {
			var n = cols();
			data.forEach( function ( r ) { while ( r.length < n ) { r.push( '' ); } } );
		}
		function save() {
			$ta.val( data.map( function ( r ) { return r.join( ' | ' ); } ).join( '\n' ) );
		}
		function draw( focus ) {
			normalise();
			var $t = $( '<table class="sfw-grid"></table>' );
			var $head = $( '<tr><th class="sfw-g-x"></th></tr>' );
			for ( var c = 0; c < data[ 0 ].length; c++ ) {
				$head.append( '<th class="sfw-g-x"><button type="button" class="sfw-g-del" data-col="' + c + '" title="' + ( D.delCol || 'Delete column' ) + '">&times;</button></th>' );
			}
			$t.append( $head );
			data.forEach( function ( r, ri ) {
				var $tr = $( '<tr></tr>' );
				$tr.append( '<td class="sfw-g-x"><button type="button" class="sfw-g-del" data-row="' + ri + '" title="' + ( D.delRow || 'Delete row' ) + '">&times;</button></td>' );
				r.forEach( function ( v, ci ) {
					var $i = $( '<input type="text">' ).val( v ).attr( { 'data-r': ri, 'data-c': ci } );
					if ( ri === 0 ) { $i.addClass( 'sfw-g-h' ); }
					$tr.append( $( '<td></td>' ).append( $i ) );
				} );
				$t.append( $tr );
			} );
			$scroll.empty().append( $t );
			if ( focus ) { $t.find( 'input[data-r="' + focus[ 0 ] + '"][data-c="' + focus[ 1 ] + '"]' ).trigger( 'focus' ); }
			save();
		}

		$scroll.on( 'input', 'input', function () {
			data[ $( this ).data( 'r' ) ][ $( this ).data( 'c' ) ] = this.value.replace( /\|/g, '/' );
			save();
		} );
		$scroll.on( 'paste', 'input', function ( e ) {
			var t = ( e.originalEvent.clipboardData || window.clipboardData ).getData( 'text' );
			if ( ! /[\t\n]/.test( t.replace( /\s+$/, '' ) ) ) { return; }
			e.preventDefault();
			var r0 = +$( this ).data( 'r' ), c0 = +$( this ).data( 'c' );
			parse( t.replace( /\|/g, '/' ) ).forEach( function ( row, ri ) {
				while ( data.length <= r0 + ri ) { data.push( [] ); }
				row.forEach( function ( v, ci ) {
					var r = data[ r0 + ri ];
					while ( r.length <= c0 + ci ) { r.push( '' ); }
					r[ c0 + ci ] = v;
				} );
			} );
			draw();
		} );
		$scroll.on( 'keydown', 'input', function ( e ) {
			var r = +$( this ).data( 'r' ), c = +$( this ).data( 'c' );
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				if ( r + 1 >= data.length ) { data.push( data[ 0 ].map( function () { return ''; } ) ); }
				draw( [ r + 1, c ] );
			} else if ( e.key === 'ArrowDown' && r + 1 < data.length ) {
				$scroll.find( 'input[data-r="' + ( r + 1 ) + '"][data-c="' + c + '"]' ).trigger( 'focus' );
			} else if ( e.key === 'ArrowUp' && r > 0 ) {
				$scroll.find( 'input[data-r="' + ( r - 1 ) + '"][data-c="' + c + '"]' ).trigger( 'focus' );
			}
		} );
		$scroll.on( 'click', '.sfw-g-del', function () {
			var b = $( this );
			if ( b.attr( 'data-row' ) !== undefined && data.length > 1 ) {
				data.splice( +b.attr( 'data-row' ), 1 );
			} else if ( b.attr( 'data-col' ) !== undefined && data[ 0 ].length > 1 ) {
				var ci = +b.attr( 'data-col' );
				data.forEach( function ( r ) { r.splice( ci, 1 ); } );
			}
			draw();
		} );
		$addRow.on( 'click', function () {
			data.push( data[ 0 ].map( function () { return ''; } ) );
			draw( [ data.length - 1, 0 ] );
		} );
		$addCol.on( 'click', function () {
			data.forEach( function ( r, i ) { r.push( i === 0 ? '' : '' ); } );
			draw( [ 0, data[ 0 ].length - 1 ] );
		} );
		$text.on( 'click', function () {
			if ( $ta.is( ':visible' ) ) {
				data = parse( $ta.val() );
				if ( ! data.length ) { data = [ [ 'Size', '' ], [ '', '' ] ]; }
				$ta.hide(); $scroll.show(); $addRow.show(); $addCol.show(); $text.text( D.asText || 'Edit as text' );
				draw();
			} else {
				save(); $scroll.hide(); $addRow.hide(); $addCol.hide(); $ta.show(); $text.text( D.asGrid || 'Back to grid' );
			}
		} );
		draw();
	}

	function initAll( $ctx ) {
		$ctx.find( 'textarea[name$="[table]"]' ).each( function () { initGrid( $( this ) ); } );
	}
	$( function () {
		initAll( $( '#sfw-charts' ) );
		var counter = Date.now();

		$( '#sfw-add-chart' ).on( 'click', function () {
			var html = $( '#sfw-chart-template' ).html().replace( /__i__/g, 'n' + ( counter++ ) );
			var $el = $( html );
			$( '#sfw-no-charts' ).parent().remove();
			$( '#sfw-charts' ).append( $el );
			initAll( $el );
			$el.attr( 'open', 'open' )[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'center' } );
		} );

		$( document ).on( 'click', '.sfw-remove-chart', function () {
			if ( window.confirm( D.confirm ) ) {
				$( this ).closest( '.sfw-chart' ).remove();
			}
		} );

		$( document ).on( 'input', '.sfw-chart input[name$="[name]"]', function () {
			$( this ).closest( '.sfw-chart' ).children( 'summary' ).text( this.value || 'Size chart' );
		} );

		$( document ).on( 'click', '.sfw-pick-img', function ( e ) {
			e.preventDefault();
			var $box = $( this ).closest( 'td' );
			var frame = wp.media( { title: D.choose, multiple: false, library: { type: 'image' } } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				var url = ( a.sizes && a.sizes.medium ) ? a.sizes.medium.url : a.url;
				$box.find( '.sfw-img-id' ).val( a.id );
				$box.find( '.sfw-img-prev' ).html( $( '<img>' ).attr( { src: url, alt: '' } ) );
				$box.find( '.sfw-pick-img' ).text( D.change );
				$box.find( '.sfw-clear-img' ).show();
			} );
			frame.open();
		} );

		$( document ).on( 'click', '.sfw-clear-img', function () {
			var $box = $( this ).closest( 'td' );
			$box.find( '.sfw-img-id' ).val( '' );
			$box.find( '.sfw-img-prev' ).empty();
			$box.find( '.sfw-pick-img' ).text( D.choose );
			$( this ).hide();
		} );
	} );
} )( window.jQuery );
