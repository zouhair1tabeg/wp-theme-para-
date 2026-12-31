( function( $ ) {
	'use strict';

	// The live-preview frame runs inside the customize-preview iframe.
	// We listen for postMessage events from the main Customizer page.

	wp.customize.bind( 'ready', function() {
		$( document ).ready( function() {
			// ── Color updates ──
			$( '.customize-control-hexcolor' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					var value = to;

					// Update :root custom properties
					if ( control.id().match( /^paraatlas_color_(primary|accent|bg_soft|bg_cream|bg|text|muted)$/ ) ) {
						var hex = value.replace( /^#?/, '' );
						var rgb = hex.split( '' ).reduce( function( acc, char, i ) {
							if ( i % 2 === 0 ) {
								acc.r = parseInt( hex.slice( i, i + 2 ), 16 );
							} else if ( i % 2 === 1 ) {
								acc.g = parseInt( hex.slice( i - 1, i + 1 ), 16 );
							} else if ( i % 2 === 2 ) {
								acc.b = parseInt( hex.slice( i - 1, i + 1 ), 16 );
							}
							return acc;
						}, { r: 0, g: 0, b: 0 } );

						// Set primary to green vars
						if ( control.id().indexOf( 'primary' ) !== -1 ) {
							$( ':root' ).css( '--pa-green', '#' + hex );
							$( ':root' ).css( '--pa-green-dark', '#' + paraatlas_hex_darken( hex ) );
						}
						// Set line color from primary
						$( ':root' ).css( '--pa-line', paraatlas_hex_to_rgba( hex, 0.10 ) );
					}
				} );
			} );

			// ── Header: brand text ──
			$( '.customize-control-text' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_brand_text' ) {
						$( '.pa-logo-text' ).text( to || $( '.pa-logo-text' ).data( 'default' ) );
					}
				} );
			} );

			// ── Header: CTA text/url ──
			$( '.customize-control-text, .customize-control-url' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_header_cta_text' ) {
						if ( '' !== to ) {
							$( '.pa-header-cta' )
								.text( to )
								.css( 'display', 'flex' );
						} else {
							$( '.pa-header-cta' ).css( 'display', 'none' );
						}
					}
					if ( control.id() === 'paraatlas_header_cta_url' ) {
						$( '.pa-header-cta' ).attr( 'href', to || '#' );
					}
				} );
			} );

			// ── Header: cart toggle ──
			$( '.customize-control-yesno' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_header_cart_enable' ) {
						if ( to ) {
							$( '.pa-cart' ).css( 'display', 'flex' );
						} else {
							$( '.pa-cart' ).css( 'display', 'none' );
						}
					}
				} );
			} );

			// ── Footer: brand description ──
			$( '.customize-control-textarea' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_description' ) {
						$( '.pa-footer-about' ).text( to );
					}
				} );
			} );

			// ── Footer: navigation toggle ──
			$( '.customize-control-yesno' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_nav_enable' ) {
						if ( to ) {
							$( '.pa-footer-col:eq(1)' ).css( 'display', 'block' );
						} else {
							$( '.pa-footer-col:eq(1)' ).css( 'display', 'none' );
						}
					}
				} );
			} );

			// ── Footer: navigation title ──
			$( '.customize-control-text' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_nav_title' ) {
						$( '#pa-footer-nav-title' ).text( to || 'Navigation' );
					}
				} );
			} );

			// ── Footer: menu selection ──
			$( '.customize-control-select' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_menu' ) {
						var menuId = to || 0;
						if ( menuId && $( '#menu-' + menuId ).length ) {
							$( '.pa-footer-menu' ).replaceWith(
								$( '#menu-' + menuId ).clone().wrap( '<div>' ).parent().html()
							);
						} else {
							// fallback to default menu
							$( '.pa-footer-menu' ).css( 'display', 'none' );
						}
					}
				} );
			} );

			// ── Footer: categories toggle ──
			$( '.customize-control-yesno' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_cats_enable' ) {
						if ( to ) {
							$( '.pa-footer-col:eq(2)' ).css( 'display', 'block' );
						} else {
							$( '.pa-footer-col:eq(2)' ).css( 'display', 'none' );
						}
					}
				} );
			} );

			// ── Footer: categories title ──
			$( '.customize-control-text' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_cats_title' ) {
						$( '#pa-footer-cat-title' ).text( to || 'Catégories' );
					}
				} );
			} );

			// ── Footer: categories count ──
			$( '.customize-control-number' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_cats_count' ) {
						var count = Math.max( 1, Math.min( 12, parseInt( to, 10 ) || 6 ) );
						$( '.pa-footer-list' ).find( 'li' ).each( function( idx ) {
							if ( idx >= count ) {
								$( this ).css( 'display', 'none' );
							} else {
								$( this ).css( 'display', '' );
							}
						} );
					}
				} );
			} );

			// ── Footer: contact toggle ──
			$( '.customize-control-yesno' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_contact_enable' ) {
						if ( to ) {
							$( '.pa-footer-col:eq(3)' ).css( 'display', 'block' );
						} else {
							$( '.pa-footer-col:eq(3)' ).css( 'display', 'none' );
						}
					}
				} );
			} );

			// ── Footer: contact title ──
			$( '.customize-control-text' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_contact_title' ) {
						$( 'h2.pa-footer-title' ).last().text( to || 'Contact &amp; livraison' );
					}
				} );
			} );

			// ── Footer: address ──
			$( '.customize-control-text' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_address' ) {
						var $addr = $( '.pa-placeholder' ).first();
						if ( to ) {
							$addr.text( to ).removeClass( 'pa-placeholder' ).addClass( 'pa-address' );
						} else {
							$addr.text( '[Adresse à compléter]' ).removeClass( 'pa-address' ).addClass( 'pa-placeholder' );
						}
					}
				} );
			} );

			// ── Footer: phone ──
			$( '.customize-control-text' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_phone' ) {
						var $phone = $( '.pa-placeholder' ).last();
						if ( to ) {
							$phone.text( to ).removeClass( 'pa-placeholder' ).addClass( 'pa-phone' );
						} else {
							$phone.text( '[Téléphone à compléter]' ).removeClass( 'pa-phone' ).addClass( 'pa-placeholder' );
						}
					}
				} );
			} );

			// ── Footer: note ──
			$( '.customize-control-textarea' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_note' ) {
						$( '.pa-footer-note' ).text( to );
					}
				} );
			} );

			// ── Footer: CTA text/url ──
			$( '.customize-control-text, .customize-control-url' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_cta_text' ) {
						if ( '' !== to ) {
							$( '.pa-footer-cta' )
								.text( to )
								.css( 'display', 'flex' );
						} else {
							$( '.pa-footer-cta' ).css( 'display', 'none' );
						}
					}
					if ( control.id() === 'paraatlas_footer_cta_url' ) {
						$( '.pa-footer-cta' ).attr( 'href', to || '/contact/' );
					}
				} );
			} );

			// ── Footer: copyright ──
			$( '.customize-control-text' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_copyright' ) {
						var year = $( ':root' ).data( 'current-year' ) || new Date().getFullYear();
						var site = $( ':root' ).data( 'site-name' ) || 'ParaAtlas';
						var html = to
							.replace( /\{year\}/g, year )
							.replace( /\{site\}/g, site );
						$( '.pa-footer-copy' ).html( html );
					}
				} );
			} );

			// ── Footer: meta ──
			$( '.customize-control-text' ).each( function() {
				var control = this;

				control.bind( function( to ) {
					if ( control.id() === 'paraatlas_footer_meta' ) {
						$( '.pa-footer-meta' ).text( to );
					}
				} );
			} );

		} );

	} );

	// Helper: darken a hex color (matches PHP paraatlas_darken_hex)
	window.paraatlas_hex_darken = function( hex, factor ) {
		factor = factor || 0.72;
		hex = hex.replace( /^#?/, '' );
		var r = parseInt( hex.slice( 0, 2 ), 16 );
		var g = parseInt( hex.slice( 2, 4 ), 16 );
		var b = parseInt( hex.slice( 4, 6 ), 16 );
		r = Math.round( r * factor );
		g = Math.round( g * factor );
		b = Math.round( b * factor );
		return '#' + ( 0x1000000 + r * 0x10000 + g * 0x100 + b ).toString( 16 ).slice( 1 );
	};

	// Helper: hex to rgba (matches PHP paraatlas_hex_to_rgba)
	window.paraatlas_hex_to_rgba = function( hex, alpha ) {
		alpha = alpha || 0.10;
		hex = hex.replace( /^#?/, '' );
		var r = parseInt( hex.slice( 0, 2 ), 16 );
		var g = parseInt( hex.slice( 2, 4 ), 16 );
		var b = parseInt( hex.slice( 4, 6 ), 16 );
		return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')' ;
	};

} )( jQuery );
