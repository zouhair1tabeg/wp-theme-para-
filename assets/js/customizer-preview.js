( function( $ ) {
	'use strict';

	var colorVars = {
		paraatlas_color_primary: '--pa-green',
		paraatlas_color_accent: '--pa-mint',
		paraatlas_color_bg_soft: '--pa-mint-soft',
		paraatlas_color_bg_cream: '--pa-cream',
		paraatlas_color_bg: '--pa-white',
		paraatlas_color_text: '--pa-ink',
		paraatlas_color_muted: '--pa-muted'
	};

	function localized() {
		return window.paraatlasCustomizer || {};
	}

	function hexToRgb( value ) {
		var hex = String( value || '' ).replace( /^#/, '' );

		if ( 3 === hex.length ) {
			hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
		}

		if ( ! /^[0-9a-f]{6}$/i.test( hex ) ) {
			return null;
		}

		return [
			parseInt( hex.slice( 0, 2 ), 16 ),
			parseInt( hex.slice( 2, 4 ), 16 ),
			parseInt( hex.slice( 4, 6 ), 16 )
		];
	}

	function rgbToHex( rgb ) {
		return '#' + rgb.map( function( channel ) {
			var clamped = Math.max( 0, Math.min( 255, Math.floor( channel ) ) );
			var part = clamped.toString( 16 );
			return 1 === part.length ? '0' + part : part;
		} ).join( '' );
	}

	function applyColor( settingId, value ) {
		var cssVar = colorVars[ settingId ];
		if ( ! cssVar ) {
			return;
		}

		var rgb = hexToRgb( value );
		if ( ! rgb ) {
			return;
		}

		var root = document.documentElement.style;
		root.setProperty( cssVar, rgbToHex( rgb ) );

		if ( 'paraatlas_color_primary' === settingId ) {
			var isDefaultGreen = '#1f5c43' === rgbToHex( rgb );
			root.setProperty( '--pa-green-dark', isDefaultGreen ? '#164431' : rgbToHex( rgb.map( function( channel ) {
				return channel * 0.72;
			} ) ) );
			root.setProperty( '--pa-line', 'rgba(' + rgb[0] + ', ' + rgb[1] + ', ' + rgb[2] + ', 0.10)' );
		}
	}

	function isPlaceholder( value ) {
		value = String( value || '' ).trim();
		return '' === value || -1 !== value.indexOf( '[' );
	}

	function updateContactField( selector, value, fallback ) {
		var $field = $( selector );
		if ( ! $field.length ) {
			return;
		}

		var text = String( value || '' ).trim() || fallback;
		$field.text( text ).toggleClass( 'pa-placeholder', isPlaceholder( text ) );
	}

	function currentBrand() {
		var brand = wp.customize( 'paraatlas_brand_text' ) ? wp.customize( 'paraatlas_brand_text' ).get() : '';
		return String( brand || '' ).trim() || localized().siteName || '';
	}

	wp.customize.bind( 'ready', function() {
		// Colors: CSS custom properties.
		Object.keys( colorVars ).forEach( function( settingId ) {
			wp.customize( settingId, function( setting ) {
				setting.bind( function( value ) {
					applyColor( settingId, value );
				} );
			} );
		} );

		// Brand text (header + footer logo text).
		wp.customize( 'paraatlas_brand_text', function( setting ) {
			setting.bind( function( value ) {
				var fallback = localized().siteName || '';
				$( '.pa-logo-text' ).text( String( value || '' ).trim() || fallback );
			} );
		} );

		// Footer description.
		wp.customize( 'paraatlas_footer_description', function( setting ) {
			setting.bind( function( value ) {
				$( '.pa-footer-about' ).text( value );
			} );
		} );

		// Footer column titles.
		wp.customize( 'paraatlas_footer_nav_title', function( setting ) {
			setting.bind( function( value ) {
				$( '#pa-footer-nav-title' ).text( value );
			} );
		} );

		wp.customize( 'paraatlas_footer_cats_title', function( setting ) {
			setting.bind( function( value ) {
				$( '#pa-footer-cat-title' ).text( value );
			} );
		} );

		wp.customize( 'paraatlas_footer_contact_title', function( setting ) {
			setting.bind( function( value ) {
				$( '#pa-footer-contact-title' ).text( value );
			} );
		} );

		// Footer address and phone.
		wp.customize( 'paraatlas_footer_address', function( setting ) {
			setting.bind( function( value ) {
				updateContactField( '.pa-footer-address', value, '[Adresse à compléter]' );
			} );
		} );

		wp.customize( 'paraatlas_footer_phone', function( setting ) {
			setting.bind( function( value ) {
				updateContactField( '.pa-footer-phone', value, '[Téléphone à compléter]' );
			} );
		} );

		// Footer payment / delivery note.
		wp.customize( 'paraatlas_footer_note', function( setting ) {
			setting.bind( function( value ) {
				$( '.pa-footer-note' ).text( value );
			} );
		} );

		// Footer CTA text and URL.
		wp.customize( 'paraatlas_footer_cta_text', function( setting ) {
			setting.bind( function( value ) {
				var text = String( value || '' ).trim();
				$( '.pa-footer-cta-text' ).text( text );
				$( '.pa-footer-cta' ).toggle( '' !== text );
			} );
		} );

		wp.customize( 'paraatlas_footer_cta_url', function( setting ) {
			setting.bind( function( value ) {
				$( '.pa-footer-cta' ).attr( 'href', String( value || '' ).trim() || '#' );
			} );
		} );

		// Footer copyright.
		wp.customize( 'paraatlas_footer_copyright', function( setting ) {
			setting.bind( function( value ) {
				var year = localized().year || String( new Date().getFullYear() );
				var text = String( value || '' )
					.replace( /\{year\}/g, year )
					.replace( /\{site\}/g, currentBrand() );
				$( '.pa-footer-copy' ).text( text );
			} );
		} );

		// Footer right note.
		wp.customize( 'paraatlas_footer_meta', function( setting ) {
			setting.bind( function( value ) {
				$( '.pa-footer-meta' ).text( value );
			} );
		} );
	} );
} )( jQuery );
