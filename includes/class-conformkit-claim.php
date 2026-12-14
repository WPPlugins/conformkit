<?php
/**
 * ACSD - Formularul de reclamație pentru lipsa de conformitate (garanția legală,
 * Directiva (UE) 2019/771; remediile: reparare, înlocuire, reducerea prețului,
 * încetarea contractului). Reclamația se salvează înainte de orice email.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Claim {

	const SHORTCODE = 'conformkit_claim';
	const NONCE     = 'conformkit_claim';
	const SLUG      = 'conformkit-claims';
	const PER_PAGE  = 50;

	/**
	 * ACSD - Rezultatul cererii curente.
	 *
	 * @var array<mixed>
	 */
	protected static $state = array();

	/**
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 22 );
		add_action( 'admin_post_conformkit_claims_export', array( __CLASS__, 'export' ) );

		if ( 'yes' !== ConformKit_Shop_Settings::get( 'claims_enabled' ) ) {
			return;
		}
		add_action( 'template_redirect', array( __CLASS__, 'handle' ) );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'account_action' ), 11, 2 );
	}

	/**
	 * @return array<string,string>
	 */
	public static function remedies() {
		return array(
			'repair'      => __( 'Repair', 'conformkit' ),
			'replacement' => __( 'Replacement', 'conformkit' ),
			'reduction'   => __( 'Price reduction', 'conformkit' ),
			'termination' => __( 'Ending the contract (refund)', 'conformkit' ),
		);
	}

	/**
	 * @param WC_Order|null $order Comanda.
	 * @return string
	 */
	public static function url( $order = null ) {
		$page = ConformKit_Shop_Settings::claims_page_id();
		if ( ! $page ) {
			return '';
		}
		$url = get_permalink( $page );
		if ( $order instanceof WC_Order ) {
			$url = add_query_arg(
				array(
					'order' => $order->get_id(),
					'key'   => $order->get_order_key(),
				),
				$url
			);
		}
		return $url;
	}

	/**
	 * ACSD - În Contul meu > Comenzi, pentru comenzile finalizate.
	 *
	 * @param array<mixed> $actions Acțiunile.
	 * @param WC_Order     $order   Comanda.
	 * @return array<mixed>
	 */
	public static function account_action( $actions, $order ) {
		$url = self::url( $order );
		if ( $url && $order instanceof WC_Order && 'completed' === $order->get_status() ) {
			$actions['conformkit_claim'] = array(
				'url'  => $url,
				'name' => __( 'Report a defect', 'conformkit' ),
			);
		}
		return $actions;
	}

	/**
	 * @return bool
	 */
	protected static function is_form_page() {
		$page = ConformKit_Shop_Settings::claims_page_id();
		if ( $page && is_page( $page ) ) {
			return true;
		}
		$post = is_singular() ? get_post() : null;
		return $post && has_shortcode( $post->post_content, self::SHORTCODE );
	}

	/**
	 * @return void
	 */
	public static function handle() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verificat mai jos.
		$post = 'post' === $method && ! empty( $_POST['conformkit_claim'] );
		if ( ! $post && ! self::is_form_page() ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Constanta standard a pluginurilor de cache.
		}
		nocache_headers();
		if ( $post ) {
			self::submit();
		}
	}

	/**
	 * ACSD - Verificăm, salvăm, apoi trimitem emailurile.
	 *
	 * @return void
	 */
	protected static function submit() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verificat mai jos, în ConformKit_Withdrawal::form_nonce_ok() (clienți conectați).
		$input = array(
			'name'    => isset( $_POST['conformkit_name'] ) ? sanitize_text_field( wp_unslash( $_POST['conformkit_name'] ) ) : '',
			'email'   => isset( $_POST['conformkit_email'] ) ? sanitize_email( wp_unslash( $_POST['conformkit_email'] ) ) : '',
			'number'  => isset( $_POST['conformkit_order'] ) ? sanitize_text_field( wp_unslash( $_POST['conformkit_order'] ) ) : '',
			'key'     => isset( $_POST['conformkit_key'] ) ? sanitize_text_field( wp_unslash( $_POST['conformkit_key'] ) ) : '',
			'product' => isset( $_POST['conformkit_product'] ) ? sanitize_text_field( wp_unslash( $_POST['conformkit_product'] ) ) : '',
			'noticed' => isset( $_POST['conformkit_noticed'] ) ? sanitize_text_field( wp_unslash( $_POST['conformkit_noticed'] ) ) : '',
			'defect'  => isset( $_POST['conformkit_defect'] ) ? sanitize_textarea_field( wp_unslash( $_POST['conformkit_defect'] ) ) : '',
			'remedy'  => isset( $_POST['conformkit_remedy'] ) ? sanitize_key( wp_unslash( $_POST['conformkit_remedy'] ) ) : '',
		);
		$trap  = ! empty( $_POST['conformkit_website'] );
		// phpcs:enable

		self::$state = array( 'input' => $input );

		if ( $trap || ! ConformKit_Withdrawal::form_nonce_ok( self::NONCE, '_conformkit_claim_nonce' ) ) {
			self::$state['error'] = __( 'This page expired. Please fill in the form again.', 'conformkit' );
			return;
		}
		if ( '' === $input['name'] || ! is_email( $input['email'] ) || '' === $input['number'] || '' === $input['defect'] || ! isset( self::remedies()[ $input['remedy'] ] ) ) {
			self::$state['error'] = __( 'Please fill in every required field.', 'conformkit' );
			return;
		}
		if ( '' !== $input['noticed'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $input['noticed'] ) ) {
			$input['noticed'] = '';
		}

		$order_key = 'c|' . strtolower( $input['number'] ) . '|' . strtolower( $input['email'] );
		if ( ! ConformKit_Withdrawal::rate_ok( 'claim_ip', ConformKit_Withdrawal::client_ip(), 10 ) || ConformKit_Withdrawal::rate_blocked( 'claim_order', $order_key, 5 ) ) {
			self::$state['error'] = __( 'Too many attempts. Please try again in 15 minutes.', 'conformkit' );
			return;
		}

		$order = ConformKit_Withdrawal::find_order( $input['number'], $input['email'], $input['key'] );
		if ( ! $order ) {
			ConformKit_Withdrawal::rate_hit( 'claim_order', $order_key );
			self::$state['error'] = __( 'No order matches this order number and email address.', 'conformkit' );
			return;
		}

		// ACSD - Cel mult o reclamație pe comandă la 24 de ore (fără spam din numele magazinului).
		if ( self::recent( $order->get_id() ) ) {
			self::$state['error'] = __( 'A claim for this order was received in the last 24 hours. We will answer it by email.', 'conformkit' );
			return;
		}

		$id = self::save( $order, $input );
		if ( ! $id ) {
			self::$state['error'] = __( 'The request could not be saved. Please try again or contact us by email.', 'conformkit' );
			return;
		}
		$row = self::get( $id );
		self::notify( $order, $row );
		self::$state = array( 'row' => $row );
	}

	/**
	 * ACSD - API pentru extensii (ConformKit Pro, formularul din Contul meu): salvează, apoi trimite emailurile.
	 * Apelantul verifică deja comanda, drepturile, nonce-ul și limitele.
	 *
	 * @param WC_Order     $order Comanda.
	 * @param array<mixed> $input name, product, noticed (Y-m-d), defect, remedy.
	 * @return int ID-ul reclamației sau 0.
	 */
	public static function create( $order, $input ) {
		$input = wp_parse_args(
			$input,
			array(
				'name'    => '',
				'product' => '',
				'noticed' => '',
				'defect'  => '',
				'remedy'  => '',
			)
		);
		// ACSD - Sanitize here too: callers are extensions, not only our own form.
		$input['name']    = sanitize_text_field( (string) $input['name'] );
		$input['product'] = sanitize_text_field( (string) $input['product'] );
		$input['defect']  = sanitize_textarea_field( (string) $input['defect'] );
		$input['noticed'] = sanitize_text_field( (string) $input['noticed'] );
		$input['remedy']  = sanitize_key( (string) $input['remedy'] );
		if ( ! $order instanceof WC_Order || '' === trim( $input['defect'] ) || ! isset( self::remedies()[ $input['remedy'] ] ) ) {
			return 0;
		}
		if ( '' === $input['name'] ) {
			$input['name'] = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		}
		if ( '' !== $input['noticed'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $input['noticed'] ) ) {
			$input['noticed'] = '';
		}
		$id = self::save( $order, $input );
		if ( $id ) {
			self::notify( $order, self::get( $id ) );
		}
		return $id;
	}

	/**
	 * @param int $order_id Comanda.
	 * @return bool
	 */
	protected static function recent( $order_id ) {
		global $wpdb;
		$table = ConformKit_Install::table( 'claims' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE order_id = %d AND submitted_at > %s LIMIT 1", $order_id, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
	}

	/**
	 * @param WC_Order     $order Comanda.
	 * @param array<mixed> $input Datele.
	 * @return int
	 */
	protected static function save( $order, $input ) {
		global $wpdb;
		$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
			ConformKit_Install::table( 'claims' ),
			array(
				'order_id'      => $order->get_id(),
				'order_number'  => $order->get_order_number(),
				'user_id'       => get_current_user_id(),
				'customer_name' => $input['name'],
				'email'         => $order->get_billing_email(),
				'product'       => '' !== $input['product'] ? $input['product'] : ConformKit_Withdrawal::items_text( $order ),
				'noticed_on'    => '' !== $input['noticed'] ? $input['noticed'] : null,
				'defect'        => $input['defect'],
				'remedy'        => $input['remedy'],
				'status'        => 'new',
				'submitted_at'  => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		if ( ! $ok ) {
			return 0;
		}
		$id = (int) $wpdb->insert_id;
		$order->add_order_note( __( 'ConformKit: the customer reported a defect under the legal guarantee.', 'conformkit' ) );
		return $id;
	}

	/**
	 * @param int $id ID.
	 * @return array<mixed>|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = ConformKit_Install::table( 'claims' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	}

	/**
	 * @param WC_Order     $order Comanda.
	 * @param array<mixed> $row   Reclamația.
	 * @return string
	 */
	public static function summary_html( $order, $row ) {
		$remedies = self::remedies();
		$rows     = array(
			__( 'Order number', 'conformkit' )      => $order->get_order_number(),
			__( 'Name of consumer', 'conformkit' )  => $row['customer_name'],
			__( 'Email', 'conformkit' )             => $row['email'],
			__( 'Product', 'conformkit' )           => $row['product'],
			__( 'Defect noticed on', 'conformkit' ) => $row['noticed_on'] ? wp_date( get_option( 'date_format' ), strtotime( $row['noticed_on'] . ' 12:00 UTC' ) ) : '',
			__( 'Defect', 'conformkit' )            => $row['defect'],
			__( 'Remedy asked for', 'conformkit' )  => isset( $remedies[ $row['remedy'] ] ) ? $remedies[ $row['remedy'] ] : $row['remedy'],
			__( 'Submitted on', 'conformkit' )      => ConformKit_Withdrawal::format_time( $row['submitted_at'] ),
		);
		$html     = '<table cellspacing="0" cellpadding="6" style="border-collapse:collapse;width:100%;">';
		foreach ( array_filter( $rows ) as $label => $value ) {
			$html .= '<tr><th scope="row" style="text-align:left;vertical-align:top;border:1px solid #e5e5e5;">' . esc_html( $label ) . '</th><td style="border:1px solid #e5e5e5;">' . nl2br( esc_html( $value ) ) . '</td></tr>';
		}
		return $html . '</table>';
	}

	/**
	 * @param WC_Order     $order Comanda.
	 * @param array<mixed> $row   Reclamația.
	 * @return void
	 */
	protected static function notify( $order, $row ) {
		$mailer = WC()->mailer();
		$body   = self::summary_html( $order, $row );
		$mailer->send(
			$row['email'],
			/* translators: %s: order number */
			sprintf( __( 'Defect claim received – order %s', 'conformkit' ), $row['order_number'] ),
			$mailer->wrap_message( __( 'We received your claim', 'conformkit' ), '<p>' . esc_html__( 'We received your claim under the legal guarantee of conformity. Its content is below.', 'conformkit' ) . '</p>' . $body )
		);
		$admin = ConformKit_Shop_Settings::get( 'withdrawal_notify' );
		$admin = is_email( $admin ) ? $admin : get_option( 'admin_email' );
		$mailer->send(
			$admin,
			/* translators: %s: order number */
			sprintf( __( 'New defect claim – order %s', 'conformkit' ), $row['order_number'] ),
			$mailer->wrap_message( __( 'New defect claim', 'conformkit' ), $body )
		);
	}

	/**
	 * @return string
	 */
	public static function shortcode() {
		if ( 'yes' !== ConformKit_Shop_Settings::get( 'claims_enabled' ) || ! function_exists( 'wc_get_order' ) ) {
			return '';
		}
		wp_enqueue_style( 'conformkit-shop' );
		$state = self::$state;

		ob_start();
		echo '<div class="conformkit-withdrawal conformkit-claim">';
		if ( ! empty( $state['row'] ) ) {
			echo '<div class="conformkit-success" role="status"><p><strong>' . esc_html__( 'Your claim was received.', 'conformkit' ) . '</strong></p><p>';
			/* translators: %s: email address */
			echo esc_html( sprintf( __( 'A confirmation was sent to %s.', 'conformkit' ), $state['row']['email'] ) );
			echo '</p></div></div>';
			return (string) ob_get_clean();
		}

		$input = isset( $state['input'] ) ? $state['input'] : array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Doar precompletare din linkul cu cheia comenzii.
		$key = isset( $input['key'] ) ? $input['key'] : ( isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '' );
		if ( empty( $input ) && isset( $_GET['order'] ) ) {
			$order = wc_get_order( absint( $_GET['order'] ) );
			if ( $order && '' !== $key && hash_equals( $order->get_order_key(), $key ) ) {
				$input = array(
					'number' => $order->get_order_number(),
					'email'  => $order->get_billing_email(),
					'name'   => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
				);
			}
		}
		// phpcs:enable
		$val = function ( $k ) use ( $input ) {
			return isset( $input[ $k ] ) ? (string) $input[ $k ] : '';
		};

		if ( ! empty( $state['error'] ) ) {
			echo '<div class="conformkit-error" role="alert"><p>' . esc_html( $state['error'] ) . '</p></div>';
		}
		?>
		<form method="post" class="conformkit-form" novalidate>
			<p><?php esc_html_e( 'Report a product that is faulty or not as described. Under the legal guarantee of conformity you can ask for repair or replacement, and in some cases a price reduction or a refund.', 'conformkit' ); ?></p>
			<?php
			$fields = array(
				'name'    => array( __( 'Your name', 'conformkit' ), 'text', true, 'name' ),
				'number'  => array( __( 'Order number', 'conformkit' ), 'text', true, 'off' ),
				'email'   => array( __( 'Email address used for the order', 'conformkit' ), 'email', true, 'email' ),
				'product' => array( __( 'Product', 'conformkit' ), 'text', false, 'off' ),
				'noticed' => array( __( 'Defect noticed on', 'conformkit' ), 'date', false, 'off' ),
			);
			foreach ( $fields as $k => $f ) :
				$name = 'number' === $k ? 'order' : $k;
				?>
			<p class="conformkit-field">
				<label for="conformkit_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $f[0] ); ?><?php echo $f[2] ? ' <span aria-hidden="true">*</span>' : ''; ?></label>
				<input type="<?php echo esc_attr( $f[1] ); ?>" id="conformkit_<?php echo esc_attr( $name ); ?>" name="conformkit_<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $val( $k ) ); ?>" autocomplete="<?php echo esc_attr( $f[3] ); ?>"<?php echo $f[2] ? ' required' : ''; ?>>
			</p>
			<?php endforeach; ?>
			<p class="conformkit-field">
				<label for="conformkit_defect"><?php esc_html_e( 'What is wrong with the product?', 'conformkit' ); ?> <span aria-hidden="true">*</span></label>
				<textarea id="conformkit_defect" name="conformkit_defect" rows="5" required><?php echo esc_textarea( $val( 'defect' ) ); ?></textarea>
			</p>
			<fieldset class="conformkit-field">
				<legend><?php esc_html_e( 'What would you like us to do?', 'conformkit' ); ?> <span aria-hidden="true">*</span></legend>
				<?php foreach ( self::remedies() as $k => $label ) : ?>
					<label><input type="radio" name="conformkit_remedy" value="<?php echo esc_attr( $k ); ?>" <?php checked( $val( 'remedy' ), $k ); ?> required> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<p class="conformkit-hp" aria-hidden="true">
				<label for="conformkit_website_c">Website</label>
				<input type="text" id="conformkit_website_c" name="conformkit_website" value="" tabindex="-1" autocomplete="off">
			</p>
			<?php wp_nonce_field( self::NONCE, '_conformkit_claim_nonce' ); ?>
			<input type="hidden" name="conformkit_key" value="<?php echo esc_attr( $key ); ?>">
			<input type="hidden" name="conformkit_claim" value="1">
			<p><button type="submit" class="button conformkit-button"><?php esc_html_e( 'Send the claim', 'conformkit' ); ?></button></p>
		</form>
		<?php
		echo '</div>';
		return (string) ob_get_clean();
	}

	/**
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'conformkit',
			__( 'Claims', 'conformkit' ),
			__( 'Claims', 'conformkit' ),
			ConformKit_Shop_Settings::CAP,
			self::SLUG,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * @param int $limit  Câte.
	 * @param int $offset De unde.
	 * @return array<mixed>
	 */
	protected static function rows( $limit, $offset = 0 ) {
		global $wpdb;
		$table = ConformKit_Install::table( 'claims' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d OFFSET %d", $limit, $offset ), ARRAY_A );
	}

	/**
	 * @return void
	 */
	public static function page() {
		if ( ! current_user_can( ConformKit_Shop_Settings::CAP ) ) {
			return;
		}
		global $wpdb;
		$table = ConformKit_Install::table( 'claims' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		$rows     = self::rows( self::PER_PAGE, ( $paged - 1 ) * self::PER_PAGE );
		$remedies = self::remedies();
		$export   = wp_nonce_url( admin_url( 'admin-post.php?action=conformkit_claims_export' ), 'conformkit_claims_export' );
		?>
		<?php
		ConformKit_Admin_UI::open(
			self::SLUG,
			__( 'Claims', 'conformkit' ),
			$total ? ConformKit_Admin_UI::link_button( $export, __( 'Export CSV', 'conformkit' ) ) : '',
			__( 'Defect claims under the legal guarantee, newest first.', 'conformkit' ),
			__( 'Requests', 'conformkit' )
		);
		?>
			<div class="ck-card ck-card--table">
			<table class="ck-table">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Submitted on', 'conformkit' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Order', 'conformkit' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Customer', 'conformkit' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Product', 'conformkit' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Defect', 'conformkit' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Remedy asked for', 'conformkit' ); ?></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="6" class="ck-empty"><?php esc_html_e( 'No claims yet.', 'conformkit' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<?php $order = wc_get_order( (int) $row['order_id'] ); ?>
					<tr>
						<td><?php echo esc_html( ConformKit_Withdrawal::format_time( $row['submitted_at'] ) ); ?></td>
						<td>
						<?php
						if ( $order ) :
							?>
							<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $row['order_number'] ); ?></a>
							<?php
else :
	?>
							#<?php echo esc_html( $row['order_number'] ); ?><?php endif; ?></td>
						<td><span class="ck-person"><?php echo ConformKit_Admin_UI::avatar( $row['customer_name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?><span><strong><?php echo esc_html( $row['customer_name'] ); ?></strong><a href="mailto:<?php echo esc_attr( $row['email'] ); ?>"><?php echo esc_html( $row['email'] ); ?></a></span></span></td>
						<td><?php echo nl2br( esc_html( $row['product'] ) ); ?></td>
						<td><?php echo nl2br( esc_html( $row['defect'] ) ); ?></td>
						<td><?php echo esc_html( isset( $remedies[ $row['remedy'] ] ) ? $remedies[ $row['remedy'] ] : $row['remedy'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php
			$pages = (int) ceil( $total / self::PER_PAGE );
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post(
					(string) paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $paged,
							'total'   => $pages,
						)
					)
				) . '</div></div>';
			}
			ConformKit_Admin_UI::close();
	}

	/**
	 * @return void
	 */
	public static function export() {
		if ( ! current_user_can( ConformKit_Shop_Settings::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'conformkit' ), 403 );
		}
		check_admin_referer( 'conformkit_claims_export' );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="claims-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $out, array( 'id', 'submitted_at_utc', 'order_number', 'order_id', 'customer_name', 'email', 'product', 'noticed_on', 'defect', 'remedy', 'status' ) );
		$offset = 0;
		do {
			$rows = self::rows( 500, $offset );
			foreach ( $rows as $row ) {
				$line = array( $row['id'], $row['submitted_at'], $row['order_number'], $row['order_id'], $row['customer_name'], $row['email'], $row['product'], $row['noticed_on'], $row['defect'], $row['remedy'], $row['status'] );
				fputcsv( $out, array_map( array( 'ConformKit_Withdrawal_Admin', 'cell' ), $line ) );
			}
			$offset += 500;
			$more    = 500 === count( $rows );
		} while ( $more );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
