<?php
/**
 * ACSD - Retragere, model de formular și firmă (orice site); Omnibus, GARAN, reclamații (doar WooCommerce).
 * Toate opționale, oprite implicit. GPSR: pluginul companion.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Shop {

	/**
	 * ACSD - Pornim doar cu WooCommerce; ConformKit Pro 0.2 (vechi) avea aceleași module.
	 *
	 * @return void
	 */
	public static function boot() {
		// ACSD - Withdrawal, model form and company details work on any site; the rest needs WooCommerce.
		$woo = class_exists( 'WooCommerce' );
		if ( $woo && defined( 'CKP_VERSION' ) && version_compare( CKP_VERSION, '0.3.0', '<' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'old_pro_notice' ) );
			return;
		}

		$dir   = CONFORMKIT_PATH . 'includes/';
		$files = array( 'install', 'shop-settings', 'official-texts', 'withdrawal', 'model-form', 'pdf', 'company', 'withdrawal-admin', 'privacy' );
		if ( $woo ) {
			$files = array_merge( $files, array( 'prices', 'garan', 'product', 'claim' ) );
		}
		foreach ( $files as $file ) {
			require_once $dir . 'class-conformkit-' . $file . '.php';
		}

		// ACSD - La init (după Action Scheduler și traducerile WooCommerce), nu la plugins_loaded.
		add_action( 'init', array( 'ConformKit_Install', 'maybe_upgrade' ), 20 );

		add_action(
			'wp_enqueue_scripts',
			function () {
				wp_register_style( 'conformkit-shop', CONFORMKIT_URL . 'assets/css/conformkit-shop.css', array(), CONFORMKIT_VERSION );
			},
			5
		);

		ConformKit_Shop_Settings::init();
		ConformKit_Withdrawal::init();
		ConformKit_Model_Form::init();
		ConformKit_Company::init();
		ConformKit_Withdrawal_Admin::init();
		ConformKit_Privacy::init();
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'elementor_category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'elementor_widgets' ) );
		if ( $woo ) {
			ConformKit_Prices::init();
			ConformKit_Garan::init();
			ConformKit_Product::init();
			ConformKit_Claim::init();
		}
	}

	/**
	 * ACSD - Elementor group "ConformKit" (ConformKit Pro adds to the same group).
	 *
	 * @param object $manager Elements_Manager.
	 * @return void
	 */
	public static function elementor_category( $manager ) {
		$manager->add_category(
			'conformkit',
			array(
				'title' => 'ConformKit',
				'icon'  => 'eicon-lock-user',
			)
		);
	}

	/**
	 * @param object $widgets Widgets_Manager.
	 * @return void
	 */
	public static function elementor_widgets( $widgets ) {
		require_once CONFORMKIT_PATH . 'includes/class-conformkit-elementor-withdrawal-link.php';
		$widgets->register( new ConformKit_Elementor_Withdrawal_Link() );
	}

	/**
	 * @return void
	 */
	public static function old_pro_notice() {
		if ( current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'ConformKit now includes the withdrawal button, the model withdrawal form, the company details and the lowest price of the last 30 days. Update or deactivate ConformKit Pro 0.2 to use them; your data is kept.', 'conformkit' ) . '</p></div>';
		}
	}
}
