<?php
/**
 * Custom ParaAtlas footer: four columns with clearly marked placeholders.
 *
 * @package ParaAtlas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$site_name   = get_bloginfo( 'name' );
$footer_menu = wp_nav_menu(
	array(
		'theme_location' => 'menu-2',
		'container'      => false,
		'menu_class'     => 'pa-footer-menu',
		'menu_id'        => 'pa-footer-menu',
		'items_wrap'     => '<ul id="%1$s" class="%2$s">%3$s</ul>',
		'fallback_cb'    => false,
		'depth'          => 1,
		'echo'           => false,
	)
);
$categories  = function_exists( 'paraatlas_get_footer_categories' ) ? paraatlas_get_footer_categories( 6 ) : array();
$contact_url = home_url( '/contact/' );
$year        = gmdate( 'Y' );
?>
<footer class="pa-footer" role="contentinfo">
	<div class="pa-footer-inner">
		<div class="pa-footer-grid">
			<div class="pa-footer-col pa-footer-brand">
				<a class="pa-footer-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( $site_name . ' – Accueil' ); ?>">
					<span class="pa-logo-mark" aria-hidden="true">
						<svg viewBox="0 0 40 40" focusable="false" aria-hidden="true">
							<rect width="40" height="40" rx="12" fill="#1f5c43"/>
							<path d="M20 9.5c6.3 4.2 9.4 8.7 9.4 13.4a9.4 9.4 0 0 1-18.8 0c0-4.7 3.1-9.2 9.4-13.4Z" fill="none" stroke="#ffffff" stroke-width="1.9" stroke-linejoin="round"/>
							<path d="M20 14.5v15.2M20 20.5c-2.7-1.8-4.8-4.1-6.2-6.9M20 24.5c2.7-1.8 4.8-4.1 6.2-6.9" fill="none" stroke="#ffffff" stroke-width="1.7" stroke-linecap="round"/>
						</svg>
					</span>
					<span class="pa-logo-text"><?php echo esc_html( paraatlas_get_brand_text() ); ?></span>
				</a>
				<p class="pa-footer-about"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_description' ) ); ?></p>
			</div>

			<nav class="pa-footer-col" aria-labelledby="pa-footer-nav-title">
				<h2 class="pa-footer-title" id="pa-footer-nav-title"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_nav_title' ) ); ?></h2>
				<?php
				if ( $footer_menu ) {
					echo $footer_menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</nav>

			<nav class="pa-footer-col" aria-labelledby="pa-footer-cat-title">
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

			<div class="pa-footer-col pa-footer-contact-col">
				<h2 class="pa-footer-title"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_contact_title' ) ); ?></h2>
				<ul class="pa-footer-list pa-footer-contact">
					<li>
						<span class="pa-footer-label">Adresse</span>
						<span class="pa-placeholder"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_address' ) ); ?></span>
					</li>
					<li>
						<span class="pa-footer-label">Téléphone</span>
						<span class="pa-placeholder"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_phone' ) ); ?></span>
					</li>
				</ul>
				<p class="pa-footer-note"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_note' ) ); ?></p>
				<a class="pa-footer-cta" href="<?php echo esc_url( paraatlas_mod( 'paraatlas_footer_cta_url' ) ); ?>"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_cta_text' ) ); ?><span aria-hidden="true">→</span></a>
			</div>
		</div>

		<div class="pa-footer-bottom">
			<p class="pa-footer-copy"><?php echo sprintf( paraatlas_mod( 'paraatlas_footer_copyright' ), gmdate( 'Y' ), esc_html( $site_name ) ); ?></p>
			<p class="pa-footer-meta"><?php echo esc_html( paraatlas_mod( 'paraatlas_footer_meta' ) ); ?></p>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>