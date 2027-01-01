<?php
/**
 * ParaAtlas WooCommerce integration for shop/category archives and single products.
 *
 * All custom output is added through WooCommerce hooks and filters so the
 * plugin templates remain untouched and native features keep working.
 *
 * @package ParaAtlas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current request is the shop or a product taxonomy archive.
 *
 * @return bool
 */
function paraatlas_is_shop_archive() {
	if ( ! function_exists( 'is_shop' ) ) {
		return false;
	}

	return is_shop() || is_product_taxonomy();
}

/**
 * Enqueue the WooCommerce stylesheet for shop, product, cart and checkout views.
 */
function paraatlas_enqueue_woocommerce_assets() {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return;
	}

	if ( ! ( is_shop() || is_product_taxonomy() || is_product() || is_cart() || is_checkout() ) ) {
		return;
	}

	$version = wp_get_theme()->get( 'Version' );

	wp_enqueue_style(
		'paraatlas-woocommerce',
		get_stylesheet_directory_uri() . '/assets/css/woocommerce.css',
		array( 'paraatlas-theme' ),
		$version
	);

	if ( paraatlas_is_shop_archive() ) {
		wp_enqueue_script(
			'paraatlas-shop',
			get_stylesheet_directory_uri() . '/assets/js/shop.js',
			array(),
			$version,
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'paraatlas_enqueue_woocommerce_assets', 30 );

/**
 * Register the WooCommerce hooks used on the shop, category and product pages.
 */
function paraatlas_register_woocommerce_hooks() {
	// Shared: replace the default breadcrumb with the ParaAtlas one.
	remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

	// Archives: hero, category pills and toolbar, which reuse the native controls.
	remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
	remove_action( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	add_filter( 'woocommerce_show_page_title', 'paraatlas_hide_shop_page_title' );
	add_action( 'woocommerce_before_main_content', 'paraatlas_shop_archive_open', 25 );
	add_action( 'woocommerce_after_main_content', 'paraatlas_shop_archive_close', 5 );
	add_action( 'woocommerce_before_shop_loop', 'paraatlas_shop_toolbar', 20 );

	// Product loop: reuse the Home product card markup and classes.
	remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
	remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
	remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
	remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
	remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
	remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	add_action( 'woocommerce_before_shop_loop_item', 'paraatlas_loop_card_open', 10 );
	add_action( 'woocommerce_after_shop_loop_item', 'paraatlas_loop_add_to_cart', 10 );
	add_action( 'woocommerce_after_shop_loop_item', 'paraatlas_loop_card_close', 20 );
	add_filter( 'woocommerce_post_class', 'paraatlas_loop_card_class', 10, 2 );
	add_filter( 'woocommerce_product_loop_start', 'paraatlas_loop_start_class' );
	add_filter( 'woocommerce_loop_add_to_cart_args', 'paraatlas_loop_fallback_button_class', 10, 2 );

	// Single product: two-column card, summary and reassurance.
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
	add_action( 'woocommerce_before_single_product', 'paraatlas_single_open', 5 );
	add_action( 'woocommerce_single_product_summary', 'paraatlas_single_category_eyebrow', 4 );
	add_action( 'woocommerce_single_product_summary', 'paraatlas_single_description', 20 );
	add_action( 'woocommerce_single_product_summary', 'paraatlas_single_assurance', 35 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
	add_action( 'woocommerce_after_single_product', 'woocommerce_upsell_display', 12 );
	add_action( 'woocommerce_after_single_product', 'woocommerce_output_related_products', 15 );
	add_action( 'woocommerce_after_single_product', 'paraatlas_single_close', 20 );
	add_filter( 'woocommerce_catalog_orderby_show_visual_label', '__return_true' );
	add_filter( 'woocommerce_related_products', 'paraatlas_fill_related_products', 10, 3 );
	add_filter( 'nav_menu_css_class', 'paraatlas_woo_menu_classes', 10, 2 );
	add_action( 'woocommerce_thankyou', 'paraatlas_order_received_receipt', 5 );
	// The custom receipt card replaces the default order-details table on the thank-you page.
	remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
	add_filter( 'wpo_wcpdf_myaccount_button_text', function( $text ) {
		return esc_html__( 'Télécharger mon reçu (PDF)', 'paraatlas' );
	} );
}
add_action( 'init', 'paraatlas_register_woocommerce_hooks', 20 );

/**
 * Display a receipt card on the order-received page.
 *
 * @param int $order_id Order ID.
 */
function paraatlas_order_received_receipt( $order_id ) {
	if ( ! $order_id ) {
		return;
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}

	$date_created = $order->get_date_created();
	$order_date   = $date_created ? date_i18n( 'j F Y', $date_created->getTimestamp() ) : '';
	$customer     = trim( (string) $order->get_formatted_billing_full_name() );
	$email        = $order->get_billing_email();
	$phone        = $order->get_billing_phone();
	$address      = $order->get_formatted_shipping_address();
	if ( empty( $address ) ) {
		$address = $order->get_formatted_billing_address();
	}

	// PDF download URL (order key is the credential for guests).
	$pdf_url = add_query_arg(
		array(
			'action'        => 'generate_wpo_wcpdf',
			'document_type' => 'invoice',
			'order_ids'     => $order_id,
			'access_key'    => $order->get_order_key(),
		),
		admin_url( 'admin-ajax.php' )
	);
	?>
	<div class="pa-receipt-card">
		<div class="pa-receipt-header">
			<div class="pa-receipt-brand">
				<span class="pa-receipt-logo" aria-hidden="true">
					<svg viewBox="0 0 40 40" width="44" height="44" focusable="false" aria-hidden="true">
						<rect width="40" height="40" rx="12" fill="#1f5c43"/>
						<path d="M20 9.5c6.3 4.2 9.4 8.7 9.4 13.4a9.4 9.4 0 0 1-18.8 0c0-4.7 3.1-9.2 9.4-13.4Z" fill="none" stroke="#ffffff" stroke-width="1.9" stroke-linejoin="round"/>
						<path d="M20 14.5v15.2M20 20.5c-2.7-1.8-4.8-4.1-6.2-6.9M20 24.5c2.7-1.8 4.8-4.1 6.2-6.9" fill="none" stroke="#ffffff" stroke-width="1.7" stroke-linecap="round"/>
					</svg>
				</span>
				<span class="pa-receipt-brand-name">ParaAtlas</span>
			</div>
			<div class="pa-receipt-title">
				<p class="pa-receipt-eyebrow"><?php echo esc_html__( 'Confirmation de commande', 'paraatlas' ); ?></p>
				<h2><?php echo esc_html__( 'Reçu de commande', 'paraatlas' ); ?></h2>
				<p class="pa-receipt-number"><?php echo esc_html( sprintf( __( 'Commande n° %s', 'paraatlas' ), $order->get_order_number() ) ); ?></p>
			</div>
		</div>

		<div class="pa-receipt-body">
			<div class="pa-receipt-meta">
				<div class="pa-receipt-meta-item">
					<span><?php echo esc_html__( 'Date', 'paraatlas' ); ?></span>
					<strong><?php echo esc_html( $order_date ); ?></strong>
				</div>
				<div class="pa-receipt-meta-item">
					<span><?php echo esc_html__( 'Statut', 'paraatlas' ); ?></span>
					<strong><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></strong>
				</div>
				<div class="pa-receipt-meta-item">
					<span><?php echo esc_html__( 'Paiement', 'paraatlas' ); ?></span>
					<strong><?php echo esc_html__( 'Paiement à la livraison', 'paraatlas' ); ?></strong>
				</div>
			</div>

			<div class="pa-receipt-customer">
				<h3><?php echo esc_html__( 'Informations client', 'paraatlas' ); ?></h3>
				<?php if ( '' !== $customer ) : ?>
					<p><strong><?php echo esc_html__( 'Nom :', 'paraatlas' ); ?></strong> <?php echo esc_html( $customer ); ?></p>
				<?php endif; ?>
				<?php if ( $email ) : ?>
					<p><strong><?php echo esc_html__( 'E-mail :', 'paraatlas' ); ?></strong> <?php echo esc_html( $email ); ?></p>
				<?php endif; ?>
				<?php if ( $phone ) : ?>
					<p><strong><?php echo esc_html__( 'Téléphone :', 'paraatlas' ); ?></strong> <?php echo esc_html( $phone ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $address ) ) : ?>
					<p><strong><?php echo esc_html__( 'Adresse :', 'paraatlas' ); ?></strong><br><?php echo wp_kses_post( $address ); ?></p>
				<?php endif; ?>
			</div>

			<div class="pa-receipt-products">
				<table>
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Produit', 'paraatlas' ); ?></th>
							<th class="pa-col-qty"><?php echo esc_html__( 'Quantité', 'paraatlas' ); ?></th>
							<th class="pa-col-price"><?php echo esc_html__( 'Total', 'paraatlas' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $order->get_items() as $item ) : ?>
							<?php
							$product = $item->get_product();
							$image   = $product ? $product->get_image(
								array( 56, 56 ),
								array(
									'class' => 'pa-receipt-product-img',
									'alt'   => $item->get_name(),
								)
							) : '';
							?>
							<tr>
								<td>
									<div class="pa-receipt-product">
										<?php if ( $image ) : ?>
											<span class="pa-receipt-product-media"><?php echo wp_kses_post( $image ); ?></span>
										<?php endif; ?>
										<span class="pa-receipt-product-name"><?php echo esc_html( $item->get_name() ); ?></span>
									</div>
								</td>
								<td class="pa-col-qty"><?php echo esc_html( $item->get_quantity() ); ?></td>
								<td class="pa-col-price"><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="pa-receipt-totals">
				<table>
					<tbody>
						<tr>
							<th><?php echo esc_html__( 'Sous-total', 'paraatlas' ); ?></th>
							<td><?php echo wp_kses_post( wc_price( (float) $order->get_subtotal() ) ); ?></td>
						</tr>
						<tr>
							<th><?php echo esc_html__( 'Livraison', 'paraatlas' ); ?></th>
							<td><?php echo wp_kses_post( wc_price( (float) $order->get_shipping_total() ) ); ?></td>
						</tr>
						<tr class="pa-receipt-total">
							<th><?php echo esc_html__( 'Total', 'paraatlas' ); ?></th>
							<td><?php echo wp_kses_post( wc_price( (float) $order->get_total() ) ); ?></td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<div class="pa-receipt-footer">
			<p class="pa-receipt-payment-note"><?php echo esc_html__( 'Paiement à la livraison', 'paraatlas' ); ?></p>
			<a href="<?php echo esc_url( $pdf_url ); ?>" class="pa-receipt-btn" target="_blank" rel="noopener"><?php echo esc_html__( 'Télécharger mon reçu (PDF)', 'paraatlas' ); ?></a>
		</div>
	</div>
	<?php
}

/**
 * Highlight the Boutique menu item on category and product pages.
 *
 * @param array    $classes Menu item classes.
 * @param WP_Post  $menu_item Menu item object.
 * @return array
 */
function paraatlas_woo_menu_classes( $classes, $menu_item ) {
	if ( ! function_exists( 'is_product_taxonomy' ) || ! ( is_product_taxonomy() || is_product() ) ) {
		return $classes;
	}

	if ( isset( $menu_item->object, $menu_item->object_id ) && 'page' === $menu_item->object && (int) $menu_item->object_id === (int) wc_get_page_id( 'shop' ) ) {
		$classes   = array_diff( $classes, array( 'current-menu-parent', 'current-menu-ancestor', 'current_page_parent', 'current_page_ancestor' ) );
		$classes[] = 'current-menu-item';
	}

	return $classes;
}

/**
 * Hide the default archive title: the custom hero provides the page heading.
 *
 * @param bool $show Whether to show the default title.
 * @return bool
 */
function paraatlas_hide_shop_page_title( $show ) {
	if ( paraatlas_is_shop_archive() ) {
		return false;
	}

	return $show;
}

/**
 * Print a ParaAtlas breadcrumb.
 *
 * @param array $items List of items with 'label' and 'url' keys.
 */
function paraatlas_breadcrumb( $items ) {
	if ( empty( $items ) ) {
		return;
	}

	$last = count( $items ) - 1;
	echo '<nav class="pa-breadcrumb" aria-label="Fil d’Ariane">';
	foreach ( $items as $index => $item ) {
		if ( $index > 0 ) {
			echo '<span class="pa-breadcrumb-sep" aria-hidden="true">/</span>';
		}

		if ( $index === $last || empty( $item['url'] ) ) {
			echo '<span class="pa-breadcrumb-current">' . esc_html( $item['label'] ) . '</span>';
		} else {
			echo '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['label'] ) . '</a>';
		}
	}
	echo '</nav>';
}

/**
 * Archive hero, filter pills and opening wrapper for the shop content.
 */
function paraatlas_shop_archive_open() {
	if ( ! paraatlas_is_shop_archive() ) {
		return;
	}

	$is_category = is_product_taxonomy();
	$term        = $is_category ? get_queried_object() : null;
	$shop_id     = wc_get_page_id( 'shop' );
	$title       = $is_category && $term instanceof WP_Term ? paraatlas_category_name( $term ) : wp_strip_all_tags( get_the_title( $shop_id ) );
	$title       = $title ? html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : 'Boutique';
	$eyebrow     = $is_category ? 'Boutique' : 'Nos produits';
	$intro       = '';

	if ( $is_category && $term instanceof WP_Term ) {
		$raw_intro = term_description( $term->term_id, $term->taxonomy );
		if ( '' !== trim( wp_strip_all_tags( $raw_intro ) ) ) {
			$intro = html_entity_decode( wp_strip_all_tags( $raw_intro ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
	} else {
		$intro = 'Six univers essentiels pour prendre soin de vous et de votre famille, au quotidien.';
	}

	?>
	<section class="pa-shop-hero" aria-labelledby="pa-shop-title">
		<div class="pa-shop-container">
			<p class="pa-shop-eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
			<h1 class="pa-shop-title" id="pa-shop-title"><?php echo esc_html( $title ); ?></h1>
			<?php if ( $intro ) : ?>
				<p class="pa-shop-intro"><?php echo esc_html( $intro ); ?></p>
			<?php endif; ?>
		</div>
	</section>
	<div class="pa-shop-main">
		<div class="pa-shop-container">
			<?php paraatlas_shop_filter_pills(); ?>
	<?php
}

/**
 * Close the shop content wrapper opened by paraatlas_shop_archive_open().
 */
function paraatlas_shop_archive_close() {
	if ( ! paraatlas_is_shop_archive() ) {
		return;
	}

	echo '</div></div>';
}

/**
 * Category filter pills for the shop and category archives.
 */
function paraatlas_shop_filter_pills() {
	$terms = function_exists( 'paraatlas_get_shop_categories' ) ? paraatlas_get_shop_categories() : array();

	if ( empty( $terms ) ) {
		return;
	}

	$shop_url   = wc_get_page_permalink( 'shop' );
	$current_id = is_product_category() ? get_queried_object_id() : 0;

	echo '<nav class="pa-shop-pills" aria-label="Catégories de produits">';

	printf(
		'<a class="pa-shop-pill%1$s" href="%2$s"%3$s>Tous les produits</a>',
		is_shop() ? ' is-active' : '',
		esc_url( $shop_url ),
		is_shop() ? ' aria-current="page"' : ''
	);

	foreach ( $terms as $term ) {
		$link = get_term_link( $term );

		if ( is_wp_error( $link ) ) {
			continue;
		}

		$active = ( (int) $term->term_id === (int) $current_id );

		printf(
			'<a class="pa-shop-pill%1$s" href="%2$s"%3$s>%4$s</a>',
			$active ? ' is-active' : '',
			esc_url( $link ),
			$active ? ' aria-current="page"' : '',
			esc_html( paraatlas_category_name( $term ) )
		);
	}

	echo '</nav>';
}

/**
 * Toolbar wrapping the native result count and sorting controls.
 */
function paraatlas_shop_toolbar() {
	if ( ! paraatlas_is_shop_archive() ) {
		return;
	}

	if ( function_exists( 'woocommerce_products_will_display' ) && ! woocommerce_products_will_display() ) {
		return;
	}

	echo '<div class="pa-shop-toolbar">';
	woocommerce_result_count();
	woocommerce_catalog_ordering();
	echo '</div>';
}

/**
 * Add the Home card class to each product in a loop.
 *
 * @param array      $classes Product post classes.
 * @param WC_Product $product Product object.
 * @return array
 */
function paraatlas_loop_card_class( $classes, $product ) {
	// On a single product page, only product loops (related/upsells) get the card class.
	if ( is_product() && ! wc_get_loop_prop( 'name' ) ) {
		return $classes;
	}

	$classes[] = 'pa-product-card';

	return $classes;
}

/**
 * Add the Home grid class to the product loop list.
 *
 * @param string $html Loop opening markup.
 * @return string
 */
function paraatlas_loop_start_class( $html ) {
	if ( false === strpos( $html, 'pa-product-grid' ) ) {
		$html = preg_replace( '/class="products\b/', 'class="products pa-product-grid', $html, 1 );
	}

	return $html;
}

/**
 * Open each product card with the same markup and classes as the Home page.
 */
function paraatlas_loop_card_open() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$product_id = $product->get_id();
	$name       = $product->get_name();
	$permalink  = $product->get_permalink();
	$image_id   = $product->get_image_id();
	$cat_names  = wc_get_product_terms( $product_id, 'product_cat', array( 'fields' => 'names' ) );
	$cat_label  = is_array( $cat_names ) && ! empty( $cat_names ) ? html_entity_decode( $cat_names[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
	?>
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
	<?php
}

/**
 * Add the add-to-cart form to a product card, matching the Home page.
 *
 * Simple, purchasable in-stock products use the Home form markup; other
 * product types keep WooCommerce's native button.
 */
function paraatlas_loop_add_to_cart() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
		$product_id = $product->get_id();
		$name       = $product->get_name();
		?>
		<form class="pa-product-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
			<input type="hidden" name="quantity" value="1">
			<button type="submit" class="pa-product-btn" name="add-to-cart" value="<?php echo esc_attr( (string) $product_id ); ?>" aria-label="<?php echo esc_attr( sprintf( 'Ajouter %s au panier', $name ) ); ?>">Ajouter au panier</button>
		</form>
		<?php
		return;
	}

	woocommerce_template_loop_add_to_cart();
}

/**
 * Close the product card body opened by paraatlas_loop_card_open().
 */
function paraatlas_loop_card_close() {
	echo '</div>';
}

/**
 * Keep the styled button class for product types using the native loop button.
 *
 * @param array      $args    Button arguments.
 * @param WC_Product $product Product object.
 * @return array
 */
function paraatlas_loop_fallback_button_class( $args, $product ) {
	$args['class'] = isset( $args['class'] ) ? trim( $args['class'] . ' pa-product-btn' ) : 'pa-product-btn';

	return $args;
}

/**
 * Open the single product wrapper and print the breadcrumb.
 */
function paraatlas_single_open() {
	if ( ! is_product() || post_password_required() ) {
		return;
	}

	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$shop_url = wc_get_page_permalink( 'shop' );
	$crumbs   = array(
		array(
			'label' => 'Accueil',
			'url'   => home_url( '/' ),
		),
		array(
			'label' => 'Boutique',
			'url'   => $shop_url,
		),
	);

	$terms = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'orderby' => 'term_id' ) );

	if ( is_array( $terms ) && ! empty( $terms ) && $terms[0] instanceof WP_Term ) {
		$term_link = get_term_link( $terms[0] );

		if ( ! is_wp_error( $term_link ) ) {
			$crumbs[] = array(
				'label' => html_entity_decode( $terms[0]->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'url'   => $term_link,
			);
		}
	}

	$crumbs[] = array(
		'label' => $product->get_name(),
		'url'   => '',
	);
	?>
	<div class="pa-single-wrap">
		<div class="pa-shop-container">
			<?php paraatlas_breadcrumb( $crumbs ); ?>
	<?php
}

/**
 * Close the single product wrapper opened by paraatlas_single_open().
 */
function paraatlas_single_close() {
	if ( ! is_product() || post_password_required() ) {
		return;
	}

	echo '</div></div>';
}

/**
 * Category eyebrow shown above the single product title.
 */
function paraatlas_single_category_eyebrow() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$terms = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'orderby' => 'term_id' ) );

	if ( ! is_array( $terms ) || empty( $terms ) ) {
		return;
	}

	$links = array();

	foreach ( $terms as $term ) {
		if ( ! $term instanceof WP_Term ) {
			continue;
		}

		$link = get_term_link( $term );

		if ( is_wp_error( $link ) ) {
			continue;
		}

		$links[] = '<a href="' . esc_url( $link ) . '" rel="tag">' . esc_html( html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) . '</a>';
	}

	if ( ! empty( $links ) ) {
		echo '<p class="pa-single-cat">' . wp_kses_post( implode( '<span aria-hidden="true">, </span>', $links ) ) . '</p>';
	}
}

/**
 * Single product description inside the summary column.
 */
function paraatlas_single_description() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$short       = $product->get_short_description();
	$description = $product->get_description();
	$content     = '' !== trim( wp_strip_all_tags( $short ) ) ? $short : $description;

	if ( '' === trim( wp_strip_all_tags( $content ) ) ) {
		return;
	}

	echo '<div class="pa-single-desc">' . wp_kses_post( wpautop( $content ) ) . '</div>';
}

/**
 * Delivery and payment reassurance cards on the single product page.
 */
function paraatlas_single_assurance() {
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
	);
	?>
	<div class="pa-single-assurance">
		<?php foreach ( $items as $item ) : ?>
			<div class="pa-single-assurance-item">
				<span class="pa-single-assurance-icon" aria-hidden="true"><?php echo $item['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<div class="pa-single-assurance-copy">
					<p class="pa-single-assurance-title"><?php echo esc_html( $item['title'] ); ?></p>
					<p class="pa-single-assurance-text"><?php echo esc_html( $item['text'] ); ?></p>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Fill the related products list to four items using real published products.
 *
 * Each category currently holds two products, so WooCommerce only returns one
 * related item. Remaining slots are completed with other visible products.
 *
 * @param array $related_posts Related product IDs.
 * @param int   $product_id    Current product ID.
 * @param array $args          Related query arguments.
 * @return array
 */
function paraatlas_fill_related_products( $related_posts, $product_id, $args ) {
	$args          = is_array( $args ) ? $args : array();
	$limit         = isset( $args['limit'] ) ? (int) $args['limit'] : 4;
	$related_posts = array_values( array_unique( array_map( 'intval', (array) $related_posts ) ) );

	if ( $limit <= 0 || count( $related_posts ) >= $limit ) {
		return $related_posts;
	}

	$exclude = isset( $args['excluded_ids'] ) ? array_map( 'intval', (array) $args['excluded_ids'] ) : array();
	$exclude = array_values( array_unique( array_merge( $exclude, array( (int) $product_id ), $related_posts ) ) );

	$candidates = get_posts(
		array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit + 8,
			'post__not_in'        => $exclude,
			'fields'              => 'ids',
			'orderby'             => array(
				'menu_order' => 'ASC',
				'ID'         => 'ASC',
			),
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);

	foreach ( $candidates as $candidate_id ) {
		if ( count( $related_posts ) >= $limit ) {
			break;
		}

		$candidate = wc_get_product( $candidate_id );

		if ( $candidate && $candidate->is_visible() ) {
			$related_posts[] = (int) $candidate_id;
		}
	}

	return $related_posts;
}
