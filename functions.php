<?php
/**
 * ParaAtlas child theme assets.
 *
 * @package ParaAtlas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue fonts, child styles and the header script.
 */
function paraatlas_enqueue_assets() {
	$version = wp_get_theme()->get( 'Version' );

	wp_enqueue_style(
		'paraatlas-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&family=Cairo:wght@400;500;600;700&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'paraatlas-theme',
		get_stylesheet_uri(),
		array( 'hello-elementor-theme-style', 'hello-elementor-header-footer', 'paraatlas-fonts' ),
		$version
	);

	wp_enqueue_script(
		'paraatlas-header',
		get_stylesheet_directory_uri() . '/assets/js/header.js',
		array(),
		$version,
		true
	);

	wp_enqueue_script(
		'paraatlas-preferences',
		get_stylesheet_directory_uri() . '/assets/js/preferences.js',
		array(),
		$version,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'paraatlas_enqueue_assets', 20 );

/**
 * Set data attributes on <html> for the Customizer preview JS.
 */
function paraatlas_customizer_data_attributes() {
	?>
	<script>
	(function( document ) {
		document.documentElement.dataset.currentYear = <?php echo wp_json_encode( gmdate( 'Y' ) ); ?>;
		document.documentElement.dataset.siteName = <?php echo wp_json_encode( paraatlas_get_brand_text() ); ?>;
	})( document );
	</script>
	<?php
}
add_action( 'wp_head', 'paraatlas_customizer_data_attributes', 0 );

/**
 * Preconnect to Google Fonts.
 *
 * @param array  $urls          Resource hint URLs.
 * @param string $relation_type Relation type.
 * @return array
 */
function paraatlas_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = 'https://fonts.googleapis.com';
		$urls[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}

	return $urls;
}
add_filter( 'wp_resource_hints', 'paraatlas_resource_hints', 10, 2 );

/**
 * Display the Moroccan dirham with the short French symbol "DH".
 *
 * @param string $symbol   Currency symbol.
 * @param string $currency Currency code.
 * @return string
 */
function paraatlas_currency_symbol( $symbol, $currency ) {
	if ( 'MAD' === $currency ) {
		return 'DH';
	}

	return $symbol;
}
// Run after the PDF plugin's RTL-currency fallback (priority 10001).
add_filter( 'woocommerce_currency_symbol', 'paraatlas_currency_symbol', 10002, 2 );

/**
 * Display prices as "139,00 DH" (amount before the currency symbol).
 *
 * @param string $format       Price format with %1$s for symbol, %2$s for amount.
 * @param string $currency_pos Currency position.
 * @return string
 */
function paraatlas_price_format( $format, $currency_pos ) {
	return '%2$s&nbsp;%1$s';
}
add_filter( 'woocommerce_price_format', 'paraatlas_price_format', 10, 2 );

/**
 * Allow the theme's SVG pictograms to be stored in the media library.
 *
 * @param array $mimes Allowed mime types.
 * @return array
 */
function paraatlas_allow_svg_mimes( $mimes ) {
	$mimes['svg'] = 'image/svg+xml';

	return $mimes;
}
add_filter( 'upload_mimes', 'paraatlas_allow_svg_mimes' );

require_once get_stylesheet_directory() . '/inc/home-sections.php';
require_once get_stylesheet_directory() . '/inc/woocommerce.php';
require_once get_stylesheet_directory() . '/inc/customizer.php';
require_once get_stylesheet_directory() . '/inc/currency.php';
require_once get_stylesheet_directory() . '/inc/preferences.php';
require_once get_stylesheet_directory() . '/inc/order-manager.php';
