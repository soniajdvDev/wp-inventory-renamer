<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Inventory_File_Renamer {

    /**
     * Renames an attachment and updates metadata.
     * 
     * @param int $attachment_id The ID of the media attachment.
     * @param string $new_filename The desired new filename (without extension).
     * @return array|WP_Error Result info or error.
     */
    public static function rename_attachment( $attachment_id, $new_filename ) {
        $file_path = get_attached_file( $attachment_id );
        
        if ( ! file_exists( $file_path ) ) {
            return new WP_Error( 'file_missing', 'Attachment file does not exist.' );
        }

        $path_parts = pathinfo( $file_path );
        $extension = $path_parts['extension'];
        $dir = $path_parts['dirname'];

        // Sanitize the new filename
        $sanitized_new_name = sanitize_file_name( $new_filename );
        $new_file_path = $dir . '/' . $sanitized_new_name . '.' . $extension;

        // Ensure unique filename to avoid overwrites
        $new_file_path = wp_unique_filename( $dir, $sanitized_new_name . '.' . $extension );
        $final_new_name = pathinfo( $new_file_path, PATHINFO_BASENAME );

        // Rename the physical file
        if ( ! rename( $file_path, $new_file_path ) ) {
            return new WP_Error( 'rename_failed', 'Failed to rename the physical file on disk.' );
        }

        // Update post metadata (guid, title)
        global $wpdb;
        $wpdb->update( 
            $wpdb->posts, 
            [
                'post_title' => $sanitized_new_name,
                'post_name'  => sanitize_title( $sanitized_new_name ),
                'guid'       => str_replace( basename( $file_path ), $final_new_name, get_the_guid( $attachment_id ) )
            ], 
            [ 'ID' => $attachment_id ] 
        );

        // Update the attached file path in meta
        update_attached_file( $attachment_id, $new_file_path );

        // Regenerate intermediate image sizes
        require_once( ABSPATH . 'wp-admin/includes/image.php' );
        $attach_data = wp_generate_attachment_metadata( $attachment_id, $new_file_path );
        wp_update_attachment_metadata( $attachment_id, $attach_data );

        // TODO: Optionally, search and replace instances of the old URL in post_content across the site.
        // This is complex and can be risky, maybe offer as a separate feature or use a plugin like Better Search Replace.

        return [
            'success'   => true,
            'old_path'  => $file_path,
            'new_path'  => $new_file_path,
            'new_name'  => $final_new_name
        ];
    }
}
