<?php
/**
 * ACSD - Setup wizard: one screen per topic, each one saved on its own (never the whole settings group).
 * Opens once after a new activation; a site that updates from an older version is left alone.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Setup {

	const CAP    = 'manage_options';
	const SLUG   = 'conformkit-setup';
	const OPTION = 'conformkit_setup';
	const ACTION = 'conformkit_setup';

	// ACSD - Seconds: an activation done by a remote tool does not redirect somebody later.
	const REDIRECT_TTL = 60;

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'admin_init', array( __CLASS__, 'maybe_redirect' ), 20 );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_' . self::ACTION . '_dismiss', array( __CLASS__, 'dismiss' ) );
		add_action( 'admin_head', array( __CLASS__, 'hide_menu' ) );
		add_filter( 'admin_title', array( __CLASS__, 'title' ) );
	}

	/**
	 * ACSD - State: status pending|done|skipped, finished screens, time of the activation that may redirect.
	 *
	 * @return array{status:string,steps:array<int,string>,redirect:int}
	 */
	public static function state() {
		$state = get_option( self::OPTION, array() );
		$state = is_array( $state ) ? $state : array();
		return array(
			'status'   => isset( $state['status'] ) && in_array( $state['status'], array( 'pending', 'done' ), true ) ? $state['status'] : 'skipped',
			'steps'    => isset( $state['steps'] ) && is_array( $state['steps'] ) ? array_values( array_map( 'strval', $state['steps'] ) ) : array(),
			'redirect' => isset( $state['redirect'] ) ? (int) $state['redirect'] : 0,
		);
	}

	/**
	 * @param array<string,mixed> $change Keys to change.
	 * @return void
	 */
	private static function set_state( $change ) {
		update_option( self::OPTION, array_merge( self::state(), $change ), true );
	}

	/**
	 * ACSD - First run on this site: the wizard waits. Any other site: nothing to finish.
	 *
	 * @param bool $fresh    New install?
	 * @param bool $redirect May the next admin page open the wizard?
	 * @return void
	 */
	public static function start( $fresh, $redirect = false ) {
		if ( false !== get_option( self::OPTION, false ) ) {
			return;
		}
		add_option(
			self::OPTION,
			array(
				'status'   => $fresh ? 'pending' : 'skipped',
				'steps'    => array(),
				'redirect' => $fresh && $redirect ? time() : 0,
			),
			'',
			true
		);
	}

	/**
	 * ACSD - Page under ConformKit, opened from the header button and the notice.
	 *
	 * @return void
	 */
	public static function menu() {
		add_submenu_page( 'conformkit', __( 'ConformKit setup', 'conformkit' ), __( 'Setup', 'conformkit' ), self::CAP, self::SLUG, array( __CLASS__, 'page' ) );
	}

	/**
	 * ACSD - Each screen has its own page title.
	 *
	 * @param string $title Admin page title.
	 * @return string
	 */
	public static function title( $title ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks the screen.
		if ( ! isset( $_GET['page'] ) || self::SLUG !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return $title;
		}
		$steps = self::steps();
		$key   = self::current( isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '' );
		// phpcs:enable
		return wp_strip_all_tags( $steps[ $key ]['title'] ) . ' - ' . $title;
	}

	/**
	 * ACSD - Out of the menu and the tabs, after WordPress checked the access and the title.
	 *
	 * @return void
	 */
	public static function hide_menu() {
		remove_submenu_page( 'conformkit', self::SLUG );
	}

	/**
	 * @param string $step Step key, '' = the first unfinished one.
	 * @return string
	 */
	public static function url( $step = '' ) {
		return admin_url( 'admin.php?page=' . self::SLUG . ( '' !== $step ? '&step=' . rawurlencode( $step ) : '' ) );
	}

	/**
	 * ACSD - Once, right after a single activation by an administrator.
	 *
	 * @return void
	 */
	public static function maybe_redirect() {
		$state = self::state();
		if ( ! $state['redirect'] || wp_doing_ajax() || wp_doing_cron() || ! current_user_can( self::CAP ) ) {
			return;
		}
		self::set_state( array( 'redirect' => 0 ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WordPress sets it after a bulk activation.
		if ( 'pending' !== $state['status'] || time() - $state['redirect'] > self::REDIRECT_TTL || is_network_admin() || isset( $_GET['activate-multi'] ) ) {
			return;
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * ACSD - "Finish setup", only on the dashboard, the plugins list and the ConformKit screens.
	 *
	 * @return void
	 */
	public static function notice() {
		if ( 'pending' !== self::state()['status'] || ! current_user_can( self::CAP ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the screen.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$ours = 'conformkit' === $page || 0 === strpos( $page, 'conformkit-' );
		if ( self::SLUG === $page || ! $screen || ! ( $ours || in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>%s</strong> %s</p><p><a class="button button-primary" href="%s">%s</a> <a class="button" href="%s">%s</a></p></div>',
			esc_html__( 'ConformKit: finish the setup.', 'conformkit' ),
			esc_html__( 'A few short screens: your country, where the notice appears, your company and the shop tools.', 'conformkit' ),
			esc_url( self::url() ),
			esc_html__( 'Finish setup', 'conformkit' ),
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . '_dismiss' ), self::ACTION . '_dismiss' ) ),
			esc_html__( 'Dismiss', 'conformkit' )
		);
	}

	/**
	 * @return void
	 */
	public static function dismiss() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'conformkit' ), 403 );
		}
		check_admin_referer( self::ACTION . '_dismiss' );
		self::set_state( array( 'status' => 'skipped' ) );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'admin.php?page=conformkit' ) );
		exit;
	}

	/**
	 * ACSD - May this user change the shop settings (and are they loaded)?
	 *
	 * @return bool
	 */
	private static function shop() {
		return class_exists( 'ConformKit_Shop_Settings' ) && current_user_can( ConformKit_Shop_Settings::cap() );
	}

	/**
	 * ACSD - The screens, in order. "done" is always last. Pro adds its own with the filter.
	 *
	 * @return array<string,array<string,mixed>> label, title, lead, render, save.
	 */
	public static function steps() {
		$steps = array(
			'shop'    => array(
				'label'  => __( 'Shop', 'conformkit' ),
				'title'  => __( 'Your shop and its language', 'conformkit' ),
				'lead'   => __( 'The country decides what else you may have to show. The language decides which official notice your customers see.', 'conformkit' ),
				'render' => array( __CLASS__, 'render_shop' ),
				'save'   => array( __CLASS__, 'save_shop' ),
			),
			'display' => array(
				'label'  => __( 'Notice', 'conformkit' ),
				'title'  => __( 'Where the notice appears', 'conformkit' ),
				'lead'   => __( 'Choose where and how the link to the notice is shown on your site.', 'conformkit' ),
				'render' => array( __CLASS__, 'render_display' ),
				'save'   => array( __CLASS__, 'save_display' ),
			),
		);
		if ( self::shop() ) {
			$steps['company'] = array(
				'label'  => __( 'Company', 'conformkit' ),
				'title'  => __( 'Company details', 'conformkit' ),
				'lead'   => __( 'Used on the model withdrawal form and by the [conformkit_company] shortcode. An empty field uses the value shown in grey.', 'conformkit' ),
				'render' => array( __CLASS__, 'render_company' ),
				'save'   => array( __CLASS__, 'save_company' ),
			);
			$steps['modules'] = array(
				'label'  => __( 'Tools', 'conformkit' ),
				'title'  => class_exists( 'WooCommerce' ) ? __( 'Shop tools', 'conformkit' ) : __( 'Withdrawal button', 'conformkit' ),
				'lead'   => __( 'Turn on only what you need. A page is created only for a tool that you turn on here.', 'conformkit' ),
				'render' => array( __CLASS__, 'render_modules' ),
				'save'   => array( __CLASS__, 'save_modules' ),
			);
		}
		// ACSD - The country rules are for shops registered in the EU.
		if ( ConformKit_Countries::OUTSIDE !== ConformKit_Countries::saved() ) {
			$steps['country'] = array(
				'label'  => __( 'Country rules', 'conformkit' ),
				'title'  => __( 'Country rules', 'conformkit' ),
				'lead'   => __( 'What your country asks you to show, besides the legal guarantee notice.', 'conformkit' ),
				'render' => array( __CLASS__, 'render_country' ),
				'save'   => array( __CLASS__, 'save_country' ),
			);
		}

		$all   = apply_filters( 'conformkit_setup_steps', $steps );
		$steps = array();
		foreach ( is_array( $all ) ? $all : array() as $key => $step ) {
			if ( is_string( $key ) && 'done' !== $key && sanitize_key( $key ) === $key && isset( $step['label'], $step['title'], $step['render'], $step['save'] ) && is_callable( $step['render'] ) && is_callable( $step['save'] ) ) {
				$steps[ $key ] = array_merge( array( 'lead' => '' ), $step );
			}
		}

		$steps['done'] = array(
			'label'  => __( 'Summary', 'conformkit' ),
			'title'  => __( 'Summary', 'conformkit' ),
			'lead'   => __( 'What is on now. You can change everything later in the ConformKit settings.', 'conformkit' ),
			'render' => array( __CLASS__, 'render_done' ),
			'save'   => null,
		);
		return $steps;
	}

	/**
	 * ACSD - Requested screen, else the first unfinished one.
	 *
	 * @param string $requested Step key.
	 * @return string
	 */
	public static function current( $requested = '' ) {
		$keys = array_keys( self::steps() );
		if ( in_array( $requested, $keys, true ) ) {
			return $requested;
		}
		$left = array_values( array_diff( $keys, self::state()['steps'], array( 'done' ) ) );
		return $left ? $left[0] : 'done';
	}

	/**
	 * ACSD - Saves one screen (unless skipped), marks it finished, returns the next one.
	 *
	 * @param string              $key  Step key.
	 * @param array<string,mixed> $post Unslashed posted values.
	 * @param bool                $skip Keep what is there.
	 * @return string Next step key.
	 */
	public static function advance( $key, $post, $skip = false ) {
		$steps = self::steps();
		if ( ! isset( $steps[ $key ]['save'] ) ) {
			return self::current();
		}
		// ACSD - A screen that returns false stays open (for example a licence key that was refused).
		if ( ! $skip && false === call_user_func( $steps[ $key ]['save'], $post ) ) {
			return $key;
		}

		// ACSD - Read again: the country just saved may add or remove a screen.
		$keys = array_keys( self::steps() );
		$at   = array_search( $key, $keys, true );
		if ( false === $at ) {
			// ACSD - This screen removed itself: go to the next old one that is still there.
			$old  = array_keys( $steps );
			$left = array_values( array_intersect( array_slice( $old, (int) array_search( $key, $old, true ) + 1 ), $keys ) );
			$next = $left ? $left[0] : 'done';
		} else {
			$next = isset( $keys[ $at + 1 ] ) ? $keys[ $at + 1 ] : 'done';
		}
		$state = array( 'steps' => array_values( array_unique( array_merge( self::state()['steps'], array( $key ) ) ) ) );
		if ( 'done' === $next ) {
			$state['status'] = 'done';
		}
		self::set_state( $state );
		return $next;
	}

	/**
	 * @return void
	 */
	public static function handle() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'conformkit' ), 403 );
		}
		check_admin_referer( self::ACTION );
		$key  = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
		$skip = isset( $_POST['go'] ) && 'skip' === $_POST['go'];
		$next = self::advance( $key, wp_unslash( $_POST ), $skip );
		wp_safe_redirect( self::url( $next ) );
		exit;
	}

	/**
	 * ACSD - Posted text value ('' for anything else).
	 *
	 * @param array<string,mixed> $post Values.
	 * @param string              $key  Key.
	 * @return string
	 */
	private static function text( $post, $key ) {
		return isset( $post[ $key ] ) && is_string( $post[ $key ] ) ? $post[ $key ] : '';
	}

	/**
	 * @param array<string,mixed> $post Values.
	 * @return void
	 */
	public static function save_shop( $post ) {
		update_option( ConformKit_Countries::OPTION, ConformKit_Countries::sanitize( self::text( $post, ConformKit_Countries::OPTION ) ), true );
		update_option( 'conformkit_language', ConformKit_Settings::sanitize_language( self::text( $post, 'conformkit_language' ) ), true );
	}

	/**
	 * ACSD - Placement => its action option, only those this site has.
	 *
	 * @return array<string,string>
	 */
	private static function placements() {
		$list = array( 'conformkit_footer_link' => 'conformkit_footer_action' );
		if ( class_exists( 'WooCommerce' ) ) {
			$list['conformkit_checkout'] = 'conformkit_checkout_action';
			$list['conformkit_product']  = 'conformkit_product_action';
		}
		return $list;
	}

	/**
	 * @param array<string,mixed> $post Values.
	 * @return void
	 */
	public static function save_display( $post ) {
		foreach ( self::placements() as $mode => $action ) {
			update_option( $mode, ConformKit_Settings::sanitize_mode( self::text( $post, $mode ) ), true );
			update_option( $action, ConformKit_Settings::sanitize_action( self::text( $post, $action ) ), true );
		}
	}

	/**
	 * @param array<string,mixed> $post Values.
	 * @return void
	 */
	public static function save_company( $post ) {
		if ( ! self::shop() ) {
			return;
		}
		foreach ( array( 'trader_name', 'trader_cui', 'trader_regcom', 'trader_phone' ) as $key ) {
			update_option( 'conformkit_' . $key, sanitize_text_field( self::text( $post, 'conformkit_' . $key ) ), true );
		}
		update_option( 'conformkit_trader_email', sanitize_email( self::text( $post, 'conformkit_trader_email' ) ), true );
		update_option( 'conformkit_trader_address', ConformKit_Shop_Settings::sanitize_address( self::text( $post, 'conformkit_trader_address' ) ), true );
	}

	/**
	 * ACSD - The tools this site has: label, text, page option and shortcode ('' = no page).
	 *
	 * @return array<string,array{label:string,text:string,page:string,code:string}>
	 */
	private static function modules() {
		$list = array(
			'withdrawal_enabled' => array(
				'label' => __( 'Withdrawal button', 'conformkit' ),
				'text'  => __( 'An online withdrawal button with a two-step form. Each statement is saved before any email is sent.', 'conformkit' ),
				'page'  => 'withdrawal_page',
				'code'  => ConformKit_Withdrawal::SHORTCODE,
			),
		);
		if ( class_exists( 'WooCommerce' ) && class_exists( 'ConformKit_Claim' ) ) {
			$list['prices_enabled'] = array(
				'label' => __( 'Lowest price of the last 30 days', 'conformkit' ),
				'text'  => __( 'Shown next to discounts.', 'conformkit' ),
				'page'  => '',
				'code'  => '',
			);
			$list['claims_enabled'] = array(
				'label' => __( 'Defect claims (legal guarantee)', 'conformkit' ),
				'text'  => __( 'A form where customers report a product that is not in conformity and choose repair, replacement, a price reduction or ending the contract. Each claim is saved, confirmed by email and listed under ConformKit > Claims.', 'conformkit' ),
				'page'  => 'claims_page',
				'code'  => ConformKit_Claim::SHORTCODE,
			);
			$list['garan_enabled']  = array(
				'label' => __( 'GARAN durability label', 'conformkit' ),
				'text'  => __( 'Only for products whose producer offers a commercial guarantee of durability longer than two years, at no extra cost. Fill in the producer, model and years on the product, in the ConformKit tab.', 'conformkit' ),
				'page'  => '',
				'code'  => '',
			);
		}
		return $list;
	}

	/**
	 * @param array<string,mixed> $post Values.
	 * @return void
	 */
	public static function save_modules( $post ) {
		if ( ! self::shop() ) {
			return;
		}
		foreach ( self::modules() as $key => $module ) {
			$on = 'yes' === self::text( $post, 'conformkit_' . $key );
			if ( $on && '' !== $module['page'] ) {
				// ACSD - "Create a new page for me" sends 0.
				$page = ConformKit_Shop_Settings::sanitize_page( self::text( $post, 'conformkit_' . $module['page'] ) );
				if ( ! $page ) {
					$page = ConformKit_Shop_Settings::make_page( $module['page'] );
				}
				if ( $page ) {
					update_option( 'conformkit_' . $module['page'], $page, true );
				}
			}
			update_option( 'conformkit_' . $key, $on ? 'yes' : 'no', true );
		}
	}

	/**
	 * @param array<string,mixed> $post Values.
	 * @return void
	 */
	public static function save_country( $post ) {
		// ACSD - No country yet: the parts were not on the screen, so nothing is switched off.
		if ( ! isset( $post['conformkit_setup_country'] ) ) {
			return;
		}
		update_option( ConformKit_Anpc::MODE, 'footer' === self::text( $post, ConformKit_Anpc::MODE ) ? 'footer' : 'off', true );
		update_option( ConformKit_Complaints_Book::MODE, 'footer' === self::text( $post, ConformKit_Complaints_Book::MODE ) ? 'footer' : 'off', true );
		update_option( ConformKit_Mediator::OPTION, ConformKit_Mediator::sanitize( isset( $post[ ConformKit_Mediator::OPTION ] ) ? $post[ ConformKit_Mediator::OPTION ] : array() ), true );
	}

	/**
	 * @return void
	 */
	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'conformkit' ) );
		}
		$steps = self::steps();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the screen.
		$key      = self::current( isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '' );
		$step     = $steps[ $key ];
		$keys     = array_keys( $steps );
		$at       = (int) array_search( $key, $keys, true );
		$finished = self::state()['steps'];
		?>
		<div class="wrap ck-admin">
			<?php ConformKit_Admin_UI::header( self::SLUG, '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=conformkit' ) ) . '">' . esc_html__( 'Exit setup', 'conformkit' ) . '</a>' ); ?>
			<div class="ck-body ck-setup">
				<nav aria-label="<?php esc_attr_e( 'Setup steps', 'conformkit' ); ?>">
					<ol class="ck-steps<?php echo count( $keys ) > 7 ? ' ck-steps--many' : ''; ?>">
						<?php foreach ( $keys as $i => $k ) : ?>
							<?php $is_done = in_array( $k, $finished, true ) && $k !== $key; ?>
							<li<?php echo $is_done ? ' class="is-done"' : ''; ?>>
								<a href="<?php echo esc_url( self::url( $k ) ); ?>"<?php echo $k === $key ? ' aria-current="step"' : ''; ?>>
									<span class="ck-steps__nr">
										<?php
										if ( $is_done ) {
											ConformKit_Admin_UI::e_icon( 'check' );
											echo '<span class="screen-reader-text">' . esc_html__( 'finished', 'conformkit' ) . '</span>';
										} else {
											echo esc_html( number_format_i18n( $i + 1 ) );
										}
										?>
									</span>
									<span class="ck-steps__label"><?php echo esc_html( $steps[ $k ]['label'] ); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ol>
				</nav>
				<?php
				/* translators: 1: number of this step, 2: number of steps */
				ConformKit_Admin_UI::title( sprintf( __( 'Setup: step %1$d of %2$d', 'conformkit' ), $at + 1, count( $keys ) ), $step['title'], $step['lead'] );
				?>
				<hr class="wp-header-end">
				<?php if ( null === $step['save'] ) : ?>
					<?php call_user_func( $step['render'] ); ?>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ck-form" id="conformkit-setup-form">
						<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
						<input type="hidden" name="step" value="<?php echo esc_attr( $key ); ?>">
						<?php wp_nonce_field( self::ACTION ); ?>
						<?php call_user_func( $step['render'] ); ?>
						<div class="ck-inline ck-setup__nav">
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Save and continue', 'conformkit' ); ?></button>
							<button type="submit" class="button" name="go" value="skip" formnovalidate><?php esc_html_e( 'Skip this step', 'conformkit' ); ?></button>
							<?php if ( $at > 0 ) : ?>
								<a class="button" href="<?php echo esc_url( self::url( $keys[ $at - 1 ] ) ); ?>"><?php esc_html_e( 'Back', 'conformkit' ); ?></a>
							<?php endif; ?>
						</div>
					</form>
				<?php endif; ?>
				<p class="ck-note"><?php esc_html_e( 'The merchant is responsible for the correctness and display of this information. ConformKit is not legal advice.', 'conformkit' ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * @return void
	 */
	public static function render_shop() {
		ConformKit_Countries::card();
		ConformKit_Settings::language_card();
	}

	/**
	 * @return void
	 */
	public static function render_display() {
		echo '<div class="ck-card"><div class="ck-rows">';
		ConformKit_Settings::placements();
		echo '</div></div>';
	}

	/**
	 * @return void
	 */
	public static function render_company() {
		$trader = ConformKit_Model_Form::trader();
		$fields = array(
			'trader_name'   => array( __( 'Company name', 'conformkit' ), $trader['name'] ),
			'trader_cui'    => array( __( 'Tax ID (CUI)', 'conformkit' ), '' ),
			'trader_regcom' => array( __( 'Trade register number', 'conformkit' ), '' ),
			'trader_phone'  => array( __( 'Phone', 'conformkit' ), '' ),
			'trader_email'  => array( __( 'Email', 'conformkit' ), $trader['email'] ),
		);
		?>
		<div class="ck-card">
			<div class="ck-fields">
				<?php foreach ( $fields as $key => $field ) : ?>
					<div class="ck-field<?php echo 'trader_name' === $key ? ' ck-field--full' : ''; ?>">
						<label for="conformkit_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label>
						<input type="<?php echo 'trader_email' === $key ? 'email' : 'text'; ?>" id="conformkit_<?php echo esc_attr( $key ); ?>" name="conformkit_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( ConformKit_Shop_Settings::get( $key ) ); ?>" placeholder="<?php echo esc_attr( $field[1] ); ?>">
					</div>
				<?php endforeach; ?>
				<div class="ck-field ck-field--full">
					<label for="conformkit_trader_address"><?php esc_html_e( 'Registered office', 'conformkit' ); ?></label>
					<textarea id="conformkit_trader_address" name="conformkit_trader_address" rows="2" placeholder="<?php echo esc_attr( $trader['address'] ); ?>"><?php echo esc_textarea( ConformKit_Shop_Settings::get( 'trader_address' ) ); ?></textarea>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * @return void
	 */
	public static function render_modules() {
		echo '<div class="ck-card"><div class="ck-rows">';
		foreach ( self::modules() as $key => $module ) {
			$id  = 'conformkit-setup-' . str_replace( '_', '-', $key );
			$on  = 'yes' === ConformKit_Shop_Settings::get( $key );
			$box = '' !== $module['page'] ? $id . '-options' : '';
			?>
			<div class="ck-row">
				<input type="checkbox" class="conformkit-switch" role="switch" id="<?php echo esc_attr( $id ); ?>" name="conformkit_<?php echo esc_attr( $key ); ?>" value="yes" <?php checked( $on ); ?><?php echo '' !== $box ? ' data-conformkit-switch aria-controls="' . esc_attr( $box ) . '"' : ''; ?>>
				<div class="ck-row__main">
					<label class="ck-row__head" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $module['label'] ); ?></label>
					<p class="ck-muted"><?php echo esc_html( $module['text'] ); ?></p>
					<?php if ( '' !== $box ) : ?>
						<div id="<?php echo esc_attr( $box ); ?>" class="ck-field ck-setup__page" <?php echo $on ? '' : 'hidden'; ?>>
							<label for="<?php echo esc_attr( $id . '-page' ); ?>"><?php esc_html_e( 'Page with the form', 'conformkit' ); ?></label>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( 'conformkit_' . $module['page'] ),
									'id'                => esc_attr( $id . '-page' ),
									'selected'          => (int) ConformKit_Shop_Settings::chosen_or_found( $module['page'], $module['code'] ),
									'show_option_none'  => esc_html__( 'Create a new page for me', 'conformkit' ),
									'option_none_value' => '0',
								)
							);
							?>
							<p class="ck-note">
								<?php
								/* translators: %s: shortcode */
								printf( esc_html__( 'If you choose a page of your own, put %s on it.', 'conformkit' ), '<code>[' . esc_html( $module['code'] ) . ']</code>' );
								?>
							</p>
						</div>
					<?php endif; ?>
				</div>
			</div>
			<?php
		}
		echo '</div></div>';
	}

	/**
	 * @return void
	 */
	public static function render_country() {
		if ( '' === ConformKit_Countries::current() ) {
			?>
			<div class="ck-alert ck-alert--warn" role="note">
				<?php ConformKit_Admin_UI::e_icon( 'alert' ); ?>
				<p><?php esc_html_e( 'You have not chosen the country of your shop yet.', 'conformkit' ); ?> <a href="<?php echo esc_url( self::url( 'shop' ) ); ?>"><?php esc_html_e( 'Choose the country', 'conformkit' ); ?></a></p>
			</div>
			<?php
			return;
		}
		echo '<input type="hidden" name="conformkit_setup_country" value="1">';
		ConformKit_Anpc::row();
		ConformKit_Complaints_Book::row();
		ConformKit_Mediator::row();
	}

	/**
	 * ACSD - One line of the summary.
	 *
	 * @param bool   $ok   In order?
	 * @param string $text Text.
	 * @param string $url  Link, '' = none.
	 * @param bool   $view Link opens the page (else the step to change it).
	 * @return array{ok:bool,text:string,url:string,link:string}
	 */
	private static function check( $ok, $text, $url = '', $view = false ) {
		return array(
			'ok'   => (bool) $ok,
			'text' => $text,
			'url'  => (string) $url,
			'link' => $view ? __( 'View page', 'conformkit' ) : __( 'Change', 'conformkit' ),
		);
	}

	/**
	 * ACSD - The summary, only from what the free plugin already knows.
	 *
	 * @return array<int,array{ok:bool,text:string,url:string,link:string}>
	 */
	public static function checks() {
		$list    = array();
		$missing = ConformKit_Assets::installed() ? ConformKit_Assets::missing_languages() : array();
		if ( ! ConformKit_Assets::installed() ) {
			$list[] = self::check( false, __( 'The official Commission files are missing.', 'conformkit' ) );
		} elseif ( $missing ) {
			$list[] = self::check( false, ConformKit_Settings::fallback_message( $missing ) );
		} else {
			$list[] = self::check( true, __( 'The official notice is installed in the language of your site.', 'conformkit' ) );
		}

		$url    = ConformKit_Notice::link_url();
		$list[] = self::check( '' !== $url, '' !== $url ? __( 'The page with the notice is published.', 'conformkit' ) : __( 'The page with the notice is not published.', 'conformkit' ), $url, true );

		$on = 0;
		foreach ( array_keys( self::placements() ) as $mode ) {
			$on += 'off' !== ConformKit_Notice::display_mode( $mode, 'conformkit_product' === $mode ? 'off' : 'text' ) ? 1 : 0;
		}
		/* translators: %d: number of places */
		$text   = sprintf( _n( 'The notice is linked from %d place on your site.', 'The notice is linked from %d places on your site.', $on, 'conformkit' ), $on );
		$list[] = self::check( $on > 0, $on ? $text : __( 'No link to the notice is shown on your site.', 'conformkit' ), self::url( 'display' ) );

		if ( self::shop() ) {
			$trader = ConformKit_Model_Form::trader();
			$ok     = '' !== $trader['address'] && '' !== $trader['phone'];
			$list[] = self::check( $ok, $ok ? __( 'Your company details are filled in.', 'conformkit' ) : __( 'Company details: the address or the phone number is missing.', 'conformkit' ), self::url( 'company' ) );
			$list   = array_merge( $list, self::module_checks() );
		}
		$list = array_merge( $list, self::country_checks() );
		return (array) apply_filters( 'conformkit_setup_checks', $list );
	}

	/**
	 * ACSD - Only tools that are on; a tool left off is a choice, not a fault.
	 *
	 * @return array<int,array{ok:bool,text:string,url:string,link:string}>
	 */
	private static function module_checks() {
		$list = array();
		foreach ( self::modules() as $key => $module ) {
			if ( 'yes' !== ConformKit_Shop_Settings::get( $key ) ) {
				continue;
			}
			$id = '' !== $module['page'] ? ConformKit_Shop_Settings::sanitize_page( ConformKit_Shop_Settings::get( $module['page'] ) ) : 0;
			if ( '' === $module['page'] ) {
				/* translators: %s: name of a tool */
				$list[] = self::check( true, sprintf( __( '%s: on.', 'conformkit' ), $module['label'] ), self::url( 'modules' ) );
			} elseif ( ! $id ) {
				/* translators: %s: name of a tool */
				$list[] = self::check( false, sprintf( __( '%s: on, but it has no page yet.', 'conformkit' ), $module['label'] ), self::url( 'modules' ) );
			} elseif ( ! ConformKit_Shop_Settings::page_has( $id, $module['code'] ) ) {
				/* translators: %s: name of a tool */
				$list[] = self::check( false, sprintf( __( '%s: on, but the shortcode was not found on the page you chose.', 'conformkit' ), $module['label'] ), self::url( 'modules' ) );
			} else {
				/* translators: %s: name of a tool */
				$list[] = self::check( true, sprintf( __( '%s: on, with its own page.', 'conformkit' ), $module['label'] ), get_permalink( $id ), true );
			}
		}
		return $list;
	}

	/**
	 * @return array<int,array{ok:bool,text:string,url:string,link:string}>
	 */
	private static function country_checks() {
		$country = ConformKit_Countries::saved();
		if ( '' === $country ) {
			return array( self::check( false, __( 'You have not chosen the country of your shop yet.', 'conformkit' ), self::url( 'shop' ) ) );
		}
		if ( ConformKit_Countries::OUTSIDE === $country ) {
			return array();
		}
		$list    = array();
		$url     = self::url( 'country' );
		$off     = 'off' === ConformKit_Mediator::get()['mode'];
		$warning = ConformKit_Mediator::warning();
		if ( '' !== $warning ) {
			$list[] = self::check( false, __( 'Consumer dispute body', 'conformkit' ) . ': ' . $warning, $url );
		} elseif ( ! $off ) {
			$list[] = self::check( true, __( 'Your dispute body is filled in.', 'conformkit' ), $url );
		} elseif ( 'all' === ConformKit_Countries::rule( $country )['duty'] ) {
			$list[] = self::check( false, __( 'Consumer dispute body', 'conformkit' ) . ': ' . __( 'Shops in this country generally have to show this on their website.', 'conformkit' ), $url );
		}
		if ( 'RO' === $country ) {
			$ok     = 'footer' === get_option( ConformKit_Anpc::MODE, 'off' );
			$list[] = self::check( $ok, $ok ? __( 'The SAL pictogram is shown in the footer.', 'conformkit' ) : __( 'The SAL pictogram is not shown in the footer.', 'conformkit' ), $url );
		}
		if ( 'PT' === $country ) {
			$ok     = 'footer' === get_option( ConformKit_Complaints_Book::MODE, 'off' );
			$list[] = self::check( $ok, $ok ? __( 'The complaints book link is shown in the footer.', 'conformkit' ) : __( 'The complaints book link is not shown in the footer.', 'conformkit' ), $url );
		}
		return $list;
	}

	/**
	 * @return void
	 */
	public static function render_done() {
		$checks = self::checks();
		$ok     = count( array_filter( wp_list_pluck( $checks, 'ok' ) ) );
		?>
		<div class="ck-card">
			<h3>
				<?php
				/* translators: 1: number of items in order, 2: number of items */
				echo esc_html( sprintf( __( '%1$d of %2$d in order', 'conformkit' ), $ok, count( $checks ) ) );
				?>
			</h3>
			<ul class="ck-checks">
				<?php foreach ( $checks as $check ) : ?>
					<li>
						<?php echo ConformKit_Admin_UI::tile( $check['ok'] ? 'check' : 'alert', $check['ok'] ? 'ok' : 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
						<span><span class="screen-reader-text"><?php echo $check['ok'] ? esc_html__( 'In order:', 'conformkit' ) : esc_html__( 'To do:', 'conformkit' ); ?> </span><?php echo esc_html( $check['text'] ); ?></span>
						<?php if ( '' !== $check['url'] ) : ?>
							<a class="ck-link" href="<?php echo esc_url( $check['url'] ); ?>"><?php echo esc_html( $check['link'] ); ?><span class="screen-reader-text">: <?php echo esc_html( $check['text'] ); ?></span></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( did_action( 'elementor/loaded' ) ) : ?>
				<p class="ck-note"><?php esc_html_e( 'In Elementor, use the "Withdrawal link" widget from the ConformKit group.', 'conformkit' ); ?></p>
			<?php endif; ?>
		</div>
		<?php do_action( 'conformkit_setup_done' ); ?>
		<div class="ck-inline ck-setup__nav">
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=conformkit' ) ); ?>"><?php esc_html_e( 'Open the settings', 'conformkit' ); ?></a>
			<?php if ( self::shop() ) : ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . ConformKit_Shop_Settings::SLUG ) ); ?>"><?php esc_html_e( 'Open the shop settings', 'conformkit' ); ?></a>
			<?php endif; ?>
			<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View your site', 'conformkit' ); ?></a>
		</div>
		<?php
	}
}
