<?php
/**
 * ACSD - Butonul de retragere: Directiva (UE) 2023/2673, art. 11a din Directiva 2011/83/UE.
 * Pasul 1: declarația (nume, comandă, email). Pasul 2: „Confirmați retragerea aici”.
 * Declarația se salvează înainte de orice email; clientul primește confirmarea pe email.
 * Fără WooCommerce: clientul scrie el referința contractului și ce retrage (nu există comenzi de verificat).
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Withdrawal {

	const NONCE = 'conformkit_withdrawal';

	const SHORTCODE      = 'conformkit_withdrawal';
	const LINK_SHORTCODE = 'conformkit_withdrawal_link';
	const TOKEN_TTL      = 1800;
	const RATE_LIMIT     = 10;

	// ACSD - Without WooCommerce anyone can type any email: caps per recipient and per site.
	const MAIL_PER_DAY  = 3;
	const SITE_PER_HOUR = 20;

	// ACSD - Max lengths of the form fields.
	const MAX = array(
		'name'    => 100,
		'number'  => 64,
		'items'   => 2000,
		'address' => 300,
	);

	/**
	 * ACSD - Rezultatul cererii curente, afișat de shortcode.
	 *
	 * @var array<mixed>
	 */
	protected static $state = array();

	/**
	 * ACSD - Link already placed on this page (shortcode or widget)? Then the footer adds nothing.
	 *
	 * @var bool
	 */
	public static $link_shown = false;

	/**
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_shortcode( self::LINK_SHORTCODE, array( __CLASS__, 'link_html' ) );
		add_filter( 'conformkit_official_text', array( __CLASS__, 'own_label' ), 10, 3 );

		if ( 'yes' !== ConformKit_Shop_Settings::get( 'withdrawal_enabled' ) ) {
			return;
		}

		add_action( 'template_redirect', array( __CLASS__, 'handle' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer_link' ), 12 );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'account_action' ), 10, 2 );
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'email_link' ), 20, 4 );
	}

	/**
	 * ACSD - The merchant's own clear wording for the button and link (Art. 11a: or a corresponding unambiguous formulation).
	 *
	 * @param string $value    Official text.
	 * @param string $key      Text key.
	 * @param string $language Language of the notice.
	 * @return string
	 */
	public static function own_label( $value, $key, $language = '' ) {
		if ( 'button' !== $key ) {
			return $value;
		}
		$own = trim( sanitize_text_field( (string) ConformKit_Shop_Settings::get( 'withdrawal_label' ) ) );
		if ( '' !== $own ) {
			return $own;
		}
		// ACSD - Romanian default without "aici" (OUG 34/2014 art. 11^1 accepts a similar clear wording).
		return 'ro' === $language ? 'Retragere din contract' : $value;
	}

	/**
	 * ACSD - Are there WooCommerce orders to check against?
	 *
	 * @return bool
	 */
	public static function woo() {
		return function_exists( 'wc_get_order' );
	}

	/**
	 * ACSD - Linkul către pagină; cu comandă și cheie, formularul vine completat.
	 *
	 * @param WC_Order|null $order Comanda.
	 * @return string
	 */
	public static function url( $order = null ) {
		$page_id = ConformKit_Shop_Settings::page_id();
		if ( ! $page_id ) {
			return '';
		}
		$url = get_permalink( $page_id );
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
	 * @return void
	 */
	public static function enqueue() {
		if ( 'yes' === ConformKit_Shop_Settings::get( 'withdrawal_footer' ) || self::is_form_page() ) {
			wp_enqueue_style( 'conformkit-shop' );
		}
	}

	/**
	 * ACSD - Pagina aleasă sau orice pagină care are shortcode-ul formularului.
	 *
	 * @return bool
	 */
	protected static function is_form_page() {
		$page_id = ConformKit_Shop_Settings::page_id();
		if ( $page_id && is_page( $page_id ) ) {
			return true;
		}
		$post = is_singular() ? get_post() : null;
		return $post && has_shortcode( $post->post_content, self::SHORTCODE );
	}

	/**
	 * ACSD - Linkul permanent, vizibil pe toată durata termenului (art. 11a alin. 1).
	 *
	 * @return void
	 */
	public static function footer_link() {
		if ( 'yes' !== ConformKit_Shop_Settings::get( 'withdrawal_footer' ) || self::is_form_page() || self::$link_shown ) {
			return;
		}
		$html = self::link_html();
		if ( '' !== $html ) {
			// ACSD - Spacing only for the automatic footer bar; the link itself has none (shortcode, widget).
			echo '<div class="conformkit-withdrawal-footer" style="text-align:center;padding:8px 16px;">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link_html() escapes.
		}
	}

	/**
	 * ACSD - "Withdraw from contract here" link; also the [conformkit_withdrawal_link] shortcode.
	 *
	 * @return string
	 */
	public static function link_html() {
		$url = 'yes' === ConformKit_Shop_Settings::get( 'withdrawal_enabled' ) ? self::url() : '';
		if ( ! $url ) {
			return '';
		}
		wp_enqueue_style( 'conformkit-shop' );
		self::$link_shown = true;
		return '<p class="conformkit-withdrawal-link"><a href="' . esc_url( $url ) . '">' . esc_html( ConformKit_Official_Texts::get( 'button' ) ) . '</a></p>';
	}

	/**
	 * ACSD - Butonul din Contul meu > Comenzi, cât timp termenul curge.
	 *
	 * @param array<mixed>    $actions Acțiunile.
	 * @param WC_Order $order   Comanda.
	 * @return array<mixed>
	 */
	public static function account_action( $actions, $order ) {
		if ( ! self::is_eligible( $order ) || self::is_late( $order ) || self::previous( $order ) ) {
			return $actions;
		}
		$actions['conformkit_withdraw'] = array(
			'url'  => self::url( $order ),
			'name' => __( 'Withdraw', 'conformkit' ),
		);
		return $actions;
	}

	/**
	 * ACSD - Linkul în emailurile către client, după tabelul comenzii.
	 *
	 * @param WC_Order $order         Comanda.
	 * @param bool     $sent_to_admin Către admin.
	 * @param bool     $plain_text    Text simplu.
	 * @param WC_Email $email         Emailul.
	 *
	 * @return void
	 */
	public static function email_link( $order, $sent_to_admin, $plain_text, $email = null ) {
		if ( $sent_to_admin || ! $order instanceof WC_Order || ! self::is_eligible( $order ) ) {
			return;
		}
		if ( $email && ! in_array( $email->id, array( 'customer_processing_order', 'customer_completed_order', 'customer_on_hold_order' ), true ) ) {
			return;
		}
		$url = self::url( $order );
		if ( ! $url ) {
			return;
		}
		if ( $plain_text ) {
			echo "\n" . esc_html( ConformKit_Official_Texts::get( 'button' ) ) . ': ' . esc_url_raw( $url ) . "\n";
			return;
		}
		echo '<p><a href="' . esc_url( $url ) . '">' . esc_html( ConformKit_Official_Texts::get( 'button' ) ) . '</a></p>';
	}

	/**
	 * ACSD - Comenzi pentru care are sens retragerea.
	 *
	 * @param WC_Order $order Comanda.
	 * @return bool
	 */
	public static function is_eligible( $order ) {
		return $order instanceof WC_Order
			&& in_array( $order->get_status(), array( 'processing', 'completed', 'on-hold' ), true );
	}

	/**
	 * ACSD - Termenul se socotește de la finalizarea comenzii (aproximarea livrării).
	 *
	 * @param WC_Order $order Comanda.
	 * @return bool
	 */
	public static function is_late( $order ) {
		$from = $order->get_date_completed();
		if ( ! $from ) {
			return false;
		}
		$days = (int) ConformKit_Shop_Settings::get( 'withdrawal_days' );
		return time() > $from->getTimestamp() + $days * DAY_IN_SECONDS;
	}

	/**
	 * ACSD - Procesăm POST-ul înainte de output.
	 *
	 * @return void
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Formular public: pasul 2 cere tokenul aleator din pasul 1.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		$post   = 'post' === $method && ! empty( $_POST['conformkit_step'] );

		if ( ! $post && ! self::is_form_page() ) {
			return;
		}

		// ACSD - Pagina nu se pune în cache: are formular și răspunsuri personale.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Constanta standard a pluginurilor de cache.
		}
		nocache_headers();

		if ( ! $post ) {
			return;
		}

		$step = sanitize_key( wp_unslash( $_POST['conformkit_step'] ) );
		if ( '1' === $step ) {
			self::step_one();
		} elseif ( '2' === $step ) {
			self::step_two();
		}
		// phpcs:enable
	}

	/**
	 * ACSD - Nonce pentru formularele publice. Un client conectat trebuie să-l aibă valid (CSRF pe
	 * sesiunea lui). Un vizitator neconectat nu are sesiune de falsificat, iar un nonce din cache-ul
	 * paginii ar bloca un drept legal: acolo contează capcana, limitele și (la retragere) tokenul din pasul 1.
	 *
	 * @param string $action Acțiunea.
	 * @param string $field  Câmpul.
	 * @return bool
	 */
	public static function form_nonce_ok( $action, $field ) {
		if ( ! is_user_logged_in() ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Aici chiar verificăm nonce-ul.
		$nonce = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
		return (bool) wp_verify_nonce( $nonce, $action );
	}

	/**
	 * ACSD - Pasul 1: verificăm comanda și arătăm declarația spre confirmare.
	 *
	 * @return void
	 */
	protected static function step_one() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$input = array(
			'name'    => isset( $_POST['conformkit_name'] ) ? sanitize_text_field( wp_unslash( $_POST['conformkit_name'] ) ) : '',
			'email'   => isset( $_POST['conformkit_email'] ) ? sanitize_email( wp_unslash( $_POST['conformkit_email'] ) ) : '',
			'number'  => isset( $_POST['conformkit_order'] ) ? sanitize_text_field( wp_unslash( $_POST['conformkit_order'] ) ) : '',
			'items'   => isset( $_POST['conformkit_items'] ) ? sanitize_textarea_field( wp_unslash( $_POST['conformkit_items'] ) ) : '',
			'address' => isset( $_POST['conformkit_address'] ) ? sanitize_text_field( wp_unslash( $_POST['conformkit_address'] ) ) : '',
			'key'     => isset( $_POST['conformkit_key'] ) ? sanitize_text_field( wp_unslash( $_POST['conformkit_key'] ) ) : '',
		);
		$trap  = ! empty( $_POST['conformkit_website'] );
		// phpcs:enable

		self::$state = array(
			'step'  => 1,
			'input' => $input,
		);

		if ( $trap ) {
			self::$state['error'] = __( 'The request could not be sent.', 'conformkit' );
			return;
		}
		if ( ! self::form_nonce_ok( self::NONCE, '_conformkit_withdrawal_nonce' ) ) {
			self::$state['error'] = __( 'This page expired. Please fill in the form again.', 'conformkit' );
			return;
		}

		foreach ( self::MAX as $field => $max ) {
			if ( mb_strlen( $input[ $field ] ) > $max ) {
				self::$state['error'] = __( 'One of the fields is too long. Please shorten it.', 'conformkit' );
				return;
			}
		}

		// ACSD - Cererile goale nu consumă din limită: verificăm câmpurile înainte.
		if ( ! self::woo() ) {
			if ( '' === $input['name'] || ! is_email( $input['email'] ) || '' === $input['number'] || ( '' === $input['items'] && ! has_filter( 'conformkit_withdrawal_external' ) ) ) {
				self::$state['error'] = __( 'Please fill in your name, a valid email address, the contract reference and what you withdraw from.', 'conformkit' );
				return;
			}
			if ( ! self::rate_ok( 'ip', self::client_ip(), 10 ) ) {
				self::$state['error'] = __( 'Too many attempts. Please try again in 15 minutes.', 'conformkit' );
				return;
			}
			$external = self::external( $input );
			if ( $external ) {
				self::step_external( $input, $external );
				return;
			}
			if ( '' === $input['items'] ) {
				self::$state['error'] = __( 'Please fill in your name, a valid email address, the contract reference and what you withdraw from.', 'conformkit' );
				return;
			}
			if ( ! self::mail_allowed( $input['email'] ) ) {
				self::$state['error'] = __( 'Too many withdrawal statements were sent. Please try again later or contact us by email.', 'conformkit' );
				return;
			}
			$token = wp_generate_password( 40, false, false );
			set_transient(
				'conformkit_w_' . $token,
				array(
					'order_id' => 0,
					'number'   => $input['number'],
					'email'    => $input['email'],
					'name'     => $input['name'],
					'items'    => $input['items'],
					'address'  => $input['address'],
				),
				self::TOKEN_TTL
			);
			self::$state = array(
				'step'  => 2,
				'token' => $token,
				'order' => null,
				'input' => $input,
			);
			return;
		}
		if ( '' === $input['name'] || ! is_email( $input['email'] ) || '' === $input['number'] ) {
			self::$state['error'] = __( 'Please fill in your name, the order number and a valid email address.', 'conformkit' );
			return;
		}

		// ACSD - Limita pe IP e generală; cea pe comandă crește doar la potriviri greșite,
		// cheiată pe comandă + email, ca nimeni să nu blocheze formularul pentru alt client.
		$order_key = strtolower( $input['number'] ) . '|' . strtolower( $input['email'] );
		if ( ! self::rate_ok( 'ip', self::client_ip(), 10 ) || self::rate_blocked( 'order', $order_key, 5 ) ) {
			self::$state['error'] = __( 'Too many attempts. Please try again in 15 minutes.', 'conformkit' );
			return;
		}

		// ACSD - WooCommerce first; an extension answers only for a number WooCommerce does not know.
		$order    = self::find_order( $input['number'], $input['email'], $input['key'] );
		$external = $order ? null : self::external( $input );
		if ( $external ) {
			self::step_external( $input, $external );
			return;
		}
		if ( ! $order ) {
			self::rate_hit( 'order', $order_key );
			self::$state['error'] = __( 'No order matches this order number and email address.', 'conformkit' );
			return;
		}

		$refusal = self::refusal( self::previous( $order ) );
		if ( '' !== $refusal ) {
			self::$state['error'] = $refusal;
			return;
		}

		$token = wp_generate_password( 40, false, false );
		set_transient(
			'conformkit_w_' . $token,
			array(
				'order_id' => $order->get_id(),
				'name'     => $input['name'],
				'items'    => $input['items'],
				'address'  => $input['address'],
			),
			self::TOKEN_TTL
		);

		self::$state = array(
			'step'  => 2,
			'token' => $token,
			'order' => $order,
			'input' => $input,
		);
	}

	/**
	 * ACSD - O singură retragere completă pe comandă; una parțială cel mult o dată la 24 de ore.
	 *
	 * @param array<mixed>|null $prev Ultima retragere a comenzii.
	 * @return string Mesajul de refuz sau ''.
	 */
	protected static function refusal( $prev ) {
		if ( ! $prev ) {
			return '';
		}
		if ( 'partial' !== $prev['note'] ) {
			return sprintf(
				/* translators: %s: date and time */
				__( 'A withdrawal for this order was already received on %s. For anything else, please contact us by email.', 'conformkit' ),
				self::format_time( $prev['submitted_at'] )
			);
		}
		if ( strtotime( $prev['submitted_at'] . ' UTC' ) <= time() - DAY_IN_SECONDS ) {
			return '';
		}
		return sprintf(
			/* translators: %s: date and time */
			__( 'A partial withdrawal for this order was received on %s. You can send another one after 24 hours, or contact us by email.', 'conformkit' ),
			self::format_time( $prev['submitted_at'] )
		);
	}

	/**
	 * ACSD - A contract kept by another plugin (for example Easy Digital Downloads), found by number and email.
	 *
	 * @param array<string,string> $input Step 1 fields.
	 * @return array<string,mixed>|null
	 */
	protected static function external( $input ) {
		/**
		 * ACSD - Let an extension recognise a contract that is not a WooCommerce order.
		 * Return an array only when both the number and the email match the contract, else the value received.
		 * Keys: number, email, items (all goods or services, one per line), late (bool),
		 * error (string shown instead of step 2, e.g. already withdrawn), ref (scalar, returned in conformkit_withdrawal_saved).
		 *
		 * @param array<string,mixed>|null $contract Null.
		 * @param string                   $number   Number typed by the customer.
		 * @param string                   $email    Email typed by the customer.
		 */
		$found = apply_filters( 'conformkit_withdrawal_external', null, $input['number'], $input['email'] );
		if ( ! is_array( $found ) || empty( $found['number'] ) || empty( $found['email'] ) || 0 !== strcasecmp( (string) $found['email'], $input['email'] ) ) {
			return null;
		}
		return array(
			'number' => mb_substr( sanitize_text_field( (string) $found['number'] ), 0, self::MAX['number'] ),
			'email'  => sanitize_email( (string) $found['email'] ),
			'items'  => isset( $found['items'] ) ? sanitize_textarea_field( (string) $found['items'] ) : '',
			'late'   => ! empty( $found['late'] ),
			'error'  => isset( $found['error'] ) ? sanitize_text_field( (string) $found['error'] ) : '',
			'ref'    => isset( $found['ref'] ) && is_scalar( $found['ref'] ) ? (string) $found['ref'] : '',
		);
	}

	/**
	 * ACSD - Step 1 for such a contract: same confirmation screen, no WooCommerce order.
	 *
	 * @param array<string,string> $input    Step 1 fields.
	 * @param array<string,mixed>  $external Contract from external().
	 * @return void
	 */
	protected static function step_external( $input, $external ) {
		if ( '' !== $external['error'] ) {
			self::$state['error'] = $external['error'];
			return;
		}
		if ( '' === $input['items'] && '' === $external['items'] ) {
			self::$state['error'] = __( 'Please fill in your name, a valid email address, the contract reference and what you withdraw from.', 'conformkit' );
			return;
		}
		if ( ! self::mail_allowed( $external['email'], true ) ) {
			self::$state['error'] = __( 'Too many withdrawal statements were sent. Please try again later or contact us by email.', 'conformkit' );
			return;
		}

		// ACSD - Empty, or the prefilled full list left as it was = the whole contract.
		$flat    = function ( $text ) {
			return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		};
		$partial = '' !== $input['items'] && $flat( $input['items'] ) !== $flat( $external['items'] );

		$input['number'] = $external['number'];
		$input['email']  = $external['email'];
		$input['items']  = $partial ? $input['items'] : $external['items'];

		$token = wp_generate_password( 40, false, false );
		set_transient(
			'conformkit_w_' . $token,
			array(
				'order_id' => 0,
				'number'   => $input['number'],
				'email'    => $input['email'],
				'name'     => $input['name'],
				'items'    => $input['items'],
				'address'  => $input['address'],
				'note'     => $partial ? 'partial' : '',
				'late'     => $external['late'] ? 1 : 0,
				'external' => true,
				'ref'      => $external['ref'],
			),
			self::TOKEN_TTL
		);
		self::$state = array(
			'step'  => 2,
			'token' => $token,
			'order' => null,
			'input' => $input,
		);
	}

	/**
	 * ACSD - Pasul 2: „Confirmați retragerea aici” — salvăm, apoi trimitem emailurile.
	 *
	 * @return void
	 */
	protected static function step_two() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$token = isset( $_POST['conformkit_token'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_POST['conformkit_token'] ) ) ) : '';
		$data  = $token ? get_transient( 'conformkit_w_' . $token ) : false;
		if ( ! $data ) {
			self::$state = array(
				'step'  => 1,
				'error' => __( 'This page expired. Please fill in the form again.', 'conformkit' ),
			);
			return;
		}

		// ACSD - Confirmările aceluiași contract trec pe rând: verificare + salvare sub același lacăt.
		$lock = self::lock( $data );
		if ( false === $lock ) {
			self::$state = array(
				'step'  => 1,
				'error' => __( 'The request could not be saved. Please try again or contact us by email.', 'conformkit' ),
			);
			return;
		}
		$result = self::confirm( $token, $data );
		self::unlock( $lock );

		if ( is_string( $result ) ) {
			self::$state = array(
				'step'  => 1,
				'error' => $result,
			);
			return;
		}
		list( $order, $id ) = $result;

		$row = self::get( $id );
		if ( ! $order ) {
			self::rate_hit( 'mail', strtolower( (string) $data['email'] ), DAY_IN_SECONDS );
			if ( empty( $data['external'] ) ) {
				self::rate_hit( 'site', 'all', HOUR_IN_SECONDS );
			}
		}
		self::notify( $order, $row );

		self::$state = array(
			'step' => 3,
			'row'  => $row,
		);
	}

	/**
	 * ACSD - Lacăt MySQL pe contract. Unde GET_LOCK nu există, mergem mai departe: dreptul de retragere nu se blochează.
	 *
	 * @param array<mixed> $data Datele din pasul 1.
	 * @return string|false Numele lacătului ('' = nimic de blocat), false = îl ține altcineva.
	 */
	protected static function lock( $data ) {
		global $wpdb;

		if ( ! empty( $data['order_id'] ) ) {
			$contract = 'order|' . $data['order_id'];
		} elseif ( ! empty( $data['external'] ) ) {
			$contract = 'external|' . strtolower( $data['number'] );
		} else {
			return '';
		}
		$name = 'conformkit_' . md5( $wpdb->prefix . $contract );
		$got  = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return '0' === (string) $got ? false : $name;
	}

	/**
	 * @param string $name Numele din lock().
	 * @return void
	 */
	protected static function unlock( $name ) {
		global $wpdb;

		if ( '' !== $name ) {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
	}

	/**
	 * ACSD - Sub lacăt: regulile din pasul 1 se verifică din nou, apoi salvăm.
	 *
	 * @param string       $token Tokenul din pasul 1.
	 * @param array<mixed> $data  Datele din pasul 1.
	 * @return array{0:WC_Order|null,1:int}|string Comanda + ID-ul, sau mesajul de eroare.
	 */
	protected static function confirm( $token, $data ) {
		global $wpdb;

		// ACSD - Tokenul se consumă o singură dată: doar cererea care reușește ștergerea salvează.
		if ( ! delete_transient( 'conformkit_w_' . $token ) ) {
			return __( 'This page expired. Please fill in the form again.', 'conformkit' );
		}

		$order = ! empty( $data['order_id'] ) && self::woo() ? wc_get_order( $data['order_id'] ) : null;
		if ( ! $order && ! empty( $data['order_id'] ) ) {
			return __( 'No order matches this order number and email address.', 'conformkit' );
		}

		if ( $order ) {
			// ACSD - Din tabelul nostru, nu din meta: meta comenzii poate fi în cache.
			$table = ConformKit_Install::table( 'withdrawals' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$prev    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE order_id = %d ORDER BY id DESC LIMIT 1", $order->get_id() ), ARRAY_A );
			$refusal = self::refusal( $prev ? $prev : self::previous( $order ) );
			if ( '' !== $refusal ) {
				return $refusal;
			}
		} elseif ( ! empty( $data['external'] ) ) {
			$contract = self::external( $data );
			if ( $contract && '' !== $contract['error'] ) {
				return $contract['error'];
			}
		}

		if ( ! $order && ! self::mail_allowed( (string) $data['email'], ! empty( $data['external'] ) ) ) {
			return __( 'Too many withdrawal statements were sent. Please try again later or contact us by email.', 'conformkit' );
		}

		$id = self::save( $order, $data );
		if ( ! $id ) {
			return __( 'The request could not be saved. Please try again or contact us by email.', 'conformkit' );
		}

		if ( ! empty( $data['external'] ) ) {
			/**
			 * ACSD - A statement for an extension's contract was saved (before the emails): mark the contract there.
			 *
			 * @param string       $ref What the extension gave in conformkit_withdrawal_external.
			 * @param array<mixed> $row Saved statement.
			 */
			do_action( 'conformkit_withdrawal_saved', $data['ref'], self::get( $id ) );
		}
		return array( $order, $id );
	}

	/**
	 * ACSD - Salvarea declarației. Asta e dovada, deci vine prima.
	 *
	 * @param WC_Order $order Comanda.
	 * @param array<mixed>    $data  Datele din pasul 1.
	 * @return int ID-ul sau 0.
	 */
	protected static function save( $order, $data ) {
		global $wpdb;

		if ( ! $order ) {
			// ACSD - No WooCommerce order: the statement is exactly what the customer wrote.
			$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
				ConformKit_Install::table( 'withdrawals' ),
				array(
					'order_id'      => 0,
					'order_number'  => mb_substr( $data['number'], 0, 64 ),
					'user_id'       => get_current_user_id(),
					'customer_name' => $data['name'],
					'email'         => $data['email'],
					'address'       => $data['address'],
					'items'         => $data['items'],
					'note'          => isset( $data['note'] ) ? $data['note'] : '',
					'late'          => empty( $data['late'] ) ? 0 : 1,
					'submitted_at'  => gmdate( 'Y-m-d H:i:s' ),
				),
				array( '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
			);
			return $ok ? (int) $wpdb->insert_id : 0;
		}

		$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
			ConformKit_Install::table( 'withdrawals' ),
			array(
				'order_id'      => $order->get_id(),
				'order_number'  => $order->get_order_number(),
				'user_id'       => get_current_user_id(),
				'customer_name' => $data['name'],
				'email'         => $order->get_billing_email(),
				'address'       => $data['address'],
				'items'         => '' !== $data['items'] ? $data['items'] : self::items_text( $order ),
				'note'          => '' !== $data['items'] ? 'partial' : '',
				'late'          => self::is_late( $order ) ? 1 : 0,
				'submitted_at'  => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		if ( ! $ok ) {
			return 0;
		}

		$id = (int) $wpdb->insert_id;
		$order->update_meta_data( '_conformkit_withdrawal_id', (string) $id );
		$order->add_order_note(
			sprintf(
				/* translators: %s: date and time */
				__( 'ConformKit: the customer submitted a withdrawal statement on %s.', 'conformkit' ),
				self::format_time( gmdate( 'Y-m-d H:i:s' ) )
			)
		);
		$order->save();

		return $id;
	}

	/**
	 * ACSD - Un rând din tabel.
	 *
	 * @param int $id ID-ul.
	 * @return array<mixed>|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = ConformKit_Install::table( 'withdrawals' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	}

	/**
	 * ACSD - Adresa de facturare pe un rând.
	 *
	 * @param WC_Order $order Comanda.
	 * @return string
	 */
	public static function order_address( $order ) {
		$parts = array(
			$order->get_billing_address_1(),
			$order->get_billing_address_2(),
			trim( $order->get_billing_postcode() . ' ' . $order->get_billing_city() ),
			$order->get_billing_country(),
		);
		return implode( ', ', array_filter( array_map( 'trim', $parts ) ) );
	}

	/**
	 * ACSD - Produsele comenzii, câte unul pe rând.
	 *
	 * @param WC_Order $order Comanda.
	 * @return string
	 */
	public static function items_text( $order ) {
		$lines = array();
		foreach ( $order->get_items() as $item ) {
			$lines[] = $item->get_name() . ' × ' . $item->get_quantity();
		}
		return implode( "\n", $lines );
	}

	/**
	 * ACSD - Ora în fusul site-ului.
	 *
	 * @param string $gmt Data în UTC.
	 * @return string
	 */
	public static function format_time( $gmt ) {
		$ts = strtotime( $gmt . ' UTC' );
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) . ' T', $ts );
	}

	/**
	 * ACSD - Comanda după număr; emailul de facturare, contul sau cheia comenzii trebuie să se potrivească.
	 *
	 * @param string $number Numărul comenzii.
	 * @param string $email  Emailul.
	 * @param string $key    Cheia comenzii, din link.
	 * @return WC_Order|null
	 */
	public static function find_order( $number, $email, $key ) {
		$number   = ltrim( trim( $number ), '#' );
		$order_id = (int) apply_filters( 'conformkit_find_order_id', 0, $number );
		$order    = null;

		if ( $order_id ) {
			$order = wc_get_order( $order_id );
		} elseif ( ctype_digit( $number ) ) {
			$order = wc_get_order( (int) $number );
			if ( $order && (string) $order->get_order_number() !== $number ) {
				$order = null;
			}
		}

		if ( ! self::is_eligible( $order ) ) {
			return null;
		}

		$match = 0 === strcasecmp( (string) $order->get_billing_email(), $email )
			|| ( is_user_logged_in() && (int) $order->get_customer_id() === get_current_user_id() )
			|| ( '' !== $key && hash_equals( $order->get_order_key(), $key ) );

		return $match ? $order : null;
	}

	/**
	 * ACSD - IP-ul vizitatorului: REMOTE_ADDR. Headerele de proxy se pot falsifica, deci
	 * un site în spatele unui proxy de încredere îl schimbă prin filtrul conformkit_client_ip.
	 *
	 * @return string
	 */
	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return (string) apply_filters( 'conformkit_client_ip', $ip );
	}

	/**
	 * ACSD - Ultima retragere pentru comandă (și cele din ConformKit Pro 0.2).
	 *
	 * @param WC_Order $order Comanda.
	 * @return array<mixed>|null
	 */
	public static function previous( $order ) {
		$id = (int) $order->get_meta( '_conformkit_withdrawal_id' );
		if ( ! $id ) {
			$id = (int) $order->get_meta( '_ckp_withdrawal_id' );
		}
		return $id ? self::get( $id ) : null;
	}

	/**
	 * ACSD - Limită în 15 minute, pe IP și pe comandă, ca un vizitator să nu blocheze formularul pentru toți.
	 *
	 * @param string $scope ip | order.
	 * @param string $value Valoarea.
	 * @param int    $max   Câte încercări.
	 * @return bool
	 */
	public static function rate_ok( $scope, $value, $max ) {
		if ( self::rate_blocked( $scope, $value, $max ) ) {
			return false;
		}
		self::rate_hit( $scope, $value );
		return true;
	}

	/**
	 * ACSD - Without WooCommerce: may one more confirmation go to this address, and from this site this hour?
	 *
	 * @param string $email    Recipient.
	 * @param bool   $verified Contract found by number and email: the site cap does not apply.
	 * @return bool
	 */
	public static function mail_allowed( $email, $verified = false ) {
		/**
		 * ACSD - Confirmations per recipient per day / per site per hour (no WooCommerce only).
		 *
		 * @param int $max Limit.
		 */
		$per_mail = (int) apply_filters( 'conformkit_withdrawal_mail_per_day', self::MAIL_PER_DAY );
		$per_site = (int) apply_filters( 'conformkit_withdrawal_site_per_hour', self::SITE_PER_HOUR );
		return ! self::rate_blocked( 'mail', strtolower( $email ), $per_mail ) && ( $verified || ! self::rate_blocked( 'site', 'all', $per_site ) );
	}

	/**
	 * ACSD - Limita a fost atinsă?
	 *
	 * @param string $scope Domeniul.
	 * @param string $value Valoarea.
	 * @param int    $max   Câte încercări.
	 * @return bool
	 */
	public static function rate_blocked( $scope, $value, $max ) {
		return (int) get_transient( self::rate_key( $scope, $value ) ) >= $max;
	}

	/**
	 * ACSD - O încercare în plus, pentru 15 minute.
	 *
	 * @param string $scope Domeniul.
	 * @param string $value Valoarea.
	 * @param int    $ttl   Fereastra, în secunde.
	 * @return void
	 */
	public static function rate_hit( $scope, $value, $ttl = 900 ) {
		$key = self::rate_key( $scope, $value );
		set_transient( $key, (int) get_transient( $key ) + 1, $ttl );
	}

	/**
	 * @param string $scope Domeniul.
	 * @param string $value Valoarea.
	 * @return string
	 */
	protected static function rate_key( $scope, $value ) {
		return 'conformkit_rl_' . $scope . '_' . md5( $value . wp_salt() );
	}

	/**
	 * ACSD - Confirmarea pe suport durabil către client + aviz către magazin.
	 *
	 * @param WC_Order $order Comanda.
	 * @param array<mixed>    $row   Declarația salvată.
	 *
	 * @return void
	 */
	protected static function notify( $order, $row ) {
		$body = self::statement_html( $order, $row );
		if ( ! function_exists( 'WC' ) ) {
			self::notify_plain( $row, $body );
			return;
		}
		$mailer = WC()->mailer();

		$heading = __( 'We received your withdrawal', 'conformkit' );
		$intro   = '<p>' . esc_html(
			sprintf(
				/* translators: %s: date and time */
				__( 'We received your withdrawal statement on %s. Its content is below.', 'conformkit' ),
				self::format_time( $row['submitted_at'] )
			)
		) . '</p>';

		$mailer->send(
			$row['email'],
			sprintf(
				/* translators: %s: order number */
				__( 'Withdrawal received – order %s', 'conformkit' ),
				$row['order_number']
			),
			$mailer->wrap_message( $heading, $intro . $body )
		);

		$admin = ConformKit_Shop_Settings::get( 'withdrawal_notify' );
		$admin = is_email( $admin ) ? $admin : get_option( 'admin_email' );
		$mailer->send(
			$admin,
			sprintf(
				/* translators: %s: order number */
				__( 'New withdrawal – order %s', 'conformkit' ),
				$row['order_number']
			),
			$mailer->wrap_message( __( 'New withdrawal', 'conformkit' ), $body . ( $row['late'] ? '<p><strong>' . esc_html__( 'Submitted after the withdrawal period.', 'conformkit' ) . '</strong></p>' : '' ) )
		);
	}

	/**
	 * ACSD - Same emails without WooCommerce: wp_mail, HTML.
	 *
	 * @param array<mixed> $row  Saved statement.
	 * @param string       $body Statement table.
	 * @return void
	 */
	protected static function notify_plain( $row, $body ) {
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$intro   = '<p>' . esc_html(
			sprintf(
				/* translators: %s: date and time */
				__( 'We received your withdrawal statement on %s. Its content is below.', 'conformkit' ),
				self::format_time( $row['submitted_at'] )
			)
		) . '</p>';
		wp_mail(
			$row['email'],
			sprintf(
				/* translators: %s: contract reference */
				__( 'Withdrawal received – %s', 'conformkit' ),
				$row['order_number']
			),
			'<h2>' . esc_html__( 'We received your withdrawal', 'conformkit' ) . '</h2>' . $intro . $body,
			$headers
		);
		$admin = ConformKit_Shop_Settings::get( 'withdrawal_notify' );
		$admin = is_email( $admin ) ? $admin : get_option( 'admin_email' );
		wp_mail(
			$admin,
			sprintf(
				/* translators: %s: contract reference */
				__( 'New withdrawal – %s', 'conformkit' ),
				$row['order_number']
			),
			'<h2>' . esc_html__( 'New withdrawal', 'conformkit' ) . '</h2>' . $body . ( $row['late'] ? '<p><strong>' . esc_html__( 'Submitted after the withdrawal period.', 'conformkit' ) . '</strong></p>' : '' ),
			$headers
		);
	}

	/**
	 * ACSD - Declarația, după modelul din anexa I(B) la Directiva 2011/83/UE.
	 *
	 * @param WC_Order $order Comanda.
	 * @param array<mixed>    $row   Datele (customer_name, email, items, submitted_at).
	 * @return string
	 */
	public static function statement_html( $order, $row ) {
		$html = '<table class="conformkit-statement" cellspacing="0" cellpadding="6" style="border-collapse:collapse;width:100%;">';
		$date = get_option( 'date_format' );
		if ( ! $order ) {
			$rows = array(
				__( 'To', 'conformkit' )                 => ConformKit_Model_Form::trader_line(),
				__( 'Statement', 'conformkit' )          => __( 'I hereby give notice that I withdraw from my contract for the following goods or services:', 'conformkit' ),
				__( 'Goods or services', 'conformkit' )  => $row['items'],
				__( 'Contract reference', 'conformkit' ) => isset( $row['order_number'] ) ? $row['order_number'] : '',
			);
		} else {
			$rows = array(
				__( 'To', 'conformkit' )           => ConformKit_Model_Form::trader_line(),
				__( 'Statement', 'conformkit' )    => __( 'I hereby give notice that I withdraw from my contract of sale of the following goods:', 'conformkit' ),
				__( 'Goods', 'conformkit' )        => $row['items'],
				__( 'Order number', 'conformkit' ) => $order->get_order_number(),
				__( 'Ordered on', 'conformkit' )   => $order->get_date_created() ? wp_date( $date, $order->get_date_created()->getTimestamp() ) : '',
			);
		}
		if ( $order && $order->get_date_completed() ) {
			$rows[ __( 'Received on', 'conformkit' ) ] = wp_date( $date, $order->get_date_completed()->getTimestamp() );
		}
		$rows[ __( 'Name of consumer', 'conformkit' ) ] = $row['customer_name'];
		if ( ! empty( $row['address'] ) ) {
			$rows[ __( 'Address of consumer', 'conformkit' ) ] = $row['address'];
		}
		$rows[ __( 'Email', 'conformkit' ) ] = $row['email'];
		if ( ! empty( $row['submitted_at'] ) ) {
			$rows[ __( 'Submitted on', 'conformkit' ) ] = self::format_time( $row['submitted_at'] );
		}
		foreach ( $rows as $label => $value ) {
			$html .= '<tr><th scope="row" style="text-align:left;vertical-align:top;border:1px solid #e5e5e5;">' . esc_html( $label ) . '</th><td style="border:1px solid #e5e5e5;">' . nl2br( esc_html( $value ) ) . '</td></tr>';
		}
		return $html . '</table>';
	}

	/**
	 * ACSD - Formularul, în funcție de pas.
	 *
	 * @return string
	 */
	public static function shortcode() {
		if ( 'yes' !== ConformKit_Shop_Settings::get( 'withdrawal_enabled' ) ) {
			return '';
		}

		wp_enqueue_style( 'conformkit-shop' );
		$state = self::$state;
		$step  = isset( $state['step'] ) ? $state['step'] : 1;

		ob_start();
		echo '<div class="conformkit-withdrawal">';

		if ( 3 === $step ) {
			$row = $state['row'];
			echo '<div class="conformkit-success" role="status"><p><strong>' . esc_html__( 'Your withdrawal was received.', 'conformkit' ) . '</strong></p><p>';
			echo esc_html(
				sprintf(
					/* translators: 1: date and time, 2: email address */
					__( 'Received on %1$s. A confirmation was sent to %2$s.', 'conformkit' ),
					self::format_time( $row['submitted_at'] ),
					$row['email']
				)
			);
			echo '</p></div>';
		} elseif ( 2 === $step ) {
			self::render_confirm( $state );
		} else {
			self::render_form( $state );
		}

		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * ACSD - Pasul 1.
	 *
	 * @param array<mixed> $state Starea.
	 *
	 * @return mixed
	 */
	protected static function render_form( $state ) {
		$input = isset( $state['input'] ) ? $state['input'] : array();

		// ACSD - Din link (email sau Contul meu): comanda și cheia vin în URL.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$key = isset( $input['key'] ) ? $input['key'] : ( isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '' );
		if ( empty( $input ) && isset( $_GET['order'] ) && self::woo() ) {
			$order = wc_get_order( absint( $_GET['order'] ) );
			if ( self::is_eligible( $order ) && '' !== $key && hash_equals( $order->get_order_key(), $key ) ) {
				$input = array(
					'number'  => $order->get_order_number(),
					'email'   => $order->get_billing_email(),
					'name'    => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
					'address' => self::order_address( $order ),
				);
			}
		}
		// phpcs:enable

		if ( empty( $input ) ) {
			/**
			 * ACSD - Prefill the form from an extension's own link; the extension checks the link's key itself.
			 * Give a number WooCommerce cannot mistake for its own (for example with a prefix).
			 *
			 * @param array<string,string> $input Keys: name, number, email, address, items.
			 */
			$input = (array) apply_filters( 'conformkit_withdrawal_prefill', array() );
			$input = array_filter( array_intersect_key( $input, array_flip( array( 'name', 'number', 'email', 'address', 'items' ) ) ), 'is_string' );
		}

		if ( empty( $input ) && is_user_logged_in() ) {
			$user  = wp_get_current_user();
			$input = array(
				'email' => $user->user_email,
				'name'  => trim( $user->first_name . ' ' . $user->last_name ),
			);
		}

		$val = function ( $k ) use ( $input ) {
			return isset( $input[ $k ] ) ? $input[ $k ] : '';
		};

		if ( ! empty( $state['error'] ) ) {
			echo '<div class="conformkit-error" role="alert"><p>' . esc_html( $state['error'] ) . '</p></div>';
		}
		?>
		<form method="post" class="conformkit-form" novalidate>
			<p><?php esc_html_e( 'Fill in the form to withdraw from your contract. On the next screen you will confirm the withdrawal.', 'conformkit' ); ?></p>
			<p class="conformkit-field">
				<label for="conformkit_name"><?php esc_html_e( 'Your name', 'conformkit' ); ?> <span aria-hidden="true">*</span></label>
				<input type="text" id="conformkit_name" name="conformkit_name" value="<?php echo esc_attr( $val( 'name' ) ); ?>" autocomplete="name" maxlength="100" required>
			</p>
			<?php $woo = self::woo(); ?>
			<p class="conformkit-field">
				<label for="conformkit_order"><?php echo $woo ? esc_html__( 'Order number', 'conformkit' ) : esc_html__( 'Contract, booking or invoice reference', 'conformkit' ); ?> <span aria-hidden="true">*</span></label>
				<input type="text" id="conformkit_order" name="conformkit_order" maxlength="64" value="<?php echo esc_attr( $val( 'number' ) ); ?>"<?php echo $woo && ! has_filter( 'conformkit_withdrawal_external' ) ? ' inputmode="numeric"' : ''; ?> required>
			</p>
			<p class="conformkit-field">
				<label for="conformkit_email"><?php echo $woo ? esc_html__( 'Email address used for the order', 'conformkit' ) : esc_html__( 'Your email address', 'conformkit' ); ?> <span aria-hidden="true">*</span></label>
				<input type="email" id="conformkit_email" name="conformkit_email" value="<?php echo esc_attr( $val( 'email' ) ); ?>" autocomplete="email" required>
				<span class="conformkit-help"><?php echo $woo ? esc_html__( 'The confirmation is sent to the email address of the order.', 'conformkit' ) : esc_html__( 'The confirmation is sent to this address.', 'conformkit' ); ?></span>
			</p>
			<p class="conformkit-field">
				<label for="conformkit_address"><?php esc_html_e( 'Your address', 'conformkit' ); ?></label>
				<input type="text" id="conformkit_address" name="conformkit_address" value="<?php echo esc_attr( $val( 'address' ) ); ?>" autocomplete="street-address" maxlength="300">
			</p>
			<?php if ( $woo ) : ?>
			<p class="conformkit-field">
				<label for="conformkit_items"><?php esc_html_e( 'Products, if you withdraw only for some of them', 'conformkit' ); ?></label>
				<textarea id="conformkit_items" name="conformkit_items" rows="3" maxlength="2000"><?php echo esc_textarea( $val( 'items' ) ); ?></textarea>
				<span class="conformkit-help"><?php esc_html_e( 'Leave empty to withdraw for the whole order.', 'conformkit' ); ?></span>
			</p>
			<?php else : ?>
			<p class="conformkit-field">
				<label for="conformkit_items"><?php esc_html_e( 'What you withdraw from (service or products, and when you ordered them)', 'conformkit' ); ?> <span aria-hidden="true">*</span></label>
				<textarea id="conformkit_items" name="conformkit_items" rows="3" maxlength="2000" required><?php echo esc_textarea( $val( 'items' ) ); ?></textarea>
			</p>
			<?php endif; ?>
			<p class="conformkit-hp" aria-hidden="true">
				<label for="conformkit_website">Website</label>
				<input type="text" id="conformkit_website" name="conformkit_website" value="" tabindex="-1" autocomplete="off">
			</p>
			<?php wp_nonce_field( self::NONCE, '_conformkit_withdrawal_nonce' ); ?>
			<input type="hidden" name="conformkit_key" value="<?php echo esc_attr( $key ); ?>">
			<input type="hidden" name="conformkit_step" value="1">
			<p><button type="submit" class="button conformkit-button"><?php echo esc_html( ConformKit_Official_Texts::get( 'button' ) ); ?></button></p>
		</form>
		<?php
	}

	/**
	 * ACSD - Pasul 2: rezumatul și butonul de confirmare.
	 *
	 * @param array<mixed> $state Starea.
	 *
	 * @return void
	 */
	protected static function render_confirm( $state ) {
		$order = $state['order'];
		$input = $state['input'];
		$row   = array(
			'customer_name' => $input['name'],
			'email'         => $order ? $order->get_billing_email() : $input['email'],
			'address'       => $input['address'],
			'items'         => '' !== $input['items'] || ! $order ? $input['items'] : self::items_text( $order ),
			'order_number'  => $input['number'],
		);
		?>
		<form method="post" class="conformkit-form conformkit-confirm">
			<p><?php esc_html_e( 'Check your withdrawal statement. It is sent only after you confirm.', 'conformkit' ); ?></p>
			<?php echo wp_kses_post( self::statement_html( $order, $row ) ); ?>
			<input type="hidden" name="conformkit_token" value="<?php echo esc_attr( $state['token'] ); ?>">
			<input type="hidden" name="conformkit_step" value="2">
			<p><button type="submit" class="button conformkit-button"><?php echo esc_html( ConformKit_Official_Texts::get( 'confirm' ) ); ?></button></p>
		</form>
		<?php
	}
}
