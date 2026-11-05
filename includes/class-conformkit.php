<?php
/**
 * ACSD - Clasa principală: leagă hook-urile.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit {

	public function __construct() {
		add_action( 'init', array( $this, 'register_shortcodes' ) );

		add_action( 'admin_menu', array( 'ConformKit_Settings', 'menu' ) );
		add_action( 'admin_init', array( 'ConformKit_Settings', 'register' ) );
		add_action( 'admin_enqueue_scripts', array( 'ConformKit_Settings', 'enqueue' ) );
		add_action( 'admin_notices', array( 'ConformKit_Settings', 'admin_notice' ) );

		// ACSD - Pagina ștearsă se reface și fără reactivare (inclusiv pe multisite).
		add_action( 'admin_init', array( 'ConformKit_Notice', 'ensure_page' ) );

		add_action( 'wp_footer', array( 'ConformKit_Notice', 'footer_link' ) );

		// ACSD - Dialogul se scrie după plasări, dar înainte de priority 20,
		// când WordPress tipărește scripturile din subsol.
		add_action( 'wp_footer', array( 'ConformKit_Notice', 'dialog' ), 15 );

		// ACSD - Checkout clasic: un singur hook, ca să nu apară de două ori.
		add_action( 'woocommerce_review_order_before_submit', array( 'ConformKit_Notice', 'checkout_notice' ) );

		// ACSD - Pe pagina produsului, doar dacă plasarea e pornită.
		if ( 'off' !== ConformKit_Notice::display_mode( 'conformkit_product', 'off' ) ) {
			add_action( 'woocommerce_single_product_summary', array( 'ConformKit_Notice', 'product_notice' ), 36 );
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
		return $content . ob_get_clean();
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
	 * @return void
	 */
	public static function activate() {
		require_once CONFORMKIT_PATH . 'includes/class-conformkit-notice.php';
		ConformKit_Notice::ensure_page();
	}

	/**
	 * ACSD - La dezactivare nu ștergem nimic. Pagina rămâne a clientului.
	 *
	 * @return void
	 */
	public static function deactivate() {
	}
}
