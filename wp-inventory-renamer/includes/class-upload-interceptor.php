<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Inventory_Upload_Interceptor {

    public static function init() {
        // Hook early into the upload process
        add_filter( 'wp_handle_upload_prefilter', [ __CLASS__, 'intercept_upload' ], 10, 1 );
    }

    /**
     * Intercepts the uploaded file before it is saved to the uploads directory.
     * Looks for a match in the saved inventory and changes the filename if matched.
     * 
     * @param array $file Single element of $_FILES.
     * @return array Modified file array.
     */
    public static function intercept_upload( $file ) {
        // Skip if there's an upload error
        if ( ! empty( $file['error'] ) ) {
            return $file;
        }

        // Only process images (optional, but recommended for pHash)
        $is_image = strpos( $file['type'], 'image/' ) === 0;

        $inventory = get_option( 'wp_inventory_renamer_data', [] );
        
        if ( empty( $inventory ) ) {
            return $file;
        }

        $file_name = basename( wp_unslash( $file['name'] ) );
        $tmp_name  = $file['tmp_name'];
        $best_match_key = false;
        $highest_confidence = 0;

        // 1. Text Matching against Old_Name_Hint
        $file_base_name = strtolower(pathinfo($file_name, PATHINFO_FILENAME));

        foreach ( $inventory as $key => $item ) {
            $target_text_hint = strtolower( trim( $item['old_name_hint'] ) );
            $target_text_full = strtolower( trim( $item['old_name_hint'] . ' ' . $item['description'] ) );

            if ( empty($target_text_hint) ) {
                continue;
            }

            // Exact match or contains hint natively
            if ( $file_base_name === $target_text_hint || strpos( $file_base_name, $target_text_hint ) !== false || strpos( $target_text_hint, $file_base_name ) !== false ) {
                $percent = 100;
            } else {
                similar_text( $target_text_full, $file_base_name, $percent );
            }
            
            if ( $percent > $highest_confidence ) {
                $highest_confidence = $percent;
                $best_match_key = $key;
            }
        }

        // 2. Fallback to Image Hashing (if text failed or confidence is low, and we have an image)
        // WARNING: Generating hashes on upload for every file can be CPU intensive.
        if ( $highest_confidence < 60 && $is_image && file_exists( $tmp_name ) ) {
            $incoming_hash = WP_Inventory_Image_Comparator::generate_hash( $tmp_name );
            
            if ( $incoming_hash ) {
                $lowest_distance = 64;

                foreach ( $inventory as $key => $item ) {
                    if ( empty( $item['image_ref'] ) ) continue;

                    // Compute hash of the reference image
                    // In a highly optimized version, these hashes should be pre-computed when the CSV is saved!
                    $ref_hash = self::get_or_compute_ref_hash( $item['image_ref'] );
                    
                    if ( $ref_hash ) {
                        $distance = WP_Inventory_Image_Comparator::hamming_distance( $incoming_hash, $ref_hash );
                        if ( $distance < $lowest_distance ) {
                            $lowest_distance = $distance;
                            $best_match_key = $key;
                        }
                    }
                }

                if ( $lowest_distance <= 10 ) {
                    $highest_confidence = 100; // Found a solid visual match
                } else {
                    $best_match_key = false; // Discard poor visual matches
                }
            }
        }

        // 3. Rename File if Match Found
        if ( $best_match_key !== false && $highest_confidence >= 60 ) {
            $matched_item = $inventory[ $best_match_key ];
            $new_name_base = sanitize_file_name( $matched_item['new_name'] );
            
            if ( ! empty( $new_name_base ) ) {
                $path_info = pathinfo( $file_name );
                $ext = isset( $path_info['extension'] ) ? '.' . $path_info['extension'] : '';
                
                // Update the file name in the upload array.
                // WordPress will naturally sanitize it further and avoid overwrites using wp_unique_filename later on.
                $file['name'] = $new_name_base . $ext;
                
                // Optionally remove the item from inventory so it doesn't get applied again
                unset( $inventory[ $best_match_key ] );
                update_option( 'wp_inventory_renamer_data', $inventory );
            }
        }

        return $file;
    }

    /**
     * Helper to compute a hash from a URL or local path.
     */
    private static function get_or_compute_ref_hash($ref_image_path) {
         if ( filter_var( $ref_image_path, FILTER_VALIDATE_URL ) ) {
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            $tmp = download_url( $ref_image_path );
            if ( is_wp_error( $tmp ) ) {
                return false;
            }
            $hash = WP_Inventory_Image_Comparator::generate_hash( $tmp );
            @unlink( $tmp );
            return $hash;
        } else {
             return WP_Inventory_Image_Comparator::generate_hash( $ref_image_path );
        }
    }
}

WP_Inventory_Upload_Interceptor::init();
