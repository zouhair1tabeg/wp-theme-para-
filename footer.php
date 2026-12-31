<?php
/**
 * Custom ParaAtlas footer: compact columns driven by the Customizer.
 *
 * @package ParaAtlas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$brand_text = paraatlas_get_brand_text();

$footer_menu_id   = paraatlas_get_selected_menu_id( 'paraatlas_footer_menu' );
$footer_menu_args = array(
	'container'   => false,
	'menu_class'  => 'pa-footer-menu',
	'menu_id'     => 'pa-footer-menu',
	'items_wrap'  => '<ul id="%1$s" class="%2$s">%3$s</ul>',
	'fallback_cb' => false,
	'depth'       => 1,
	'echo'        => false,
);

if ( $footer_menu_id ) {
	$footer_menu_args['menu'] = $footer_menu_id;
} else {
	$footer_menu_args['theme_location'] = 'menu-2';
}

$footer_menu = wp_nav_menu( $footer_menu_args );

$show_nav     = (bool) paraatlas_mod( 'paraatlas_footer_nav_enable' ) && '' !== trim( (string) $footer_menu );
$show_cats    = (bool) paraatlas_mod( 'paraatlas_footer_cats_enable' );
$show_contact = (bool) paraatlas_mod( 'paraatlas_footer_contact_enable' );

$cats_count = max( 1, min( 12, absint( paraatlas_mod( 'paraatlas_footer_cats_count' ) ) ) );
$categories = ( $show_cats && function_exists( 'paraatlas_get_footer_categories' ) ) ? paraatlas_get_footer_categories( $cats_count ) : array();
$show_cats  = $show_cats && ! empty( $categories );

$address         = trim( (string) paraatlas_mod( 'paraatlas_footer_address' ) );
$phone           = trim( (string) paraatlas_mod( 'paraatlas_footer_phone' ) );
$footer_note     = trim( (string) paraatlas_mod( 'paraatlas_footer_note' ) );
$cta_text        = trim( (string) paraatlas_mod( 'paraatlas_footer_cta_text' ) );
$cta_url         = trim( (string) paraatlas_mod( 'paraatlas_footer_cta_url' ) );
$address_display = '' !== $address ? $address : '[Adresse à compléter]';
$phone_display   = '' !== $phone ? $phone : '[Téléphone à compléter]';
$address_class   = 'pa-footer-address' . ( paraatlas_is_placeholder_value( $address_display ) ? ' pa-placeholder' : '' );
$phone_class     = 'pa-footer-phone' . ( paraatlas_is_placeholder_value( $phone_display ) ? ' pa-placeholder' : '' );

if ( '' === $cta_url ) {
	$cta_url = '#';
}

$columns = 1 + (int) $show_nav + (int) $show_cats + (int) $show_contact;

$copyright = str_replace(
	array( '{year}', '{site}' ),
	array( gmdate( 'Y' ), $brand_text ),
	(string) paraatlas_mod( 'paraatlas_footer_copyright' )
);
?>
<footer class="pa-footer" role="contentinfo">
	<div class="pa-footer-inner">
		<div class="pa-footer-grid pa-footer-grid--cols-<?php echo esc_attr( $columns ); ?>">
			<div class="pa-footer-col pa-footer-brand">
				<a class="pa-footer-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( $brand_text . ' – Accueil' ); ?>">
					<?php paraatlas_render_logo_mark(); ?>
					<span class="pa-logo-text"><?php echo esc_html( $brand_text ); ?></span>
				</a>
				<p class="pa-footer-about"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_description' ) ); ?></p>
			</div>

			<?php if ( $show_nav ) : ?>
				<nav class="pa-footer-col pa-footer-nav-col" aria-labelledby="pa-footer-nav-title">
					<h2 class="pa-footer-title" id="pa-footer-nav-title"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_nav_title' ) ); ?></h2>
					<?php echo $footer_menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nav_menu output. ?>
				</nav>
			<?php endif; ?>

			<?php if ( $show_cats ) : ?>
				<nav class="pa-footer-col pa-footer-cats-col" aria-labelledby="pa-footer-cat-title">
					<h2 class="pa-footer-title" id="pa-footer-cat-title"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_cats_title' ) ); ?></h2>
					<ul class="pa-footer-list">
						<?php
						foreach ( $categories as $term ) :
							$link = get_term_link( $term );
							if ( is_wp_error( $link ) ) {
								continue;
							}
							?>
							<li><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( paraatlas_category_name( $term ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>

			<?php if ( $show_contact ) : ?>
				<div class="pa-footer-col pa-footer-contact-col">
					<h2 class="pa-footer-title" id="pa-footer-contact-title"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_contact_title' ) ); ?></h2>
					<ul class="pa-footer-list pa-footer-contact">
						<li>
							<span class="pa-footer-label">Adresse</span>
							<span class="<?php echo esc_attr( $address_class ); ?>"><?php echo esc_html( $address_display ); ?></span>
						</li>
						<li>
							<span class="pa-footer-label">Téléphone</span>
							<span class="<?php echo esc_attr( $phone_class ); ?>"><?php echo esc_html( $phone_display ); ?></span>
						</li>
					</ul>
					<?php if ( '' !== $footer_note ) : ?>
						<p class="pa-footer-note"><?php echo esc_html( $footer_note ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $cta_text ) : ?>
						<a class="pa-footer-cta" href="<?php echo esc_url( $cta_url ); ?>"><span class="pa-footer-cta-text"><?php echo esc_html( $cta_text ); ?></span><span aria-hidden="true">→</span></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="pa-footer-bottom">
			<p class="pa-footer-copy"><?php echo esc_html( $copyright ); ?></p>
			<p class="pa-footer-meta"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_meta' ) ); ?></p>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
