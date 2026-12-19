<?php
/**
 * Plugin Name:       WP Alt Text Auditor
 * Plugin URI:        https://manjeetahuja.online
 * Description:       Finds image attachments missing alt text, suggests editable alt text from each filename, and saves your reviewed values in bulk. Nothing is applied automatically.
 * Version:           1.0.0
 * Author:            Manjeet Ahuja
 * Author URI:        https://manjeetahuja.online
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-alt-text-auditor
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WP_Alt_Text_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPATA_VERSION', '1.0.0' );
define( 'WPATA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once WPATA_PLUGIN_DIR . 'includes/class-alt-text-suggester.php';
require_once WPATA_PLUGIN_DIR . 'includes/class-admin-page.php';

/**
 * Load translations and register the admin screen.
 */
function wpata_init() {
	load_plugin_textdomain(
		'wp-alt-text-auditor',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);

	if ( is_admin() ) {
		$admin_page = new WPATA_Admin_Page();
		$admin_page->register();
	}
}
add_action( 'plugins_loaded', 'wpata_init' );
