<?php
/**
 * Test case for Perceptual Hashing (Optional, intended to be run locally or via WP-CLI)
 */

if ( php_sapi_name() !== 'cli' ) {
    die( "CLI only" );
}

// Assumes this is run from the plugin's root directory and WordPress is loaded.
// If tested outside of WP ecosystem, you'd need to bootstrap wp-load.php.

require_once dirname( __FILE__ ) . '/includes/class-image-comparator.php';

// Create two dummy images to test
$img1_path = dirname( __FILE__ ) . '/test_img1.jpg';
$img2_path = dirname( __FILE__ ) . '/test_img2.jpg';

// Generate a blank image 1
$im1 = imagecreatetruecolor(100, 100);
$bg1 = imagecolorallocate($im1, 255, 0, 0); // Red
imagefill($im1, 0, 0, $bg1);
imagejpeg($im1, $img1_path);
imagedestroy($im1);

// Generate a blank image 2 (slightly different color, but should hash similarly in grayscale)
$im2 = imagecreatetruecolor(100, 100);
$bg2 = imagecolorallocate($im2, 200, 0, 0); // Darker Red
imagefill($im2, 0, 0, $bg2);
imagejpeg($im2, $img2_path);
imagedestroy($im2);

$hash1 = WP_Inventory_Image_Comparator::generate_hash($img1_path);
$hash2 = WP_Inventory_Image_Comparator::generate_hash($img2_path);

echo "Hash 1: $hash1\n";
echo "Hash 2: $hash2\n";

$distance = WP_Inventory_Image_Comparator::hamming_distance($hash1, $hash2);
echo "Hamming Distance: $distance\n";

@unlink($img1_path);
@unlink($img2_path);

if ($distance < 5) {
    echo "SUCCESS: Images recognized as similar.\n";
} else {
    echo "FAILED: Images not recognized as similar.\n";
}
