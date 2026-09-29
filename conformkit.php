<?php
/**
 * Plugin Name:       ConformKit – EU Legal Guarantee Notice
 * Plugin URI:        https://andreacreative.ro/conformkit/
 * Description:       Displays the harmonised EU notice on the legal guarantee of conformity, in the language of the country where the goods are offered. Required from 27 September 2026.
 * Version:           0.4.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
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

define( 'CONFORMKIT_VERSION', '0.4.0' );
define( 'CONFORMKIT_FILE', __FILE__ );
define( 'CONFORMKIT_PATH', plugin_dir_path( __FILE__ ) );
define( 'CONFORMKIT_URL', plugin_dir_url( __FILE__ ) );

require_once CONFORMKIT_PATH . 'includes/class-conformkit-assets.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-settings.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit-notice.php';
require_once CONFORMKIT_PATH . 'includes/class-conformkit.php';

/**
 * ACSD - Instanța unică.
 */
function conformkit() {
	static $instance = null;
	if ( null === $instance ) {
		$instance = new ConformKit();
	}
	return $instance;
}

add_action( 'plugins_loaded', 'conformkit' );

register_activation_hook( __FILE__, array( 'ConformKit', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ConformKit', 'deactivate' ) );
