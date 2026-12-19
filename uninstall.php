<?php
/**
 * Uninstall WP Alt Text Auditor.
 *
 * The plugin stores no options, transients, or custom tables — the only
 * data it writes is the standard `_wp_attachment_image_alt` post meta,
 * which belongs to the site's media library and must be kept. So there
 * is deliberately nothing to clean up here.
 *
 * @package WP_Alt_Text_Auditor
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
