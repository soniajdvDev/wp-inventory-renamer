<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Inventory_Parser {
    
    /**
     * Parses the given CSV file into an array.
     * 
     * @param string $file_path Path to the uploaded CSV file.
     * @return array Array of inventory items.
     */
    public static function parse_csv( $file_path ) {
        $data = [];
        
        if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
            return new WP_Error( 'file_error', 'Cannot read the uploaded file.' );
        }

        $handle = fopen( $file_path, 'r' );
        if ( $handle !== false ) {
            $header = fgetcsv( $handle, 1000, ',' ); // Assume comma separated for now
            if ( ! $header ) {
                fclose( $handle );
                return new WP_Error( 'csv_error', 'Invalid CSV format or missing headers.' );
            }
            
            // Normalize headers
            $header = array_map( 'trim', $header );
            $header = array_map( 'strtolower', $header );
            
            while ( ( $row = fgetcsv( $handle, 1000, ',' ) ) !== false ) {
                if ( count( $header ) === count( $row ) ) {
                    $item = array_combine( $header, $row );
                    // Ensure basic keys exist
                    $data[] = [
                        'image_ref'   => isset( $item['image_ref'] ) ? trim( $item['image_ref'] ) : '',
                        'old_name_hint' => isset( $item['old_name_hint'] ) ? trim( $item['old_name_hint'] ) : '',
                        'new_name'    => isset( $item['new_name'] ) ? trim( $item['new_name'] ) : '',
                        'description' => isset( $item['description'] ) ? trim( $item['description'] ) : '',
                    ];
                }
            }
            fclose( $handle );
        } else {
             return new WP_Error( 'file_error', 'Failed to open the file.' );
        }

        return $data;
    }
}
