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
	 * ACSD - Scriptul ecranului de setari, doar pe ecranul nostru.
	 *
	 * @param string $hook Ecranul curent.
	 *
	 * @return void
	 */
	public static function enqueue( $hook ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Hook argument; the page slug decides.
		// ACSD - Every ConformKit screen (free and Pro) shares the admin shell; the hook name changes with a white-label menu, the slug does not.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the screen.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'conformkit' !== $page && 0 !== strpos( $page, 'conformkit-' ) ) {
			return;
		}

		wp_enqueue_script(
			'conformkit-admin',
			CONFORMKIT_URL . 'assets/js/conformkit-admin.js',
			array(),
			CONFORMKIT_VERSION,
			true
		);
		wp_localize_script(
			'conformkit-admin',
			'conformkitAdmin',
			array(
				'copied'  => __( 'Copied', 'conformkit' ),
				'copy'    => __( 'Copy', 'conformkit' ),
				'unsaved' => __( 'unsaved changes', 'conformkit' ),
			)
		);
		wp_enqueue_style( 'conformkit-admin', CONFORMKIT_URL . 'assets/css/conformkit-admin.css', array(), CONFORMKIT_VERSION );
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
		ConformKit_Countries::register( self::GROUP );
		ConformKit_Complaints_Book::register( self::GROUP );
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
	 * ACSD - Click action select for a placement.
	 *
	 * @param string $option   Option name.
	 * @param string $fallback Default.
	 * @return void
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
	 * ACSD - One placement row: switch, icon, label, look + click selects, live preview, note.
	 * Off: the mode select is disabled, so only the hidden "off" is sent.
	 *
	 * @param string $option          Mode option.
	 * @param string $fallback        Default mode.
	 * @param string $action          Action option.
	 * @param string $action_fallback Default action.
	 * @param string $label           Row label.
	 * @param string $icon            Icon name.
	 * @param string $link_text       Text of the link on the site (for the preview).
	 * @param string $note            Note under the row (plain text).
	 * @return void
	 */
	private static function placement( $option, $fallback, $action, $action_fallback, $label, $icon, $link_text, $note = '' ) {
		$current = ConformKit_Notice::display_mode( $option, $fallback );
		$on      = 'off' !== $current;
		$box     = $option . '-options';
		$labels  = array(
			'text'      => __( 'Text only', 'conformkit' ),
			'icon_text' => __( 'Icon and text', 'conformkit' ),
			'icon'      => __( 'Icon only', 'conformkit' ),
		);
		?>
		<div class="ck-row">
			<input type="checkbox" class="conformkit-switch" role="switch" id="<?php echo esc_attr( $option . '-switch' ); ?>" data-conformkit-switch aria-controls="<?php echo esc_attr( $box ); ?>" <?php checked( $on ); ?>>
			<div class="ck-row__main">
				<label class="ck-row__head" for="<?php echo esc_attr( $option . '-switch' ); ?>"><?php ConformKit_Admin_UI::e_icon( $icon ); ?><?php echo esc_html( $label ); ?></label>
				<input type="hidden" name="<?php echo esc_attr( $option ); ?>" value="off">
				<div id="<?php echo esc_attr( $box ); ?>" class="ck-opts" <?php echo $on ? '' : 'hidden'; ?>>
					<div class="ck-selects">
						<select name="<?php echo esc_attr( $option ); ?>" aria-label="<?php esc_attr_e( 'How it looks', 'conformkit' ); ?>" data-conformkit-off-disable data-ck-mode="<?php echo esc_attr( $option ); ?>" <?php disabled( ! $on ); ?>>
							<?php foreach ( $labels as $value => $text ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $on ? $current : 'text', $value ); ?>>
									<?php echo esc_html( $text ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<?php self::action_select( $action, $action_fallback ); ?>
					</div>
					<div><span class="ck-preview" data-ck-preview="<?php echo esc_attr( $option ); ?>" data-mode="<?php echo esc_attr( $on ? $current : 'text' ); ?>">
						<?php esc_html_e( 'Preview:', 'conformkit' ); ?>
						<span class="ck-preview__link"><?php echo ConformKit_Notice::icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span class="ck-preview__text"><?php echo esc_html( $link_text ); ?></span></span>
					</span></div>
					<?php if ( '' !== $note ) : ?>
						<p class="ck-note"><?php echo esc_html( $note ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * ACSD - Language of the notice (Display tab and setup wizard).
	 *
	 * @return void
	 */
	public static function language_card() {
		?>
		<div class="ck-card ck-card--row">
			<div class="ck-card__half">
				<h3><label for="conformkit_language"><?php esc_html_e( 'Language', 'conformkit' ); ?></label></h3>
				<p class="ck-muted"><?php esc_html_e( 'The notice must be in the language of the country where the goods are offered.', 'conformkit' ); ?></p>
			</div>
			<div class="ck-card__half">
				<select name="conformkit_language" id="conformkit_language">
					<option value=""><?php esc_html_e( 'Follow the site language', 'conformkit' ); ?></option>
					<?php foreach ( ConformKit_Assets::LOCALES as $code ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( get_option( 'conformkit_language', '' ), $code ); ?>>
							<?php echo esc_html( ConformKit_Assets::language_name( $code ) ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<p class="ck-note"><?php esc_html_e( 'WPML and Polylang are followed automatically.', 'conformkit' ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * ACSD - The placement rows this site has (Display tab and setup wizard).
	 *
	 * @return void
	 */
	public static function placements() {
		self::placement( 'conformkit_footer_link', 'text', 'conformkit_footer_action', 'link', __( 'Link in the footer', 'conformkit' ), 'footer', __( 'Legal guarantee', 'conformkit' ) );
		if ( class_exists( 'WooCommerce' ) ) {
			self::placement( 'conformkit_checkout', 'text', 'conformkit_checkout_action', 'popup', __( 'Reminder at the WooCommerce checkout', 'conformkit' ), 'bag', __( 'Your legal guarantee of conformity', 'conformkit' ), __( 'The popup shows the official notice without leaving the checkout. Without JavaScript, the link still opens the page.', 'conformkit' ) );
			self::placement( 'conformkit_product', 'off', 'conformkit_product_action', 'popup', __( 'On the WooCommerce product page', 'conformkit' ), 'tag', __( 'Legal guarantee of conformity', 'conformkit' ), __( 'Under the add to cart button, on every product.', 'conformkit' ) );
		}
	}

	/**
	 * ACSD - Settings screen: header, tabs, one form with three panels, Advanced outside the form.
	 *
	 * @return void
	 */
	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'conformkit' ) );
		}

		$installed = ConformKit_Assets::installed();
		$missing   = ConformKit_Assets::missing_languages();
		$page_id   = (int) get_option( 'conformkit_page_id', 0 );
		$tab       = ConformKit_Admin_UI::current_tab();
		$woo       = class_exists( 'WooCommerce' );
		$target    = get_option( 'conformkit_link_target', 'page' );
		// ACSD - "Where the link points" only matters while at least one placement is on.
		$any_on = 'off' !== ConformKit_Notice::display_mode( 'conformkit_footer_link', 'text' ) || ( $woo && ( 'off' !== ConformKit_Notice::display_mode( 'conformkit_checkout', 'text' ) || 'off' !== ConformKit_Notice::display_mode( 'conformkit_product', 'off' ) ) );
		?>
		<div class="wrap ck-admin">
			<?php ConformKit_Admin_UI::header( 'conformkit', 'advanced' === $tab ? '' : ConformKit_Admin_UI::save_button( 'conformkit-settings-form' ) ); ?>
			<div class="ck-body">
				<hr class="wp-header-end">
				<?php settings_errors(); ?>
				<?php if ( ! $installed ) : ?>
					<div class="notice notice-error">
						<p><strong><?php esc_html_e( 'The official Commission files are missing.', 'conformkit' ); ?></strong></p>
						<p><?php esc_html_e( 'Place them as assets/notices/<language>/notice.jpg before the notice can be displayed. ConformKit never draws its own version of the notice.', 'conformkit' ); ?></p>
					</div>
				<?php elseif ( $missing ) : ?>
					<div class="notice notice-error"><p><?php echo esc_html( self::fallback_message( $missing ) ); ?></p></div>
				<?php endif; ?>

				<form action="options.php" method="post" id="conformkit-settings-form">
					<?php settings_fields( self::GROUP ); ?>

					<section class="ck-panel" id="ck-panel-general" data-ck-panel="general" <?php echo 'general' === $tab ? '' : 'hidden'; ?>>
						<?php ConformKit_Admin_UI::title( __( 'Legal guarantee notice', 'conformkit' ), __( 'General', 'conformkit' ), __( 'The official EU notice on the legal guarantee of conformity, shown on your site in the right language.', 'conformkit' ) ); ?>
						<div class="ck-grid">
							<div class="ck-card">
								<div class="ck-head-row"><?php echo ConformKit_Admin_UI::tile( 'file' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><h3><?php esc_html_e( 'Notice page', 'conformkit' ); ?></h3></div>
								<p class="ck-muted"><?php esc_html_e( 'ConformKit created this page on activation. It shows the official notice in the language of the site.', 'conformkit' ); ?></p>
								<dl class="ck-facts">
									<div>
										<dt class="ck-sub"><?php esc_html_e( 'Page', 'conformkit' ); ?></dt>
										<dd>
											<?php if ( $page_id && get_post( $page_id ) ) : ?>
												<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $page_id ) ); ?></a>
											<?php else : ?>
												<?php esc_html_e( 'Not created yet', 'conformkit' ); ?>
											<?php endif; ?>
										</dd>
									</div>
									<div>
										<dt class="ck-sub"><?php esc_html_e( 'Status', 'conformkit' ); ?></dt>
										<dd>
											<?php if ( $page_id && 'publish' === get_post_status( $page_id ) ) : ?>
												<span class="ck-pill ck-pill--ok"><span class="ck-dot" aria-hidden="true"></span><?php esc_html_e( 'Published', 'conformkit' ); ?></span>
											<?php else : ?>
												<span class="ck-pill ck-pill--err"><span class="ck-dot" aria-hidden="true"></span><?php esc_html_e( 'Not published', 'conformkit' ); ?></span>
											<?php endif; ?>
										</dd>
									</div>
									<div>
										<dt class="ck-sub"><?php esc_html_e( 'Official files', 'conformkit' ); ?></dt>
										<dd>
											<?php
											/* translators: %d: number of languages */
											echo esc_html( sprintf( _n( '%d language', '%d languages', count( ConformKit_Assets::available_languages() ), 'conformkit' ), count( ConformKit_Assets::available_languages() ) ) );
											?>
										</dd>
									</div>
								</dl>
								<div class="ck-stack">
									<span class="ck-label"><?php esc_html_e( 'Shortcode', 'conformkit' ); ?></span>
									<?php ConformKit_Admin_UI::copy_box( '[conformkit_notice]' ); ?>
									<p class="ck-note"><?php esc_html_e( 'The shortcode places the notice itself anywhere else.', 'conformkit' ); ?></p>
								</div>
								<div><a class="button ck-btn" href="<?php echo esc_url( ConformKit_Setup::url( 'shop' ) ); ?>"><?php esc_html_e( 'Run the setup again', 'conformkit' ); ?></a></div>
							</div>
							<div class="ck-col">
								<?php if ( $woo ) : ?>
								<div class="ck-card">
									<div class="ck-head-row"><?php echo ConformKit_Admin_UI::tile( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><h3><?php esc_html_e( 'For WooCommerce shops', 'conformkit' ); ?></h3></div>
									<p class="ck-muted"><?php esc_html_e( 'The withdrawal button, the model withdrawal form, the lowest price of the last 30 days, the GARAN label, product safety information and the defect claim form are under ConformKit > Shop. Each one is off until you turn it on.', 'conformkit' ); ?></p>
									<ul class="ck-mods">
										<?php
										$mods = array(
											'withdrawal_enabled' => __( 'Withdrawal button', 'conformkit' ),
											'prices_enabled'     => __( 'Lowest price of the last 30 days', 'conformkit' ),
											'garan_enabled'      => __( 'GARAN durability label', 'conformkit' ),
											'claims_enabled'     => __( 'Defect claims (legal guarantee)', 'conformkit' ),
										);
										foreach ( $mods as $key => $label ) :
											$mod_on = 'yes' === ConformKit_Shop_Settings::get( $key );
											?>
											<li><span><?php echo esc_html( $label ); ?></span><span class="ck-pill <?php echo $mod_on ? 'ck-pill--ok' : 'ck-pill--muted'; ?>"><?php echo $mod_on ? esc_html__( 'On', 'conformkit' ) : esc_html__( 'Off', 'conformkit' ); ?></span></li>
										<?php endforeach; ?>
									</ul>
									<div><a class="button ck-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=conformkit-shop' ) ); ?>"><?php esc_html_e( 'Open the shop settings', 'conformkit' ); ?></a></div>
								</div>
								<?php endif; ?>
								<div class="ck-card ck-card--soft">
									<h3><?php esc_html_e( 'Legal', 'conformkit' ); ?></h3>
									<p class="ck-note"><?php esc_html_e( 'The notice and label templates are published by the European Commission and reused under CC BY 4.0 (Decision 2011/833/EU). ConformKit is an independent product and is not affiliated with, nor endorsed by, the European Commission. Responsibility for the data entered and for displaying the notice correctly remains with the trader.', 'conformkit' ); ?></p>
								</div>
							</div>
						</div>
					</section>

					<section class="ck-panel" id="ck-panel-display" data-ck-panel="display" <?php echo 'display' === $tab ? '' : 'hidden'; ?>>
						<?php ConformKit_Admin_UI::title( __( 'Legal guarantee notice', 'conformkit' ), __( 'Display', 'conformkit' ), __( 'Where the link to the notice is shown on your site, how it looks and which page it opens.', 'conformkit' ) ); ?>
						<div class="ck-grid">
							<div class="ck-col">
								<?php self::language_card(); ?>

								<div class="ck-card">
									<div>
										<h3><?php esc_html_e( 'Where the notice appears', 'conformkit' ); ?></h3>
										<p class="ck-muted"><?php esc_html_e( 'Choose where and how the link to the notice is shown on your site.', 'conformkit' ); ?></p>
									</div>
									<div class="ck-rows">
										<?php self::placements(); ?>
									</div>
									<div class="ck-stack ck-divide">
										<span class="ck-label"><?php esc_html_e( 'Shortcode: places the notice itself anywhere', 'conformkit' ); ?></span>
										<?php ConformKit_Admin_UI::copy_box( '[conformkit_notice]' ); ?>
									</div>
								</div>
							</div>

							<div class="ck-card" id="conformkit-target-row" data-conformkit-any="conformkit_footer_link-switch conformkit_checkout-switch conformkit_product-switch" <?php echo $any_on ? '' : 'hidden'; ?>>
								<div>
									<h3><?php esc_html_e( 'Where the link points', 'conformkit' ); ?></h3>
									<p class="ck-muted"><?php esc_html_e( 'Choose which page displays the notice.', 'conformkit' ); ?></p>
								</div>
								<div class="ck-choices">
									<label class="ck-choice">
										<span class="ck-choice__title"><input type="radio" name="conformkit_link_target" value="page" <?php checked( $target, 'page' ); ?> data-conformkit-target /><?php esc_html_e( 'The page created by ConformKit', 'conformkit' ); ?></span>
										<span class="ck-note"><?php esc_html_e( 'Shows the official notice, kept in step with the plugin.', 'conformkit' ); ?></span>
										<span><span class="ck-pill ck-pill--ok"><?php esc_html_e( 'Recommended', 'conformkit' ); ?></span></span>
									</label>
									<label class="ck-choice">
										<span class="ck-choice__title"><input type="radio" name="conformkit_link_target" value="custom" <?php checked( $target, 'custom' ); ?> data-conformkit-target /><?php esc_html_e( 'A page of my own', 'conformkit' ); ?></span>
										<span class="ck-note"><?php esc_html_e( 'Any page on your site, by its address.', 'conformkit' ); ?></span>
										<span class="ck-url" id="conformkit-custom-url" <?php echo 'custom' === $target ? '' : 'hidden'; ?>>
											<input type="url" class="code" name="conformkit_custom_url" inputmode="url" aria-label="<?php esc_attr_e( 'Address of your page', 'conformkit' ); ?>"
												placeholder="https://" value="<?php echo esc_attr( get_option( 'conformkit_custom_url', '' ) ); ?>" />
										</span>
									</label>
								</div>
								<div class="ck-alert ck-alert--warn" role="note">
									<?php ConformKit_Admin_UI::e_icon( 'alert' ); ?>
									<div>
										<p><strong><?php esc_html_e( 'The page you point to must display the notice itself.', 'conformkit' ); ?></strong> <?php esc_html_e( 'The regulation requires the notice to be shown, not merely linked.', 'conformkit' ); ?></p>
										<p><?php esc_html_e( 'ConformKit cannot check a page it did not build. Leave the field empty and the link falls back to the ConformKit page.', 'conformkit' ); ?></p>
									</div>
								</div>
							</div>
						</div>
					</section>

					<section class="ck-panel" id="ck-panel-country" data-ck-panel="country" <?php echo 'country' === $tab ? '' : 'hidden'; ?>>
						<?php ConformKit_Admin_UI::title( __( 'Legal guarantee notice', 'conformkit' ), __( 'Country rules', 'conformkit' ), __( 'Choose the country of your shop to see what it asks you to show, besides the legal guarantee notice.', 'conformkit' ) ); ?>
						<div class="ck-col">
							<?php ConformKit_Countries::card(); ?>
							<?php ConformKit_Anpc::row(); ?>
							<?php ConformKit_Complaints_Book::row(); ?>
							<?php ConformKit_Mediator::row(); ?>
						</div>
					</section>
				</form>

				<section class="ck-panel" id="ck-panel-advanced" data-ck-panel="advanced" <?php echo 'advanced' === $tab ? '' : 'hidden'; ?>>
					<?php ConformKit_Admin_UI::title( __( 'Maintenance', 'conformkit' ), __( 'Advanced', 'conformkit' ) ); ?>
					<div class="ck-card" id="conformkit-odr">
						<?php ConformKit_Odr::section(); ?>
					</div>
				</section>
			</div>
		</div>
		<?php
	}
}
