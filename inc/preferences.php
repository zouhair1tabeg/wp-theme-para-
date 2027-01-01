<?php
/**
 * Language & currency preference switchers (header) and first-visit popup.
 *
 * Language switching is delegated to TranslatePress (FR default, AR second
 * language). Currency is the theme display-only conversion layer.
 *
 * @package ParaAtlas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Current site language code as used by the theme ('fr' or 'ar').
 *
 * @return string
 */
function paraatlas_get_current_language_code() {
	$locale = isset( $GLOBALS['TRP_LANGUAGE'] ) ? (string) $GLOBALS['TRP_LANGUAGE'] : get_locale();

	return 0 === strpos( strtolower( $locale ), 'ar' ) ? 'ar' : 'fr';
}

/**
 * Language choices with the URL of the current page in each language.
 *
 * @return array<string,array{label:string,name:string,url:string}>
 */
function paraatlas_get_language_choices() {
	$current = paraatlas_get_current_language_code();
	$choices = array(
		'fr' => array(
			'label' => 'FR',
			'name'  => 'Français',
			'url'   => '',
		),
	);

	if ( function_exists( 'trp_custom_language_switcher' ) ) {
		$items = trp_custom_language_switcher();

		foreach ( $items as $locale => $item ) {
			$code = 0 === strpos( strtolower( $locale ), 'ar' ) ? 'ar' : 'fr';

			if ( ! isset( $choices[ $code ] ) ) {
				$choices[ $code ] = array(
					'label' => 'ar' === $code ? 'العربية' : 'FR',
					'name'  => 'ar' === $code ? 'العربية' : 'Français',
					'url'   => '',
				);
			}

			$choices[ $code ]['url'] = isset( $item['current_page_url'] ) ? $item['current_page_url'] : '';
		}
	}

	if ( empty( $choices['fr']['url'] ) ) {
		$choices['fr']['url'] = home_url( add_query_arg( array() ) );
	}

	if ( ! empty( $choices['ar']['url'] ) && 'ar' !== $current && empty( $choices['fr']['url'] ) ) {
		$choices['fr']['url'] = home_url( '/' );
	}

	$choices['fr']['current'] = 'fr' === $current;
	$choices['ar']['current'] = 'ar' === $current;

	return $choices;
}

/**
 * Render the language switcher select.
 */
function paraatlas_render_language_switcher() {
	$choices = paraatlas_get_language_choices();

	if ( count( $choices ) < 2 ) {
		return;
	}

	$current = paraatlas_get_current_language_code();
	?>
	<form class="pa-switcher-form pa-switcher-form--lang" method="get" action="">
		<label class="screen-reader-text" for="pa-lang-select"><?php esc_html_e( 'Langue', 'paraatlas' ); ?></label>
		<select id="pa-lang-select" class="pa-switcher pa-switcher--lang" data-pa-lang-select aria-label="<?php esc_attr_e( 'Langue', 'paraatlas' ); ?>">
			<?php foreach ( $choices as $code => $choice ) : ?>
				<option value="<?php echo esc_url( $choice['url'] ); ?>" data-lang="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $current ); ?>><?php echo esc_html( $choice['label'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<noscript><button type="submit" class="pa-switcher-go">OK</button></noscript>
	</form>
	<?php
}

/**
 * Render the currency switcher select.
 */
function paraatlas_render_currency_switcher() {
	$current     = paraatlas_get_display_currency();
	$definitions = paraatlas_currency_definitions();
	?>
	<form class="pa-switcher-form pa-switcher-form--currency" method="get" action="">
		<label class="screen-reader-text" for="pa-currency-select"><?php esc_html_e( 'Devise', 'paraatlas' ); ?></label>
		<select id="pa-currency-select" name="pa_currency" class="pa-switcher pa-switcher--currency" data-pa-currency-select aria-label="<?php esc_attr_e( 'Devise', 'paraatlas' ); ?>">
			<?php foreach ( $definitions as $code => $currency ) : ?>
				<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $current ); ?>><?php echo esc_html( $code ); ?></option>
			<?php endforeach; ?>
		</select>
		<noscript><button type="submit" class="pa-switcher-go">OK</button></noscript>
	</form>
	<?php
}

/**
 * Print the first-visit preferences popup in the footer.
 */
function paraatlas_render_preferences_modal() {
	if ( is_admin() || is_customize_preview() || ! function_exists( 'WC' ) ) {
		return;
	}

	$choices     = paraatlas_get_language_choices();
	$current     = paraatlas_get_display_currency();
	$definitions = paraatlas_currency_definitions();
	$current_lng = paraatlas_get_current_language_code();
	?>
	<div class="pa-prefs-modal" id="pa-prefs-modal" hidden>
		<div class="pa-prefs-backdrop" data-pa-prefs-close></div>
		<div class="pa-prefs-dialog" role="dialog" aria-modal="true" aria-labelledby="pa-prefs-title" aria-describedby="pa-prefs-intro" tabindex="-1">
			<button type="button" class="pa-prefs-close" data-pa-prefs-close aria-label="<?php esc_attr_e( 'Fermer', 'paraatlas' ); ?>">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>
			</button>

			<p class="pa-prefs-eyebrow">ParaAtlas</p>
			<h2 class="pa-prefs-title" id="pa-prefs-title"><?php esc_html_e( 'Bienvenue chez ParaAtlas', 'paraatlas' ); ?></h2>
			<p class="pa-prefs-intro" id="pa-prefs-intro"><?php esc_html_e( 'Choisissez votre langue et votre devise. Vous pourrez les modifier à tout moment dans l’en-tête.', 'paraatlas' ); ?></p>

			<fieldset class="pa-prefs-fieldset">
				<legend><?php esc_html_e( 'Langue', 'paraatlas' ); ?></legend>
				<div class="pa-prefs-options pa-prefs-options--grid">
					<?php foreach ( $choices as $code => $choice ) : ?>
						<label class="pa-prefs-option">
							<input type="radio" name="pa-pref-lang" value="<?php echo esc_attr( $code ); ?>" data-url="<?php echo esc_url( $choice['url'] ); ?>" <?php checked( $code, $current_lng ); ?>>
							<span class="pa-prefs-option-label"><?php echo esc_html( 'ar' === $code ? 'العربية' : 'Français' ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<fieldset class="pa-prefs-fieldset">
				<legend><?php esc_html_e( 'Devise', 'paraatlas' ); ?></legend>
				<div class="pa-prefs-options pa-prefs-options--grid pa-prefs-options--currency">
					<?php foreach ( $definitions as $code => $currency ) : ?>
						<label class="pa-prefs-option">
							<input type="radio" name="pa-pref-currency" value="<?php echo esc_attr( $code ); ?>" <?php checked( $code, $current ); ?>>
							<span class="pa-prefs-option-label">
								<strong class="pa-prefs-code"><?php echo esc_html( $code ); ?></strong>
								<span class="pa-prefs-name"><?php echo esc_html( $currency['name'] ); ?></span>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<p class="pa-prefs-note"><?php esc_html_e( 'Les commandes sont enregistrées et payées en MAD (Dirham marocain). Les prix en EUR et USD sont affichés à titre indicatif.', 'paraatlas' ); ?></p>

			<div class="pa-prefs-actions">
				<button type="button" class="pa-btn pa-prefs-confirm" data-pa-prefs-confirm><?php esc_html_e( 'Continuer', 'paraatlas' ); ?></button>
				<button type="button" class="pa-prefs-skip" data-pa-prefs-close><?php esc_html_e( 'Continuer en français et en MAD', 'paraatlas' ); ?></button>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'paraatlas_render_preferences_modal', 5 );
