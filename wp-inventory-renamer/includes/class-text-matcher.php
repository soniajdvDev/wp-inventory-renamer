<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Inventory_Text_Matcher {

    /**
     * Finds the best matching media attachment based on textual hints.
     * 
     * @param string $hint The hint text from inventory.
     * @param string $description Additional description from inventory to aid matching.
     * @return array|false Returns matched attachment ID and confidence, or false.
     */
    public static function find_best_match( $hint, $description = '' ) {
        if ( empty( $hint ) && empty( $description ) ) {
            return false;
        }

        global $wpdb;

        // Simplify for now: get all attachment titles and filenames
        // WARNING: On very large sites, this approach might need optimization (batching).
        $query = "SELECT ID, post_title, guid FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%'";
        $attachments = $wpdb->get_results( $query );

        $best_match_id = 0;
        $highest_similarity = 0;

        $target_text = strtolower( $hint . ' ' . $description );

        foreach ( $attachments as $attachment ) {
            $filename = basename( $attachment->guid );
            $compare_text = strtolower( $attachment->post_title . ' ' . $filename );

            // Calculate similarity percentage
            similar_text( $target_text, $compare_text, $percent );

            if ( $percent > $highest_similarity ) {
                $highest_similarity = $percent;
                $best_match_id = $attachment->ID;
            }
        }

        // Define a threshold (e.g., 60%) to be considered a valid match
        if ( $highest_similarity > 60 ) {
            return [
                'attachment_id' => $best_match_id,
                'confidence'    => round( $highest_similarity, 2 ),
            ];
        }

        return false;
    }
}
