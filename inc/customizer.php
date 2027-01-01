<?php
/**
 * ParaAtlas theme Customizer: colors, header content and footer content.
 *
 * Every value is read through paraatlas_mod() with a safe default matching the
 * original theme design, so existing sites keep their appearance until a
 * setting is changed.
 *
 * @package ParaAtlas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default values for all ParaAtlas Customizer settings.
 *
 * @return array
 */
function paraatlas_customizer_defaults() {
	return array(
		// Colors.
		'paraatlas_color_primary'          => '#1f5c43',
		'paraatlas_color_accent'           => '#eef7f2',
		'paraatlas_color_bg_soft'          => '#f6fbf8',
		'paraatlas_color_bg_cream'         => '#faf8f4',
		'paraatlas_color_bg'               => '#ffffff',
		'paraatlas_color_text'             => '#1c2521',
		'paraatlas_color_muted'            => '#4d5c54',
		// Header.
		'paraatlas_brand_text'             => '',
		'paraatlas_logo_id'                => 0,
		'paraatlas_header_menu'            => 0,
		'paraatlas_header_cta_text'        => '',
		'paraatlas_header_cta_url'         => '',
		'paraatlas_header_cart_enable'     => true,
		// Footer.
		'paraatlas_footer_description'     => 'Parapharmacie en ligne au Maroc : une sélection claire de soins d’hygiène, de beauté et de bien-être pour le visage, les cheveux, le corps et toute la famille.',
		'paraatlas_footer_nav_enable'      => true,
		'paraatlas_footer_nav_title'       => 'Navigation',
		'paraatlas_footer_menu'            => 0,
		'paraatlas_footer_cats_enable'     => true,
		'paraatlas_footer_cats_title'      => 'Catégories',
		'paraatlas_footer_cats_count'      => 6,
		'paraatlas_footer_contact_enable'  => true,
		'paraatlas_footer_contact_title'   => 'Contact & livraison',
		'paraatlas_footer_address'         => '[Adresse à compléter]',
		'paraatlas_footer_phone'           => '[Téléphone à compléter]',
		'paraatlas_footer_note'            => 'Paiement à la livraison partout au Maroc.',
		'paraatlas_footer_cta_text'        => 'Nous écrire',
		'paraatlas_footer_cta_url'         => '/contact/',
		'paraatlas_footer_copyright'       => '© {year} {site}. Tous droits réservés.',
		'paraatlas_footer_meta'            => 'Parapharmacie en ligne · Maroc',
		// Currency (display-only conversion; orders always stay in MAD).
		'paraatlas_rate_eur'               => '0.092',
		'paraatlas_rate_usd'               => '0.1',
	);
}

/**
 * Get a theme mod with its ParaAtlas default.
 *
 * @param string $key Setting ID.
 * @return mixed
 */
function paraatlas_mod( $key ) {
	$defaults = paraatlas_customizer_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';

	return get_theme_mod( $key, $default );
}

/**
 * Sanitize a checkbox value to 1 or 0.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function paraatlas_sanitize_checkbox( $value ) {
	return ( ! empty( $value ) && 'false' !== $value && '0' !== (string) $value ) ? 1 : 0;
}

/**
 * Sanitize the number of footer categories (clamped to 1–12).
 *
 * @param mixed $value Raw value.
 * @return int
 */
function paraatlas_sanitize_cats_count( $value ) {
	$count = (int) $value;

	if ( $count < 1 ) {
		return 6;
	}

	return min( 12, $count );
}

/**
 * Whether a footer value is still the bracketed placeholder.
 *
 * @param string $value Raw value.
 * @return bool
 */
function paraatlas_is_placeholder_value( $value ) {
	$value = trim( (string) $value );

	return '' === $value || false !== strpos( $value, '[' );
}

/**
 * Normalize a hex color to a [r, g, b] array, or null when invalid.
 *
 * @param string $hex Hex color (3 or 6 digits, with or without #).
 * @return int[]|null
 */
function paraatlas_hex_to_rgb( $hex ) {
	$hex = ltrim( trim( (string) $hex ), '#' );

	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}

	if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
		return null;
	}

	return array(
		hexdec( substr( $hex, 0, 2 ) ),
		hexdec( substr( $hex, 2, 2 ) ),
		hexdec( substr( $hex, 4, 2 ) ),
	);
}

/**
 * Build a hex color from RGB channels.
 *
 * @param int $r Red (0–255).
 * @param int $g Green (0–255).
 * @param int $b Blue (0–255).
 * @return string
 */
function paraatlas_rgb_to_hex( $r, $g, $b ) {
	return sprintf( '#%02x%02x%02x', max( 0, min( 255, (int) $r ) ), max( 0, min( 255, (int) $g ) ), max( 0, min( 255, (int) $b ) ) );
}

/**
 * Brand text used in the header and footer (falls back to the site title).
 *
 * @return string
 */
function paraatlas_get_brand_text() {
	$brand = trim( (string) paraatlas_mod( 'paraatlas_brand_text' ) );

	return '' !== $brand ? $brand : get_bloginfo( 'name' );
}

/**
 * Print the logo mark: uploaded image when set, otherwise the ParaAtlas SVG.
 */
function paraatlas_render_logo_mark() {
	$logo_id = absint( paraatlas_mod( 'paraatlas_logo_id' ) );

	if ( $logo_id && wp_attachment_is_image( $logo_id ) ) {
		$image = wp_get_attachment_image(
			$logo_id,
			'medium',
			false,
			array(
				'class'    => 'pa-logo-img',
				'alt'      => '',
				'loading'  => 'eager',
				'decoding' => 'async',
			)
		);

		if ( $image ) {
			echo $image;
			return;
		}
	}
	?>
	<span class="pa-logo-mark" aria-hidden="true">
		<svg viewBox="0 0 40 40" focusable="false" aria-hidden="true">
			<rect width="40" height="40" rx="12" fill="var(--pa-green, #1f5c43)"/>
			<path d="M20 9.5c6.3 4.2 9.4 8.7 9.4 13.4a9.4 9.4 0 0 1-18.8 0c0-4.7 3.1-9.2 9.4-13.4Z" fill="none" stroke="var(--pa-white, #ffffff)" stroke-width="1.9" stroke-linejoin="round"/>
			<path d="M20 14.5v15.2M20 20.5c-2.7-1.8-4.8-4.1-6.2-6.9M20 24.5c2.7-1.8 4.8-4.1 6.2-6.9" fill="none" stroke="var(--pa-white, #ffffff)" stroke-width="1.7" stroke-linecap="round"/>
		</svg>
	</span>
	<?php
}

/**
 * Add the inline CSS custom properties reflecting Customizer color settings.
 *
 * @return string
 */
function paraatlas_get_customizer_css() {
	$defaults = paraatlas_customizer_defaults();
	$map      = array(
		'--pa-green'     => 'paraatlas_color_primary',
		'--pa-mint'      => 'paraatlas_color_accent',
		'--pa-mint-soft' => 'paraatlas_color_bg_soft',
		'--pa-cream'     => 'paraatlas_color_bg_cream',
		'--pa-white'     => 'paraatlas_color_bg',
		'--pa-ink'       => 'paraatlas_color_text',
		'--pa-muted'     => 'paraatlas_color_muted',
	);

	$vars = array();

	foreach ( $map as $var => $mod ) {
		$value = sanitize_hex_color( (string) paraatlas_mod( $mod ) );
		$vars[ $var ] = $value ? strtolower( $value ) : $defaults[ $mod ];
	}

	$primary = $vars['--pa-green'];
	$rgb     = paraatlas_hex_to_rgb( $primary );

	if ( ! $rgb ) {
		$rgb = paraatlas_hex_to_rgb( $defaults['paraatlas_color_primary'] );
	}

	if ( '#1f5c43' === strtolower( $primary ) ) {
		$vars['--pa-green-dark'] = '#164431';
	} else {
		$vars['--pa-green-dark'] = paraatlas_rgb_to_hex( $rgb[0] * 0.72, $rgb[1] * 0.72, $rgb[2] * 0.72 );
	}
	$vars['--pa-line'] = sprintf( 'rgba(%d, %d, %d, 0.10)', $rgb[0], $rgb[1], $rgb[2] );

	$css = ':root{';

	foreach ( $vars as $name => $value ) {
		$css .= $name . ':' . $value . ';';
	}

	return $css . '}';
}

/**
 * Load the inline CSS custom properties right after the theme stylesheet.
 */
function paraatlas_enqueue_customizer_css() {
	wp_add_inline_style( 'paraatlas-theme', paraatlas_get_customizer_css() );
}
add_action( 'wp_enqueue_scripts', 'paraatlas_enqueue_customizer_css', 30 );

/**
 * Register ParaAtlas Customizer panel, sections, settings and controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function paraatlas_customize_register( $wp_customize ) {
	$defaults      = paraatlas_customizer_defaults();
	$menu_choices  = array(
		0 => __( 'Emplacement du menu (par défaut)', 'paraatlas' ),
	);

	foreach ( wp_get_nav_menus() as $menu ) {
		$menu_choices[ (int) $menu->term_id ] = $menu->name;
	}

	$wp_customize->add_panel(
		'paraatlas_panel',
		array(
			'title'       => __( 'Réglages ParaAtlas', 'paraatlas' ),
			'description' => __( 'Personnalisez les couleurs, l’en-tête et le pied de page du thème.', 'paraatlas' ),
			'priority'    => 30,
		)
	);

	/* ---------------------------------------------------------------
	 * Colors section
	 * -------------------------------------------------------------- */
	$wp_customize->add_section(
		'paraatlas_colors',
		array(
			'title'    => __( 'Couleurs', 'paraatlas' ),
			'panel'    => 'paraatlas_panel',
			'priority' => 10,
		)
	);

	$color_config = array(
		'paraatlas_color_primary'  => array(
			'label'       => __( 'Vert principal', 'paraatlas' ),
			'description' => __( 'Boutons, liens, icônes et accents forts. La teinte foncée est calculée automatiquement.', 'paraatlas' ),
		),
		'paraatlas_color_accent'   => array(
			'label'       => __( 'Couleur d\'accent', 'paraatlas' ),
			'description' => __( 'Fonds mentholés des survols, badges et mises en avant.', 'paraatlas' ),
		),
		'paraatlas_color_bg_soft'  => array(
			'label'       => __( 'Fond doux', 'paraatlas' ),
			'description' => __( 'Fond du pied de page et des sections secondaires.', 'paraatlas' ),
		),
		'paraatlas_color_bg_cream' => array(
			'label'       => __( 'Fond crème', 'paraatlas' ),
			'description' => __( 'Fond chaleureux utilisé sur certaines sections.', 'paraatlas' ),
		),
		'paraatlas_color_bg'       => array(
			'label'       => __( 'Fond principal', 'paraatlas' ),
			'description' => __( 'Fond de la page, des cartes et de l\'en-tête.', 'paraatlas' ),
		),
		'paraatlas_color_text'     => array(
			'label'       => __( 'Texte principal', 'paraatlas' ),
			'description' => __( 'Titres et texte principal.', 'paraatlas' ),
		),
		'paraatlas_color_muted'    => array(
			'label'       => __( 'Texte secondaire', 'paraatlas' ),
			'description' => __( 'Descriptions, légendes et liens secondaires.', 'paraatlas' ),
		),
	);

	$priority = 10;
	foreach ( $color_config as $setting_id => $args ) {
		$wp_customize->add_setting(
			$setting_id,
			array(
				'default'           => $defaults[ $setting_id ],
				'sanitize_callback' => 'sanitize_hex_color',
				'transport'         => 'postMessage',
			)
		);

		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				$setting_id,
				array(
					'label'       => $args['label'],
					'description' => $args['description'],
					'section'     => 'paraatlas_colors',
					'priority'    => $priority,
				)
			)
		);

		$priority += 10;
	}

	/* ---------------------------------------------------------------
	 * Header section
	 * -------------------------------------------------------------- */
	$wp_customize->add_section(
		'paraatlas_header',
		array(
			'title'    => __( 'En-tête', 'paraatlas' ),
			'panel'    => 'paraatlas_panel',
			'priority' => 20,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_brand_text',
		array(
			'default'           => $defaults['paraatlas_brand_text'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_brand_text',
		array(
			'label'       => __( 'Texte de marque', 'paraatlas' ),
			'description' => __( 'Laisser vide pour utiliser le titre du site. Ce texte apparaît dans l\'en-tête et le pied de page.', 'paraatlas' ),
			'section'     => 'paraatlas_header',
			'type'        => 'text',
			'priority'    => 10,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_logo_id',
		array(
			'default'           => $defaults['paraatlas_logo_id'],
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'paraatlas_logo_id',
			array(
				'label'       => __( 'Logo personnalisé (image)', 'paraatlas' ),
				'description' => __( 'Remplace le pictogramme par défaut dans l\'en-tête et le pied de page. Le texte de marque reste affiché.', 'paraatlas' ),
				'section'     => 'paraatlas_header',
				'mime_type'   => 'image',
				'priority'    => 20,
			)
		)
	);

	$wp_customize->add_setting(
		'paraatlas_header_menu',
		array(
			'default'           => $defaults['paraatlas_header_menu'],
			'sanitize_callback' => 'paraatlas_sanitize_menu_id',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_header_menu',
		array(
			'label'       => __( 'Menu de navigation', 'paraatlas' ),
			'description' => __( 'Menu affiché dans l\'en-tête et le menu mobile. Les menus se gèrent dans Apparence > Menus.', 'paraatlas' ),
			'section'     => 'paraatlas_header',
			'type'        => 'select',
			'choices'     => $menu_choices,
			'priority'    => 30,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_header_cta_text',
		array(
			'default'           => $defaults['paraatlas_header_cta_text'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_header_cta_text',
		array(
			'label'       => __( 'Texte du bouton d\'appel à l\'action', 'paraatlas' ),
			'description' => __( 'Laisser vide pour masquer le bouton dans l\'en-tête (ex. "Nous contacter").', 'paraatlas' ),
			'section'     => 'paraatlas_header',
			'type'        => 'text',
			'priority'    => 40,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_header_cta_url',
		array(
			'default'           => $defaults['paraatlas_header_cta_url'],
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_header_cta_url',
		array(
			'label'       => __( 'Lien du bouton d\'appel à l\'action', 'paraatlas' ),
			'description' => __( 'URL ou chemin relatif, par exemple /contact/.', 'paraatlas' ),
			'section'     => 'paraatlas_header',
			'type'        => 'url',
			'priority'    => 50,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_header_cart_enable',
		array(
			'default'           => $defaults['paraatlas_header_cart_enable'],
			'sanitize_callback' => 'paraatlas_sanitize_checkbox',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_header_cart_enable',
		array(
			'label'       => __( 'Afficher le panier dans l\'en-tête', 'paraatlas' ),
			'description' => __( 'L\'icône panier et le compteur d\'articles.', 'paraatlas' ),
			'section'     => 'paraatlas_header',
			'type'        => 'checkbox',
			'priority'    => 60,
		)
	);

	/* ---------------------------------------------------------------
	 * Footer section
	 * -------------------------------------------------------------- */
	$wp_customize->add_section(
		'paraatlas_footer',
		array(
			'title'    => __( 'Pied de page', 'paraatlas' ),
			'panel'    => 'paraatlas_panel',
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_description',
		array(
			'default'           => $defaults['paraatlas_footer_description'],
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_description',
		array(
			'label'       => __( 'Description sous le logo', 'paraatlas' ),
			'description' => __( 'Texte de présentation affiché dans la première colonne.', 'paraatlas' ),
			'section'     => 'paraatlas_footer',
			'type'        => 'textarea',
			'priority'    => 10,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_nav_enable',
		array(
			'default'           => $defaults['paraatlas_footer_nav_enable'],
			'sanitize_callback' => 'paraatlas_sanitize_checkbox',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_nav_enable',
		array(
			'label'    => __( 'Afficher la colonne Navigation', 'paraatlas' ),
			'section'  => 'paraatlas_footer',
			'type'     => 'checkbox',
			'priority' => 20,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_nav_title',
		array(
			'default'           => $defaults['paraatlas_footer_nav_title'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_nav_title',
		array(
			'label'    => __( 'Titre de la colonne Navigation', 'paraatlas' ),
			'section'  => 'paraatlas_footer',
			'type'     => 'text',
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_menu',
		array(
			'default'           => $defaults['paraatlas_footer_menu'],
			'sanitize_callback' => 'paraatlas_sanitize_menu_id',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_menu',
		array(
			'label'       => __( 'Menu de la colonne Navigation', 'paraatlas' ),
			'description' => __( 'Menu affiché dans le pied de page. Les menus se gèrent dans Apparence > Menus.', 'paraatlas' ),
			'section'     => 'paraatlas_footer',
			'type'        => 'select',
			'choices'     => $menu_choices,
			'priority'    => 40,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_cats_enable',
		array(
			'default'           => $defaults['paraatlas_footer_cats_enable'],
			'sanitize_callback' => 'paraatlas_sanitize_checkbox',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_cats_enable',
		array(
			'label'    => __( 'Afficher la colonne Catégories', 'paraatlas' ),
			'section'  => 'paraatlas_footer',
			'type'     => 'checkbox',
			'priority' => 50,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_cats_title',
		array(
			'default'           => $defaults['paraatlas_footer_cats_title'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_cats_title',
		array(
			'label'    => __( 'Titre de la colonne Catégories', 'paraatlas' ),
			'section'  => 'paraatlas_footer',
			'type'     => 'text',
			'priority' => 60,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_cats_count',
		array(
			'default'           => $defaults['paraatlas_footer_cats_count'],
			'sanitize_callback' => 'paraatlas_sanitize_cats_count',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_cats_count',
		array(
			'label'       => __( 'Nombre de catégories principales', 'paraatlas' ),
			'description' => __( 'De 1 à 12 catégories parentes, dans l\'ordre du catalogue.', 'paraatlas' ),
			'section'     => 'paraatlas_footer',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => 1,
				'max'  => 12,
				'step' => 1,
			),
			'priority'    => 70,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_contact_enable',
		array(
			'default'           => $defaults['paraatlas_footer_contact_enable'],
			'sanitize_callback' => 'paraatlas_sanitize_checkbox',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_contact_enable',
		array(
			'label'    => __( 'Afficher la colonne Contact &amp; livraison', 'paraatlas' ),
			'section'  => 'paraatlas_footer',
			'type'     => 'checkbox',
			'priority' => 80,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_contact_title',
		array(
			'default'           => $defaults['paraatlas_footer_contact_title'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_contact_title',
		array(
			'label'    => __( 'Titre de la colonne Contact &amp; livraison', 'paraatlas' ),
			'section'  => 'paraatlas_footer',
			'type'     => 'text',
			'priority' => 90,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_address',
		array(
			'default'           => $defaults['paraatlas_footer_address'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_address',
		array(
			'label'       => __( 'Adresse', 'paraatlas' ),
			'description' => __( 'Remplacer [Adresse à compléter] par l\'adresse réelle. Les crochets sont retirés automatiquement du style de placeholder.', 'paraatlas' ),
			'section'     => 'paraatlas_footer',
			'type'        => 'text',
			'priority'    => 100,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_phone',
		array(
			'default'           => $defaults['paraatlas_footer_phone'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_phone',
		array(
			'label'       => __( 'Téléphone', 'paraatlas' ),
			'description' => __( 'Remplacer [Téléphone à compléter] par le numéro réel.', 'paraatlas' ),
			'section'     => 'paraatlas_footer',
			'type'        => 'text',
			'priority'    => 110,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_note',
		array(
			'default'           => $defaults['paraatlas_footer_note'],
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_note',
		array(
			'label'       => __( 'Note de paiement / livraison', 'paraatlas' ),
			'description' => __( 'Texte affiché sous les coordonnées.', 'paraatlas' ),
			'section'     => 'paraatlas_footer',
			'type'        => 'textarea',
			'priority'    => 120,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_cta_text',
		array(
			'default'           => $defaults['paraatlas_footer_cta_text'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_cta_text',
		array(
			'label'    => __( 'Texte du lien "Nous écrire"', 'paraatlas' ),
			'section'  => 'paraatlas_footer',
			'type'     => 'text',
			'priority' => 130,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_cta_url',
		array(
			'default'           => $defaults['paraatlas_footer_cta_url'],
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_cta_url',
		array(
			'label'       => __( 'Lien du bouton "Nous écrire"', 'paraatlas' ),
			'description' => __( 'URL ou chemin relatif, par exemple /contact/.', 'paraatlas' ),
			'section'     => 'paraatlas_footer',
			'type'        => 'url',
			'priority'    => 140,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_copyright',
		array(
			'default'           => $defaults['paraatlas_footer_copyright'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_copyright',
		array(
			'label'       => __( 'Mention de copyright', 'paraatlas' ),
			'description' => __( 'Balises disponibles : {year} pour l\'année en cours et {site} pour le nom de marque.', 'paraatlas' ),
			'section'     => 'paraatlas_footer',
			'type'        => 'text',
			'priority'    => 150,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_footer_meta',
		array(
			'default'           => $defaults['paraatlas_footer_meta'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'paraatlas_footer_meta',
		array(
			'label'       => __( 'Mention à droite (bas de page)', 'paraatlas' ),
			'description' => __( 'Texte court affiché à droite de la mention de copyright.', 'paraatlas' ),
			'section'     => 'paraatlas_footer',
			'type'        => 'text',
			'priority'    => 160,
		)
	);

	/* ---------------------------------------------------------------
	 * Currency section (display-only rates, 1 MAD = X)
	 * -------------------------------------------------------------- */
	$wp_customize->add_section(
		'paraatlas_currency',
		array(
			'title'       => __( 'Devises', 'paraatlas' ),
			'description' => __( 'Taux indicatifs utilisés pour l’affichage en EUR et USD (1 MAD = taux). Les commandes, e-mails et reçus restent en MAD.', 'paraatlas' ),
			'panel'       => 'paraatlas_panel',
			'priority'    => 40,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_rate_eur',
		array(
			'default'           => $defaults['paraatlas_rate_eur'],
			'sanitize_callback' => 'paraatlas_sanitize_rate',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_rate_eur',
		array(
			'label'       => __( 'Taux EUR (1 MAD = ? EUR)', 'paraatlas' ),
			'description' => __( 'Exemple : 0,092. Utilisé uniquement pour l’affichage indicatif.', 'paraatlas' ),
			'section'     => 'paraatlas_currency',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => '0.000001',
				'step' => '0.001',
			),
			'priority'    => 10,
		)
	);

	$wp_customize->add_setting(
		'paraatlas_rate_usd',
		array(
			'default'           => $defaults['paraatlas_rate_usd'],
			'sanitize_callback' => 'paraatlas_sanitize_rate',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'paraatlas_rate_usd',
		array(
			'label'       => __( 'Taux USD (1 MAD = ? USD)', 'paraatlas' ),
			'description' => __( 'Exemple : 0,10. Utilisé uniquement pour l’affichage indicatif.', 'paraatlas' ),
			'section'     => 'paraatlas_currency',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => '0.000001',
				'step' => '0.001',
			),
			'priority'    => 20,
		)
	);
}
add_action( 'customize_register', 'paraatlas_customize_register' );

/**
 * Load the live-preview script inside the Customizer preview iframe.
 */
function paraatlas_customize_preview_js() {
	wp_enqueue_script(
		'paraatlas-customizer-preview',
		get_stylesheet_directory_uri() . '/assets/js/customizer-preview.js',
		array( 'customize-preview' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	wp_localize_script(
		'paraatlas-customizer-preview',
		'paraatlasCustomizer',
		array(
			'brandText' => paraatlas_get_brand_text(),
			'siteName'  => get_bloginfo( 'name' ),
			'year'      => gmdate( 'Y' ),
		)
	);
}
add_action( 'customize_preview_init', 'paraatlas_customize_preview_js' );

/**
 * Sanitize a menu ID.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function paraatlas_sanitize_menu_id( $value ) {
	$menu_id = absint( $value );

	if ( ! $menu_id ) {
		return 0;
	}

	return wp_get_nav_menu_object( $menu_id ) ? $menu_id : 0;
}

/**
 * Get a selected menu ID if the menu still exists.
 *
 * @param string $key Setting ID storing a menu ID.
 * @return int
 */
function paraatlas_get_selected_menu_id( $key ) {
	$menu_id = absint( paraatlas_mod( $key ) );

	if ( ! $menu_id || ! wp_get_nav_menu_object( $menu_id ) ) {
		return 0;
	}

	return $menu_id;
}
