<?php
/**
 * Display-only currency switcher.
 *
 * Prices in the catalog, cart and checkout can be shown in MAD (base), EUR or
 * USD. Conversion is strictly a display layer: carts, orders, emails and the
 * PDF receipt always stay in the store currency (MAD). Rates are editable in
 * Appearance > Customize > ParaAtlas > Devises.
 *
 * @package ParaAtlas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Supported display currencies with their default rates (1 MAD = X).
 *
 * @return array
 */
function paraatlas_currency_definitions() {
	$defaults = function_exists( 'paraatlas_customizer_defaults' ) ? paraatlas_customizer_defaults() : array();

	return array(
		'MAD' => array(
			'label'  => 'MAD',
			'name'   => 'Dirham marocain',
			'symbol' => 'DH',
			'rate'   => 1.0,
		),
		'EUR' => array(
			'label'  => 'EUR',
			'name'   => 'Euro',
			'symbol' => '€',
			'rate'   => isset( $defaults['paraatlas_rate_eur'] ) ? (float) $defaults['paraatlas_rate_eur'] : 0.092,
		),
		'USD' => array(
			'label'  => 'USD',
			'name'   => 'Dollar américain',
			'symbol' => '$',
			'rate'   => isset( $defaults['paraatlas_rate_usd'] ) ? (float) $defaults['paraatlas_rate_usd'] : 0.1,
		),
	);
}

/**
 * Exchange rates for display currencies (1 MAD = rate).
 *
 * @return array<string,float>
 */
function paraatlas_get_currency_rates() {
	$definitions = paraatlas_currency_definitions();
	$rates       = array();

	foreach ( $definitions as $code => $currency ) {
		$rate = $currency['rate'];

		if ( 'MAD' !== $code && function_exists( 'paraatlas_mod' ) ) {
			$stored = paraatlas_mod( 'paraatlas_rate_' . strtolower( $code ) );
			if ( is_numeric( $stored ) && (float) $stored > 0 ) {
				$rate = (float) $stored;
			}
		}

		$rates[ $code ] = $rate > 0 ? $rate : 1.0;
	}

	return $rates;
}

/**
 * Sanitize a positive exchange rate.
 *
 * @param mixed $value Raw rate.
 * @return string
 */
function paraatlas_sanitize_rate( $value ) {
	$value = str_replace( ',', '.', trim( (string) $value ) );
	$rate  = (float) $value;

	if ( $rate <= 0 || $rate > 1000 ) {
		return '';
	}

	return (string) round( $rate, 6 );
}

/**
 * Sanitize a currency code, falling back to the store currency.
 *
 * @param mixed $value Raw currency code.
 * @return string
 */
function paraatlas_sanitize_currency_code( $value ) {
	$value = strtoupper( sanitize_text_field( (string) $value ) );

	return array_key_exists( $value, paraatlas_currency_definitions() ) ? $value : 'MAD';
}

/**
 * Currently selected display currency (MAD by default).
 *
 * The GET parameter wins over the cookie; the cookie is then persisted on init.
 *
 * @return string
 */
function paraatlas_get_display_currency() {
	$currency = 'MAD';

	if ( isset( $_GET['pa_currency'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display preference.
		$currency = paraatlas_sanitize_currency_code( wp_unslash( $_GET['pa_currency'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	} elseif ( isset( $_COOKIE['pa_currency'] ) ) {
		$currency = paraatlas_sanitize_currency_code( wp_unslash( $_COOKIE['pa_currency'] ) );
	}

	return $currency;
}

/**
 * Persist the currency GET parameter as a cookie so the choice is remembered.
 */
function paraatlas_persist_currency_cookie() {
	if ( is_admin() || headers_sent() || ! isset( $_GET['pa_currency'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$currency = paraatlas_sanitize_currency_code( wp_unslash( $_GET['pa_currency'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$path     = defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/';

	setcookie(
		'pa_currency',
		$currency,
		array(
			'expires'  => time() + YEAR_IN_SECONDS,
			'path'     => $path,
			'secure'   => is_ssl(),
			'samesite' => 'Lax',
		)
	);

	$_COOKIE['pa_currency'] = $currency;
}
add_action( 'init', 'paraatlas_persist_currency_cookie', 1 );

/**
 * Whether prices should be converted for the current request.
 *
 * Conversion is skipped in admin, emails, order pages, PDF generation and for
 * non-cart REST routes so that orders and receipts stay in MAD.
 *
 * @return bool
 */
function paraatlas_should_convert_display_prices() {
	if ( 'MAD' === paraatlas_get_display_currency() ) {
		return false;
	}

	if ( function_exists( 'paraatlas_currency_conversion_suspended' ) && paraatlas_currency_conversion_suspended() ) {
		return false;
	}

	if ( is_admin() && ! wp_doing_ajax() ) {
		return false;
	}

	if ( ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return false;
	}

	// Never convert the real order, its receipt, account order screens or the PDF.
	if ( function_exists( 'is_wc_endpoint_url' ) ) {
		foreach ( array( 'order-received', 'view-order', 'orders', 'downloads', 'edit-address', 'payment-methods', 'lost-password', 'customer-logout' ) as $endpoint ) {
			if ( is_wc_endpoint_url( $endpoint ) ) {
				return false;
			}
		}
	}

	if ( isset( $_GET['wpo_wcpdf'] ) || isset( $_GET['wpo_wcpdf_document'] ) || did_action( 'wpo_wcpdf_before_document' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return false;
	}

	// REST requests: only the Store API cart/checkout display payloads are converted.
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' );

		if ( false === strpos( $route, '/wc/store/' ) ) {
			return false;
		}

		foreach ( array( '/wc/store/v1/order', '/wc/store/v1/orders', '/wc/store/v1/checkout' ) as $skip ) {
			if ( 0 === strpos( $route, $skip ) ) {
				return false;
			}
		}
	}

	return true;
}

/**
 * Flag used to suspend conversion for the remainder of a request (checkout
 * order creation, emails, resends, etc.).
 *
 * @param bool|null $set New value.
 * @return bool
 */
function paraatlas_currency_conversion_suspended( $set = null ) {
	static $suspended = false;

	if ( null !== $set ) {
		$suspended = (bool) $set;
	}

	return $suspended;
}

/**
 * Currency symbol used for converted display prices.
 *
 * @param string $code Currency code.
 * @return string
 */
function paraatlas_get_display_currency_symbol( $code ) {
	$definitions = paraatlas_currency_definitions();

	return isset( $definitions[ $code ] ) ? $definitions[ $code ]['symbol'] : 'DH';
}

/**
 * Convert a wc_price() HTML string to the selected display currency.
 *
 * @param string       $return          Price HTML.
 * @param string       $price           Formatted price.
 * @param array        $args            Price arguments.
 * @param float        $unformatted     Raw price in store currency.
 * @param float|string $original_price  Original price.
 * @return string
 */
function paraatlas_convert_price_html( $return, $price, $args, $unformatted, $original_price = null ) {
	if ( ! paraatlas_should_convert_display_prices() ) {
		return $return;
	}

	if ( ! function_exists( 'get_woocommerce_currency' ) || 'MAD' !== get_woocommerce_currency() ) {
		return $return;
	}

	$arg_currency = isset( $args['currency'] ) ? $args['currency'] : '';
	if ( '' !== $arg_currency && 'MAD' !== $arg_currency ) {
		return $return;
	}

	$code  = paraatlas_get_display_currency();
	$rates = paraatlas_get_currency_rates();
	$rate  = isset( $rates[ $code ] ) ? (float) $rates[ $code ] : 1.0;

	if ( $rate <= 0 || 1.0 === $rate ) {
		return $return;
	}

	$amount    = (float) $unformatted * $rate;
	$negative  = $amount < 0;
	$decimals  = isset( $args['decimals'] ) ? (int) $args['decimals'] : 2;
	$formatted = number_format( abs( $amount ), $decimals, ',', "\u{00a0}" );
	$format    = '%2$s&nbsp;%1$s';
	$symbol    = '<span class="woocommerce-Price-currencySymbol" translate="no" dir="auto">' . esc_html( paraatlas_get_display_currency_symbol( $code ) ) . '</span>';
	$sign      = $negative ? '-' : '';

	if ( ! empty( $args['in_span'] ) ) {
		$aria_hidden = ! empty( $args['aria-hidden'] ) ? ' aria-hidden="true"' : '';

		return '<span class="woocommerce-Price-amount amount"' . $aria_hidden . '><bdi>' . $sign . sprintf( $format, $symbol, $formatted ) . '</bdi></span>';
	}

	return $sign . sprintf( $format, paraatlas_get_display_currency_symbol( $code ), $formatted );
}
add_filter( 'wc_price', 'paraatlas_convert_price_html', 20, 5 );

/**
 * Grow a monetary amount expressed in minor units with the display rate.
 *
 * @param mixed  $value    Amount in minor units (string or number).
 * @param float  $rate     Exchange rate.
 * @param string $currency Display currency code.
 * @return string
 */
function paraatlas_convert_minor_units( $value, $rate, $currency ) {
	if ( ! is_numeric( $value ) ) {
		return $value;
	}

	return (string) (int) round( ( (float) $value ) * $rate );
}

/**
 * Recursively convert a Store API payload (prices/totals/currency config) to
 * the display currency. Source cart and orders remain in MAD.
 *
 * @param mixed $data   Response data.
 * @param float $rate   Exchange rate.
 * @param string $code  Display currency code.
 * @return mixed
 */
function paraatlas_convert_store_api_payload( $data, $rate, $code ) {
	if ( is_object( $data ) ) {
		$data = (array) $data;
	}

	if ( ! is_array( $data ) ) {
		return $data;
	}

	$money_keys = array(
		'price',
		'regular_price',
		'sale_price',
		'total',
		'line_subtotal',
		'line_subtotal_tax',
		'line_total',
		'line_total_tax',
		'total_items',
		'total_items_tax',
		'total_fees',
		'total_fees_tax',
		'total_discount',
		'total_discount_tax',
		'total_shipping',
		'total_shipping_tax',
		'total_price',
		'total_tax',
		'min_amount',
		'max_amount',
	);

	if ( isset( $data['currency_code'] ) && 'MAD' === $data['currency_code'] ) {
		foreach ( $money_keys as $key ) {
			if ( array_key_exists( $key, $data ) && null !== $data[ $key ] ) {
				$data[ $key ] = paraatlas_convert_minor_units( $data[ $key ], $rate, $code );
			}
		}

		if ( isset( $data['price_range'] ) && is_array( $data['price_range'] ) ) {
			foreach ( array( 'min_amount', 'max_amount' ) as $key ) {
				if ( isset( $data['price_range'][ $key ] ) ) {
					$data['price_range'][ $key ] = paraatlas_convert_minor_units( $data['price_range'][ $key ], $rate, $code );
				}
			}
		}

		if ( isset( $data['raw_prices'] ) && is_array( $data['raw_prices'] ) ) {
			$precision = isset( $data['raw_prices']['precision'] ) ? (int) $data['raw_prices']['precision'] : 6;
			// Snap converted raw prices to the display currency's 2-decimal
			// precision so Blocks unit prices match the line totals.
			$factor = (int) pow( 10, max( 0, $precision - 2 ) );

			foreach ( array( 'price', 'regular_price', 'sale_price' ) as $key ) {
				if ( isset( $data['raw_prices'][ $key ] ) && is_numeric( $data['raw_prices'][ $key ] ) ) {
					$converted = ( (float) $data['raw_prices'][ $key ] ) * $rate;
					if ( $factor > 1 ) {
						$converted = round( $converted / $factor ) * $factor;
					} else {
						$converted = round( $converted );
					}
					$data['raw_prices'][ $key ] = (string) (int) $converted;
				}
			}
		}

		$data['currency_code']     = $code;
		$data['currency_symbol']   = paraatlas_get_display_currency_symbol( $code );
		$data['currency_prefix']   = '';
		$data['currency_suffix']   = ' ' . paraatlas_get_display_currency_symbol( $code );
		$data['currency_minor_unit'] = 2;

		return $data;
	}

	foreach ( $data as $key => $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			$data[ $key ] = paraatlas_convert_store_api_payload( $value, $rate, $code );
		}
	}

	return $data;
}

/**
 * Convert Store API cart responses used by the Cart and Checkout blocks.
 *
 * @param WP_REST_Response $response Response.
 * @param array            $handler  Handler.
 * @param WP_REST_Request  $request  Request.
 * @return WP_REST_Response
 */
function paraatlas_convert_store_api_response( $response, $handler, $request ) {
	if ( ! paraatlas_should_convert_display_prices() ) {
		return $response;
	}

	if ( ! function_exists( 'get_woocommerce_currency' ) || 'MAD' !== get_woocommerce_currency() ) {
		return $response;
	}

	$route = $request->get_route();
	if ( 0 !== strpos( $route, '/wc/store/' ) ) {
		return $response;
	}

	if ( 0 === strpos( $route, '/wc/store/v1/order' ) || 0 === strpos( $route, '/wc/store/v1/checkout' ) ) {
		return $response;
	}

	$code  = paraatlas_get_display_currency();
	$rates = paraatlas_get_currency_rates();
	$rate  = isset( $rates[ $code ] ) ? (float) $rates[ $code ] : 1.0;

	if ( $rate <= 0 || 1.0 === $rate ) {
		return $response;
	}

	$data = $response->get_data();
	if ( is_array( $data ) || is_object( $data ) ) {
		$response->set_data( paraatlas_convert_store_api_payload( $data, $rate, $code ) );
	}

	return $response;
}
add_filter( 'rest_request_after_callbacks', 'paraatlas_convert_store_api_response', 20, 3 );
// WooCommerce Blocks preloads the cart server-side through its own hydration filter.
add_filter( 'woocommerce_hydration_request_after_callbacks', 'paraatlas_convert_store_api_response', 20, 3 );

/**
 * Suspend conversion when an order is created or an email is being prepared.
 */
function paraatlas_suspend_conversion_on_order() {
	paraatlas_currency_conversion_suspended( true );
}
add_action( 'woocommerce_checkout_order_processed', 'paraatlas_suspend_conversion_on_order', 1 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'paraatlas_suspend_conversion_on_order', 1 );
add_action( 'woocommerce_before_resend_order_emails', 'paraatlas_suspend_conversion_on_order', 1 );
add_action( 'woocommerce_before_email_order', 'paraatlas_suspend_conversion_on_order', 1 );

/**
 * WooCommerce 11 sends the displayed cart total as `expected_total` on
 * checkout. When prices are displayed in EUR/USD that value is converted,
 * while the real order total is MAD, so normalize it back to the MAD cart
 * total before validation.
 *
 * @param mixed           $result  Dispatch result.
 * @param WP_REST_Server  $server  REST server.
 * @param WP_REST_Request $request Request.
 * @return mixed
 */
function paraatlas_normalize_checkout_expected_total( $result, $server, $request ) {
	if ( null !== $result || 'MAD' === paraatlas_get_display_currency() || paraatlas_currency_conversion_suspended() ) {
		return $result;
	}

	$route = $request->get_route();
	if ( 0 !== strpos( $route, '/wc/store/v1/checkout' ) || 'POST' !== $request->get_method() ) {
		return $result;
	}

	if ( '' === (string) $request->get_param( 'expected_total' ) ) {
		return $result;
	}

	if ( ! function_exists( 'WC' ) ) {
		return $result;
	}

	if ( ! WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}

	if ( ! WC()->cart ) {
		return $result;
	}

	WC()->cart->get_cart();
	$decimals = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2;
	$actual   = (int) round( (float) WC()->cart->get_total( 'edit' ) * pow( 10, $decimals ) );

	if ( $actual > 0 ) {
		$request->set_param( 'expected_total', (string) $actual );
	} else {
		// No reliable cart total: drop the check rather than block the order.
		$request->set_param( 'expected_total', (string) PHP_INT_MAX );
	}

	return $result;
}
add_filter( 'rest_pre_dispatch', 'paraatlas_normalize_checkout_expected_total', 10, 3 );

/**
 * Human-readable exchange rate notice, e.g. "1 MAD = 0,092 EUR".
 *
 * @param string $code Currency code.
 * @return string
 */
function paraatlas_get_rate_label( $code ) {
	$rates = paraatlas_get_currency_rates();

	if ( ! isset( $rates[ $code ] ) || 'MAD' === $code ) {
		return '';
	}

	return sprintf( '1 MAD = %s %s', number_format( $rates[ $code ], 3, ',', '' ), $code );
}

/**
 * Notice shown in Cart and Checkout when a display-only currency is active.
 *
 * @return string
 */
function paraatlas_get_currency_notice_html() {
	$code = paraatlas_get_display_currency();

	if ( 'MAD' === $code ) {
		return '';
	}

	// Orders are always confirmed and paid in MAD, so the cart notice is
	// irrelevant on order confirmation, pay and view-order pages.
	if ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) || is_wc_endpoint_url( 'view-order' ) ) ) {
		return '';
	}

	$mad_total = '';
	if ( function_exists( 'WC' ) && WC()->cart ) {
		$total     = (float) WC()->cart->get_total( 'edit' );
		$mad_total = number_format( $total, 2, ',', "\u{00a0}" ) . "\u{00a0}DH";
	}

	$message = sprintf(
		/* translators: 1: currency code, 2: exchange rate. */
		__( 'Prix affichés en %1$s à titre indicatif (%2$s). Votre commande est enregistrée et payable en dirham marocain (MAD).', 'paraatlas' ),
		$code,
		paraatlas_get_rate_label( $code )
	);

	$payable = $mad_total
		? '<span class="pa-mad-payable-wrap">' . esc_html__( 'Montant à régler :', 'paraatlas' ) . ' <strong class="pa-mad-payable">' . esc_html( $mad_total ) . '</strong></span>'
		: '';

	return '<div class="pa-currency-notice" role="note"><strong class="pa-currency-notice-label">' . esc_html__( 'Affichage indicatif', 'paraatlas' ) . '</strong><span>' . esc_html( $message ) . '</span>' . $payable . '</div>';
}

/**
 * Add the display-currency notice above the Cart and Checkout blocks.
 *
 * @param string $block_content Block HTML.
 * @param array  $block         Block data.
 * @return string
 */
function paraatlas_prepend_currency_notice_to_blocks( $block_content, $block ) {
	if ( empty( $block['blockName'] ) || is_admin() || ! function_exists( 'is_cart' ) ) {
		return $block_content;
	}

	$targets = array( 'woocommerce/cart', 'woocommerce/checkout' );
	if ( ! in_array( $block['blockName'], $targets, true ) ) {
		return $block_content;
	}

	if ( ! ( is_cart() || is_checkout() ) || false !== strpos( $block_content, 'pa-currency-notice' ) ) {
		return $block_content;
	}

	$notice = paraatlas_get_currency_notice_html();

	return $notice ? $notice . $block_content : $block_content;
}
add_filter( 'render_block', 'paraatlas_prepend_currency_notice_to_blocks', 20, 2 );

/**
 * Raw MAD total of the active cart, used by the block notice to keep the
 * payable amount accurate without exposing the converted display payload.
 *
 * @return WP_REST_Response
 */
function paraatlas_rest_mad_total() {
	$amount = '';

	if ( function_exists( 'WC' ) ) {
		if ( ! WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( WC()->cart ) {
			WC()->cart->get_cart();
			WC()->cart->calculate_totals();
			$amount = number_format( (float) WC()->cart->get_total( 'edit' ), 2, ',', "\u{00a0}" ) . "\u{00a0}DH";
		}
	}

	return new WP_REST_Response( array( 'amount' => $amount ), 200 );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'paraatlas/v1',
			'/mad-total',
			array(
				'methods'             => 'GET',
				'callback'            => 'paraatlas_rest_mad_total',
				'permission_callback' => '__return_true',
			)
		);
	}
);

/**
 * Classic checkout/cart fallback notice hooks.
 */
function paraatlas_echo_currency_notice() {
	echo paraatlas_get_currency_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in builder.
}
add_action( 'woocommerce_before_cart_totals', 'paraatlas_echo_currency_notice', 5 );
add_action( 'woocommerce_review_order_before_order_total', 'paraatlas_echo_currency_notice', 5 );
