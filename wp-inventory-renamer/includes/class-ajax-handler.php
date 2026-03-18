<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Inventory_Ajax_Handler {

    public static function init() {
        add_action( 'wp_ajax_wp_inventory_renamer_process_csv', [ __CLASS__, 'handle_csv_upload' ] );
        add_action( 'wp_ajax_wp_inventory_renamer_clear_inventory', [ __CLASS__, 'handle_clear_inventory' ] );
    }

    /**
     * Handles the initial CSV file upload, parses it, and saves to wp_options.
     */
    public static function handle_csv_upload() {
        check_ajax_referer( 'wp_inventory_renamer_process', 'wp_inventory_renamer_nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permission denied.' );
        }

        if ( empty( $_FILES['inventory_csv'] ) || $_FILES['inventory_csv']['error'] !== UPLOAD_ERR_OK ) {
            wp_send_json_error( 'File upload error.' );
        }

        $file_path = $_FILES['inventory_csv']['tmp_name'];
        $parsed_data = WP_Inventory_Parser::parse_csv( $file_path );

        if ( is_wp_error( $parsed_data ) ) {
            wp_send_json_error( $parsed_data->get_error_message() );
        }

        if ( empty( $parsed_data ) ) {
            wp_send_json_error( 'CSV is empty or could not be parsed.' );
        }

        // Save to wp_options
        update_option( 'wp_inventory_renamer_data', $parsed_data );

        wp_send_json_success( [ 
            'message' => 'Inventory saved successfully. The plugin will now auto-rename files on upload.',
            'count' => count( $parsed_data )
        ] );
    }

    /**
     * Clears the saved inventory.
     */
    public static function handle_clear_inventory() {
        check_ajax_referer( 'wp_inventory_renamer_clear', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permission denied.' );
        }

        delete_option( 'wp_inventory_renamer_data' );
        wp_send_json_success( 'Inventory cleared.' );
    }
}

// Initialize AJAX handling
WP_Inventory_Ajax_Handler::init();
