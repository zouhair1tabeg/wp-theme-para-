<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Filter the document title: this is a receipt, not an invoice.
add_filter( 'wpo_wcpdf_document_title', function( $title, $document ) {
	if ( $document && is_callable( array( $document, 'get_type' ) ) && 'invoice' === $document->get_type() ) {
		return __( 'Reçu de commande', 'paraatlas' );
	}

	return $title;
}, 10, 2 );

// Filter the plural title for consistency.
add_filter( 'wpo_wcpdf_document_plural_title', function( $title, $document ) {
	if ( $document && is_callable( array( $document, 'get_type' ) ) && 'invoice' === $document->get_type() ) {
		return __( 'Reçus de commande', 'paraatlas' );
	}

	return $title;
}, 10, 2 );

// Give the downloaded PDF a receipt filename instead of "facture-{id}.pdf".
add_filter( 'wpo_wcpdf_filename', function( $filename, $type, $order_ids, $context, $args ) {
	if ( 'invoice' !== $type ) {
		return $filename;
	}

	$extension = pathinfo( $filename, PATHINFO_EXTENSION );
	$extension = $extension ? '.' . $extension : '.pdf';

	if ( is_array( $order_ids ) && count( $order_ids ) === 1 ) {
		$suffix = reset( $order_ids );
	} elseif ( is_array( $order_ids ) && count( $order_ids ) > 1 ) {
		$suffix = date_i18n( 'Y-m-d' );
	} else {
		$suffix = is_array( $order_ids ) ? reset( $order_ids ) : $order_ids;
	}

	return 'recu-de-commande-' . sanitize_file_name( (string) $suffix ) . $extension;
}, 10, 5 );
