<?php if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly ?>

<?php do_action( 'wpo_wcpdf_before_document', $this->get_type(), $this->order, $this ); ?>

<table class="head container">
	<tr>
		<td class="header">
			<img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA0MCA0MCIgd2lkdGg9IjgwIiBoZWlnaHQ9IjgwIj48cmVjdCB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHJ4PSIxMiIgZmlsbD0iIzFmNWM0MyIvPjxwYXRoIGQ9Ik0yMCA5LjVjNi4zIDQuMiA5LjQgOC43IDkuNCAxMy40YTkuNCA5LjQgMCAwIDEtMTguOCAwYzAtNC43IDMuMS05LjIgOS40LTEzLjRaIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMS45IiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PHBhdGggZD0iTTIwIDE0LjV2MTUuMk0yMCAyMC41Yy0yLjctMS44LTQuOC00LjEtNi4yLTYuOU0yMCAyNC41YzIuNy0xLjggNC44LTQuMSA2LjItNi45IiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMS43IiBzdHJva2UtbGluZWNhcD0icm91bmQiLz48L3N2Zz4=" alt="ParaAtlas" width="80" height="80">
		</td>
		<td class="shop-info">
			<h3><?php bloginfo('name'); ?></h3>
			<div class="shop-address"><?php echo esc_html__( '[Adresse à compléter]', 'paraatlas' ); ?></div>
			<div class="shop-phone-number"><?php echo esc_html__( '[Téléphone à compléter]', 'paraatlas' ); ?></div>
		</td>
	</tr>
</table>

<h1 class="document-type-label"><?php echo esc_html__( 'Reçu de commande', 'paraatlas' ); ?></h1>

<table class="order-data-addresses">
	<tr>
		<td class="address billing-address">
			<h3><?php echo esc_html__( 'Facturation', 'paraatlas' ); ?></h3>
			<p><?php $this->billing_address(); ?></p>
		</td>
		<td class="address shipping-address">
			<?php if ( $this->show_shipping_address() ) : ?>
				<h3><?php echo esc_html__( 'Expédition', 'paraatlas' ); ?></h3>
				<p><?php $this->shipping_address(); ?></p>
			<?php endif; ?>
		</td>
		<td class="order-data">
			<table>
				<tr class="order-number">
					<th><?php echo esc_html__( 'Commande n°', 'paraatlas' ); ?></th>
					<td><?php $this->order_number(); ?></td>
				</tr>
				<tr class="order-date">
					<th><?php echo esc_html__( 'Date', 'paraatlas' ); ?></th>
					<td><?php echo esc_html( date_i18n( 'j F Y', $this->order->get_date_created()->getTimestamp() ) ); ?></td>
				</tr>
				<tr class="payment-method">
					<th><?php echo esc_html__( 'Mode de paiement', 'paraatlas' ); ?></th>
					<td><?php echo esc_html__( 'Paiement à la livraison', 'paraatlas' ); ?></td>
				</tr>
			</table>
		</td>
	</tr>
</table>

<table class="order-details">
	<thead>
		<tr>
			<th class="product"><?php echo esc_html__( 'Produit', 'paraatlas' ); ?></th>
			<th class="quantity"><?php echo esc_html__( 'Quantité', 'paraatlas' ); ?></th>
			<th class="price"><?php echo esc_html__( 'Prix', 'paraatlas' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $this->get_order_items() as $item_id => $item ) : ?>
			<tr>
				<td class="product">
					<table class="product-item">
						<tr>
							<?php if ( ! empty( $item['thumbnail'] ) ) : ?>
								<td class="product-thumb"><?php echo wp_kses_post( $item['thumbnail'] ); ?></td>
							<?php endif; ?>
							<td class="product-details">
								<span class="product-name"><?php echo wp_kses_post( $item['name'] ); ?></span>
								<?php if ( ! empty( $item['meta'] ) ) : ?>
									<div class="item-meta"><?php echo wp_kses_post( $item['meta'] ); ?></div>
								<?php endif; ?>
							</td>
						</tr>
					</table>
				</td>
				<td class="quantity"><?php echo wp_kses_post( $item['quantity'] ); ?></td>
				<td class="price"><?php echo wpo_ips_kses_price( $item['order_price'] ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>

<?php
		$woocommerce_totals = $this->get_woocommerce_totals();
		$has_shipping       = false;

		foreach ( $woocommerce_totals as $key => $total ) {
			if ( false !== strpos( $key, 'shipping' ) ) {
				$has_shipping = true;
				break;
			}
		}

		if ( ! $has_shipping ) {
			$totals_with_shipping = array();

			foreach ( $woocommerce_totals as $key => $total ) {
				$totals_with_shipping[ $key ] = $total;

				if ( 'cart_subtotal' === $key ) {
					$totals_with_shipping['shipping'] = array(
						'label' => __( 'Livraison', 'paraatlas' ),
						'value' => wc_price( (float) $this->order->get_shipping_total() ),
					);
				}
			}

			$woocommerce_totals = $totals_with_shipping;
		}
		?>
<table class="notes-totals">
	<tbody>
		<tr class="no-borders">
			<td class="no-borders notes-cell"></td>
			<td class="no-borders totals-cell">
				<table class="totals">
					<tfoot>
						<?php foreach ( $woocommerce_totals as $key => $total ) : ?>
							<?php if ( 'payment_method' === $key ) : ?>
								<?php continue; ?>
							<?php endif; ?>
							<tr class="<?php echo esc_attr( $key ); ?>">
								<th class="description"><?php echo esc_html( $total['label'] ); ?></th>
								<td class="price"><span class="totals-price"><?php echo wpo_ips_kses_price( $total['value'] ); ?></span></td>
							</tr>
						<?php endforeach; ?>
					</tfoot>
				</table>
			</td>
		</tr>
	</tbody>
</table>

<?php do_action( 'wpo_wcpdf_after_document', $this->get_type(), $this->order, $this ); ?>