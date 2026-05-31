<?php
// Ehden365 Batch Ingest Script for 54 New Images
$upload_dir = '/home1/pbcgzjte/tmp_upload_54_new/';
$image_files = glob($upload_dir . '*.jpg');
$category_id = 16; // moments-shop

if (empty($image_files)) {
    echo "No images found in $upload_dir\n";
    return;
}

echo "Found " . count($image_files) . " images to process.\n";

$created_products = 0;
$created_attachments = 0;

foreach ($image_files as $file_path) {
    $filename = basename($file_path);
    $image_id_raw = str_replace('.jpg', '', $filename);
    
    echo "Processing $image_id_raw...\n";
    
    global $wpdb;
    $existing_pid = (int)$wpdb->get_var($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type='product' AND post_title=%s LIMIT 1",
        $image_id_raw
    ));
    
    if ($existing_pid > 0) {
        echo "Product $image_id_raw already exists with ID $existing_pid. Skipping.\n";
        continue;
    }
    
    $file_array = array(
        'name' => $filename,
        'tmp_name' => $file_path
    );
    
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
        echo "Error importing media: " . $attachment_id->get_error_message() . "\n";
        continue;
    }
    
    $created_attachments++;
    echo "Media imported with ID $attachment_id\n";

    $product_id = wp_insert_post( array(
        'post_title'   => $image_id_raw,
        'post_name'    => strtolower($image_id_raw),
        'post_status'  => 'publish',
        'post_type'    => 'product',
    ) );

    if ( is_wp_error( $product_id ) ) {
        echo "Error creating product: " . $product_id->get_error_message() . "\n";
        continue;
    }

    $created_products++;
    echo "Product created with ID $product_id\n";

    wp_set_object_terms( $product_id, $category_id, 'product_cat' );
    set_post_thumbnail( $product_id, $attachment_id );
    wp_set_object_terms( $product_id, 'simple', 'product_type' );

    update_post_meta( $product_id, '_sku', $image_id_raw );
    update_post_meta( $product_id, '_price', '220' );
    update_post_meta( $product_id, '_regular_price', '220' );
    update_post_meta( $product_id, '_stock_status', 'instock' );
    update_post_meta( $product_id, '_visibility', 'visible' );
    update_post_meta( $product_id, '_tax_status', 'taxable' );
    update_post_meta( $product_id, '_virtual', 'yes' );
    update_post_meta( $product_id, '_manage_stock', 'no' );
    
    $attached_file = get_attached_file($attachment_id);
    $exif = @exif_read_data($attached_file);
    
    $capture_time = date('Y-m-d H:i:s');
    $light_value = null;

    if ($exif) {
        if (isset($exif['DateTimeOriginal'])) {
            $parts = explode(' ', $exif['DateTimeOriginal']);
            if (count($parts) == 2) {
                $date_part = str_replace(':', '-', $parts[0]);
                $capture_time = $date_part . 'T' . $parts[1] . '+02:00'; 
            }
        }
        // Extract LightValue if present in MakerNotes or custom tags
        // Nikon usually stores it. If not directly available, we might need a fallback or placeholder.
        if (isset($exif['BrightnessValue'])) {
            $light_value = $exif['BrightnessValue'];
        }
    }
    
    $record = array(
        'legacy_image_id' => $image_id_raw,
        'capture_timestamp' => $capture_time,
        'metadata' => array(
            'exif' => $exif ? [
                'FileName' => $filename,
                'DateTimeOriginal' => $exif['DateTimeOriginal'] ?? '',
                'Model' => $exif['Model'] ?? '',
                'Make' => $exif['Make'] ?? '',
                'FocalLength' => $exif['FocalLength'] ?? '',
                'Aperture' => $exif['COMPUTED']['ApertureFNumber'] ?? '',
                'ShutterSpeed' => $exif['ExposureTime'] ?? '',
                'ISO' => $exif['ISOSpeedRatings'] ?? '',
                'ImageWidth' => $exif['COMPUTED']['Width'] ?? '',
                'ImageHeight' => $exif['COMPUTED']['Height'] ?? '',
                'LightValue' => $light_value
            ] : []
        ),
        'system_metadata' => array(
            'ingest_mode' => 'cli_batch_recovery_54',
            'ingested_at' => date('c'),
            'legacy_image_id' => $image_id_raw
        )
    );
    
    update_post_meta( $product_id, 'ehden365_record', wp_json_encode($record) );
    update_post_meta( $product_id, 'ehden365_capture_timestamp', $capture_time );
    
    if ($light_value !== null) {
        update_post_meta( $product_id, 'ehden365_light_value', $light_value );
    }

    echo "Finished processing $image_id_raw\n\n";
}

echo "Ingest completed.\n";
echo "created_products=$created_products\n";
echo "created_attachments=$created_attachments\n";

if (function_exists('wp_cache_flush')) {
    wp_cache_flush();
    echo "wp_cache_flushed\n";
}
