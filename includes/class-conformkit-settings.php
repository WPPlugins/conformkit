<?php
/**
 * ACSD - Pagina de setări.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Settings {

	const CAP   = 'manage_options';
	const GROUP = 'conformkit_settings';

	/**
	 * ACSD - Meniul din admin.
	 */
	/**
	 * ACSD - Scriptul ecranului de setari, doar pe ecranul nostru.
	 *
	 * @param string $hook Ecranul curent.
	 *
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( ! in_array( $hook, array( 'toplevel_page_conformkit', 'conformkit_page_conformkit-shop' ), true ) ) {
			return;
		}

		wp_enqueue_script(
			'conformkit-admin',
			CONFORMKIT_URL . 'assets/js/conformkit-admin.js',
			array(),
			CONFORMKIT_VERSION,
			true
		);

		// ACSD - iOS-style switch for on/off settings (input.conformkit-switch).
		wp_register_style( 'conformkit-admin', false, array(), CONFORMKIT_VERSION );
		wp_enqueue_style( 'conformkit-admin' );
		wp_add_inline_style(
			'conformkit-admin',
			'input[type=checkbox].conformkit-switch{-webkit-appearance:none;appearance:none;position:relative;width:52px;height:28px;margin:0 8px 0 0;border:0;border-radius:14px;background:#757575;box-shadow:inset 0 1px 3px rgba(0,0,0,.15);cursor:pointer;vertical-align:middle;transition:background .2s}'
			. 'input[type=checkbox].conformkit-switch::before{content:"";position:absolute;top:3px;left:3px;width:22px;height:22px;margin:0;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.3);transition:transform .2s}'
			. 'input[type=checkbox].conformkit-switch:checked{background:#2271b1}'
			. 'input[type=checkbox].conformkit-switch:checked::before{content:"";transform:translateX(24px)}'
			. 'input[type=checkbox].conformkit-switch:focus-visible{outline:2px solid #2271b1;outline-offset:2px}'
			. '@media (prefers-reduced-motion:reduce){input[type=checkbox].conformkit-switch,input[type=checkbox].conformkit-switch::before{transition:none}}'
		);
	}

	/**
	 * @return void
	 */
	public static function menu() {
		add_menu_page(
			__( 'ConformKit', 'conformkit' ),
			__( 'ConformKit', 'conformkit' ),
			self::CAP,
			'conformkit',
			array( __CLASS__, 'page' ),
			'dashicons-shield-alt',
			58
		);
	}

	/**
	 * ACSD - Opțiunile, toate curățate la salvare.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			'conformkit_language',
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => array( __CLASS__, 'sanitize_language' ),
			)
		);

		// ACSD - Checkout and product placements exist only with WooCommerce (otherwise saving would reset them).
		$woo = class_exists( 'WooCommerce' );
		foreach ( $woo ? array( 'conformkit_footer_link', 'conformkit_checkout', 'conformkit_product' ) : array( 'conformkit_footer_link' ) as $key ) {
			register_setting(
				self::GROUP,
				$key,
				array(
					'type'              => 'string',
					'default'           => 'conformkit_product' === $key ? 'off' : 'text',
					'sanitize_callback' => array( __CLASS__, 'sanitize_mode' ),
				)
			);
		}

		$actions = array( 'conformkit_footer_action' => 'link' );
		if ( $woo ) {
			$actions['conformkit_checkout_action'] = 'popup';
			$actions['conformkit_product_action']  = 'popup';
		}
		foreach ( $actions as $key => $default ) {
			register_setting(
				self::GROUP,
				$key,
				array(
					'type'              => 'string',
					'default'           => $default,
					'sanitize_callback' => array( __CLASS__, 'sanitize_action' ),
				)
			);
		}

		register_setting(
			self::GROUP,
			'conformkit_link_target',
			array(
				'type'              => 'string',
				'default'           => 'page',
				'sanitize_callback' => array( __CLASS__, 'sanitize_target' ),
			)
		);

		register_setting(
			self::GROUP,
			'conformkit_custom_url',
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => array( __CLASS__, 'sanitize_custom_url' ),
			)
		);

		ConformKit_Anpc::register( self::GROUP );
		ConformKit_Mediator::register( self::GROUP );
	}

	/**
	 * ACSD - Limba trebuie să fie una oficială, altfel golim.
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return string
	 */
	public static function sanitize_language( $value ) {
		$value = sanitize_key( (string) $value );
		return in_array( $value, ConformKit_Assets::LOCALES, true ) ? $value : '';
	}

	/**
	 * ACSD - Modul de afișare al unei plasări.
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return string
	 */
	public static function sanitize_mode( $value ) {
		$value = sanitize_key( (string) $value );
		return in_array( $value, ConformKit_Notice::MODES, true ) ? $value : 'off';
	}

	/**
	 * ACSD - Ce face clicul pe o plasare.
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return string
	 */
	public static function sanitize_action( $value ) {
		$value = sanitize_key( (string) $value );
		return in_array( $value, ConformKit_Notice::ACTIONS, true ) ? $value : 'link';
	}

	/**
	 * ACSD - Destinația linkului.
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return string
	 */
	public static function sanitize_target( $value ) {
		return 'custom' === sanitize_key( (string) $value ) ? 'custom' : 'page';
	}

	/**
	 * ACSD - URL propriu: doar http/https, altfel golim și rămâne pagina proprie.
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return string
	 */
	public static function sanitize_custom_url( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		$value = esc_url_raw( $value, array( 'http', 'https' ) );

		return $value ? $value : '';
	}

	/**
	 * ACSD - Fraza pentru fallback-ul pe engleză, cu limbile care lipsesc.
	 *
	 * @param array<mixed> $missing Coduri de limbă.
	 * @return string Text neescapat.
	 */
	public static function fallback_message( $missing ) {
		return sprintf(
			/* translators: %s: the missing language(s), e.g. "Français (FR), Nederlands (NL)" */
			__( 'The notice is shown in English because the file for %s is missing. The regulation requires the language of the country where the goods are offered.', 'conformkit' ),
			implode( ', ', array_map( array( 'ConformKit_Assets', 'language_name' ), $missing ) )
		);
	}

	/**
	 * ACSD - Avertisment pe toate ecranele din admin, cât timp anunțul lipsește
	 * sau cade pe engleză. Nu se poate închide: dispare când se rezolvă cauza.
	 * Pe ecranul ConformKit nu se repetă, acolo e deja în pagină.
	 *
	 * @return void
	 */
	public static function admin_notice() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'toplevel_page_conformkit' === $screen->id ) {
			return;
		}

		if ( ! ConformKit_Assets::installed() ) {
			// ACSD - Fraza trimite deja spre meniu, nu mai adăugăm link.
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'ConformKit: the official Commission files are not installed yet. Open ConformKit in the admin menu.', 'conformkit' )
			);
			return;
		}

		// ACSD - Pagina anunțului există, dar nu e publicată: linkurile dispar, deci spunem asta.
		$page_id = (int) get_option( 'conformkit_page_id', 0 );
		$status  = $page_id ? get_post_status( $page_id ) : false;
		if ( $status && 'publish' !== $status && 'trash' !== $status && 'custom' !== get_option( 'conformkit_link_target', 'page' ) ) {
			printf(
				'<div class="notice notice-error"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'ConformKit: the notice page is not published, so the footer and checkout links are hidden.', 'conformkit' ),
				esc_url( get_edit_post_link( $page_id ) ),
				esc_html__( 'Edit the page', 'conformkit' )
			);
		} elseif ( 'trash' === $status && 'custom' !== get_option( 'conformkit_link_target', 'page' ) && current_user_can( 'publish_pages' ) ) {
			// ACSD - La gunoi: n-o refacem singuri (a fost alegerea comerciantului), dar spunem ce lipsește.
			printf(
				'<div class="notice notice-error"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'ConformKit: the notice page is in the trash, so the footer and checkout links are hidden. Restore it, or choose your own page in ConformKit.', 'conformkit' ),
				esc_url( admin_url( 'edit.php?post_status=trash&post_type=page' ) ),
				esc_html__( 'Open the trash', 'conformkit' )
			);
		}

		$missing = ConformKit_Assets::missing_languages();
		if ( ! $missing ) {
			return;
		}

		$message = 'ConformKit: ' . self::fallback_message( $missing );

		printf(
			'<div class="notice notice-error"><p>%s <a href="%s">%s</a></p></div>',
			esc_html( $message ),
			esc_url( admin_url( 'admin.php?page=conformkit' ) ),
			esc_html__( 'Open ConformKit', 'conformkit' )
		);
	}

	/**
	 * ACSD - Selectorul de mod pentru o plasare.
	 *
	 * @param string $option Numele opțiunii.
	 *
	 * @return void
	 * @param string $fallback Valoarea.
	 */
	private static function action_select( $option, $fallback ) {
		$current = ConformKit_Notice::action( $option, $fallback );
		$labels  = array(
			'link'  => __( 'Go to the page', 'conformkit' ),
			'popup' => __( 'Open the notice in a popup', 'conformkit' ),
		);
		?>
		<select name="<?php echo esc_attr( $option ); ?>" aria-label="<?php esc_attr_e( 'When clicked', 'conformkit' ); ?>">
			<?php foreach ( $labels as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * ACSD - On/off switch for a placement; when on, the display and click options show.
	 * Off: the mode select is disabled, so only the hidden "off" is sent.
	 *
	 * @param string $option          Mode option.
	 * @param string $fallback        Default mode.
	 * @param string $action          Action option.
	 * @param string $action_fallback Default action.
	 * @param string $label           Accessible name of the switch.
	 * @param string $after           Extra HTML inside the options (already escaped).
	 * @return void
	 */
	private static function placement( $option, $fallback, $action, $action_fallback, $label, $after = '' ) {
		$current = ConformKit_Notice::display_mode( $option, $fallback );
		$on      = 'off' !== $current;
		$box     = $option . '-options';
		$labels  = array(
			'text'      => __( 'Text only', 'conformkit' ),
			'icon_text' => __( 'Icon and text', 'conformkit' ),
			'icon'      => __( 'Icon only', 'conformkit' ),
		);
		?>
		<p>
			<input type="checkbox" class="conformkit-switch" role="switch" id="<?php echo esc_attr( $option . '-switch' ); ?>" data-conformkit-switch aria-controls="<?php echo esc_attr( $box ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" <?php checked( $on ); ?>>
		</p>
		<input type="hidden" name="<?php echo esc_attr( $option ); ?>" value="off">
		<div id="<?php echo esc_attr( $box ); ?>" class="conformkit-switch-options" <?php echo $on ? '' : 'hidden'; ?>>
			<select name="<?php echo esc_attr( $option ); ?>" aria-label="<?php esc_attr_e( 'How it looks', 'conformkit' ); ?>" data-conformkit-off-disable <?php disabled( ! $on ); ?>>
				<?php foreach ( $labels as $value => $text ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>>
						<?php echo esc_html( $text ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php self::action_select( $action, $action_fallback ); ?>
			<?php echo $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the caller. ?>
		</div>
		<?php
	}

	/**
	 * ACSD - Ecranul de setări.
	 *
	 * @return void
	 */
	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'conformkit' ) );
		}

		$installed = ConformKit_Assets::installed();
		$available = ConformKit_Assets::available_languages();
		$missing   = ConformKit_Assets::missing_languages();
		$page_id   = (int) get_option( 'conformkit_page_id', 0 );

		// ACSD - Site într-o limbă din afara UE: anunțul iese în engleză, o spunem ca atare.
		$shown = ConformKit_Assets::site_languages();
		if ( ! $shown ) {
			$shown = array( ConformKit_Assets::served_language( ConformKit_Assets::FALLBACK ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'ConformKit', 'conformkit' ); ?></h1>

			<?php if ( ! $installed ) : ?>
				<div class="notice notice-error">
					<p><strong><?php esc_html_e( 'The official Commission files are missing.', 'conformkit' ); ?></strong></p>
					<p><?php esc_html_e( 'Place them as assets/notices/<language>/notice.jpg before the notice can be displayed. ConformKit never draws its own version of the notice.', 'conformkit' ); ?></p>
				</div>
			<?php elseif ( $missing ) : ?>
				<div class="notice notice-error">
					<p><?php echo esc_html( self::fallback_message( $missing ) ); ?></p>
				</div>
			<?php else : ?>
				<div class="notice notice-success">
					<p>
						<?php
						printf(
							/* translators: %1$d: number of languages, %2$s: the site's languages, e.g. "Français (FR), Nederlands (NL)" */
							esc_html__( 'Official files installed for %1$d languages. This site currently shows: %2$s.', 'conformkit' ),
							count( $available ),
							esc_html( implode( ', ', array_map( array( 'ConformKit_Assets', 'language_name' ), $shown ) ) )
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<form action="options.php" method="post">
				<?php settings_fields( self::GROUP ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="conformkit_language"><?php esc_html_e( 'Language', 'conformkit' ); ?></label></th>
						<td>
							<select name="conformkit_language" id="conformkit_language">
								<option value=""><?php esc_html_e( 'Follow the site language', 'conformkit' ); ?></option>
								<?php foreach ( ConformKit_Assets::LOCALES as $code ) : ?>
									<option value="<?php echo esc_attr( $code ); ?>" <?php selected( get_option( 'conformkit_language', '' ), $code ); ?>>
										<?php echo esc_html( strtoupper( $code ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'The notice must be in the language of the country where the goods are offered. WPML and Polylang are followed automatically.', 'conformkit' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Link in the footer', 'conformkit' ); ?></th>
						<td>
							<?php self::placement( 'conformkit_footer_link', 'text', 'conformkit_footer_action', 'link', __( 'Link in the footer', 'conformkit' ) ); ?>
						</td>
					</tr>
					<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Reminder at the WooCommerce checkout', 'conformkit' ); ?></th>
						<td>
							<?php
							self::placement(
								'conformkit_checkout',
								'text',
								'conformkit_checkout_action',
								'popup',
								__( 'Reminder at the WooCommerce checkout', 'conformkit' ),
								'<p class="description">' . esc_html__( 'The popup shows the official notice without taking the customer away from the checkout. Without JavaScript the link still opens the page.', 'conformkit' ) . '</p>'
								. '<p class="description">' . esc_html__( 'The shortcode [conformkit_notice] places the notice itself anywhere else.', 'conformkit' ) . '</p>'
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'On the WooCommerce product page', 'conformkit' ); ?></th>
						<td>
							<?php
							self::placement(
								'conformkit_product',
								'off',
								'conformkit_product_action',
								'popup',
								__( 'On the WooCommerce product page', 'conformkit' ),
								'<p class="description">' . esc_html__( 'Under the add to cart button, on every product.', 'conformkit' ) . '</p>'
							);
							?>
						</td>
					</tr>
					<?php endif; ?>
					<?php
					// ACSD - Only useful while at least one placement is on.
					$any_on = 'off' !== ConformKit_Notice::display_mode( 'conformkit_footer_link', 'text' ) || ( class_exists( 'WooCommerce' ) && ( 'off' !== ConformKit_Notice::display_mode( 'conformkit_checkout', 'text' ) || 'off' !== ConformKit_Notice::display_mode( 'conformkit_product', 'off' ) ) );
					?>
					<tr id="conformkit-target-row" data-conformkit-any="conformkit_footer_link-switch conformkit_checkout-switch conformkit_product-switch" <?php echo $any_on ? '' : 'hidden'; ?>>
						<th scope="row"><?php esc_html_e( 'Where the link points', 'conformkit' ); ?></th>
						<td>
							<?php $target = get_option( 'conformkit_link_target', 'page' ); ?>
							<label>
								<input type="radio" name="conformkit_link_target" value="page" <?php checked( $target, 'page' ); ?> data-conformkit-target />
								<?php esc_html_e( 'The page created by ConformKit', 'conformkit' ); ?>
							</label><br />
							<label>
								<input type="radio" name="conformkit_link_target" value="custom" <?php checked( $target, 'custom' ); ?> data-conformkit-target />
								<?php esc_html_e( 'A page of my own', 'conformkit' ); ?>
							</label>
							<p id="conformkit-custom-url" <?php echo 'custom' === $target ? '' : 'hidden'; ?>>
								<input type="url" class="regular-text code" name="conformkit_custom_url" inputmode="url"
									placeholder="https://" value="<?php echo esc_attr( get_option( 'conformkit_custom_url', '' ) ); ?>" />
							</p>
							<p class="description">
								<strong><?php esc_html_e( 'The page you point to must display the notice itself.', 'conformkit' ); ?></strong>
								<?php esc_html_e( 'The regulation requires the notice to be shown, not merely linked. ConformKit cannot check a page it did not build. Leave the field empty and the link falls back to the ConformKit page.', 'conformkit' ); ?>
							</p>
						</td>
					</tr>
					<?php ConformKit_Anpc::row(); ?>
					<?php ConformKit_Mediator::row(); ?>
					<?php if ( $page_id ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Notice page', 'conformkit' ); ?></th>
						<td>
							<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $page_id ) ); ?></a>
						</td>
					</tr>
					<?php endif; ?>
				</table>

				<?php submit_button(); ?>
			</form>



			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<hr />
			<h2><?php esc_html_e( 'For WooCommerce shops', 'conformkit' ); ?></h2>
			<p>
				<?php esc_html_e( 'The withdrawal button, the model withdrawal form, the lowest price of the last 30 days, the GARAN label, product safety information and the defect claim form are under ConformKit > Shop. Each one is off until you turn it on.', 'conformkit' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=conformkit-shop' ) ); ?>"><?php esc_html_e( 'Open the shop settings', 'conformkit' ); ?></a>
			</p>
			<?php endif; ?>

			<?php ConformKit_Odr::section(); ?>

			<hr />
			<h2><?php esc_html_e( 'Legal', 'conformkit' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'The notice and label templates are published by the European Commission and reused under CC BY 4.0 (Decision 2011/833/EU). ConformKit is an independent product and is not affiliated with, nor endorsed by, the European Commission. Responsibility for the data entered and for displaying the notice correctly remains with the trader.', 'conformkit' ); ?>
			</p>
		</div>
		<?php
	}
}
