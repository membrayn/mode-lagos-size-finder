/**
 * Size Finder storefront popup. Vanilla JS, no jQuery dependency.
 */
( function () {
	'use strict';

	var G = window.SFW_GLOBAL || {};
	var T = G.texts || {};
	var E = window.SFWEngine;
	var STORE = 'sfw_answers_v1';

	if ( ! E ) {
		return;
	}

	/* ---------------- helpers ---------------- */

	function el( tag, attrs, kids ) {
		var n = document.createElement( tag );
		attrs = attrs || {};
		Object.keys( attrs ).forEach( function ( k ) {
			if ( k === 'class' ) {
				n.className = attrs[ k ];
			} else if ( k === 'text' ) {
				n.textContent = attrs[ k ];
			} else if ( k === 'html' ) {
				n.innerHTML = attrs[ k ];
			} else if ( k.slice( 0, 2 ) === 'on' ) {
				n.addEventListener( k.slice( 2 ), attrs[ k ] );
			} else {
				n.setAttribute( k, attrs[ k ] );
			}
		} );
		( kids || [] ).forEach( function ( c ) {
			if ( c ) {
				n.appendChild( typeof c === 'string' ? document.createTextNode( c ) : c );
			}
		} );
		return n;
	}

	function load() {
		try {
			var a = JSON.parse( window.localStorage.getItem( STORE ) );
			return a && typeof a === 'object' ? a : null;
		} catch ( e ) {
			return null;
		}
	}
	var PSTORE = 'sfw_profiles_v1';

	function newId() {
		return 'p' + Math.random().toString( 36 ).slice( 2, 10 );
	}

	function loadStore() {
		var st = null;
		try {
			st = JSON.parse( window.localStorage.getItem( PSTORE ) );
		} catch ( e ) {}
		if ( ! st || ! Array.isArray( st.list ) ) {
			st = { active: 'me', list: [ { id: 'me', name: T.me || 'Me', ans: load() || {} } ] };
		}
		if ( ! st.list.some( function ( p ) { return p.id === 'me'; } ) ) {
			st.list.unshift( { id: 'me', name: T.me || 'Me', ans: {} } );
		}
		st.list.forEach( function ( p ) {
			p.ans = Object.assign( defaults(), p.ans || {} );
			p.saved = false;
		} );
		return st;
	}

	function saveStore( st ) {
		try {
			window.localStorage.setItem( PSTORE, JSON.stringify( {
				active: st.active,
				list: st.list.map( function ( p ) { return { id: p.id, name: p.name, ans: p.ans }; } )
			} ) );
		} catch ( e ) {}
	}

	function mergeServer( st, server ) {
		( server || [] ).forEach( function ( sp ) {
			var p = st.list.filter( function ( x ) { return x.id === sp.id; } )[ 0 ];
			if ( ! p ) {
				p = { id: sp.id };
				st.list.push( p );
			}
			p.name = sp.name || p.name;
			p.ans = Object.assign( defaults(), sp.ans || {} );
			p.saved = true;
			p.snap = JSON.stringify( p.ans );
		} );
		return st;
	}

	function isSaved( p ) {
		return !! p.saved && p.snap === JSON.stringify( p.ans );
	}

	function track( event, size, extra ) {
		if ( ! G.analytics || ! G.ajaxUrl ) {
			return;
		}
		var fd = new FormData();
		fd.append( 'action', 'sfw_track' );
		fd.append( 'event', event );
		if ( size ) {
			fd.append( 'size', size );
		}
		if ( extra ) {
			Object.keys( extra ).forEach( function ( k ) { fd.append( k, extra[ k ] ); } );
		}
		try {
			if ( navigator.sendBeacon ) {
				navigator.sendBeacon( G.ajaxUrl, fd );
			} else {
				window.fetch( G.ajaxUrl, { method: 'POST', body: fd, keepalive: true } );
			}
		} catch ( e ) {}
	}

	function fmtNum( n ) {
		return String( Math.round( n * 10 ) / 10 );
	}

	function defaults() {
		return {
			h: 173,
			w: 73,
			a: 30,
			s: null,
			b: null,
			f: null,
			hu: G.units === 'metric' ? 'cm' : 'ft',
			wu: G.units === 'metric' ? 'kg' : 'lbs',
			mode: 'quiz',
			kp: '',
			ks: '',
			ft: 0
		};
	}

	/* ---------------- applying the size to the product form ---------------- */

	function setSelect( key, value, label ) {
		var sel = document.querySelector( 'select[name="attribute_' + key + '"]' );
		if ( ! sel ) {
			return;
		}
		var has = Array.prototype.some.call( sel.options, function ( o ) {
			return o.value === value;
		} );
		if ( ! has ) {
			return;
		}
		sel.value = value;
		sel.dispatchEvent( new Event( 'change', { bubbles: true } ) );

		// Swatch plugins usually hide the select and render buttons; nudge them if they did not follow.
		var scope = sel.closest( '.value, td, .variations, li, div' ) || document;
		var nodes = scope.querySelectorAll( '[data-value], [data-attr_value], [data-attribute_value], button, li, span[role="button"]' );
		Array.prototype.some.call( nodes, function ( n ) {
			var dv = n.getAttribute( 'data-value' ) || n.getAttribute( 'data-attr_value' ) || n.getAttribute( 'data-attribute_value' );
			var match = dv !== null ? dv === value : n.children.length === 0 && n.textContent.trim() === label;
			if ( ! match ) {
				return false;
			}
			var on = /selected|active|checked|is-selected/.test( n.className ) || n.getAttribute( 'aria-checked' ) === 'true' || n.getAttribute( 'aria-pressed' ) === 'true';
			if ( ! on ) {
				n.click();
			}
			return true;
		} );
	}

	/* ---------------- the popup ---------------- */

	function Finder( cfg, opener ) {
		this.cfg = cfg;
		this.rule = cfg.rule;
		this.opener = opener;
		this.chart = cfg.chart || null;
		this.idx = 0;
		if ( ! cfg.rule ) {
			return; // size guide only
		}
		this.store = loadStore();
		if ( G.profilesEnabled && G.loggedIn ) {
			mergeServer( this.store, G.profiles );
		}
		this.setActive( this.store.active );
		this.steps = [ 'basics' ];
		if ( this.rule.estimate === 'foot' ) {
			// one step only
		} else if ( G.flow === 'classic' ) {
			if ( this.rule.ask_shoulders ) {
				this.steps.push( 'shoulders' );
			}
			this.steps.push( 'stomach', 'fit' );
		} else {
			this.steps.push( 'details' );
		}
		this.idx = 0;
		this.trackedResult = false;
	}

	Finder.prototype.complete = function () {
		var a = this.ans;
		if ( a.mode === 'known' ) {
			return a.kp !== '' && E.num( a.kp ) !== null;
		}
		return !! a.b && !! a.f && ( ! this.rule.ask_shoulders || !! a.s );
	};

	Finder.prototype.open = function () {
		var self = this;
		this.prevFocus = document.activeElement;
		this.overlay = el( 'div', { class: 'sfw-overlay' } );
		this.dialog = el( 'div', { class: 'sfw-dialog', role: 'dialog', 'aria-modal': 'true', tabindex: '-1' } );
		this.closeBtn = el( 'button', { type: 'button', class: 'sfw-close', 'aria-label': T.close || 'Close', onclick: function () { self.close(); } }, [] );
		this.closeBtn.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
		this.body = el( 'div', { class: 'sfw-body' } );
		this.dialog.appendChild( this.closeBtn );
		this.dialog.appendChild( this.body );
		this.overlay.appendChild( this.dialog );
		document.body.appendChild( this.overlay );
		document.documentElement.classList.add( 'sfw-lock' );

		this.overlay.addEventListener( 'mousedown', function ( e ) {
			if ( e.target === self.overlay ) {
				self.close();
			}
		} );
		this.keyHandler = function ( e ) {
			if ( e.key === 'Escape' ) {
				e.preventDefault();
				self.close();
			} else if ( e.key === 'Tab' ) {
				self.trap( e );
			}
		};
		document.addEventListener( 'keydown', this.keyHandler );

		if ( ! this.rule ) {
			this.showGuide( null, null );
			return;
		}

		track( 'open' );

		if ( this.complete() ) {
			this.showResult();
		} else {
			this.idx = 0;
			this.renderStep();
		}
	};

	Finder.prototype.close = function () {
		document.removeEventListener( 'keydown', this.keyHandler );
		if ( this.overlay && this.overlay.parentNode ) {
			this.overlay.parentNode.removeChild( this.overlay );
		}
		document.documentElement.classList.remove( 'sfw-lock' );
		( this.opener || this.prevFocus ) && ( this.opener || this.prevFocus ).focus && ( this.opener || this.prevFocus ).focus();
	};

	Finder.prototype.trap = function ( e ) {
		var f = this.dialog.querySelectorAll( 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])' );
		f = Array.prototype.filter.call( f, function ( n ) {
			return ! n.disabled && n.offsetParent !== null;
		} );
		if ( ! f.length ) {
			return;
		}
		var first = f[ 0 ];
		var last = f[ f.length - 1 ];
		if ( e.shiftKey && document.activeElement === first ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		} else if ( ! this.dialog.contains( document.activeElement ) ) {
			e.preventDefault();
			first.focus();
		}
	};

	Finder.prototype.setBody = function ( title, nodes, focusSel ) {
		var self = this;
		var id = 'sfw-title-' + this.idx;
		this.dialog.setAttribute( 'aria-labelledby', id );
		this.body.innerHTML = '';
		this.body.appendChild( el( 'h2', { class: 'sfw-title', id: id, text: title } ) );
		nodes.forEach( function ( n ) {
			if ( n ) {
				self.body.appendChild( n );
			}
		} );
		var target = focusSel && this.body.querySelector( focusSel );
		( target || this.dialog ).focus( { preventScroll: true } );
		this.dialog.scrollTop = 0;
	};

	Finder.prototype.dots = function () {
		var wrap = el( 'div', { class: 'sfw-dots', 'aria-hidden': 'true' } );
		for ( var i = 0; i < this.steps.length; i++ ) {
			wrap.appendChild( el( 'span', { class: 'sfw-dot' + ( i === this.idx ? ' is-on' : '' ) } ) );
		}
		return wrap;
	};

	Finder.prototype.renderStep = function () {
		var s = this.steps[ this.idx ];
		if ( s === 'basics' ) {
			this.renderBasics();
		} else if ( s === 'details' ) {
			this.renderDetails();
		} else {
			this.renderCards( s );
		}
	};

	/* ---- step 1: height, weight, age ---- */

	Finder.prototype.slider = function ( cfg ) {
		var self = this;
		var id = 'sfw-' + cfg.key;
		var input = el( 'input', { type: 'range', id: id, class: 'sfw-range', min: cfg.min, max: cfg.max, step: 1, value: cfg.value } );
		var out = el( 'output', { class: 'sfw-value', for: id } );
		function paint() {
			out.innerHTML = '';
			cfg.format( parseFloat( input.value ), out );
		}
		input.addEventListener( 'input', function () {
			cfg.onChange( parseFloat( input.value ) );
			paint();
		} );
		paint();

		var head = el( 'div', { class: 'sfw-row-head' }, [ el( 'label', { for: id, class: 'sfw-label', text: cfg.label } ) ] );
		if ( cfg.units ) {
			var tog = el( 'div', { class: 'sfw-toggle', role: 'group', 'aria-label': cfg.label } );
			cfg.units.forEach( function ( u ) {
				tog.appendChild(
					el( 'button', {
						type: 'button',
						class: 'sfw-toggle-btn' + ( u.value === cfg.unit ? ' is-on' : '' ),
						'aria-pressed': u.value === cfg.unit ? 'true' : 'false',
						text: u.label,
						onclick: function () {
							self.ans[ cfg.unitKey ] = u.value;
							self.renderBasics();
						}
					} )
				);
			} );
			head.appendChild( tog );
		}
		return el( 'div', { class: 'sfw-slider' }, [ head, out, input ] );
	};

	Finder.prototype.renderBasics = function () {
		var self = this;
		this.alt = null;
		if ( this.rule.estimate === 'foot' ) {
			this.renderFoot();
			return;
		}
		var a = this.ans;

		var hCfg = a.hu === 'cm'
			? { min: 120, max: 220, value: Math.round( a.h ), format: function ( v, o ) { o.appendChild( el( 'strong', { text: String( v ) } ) ); o.appendChild( document.createTextNode( ' cm' ) ); }, onChange: function ( v ) { a.h = v; } }
			: { min: 48, max: 87, value: Math.round( a.h / 2.54 ), format: function ( v, o ) { o.appendChild( el( 'strong', { text: String( Math.floor( v / 12 ) ) } ) ); o.appendChild( document.createTextNode( ' ft ' ) ); o.appendChild( el( 'strong', { text: String( v % 12 ) } ) ); o.appendChild( document.createTextNode( ' in' ) ); }, onChange: function ( v ) { a.h = v * 2.54; } };
		Object.assign( hCfg, { key: 'h', label: T.height, unit: a.hu, unitKey: 'hu', units: [ { value: 'ft', label: 'FT' }, { value: 'cm', label: 'CM' } ] } );

		var wCfg = a.wu === 'kg'
			? { min: 35, max: 200, value: Math.round( a.w ), format: function ( v, o ) { o.appendChild( el( 'strong', { text: String( v ) } ) ); o.appendChild( document.createTextNode( ' kg' ) ); }, onChange: function ( v ) { a.w = v; } }
			: { min: 80, max: 440, value: Math.round( a.w * 2.20462 ), format: function ( v, o ) { o.appendChild( el( 'strong', { text: String( v ) } ) ); o.appendChild( document.createTextNode( ' lbs' ) ); }, onChange: function ( v ) { a.w = v / 2.20462; } };
		Object.assign( wCfg, { key: 'w', label: T.weight, unit: a.wu, unitKey: 'wu', units: [ { value: 'lbs', label: 'Lbs' }, { value: 'kg', label: 'Kg' } ] } );

		var aCfg = { key: 'a', label: T.age, min: 16, max: 80, value: Math.round( a.a ), format: function ( v, o ) { o.appendChild( el( 'strong', { text: String( v ) } ) ); o.appendChild( document.createTextNode( ' years' ) ); }, onChange: function ( v ) { a.a = v; } };

		var next = el( 'button', { type: 'button', class: 'sfw-btn sfw-btn-outline', onclick: function () { self.go( 1 ); } }, [ T.next + ' ', el( 'span', { 'aria-hidden': 'true', text: '\u2192' } ) ] );
		var foot = el( 'div', { class: 'sfw-foot' }, [ this.dots(), el( 'div', { class: 'sfw-next-wrap' }, [ next, el( 'small', { class: 'sfw-hint', text: T.next_hint } ) ] ) ] );

		var knowBtn = el( 'button', { type: 'button', class: 'sfw-know', onclick: function () { self.renderKnown(); } }, [
			el( 'span', { class: 'sfw-know-text' }, [ el( 'strong', { text: T.know_title } ), el( 'small', { text: T.know_sub } ) ] ),
			el( 'span', { 'aria-hidden': 'true', text: '\u2192' } )
		] );

		var nodes = [
			this.slider( hCfg ),
			this.slider( wCfg ),
			this.slider( aCfg ),
			foot,
			( this.rule.estimate === 'chest' ) ? null : el( 'div', { class: 'sfw-or' }, [ el( 'span', { text: T.or } ) ] ),
			( this.rule.estimate === 'chest' ) ? null : knowBtn,
			( a.b || a.f || a.s || a.mode === 'known' ) ? el( 'button', {
				type: 'button',
				class: 'sfw-link sfw-reset',
				text: T.start_over || 'Start over',
				onclick: function () {
					Object.assign( self.ans, defaults() );
					saveStore( self.store );
					self.trackedResult = false;
					self.idx = 0;
					self.renderBasics();
				}
			} ) : null,
			el( 'p', { class: 'sfw-consent' }, [ T.consent + ' ', G.privacyUrl ? el( 'a', { href: G.privacyUrl, target: '_blank', rel: 'noopener', text: 'Privacy policy' } ) : null ] )
		];
		this.setBody( T.title, nodes, '.sfw-range' );
	};

	Finder.prototype.renderFoot = function () {
		var self = this;
		var a = this.ans;
		if ( ! a.ft ) {
			a.ft = 26;
		}
		var id = 'sfw-foot';
		var out = el( 'output', { class: 'sfw-value', for: id } );
		var input = el( 'input', { type: 'range', id: id, class: 'sfw-range', min: 200, max: 330, step: 5, value: Math.round( a.ft * 10 ) } );
		function paint() {
			out.innerHTML = '';
			out.appendChild( el( 'strong', { text: ( parseFloat( input.value ) / 10 ).toFixed( 1 ) } ) );
			out.appendChild( document.createTextNode( ' cm' ) );
		}
		input.addEventListener( 'input', function () {
			a.ft = parseFloat( input.value ) / 10;
			paint();
		} );
		paint();
		var btn = el( 'button', { type: 'button', class: 'sfw-btn sfw-btn-outline', text: T.see_size, onclick: function () { self.go( 1 ); } } );
		this.setBody( T.foot_title, [
			el( 'div', { class: 'sfw-slider' }, [ el( 'div', { class: 'sfw-row-head' }, [ el( 'label', { for: id, class: 'sfw-label', text: T.foot_label } ) ] ), out, input ] ),
			el( 'p', { class: 'sfw-note-plain', text: T.foot_help } ),
			el( 'div', { class: 'sfw-foot' }, [ this.dots(), btn ] ),
			el( 'p', { class: 'sfw-consent', text: T.consent } )
		], '.sfw-range' );
	};

	Finder.prototype.renderKnown = function () {
		var self = this;
		var r = this.rule;
		var a = this.ans;
		var nodes = [ el( 'p', { class: 'sfw-lead', text: T.know_intro } ) ];

		function field( id, label, val ) {
			return el( 'div', { class: 'sfw-field' }, [
				el( 'label', { for: id, text: label } ),
				el( 'input', { type: 'number', inputmode: 'decimal', id: id, value: val, step: 'any', min: 0 } )
			] );
		}
		nodes.push( field( 'sfw-kp', r.primary_label, a.kp ) );
		if ( r.secondary_key ) {
			nodes.push( field( 'sfw-ks', r.secondary_label, a.ks ) );
		}
		var err = el( 'p', { class: 'sfw-error', role: 'alert' } );
		nodes.push( err );
		nodes.push(
			el( 'div', { class: 'sfw-foot' }, [
				el( 'button', { type: 'button', class: 'sfw-link', onclick: function () { self.renderBasics(); }, text: '\u2190 ' + T.previous } ),
				el( 'button', {
					type: 'button',
					class: 'sfw-btn sfw-btn-outline',
					text: T.know_submit,
					onclick: function () {
						var p = E.num( document.getElementById( 'sfw-kp' ).value );
						var sInput = document.getElementById( 'sfw-ks' );
						var s = sInput ? E.num( sInput.value ) : null;
						if ( p === null || p <= 0 || ( r.secondary_key && ( s === null || s <= 0 ) ) ) {
							err.textContent = '\u26a0 ' + r.primary_label + ( r.secondary_key ? ' / ' + r.secondary_label : '' ) + '?';
							return;
						}
						a.mode = 'known';
						a.kp = String( p );
						a.ks = s === null ? '' : String( s );
						self.showResult();
					}
				} )
			] )
		);
		this.setBody( T.know_title, nodes, '#sfw-kp' );
	};

	/* ---- steps 2-4: illustrated choices ---- */

	Finder.prototype.renderDetails = function () {
		var self = this;
		var groups = [];
		if ( this.rule.ask_shoulders ) {
			groups.push( { step: 'shoulders', key: 's', title: T.shoulders_title, opts: [ 'narrow', 'average', 'broad' ], def: 'average' } );
		}
		groups.push( { step: 'stomach', key: 'b', title: T.stomach_title, opts: [ 'flat', 'average', 'fuller' ], def: 'average' } );
		groups.push( { step: 'fit', key: 'f', title: T.fit_title, opts: [ 'slim', 'regular', 'relaxed' ], def: 'regular' } );

		var nodes = [];
		groups.forEach( function ( g ) {
			if ( ! self.ans[ g.key ] ) {
				self.ans[ g.key ] = g.def;
			}
			var gid = 'sfw-g-' + g.key;
			var grid = el( 'div', { class: 'sfw-cards sfw-cards-3', role: 'radiogroup', 'aria-labelledby': gid } );
			g.opts.forEach( function ( o ) {
				var on = self.ans[ g.key ] === o;
				var btn = el( 'button', { type: 'button', class: 'sfw-card sfw-card-sm' + ( on ? ' is-on' : '' ), role: 'radio', 'aria-checked': on ? 'true' : 'false' }, [
					el( 'span', { class: 'sfw-card-art', html: ( G.svgs && G.svgs[ g.step + '_' + o ] ) || '' } ),
					el( 'span', { class: 'sfw-card-label', text: T[ g.step + '_' + o ] || o } )
				] );
				btn.addEventListener( 'click', function () {
					self.ans[ g.key ] = o;
					Array.prototype.forEach.call( grid.children, function ( c ) {
						var is = c === btn;
						c.classList.toggle( 'is-on', is );
						c.setAttribute( 'aria-checked', is ? 'true' : 'false' );
					} );
				} );
				grid.appendChild( btn );
			} );
			nodes.push( el( 'h3', { class: 'sfw-group-title', id: gid, text: g.title } ) );
			nodes.push( grid );
		} );

		self.ans.mode = 'quiz';
		nodes.push( el( 'div', { class: 'sfw-foot' }, [
			el( 'button', { type: 'button', class: 'sfw-link', onclick: function () { self.go( -1 ); } }, [ el( 'span', { 'aria-hidden': 'true', text: '\u2039 ' } ), T.previous ] ),
			el( 'button', { type: 'button', class: 'sfw-btn sfw-btn-outline sfw-see', onclick: function () { self.go( 1 ); }, text: T.see_size } )
		] ) );
		nodes.push( this.dots() );
		this.setBody( T.details_title || T.title, nodes, '.sfw-see' );
	};

	Finder.prototype.renderCards = function ( step ) {
		var self = this;
		var map = {
			shoulders: { title: T.shoulders_title, opts: [ 'narrow', 'average', 'broad' ], key: 's' },
			stomach: { title: T.stomach_title, opts: [ 'flat', 'average', 'fuller' ], key: 'b' },
			fit: { title: T.fit_title, opts: [ 'slim', 'regular', 'relaxed' ], key: 'f' }
		}[ step ];

		var grid = el( 'div', { class: 'sfw-cards', role: 'group', 'aria-labelledby': 'sfw-title-' + this.idx } );
		map.opts.forEach( function ( o ) {
			var picked = self.ans[ map.key ] === o;
			grid.appendChild(
				el( 'button', {
					type: 'button',
					class: 'sfw-card' + ( picked ? ' is-on' : '' ),
					'aria-pressed': picked ? 'true' : 'false',
					onclick: function () {
						self.ans[ map.key ] = o;
						self.go( 1 );
					}
				}, [
					el( 'span', { class: 'sfw-card-art', html: ( G.svgs && G.svgs[ step + '_' + o ] ) || '' } ),
					el( 'span', { class: 'sfw-card-label' }, [ T[ step + '_' + o ] || o, el( 'span', { 'aria-hidden': 'true', text: '\u203a' } ) ] )
				] )
			);
		} );

		var prev = el( 'button', { type: 'button', class: 'sfw-link', onclick: function () { self.go( -1 ); } }, [ el( 'span', { 'aria-hidden': 'true', text: '\u2039 ' } ), T.previous ] );
		this.setBody( map.title, [ grid, prev, this.dots() ], '.sfw-card' );
	};

	Finder.prototype.go = function ( d ) {
		this.ans.mode = 'quiz';
		var n = this.idx + d;
		if ( n < 0 ) {
			n = 0;
		}
		if ( n >= this.steps.length ) {
			this.showResult();
			return;
		}
		this.idx = n;
		this.renderStep();
	};

	/* ---- result ---- */

	Finder.prototype.compute = function () {
		var r = this.rule;
		var a = this.ans;
		var target;
		if ( a.mode === 'known' ) {
			target = { primary: E.num( a.kp ), secondary: r.secondary_key ? E.num( a.ks ) : null };
		} else {
			target = E.recommend( r, { h: a.h, w: a.w, a: a.a, s: a.s, b: a.b, f: a.f, ft: a.ft } );
		}
		if ( ! target ) {
			return null;
		}
		var snap = E.snap( this.cfg.variations, target, r, this.cfg.labels );
		var fallback = null;
		if ( ! snap.ideal && ! this.cfg.variations.length ) {
			fallback = { attrs: {}, in_stock: true };
			if ( E.isLetterMode( r ) ) {
				var want = snap.wanted || E.letterFor( r.letters, target.primary );
				fallback.attrs[ r.primary_key ] = String( want.short || want[ 1 ] );
				return { target: target, snap: snap, fallback: fallback };
			}
			fallback.attrs[ r.primary_key ] = String( r.primary_sizes.length ? E.nearestInList( r.primary_sizes, target.primary ) : Math.round( target.primary ) );
			if ( r.secondary_key && target.secondary !== null ) {
				fallback.attrs[ r.secondary_key ] = String( r.secondary_sizes.length ? E.nearestInList( r.secondary_sizes, target.secondary ) : Math.round( target.secondary ) );
			}
		}
		return { target: target, snap: snap, fallback: fallback };
	};

	Finder.prototype.letterOfChosen = function ( v ) {
		var r = this.rule;
		var raw = v.attrs[ r.primary_key ];
		if ( E.isLetterMode( r ) ) {
			var L = ( this.cfg.labels || {} )[ r.primary_key ] || {};
			return E.letterOf( r, raw, L[ raw ] );
		}
		return E.letterFor( r.letters, raw );
	};

	Finder.prototype.describe = function ( v ) {
		var r = this.rule;
		var L = this.cfg.labels || {};
		function lab( key, name ) {
			var raw = v.attrs[ key ];
			return name + ' ' + ( ( L[ key ] && L[ key ][ raw ] ) || raw );
		}
		if ( E.isLetterMode( r ) ) {
			return lab( r.primary_key, r.primary_label || 'Size' );
		}
		var s = lab( r.primary_key, r.primary_label );
		if ( r.secondary_key && v.attrs[ r.secondary_key ] !== undefined ) {
			s += ' \u00b7 ' + lab( r.secondary_key, r.secondary_label );
		}
		return s;
	};

	Finder.prototype.setActive = function ( id ) {
		var p = this.store.list.filter( function ( x ) { return x.id === id; } )[ 0 ] || this.store.list[ 0 ];
		this.store.active = p.id;
		this.profile = p;
		p.ans = Object.assign( defaults(), p.ans || {} );
		this.ans = p.ans;
		this.trackedResult = false;
	};

	Finder.prototype.switchTo = function ( id ) {
		this.setActive( id );
		saveStore( this.store );
		if ( this.complete() ) {
			this.showResult();
		} else {
			this.idx = 0;
			this.renderBasics();
		}
	};

	Finder.prototype.post = function ( data ) {
		var fd = new FormData();
		Object.keys( data ).forEach( function ( k ) {
			fd.append( k, data[ k ] );
		} );
		fd.append( 'nonce', G.nonce || '' );
		return window.fetch( G.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) {
			return r.json();
		} );
	};

	Finder.prototype.applyServer = function ( list ) {
		var ids = {};
		( list || [] ).forEach( function ( sp ) {
			ids[ sp.id ] = true;
		} );
		this.store.list.forEach( function ( p ) {
			if ( ids[ p.id ] ) {
				p.saved = true;
				p.snap = JSON.stringify( p.ans );
			} else {
				p.saved = false;
			}
		} );
	};

	var ICONS = {
		save: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M7 4h10v16l-5-3.5L7 20z"/></svg>',
		check: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>',
		gift: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M4 10h16v10H4zM3 7h18v3H3zM12 7v13M12 7c-2.5 0-4-1-4-2.5S9.5 2.5 12 7zM12 7c2.5 0 4-1 4-2.5S14.5 2.5 12 7z"/></svg>'
	};

	Finder.prototype.actionCard = function ( cls, icon, title, sub, onclick ) {
		var kids = [
			el( 'span', { class: 'sfw-act-icon', html: icon } ),
			el( 'span', { class: 'sfw-act-text' }, [ el( 'strong', { text: title } ), sub ? el( 'small', { text: sub } ) : null ] )
		];
		if ( onclick ) {
			kids.push( el( 'span', { class: 'sfw-act-arrow', 'aria-hidden': 'true', text: '\u203a' } ) );
			return el( 'button', { type: 'button', class: 'sfw-act ' + cls, onclick: onclick }, kids );
		}
		return el( 'div', { class: 'sfw-act ' + cls }, kids );
	};

	Finder.prototype.showResult = function () {
		var self = this;
		var c = this.compute();
		this.idx = 0;
		var nodes = [];
		var chosen = null;
		var prof = this.profile;
		var profiles = !! G.profilesEnabled;

		if ( ! c ) {
			this.ans.mode = 'quiz';
			this.renderBasics();
			return;
		}

		chosen = c.snap.best || c.fallback;
		var betw = G.between && chosen && c.snap.best ? E.between( this.cfg.variations, c.target, this.rule, this.cfg.labels, chosen ) : null;
		if ( betw && this.alt && this.alt.id === betw.alt.id ) {
			chosen = betw.alt;
		} else {
			this.alt = null;
		}
		saveStore( this.store );

		if ( profiles && this.store.list.length > 1 ) {
			var sel = el( 'select', { id: 'sfw-who', class: 'sfw-select' } );
			this.store.list.forEach( function ( p ) {
				var o = el( 'option', { value: p.id, text: p.id === 'me' ? T.me : p.name } );
				if ( p.id === prof.id ) {
					o.selected = true;
				}
				sel.appendChild( o );
			} );
			sel.addEventListener( 'change', function () {
				self.switchTo( sel.value );
			} );
			nodes.push( el( 'div', { class: 'sfw-who' }, [ el( 'label', { for: 'sfw-who', text: T.for_label } ), sel ] ) );
		}

		nodes.push( el( 'p', { class: 'sfw-lead', text: T.result_intro } ) );

		if ( chosen ) {
			var sizeText = this.describe( chosen );
			var letter = this.letterOfChosen( chosen );
			var resKids = [ el( 'span', { class: 'sfw-result-name', text: this.cfg.product } ) ];
			if ( letter ) {
				resKids.push( el( 'strong', { class: 'sfw-result-size', text: letter.long + ( letter.long !== letter.short ? ' (' + letter.short + ')' : '' ) } ) );
				resKids.push( el( 'span', { class: 'sfw-result-detail', text: sizeText } ) );
			} else {
				resKids.push( el( 'strong', { class: 'sfw-result-size', text: sizeText } ) );
			}
			nodes.push( el( 'div', { class: 'sfw-result' }, resKids ) );
			if ( this.chart && this.chart.rows && this.chart.rows.length > 1 ) {
				nodes.push( el( 'button', {
					type: 'button',
					class: 'sfw-link sfw-chart-link',
					text: T.view_chart || 'View size chart',
					onclick: function () {
						self.showGuide( self.highlightFor( chosen ), function () { self.showResult(); } );
					}
				} ) );
			}
			if ( betw ) {
				var nm = function ( v ) {
					var l = self.letterOfChosen( v );
					return l ? l.short : self.describe( v );
				};
				var main = c.snap.best;
				var chosenIsAlt = chosen === betw.alt;
				var tipKids = [];
				if ( ! chosenIsAlt ) {
					tipKids.push( el( 'span', { text: ( T[ 'between_' + betw.dir ] || '' ).replace( /%1\$s/g, nm( main ) ).replace( /%2\$s/g, nm( betw.alt ) ) } ) );
					tipKids.push( el( 'button', { type: 'button', class: 'sfw-link', text: ( T[ 'between_pick_' + betw.dir ] || '' ).replace( '%s', nm( betw.alt ) ), onclick: function () { self.alt = betw.alt; self.showResult(); } } ) );
				} else {
					tipKids.push( el( 'button', { type: 'button', class: 'sfw-link', text: ( T.between_back || '' ).replace( '%s', nm( main ) ), onclick: function () { self.alt = null; self.showResult(); } } ) );
				}
				nodes.push( el( 'p', { class: 'sfw-note-plain sfw-between' }, tipKids ) );
			}
			if ( c.snap.outOfStock ) {
				nodes.push( el( 'p', { class: 'sfw-note', text: ( T.sold_out || '' ).replace( '%1$s', this.describe( c.snap.ideal ) ) } ) );
			}
			if ( ! this.trackedResult ) {
				this.trackedResult = true;
				track( 'complete', ( E.isLetterMode( this.rule ) ? String( ( this.letterOfChosen( chosen ) || { short: '' } ).short ) : fmtNum( parseFloat( chosen.attrs[ this.rule.primary_key ] ) || 0 ) ) + ( this.rule.secondary_key ? ' x ' + fmtNum( parseFloat( chosen.attrs[ this.rule.secondary_key ] ) || 0 ) : '' ), { pid: this.cfg.pid || '', oos: c.snap.outOfStock ? 1 : '' } );
			}
		} else {
			nodes.push( el( 'p', { class: 'sfw-note', text: T.none_available } ) );
		}

		if ( profiles ) {
			var saveTitle = prof.id === 'me' ? T.save_title : ( T.save_for || '' ).replace( '%s', prof.name );
			if ( isSaved( prof ) ) {
				nodes.push( this.actionCard( 'sfw-act-saved', ICONS.check, T.saved, '', null ) );
			} else {
				nodes.push( this.actionCard( 'sfw-act-save', ICONS.save, saveTitle, T.save_sub, function () {
					if ( G.loggedIn ) {
						self.renderSave();
					} else {
						self.renderLogin();
					}
				} ) );
			}
			nodes.push( this.actionCard( 'sfw-act-buy', ICONS.gift, T.buy_title, T.buy_sub, function () {
				self.renderName();
			} ) );
		}

		var actions = el( 'div', { class: 'sfw-foot' }, [
			el( 'button', { type: 'button', class: 'sfw-link', onclick: function () { self.ans.mode = 'quiz'; self.idx = 0; self.renderBasics(); }, text: T.edit } ),
			chosen
				? el( 'button', {
					type: 'button',
					class: 'sfw-btn sfw-btn-outline',
					text: T.continue,
					onclick: function () {
						self.apply( chosen );
						track( 'apply' );
						self.close();
					}
				} )
				: el( 'button', { type: 'button', class: 'sfw-btn sfw-btn-outline', text: T.close, onclick: function () { self.close(); } } )
		] );
		nodes.push( actions );

		var tail = el( 'div', { class: 'sfw-tail' } );
		tail.appendChild(
			el( 'button', {
				type: 'button',
				class: 'sfw-link sfw-reset',
				text: T.reset,
				onclick: function () {
					Object.assign( self.ans, defaults() );
					saveStore( self.store );
					self.trackedResult = false;
					self.idx = 0;
					self.renderBasics();
				}
			} )
		);
		if ( profiles && prof.saved ) {
			tail.appendChild( el( 'button', { type: 'button', class: 'sfw-link sfw-reset', text: T.remove_saved, onclick: function () { self.doDelete( false ); } } ) );
		}
		if ( profiles && prof.id !== 'me' ) {
			tail.appendChild( el( 'button', { type: 'button', class: 'sfw-link sfw-reset', text: ( T.remove_profile || '' ).replace( '%s', prof.name ), onclick: function () { self.doDelete( true ); } } ) );
		}
		if ( G.share && this.ans.mode !== 'known' ) {
			tail.appendChild( el( 'button', { type: 'button', class: 'sfw-link sfw-reset', text: T.share_btn, onclick: function () { self.renderShare(); } } ) );
		}
		nodes.push( tail );
		this.setBody( T.result_title, nodes, '.sfw-btn' );
	};

	/* ---- send my size ---- */

	Finder.prototype.shareUrl = function () {
		var a = this.ans;
		var u = new URL( window.location.origin + window.location.pathname );
		u.searchParams.set( 'sfw_gift', '1' );
		u.searchParams.set( 'sfw_h', String( Math.round( a.h ) ) );
		u.searchParams.set( 'sfw_w', String( Math.round( a.w ) ) );
		u.searchParams.set( 'sfw_a', String( Math.round( a.a ) ) );
		if ( a.ft ) { u.searchParams.set( 'sfw_foot', String( a.ft ) ); }
		if ( a.s ) { u.searchParams.set( 'sfw_shoulders', a.s ); }
		if ( a.b ) { u.searchParams.set( 'sfw_stomach', a.b ); }
		if ( a.f ) { u.searchParams.set( 'sfw_fit', a.f ); }
		u.searchParams.set( 'sfw_open', '1' );
		return u.toString();
	};

	Finder.prototype.renderShare = function () {
		var self = this;
		var url = this.shareUrl();
		var field = el( 'input', { type: 'text', readonly: 'readonly', class: 'sfw-share-url', value: url, 'aria-label': T.share_title } );
		var msg = el( 'p', { class: 'sfw-note-plain', role: 'status' } );
		function copy() {
			function ok() { msg.textContent = T.share_copied; }
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( url ).then( ok, function () { field.select(); document.execCommand( 'copy' ); ok(); } );
			} else {
				field.select();
				try { document.execCommand( 'copy' ); ok(); } catch ( e ) {}
			}
		}
		var buttons = [ el( 'button', { type: 'button', class: 'sfw-btn sfw-btn-outline', text: T.share_copy, onclick: copy } ) ];
		if ( navigator.share ) {
			buttons.unshift( el( 'button', { type: 'button', class: 'sfw-btn sfw-btn-outline', text: T.share_native, onclick: function () { navigator.share( { title: self.cfg.product || '', url: url } ).catch( function () {} ); } } ) );
		}
		this.setBody( T.share_title, [
			el( 'p', { class: 'sfw-note-plain', text: T.share_note } ),
			field,
			el( 'div', { class: 'sfw-share-actions' }, buttons ),
			msg,
			el( 'button', { type: 'button', class: 'sfw-link sfw-reset', text: T.share_back, onclick: function () { self.showResult(); } } )
		], '.sfw-share-url' );
	};

	/* ---- profiles: name, save, login, delete ---- */

	Finder.prototype.renderName = function () {
		var self = this;
		var input = el( 'input', { type: 'text', id: 'sfw-name', maxlength: '40', placeholder: T.name_placeholder, autocomplete: 'off' } );
		var err = el( 'p', { class: 'sfw-error', role: 'alert' } );
		function start() {
			var name = input.value.trim();
			if ( ! name ) {
				err.textContent = '\u26a0 ' + T.name_label + '?';
				input.focus();
				return;
			}
			var p = { id: newId(), name: name.slice( 0, 40 ), ans: defaults(), saved: false };
			self.store.list.push( p );
			self.setActive( p.id );
			saveStore( self.store );
			self.idx = 0;
			self.renderBasics();
		}
		input.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				start();
			}
		} );
		var nodes = [
			el( 'p', { class: 'sfw-lead', text: T.buy_sub } ),
			el( 'div', { class: 'sfw-field' }, [ el( 'label', { for: 'sfw-name', text: T.name_label } ), input ] ),
			err,
			el( 'div', { class: 'sfw-foot' }, [
				el( 'button', { type: 'button', class: 'sfw-link', onclick: function () { self.showResult(); }, text: '\u2190 ' + T.previous } ),
				el( 'button', { type: 'button', class: 'sfw-btn sfw-btn-outline', onclick: start, text: T.name_submit } )
			] )
		];
		this.setBody( T.name_title, nodes, '#sfw-name' );
	};

	Finder.prototype.renderLogin = function () {
		var self = this;
		var url = G.loginUrl || '#';
		var nodes = [
			el( 'p', { class: 'sfw-lead', text: T.login_to_save } ),
			el( 'div', { class: 'sfw-foot' }, [
				el( 'button', { type: 'button', class: 'sfw-link', onclick: function () { self.showResult(); }, text: '\u2190 ' + T.previous } ),
				el( 'a', { class: 'sfw-btn sfw-btn-outline sfw-btn-link', href: url, text: T.login } )
			] )
		];
		this.setBody( T.save_title, nodes, '.sfw-btn' );
	};

	Finder.prototype.renderSave = function () {
		var self = this;
		var prof = this.profile;
		var box = el( 'input', { type: 'checkbox', id: 'sfw-consent' } );
		var err = el( 'p', { class: 'sfw-error', role: 'alert' } );
		var go = el( 'button', { type: 'button', class: 'sfw-btn sfw-btn-outline', text: T.save_confirm, disabled: 'disabled' } );
		box.addEventListener( 'change', function () {
			if ( box.checked ) {
				go.removeAttribute( 'disabled' );
			} else {
				go.setAttribute( 'disabled', 'disabled' );
			}
		} );
		go.addEventListener( 'click', function () {
			if ( ! box.checked ) {
				return;
			}
			go.setAttribute( 'disabled', 'disabled' );
			go.textContent = T.saving;
			self.post( { action: 'sfw_profile_save', id: prof.id, name: prof.id === 'me' ? T.me : prof.name, ans: JSON.stringify( prof.ans ), consent: '1' } )
				.then( function ( res ) {
					if ( res && res.success ) {
						self.applyServer( res.data.profiles );
						self.showResult();
						return;
					}
					var code = res && res.data && res.data.code;
					if ( code === 'nonce' || code === 'login' ) {
						self.renderLogin();
						return;
					}
					throw new Error( 'save' );
				} )
				.catch( function () {
					err.textContent = T.save_error;
					go.removeAttribute( 'disabled' );
					go.textContent = T.save_confirm;
				} );
		} );
		var nodes = [
			el( 'p', { class: 'sfw-lead', text: prof.id === 'me' ? T.save_sub : ( T.save_for || '' ).replace( '%s', prof.name ) } ),
			el( 'label', { class: 'sfw-check', for: 'sfw-consent' }, [ box, el( 'span', { text: T.save_consent } ) ] ),
			err,
			el( 'div', { class: 'sfw-foot' }, [
				el( 'button', { type: 'button', class: 'sfw-link', onclick: function () { self.showResult(); }, text: '\u2190 ' + T.previous } ),
				go
			] )
		];
		this.setBody( T.save_title, nodes, '#sfw-consent' );
	};

	// removeProfile: true removes the whole profile (not "me"); false only removes the saved copy.
	Finder.prototype.doDelete = function ( removeProfile ) {
		var self = this;
		var prof = this.profile;
		function finish() {
			if ( removeProfile ) {
				self.store.list = self.store.list.filter( function ( p ) { return p.id !== prof.id; } );
				self.setActive( 'me' );
				saveStore( self.store );
				self.switchTo( 'me' );
			} else {
				prof.saved = false;
				self.showResult();
			}
		}
		if ( G.loggedIn && prof.saved ) {
			this.post( { action: 'sfw_profile_delete', id: prof.id } ).then( function ( res ) {
				if ( res && res.success ) {
					self.applyServer( res.data.profiles );
					finish();
				}
			} ).catch( function () {} );
		} else {
			finish();
		}
	};

	Finder.prototype.apply = function ( v ) {
		var r = this.rule;
		var L = this.cfg.labels || {};
		// Remember what we suggested so the order can be compared with what was bought (Fit Report).
		try {
			var form = document.querySelector( 'form.variations_form, form.cart' );
			if ( form && v.attrs[ r.primary_key ] !== undefined ) {
				var f = form.querySelector( 'input[name="sfw_rec"]' );
				if ( ! f ) {
					f = document.createElement( 'input' );
					f.type = 'hidden';
					f.name = 'sfw_rec';
					form.appendChild( f );
				}
				f.value = r.id + '|' + v.attrs[ r.primary_key ];
			}
		} catch ( err ) {}
		( E.isLetterMode( r ) ? [ r.primary_key ] : [ r.primary_key, r.secondary_key ] ).forEach( function ( key ) {
			if ( ! key || v.attrs[ key ] === undefined ) {
				return;
			}
			var raw = v.attrs[ key ];
			setSelect( key, raw, ( L[ key ] && L[ key ][ raw ] ) || raw );
		} );
	};


	/* ---------------- size guide ---------------- */

	function norm( v ) {
		return String( v === undefined || v === null ? '' : v ).trim().toLowerCase();
	}

	Finder.prototype.highlightFor = function ( chosen ) {
		var r = this.rule;
		var raw = chosen.attrs[ r.primary_key ];
		var L = ( this.cfg.labels || {} )[ r.primary_key ] || {};
		var out = [ raw, L[ raw ] ];
		var letter = this.letterOfChosen( chosen );
		if ( letter ) {
			out.push( letter.short, letter.long );
		}
		return out.filter( function ( x ) { return x !== undefined && x !== ''; } );
	};

	function cellMatches( cell, wanted ) {
		var c = norm( cell );
		var cn = parseFloat( c );
		return wanted.some( function ( w ) {
			var wn = norm( w );
			if ( wn === c ) {
				return true;
			}
			var n = parseFloat( wn );
			return ! isNaN( n ) && ! isNaN( cn ) && n === cn && /^[\d.\s]+$/.test( c ) && /^[\d.\s]+$/.test( wn );
		} );
	}

	Finder.prototype.chartPanel = function ( c, wanted ) {
		var wrap = el( 'div', { class: 'sfw-panel', role: 'tabpanel' } );
		var table = el( 'table', { class: 'sfw-table' } );
		var head = el( 'tr' );
		c.rows[ 0 ].forEach( function ( h ) {
			head.appendChild( el( 'th', { scope: 'col', text: h } ) );
		} );
		table.appendChild( el( 'thead', {}, [ head ] ) );
		var tb = el( 'tbody' );
		var found = false;
		c.rows.slice( 1 ).forEach( function ( row ) {
			var hit = !! wanted && c.match >= 0 && cellMatches( row[ c.match ], wanted ) && ! found;
			if ( hit ) {
				found = true;
			}
			var tr = el( 'tr', { class: hit ? 'sfw-you' : '' } );
			row.forEach( function ( cell, i ) {
				tr.appendChild( el( 'td', { text: cell } ) );
			} );
			tb.appendChild( tr );
		} );
		table.appendChild( tb );
		wrap.appendChild( el( 'div', { class: 'sfw-table-wrap' }, [ table ] ) );
		if ( found ) {
			wrap.appendChild( el( 'p', { class: 'sfw-you-key' }, [ el( 'span', { class: 'sfw-you-swatch', 'aria-hidden': 'true' } ), document.createTextNode( T.your_size || 'Your size' ) ] ) );
		}
		if ( c.fit ) {
			var seg = el( 'div', { class: 'sfw-fit-seg', 'aria-hidden': 'true' } );
			for ( var i = 1; i <= 5; i++ ) {
				seg.appendChild( el( 'span', { class: i === c.fit.pos ? 'is-on' : '' } ) );
			}
			var ends = c.fit.ends || [];
			wrap.appendChild( el( 'div', { class: 'sfw-fit' }, [
				c.fit.label ? el( 'strong', { text: c.fit.label } ) : null,
				seg,
				el( 'div', { class: 'sfw-fit-ends' }, [ el( 'span', { text: ends[ 0 ] || '' } ), el( 'span', { text: ends[ 1 ] || '' } ), el( 'span', { text: ends[ 2 ] || '' } ) ] )
			] ) );
		}
		if ( c.note ) {
			wrap.appendChild( el( 'p', { class: 'sfw-note-plain', text: c.note } ) );
		}
		return wrap;
	};

	Finder.prototype.measurePanel = function ( c ) {
		var wrap = el( 'div', { class: 'sfw-panel', role: 'tabpanel' } );
		if ( c.image ) {
			wrap.appendChild( el( 'img', { class: 'sfw-measure-img', src: c.image, alt: c.alt || '' } ) );
		}
		if ( c.measure ) {
			var d = el( 'div', { class: 'sfw-measure-text' } );
			d.innerHTML = c.measure; // authored in wp-admin and filtered by wp_kses_post on save
			wrap.appendChild( d );
		}
		return wrap;
	};

	Finder.prototype.showGuide = function ( wanted, back ) {
		var self = this;
		var c = this.chart;
		if ( ! c ) {
			return;
		}
		var hasTable = !! ( c.rows && c.rows.length > 1 );
		var hasMeasure = !! ( c.image || c.measure );
		var panels = [];
		var nodes = [];

		if ( back ) {
			nodes.push( el( 'button', { type: 'button', class: 'sfw-link sfw-back', text: '← ' + ( T.previous || 'Back' ), onclick: back } ) );
		}

		var pc = hasTable ? this.chartPanel( c, wanted ) : null;
		var pm = hasMeasure ? this.measurePanel( c ) : null;

		if ( pc && pm ) {
			var tabs = el( 'div', { class: 'sfw-tabs', role: 'tablist' } );
			var tabBtns = [];
			[ [ T.tab_chart || 'Size chart', pc ], [ T.tab_measure || 'How to measure', pm ] ].forEach( function ( def, i ) {
				var b = el( 'button', { type: 'button', class: 'sfw-tab', role: 'tab', text: def[ 0 ] } );
				b.addEventListener( 'click', function () {
					show( i );
				} );
				tabBtns.push( b );
				tabs.appendChild( b );
			} );
			var show = function ( n ) {
				[ pc, pm ].forEach( function ( p, i ) {
					p.hidden = i !== n;
					tabBtns[ i ].classList.toggle( 'is-on', i === n );
					tabBtns[ i ].setAttribute( 'aria-selected', i === n ? 'true' : 'false' );
				} );
			};
			nodes.push( tabs, pc, pm );
			this.setBody( c.title, nodes, back ? '.sfw-back' : '.sfw-tab' );
			show( 0 );
			return;
		}
		nodes.push( pc || pm || el( 'p', { text: '' } ) );
		this.setBody( c.title, nodes, back ? '.sfw-back' : '.sfw-close' );
	};



	/* ---------------- autofill / reset from a link ---------------- */

	function pageRule() {
		var r = window.SFW_RULES && Object.keys( window.SFW_RULES ).length ? window.SFW_RULES[ Object.keys( window.SFW_RULES )[ 0 ] ] : null;
		if ( r ) {
			return r;
		}
		var b = document.querySelector( '.sfw-open[data-sfw]' );
		try {
			return b ? JSON.parse( b.getAttribute( 'data-sfw' ) ).rule : null;
		} catch ( e ) {
			return null;
		}
	}

	function applyUrlParams() {
		var q;
		try {
			q = new URLSearchParams( window.location.search );
		} catch ( e ) {
			return false;
		}
		var keys = [ 'gift', 'h', 'w', 'a', 'foot', 'stomach', 'shoulders', 'fit', 'size', 'reset', 'open' ];
		if ( ! keys.some( function ( k ) { return q.has( 'sfw_' + k ); } ) ) {
			return false;
		}
		var store = loadStore();
		var prof = store.list.filter( function ( p ) { return p.id === store.active; } )[ 0 ] || store.list[ 0 ];
		var changed = false;
		function clamp( v, lo, hi ) {
			var n = parseFloat( v );
			return isNaN( n ) ? null : Math.max( lo, Math.min( hi, n ) );
		}
		if ( q.get( 'sfw_gift' ) === '1' ) {
			// Answers from a shared link go into their own profile so the visitor's own sizes stay untouched.
			prof = { id: 'gift', name: T.shared_profile || 'Shared size', ans: defaults() };
			store.list = store.list.filter( function ( p ) { return p.id !== 'gift'; } );
			store.list.push( prof );
			store.active = 'gift';
			changed = true;
		}
		if ( q.get( 'sfw_reset' ) === '1' ) {
			Object.assign( prof.ans, defaults() );
			changed = true;
		}
		var n;
		if ( ( n = clamp( q.get( 'sfw_h' ), 120, 220 ) ) !== null ) { prof.ans.h = n; changed = true; }
		if ( ( n = clamp( q.get( 'sfw_w' ), 35, 200 ) ) !== null ) { prof.ans.w = n; changed = true; }
		if ( ( n = clamp( q.get( 'sfw_a' ), 16, 80 ) ) !== null ) { prof.ans.a = Math.round( n ); changed = true; }
		if ( ( n = clamp( q.get( 'sfw_foot' ), 20, 33 ) ) !== null ) { prof.ans.ft = n; changed = true; }
		[ [ 'stomach', 'b', [ 'flat', 'average', 'fuller' ] ], [ 'shoulders', 's', [ 'narrow', 'average', 'broad' ] ], [ 'fit', 'f', [ 'slim', 'regular', 'relaxed' ] ] ].forEach( function ( d ) {
			var v = ( q.get( 'sfw_' + d[ 0 ] ) || '' ).toLowerCase();
			if ( d[ 2 ].indexOf( v ) > -1 ) {
				prof.ans[ d[ 1 ] ] = v;
				prof.ans.mode = 'quiz';
				changed = true;
			}
		} );
		var size = q.get( 'sfw_size' );
		if ( size ) {
			var num = parseFloat( size );
			var rule = pageRule();
			if ( isNaN( num ) && rule && rule.letters ) {
				var i = E.letterIndex( rule.letters, size );
				num = i > -1 ? rule.letters[ i ][ 0 ] : NaN;
			}
			if ( ! isNaN( num ) ) {
				prof.ans.mode = 'known';
				prof.ans.kp = String( num );
				changed = true;
			}
		}
		if ( changed ) {
			saveStore( store );
		}
		try {
			var clean = new URL( window.location.href );
			keys.forEach( function ( k ) { clean.searchParams.delete( 'sfw_' + k ); } );
			window.history.replaceState( null, '', clean.toString() );
		} catch ( e ) {}
		return q.get( 'sfw_open' ) === '1';
	}

	var wantOpen = applyUrlParams();

	/* ---------------- listing badges ---------------- */

	function answered( rule, a ) {
		if ( a.mode === 'known' ) {
			return a.kp !== '' && E.num( a.kp ) !== null;
		}
		return !! a.b && !! a.f && ( ! rule.ask_shoulders || !! a.s );
	}

	function initBadges() {
		var nodes = document.querySelectorAll( '.sfw-badge[data-sfw-badge]' );
		if ( ! nodes.length || ! window.SFW_RULES ) {
			return;
		}
		var store = loadStore();
		if ( G.profilesEnabled && G.loggedIn ) {
			mergeServer( store, G.profiles );
		}
		var prof = store.list.filter( function ( p ) { return p.id === store.active; } )[ 0 ] || store.list[ 0 ];
		var a = prof && prof.ans;
		if ( ! a ) {
			return;
		}
		Array.prototype.forEach.call( nodes, function ( n ) {
			try {
				var d = JSON.parse( n.getAttribute( 'data-sfw-badge' ) );
				var rule = window.SFW_RULES[ d.r ];
				if ( ! rule || ! answered( rule, a ) ) {
					return;
				}
				var target = a.mode === 'known'
					? { primary: E.num( a.kp ), secondary: rule.secondary_key ? E.num( a.ks ) : null }
					: E.recommend( rule, { h: a.h, w: a.w, a: a.a, s: a.s, b: a.b, f: a.f } );
				if ( ! target ) {
					return;
				}
				var vars = d.v.map( function ( v, i ) { return { id: i, attrs: v.a, in_stock: !! v.s }; } );
				var snap = E.snap( vars, target, rule, d.l );
				if ( ! snap.ideal ) {
					return;
				}
				var raw = snap.ideal.attrs[ rule.primary_key ];
				var L = ( d.l && d.l[ rule.primary_key ] ) || {};
				var letter = E.isLetterMode( rule ) ? E.letterOf( rule, raw, L[ raw ] ) : E.letterFor( rule.letters, raw );
				var shown = E.isLetterMode( rule ) ? ( letter ? letter.short : ( L[ raw ] || raw ) ) : ( ( L[ raw ] || raw ) + ( letter ? ' (' + letter.short + ')' : '' ) );
				var ok = snap.ideal.in_stock;
				n.textContent = ok ? ( T.badge_size || 'Your size: %s' ).replace( '%s', shown ) : ( T.badge_soldout || 'Your size is sold out' );
				n.className = 'sfw-badge ' + ( ok ? 'sfw-badge-ok' : 'sfw-badge-out' );
				n.hidden = false;
			} catch ( err ) {}
		} );
	}

	function boot() {
		initBadges();
		if ( wantOpen ) {
			var b = document.querySelector( '.sfw-open[data-sfw]' );
			if ( b ) {
				b.click();
			}
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}

	/* ---------------- theme adaptation ---------------- */

	function parseRgb( c ) {
		var m = /rgba?\(\s*(\d+)[ ,]+(\d+)[ ,]+(\d+)(?:[ ,/]+([\d.]+))?/.exec( c || '' );
		if ( ! m ) {
			return null;
		}
		return { r: +m[ 1 ], g: +m[ 2 ], b: +m[ 3 ], a: m[ 4 ] === undefined ? 1 : +m[ 4 ] };
	}

	function adaptToTheme() {
		var G2 = window.SFW_GLOBAL || {};
		if ( G2.accentMode !== 'theme' && G2.btnRadiusMode !== 'match' ) {
			return;
		}
		var ref = document.querySelector( '.single_add_to_cart_button, .elementor-button, .wp-element-button, .wp-block-button__link, button.button.alt, .button.alt, button[type=submit]' );
		if ( ! ref ) {
			return;
		}
		var cs = window.getComputedStyle( ref );
		var root = document.documentElement.style;
		if ( G2.accentMode === 'theme' ) {
			var bg = parseRgb( cs.backgroundColor );
			if ( ! bg || bg.a < 0.5 ) {
				bg = parseRgb( cs.borderTopColor );
			}
			if ( bg && bg.a >= 0.5 ) {
				root.setProperty( '--sfw-accent', 'rgb(' + bg.r + ',' + bg.g + ',' + bg.b + ')' );
				var lum = ( 0.299 * bg.r + 0.587 * bg.g + 0.114 * bg.b ) / 255;
				root.setProperty( '--sfw-on-accent', lum > 0.62 ? '#111' : '#fff' );
			}
		}
		if ( G2.btnRadiusMode === 'match' && cs.borderTopLeftRadius ) {
			root.setProperty( '--sfw-btn-radius', cs.borderTopLeftRadius );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', adaptToTheme );
	} else {
		adaptToTheme();
	}

	/* ---------------- boot ---------------- */

	document.addEventListener( 'click', function ( e ) {
		var gbtn = e.target.closest && e.target.closest( '.sfw-guide' );
		if ( gbtn ) {
			e.preventDefault();
			try {
				new Finder( { chart: JSON.parse( gbtn.getAttribute( 'data-sfw-guide' ) ) }, gbtn ).open();
			} catch ( err ) {
				return;
			}
			return;
		}
		var btn = e.target.closest && e.target.closest( '.sfw-open' );
		if ( ! btn ) {
			return;
		}
		e.preventDefault();
		var cfg;
		try {
			cfg = JSON.parse( btn.getAttribute( 'data-sfw' ) );
			var sib = btn.parentNode && btn.parentNode.querySelector( '.sfw-guide' );
			if ( sib ) {
				cfg.chart = JSON.parse( sib.getAttribute( 'data-sfw-guide' ) );
			}
		} catch ( err ) {
			return;
		}
		new Finder( cfg, btn ).open();
	} );
} )();
