<?php
/**
 * Plugin Name: WP Inventory File Renamer
 * Description: Renames files in the Media Library based on an inventory CSV and image perceptual hashing.
 * Version: 1.0.0
 * Author: Dekeva
 * Text Domain: wp-inventory-renamer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'WP_INVENTORY_RENAMER_VERSION', '1.0.0' );
define( 'WP_INVENTORY_RENAMER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_INVENTORY_RENAMER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Include core classes
require_once WP_INVENTORY_RENAMER_PLUGIN_DIR . 'includes/class-inventory-parser.php';
require_once WP_INVENTORY_RENAMER_PLUGIN_DIR . 'includes/class-text-matcher.php';
require_once WP_INVENTORY_RENAMER_PLUGIN_DIR . 'includes/class-image-comparator.php';
require_once WP_INVENTORY_RENAMER_PLUGIN_DIR . 'includes/class-file-renamer.php';
require_once WP_INVENTORY_RENAMER_PLUGIN_DIR . 'includes/class-ajax-handler.php';
require_once WP_INVENTORY_RENAMER_PLUGIN_DIR . 'includes/class-upload-interceptor.php';

// Include admin files
if ( is_admin() ) {
	require_once WP_INVENTORY_RENAMER_PLUGIN_DIR . 'admin/menu.php';
}
