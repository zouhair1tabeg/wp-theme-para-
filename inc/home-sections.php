<?php
/**
 * ParaAtlas home page sections: trust bar, categories, featured products and promo banner.
 *
 * Each section is rendered through a shortcode embedded in an Elementor container
 * so the Home page keeps its existing Elementor template.
 *
 * @package ParaAtlas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the product categories in a stable order.
 *
 * @return WP_Term[]
 */
function paraatlas_get_shop_categories() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'orderby'    => 'term_id',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $terms ) ) {
		return array();
	}

	return $terms;
}

/**
 * Return the main parent categories for compact footer navigation.
 *
 * @param int $limit Maximum number of categories to show.
 * @return WP_Term[]
 */
function paraatlas_get_footer_categories( $limit = 6 ) {
	$terms   = paraatlas_get_shop_categories();
	$parents = array_values(
		array_filter(
			$terms,
			function ( $term ) {
				return 0 === (int) $term->parent;
			}
		)
	);

	if ( empty( $parents ) ) {
		return array();
	}

	return array_slice( $parents, 0, max( 1, (int) $limit ) );
}

/**
 * Return a readable category name (some names are stored with HTML entities).
 *
 * @param WP_Term $term Category term.
 * @return string
 */
function paraatlas_category_name( $term ) {
	return html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Shared section heading.
 *
 * @param string $eyebrow  Small uppercase label.
 * @param string $title    Section title.
 * @param string $subtitle Optional short introduction.
 * @param string $title_id Optional id for aria-labelledby.
 * @param string $modifier Optional modifier class.
 * @param array  $link     Optional link: array( 'url' => ..., 'label' => ... ).
 */
function paraatlas_section_head( $eyebrow, $title, $subtitle = '', $title_id = '', $modifier = '', $link = array() ) {
	$classes = 'pa-section-head' . ( $modifier ? ' ' . $modifier : '' );
	?>
	<header class="<?php echo esc_attr( $classes ); ?>">
		<div class="pa-section-head-copy">
			<?php if ( $eyebrow ) : ?>
				<p class="pa-section-eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
			<?php endif; ?>
			<h2 class="pa-section-title"<?php echo $title_id ? ' id="' . esc_attr( $title_id ) . '"' : ''; ?>><?php echo esc_html( $title ); ?></h2>
			<?php if ( $subtitle ) : ?>
				<p class="pa-section-sub"><?php echo esc_html( $subtitle ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( ! empty( $link['url'] ) && ! empty( $link['label'] ) ) : ?>
			<a class="pa-section-link" href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['label'] ); ?> <span aria-hidden="true">→</span></a>
		<?php endif; ?>
	</header>
	<?php
}

/**
 * Trust bar: 3 commitments with icons.
 *
 * @return string
 */
function paraatlas_trust_bar_shortcode() {
	$items = array(
		array(
			'title' => 'Livraison au Maroc',
			'text'  => 'Votre commande est préparée avec soin et expédiée partout dans le Royaume.',
			'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2.8 6.5h10.7v9H2.8z"/><path d="M13.5 9.6h3.4l3 3.1v2.8h-6.4"/><circle cx="6.8" cy="17.4" r="1.7"/><circle cx="17.2" cy="17.4" r="1.7"/></svg>',
		),
		array(
			'title' => 'Paiement à la livraison',
			'text'  => 'Vous réglez votre commande en espèces au moment de la réception.',
			'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2.8" y="6.2" width="18.4" height="11.6" rx="2.2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.4 9.4h.01M17.6 14.6h.01"/></svg>',
		),
		array(
			'title' => 'Conseil',
			'text'  => 'Une question sur votre routine ? Notre équipe vous répond avec attention.',
			'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 5.2h16a1.5 1.5 0 0 1 1.5 1.5v8.4a1.5 1.5 0 0 1-1.5 1.5h-9.2L6.6 19.8v-3.2H4a1.5 1.5 0 0 1-1.5-1.5V6.7A1.5 1.5 0 0 1 4 5.2Z"/><path d="M8 9.2h8M8 12.4h5"/></svg>',
		),
	);

	ob_start();
	?>
	<section class="pa-trust" aria-label="Nos engagements">
		<div class="pa-section-inner">
			<div class="pa-trust-grid">
				<?php foreach ( $items as $item ) : ?>
					<div class="pa-trust-item">
						<span class="pa-trust-icon" aria-hidden="true"><?php echo $item['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<div class="pa-trust-content">
							<p class="pa-trust-title"><?php echo esc_html( $item['title'] ); ?></p>
							<p class="pa-trust-text"><?php echo esc_html( $item['text'] ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'pa_trust_bar', 'paraatlas_trust_bar_shortcode' );

/**
 * Category section: visual cards for categories with an image and
 * compact links for the remaining specialty categories.
 *
 * @return string
 */
function paraatlas_category_grid_html() {
	$terms = paraatlas_get_shop_categories();

	if ( empty( $terms ) ) {
		return '';
	}

	$visual_categories = array();
	$more_links        = array();

	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( is_wp_error( $link ) ) {
			continue;
		}

		$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );

		if ( $thumb_id && wp_get_attachment_image_src( $thumb_id, 'medium_large' ) ) {
			$visual_categories[] = array(
				'term'     => $term,
				'link'     => $link,
				'name'     => paraatlas_category_name( $term ),
				'thumb_id' => $thumb_id,
			);
		} else {
			$more_links[] = array(
				'link' => $link,
				'name' => paraatlas_category_name( $term ),
			);
		}
	}

	if ( empty( $visual_categories ) && empty( $more_links ) ) {
		return '';
	}

	ob_start();
	?>
	<div class="pa-category-layout">
		<?php if ( ! empty( $visual_categories ) ) : ?>
			<div class="pa-category-grid">
				<?php
				foreach ( $visual_categories as $category ) :
					$term     = $category['term'];
					$name     = $category['name'];
					$thumb_id = $category['thumb_id'];
					$alt      = get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
					?>
					<a class="pa-category-card" href="<?php echo esc_url( $category['link'] ); ?>">
						<span class="pa-category-media">
							<?php
							echo wp_get_attachment_image(
								$thumb_id,
								'medium_large',
								false,
								array(
									'class' => 'pa-category-img',
									'alt'   => $alt ? $alt : $name,
								)
							);
							?>
						</span>
						<span class="pa-category-name"><?php echo esc_html( $name ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $more_links ) ) : ?>
			<div class="pa-category-more">
				<div class="pa-category-more-head">
					<div>
						<p class="pa-category-more-eyebrow">Pour aller plus loin</p>
						<h3 class="pa-category-more-title">Nos spécialités</h3>
					</div>
					<p class="pa-category-more-text">Affinez votre routine par besoin.</p>
				</div>
				<div class="pa-category-links">
					<?php foreach ( $more_links as $item ) : ?>
						<a class="pa-category-link" href="<?php echo esc_url( $item['link'] ); ?>">
							<span><?php echo esc_html( $item['name'] ); ?></span>
							<svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false">
								<path d="M4 10h11M11 5.5 15.5 10 11 14.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Category grid shortcode used inside the Elementor category heading section.
 *
 * @return string
 */
function paraatlas_category_grid_shortcode() {
	return paraatlas_category_grid_html();
}
add_shortcode( 'pa_category_grid', 'paraatlas_category_grid_shortcode' );

/**
 * Legacy full category section (heading + grid).
 *
 * @return string
 */
function paraatlas_categories_shortcode() {
	$grid = paraatlas_category_grid_html();

	if ( ! $grid ) {
		return '';
	}

	ob_start();
	?>
	<section class="pa-categories" aria-labelledby="pa-categories-title">
		<div class="pa-section-inner">
			<?php
			paraatlas_section_head(
				'Nos rayons',
				'Explorez nos catégories',
				'Des univers essentiels et des spécialités ciblées pour composer votre routine.',
				'pa-categories-title',
				'pa-section-head--center'
			);
			echo $grid; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'pa_categories', 'paraatlas_categories_shortcode' );

/**
 * Featured products: 4 product cards with a full-width add-to-cart button.
 *
 * @return string
 */
function paraatlas_featured_products_shortcode() {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return '';
	}

	$products = wc_get_products(
		array(
			'status'   => 'publish',
			'featured' => true,
			'limit'    => 4,
			'orderby'  => 'ID',
			'order'    => 'ASC',
		)
	);

	if ( empty( $products ) ) {
		return '';
	}

	$shop_url = wc_get_page_permalink( 'shop' );

	ob_start();
	?>
	<section class="pa-products" aria-labelledby="pa-products-title">
		<div class="pa-section-inner">
			<?php
			paraatlas_section_head(
				'Sélection du moment',
				'Nos produits vedettes',
				'',
				'pa-products-title',
				'pa-section-head--row',
				array(
					'url'   => $shop_url,
					'label' => 'Voir toute la boutique',
				)
			);
			?>
			<div class="pa-product-grid">
				<?php
				foreach ( $products as $product ) :
					$product_id = $product->get_id();
					$name       = $product->get_name();
					$permalink  = $product->get_permalink();
					$image_id   = $product->get_image_id();
					$cat_names  = wc_get_product_terms( $product_id, 'product_cat', array( 'fields' => 'names' ) );
					$cat_label  = ! empty( $cat_names ) ? html_entity_decode( $cat_names[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
					?>
					<article class="pa-product-card">
						<a class="pa-product-media" href="<?php echo esc_url( $permalink ); ?>" tabindex="-1" aria-hidden="true">
							<?php
							if ( $image_id ) {
								echo wp_get_attachment_image(
									$image_id,
									'medium_large',
									false,
									array(
										'class' => 'pa-product-img',
									)
								);
							}
							?>
						</a>
						<div class="pa-product-body">
							<?php if ( $cat_label ) : ?>
								<p class="pa-product-cat"><?php echo esc_html( $cat_label ); ?></p>
							<?php endif; ?>
							<h3 class="pa-product-title"><a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $name ); ?></a></h3>
							<div class="pa-product-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
							<form class="pa-product-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
								<input type="hidden" name="quantity" value="1">
								<button type="submit" class="pa-product-btn" name="add-to-cart" value="<?php echo esc_attr( (string) $product_id ); ?>" aria-label="<?php echo esc_attr( sprintf( 'Ajouter %s au panier', $name ) ); ?>">Ajouter au panier</button>
							</form>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'pa_featured_products', 'paraatlas_featured_products_shortcode' );

/**
 * Promo banner: editorial highlight, no discount claims.
 *
 * @return string
 */
function paraatlas_promo_banner_shortcode() {
	$image_id    = (int) get_option( 'paraatlas_promo_image_id', 0 );
	$shop_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/boutique/' );
	$contact_url = home_url( '/contact/' );

	ob_start();
	?>
	<section class="pa-promo" aria-labelledby="pa-promo-title">
		<div class="pa-section-inner">
			<div class="pa-promo-card">
				<div class="pa-promo-copy">
					<p class="pa-section-eyebrow">Notre sélection</p>
					<h2 class="pa-promo-title" id="pa-promo-title">Des essentiels simples, pensés pour toute la famille.</h2>
					<p class="pa-promo-text">Hygiène, beauté, soleil ou bien-être : parcourez une sélection lisible de produits pour le visage, les cheveux, le corps et les plus petits. Commandez en ligne et réglez à la livraison.</p>
					<div class="pa-promo-actions">
						<a class="pa-btn" href="<?php echo esc_url( $shop_url ); ?>">Voir tous les produits</a>
						<a class="pa-btn pa-btn--ghost" href="<?php echo esc_url( $contact_url ); ?>">Nous contacter</a>
					</div>
				</div>
				<div class="pa-promo-media">
					<?php
					if ( $image_id ) {
						echo wp_get_attachment_image(
							$image_id,
							'large',
							false,
							array(
								'class' => 'pa-promo-img',
							)
						);
					}
					?>
				</div>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'pa_promo_banner', 'paraatlas_promo_banner_shortcode' );
