<?php
/**
 * ACSD - Clasa principală: leagă hook-urile.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit {

	/**
	 * ACSD - Bundled translations (languages/), used until translate.wordpress.org has them; its packs win.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'conformkit', false, dirname( plugin_basename( CONFORMKIT_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Strings newer than the wp.org release.
	}

	public function __construct() {
		self::maybe_defaults();
		add_action( 'init', array( __CLASS__, 'load_textdomain' ), 1 );
		add_action( 'init', array( $this, 'register_shortcodes' ) );

		add_action( 'admin_menu', array( 'ConformKit_Settings', 'menu' ) );
		add_action( 'admin_init', array( 'ConformKit_Settings', 'register' ) );
		add_action( 'admin_enqueue_scripts', array( 'ConformKit_Settings', 'enqueue' ) );
		add_filter( 'admin_body_class', array( 'ConformKit_Admin_UI', 'body_class' ) );
		add_action( 'admin_notices', array( 'ConformKit_Settings', 'admin_notice' ) );
		ConformKit_Odr::init();
		ConformKit_Anpc::init();
		ConformKit_Mediator::init();
		ConformKit_Complaints_Book::init();
		ConformKit_Setup::init();

		// ACSD - Pagina ștearsă se reface și fără reactivare (inclusiv pe multisite).
		add_action( 'admin_init', array( 'ConformKit_Notice', 'ensure_page' ) );

		add_action( 'wp_footer', array( 'ConformKit_Notice', 'footer_link' ) );

		// ACSD - Dialogul se scrie după plasări, dar înainte de priority 20,
		// când WordPress tipărește scripturile din subsol.
		add_action( 'wp_footer', array( 'ConformKit_Notice', 'dialog' ), 15 );

		// ACSD - Checkout clasic: deasupra textului cu termenii; fără termeni, înainte de buton. Garda din checkout_notice() îl scrie o dată.
		add_action( 'woocommerce_checkout_before_terms_and_conditions', array( 'ConformKit_Notice', 'checkout_notice' ) );
		add_action( 'woocommerce_review_order_before_submit', array( 'ConformKit_Notice', 'checkout_notice' ) );

		// ACSD - Pe pagina produsului, doar dacă plasarea e pornită.
		if ( 'off' !== ConformKit_Notice::display_mode( 'conformkit_product', 'off' ) ) {
			ConformKit_Notice::place( array( 'ConformKit_Notice', 'product_notice' ), 36 );
		}

		// ACSD - Checkout pe blocuri: nu folosește hook-urile clasice, deci adăugăm după bloc.
		add_filter( 'render_block', array( $this, 'checkout_block' ), 10, 2 );
	}

	/**
	 * ACSD - Adaugă reamintirea după blocul de checkout WooCommerce.
	 *
	 * @param string $content HTML-ul blocului.
	 * @param array<mixed>  $block   Blocul.
	 * @return string
	 */
	public function checkout_block( $content, $block ) {
		if ( empty( $block['blockName'] ) || 'woocommerce/checkout' !== $block['blockName'] ) {
			return $content;
		}

		ob_start();
		ConformKit_Notice::checkout_notice();
		$notice = ob_get_clean();
		if ( '' !== $notice ) {
			// ACSD - Blocul e randat de React: scriptul mută linkul deasupra textului cu termenii.
			wp_enqueue_script( 'conformkit-checkout', CONFORMKIT_URL . 'assets/js/conformkit-checkout.js', array(), CONFORMKIT_VERSION, true );
		}
		return $content . $notice;
	}

	/**
	 * @return void
	 */
	public function register_shortcodes() {
		add_shortcode( 'conformkit_notice', array( 'ConformKit_Notice', 'shortcode' ) );
	}

	/**
	 * ACSD - La activare creăm pagina anunțului.
	 *
	 * @param bool $network Activated for the whole network?
	 * @return void
	 */
	public static function activate( $network = false ) {
		require_once CONFORMKIT_PATH . 'includes/class-conformkit-notice.php';
		// ACSD - Before add_defaults(): no version marker = first time on this site, so the setup wizard opens.
		ConformKit_Setup::start( false === get_option( 'conformkit_options_version', false ), ! $network && ! ( defined( 'WP_CLI' ) && WP_CLI ) );
		self::add_defaults();
		ConformKit_Notice::ensure_page( true );
	}

	/**
	 * ACSD - Opțiunile de afișare există de la activare, cu autoload: zero interogări în plus pe front-end.
	 * Marcajul conformkit_options_version (autoload) evită verificarea la fiecare cerere.
	 *
	 * @return void
	 */
	public static function add_defaults() {
		$defaults = array(
			'conformkit_language'        => '',
			'conformkit_footer_link'     => 'text',
			'conformkit_checkout'        => 'text',
			'conformkit_product'         => 'off',
			'conformkit_footer_action'   => 'link',
			'conformkit_checkout_action' => 'popup',
			'conformkit_product_action'  => 'popup',
			'conformkit_link_target'     => 'page',
			'conformkit_custom_url'      => '',
			// ACSD - Read in wp_footer: must exist (autoload) so a missing option costs no query.
			'conformkit_anpc_sal'        => 'off',
			'conformkit_mediator'        => ConformKit_Mediator::defaults(),
			'conformkit_country'         => '',
			'conformkit_complaints_book' => 'off',
		);
		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( $key, false ) ) {
				add_option( $key, $value, '', true );
			} else {
				wp_set_option_autoload( $key, true );
			}
		}
		update_option( 'conformkit_options_version', CONFORMKIT_VERSION, true );
	}

	/**
	 * ACSD - După o actualizare (fără reactivare), o singură dată.
	 *
	 * @return void
	 */
	public static function maybe_defaults() {
		if ( get_option( 'conformkit_options_version' ) !== CONFORMKIT_VERSION ) {
			// ACSD - An update from before 0.5.1 has no version marker, but it has the notice page: no setup there.
			ConformKit_Setup::start( false === get_option( 'conformkit_options_version', false ) && false === get_option( 'conformkit_page_id', false ) );
			self::add_defaults();
		}
	}

	/**
	 * ACSD - La dezactivare nu ștergem nimic. Pagina rămâne a clientului.
	 *
	 * @return void
	 */
	public static function deactivate() {
	}
}
