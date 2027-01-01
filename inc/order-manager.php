<?php
/**
 * Order management for the "Gestionnaire de commandes" role.
 *
 * Restricts the role to WooCommerce orders, adds a phone-friendly orders list
 * with useful columns/quick actions, and provides clear French workflow
 * statuses with stock handling.
 *
 * @package ParaAtlas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const PARAATLAS_ORDER_MANAGER_ROLE          = 'paraatlas_order_manager';
const PARAATLAS_ORDER_MANAGER_ROLE_VERSION  = '1.0.0';

/**
 * Whether the given (or current) user is an order manager without admin rights.
 *
 * @param int|WP_User|null $user User ID or object. Defaults to current user.
 * @return bool
 */
function paraatlas_is_order_manager( $user = null ) {
	if ( null === $user ) {
		if ( ! function_exists( 'wp_get_current_user' ) ) {
			return false;
		}
		$user = wp_get_current_user();
	} elseif ( is_numeric( $user ) ) {
		$user = get_userdata( (int) $user );
	}

	if ( ! $user instanceof WP_User || ! $user->exists() ) {
		return false;
	}

	if ( ! in_array( PARAATLAS_ORDER_MANAGER_ROLE, (array) $user->roles, true ) ) {
		return false;
	}

	// Administrators keep full access even if they happen to have this role.
	if ( user_can( $user, 'manage_options' ) ) {
		return false;
	}

	return true;
}

/**
 * Register/refresh the order manager role.
 */
function paraatlas_register_order_manager_role() {
	$role = get_role( PARAATLAS_ORDER_MANAGER_ROLE );

	if ( $role && PARAATLAS_ORDER_MANAGER_ROLE_VERSION === get_option( 'paraatlas_order_manager_role_version' ) ) {
		return;
	}

	$capabilities = array(
		'read'                           => true,
		'edit_shop_order'                => true,
		'edit_shop_orders'               => true,
		'edit_others_shop_orders'        => true,
		'edit_private_shop_orders'       => true,
		'edit_published_shop_orders'     => true,
		'read_shop_order'                => true,
		'read_private_shop_orders'       => true,
	);

	if ( ! $role ) {
		add_role( PARAATLAS_ORDER_MANAGER_ROLE, 'Gestionnaire de commandes', $capabilities );
	} else {
		foreach ( array_keys( $role->capabilities ) as $cap ) {
			$role->remove_cap( $cap );
		}
		foreach ( $capabilities as $cap => $grant ) {
			$role->add_cap( $cap, $grant );
		}
	}

	update_option( 'paraatlas_order_manager_role_version', PARAATLAS_ORDER_MANAGER_ROLE_VERSION, false );
}
add_action( 'after_setup_theme', 'paraatlas_register_order_manager_role' );

/**
 * Main workflow statuses (without the wc- prefix) and their French labels.
 *
 * @return array<string,string>
 */
function paraatlas_order_manager_workflow_statuses() {
	return array(
		'pending'       => __( 'Nouvelle', 'paraatlas' ),
		'processing'    => __( 'Confirmée', 'paraatlas' ),
		'en-livraison'  => __( 'En livraison', 'paraatlas' ),
		'completed'     => __( 'Livrée', 'paraatlas' ),
		'cancelled'     => __( 'Annulée', 'paraatlas' ),
		'retour'        => __( 'Retour', 'paraatlas' ),
	);
}

/**
 * Register the custom workflow order statuses.
 */
function paraatlas_register_order_manager_statuses() {
	$custom = array(
		'wc-en-livraison' => __( 'En livraison', 'paraatlas' ),
		'wc-retour'       => __( 'Retour', 'paraatlas' ),
	);

	foreach ( $custom as $status => $label ) {
		register_post_status(
			$status,
			array(
				'label'                     => $label,
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders */
				'label_count'               => _n_noop( $label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>', 'paraatlas' ),
			)
		);
	}
}
add_action( 'init', 'paraatlas_register_order_manager_statuses', 10 );

/**
 * Give the workflow statuses clear French labels and keep them in a sensible order.
 *
 * @param array<string,string> $statuses Order statuses keyed by wc-* slug.
 * @return array<string,string>
 */
function paraatlas_filter_order_status_labels( $statuses ) {
	$labels = array(
		'wc-pending'      => __( 'Nouvelle', 'paraatlas' ),
		'wc-processing'   => __( 'Confirmée', 'paraatlas' ),
		'wc-en-livraison' => __( 'En livraison', 'paraatlas' ),
		'wc-completed'    => __( 'Livrée', 'paraatlas' ),
		'wc-cancelled'    => __( 'Annulée', 'paraatlas' ),
		'wc-retour'       => __( 'Retour', 'paraatlas' ),
	);

	foreach ( $labels as $key => $label ) {
		if ( isset( $statuses[ $key ] ) || in_array( $key, array( 'wc-en-livraison', 'wc-retour' ), true ) ) {
			$statuses[ $key ] = $label;
		}
	}

	// Employees cannot issue refunds, so do not offer the refunded status to them.
	if ( paraatlas_is_order_manager() ) {
		unset( $statuses['wc-refunded'] );
	}

	$ordered  = array();
	$priority = array(
		'wc-pending',
		'wc-processing',
		'wc-en-livraison',
		'wc-on-hold',
		'wc-completed',
		'wc-cancelled',
		'wc-retour',
		'wc-refunded',
		'wc-failed',
		'wc-checkout-draft',
	);

	foreach ( $priority as $key ) {
		if ( isset( $statuses[ $key ] ) ) {
			$ordered[ $key ] = $statuses[ $key ];
		}
	}

	foreach ( $statuses as $key => $label ) {
		if ( ! isset( $ordered[ $key ] ) ) {
			$ordered[ $key ] = $label;
		}
	}

	return $ordered;
}
add_filter( 'wc_order_statuses', 'paraatlas_filter_order_status_labels', 20 );

/**
 * Keep stock in sync with the order workflow.
 *
 * Stock is reserved as soon as an order is placed ("Nouvelle" / pending), and
 * restored when the order is cancelled ("Annulée") or returned ("Retour").
 * WooCommerce's stock helpers are idempotent and use the _order_stock_reduced
 * flag and per-item _reduced_stock meta, so repeated status changes until the
 * stock is restored never reduce it twice.
 */
function paraatlas_order_manager_stock_hooks() {
	if ( function_exists( 'wc_maybe_reduce_stock_levels' ) ) {
		// Pending means "stock reserved" in this workflow. WooCommerce's default
		// pending handler restores stock; replace it with the reduction handler.
		remove_action( 'woocommerce_order_status_pending', 'wc_maybe_increase_stock_levels' );
		add_action( 'woocommerce_order_status_pending', 'wc_maybe_reduce_stock_levels' );
		add_action( 'woocommerce_order_status_en-livraison', 'wc_maybe_reduce_stock_levels' );
	}

	if ( function_exists( 'wc_maybe_increase_stock_levels' ) ) {
		add_action( 'woocommerce_order_status_retour', 'wc_maybe_increase_stock_levels' );
	}

	// A brand new order can be saved directly as pending without a status
	// transition firing, so reduce once the checkout order exists (before payment).
	add_action( 'woocommerce_checkout_order_processed', 'paraatlas_reduce_stock_for_pending_checkout_order', 20, 1 );
	add_action( 'woocommerce_store_api_checkout_order_processed', 'paraatlas_reduce_stock_for_pending_checkout_order', 20, 1 );
}
add_action( 'init', 'paraatlas_order_manager_stock_hooks', 20 );

/**
 * Reserve stock for a newly placed order that is still "Nouvelle" (pending).
 *
 * @param int|WC_Order $order Order ID or object passed by the checkout hook.
 */
function paraatlas_reduce_stock_for_pending_checkout_order( $order ) {
	if ( is_numeric( $order ) ) {
		$order = wc_get_order( (int) $order );
	}

	if ( ! $order instanceof WC_Order || ! $order->has_status( 'pending' ) ) {
		return;
	}

	wc_maybe_reduce_stock_levels( $order->get_id() );
}

/**
 * New cash-on-delivery orders start as "Nouvelle" until an employee confirms them.
 *
 * @return string
 */
function paraatlas_cod_new_order_status() {
	return 'pending';
}
add_filter( 'woocommerce_cod_process_payment_order_status', 'paraatlas_cod_new_order_status', 20 );

/**
 * Whether the current request is an order-manager admin AJAX request.
 *
 * @return bool
 */
function paraatlas_is_order_manager_ajax_request() {
	return function_exists( 'wp_doing_ajax' ) && wp_doing_ajax();
}

/**
 * AJAX actions the order manager role may use inside wp-admin.
 *
 * @return string[]
 */
function paraatlas_order_manager_allowed_ajax_actions() {
	return array(
		'heartbeat',
		'rest-nonce',
		'generate_wpo_wcpdf',
		'woocommerce_mark_order_status',
		'woocommerce_get_order_details',
		'woocommerce_add_order_note',
		'woocommerce_get_order_notes',
		'woocommerce_delete_order_note',
		'woocommerce_save_order_items',
		'woocommerce_load_order_items',
		'woocommerce_add_order_item',
		'woocommerce_remove_order_item',
		'woocommerce_add_order_fee',
		'woocommerce_add_order_shipping',
		'woocommerce_add_order_tax',
		'woocommerce_remove_order_tax',
		'woocommerce_add_coupon_discount',
		'woocommerce_remove_order_coupon',
		'woocommerce_calc_line_taxes',
		'woocommerce_get_customer_details',
		'woocommerce_json_search_customers',
		'woocommerce_json_search_products',
		'woocommerce_json_search_products_and_variations',
	);
}

/**
 * Allow the order manager role into wp-admin.
 *
 * WooCommerce normally redirects users without edit_posts/manage_woocommerce to
 * My Account; the order manager has its own explicit allowlist guard instead.
 *
 * @param bool $prevent Whether to prevent admin access.
 * @return bool
 */
function paraatlas_order_manager_allow_admin_access( $prevent ) {
	if ( paraatlas_is_order_manager() ) {
		return false;
	}

	return $prevent;
}
add_filter( 'woocommerce_prevent_admin_access', 'paraatlas_order_manager_allow_admin_access', 20 );

/**
 * Stop the request with a 403 for an order manager.
 *
 * @param string $message Optional message.
 */
function paraatlas_order_manager_deny( $message = '' ) {
	if ( '' === $message ) {
		$message = __( 'Accès refusé : votre rôle est limité à la gestion des commandes.', 'paraatlas' );
	}

	wp_die(
		esc_html( $message ),
		esc_html__( 'Accès refusé', 'paraatlas' ),
		array(
			'response'  => 403,
			'back_link' => true,
		)
	);
}

/**
 * Block everything in wp-admin except the orders list/edit screens, own profile,
 * and a strict allowlist of order-related AJAX actions.
 */
function paraatlas_guard_order_manager_admin() {
	if ( ! paraatlas_is_order_manager() ) {
		return;
	}

	if ( paraatlas_is_order_manager_ajax_request() ) {
		$action = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( ! in_array( $action, paraatlas_order_manager_allowed_ajax_actions(), true ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Accès refusé : action non autorisée pour votre rôle.', 'paraatlas' ),
				),
				403
			);
		}

		return;
	}

	global $pagenow;

	$pagenow = isset( $pagenow ) ? $pagenow : '';
	$page    = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

	// Allow the employee to edit their own profile/password.
	if ( 'profile.php' === $pagenow ) {
		return;
	}

	// Direct dashboard access goes straight to orders.
	if ( 'index.php' === $pagenow ) {
		wp_safe_redirect( admin_url( 'admin.php?page=wc-orders' ) );
		exit;
	}

	if ( 'admin.php' === $pagenow && 'wc-orders' === $page ) {
		$action = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';

		// No creating orders without the publish capability and never trash/delete.
		if ( in_array( $action, array( 'new', 'trash', 'delete', 'untrash', 'delete_all' ), true ) ) {
			paraatlas_order_manager_deny();
		}

		foreach ( array( 'action', 'action2' ) as $request_key ) {
			$value = isset( $_REQUEST[ $request_key ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $request_key ] ) ) : '';
			if ( in_array( $value, array( 'trash', 'delete', 'untrash', 'delete_all', 'remove_personal_data', 'mark_refunded' ), true ) ) {
				paraatlas_order_manager_deny();
			}
		}

		if ( ! empty( $_REQUEST['delete_all'] ) ) {
			paraatlas_order_manager_deny();
		}

		// The quick status action may not set the refunded status.
		if ( isset( $_GET['status'] ) && 'refunded' === sanitize_text_field( wp_unslash( $_GET['status'] ) ) ) {
			paraatlas_order_manager_deny();
		}

		if ( 'edit' === $action ) {
			$order_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
			$order    = $order_id ? wc_get_order( $order_id ) : false;

			if ( ! $order || 'shop_order' !== $order->get_type() || 'trash' === $order->get_status() ) {
				paraatlas_order_manager_deny();
			}

			// Refusing a status change to "refunded" via the edit form.
			if ( isset( $_POST['order_status'] ) ) {
				$posted_status = sanitize_text_field( wp_unslash( $_POST['order_status'] ) );
				if ( in_array( $posted_status, array( 'wc-refunded', 'refunded' ), true ) ) {
					paraatlas_order_manager_deny();
				}
			}
		}

		return;
	}

	// Any other admin screen (products, settings, plugins, users, theme,
	// Elementor, EMCP, MCP, tools, media, comments, customizer, etc.) is denied.
	paraatlas_order_manager_deny();
}
add_action( 'admin_init', 'paraatlas_guard_order_manager_admin', 1 );

/**
 * Send order managers straight to Commandes after login.
 *
 * @param string           $redirect_to           Redirect destination.
 * @param string           $requested_redirect_to Requested destination.
 * @param WP_User|WP_Error $user                  Logged in user.
 * @return string
 */
function paraatlas_order_manager_login_redirect( $redirect_to, $requested_redirect_to, $user ) {
	if ( $user instanceof WP_User && paraatlas_is_order_manager( $user ) ) {
		return admin_url( 'admin.php?page=wc-orders' );
	}

	return $redirect_to;
}
add_filter( 'login_redirect', 'paraatlas_order_manager_login_redirect', 20, 3 );

/**
 * Keep only the Commandes menu for the order manager role.
 */
function paraatlas_order_manager_admin_menu() {
	if ( ! paraatlas_is_order_manager() ) {
		return;
	}

	global $menu, $submenu, $pagenow;

	$requested_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

	// Deny unknown admin.php pages here (before WordPress turns them into a 404),
	// so direct URLs are consistently refused with a 403.
	if ( 'admin.php' === $pagenow && '' !== $requested_page && 'wc-orders' !== $requested_page ) {
		paraatlas_order_manager_deny();
	}

	if ( is_array( $menu ) ) {
		foreach ( $menu as $index => $item ) {
			if ( ! is_array( $item ) || ! isset( $item[2] ) ) {
				continue;
			}

			if ( 'woocommerce' === $item[2] ) {
				$menu[ $index ][0] = __( 'Commandes', 'paraatlas' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				$menu[ $index ][6] = 'dashicons-cart'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				continue;
			}

			unset( $menu[ $index ] );
		}
	}

	if ( isset( $submenu['woocommerce'] ) && is_array( $submenu['woocommerce'] ) ) {
		foreach ( $submenu['woocommerce'] as $index => $item ) {
			if ( isset( $item[2] ) && 'wc-orders' === $item[2] ) {
				$submenu['woocommerce'][ $index ][0] = __( 'Toutes les commandes', 'paraatlas' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				continue;
			}

			unset( $submenu['woocommerce'][ $index ] );
		}
	}
}
add_action( 'admin_menu', 'paraatlas_order_manager_admin_menu', 99999 );

/**
 * Strip the admin bar down to the account/logout controls for order managers.
 *
 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
 */
function paraatlas_order_manager_admin_bar( $wp_admin_bar ) {
	if ( ! paraatlas_is_order_manager() ) {
		return;
	}

	$allowed = array( 'my-account', 'user-actions', 'logout', 'menu-toggle' );
	$nodes   = $wp_admin_bar->get_nodes();

	if ( ! $nodes ) {
		return;
	}

	foreach ( $nodes as $node ) {
		if ( isset( $node->id ) && ! in_array( $node->id, $allowed, true ) ) {
			$wp_admin_bar->remove_node( $node->id );
		}
	}
}
add_action( 'admin_bar_menu', 'paraatlas_order_manager_admin_bar', 99999 );

/**
 * Block sensitive REST namespaces for the order manager role.
 *
 * @param mixed           $result  Response to replace.
 * @param WP_REST_Server  $server  REST server.
 * @param WP_REST_Request $request Request.
 * @return mixed
 */
function paraatlas_order_manager_rest_guard( $result, $server, $request ) {
	if ( ! paraatlas_is_order_manager() ) {
		return $result;
	}

	$route   = $request->get_route();
	$blocked = array(
		'#^/wp/v2/(users|plugins|themes|settings|templates|template-parts|global-styles|menus|menu-items|menu-locations|widgets|sidebars|block-types|block-patterns|pattern-directory|font-families|font-faces|navigation|navigation-fallbacks|block-renderer)#i',
		'#^/(wc/(v3|admin|analytics)|wc-admin|wc-analytics)#i',
		'#^/(elementor|elementor-pro|emcp|mcp)#i',
		'#mcp#i',
	);

	foreach ( $blocked as $pattern ) {
		if ( preg_match( $pattern, $route ) ) {
			return new WP_Error(
				'paraatlas_order_manager_forbidden',
				__( 'Accès refusé : ressource non autorisée pour votre rôle.', 'paraatlas' ),
				array( 'status' => 403 )
			);
		}
	}

	return $result;
}
add_filter( 'rest_pre_dispatch', 'paraatlas_order_manager_rest_guard', 10, 3 );

/**
 * Make sure the refunds UI is never rendered for order managers.
 *
 * @param bool $should_render Whether to render refunds UI.
 * @return bool
 */
function paraatlas_order_manager_hide_refunds_ui( $should_render ) {
	if ( paraatlas_is_order_manager() ) {
		return false;
	}

	return $should_render;
}
add_filter( 'woocommerce_admin_order_should_render_refunds', 'paraatlas_order_manager_hide_refunds_ui' );

/**
 * Remove refund/delete actions from the order actions dropdown as a second layer.
 *
 * @param array    $actions Available order actions.
 * @param WC_Order $order   Order object.
 * @return array
 */
function paraatlas_order_manager_order_actions( $actions, $order ) {
	if ( ! paraatlas_is_order_manager() ) {
		return $actions;
	}

	foreach ( array_keys( $actions ) as $key ) {
		if ( preg_match( '/refund|delete|trash/i', (string) $key ) ) {
			unset( $actions[ $key ] );
		}
	}

	return $actions;
}
add_filter( 'woocommerce_order_actions', 'paraatlas_order_manager_order_actions', 20, 2 );

/**
 * Add a body class for order-manager admin styling.
 *
 * @param string $classes Body classes.
 * @return string
 */
function paraatlas_order_manager_admin_body_class( $classes ) {
	if ( paraatlas_is_order_manager() ) {
		$classes .= ' paraatlas-order-manager';

		$page   = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'wc-orders' === $page && 'edit' === $action ) {
			$classes .= ' paraatlas-order-edit';
		}
	}

	return $classes;
}
add_filter( 'admin_body_class', 'paraatlas_order_manager_admin_body_class' );

/**
 * Display label for an order status (covers all statuses, including ones hidden from selection).
 *
 * @param WC_Order $order Order.
 * @return string
 */
function paraatlas_order_status_display_label( $order ) {
	$status = $order->get_status( 'edit' );

	$labels = array(
		'pending'        => __( 'Nouvelle', 'paraatlas' ),
		'processing'     => __( 'Confirmée', 'paraatlas' ),
		'en-livraison'   => __( 'En livraison', 'paraatlas' ),
		'completed'      => __( 'Livrée', 'paraatlas' ),
		'cancelled'      => __( 'Annulée', 'paraatlas' ),
		'retour'         => __( 'Retour', 'paraatlas' ),
		'on-hold'        => __( 'En attente', 'paraatlas' ),
		'refunded'       => __( 'Remboursée', 'paraatlas' ),
		'failed'         => __( 'Échouée', 'paraatlas' ),
		'checkout-draft' => __( 'Brouillon', 'paraatlas' ),
		'draft'          => __( 'Brouillon', 'paraatlas' ),
		'auto-draft'     => __( 'Brouillon', 'paraatlas' ),
		'trash'          => __( 'Corbeille', 'paraatlas' ),
	);

	if ( isset( $labels[ $status ] ) ) {
		return $labels[ $status ];
	}

	return wc_get_order_status_name( $status );
}

/**
 * Build the employee order list columns.
 *
 * @return array<string,string>
 */
function paraatlas_order_manager_list_columns() {
	return array(
		'cb'                => '<input type="checkbox" />',
		'order_number'      => __( 'Commande', 'paraatlas' ),
		'order_date'        => __( 'Date', 'paraatlas' ),
		'customer_name'     => __( 'Client', 'paraatlas' ),
		'customer_phone'    => __( 'Téléphone', 'paraatlas' ),
		'customer_city'     => __( 'Ville', 'paraatlas' ),
		'order_products'    => __( 'Produits', 'paraatlas' ),
		'order_total'       => __( 'Total', 'paraatlas' ),
		'order_payment'     => __( 'Paiement', 'paraatlas' ),
		'pa_order_status'   => __( 'Statut', 'paraatlas' ),
		'order_quick_actions' => __( 'Actions rapides', 'paraatlas' ),
	);
}
add_filter( 'woocommerce_shop_order_list_table_columns', 'paraatlas_order_manager_list_columns', 20 );

/**
 * Remove extra columns injected later by WooCommerce (order attribution) so the
 * orders list stays focused on the requested columns.
 *
 * @param array<string,string> $columns Columns.
 * @return array<string,string>
 */
function paraatlas_order_manager_clean_list_columns( $columns ) {
	unset( $columns['origin'], $columns['invoice_number_column'], $columns['invoice_date_column'] );
	return $columns;
}
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'paraatlas_order_manager_clean_list_columns', 999 );

/**
 * Render the custom order list columns.
 *
 * @param string   $column Column key.
 * @param WC_Order $order  Order.
 */
function paraatlas_order_manager_render_list_column( $column, $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}

	switch ( $column ) {
		case 'customer_name':
			$name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );

			if ( '' === $name ) {
				$name = trim( $order->get_billing_company() );
			}

			if ( '' === $name && $order->get_customer_id() ) {
				$user = get_userdata( $order->get_customer_id() );
				if ( $user ) {
					$name = $user->display_name;
				}
			}

			echo '' === $name ? '&mdash;' : '<span class="pa-customer-name">' . esc_html( $name ) . '</span>';
			break;

		case 'customer_phone':
			$phone = trim( (string) $order->get_billing_phone() );
			if ( '' === $phone ) {
				$phone = trim( (string) $order->get_shipping_phone() );
			}

			if ( '' === $phone ) {
				echo '&mdash;';
				break;
			}

			$dial = preg_replace( '/[^0-9+]/', '', $phone );
			if ( '' === $dial ) {
				echo esc_html( $phone );
				break;
			}

			echo '<a class="pa-phone-link" href="' . esc_url( 'tel:' . $dial ) . '">' . esc_html( $phone ) . '</a>';
			break;

		case 'customer_city':
			$city = trim( (string) $order->get_billing_city() );
			if ( '' === $city ) {
				$city = trim( (string) $order->get_shipping_city() );
			}

			echo '' === $city ? '&mdash;' : esc_html( $city );
			break;

		case 'order_products':
			$items = $order->get_items();
			if ( empty( $items ) ) {
				echo '&mdash;';
				break;
			}

			echo '<ul class="pa-order-products">';
			foreach ( $items as $item ) {
				$name     = $item->get_name();
				$quantity = $item->get_quantity();
				echo '<li><span class="pa-product-name">' . esc_html( $name ) . '</span><span class="pa-product-qty">&times;&nbsp;' . esc_html( number_format_i18n( $quantity ) ) . '</span></li>';
			}
			echo '</ul>';
			break;

		case 'order_payment':
			$method = $order->get_payment_method_title();
			echo '' === $method ? '&mdash;' : '<span class="pa-payment-method">' . esc_html( $method ) . '</span>';
			break;

		case 'pa_order_status':
			$status      = $order->get_status( 'edit' );
			$status_name = paraatlas_order_status_display_label( $order );
			printf(
				'<mark class="order-status status-%1$s pa-status-pill"><span>%2$s</span></mark>',
				esc_attr( sanitize_html_class( $status ) ),
				esc_html( $status_name )
			);
			break;

		case 'order_quick_actions':
			paraatlas_render_order_quick_actions( $order );
			break;
	}
}
add_action( 'woocommerce_shop_order_list_table_custom_column', 'paraatlas_order_manager_render_list_column', 10, 2 );

/**
 * Return possible next statuses for an order, with French button labels.
 *
 * @param WC_Order $order Order.
 * @return array<string,array{label:string,class:string,confirm?:string}>
 */
function paraatlas_get_order_next_status_actions( $order ) {
	$status = $order->get_status( 'edit' );

	$map = array(
		'pending'      => array(
			'processing' => array( 'label' => __( 'Confirmer', 'paraatlas' ), 'class' => 'confirm' ),
			'cancelled'  => array( 'label' => __( 'Annuler', 'paraatlas' ), 'class' => 'cancel', 'confirm' => __( 'Annuler cette commande ? Le stock sera remis à jour si nécessaire.', 'paraatlas' ) ),
		),
		'on-hold'      => array(
			'processing' => array( 'label' => __( 'Confirmer', 'paraatlas' ), 'class' => 'confirm' ),
			'cancelled'  => array( 'label' => __( 'Annuler', 'paraatlas' ), 'class' => 'cancel', 'confirm' => __( 'Annuler cette commande ? Le stock sera remis à jour si nécessaire.', 'paraatlas' ) ),
		),
		'failed'       => array(
			'pending'   => array( 'label' => __( 'Rouvrir', 'paraatlas' ), 'class' => 'reopen' ),
			'cancelled' => array( 'label' => __( 'Annuler', 'paraatlas' ), 'class' => 'cancel', 'confirm' => __( 'Annuler cette commande ? Le stock sera remis à jour si nécessaire.', 'paraatlas' ) ),
		),
		'processing'   => array(
			'en-livraison' => array( 'label' => __( 'En livraison', 'paraatlas' ), 'class' => 'ship' ),
			'cancelled'    => array( 'label' => __( 'Annuler', 'paraatlas' ), 'class' => 'cancel', 'confirm' => __( 'Annuler cette commande ? Le stock sera remis à jour si nécessaire.', 'paraatlas' ) ),
		),
		'en-livraison' => array(
			'completed' => array( 'label' => __( 'Livrée', 'paraatlas' ), 'class' => 'deliver' ),
			'retour'    => array( 'label' => __( 'Retour', 'paraatlas' ), 'class' => 'return', 'confirm' => __( 'Marquer cette commande comme retournée ? Le stock sera réintégré.', 'paraatlas' ) ),
		),
		'completed'    => array(
			'retour' => array( 'label' => __( 'Retour', 'paraatlas' ), 'class' => 'return', 'confirm' => __( 'Marquer cette commande comme retournée ? Le stock sera réintégré.', 'paraatlas' ) ),
		),
		'cancelled'    => array(
			'pending' => array( 'label' => __( 'Rouvrir', 'paraatlas' ), 'class' => 'reopen' ),
		),
		'retour'       => array(
			'pending' => array( 'label' => __( 'Rouvrir', 'paraatlas' ), 'class' => 'reopen' ),
		),
	);

	return isset( $map[ $status ] ) ? $map[ $status ] : array();
}

/**
 * Build the receipt PDF URL for an order when the PDF plugin is available.
 *
 * @param WC_Order $order Order.
 * @return string
 */
function paraatlas_get_order_receipt_pdf_url( $order ) {
	if ( ! function_exists( 'WPO_WCPDF' ) ) {
		return '';
	}

	try {
		$endpoint = WPO_WCPDF()->get_instance( 'endpoint' );
		if ( ! $endpoint || ! method_exists( $endpoint, 'get_document_link' ) ) {
			return '';
		}

		return (string) $endpoint->get_document_link( $order, 'invoice' );
	} catch ( Exception $e ) {
		return '';
	}
}

/**
 * Render quick action buttons for an order row.
 *
 * @param WC_Order $order Order.
 */
function paraatlas_render_order_quick_actions( $order ) {
	$order_id = $order->get_id();
	$edit_url = admin_url( 'admin.php?page=wc-orders&action=edit&id=' . $order_id );
	$actions  = paraatlas_get_order_next_status_actions( $order );
	$pdf_url  = paraatlas_get_order_receipt_pdf_url( $order );

	echo '<div class="pa-quick-actions">';

	foreach ( $actions as $new_status => $action ) {
		$url = wp_nonce_url(
			admin_url(
				add_query_arg(
					array(
						'action'   => 'woocommerce_mark_order_status',
						'status'   => $new_status,
						'order_id' => $order_id,
					),
					'admin-ajax.php'
				)
			),
			'woocommerce-mark-order-status'
		);

		$confirm = isset( $action['confirm'] ) ? ' data-confirm="' . esc_attr( $action['confirm'] ) . '"' : '';

		printf(
			'<a class="pa-quick-btn pa-status-btn pa-status-%1$s" href="%2$s"%3$s>%4$s</a>',
			esc_attr( sanitize_html_class( $new_status ) ),
			esc_url( $url ),
			$confirm, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( $action['label'] )
		);
	}

	printf(
		'<a class="pa-quick-btn pa-edit-btn" href="%1$s">%2$s</a>',
		esc_url( $edit_url ),
		esc_html__( 'Modifier', 'paraatlas' )
	);

	if ( '' !== $pdf_url ) {
		printf(
			'<a class="pa-quick-btn pa-pdf-btn" href="%1$s" target="_blank" rel="noopener">%2$s</a>',
			esc_url( $pdf_url ),
			esc_html__( 'Reçu PDF', 'paraatlas' )
		);
	}

	echo '</div>';
}

/**
 * Build display/dial/WhatsApp values for a customer phone number.
 *
 * Local Moroccan 06/07 numbers are converted to the +212 international format.
 *
 * @param string $phone Raw phone number.
 * @return array{display:string,dial:string,whatsapp:string}
 */
function paraatlas_order_phone_data( $phone ) {
	$raw    = trim( (string) $phone );
	$digits = preg_replace( '/\D+/', '', $raw );
	$data   = array(
		'display'  => $raw,
		'dial'     => '',
		'whatsapp' => '',
	);

	if ( '' === $digits ) {
		return $data;
	}

	if ( preg_match( '/^0[67]\d{7,8}$/', $digits ) ) {
		$dial = '+212' . substr( $digits, 1 );
	} elseif ( preg_match( '/^212[67]\d{7,8}$/', $digits ) ) {
		$dial = '+' . $digits;
	} elseif ( preg_match( '/^[67]\d{7,8}$/', $digits ) ) {
		$dial = '+212' . $digits;
	} elseif ( 0 === strpos( $raw, '+' ) ) {
		$dial = '+' . $digits;
	} else {
		$dial = $raw;
	}

	$data['dial']     = $dial;
	$data['whatsapp'] = ltrim( $dial, '+' );

	if ( preg_match( '/^\+212(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/', $dial, $matches ) ) {
		$data['display'] = '+212 ' . $matches[1] . ' ' . $matches[2] . ' ' . $matches[3] . ' ' . $matches[4] . ' ' . $matches[5];
	} elseif ( 0 === strpos( $dial, '+212' ) && strlen( $dial ) > 4 ) {
		$data['display'] = '+212 ' . substr( $dial, 4 );
	}

	return $data;
}

/**
 * Build human-readable address lines for an order.
 *
 * @param WC_Order $order         Order.
 * @param string   $type          Billing or shipping.
 * @param bool     $include_name  Whether to start with the recipient name.
 * @return string[]
 */
function paraatlas_order_address_lines( $order, $type = 'billing', $include_name = false ) {
	$get = function ( $field ) use ( $order, $type ) {
		$method = 'get_' . $type . '_' . $field;
		return method_exists( $order, $method ) ? trim( (string) $order->$method() ) : '';
	};

	$lines = array();

	if ( $include_name ) {
		$name = trim( $get( 'first_name' ) . ' ' . $get( 'last_name' ) );
		if ( '' !== $name ) {
			$lines[] = $name;
		}
	}

	foreach ( array( 'company', 'address_1', 'address_2' ) as $field ) {
		$value = $get( $field );
		if ( '' !== $value ) {
			$lines[] = $value;
		}
	}

	$city_line = trim( $get( 'postcode' ) . ' ' . $get( 'city' ) );
	if ( '' !== $city_line ) {
		$lines[] = $city_line;
	}

	$country = $get( 'country' );
	$state   = $get( 'state' );
	$region  = '';

	if ( '' !== $state ) {
		$states = WC()->countries->get_states( $country );
		if ( is_array( $states ) ) {
			$state_key = strtolower( $state );
			if ( isset( $states[ $state ] ) ) {
				$region = $states[ $state ];
			} elseif ( isset( $states[ $state_key ] ) ) {
				$region = $states[ $state_key ];
			} else {
				$region = $state;
			}
		} else {
			$region = $state;
		}
	}

	$country_name = '';
	if ( '' !== $country ) {
		$countries    = WC()->countries->get_countries();
		$country_name = isset( $countries[ $country ] ) ? $countries[ $country ] : $country;
	}

	$region_line = implode( ', ', array_filter( array( $region, $country_name ) ) );
	if ( '' !== $region_line ) {
		$lines[] = $region_line;
	}

	return $lines;
}

/**
 * Whether the shipping address differs from the billing address.
 *
 * @param WC_Order $order Order.
 * @return bool
 */
function paraatlas_order_addresses_differ( $order ) {
	foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'postcode', 'state', 'country' ) as $field ) {
		$billing  = 'get_billing_' . $field;
		$shipping = 'get_shipping_' . $field;

		if ( method_exists( $order, $billing ) && method_exists( $order, $shipping ) && trim( (string) $order->$billing() ) !== trim( (string) $order->$shipping() ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Render one customer edit field for the order edit screen.
 *
 * @param WC_Order $order      Order.
 * @param string   $type       Billing or shipping.
 * @param string   $key        Field key.
 * @param string   $label      Field label.
 * @param string   $input_type HTML input type.
 */
function paraatlas_render_order_edit_field( $order, $type, $key, $label, $input_type = 'text' ) {
	$method = 'get_' . $type . '_' . $key;
	$value  = method_exists( $order, $method ) ? (string) $order->$method() : '';
	$id     = 'pa-' . $type . '-' . $key;
	$name   = '_' . $type . '_' . $key;

	printf(
		'<p class="pa-field pa-field-%6$s"><label for="%1$s">%2$s</label><input type="%3$s" id="%1$s" name="%4$s" value="%5$s" class="regular-text" /></p>',
		esc_attr( $id ),
		esc_html( $label ),
		esc_attr( $input_type ),
		esc_attr( $name ),
		esc_attr( $value ),
		esc_attr( $key )
	);
}

/**
 * Render the custom one-page order edit screen for order managers.
 *
 * The standard WooCommerce order metaboxes are removed for this role; order
 * notes remain rendered by WooCommerce right below these cards.
 *
 * @param WC_Order $order Order.
 */
function paraatlas_render_order_manager_edit_screen( $order ) {
	if ( ! paraatlas_is_order_manager() || ! $order instanceof WC_Order ) {
		return;
	}

	$order_id     = $order->get_id();
	$status       = $order->get_status( 'edit' );
	$status_label = paraatlas_order_status_display_label( $order );
	$actions      = paraatlas_get_order_next_status_actions( $order );
	$pdf_url      = paraatlas_get_order_receipt_pdf_url( $order );
	$date_created = $order->get_date_created();
	$date_text    = $date_created ? wp_date( 'j F Y', $date_created->getTimestamp() ) : '—';

	$name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
	if ( '' === $name ) {
		$name = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
	}
	if ( '' === $name ) {
		$name = trim( (string) $order->get_billing_company() );
	}
	if ( '' === $name && $order->get_customer_id() ) {
		$user = get_userdata( $order->get_customer_id() );
		if ( $user ) {
			$name = $user->display_name;
		}
	}
	if ( '' === $name ) {
		$name = __( 'Client invité', 'paraatlas' );
	}

	$phone_raw = trim( (string) $order->get_billing_phone() );
	if ( '' === $phone_raw ) {
		$phone_raw = trim( (string) $order->get_shipping_phone() );
	}
	$phone  = paraatlas_order_phone_data( $phone_raw );
	$email  = trim( (string) $order->get_billing_email() );
	$billing_lines  = paraatlas_order_address_lines( $order, 'billing' );
	$shipping_lines = paraatlas_order_address_lines( $order, 'shipping', true );
	$has_shipping   = paraatlas_order_addresses_differ( $order ) && ! empty( $shipping_lines );

	$date_local = $date_created ? $date_created->getOffsetTimestamp() : time();
	$products   = $order->get_items( 'line_item' );
	?>
	<div class="pa-order-screen">
		<div class="pa-order-top">
			<div class="pa-order-top-main">
				<a class="pa-back-link" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders' ) ); ?>">&larr; <?php esc_html_e( 'Commandes', 'paraatlas' ); ?></a>
				<div class="pa-order-title-row">
					<h1 class="pa-order-title"><?php esc_html_e( 'Commande', 'paraatlas' ); ?> <span>#<?php echo esc_html( $order_id ); ?></span></h1>
					<mark class="order-status status-<?php echo esc_attr( sanitize_html_class( $status ) ); ?> pa-status-pill"><span><?php echo esc_html( $status_label ); ?></span></mark>
				</div>
				<div class="pa-order-meta">
					<span class="pa-order-date"><?php echo esc_html( $date_text ); ?></span>
					<span class="pa-order-total"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></span>
					<?php if ( $order->get_payment_method_title() ) : ?>
						<span class="pa-order-payment"><?php echo esc_html( $order->get_payment_method_title() ); ?></span>
					<?php endif; ?>
				</div>
			</div>
			<div class="pa-order-top-actions">
				<?php foreach ( $actions as $new_status => $action ) : ?>
					<?php
					$url = wp_nonce_url(
						admin_url(
							add_query_arg(
								array(
									'action'   => 'woocommerce_mark_order_status',
									'status'   => $new_status,
									'order_id' => $order_id,
								),
								'admin-ajax.php'
							)
						),
						'woocommerce-mark-order-status'
					);
					$confirm = isset( $action['confirm'] ) ? ' data-confirm="' . esc_attr( $action['confirm'] ) . '"' : '';
					?>
					<a class="pa-order-action-btn pa-quick-btn pa-status-<?php echo esc_attr( sanitize_html_class( $new_status ) ); ?>" href="<?php echo esc_url( $url ); ?>"<?php echo $confirm; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $action['label'] ); ?></a>
				<?php endforeach; ?>
				<?php if ( '' !== $pdf_url ) : ?>
					<a class="pa-order-action-btn pa-order-pdf-btn" href="<?php echo esc_url( $pdf_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Reçu PDF', 'paraatlas' ); ?></a>
				<?php endif; ?>
			</div>
		</div>

		<div class="pa-order-grid">
			<section class="pa-card pa-customer-card">
				<div class="pa-card-head">
					<h2><?php esc_html_e( 'Client', 'paraatlas' ); ?></h2>
					<button type="button" class="button pa-edit-customer-btn" aria-expanded="false" aria-controls="pa-customer-edit"><?php esc_html_e( 'Modifier', 'paraatlas' ); ?></button>
				</div>

				<div class="pa-customer-view">
					<div class="pa-customer-name"><?php echo esc_html( $name ); ?></div>

					<div class="pa-customer-phone-row">
						<?php if ( '' !== $phone['display'] ) : ?>
							<span class="pa-customer-phone"><?php echo esc_html( $phone['display'] ); ?></span>
							<span class="pa-phone-actions">
								<a class="pa-phone-btn pa-call-btn" href="<?php echo esc_url( 'tel:' . $phone['dial'] ); ?>"><?php esc_html_e( 'Appeler', 'paraatlas' ); ?></a>
								<a class="pa-phone-btn pa-whatsapp-btn" href="<?php echo esc_url( 'https://wa.me/' . $phone['whatsapp'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp', 'paraatlas' ); ?></a>
							</span>
						<?php else : ?>
							<span class="pa-muted"><?php esc_html_e( 'Téléphone non renseigné', 'paraatlas' ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( '' !== $email ) : ?>
						<div class="pa-customer-email"><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></div>
					<?php endif; ?>

					<div class="pa-customer-address">
						<span class="pa-card-label"><?php esc_html_e( 'Adresse', 'paraatlas' ); ?></span>
						<address>
							<?php if ( ! empty( $billing_lines ) ) : ?>
								<?php foreach ( $billing_lines as $line ) : ?>
									<span><?php echo esc_html( $line ); ?></span>
								<?php endforeach; ?>
							<?php else : ?>
								<span><?php esc_html_e( 'Adresse non renseignée', 'paraatlas' ); ?></span>
							<?php endif; ?>
						</address>
					</div>

					<?php if ( $has_shipping ) : ?>
						<div class="pa-customer-address pa-shipping-address">
							<span class="pa-card-label"><?php esc_html_e( 'Adresse de livraison', 'paraatlas' ); ?></span>
							<address>
								<?php foreach ( $shipping_lines as $line ) : ?>
									<span><?php echo esc_html( $line ); ?></span>
								<?php endforeach; ?>
							</address>
						</div>
					<?php endif; ?>
				</div>

				<div class="pa-customer-edit" id="pa-customer-edit" hidden>
					<h3><?php esc_html_e( 'Modifier les informations client', 'paraatlas' ); ?></h3>
					<div class="pa-edit-grid">
						<fieldset class="pa-edit-address">
							<legend><?php esc_html_e( 'Facturation', 'paraatlas' ); ?></legend>
							<?php
							paraatlas_render_order_edit_field( $order, 'billing', 'first_name', __( 'Prénom', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'billing', 'last_name', __( 'Nom', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'billing', 'phone', __( 'Téléphone', 'paraatlas' ), 'tel' );
							paraatlas_render_order_edit_field( $order, 'billing', 'email', __( 'E-mail', 'paraatlas' ), 'email' );
							paraatlas_render_order_edit_field( $order, 'billing', 'company', __( 'Société', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'billing', 'address_1', __( 'Adresse', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'billing', 'address_2', __( 'Complément d’adresse', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'billing', 'postcode', __( 'Code postal', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'billing', 'city', __( 'Ville', 'paraatlas' ) );
							?>
							<input type="hidden" name="_billing_country" value="<?php echo esc_attr( $order->get_billing_country() ); ?>" />
							<input type="hidden" name="_billing_state" value="<?php echo esc_attr( $order->get_billing_state() ); ?>" />
						</fieldset>

						<fieldset class="pa-edit-address">
							<legend><?php esc_html_e( 'Livraison', 'paraatlas' ); ?></legend>
							<?php
							paraatlas_render_order_edit_field( $order, 'shipping', 'first_name', __( 'Prénom', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'shipping', 'last_name', __( 'Nom', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'shipping', 'phone', __( 'Téléphone', 'paraatlas' ), 'tel' );
							paraatlas_render_order_edit_field( $order, 'shipping', 'company', __( 'Société', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'shipping', 'address_1', __( 'Adresse', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'shipping', 'address_2', __( 'Complément d’adresse', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'shipping', 'postcode', __( 'Code postal', 'paraatlas' ) );
							paraatlas_render_order_edit_field( $order, 'shipping', 'city', __( 'Ville', 'paraatlas' ) );
							?>
							<input type="hidden" name="_shipping_country" value="<?php echo esc_attr( $order->get_shipping_country() ); ?>" />
							<input type="hidden" name="_shipping_state" value="<?php echo esc_attr( $order->get_shipping_state() ); ?>" />
						</fieldset>
					</div>
					<div class="pa-edit-actions">
						<button type="submit" class="button button-primary" name="save" value="Update"><?php esc_html_e( 'Enregistrer les modifications', 'paraatlas' ); ?></button>
						<button type="button" class="button pa-cancel-edit-customer"><?php esc_html_e( 'Annuler', 'paraatlas' ); ?></button>
					</div>
				</div>
			</section>

			<section class="pa-card pa-products-card">
				<div class="pa-card-head">
					<h2><?php esc_html_e( 'Produits', 'paraatlas' ); ?></h2>
					<span class="pa-product-count">
						<?php
						/* translators: %d: number of ordered items */
						echo esc_html( sprintf( _n( '%d article', '%d articles', $order->get_item_count(), 'paraatlas' ), $order->get_item_count() ) );
						?>
					</span>
				</div>

				<?php if ( empty( $products ) ) : ?>
					<p class="pa-muted"><?php esc_html_e( 'Aucun produit dans cette commande.', 'paraatlas' ); ?></p>
				<?php else : ?>
					<div class="pa-product-list">
						<?php foreach ( $products as $item ) : ?>
							<?php
							$product = $item->get_product();
							$sku     = $product ? (string) $product->get_sku() : '';
							if ( '' === $sku && $product && $product->get_parent_id() ) {
								$parent = wc_get_product( $product->get_parent_id() );
								$sku    = $parent ? (string) $parent->get_sku() : '';
							}
							$quantity  = max( 1, (int) $item->get_quantity() );
							$unit_cost = (float) $item->get_subtotal() / $quantity;
							$image     = $product
								? $product->get_image( 'woocommerce_gallery_thumbnail', array( 'class' => 'pa-product-thumb', 'loading' => 'lazy' ) )
								: wc_placeholder_img( 'woocommerce_gallery_thumbnail', array( 'class' => 'pa-product-thumb' ) );
							?>
							<div class="pa-product-row">
								<div class="pa-product-media"><?php echo wp_kses_post( $image ); ?></div>
								<div class="pa-product-main">
									<div class="pa-product-name"><?php echo esc_html( $item->get_name() ); ?></div>
									<div class="pa-product-sku"><?php echo '' !== $sku ? esc_html( sprintf( __( 'SKU : %s', 'paraatlas' ), $sku ) ) : '&mdash;'; ?></div>
								</div>
								<div class="pa-product-qty"><span class="pa-label"><?php esc_html_e( 'Qté', 'paraatlas' ); ?></span><span class="pa-value">&times;<?php echo esc_html( number_format_i18n( $quantity ) ); ?></span></div>
								<div class="pa-product-unit"><span class="pa-label"><?php esc_html_e( 'Prix unitaire', 'paraatlas' ); ?></span><span class="pa-value"><?php echo wp_kses_post( wc_price( $unit_cost, array( 'currency' => $order->get_currency() ) ) ); ?></span></div>
								<div class="pa-product-line-total"><span class="pa-label"><?php esc_html_e( 'Total', 'paraatlas' ); ?></span><span class="pa-value"><?php echo wp_kses_post( wc_price( (float) $item->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></span></div>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="pa-order-summary">
						<div class="pa-summary-row"><span><?php esc_html_e( 'Sous-total', 'paraatlas' ); ?></span><span><?php echo wp_kses_post( wc_price( (float) $order->get_subtotal(), array( 'currency' => $order->get_currency() ) ) ); ?></span></div>
						<?php if ( (float) $order->get_shipping_total() > 0 ) : ?>
							<div class="pa-summary-row"><span><?php esc_html_e( 'Livraison', 'paraatlas' ); ?></span><span><?php echo wp_kses_post( wc_price( (float) $order->get_shipping_total(), array( 'currency' => $order->get_currency() ) ) ); ?></span></div>
						<?php endif; ?>
						<?php if ( (float) $order->get_discount_total() > 0 ) : ?>
							<div class="pa-summary-row"><span><?php esc_html_e( 'Remise', 'paraatlas' ); ?></span><span>&minus;<?php echo wp_kses_post( wc_price( (float) $order->get_discount_total(), array( 'currency' => $order->get_currency() ) ) ); ?></span></div>
						<?php endif; ?>
						<div class="pa-summary-row pa-summary-total"><span><?php esc_html_e( 'Total de la commande', 'paraatlas' ); ?></span><span><?php echo wp_kses_post( wc_price( (float) $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></span></div>
					</div>
				<?php endif; ?>
			</section>
		</div>

		<input type="hidden" name="order_status" value="<?php echo esc_attr( 'wc-' . $status ); ?>" />
		<input type="hidden" name="_payment_method" value="<?php echo esc_attr( $order->get_payment_method() ); ?>" />
		<input type="hidden" name="customer_user" value="<?php echo esc_attr( $order->get_customer_id() ); ?>" />
		<input type="hidden" name="order_date" value="<?php echo esc_attr( date_i18n( 'Y-m-d', $date_local ) ); ?>" />
		<input type="hidden" name="order_date_hour" value="<?php echo esc_attr( date_i18n( 'H', $date_local ) ); ?>" />
		<input type="hidden" name="order_date_minute" value="<?php echo esc_attr( date_i18n( 'i', $date_local ) ); ?>" />
		<input type="hidden" name="order_date_second" value="<?php echo esc_attr( date_i18n( 's', $date_local ) ); ?>" />
	</div>
	<?php
}
add_action( 'order_edit_form_top', 'paraatlas_render_order_manager_edit_screen' );

/**
 * Keep only the order notes metabox for order managers on the single order screen.
 *
 * The custom header/customer/product cards replace all other WooCommerce and
 * plugin metaboxes for this role. Administrators are unaffected.
 *
 * @param string        $screen_id Screen ID.
 * @param WC_Order|null $order     Order being edited.
 */
function paraatlas_order_manager_strip_edit_meta_boxes( $screen_id, $order = null ) {
	if ( ! paraatlas_is_order_manager() || ! is_string( $screen_id ) || '' === $screen_id ) {
		return;
	}

	global $wp_meta_boxes;

	if ( empty( $wp_meta_boxes[ $screen_id ] ) || ! is_array( $wp_meta_boxes[ $screen_id ] ) ) {
		return;
	}

	foreach ( $wp_meta_boxes[ $screen_id ] as $context => $priorities ) {
		foreach ( $priorities as $priority => $boxes ) {
			foreach ( array_keys( $boxes ) as $box_id ) {
				if ( 'woocommerce-order-notes' !== $box_id ) {
					unset( $wp_meta_boxes[ $screen_id ][ $context ][ $priority ][ $box_id ] );
				}
			}
		}
	}
}
add_action( 'add_meta_boxes', 'paraatlas_order_manager_strip_edit_meta_boxes', 9999, 2 );

/**
 * Strip metaboxes after screen-specific meta boxes were registered.
 *
 * @param WC_Order|null $order Order object (the order-edit hook passes only the order).
 */
function paraatlas_order_manager_strip_edit_meta_boxes_screen( $order = null ) {
	$screen_id = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'woocommerce_page_wc-orders';
	paraatlas_order_manager_strip_edit_meta_boxes( $screen_id, $order );
}
add_action( 'add_meta_boxes_woocommerce_page_wc-orders', 'paraatlas_order_manager_strip_edit_meta_boxes_screen', 9999, 1 );

/**
 * Customize the bulk actions for order managers: status changes only, never delete/trash.
 *
 * @param array<string,string> $actions Bulk actions.
 * @return array<string,string>
 */
function paraatlas_order_manager_bulk_actions( $actions ) {
	$workflow = paraatlas_order_manager_workflow_statuses();

	if ( paraatlas_is_order_manager() ) {
		$actions = array();

		foreach ( $workflow as $status => $label ) {
			/* translators: %s: order status label */
			$actions[ 'mark_' . $status ] = sprintf( __( 'Changer le statut en %s', 'paraatlas' ), $label );
		}

		return $actions;
	}

	// Administrators also get the custom workflow statuses as bulk actions.
	$extra = array();
	foreach ( array( 'en-livraison', 'retour' ) as $status ) {
		/* translators: %s: order status label */
		$extra[ 'mark_' . $status ] = sprintf( __( 'Changer le statut en %s', 'paraatlas' ), $workflow[ $status ] );
	}

	// Insert the custom statuses before the trash action when present.
	if ( isset( $actions['trash'] ) ) {
		$trash = $actions['trash'];
		unset( $actions['trash'] );
		$actions = array_merge( $actions, $extra, array( 'trash' => $trash ) );
	} else {
		$actions = array_merge( $actions, $extra );
	}

	return $actions;
}
add_filter( 'bulk_actions-woocommerce_page_wc-orders', 'paraatlas_order_manager_bulk_actions', 20 );

/**
 * Enqueue order-management admin assets on the orders screen.
 *
 * @param string $hook_suffix Current admin page hook.
 */
function paraatlas_order_manager_admin_assets( $hook_suffix ) {
	if ( 'woocommerce_page_wc-orders' !== $hook_suffix ) {
		return;
	}

	$css_path = get_stylesheet_directory() . '/assets/css/admin-orders.css';
	$js_path  = get_stylesheet_directory() . '/assets/js/admin-orders.js';

	wp_enqueue_style(
		'paraatlas-admin-orders',
		get_stylesheet_directory_uri() . '/assets/css/admin-orders.css',
		array(),
		file_exists( $css_path ) ? (string) filemtime( $css_path ) : false
	);

	wp_enqueue_script(
		'paraatlas-admin-orders',
		get_stylesheet_directory_uri() . '/assets/js/admin-orders.js',
		array(),
		file_exists( $js_path ) ? (string) filemtime( $js_path ) : false,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'paraatlas_order_manager_admin_assets' );
