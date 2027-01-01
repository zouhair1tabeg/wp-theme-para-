<?php
/**
 * Custom ParaAtlas header.
 *
 * @package ParaAtlas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$viewport_content = apply_filters( 'hello_elementor_viewport_content', 'width=device-width, initial-scale=1' );
$site_name        = get_bloginfo( 'name' );
$brand_text       = paraatlas_get_brand_text();
$cart_count       = 0;

if ( function_exists( 'WC' ) && WC()->cart ) {
	$cart_count = WC()->cart->get_cart_contents_count();
}

$cart_url        = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/panier/' );
$cart_label      = sprintf(
	/* translators: %d: number of items in the cart. */
	_n( 'Panier : %d article', 'Panier : %d articles', $cart_count, 'paraatlas' ),
	$cart_count
);
$cart_count_text = $cart_count > 99 ? '99+' : (string) $cart_count;
$show_cart       = (bool) paraatlas_mod( 'paraatlas_header_cart_enable' );
$header_cta_text = trim( (string) paraatlas_mod( 'paraatlas_header_cta_text' ) );
$header_cta_url  = trim( (string) paraatlas_mod( 'paraatlas_header_cta_url' ) );

if ( '' === $header_cta_url ) {
	$header_cta_url = '#';
}

$header_menu_id = paraatlas_get_selected_menu_id( 'paraatlas_header_menu' );
$header_menu    = array(
	'container'   => false,
	'menu_class'  => 'pa-menu',
	'menu_id'     => 'pa-desktop-menu',
	'items_wrap'  => '<ul id="%1$s" class="%2$s">%3$s</ul>',
	'fallback_cb' => false,
	'depth'       => 1,
);

if ( $header_menu_id ) {
	$header_menu['menu'] = $header_menu_id;
} else {
	$header_menu['theme_location'] = 'menu-1';
}

$has_header_menu = $header_menu_id || has_nav_menu( 'menu-1' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="<?php echo esc_attr( $viewport_content ); ?>">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#content">Aller au contenu</a>

<header id="masthead" class="pa-header" role="banner">
	<div class="pa-header-inner">
		<a class="pa-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $brand_text . ' – Accueil' ); ?>" rel="home">
			<?php paraatlas_render_logo_mark(); ?>
			<span class="pa-logo-text"><?php echo esc_html( $brand_text ); ?></span>
		</a>

		<nav class="pa-nav" aria-label="Navigation principale">
			<?php
			if ( $has_header_menu ) {
				wp_nav_menu( $header_menu );
			}
			?>
		</nav>

		<div class="pa-header-actions">
			<div class="pa-prefs" role="group" aria-label="<?php esc_attr_e( 'Langue et devise', 'paraatlas' ); ?>">
				<?php
				if ( function_exists( 'paraatlas_render_language_switcher' ) ) {
					paraatlas_render_language_switcher();
				}
				if ( function_exists( 'paraatlas_render_currency_switcher' ) ) {
					paraatlas_render_currency_switcher();
				}
				?>
			</div>

			<?php if ( '' !== $header_cta_text ) : ?>
				<a class="pa-header-cta" href="<?php echo esc_url( $header_cta_url ); ?>"><?php echo esc_html( $header_cta_text ); ?></a>
			<?php endif; ?>

			<?php if ( $show_cart ) : ?>
				<a class="pa-cart" href="<?php echo esc_url( $cart_url ); ?>" aria-label="<?php echo esc_attr( $cart_label ); ?>"<?php if ( function_exists( 'rest_url' ) && function_exists( 'WC' ) ) : ?> data-cart-endpoint="<?php echo esc_url( rest_url( 'wc/store/v1/cart' ) ); ?>" data-cart-label-singular="<?php echo esc_attr__( 'Panier : %d article', 'paraatlas' ); ?>" data-cart-label-plural="<?php echo esc_attr__( 'Panier : %d articles', 'paraatlas' ); ?>"<?php endif; ?>>
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
						<path d="M6.5 8.5h11l.9 10a2 2 0 0 1-2 2.2H7.6a2 2 0 0 1-2-2.2l.9-10Z"/>
						<path d="M9 8.5V7a3 3 0 0 1 6 0v1.5"/>
					</svg>
					<?php if ( $cart_count > 0 ) : ?>
						<span class="pa-cart-count" aria-hidden="true"><?php echo esc_html( $cart_count_text ); ?></span>
					<?php endif; ?>
				</a>
			<?php endif; ?>

			<button class="pa-menu-toggle" type="button" aria-controls="pa-mobile-nav" aria-expanded="false" aria-label="Ouvrir le menu">
				<span class="pa-menu-toggle-box" aria-hidden="true">
					<span></span>
					<span></span>
					<span></span>
				</span>
			</button>
		</div>
	</div>

	<nav class="pa-mobile-nav" id="pa-mobile-nav" aria-label="Menu mobile" hidden>
		<?php
		if ( $has_header_menu ) {
			$mobile_menu = $header_menu;
			$mobile_menu['menu_class'] = 'pa-mobile-menu';
			$mobile_menu['menu_id']    = 'pa-mobile-menu';
			wp_nav_menu( $mobile_menu );
		}
		?>
		<?php if ( '' !== $header_cta_text ) : ?>
			<a class="pa-mobile-cta" href="<?php echo esc_url( $header_cta_url ); ?>"><?php echo esc_html( $header_cta_text ); ?></a>
		<?php endif; ?>
	</nav>
</header>