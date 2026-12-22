<?php
/**
 * Plugin Name:       ConformKit – EU Legal Guarantee Notice
 * Plugin URI:        https://andreacreative.ro/conformkit/
 * Description:       EU consumer rules for shops: the harmonised legal guarantee notice in every EU language, the GARAN durability label, the withdrawal button, the lowest price of the last 30 days and a defect claim form.
 * Version:           0.8.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * WC requires at least: 8.0
 * Author:            Andrea Creative Soft Design
 * Author URI:        https://andreacreative.ro
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       conformkit
 * Domain Path:       /languages
 *
 * ACSD - ConformKit, plugin de conformitate UE pentru magazine online.
 */

defined( 'ABSPATH' ) || exit;

define( 'CONFORMKIT_VERSION', '0.8.1' );
define( 'CONFORMKIT_DB_VERSION', '1' );
define( 'CONFORMKIT_FILE', __FILE__ );
define( 'CONFORMKIT_PATH', plugin_dir_path( __FILE__ ) );
define( 'CONFORMKIT_URL', plugin_dir_url( __FILE__ ) );

require_once CONFORMKIT_PATH . 'includes/class-conformkit-assets.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-admin-ui.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-settings.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-notice.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-shop.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-odr.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-anpc.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-countries.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-mediator.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-complaints-book.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-setup.php';

/**
 * ACSD - Instanța unică.
 *
 * @return ConformKit
 */
function conformkit() {
	static $instance = null;
	if ( null === $instance ) {
		$instance = new ConformKit();
	}
	return $instance;
}

add_action( 'plugins_loaded', 'conformkit' );
add_action( 'plugins_loaded', array( 'ConformKit_Shop', 'boot' ), 20 );

// ACSD - Compatibil cu HPOS și cu checkout-ul pe blocuri.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CONFORMKIT_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', CONFORMKIT_FILE, true );
		}
	}
);

register_activation_hook( __FILE__, array( 'ConformKit', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ConformKit', 'deactivate' ) );
