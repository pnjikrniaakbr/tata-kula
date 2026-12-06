<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas Usaha
    |--------------------------------------------------------------------------
    |
    | Dipakai pada struk thermal, invoice katering, dan kuitansi pembayaran.
    |
    */

    'business' => [
        'name' => env('TATAKULA_BUSINESS_NAME', 'Warung Nasi & Katering Elan Putra'),
        'address' => env('TATAKULA_BUSINESS_ADDRESS', ''),
        'phone' => env('TATAKULA_BUSINESS_PHONE', ''),
        'receipt_footer' => env('TATAKULA_RECEIPT_FOOTER', 'Terima kasih atas kunjungan Anda'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rekening Bank untuk Invoice
    |--------------------------------------------------------------------------
    */

    'bank' => [
        'name' => env('TATAKULA_BANK_NAME', ''),
        'account_number' => env('TATAKULA_BANK_ACCOUNT_NUMBER', ''),
        'account_holder' => env('TATAKULA_BANK_ACCOUNT_HOLDER', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Parameter HPP & Margin
    |--------------------------------------------------------------------------
    |
    | Nilai default dalam persen. `margin_danger_below` adalah batas bawah
    | margin sebelum menu ditandai bahaya (danger_margin_eroded).
    |
    */

    'default_overhead_percentage' => env('TATAKULA_DEFAULT_OVERHEAD_PERCENTAGE', '10.00'),
    'default_target_margin_percentage' => env('TATAKULA_DEFAULT_TARGET_MARGIN_PERCENTAGE', '35.00'),
    'margin_danger_below' => env('TATAKULA_MARGIN_DANGER_BELOW', '20.00'),

    /*
    |--------------------------------------------------------------------------
    | Struk Thermal
    |--------------------------------------------------------------------------
    |
    | Lebar kertas dalam milimeter. Nilai yang didukung: 58 atau 80.
    |
    */

    'receipt_width_mm' => (int) env('TATAKULA_RECEIPT_WIDTH_MM', 58),

    /*
    |--------------------------------------------------------------------------
    | Folder Cloudinary
    |--------------------------------------------------------------------------
    */

    'cloudinary_folders' => [
        'menus' => 'tata-kula/menus',
        'payments' => 'tata-kula/payments',
        'receipts' => 'tata-kula/receipts',
        'invoices' => 'tata-kula/invoices',
        'avatars' => 'tata-kula/avatars',
    ],

];
