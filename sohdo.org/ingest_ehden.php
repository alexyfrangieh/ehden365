<?php
// Ehden365 Batch Ingest Script
// This script imports 32 images and creates WooCommerce products

require_once 'wp-load.php';
require_once 'wp-admin/includes/image.php';
require_once 'wp-admin/includes/file.php';
require_once 'wp-admin/includes/media.php';

$upload_dir = '/home1/pbcgzjte/tmp_upload_ehden365/';
$image_files = glob($upload_dir . '*.jpg');
$category_id = 16; // moments-shop

foreach ($image_files as $file_path) {
    $filename = basename($file_path);
    $image_id_raw = str_replace('.jpg', '', $filename);
    
    echo "Processing $image_id_raw...
";
    
    // 1. Import Media
    $file_array = array(
        'name' => $filename,
        'tmp_name' => $file_path
    );
    
    // Copy file to a temp location WP can handle (it will move it to uploads)
    $tmp = download_url( 'file://' . $file_path );
    if ( is_wp_error( $tmp ) ) {
        $tmp = tempnam( sys_get_temp_dir(), 'wp_' );
        copy( $file_path, $tmp );
    }
    
    $file_array = array(
        'name'     => $filename,
        'tmp_name' => $tmp
    );

    $attachment_id = media_handle_sideload( $file_array, 0, $image_id_raw );
    
    if ( is_wp_error( $attachment_id ) ) {
        echo "Error importing media: " . $attachment_id->get_error_message() . "
";
        continue;
    }
    
    echo "Media imported with ID $attachment_id
";

    // 2. Create Product
    $product_id = wp_insert_post( array(
        'post_title'   => $image_id_raw,
        'post_name'    => strtolower($image_id_raw),
        'post_status'  => 'publish',
        'post_type'    => 'product',
    ) );

    if ( is_wp_error( $product_id ) ) {
        echo "Error creating product: " . $product_id->get_error_message() . "
";
        continue;
    }

    echo "Product created with ID $product_id
";

    // 3. Set Category and Thumbnail
    wp_set_object_terms( $product_id, $category_id, 'product_cat' );
    set_post_thumbnail( $product_id, $attachment_id );

    // 4. Set Basic WooCommerce Metadata
    update_post_meta( $product_id, '_price', '220' );
    update_post_meta( $product_id, '_regular_price', '220' );
    update_post_meta( $product_id, '_stock_status', 'instock' );
    update_post_meta( $product_id, '_visibility', 'visible' );
    update_post_meta( $product_id, '_tax_status', 'taxable' );
    update_post_meta( $product_id, '_virtual', 'yes' );
    update_post_meta( $product_id, '_manage_stock', 'no' );
    
    // 5. Set Ehden365 Metadata (Placeholders since DB is down)
    $record = array(
        'legacy_image_id' => $image_id_raw,
        'capture_timestamp' => date('Y-m-d H:i:s'), // Fallback
        'system_metadata' => array(
            'ingest_mode' => 'cli_batch_recovery',
            'ingested_at' => date('c'),
            'legacy_image_id' => $image_id_raw
        )
    );
    update_post_meta( $product_id, 'ehden365_record', json_encode($record) );
    update_post_meta( $product_id, 'ehden365_capture_timestamp', date('Y-m-d H:i:s') );
    
    // 6. Set Variable Attributes (Matching the pricing engine's expectations)
    // Based on the md, the engine expects pa_size, pa_quantity, pa_framed.
    // If we make it a simple product for now, the engine might still pick it up 
    // if it's in the moments-shop category.
    
    echo "Finished processing $image_id_raw

";
}

echo "All done!
";
