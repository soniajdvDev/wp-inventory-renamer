<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$current_inventory = get_option( 'wp_inventory_renamer_data', [] );
$has_inventory = ! empty( $current_inventory );
?>
<div class="wrap">
	<h1><?php esc_html_e( 'WP Auto File Renamer Settings', 'wp-inventory-renamer' ); ?></h1>
	
    <div class="notice notice-info">
        <p><?php esc_html_e( 'How it works: Upload your CSV inventory here once. Whenever a new image is uploaded to the Media Library, the plugin will automatically intercept it, check if it matches an entry in your inventory (by text or image hash), and rename it on the fly before saving it.', 'wp-inventory-renamer' ); ?></p>
    </div>

	<div class="card" style="max-width: 800px; padding: 20px; margin-top: 20px;">
		<h2><?php esc_html_e( 'Update Inventory', 'wp-inventory-renamer' ); ?></h2>
		<p><?php esc_html_e( 'Upload a CSV file containing your inventory data. Expected columns: Image_Ref (Path/URL), Old_Name_Hint (Text to match), New_Name, Description.', 'wp-inventory-renamer' ); ?></p>
		
		<form id="wp-inventory-renamer-form" method="post" enctype="multipart/form-data">
			<table class="form-table">
				<tr>
					<th scope="row"><label for="inventory_csv"><?php esc_html_e( 'Inventory CSV', 'wp-inventory-renamer' ); ?></label></th>
					<td><input type="file" name="inventory_csv" id="inventory_csv" accept=".csv" required></td>
				</tr>
			</table>
			<?php wp_nonce_field( 'wp_inventory_renamer_process', 'wp_inventory_renamer_nonce' ); ?>
			<p class="submit">
				<button type="submit" id="wp-inventory-renamer-submit" class="button button-primary"><?php esc_html_e( 'Save Inventory to Database', 'wp-inventory-renamer' ); ?></button>
                <span class="spinner"></span>
			</p>
		</form>

        <div id="wp-inventory-renamer-status" style="margin-top: 15px; font-weight: bold;"></div>
	</div>

    <div class="card" style="max-width: 800px; padding: 20px; margin-top: 20px;">
        <h2><?php esc_html_e( 'Current Active Inventory', 'wp-inventory-renamer' ); ?></h2>
        
        <?php if ( $has_inventory ) : ?>
            <p><strong><?php echo esc_html( count( $current_inventory ) ); ?></strong> items are currently loaded and actively listening for uploads.</p>
            
            <button id="wp-inventory-renamer-clear" class="button button-secondary" data-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_inventory_renamer_clear' ) ); ?>">
                <?php esc_html_e( 'Clear Inventory', 'wp-inventory-renamer' ); ?>
            </button>
            <span class="clear-spinner spinner"></span>

            <div style="max-height: 300px; overflow-y: auto; margin-top: 15px; border: 1px solid #ccc;">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Image Ref</th>
                            <th>Hint</th>
                            <th>New Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Show up to 50 items to avoid lag
                        $display_items = array_slice( $current_inventory, 0, 50 );
                        foreach ( $display_items as $item ) : ?>
                            <tr>
                                <td><?php echo esc_html( $item['image_ref'] ?: '-' ); ?></td>
                                <td><?php echo esc_html( $item['old_name_hint'] ); ?></td>
                                <td><strong><?php echo esc_html( $item['new_name'] ); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ( count( $current_inventory ) > 50 ) : ?>
                            <tr><td colspan="3"><em>... and <?php echo esc_html( count( $current_inventory ) - 50 ); ?> more items.</em></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>
            <p><?php esc_html_e( 'No inventory loaded. The auto-renamer is currently inactive.', 'wp-inventory-renamer' ); ?></p>
        <?php endif; ?>
    </div>
</div>
