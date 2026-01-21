<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Vendor Module Configuration
    |--------------------------------------------------------------------------
    */

    'default_commission_rate' => env('DEFAULT_COMMISSION_RATE', 10),
    'default_commission_type' => env('DEFAULT_COMMISSION_TYPE', 'percentage'),
    
    'image_upload' => [
        'max_file_size' => 5242880, // 5MB in bytes
        'allowed_formats' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        'resize_sizes' => [
            'thumbnail' => ['width' => 300, 'height' => 300],
            'medium' => ['width' => 600, 'height' => 600],
            'large' => ['width' => 1200, 'height' => 1200],
        ],
        'storage_disk' => env('FILESYSTEM_DISK', 'public'),
        'storage_path' => 'vendor/products',
    ],

    'store' => [
        'min_name_length' => 3,
        'max_name_length' => 100,
        'min_slug_length' => 3,
        'max_slug_length' => 100,
    ],

    'products' => [
        'min_price' => 0,
        'max_price' => 999999.99,
        'default_tax_status' => 'taxable',
        'default_stock_status' => 'instock',
        'enable_bulk_upload' => true,
        'max_bulk_upload_limit' => 100,
    ],

    'payout' => [
        'min_payout_amount' => 10,
        'max_payout_amount' => 999999.99,
        'default_method' => 'bank_transfer',
        'processing_days' => 5,
        'methods' => ['bank_transfer', 'paypal', 'stripe', 'wallet'],
    ],

    'colors' => [
        'primary' => '#FF690F', // Jumia Orange
        'secondary' => '#F5F5F5',
        'text_primary' => '#333333',
        'text_secondary' => '#666666',
        'success' => '#28A745',
        'warning' => '#FFC107',
        'danger' => '#DC3545',
        'info' => '#17A2B8',
    ],

    'pagination' => [
        'per_page' => 15,
        'products_per_page' => 12,
        'orders_per_page' => 15,
    ],

    'analytics' => [
        'track_views' => true,
        'track_traffic' => true,
        'retention_days' => 90,
    ],
];
