<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the admin menu for the plugin.
 */
function wp_inventory_renamer_add_admin_menu() {
	add_media_page(
		__( 'Inventory Renamer', 'wp-inventory-renamer' ),
		__( 'Inventory Renamer', 'wp-inventory-renamer' ),
		'manage_options',
		'wp-inventory-renamer',
		'wp_inventory_renamer_display_admin_page'
	);
}
add_action( 'admin_menu', 'wp_inventory_renamer_add_admin_menu' );

/**
 * Callback to display the main admin page.
 */
function wp_inventory_renamer_display_admin_page() {
	include WP_INVENTORY_RENAMER_PLUGIN_DIR . 'admin/view-main.php';
}

function wp_inventory_renamer_admin_enqueue_scripts($hook) {
    if ( $hook !== 'media_page_wp-inventory-renamer' ) {
        return;
    }
    // Enqueue scripts or styles here if needed.
    wp_enqueue_style('wp-inventory-renamer-admin', WP_INVENTORY_RENAMER_PLUGIN_URL . 'admin/css/admin.css', [], WP_INVENTORY_RENAMER_VERSION);
    wp_enqueue_script('wp-inventory-renamer-admin', WP_INVENTORY_RENAMER_PLUGIN_URL . 'admin/js/admin.js', ['jquery'], WP_INVENTORY_RENAMER_VERSION, true);

    wp_localize_script('wp-inventory-renamer-admin', 'wpInventoryRenamerData', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('wp_inventory_renamer_nonce')
    ]);
}
add_action( 'admin_enqueue_scripts', 'wp_inventory_renamer_admin_enqueue_scripts' );
