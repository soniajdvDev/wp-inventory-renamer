<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Inventory_Image_Comparator {

    /**
     * Calculates a simple perceptual hash (pHash / aHash) for an image.
     * (Simplified Average Hash for this prototype)
     * 
     * @param string $file_path Path to the image file.
     * @return string|false The 64-bit hash string (binary converted to hex), or false on failure.
     */
    public static function generate_hash( $file_path ) {
        if ( ! file_exists( $file_path ) ) {
            return false;
        }

        // 1. Resize to 8x8
        $img = wp_get_image_editor( $file_path );
        if ( is_wp_error( $img ) ) {
            return false;
        }

        $img->resize( 8, 8, true );
        
        // Save temporarily to read pixels
        $temp_file = wp_tempnam( 'phash_' );
        $img->save( $temp_file, 'image/png' );

        $image_resource = imagecreatefrompng( $temp_file );
        
        if ( ! $image_resource ) {
            @unlink($temp_file);
            return false;
        }

        // 2. Reduce color (Grayscale) & calculate average
        $pixels = [];
        $total = 0;
        for ( $y = 0; $y < 8; $y++ ) {
            for ( $x = 0; $x < 8; $x++ ) {
                $rgb = imagecolorat( $image_resource, $x, $y );
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $gray = round( 0.299 * $r + 0.587 * $g + 0.114 * $b );
                $pixels[] = $gray;
                $total += $gray;
            }
        }

        $average = $total / 64;

        // 3. Compute bits
        $hash = '';
        foreach ( $pixels as $gray ) {
            $hash .= ( $gray >= $average ) ? '1' : '0';
        }

        imagedestroy( $image_resource );
        @unlink( $temp_file );

        // Convert binary string to hex for compact storage
        return base_convert( $hash, 2, 16 );
    }

    /**
     * Calculates the Hamming distance between two hex hashes.
     */
    public static function hamming_distance( $hash1, $hash2 ) {
        // Convert back to binary to count bit differences
        $bin1 = str_pad( base_convert( $hash1, 16, 2 ), 64, '0', STR_PAD_LEFT );
        $bin2 = str_pad( base_convert( $hash2, 16, 2 ), 64, '0', STR_PAD_LEFT );

        $distance = 0;
        for ( $i = 0; $i < 64; $i++ ) {
            if ( $bin1[$i] !== $bin2[$i] ) {
                $distance++;
            }
        }
        return $distance;
    }
    
    /**
     * Compare an inventory reference image against media library.
     */
    public static function compare_with_library( $ref_image_path ) {
        // 1. Generate hash for the reference image
        // Since it could be a URL from the CSV, we might need to download it temporarily
        $temp_ref_file = '';
        if ( filter_var( $ref_image_path, FILTER_VALIDATE_URL ) ) {
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            $tmp = download_url( $ref_image_path );
            if ( is_wp_error( $tmp ) ) {
                return false;
            }
            $ref_hash = self::generate_hash( $tmp );
            @unlink( $tmp );
        } else {
             // Assuming local path if not URL (e.g. from a predefined folder)
             $ref_hash = self::generate_hash( $ref_image_path );
        }

        if ( ! $ref_hash ) {
            return false;
        }

        // 2. Scan library (In a production environment, hashes should be cached in postmeta!)
        global $wpdb;
        $query = "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%'";
        $attachments = $wpdb->get_col( $query );

        $best_match_id = 0;
        $lowest_distance = 64; // Max distance is 64 for 8x8 hash

        foreach ( $attachments as $attachment_id ) {
            // Check if we have a cached hash
            $lib_hash = get_post_meta( $attachment_id, '_wp_inventory_phash', true );
            
            if ( empty( $lib_hash ) ) {
                $file_path = get_attached_file( $attachment_id );
                if ( $file_path ) {
                    $lib_hash = self::generate_hash( $file_path );
                    if ( $lib_hash ) {
                        update_post_meta( $attachment_id, '_wp_inventory_phash', $lib_hash );
                    }
                }
            }

            if ( $lib_hash ) {
                $distance = self::hamming_distance( $ref_hash, $lib_hash );
                if ( $distance < $lowest_distance ) {
                    $lowest_distance = $distance;
                    $best_match_id = $attachment_id;
                }
            }
        }

        // Define a threshold for similarity. 
        // A distance of 0 means identical. < 5 means very similar (rescaled/compressed).
        // < 10 is usually the acceptable limit for different crops/lighting of the same image.
        if ( $lowest_distance <= 10 ) {
            // Convert distance to a rough "confidence" percentage for the UI
            $confidence = round( ( ( 64 - $lowest_distance ) / 64 ) * 100, 2 );
            
            return [
                'attachment_id' => $best_match_id,
                'confidence'    => $confidence,
                'distance'      => $lowest_distance
            ];
        }

        return false;
    }
}
