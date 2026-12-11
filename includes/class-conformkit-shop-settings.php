<?php
/**
 * ACSD - Setările pentru magazin (WooCommerce): retragere, firmă, Omnibus, GARAN, reclamații, pluginul companion pentru câmpurile de produs.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Shop_Settings {

	const CAP   = 'manage_woocommerce';
	const GROUP = 'conformkit_shop_settings';
	const SLUG  = 'conformkit-shop';

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_notices', array( __CLASS__, 'setup_notice' ) );
		add_action( 'admin_post_conformkit_create_page', array( __CLASS__, 'create_page' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'cap' ) );
		// ACSD - Clean on every save, also from WP-CLI or code (register() runs only in admin).
		add_filter( 'sanitize_option_conformkit_withdrawal_label', 'sanitize_text_field' );
	}

	/**
	 * @return mixed
	 */
	public static function cap() {
		// ACSD - Without WooCommerce nobody has manage_woocommerce: administrators manage it.
		return class_exists( 'WooCommerce' ) ? self::CAP : 'manage_options';
	}

	/**
	 * ACSD - Valoarea unei opțiuni, cu implicitul ei.
	 *
	 * @param string $key Cheia fără prefix.
	 * @return mixed
	 */
	public static function get( $key ) {
		$defaults = self::defaults();
		return get_option( 'conformkit_' . $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
	}

	/**
	 * ACSD - Valorile implicite.
	 *
	 * @return array<mixed>
	 */
	public static function defaults() {
		return array(
			'withdrawal_enabled' => 'no',
			'withdrawal_page'    => 0,
			'withdrawal_days'    => 14,
			'withdrawal_footer'  => 'yes',
			'withdrawal_notify'  => '',
			'withdrawal_label'   => '',
			'trader_name'        => '',
			'trader_cui'         => '',
			'trader_regcom'      => '',
			'trader_capital'     => '',
			'trader_address'     => '',
			'trader_return'      => '',
			'company_footer'     => 'no',
			'trader_phone'       => '',
			'trader_email'       => '',
			'prices_enabled'     => 'no',
			'garan_enabled'      => 'no',
			'garan_display'      => 'nested',
			'claims_enabled'     => 'no',
			'claims_page'        => 0,
			'prices_fallback'    => 'hide',
		);
	}

	/**
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'conformkit',
			class_exists( 'WooCommerce' ) ? __( 'ConformKit shop', 'conformkit' ) : __( 'Withdrawal and company', 'conformkit' ),
			class_exists( 'WooCommerce' ) ? __( 'Shop', 'conformkit' ) : __( 'Withdrawal', 'conformkit' ),
			self::cap(),
			self::SLUG,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * @return void
	 */
	public static function register() {
		// ACSD - WooCommerce-only settings are registered only with WooCommerce (otherwise saving would reset them).
		$woo  = class_exists( 'WooCommerce' );
		$keys = array( 'withdrawal_enabled', 'withdrawal_footer', 'company_footer' );
		if ( $woo ) {
			$keys = array_merge( $keys, array( 'prices_enabled', 'garan_enabled', 'claims_enabled' ) );
		}
		foreach ( $keys as $key ) {
			register_setting(
				self::GROUP,
				'conformkit_' . $key,
				array(
					'type'              => 'string',
					'default'           => 'no',
					'sanitize_callback' => array( __CLASS__, 'sanitize_yes_no' ),
				)
			);
		}

		register_setting(
			self::GROUP,
			'conformkit_withdrawal_page',
			array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => array( __CLASS__, 'sanitize_page' ),
			)
		);

		if ( $woo ) {
			register_setting(
				self::GROUP,
				'conformkit_claims_page',
				array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => array( __CLASS__, 'sanitize_page' ),
				)
			);
		}

		if ( $woo ) {
			register_setting(
				self::GROUP,
				'conformkit_garan_display',
				array(
					'type'              => 'string',
					'default'           => 'nested',
					'sanitize_callback' => array( __CLASS__, 'sanitize_garan_display' ),
				)
			);
		}

		register_setting(
			self::GROUP,
			'conformkit_withdrawal_days',
			array(
				'type'              => 'integer',
				'default'           => 14,
				'sanitize_callback' => array( __CLASS__, 'sanitize_days' ),
			)
		);

		foreach ( array( 'withdrawal_notify', 'trader_email' ) as $key ) {
			register_setting(
				self::GROUP,
				'conformkit_' . $key,
				array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_email',
				)
			);
		}

		foreach ( array( 'trader_name', 'trader_phone', 'trader_cui', 'trader_regcom', 'trader_capital', 'withdrawal_label' ) as $key ) {
			register_setting(
				self::GROUP,
				'conformkit_' . $key,
				array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
		}

		foreach ( array( 'trader_address', 'trader_return' ) as $key ) {
			register_setting(
				self::GROUP,
				'conformkit_' . $key,
				array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => array( __CLASS__, 'sanitize_address' ),
				)
			);
		}

		if ( $woo ) {
			register_setting(
				self::GROUP,
				'conformkit_prices_fallback',
				array(
					'type'              => 'string',
					'default'           => 'hide',
					'sanitize_callback' => array( __CLASS__, 'sanitize_fallback' ),
				)
			);
		}
	}

	/**
	 * ACSD - Bifele trimit "yes" sau nimic.
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return string
	 */
	public static function sanitize_yes_no( $value ) {
		return 'yes' === $value ? 'yes' : 'no';
	}

	/**
	 * ACSD - Doar o pagină publicată.
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return int
	 */
	public static function sanitize_page( $value ) {
		$id = absint( $value );
		return ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) ? $id : 0;
	}

	/**
	 * ACSD - Termenul de retragere: minimum 14 zile, cât cere legea.
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return int
	 */
	public static function sanitize_days( $value ) {
		return min( 365, max( 14, absint( $value ) ) );
	}

	/**
	 * ACSD - Adresa pe un singur rând.
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return string
	 */
	public static function sanitize_address( $value ) {
		return trim( preg_replace( '/\s*\n\s*/', ', ', sanitize_textarea_field( (string) $value ) ) );
	}

	/**
	 * ACSD - Ce arătăm când istoricul are sub 30 de zile.
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return string
	 */
	public static function sanitize_fallback( $value ) {
		return in_array( $value, array( 'regular', 'hide' ), true ) ? $value : 'hide';
	}

	/**
	 * ACSD - GARAN: eticheta întreagă sau afișarea imbricată (doar online).
	 *
	 * @param mixed $value Valoarea trimisă.
	 * @return string
	 */
	public static function sanitize_garan_display( $value ) {
		return in_array( $value, array( 'nested', 'full' ), true ) ? $value : 'nested';
	}

	/**
	 * ACSD - Pagina de reclamații aleasă, dacă e publicată.
	 *
	 * @return int
	 */
	public static function claims_page_id() {
		$id = (int) self::get( 'claims_page' );
		return ( $id && 'publish' === get_post_status( $id ) ) ? $id : 0;
	}

	/**
	 * ACSD - Pagina de retragere aleasă, dacă e publicată.
	 *
	 * @return int
	 */
	public static function page_id() {
		$id = (int) self::get( 'withdrawal_page' );
		return ( $id && 'publish' === get_post_status( $id ) ) ? $id : 0;
	}

	/**
	 * ACSD - Shortcode-urile, de copiat.
	 *
	 * @return void
	 */
	protected static function shortcodes() {
		?>
		<p><?php esc_html_e( 'Shortcodes, for any page or page builder:', 'conformkit' ); ?></p>
		<p>
			<code>[<?php echo esc_html( ConformKit_Withdrawal::SHORTCODE ); ?>]</code> &ndash; <?php esc_html_e( 'the online withdrawal form', 'conformkit' ); ?><br>
			<code>[<?php echo esc_html( ConformKit_Model_Form::SHORTCODE ); ?>]</code> &ndash; <?php esc_html_e( 'the model withdrawal form, printable and as PDF', 'conformkit' ); ?><br>
			<code>[<?php echo esc_html( ConformKit_Company::SHORTCODE ); ?>]</code> &ndash; <?php esc_html_e( 'the company details', 'conformkit' ); ?><br>
			<code>[<?php echo esc_html( ConformKit_Withdrawal::LINK_SHORTCODE ); ?>]</code> &ndash; <?php esc_html_e( 'the "Withdraw from contract here" link, for a footer you build yourself', 'conformkit' ); ?><?php echo did_action( 'elementor/loaded' ) ? ' ' . esc_html__( '(in Elementor: the "Withdrawal link" widget, ConformKit group)', 'conformkit' ) : ''; ?>
			<?php if ( class_exists( 'ConformKit_Claim' ) ) : ?>
				<br><code>[<?php echo esc_html( ConformKit_Claim::SHORTCODE ); ?>]</code> &ndash; <?php esc_html_e( 'the defect claim form', 'conformkit' ); ?>
			<?php endif; ?>
		</p>
		<?php
	}

	/**
	 * ACSD - La activare și cât timp nu există pagina: creare, alegere sau shortcode.
	 *
	 * @return void
	 */
	public static function setup_notice() {
		if ( ! current_user_can( self::cap() ) || 'yes' !== self::get( 'withdrawal_enabled' ) || self::page_id() ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'conformkit_page_' . self::SLUG === $screen->id ) {
			return;
		}
		?>
		<div class="notice notice-warning">
			<p><strong><?php esc_html_e( 'ConformKit: choose the withdrawal page.', 'conformkit' ); ?></strong>
			<?php esc_html_e( 'The withdrawal button must lead to a page with the withdrawal form.', 'conformkit' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::create_url() ); ?>"><?php esc_html_e( 'Create the page', 'conformkit' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ); ?>"><?php esc_html_e( 'Choose an existing page', 'conformkit' ); ?></a>
			</p>
			<?php self::shortcodes(); ?>
		</div>
		<?php
	}

	/**
	 * @return mixed
	 */
	protected static function create_url() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=conformkit_create_page' ), 'conformkit_create_page' );
	}

	/**
	 * ACSD - Creează pagina cu ambele shortcode-uri și o alege.
	 *
	 * @return void
	 */
	public static function create_page() {
		if ( ! current_user_can( self::cap() ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'conformkit' ), 403 );
		}
		check_admin_referer( 'conformkit_create_page' );

		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Withdrawal from contract', 'conformkit' ),
				'post_content' => '<!-- wp:shortcode -->[' . ConformKit_Withdrawal::SHORTCODE . ']<!-- /wp:shortcode -->' . "\n\n" . '<!-- wp:shortcode -->[' . ConformKit_Model_Form::SHORTCODE . ']<!-- /wp:shortcode -->',
			)
		);

		if ( $id && ! is_wp_error( $id ) ) {
			update_option( 'conformkit_withdrawal_page', (int) $id, true );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&conformkit_created=' . ( $id && ! is_wp_error( $id ) ? 1 : 0 ) ) );
		exit;
	}

	/**
	 * ACSD - Pagina aleasă conține formularul? Verificăm conținutul și datele Elementor.
	 *
	 * @param int $id Pagina.
	 * @return bool
	 */
	protected static function page_has_form( $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			return false;
		}
		if ( has_shortcode( $post->post_content, ConformKit_Withdrawal::SHORTCODE ) ) {
			return true;
		}
		$data = (string) get_post_meta( $id, '_elementor_data', true );
		return false !== strpos( $data, ConformKit_Withdrawal::SHORTCODE );
	}

	/**
	 * @return void
	 */
	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}

		$page_id = self::page_id();
		$trader  = ConformKit_Model_Form::trader();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Doar mesaj după redirect.
		$created = isset( $_GET['conformkit_created'] ) ? absint( $_GET['conformkit_created'] ) : -1;
		?>
		<div class="wrap">
			<h1><?php echo class_exists( 'WooCommerce' ) ? esc_html__( 'ConformKit shop', 'conformkit' ) : esc_html__( 'Withdrawal and company', 'conformkit' ); ?></h1>
			<p><?php esc_html_e( 'The merchant is responsible for the correctness and display of this information. ConformKit is not legal advice.', 'conformkit' ); ?></p>

			<?php if ( 1 === $created ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'The withdrawal page was created.', 'conformkit' ); ?></p></div>
			<?php elseif ( 0 === $created ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'The withdrawal page could not be created.', 'conformkit' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>

				<h2><?php esc_html_e( 'Withdrawal button', 'conformkit' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Withdrawal button', 'conformkit' ); ?></th>
						<td><label><input type="checkbox" class="conformkit-switch" role="switch" id="conformkit-withdrawal-enabled" name="conformkit_withdrawal_enabled" value="yes" data-conformkit-switch <?php checked( 'yes', self::get( 'withdrawal_enabled' ) ); ?>> <?php esc_html_e( 'Enabled', 'conformkit' ); ?></label></td>
					</tr>
					<tr data-conformkit-any="conformkit-withdrawal-enabled" <?php echo 'yes' === self::get( 'withdrawal_enabled' ) ? '' : 'hidden'; ?>>
						<th scope="row"><label for="conformkit_withdrawal_page"><?php esc_html_e( 'Withdrawal page', 'conformkit' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'conformkit_withdrawal_page',
									'id'                => 'conformkit_withdrawal_page',
									'selected'          => (int) $page_id,
									'show_option_none'  => esc_html__( '— Choose a page —', 'conformkit' ),
									'option_none_value' => '0',
								)
							);
							?>
							<a class="button" href="<?php echo esc_url( self::create_url() ); ?>"><?php esc_html_e( 'Create the page', 'conformkit' ); ?></a>
							<?php if ( $page_id ) : ?>
								<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'conformkit' ); ?></a>
								<?php if ( ! self::page_has_form( $page_id ) ) : ?>
									<p class="description" style="color:#b32d2e;"><?php esc_html_e( 'This page does not contain the withdrawal form shortcode yet. Add it, or the button leads to a page without the form.', 'conformkit' ); ?></p>
								<?php endif; ?>
							<?php endif; ?>
							<?php self::shortcodes(); ?>
						</td>
					</tr>
					<tr data-conformkit-any="conformkit-withdrawal-enabled" <?php echo 'yes' === self::get( 'withdrawal_enabled' ) ? '' : 'hidden'; ?>>
						<th scope="row"><?php esc_html_e( 'Footer link', 'conformkit' ); ?></th>
						<td><label><input type="checkbox" class="conformkit-switch" role="switch" id="conformkit-withdrawal-footer" name="conformkit_withdrawal_footer" value="yes" <?php checked( 'yes', self::get( 'withdrawal_footer' ) ); ?>> <?php esc_html_e( 'Show "Withdraw from contract here" in the footer of every page', 'conformkit' ); ?></label></td>
					</tr>
					<tr data-conformkit-any="conformkit-withdrawal-enabled" <?php echo 'yes' === self::get( 'withdrawal_enabled' ) ? '' : 'hidden'; ?>>
						<th scope="row"><label for="conformkit_withdrawal_label"><?php esc_html_e( 'Button and link text', 'conformkit' ); ?></label></th>
						<td>
							<input type="text" id="conformkit_withdrawal_label" name="conformkit_withdrawal_label" value="<?php echo esc_attr( self::get( 'withdrawal_label' ) ); ?>" class="regular-text" maxlength="60" placeholder="<?php echo esc_attr( ConformKit_Official_Texts::get( 'button' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Empty uses the default wording in the language of the notice (in Romanian: "Retragere din contract"). The law accepts any other clear wording.', 'conformkit' ); ?></p>
						</td>
					</tr>
					<tr data-conformkit-any="conformkit-withdrawal-enabled" <?php echo 'yes' === self::get( 'withdrawal_enabled' ) ? '' : 'hidden'; ?>>
						<th scope="row"><label for="conformkit_withdrawal_days"><?php esc_html_e( 'Withdrawal period (days)', 'conformkit' ); ?></label></th>
						<td>
							<input type="number" min="14" max="365" id="conformkit_withdrawal_days" name="conformkit_withdrawal_days" value="<?php echo esc_attr( self::get( 'withdrawal_days' ) ); ?>" class="small-text">
							<p class="description"><?php esc_html_e( 'Counted from the date the order was completed. Requests after this period are still recorded, and marked as late.', 'conformkit' ); ?></p>
						</td>
					</tr>
					<tr data-conformkit-any="conformkit-withdrawal-enabled" <?php echo 'yes' === self::get( 'withdrawal_enabled' ) ? '' : 'hidden'; ?>>
						<th scope="row"><label for="conformkit_withdrawal_notify"><?php esc_html_e( 'Notify this address', 'conformkit' ); ?></label></th>
						<td><input type="email" id="conformkit_withdrawal_notify" name="conformkit_withdrawal_notify" value="<?php echo esc_attr( self::get( 'withdrawal_notify' ) ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Company details', 'conformkit' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Shown with the [conformkit_company] shortcode, in the footer if you choose, and on the model withdrawal form. Empty name, address and email use the shop name, the WooCommerce store address and the sender email.', 'conformkit' ); ?></p>
				<table class="form-table" role="presentation">
					<?php
					$fields = array(
						'trader_name'    => array( __( 'Company name', 'conformkit' ), $trader['name'] ),
						'trader_cui'     => array( __( 'Tax ID (CUI)', 'conformkit' ), '' ),
						'trader_regcom'  => array( __( 'Trade register number', 'conformkit' ), '' ),
						'trader_capital' => array( __( 'Share capital', 'conformkit' ), '' ),
						'trader_phone'   => array( __( 'Phone', 'conformkit' ), '' ),
						'trader_email'   => array( __( 'Email', 'conformkit' ), $trader['email'] ),
					);
					foreach ( $fields as $key => $field ) :
						?>
					<tr>
						<th scope="row"><label for="conformkit_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
						<td><input type="<?php echo 'trader_email' === $key ? 'email' : 'text'; ?>" id="conformkit_<?php echo esc_attr( $key ); ?>" name="conformkit_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( self::get( $key ) ); ?>" class="regular-text" placeholder="<?php echo esc_attr( $field[1] ); ?>"></td>
					</tr>
					<?php endforeach; ?>
					<tr>
						<th scope="row"><label for="conformkit_trader_address"><?php esc_html_e( 'Registered office', 'conformkit' ); ?></label></th>
						<td><textarea id="conformkit_trader_address" name="conformkit_trader_address" rows="2" class="large-text" placeholder="<?php echo esc_attr( $trader['address'] ); ?>"><?php echo esc_textarea( self::get( 'trader_address' ) ); ?></textarea></td>
					</tr>
					<tr>
						<th scope="row"><label for="conformkit_trader_return"><?php esc_html_e( 'Return address', 'conformkit' ); ?></label></th>
						<td>
							<textarea id="conformkit_trader_return" name="conformkit_trader_return" rows="2" class="large-text"><?php echo esc_textarea( self::get( 'trader_return' ) ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Only if returns go to another address, such as a warehouse. It is used on the model withdrawal form.', 'conformkit' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Footer', 'conformkit' ); ?></th>
						<td><label><input type="checkbox" class="conformkit-switch" role="switch" id="conformkit-company-footer" name="conformkit_company_footer" value="yes" <?php checked( 'yes', self::get( 'company_footer' ) ); ?>> <?php esc_html_e( 'Show the company details in the footer of every page', 'conformkit' ); ?></label></td>
					</tr>
				</table>

				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<h2><?php esc_html_e( 'Lowest price of the last 30 days', 'conformkit' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Show next to discounts', 'conformkit' ); ?></th>
						<td><label><input type="checkbox" class="conformkit-switch" role="switch" id="conformkit-prices-enabled" name="conformkit_prices_enabled" value="yes" data-conformkit-switch <?php checked( 'yes', self::get( 'prices_enabled' ) ); ?>> <?php esc_html_e( 'Enabled', 'conformkit' ); ?></label></td>
					</tr>
					<tr data-conformkit-any="conformkit-prices-enabled" <?php echo 'yes' === self::get( 'prices_enabled' ) ? '' : 'hidden'; ?>>
						<th scope="row"><?php esc_html_e( 'History shorter than 30 days', 'conformkit' ); ?></th>
						<td>
							<fieldset>
								<label><input type="radio" name="conformkit_prices_fallback" value="hide" <?php checked( 'hide', self::get( 'prices_fallback' ) ); ?>> <?php esc_html_e( 'Show nothing until 30 days of history exist', 'conformkit' ); ?></label><br>
								<label><input type="radio" name="conformkit_prices_fallback" value="regular" <?php checked( 'regular', self::get( 'prices_fallback' ) ); ?>> <?php esc_html_e( 'Show the lowest price recorded so far', 'conformkit' ); ?></label>
							</fieldset>
							<?php $since = get_option( 'conformkit_history_since' ); ?>
							<?php if ( $since ) : ?>
								<p class="description">
									<?php
									printf(
										/* translators: %s: date */
										esc_html__( 'Price history recorded since %s.', 'conformkit' ),
										esc_html( wp_date( get_option( 'date_format' ), (int) $since ) )
									);
									?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'GARAN durability label', 'conformkit' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Only for products whose producer offers a commercial guarantee of durability longer than two years, at no extra cost. Fill in the producer, model and years on the product, in the ConformKit tab.', 'conformkit' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'GARAN label', 'conformkit' ); ?></th>
						<td><label><input type="checkbox" class="conformkit-switch" role="switch" id="conformkit-garan-enabled" name="conformkit_garan_enabled" value="yes" data-conformkit-switch <?php checked( 'yes', self::get( 'garan_enabled' ) ); ?>> <?php esc_html_e( 'Show the label on products that have one', 'conformkit' ); ?></label>
						<?php if ( ! ConformKit_Garan::can_render() ) : ?>
							<p class="description" style="color:#b32d2e;"><?php esc_html_e( 'The server has no GD library with FreeType, so the label cannot be filled in. Ask your host to enable it.', 'conformkit' ); ?></p>
						<?php endif; ?>
						</td>
					</tr>
					<tr data-conformkit-any="conformkit-garan-enabled" <?php echo 'yes' === self::get( 'garan_enabled' ) ? '' : 'hidden'; ?>>
						<th scope="row"><?php esc_html_e( 'Display', 'conformkit' ); ?></th>
						<td>
							<fieldset>
								<label><input type="radio" name="conformkit_garan_display" value="nested" <?php checked( 'nested', self::get( 'garan_display' ) ); ?>> <?php esc_html_e( 'Nested: a strip that opens the full label on click or tap', 'conformkit' ); ?></label><br>
								<label><input type="radio" name="conformkit_garan_display" value="full" <?php checked( 'full', self::get( 'garan_display' ) ); ?>> <?php esc_html_e( 'The full label', 'conformkit' ); ?></label>
							</fieldset>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Product compliance fields', 'conformkit' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Product safety information (GPSR, Regulation (EU) 2023/988, Article 19), batteries, the security-update period (Cyber Resilience Act), the EU economic operator and the EUDR reference are handled by the free companion plugin ConformKit Product Compliance Fields, from wordpress.org. ConformKit reads its data for its checks.', 'conformkit' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Product compliance fields', 'conformkit' ); ?></th>
						<td>
							<?php
							$ck_state = ConformKit_Product::companion_state();
							$ck_url   = ConformKit_Product::companion_action_url();
							if ( 'active' === $ck_state ) {
								echo '<p><span class="dashicons dashicons-yes" style="color:#008a20;"></span> ' . esc_html__( 'Active.', 'conformkit' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=ckpcf-settings' ) ) . '">' . esc_html__( 'Settings', 'conformkit' ) . '</a></p>';
							} elseif ( '' !== $ck_url ) {
								$ck_label = 'installed' === $ck_state ? __( 'Activate ConformKit Product Compliance Fields', 'conformkit' ) : __( 'Install ConformKit Product Compliance Fields', 'conformkit' );
								echo '<p><a class="button button-secondary" href="' . esc_url( $ck_url ) . '">' . esc_html( $ck_label ) . '</a></p>';
							} elseif ( 'missing' === $ck_state && current_user_can( 'install_plugins' ) ) {
								// ACSD - Încă nu e pe wordpress.org: fără buton care ar da „Plugin not found”.
								echo '<p>' . esc_html__( 'ConformKit Product Compliance Fields is not available on wordpress.org yet. This section will offer the install as soon as it is.', 'conformkit' ) . '</p>';
							} else {
								echo '<p>' . esc_html__( 'Ask an administrator to install the ConformKit Product Compliance Fields plugin.', 'conformkit' ) . '</p>';
							}
							if ( 'active' !== $ck_state && ConformKit_Product::has_legacy_data() ) {
								echo '<p class="description" style="color:#b32d2e;">' . esc_html__( 'You have product safety data saved with an earlier ConformKit version. It is kept, but it is not shown on product pages until ConformKit Product Compliance Fields is active; the plugin copies it over once.', 'conformkit' ) . '</p>';
							}
							?>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Defect claims (legal guarantee)', 'conformkit' ); ?></h2>
				<p class="description"><?php esc_html_e( 'A form where customers report a product that is not in conformity and choose repair, replacement, a price reduction or ending the contract. Each claim is saved, confirmed by email and listed under ConformKit > Claims.', 'conformkit' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Claim form', 'conformkit' ); ?></th>
						<td><label><input type="checkbox" class="conformkit-switch" role="switch" id="conformkit-claims-enabled" name="conformkit_claims_enabled" value="yes" data-conformkit-switch <?php checked( 'yes', self::get( 'claims_enabled' ) ); ?>> <?php esc_html_e( 'Enabled', 'conformkit' ); ?></label></td>
					</tr>
					<tr data-conformkit-any="conformkit-claims-enabled" <?php echo 'yes' === self::get( 'claims_enabled' ) ? '' : 'hidden'; ?>>
						<th scope="row"><label for="conformkit_claims_page"><?php esc_html_e( 'Claim page', 'conformkit' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'conformkit_claims_page',
									'id'                => 'conformkit_claims_page',
									'selected'          => (int) self::claims_page_id(),
									'show_option_none'  => esc_html__( '— Choose a page —', 'conformkit' ),
									'option_none_value' => '0',
								)
							);
							?>
							<p class="description">
								<?php
								printf(
									/* translators: %s: shortcode */
									esc_html__( 'Put %s on that page. The link to it appears in My Account > Orders and in the order emails.', 'conformkit' ),
									'<code>[' . esc_html( ConformKit_Claim::SHORTCODE ) . ']</code>'
								);
								?>
							</p>
						</td>
					</tr>
				</table>
				<?php endif; ?>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
