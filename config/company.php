<?php

return [
    // TODO: Kemaskini maklumat syarikat sebenar di .env atau fail konfigurasi ini.
    'name' => env('COMPANY_NAME', 'LAYERSOFT SOLUTION (M) SDN BHD'),
    'reg_no' => env('COMPANY_REG_NO', '202001012345 (1368665-X)'), // TODO: No. pendaftaran sebenar
    'address' => env('COMPANY_ADDRESS', "No. 12, Jalan Contoh 1/2,\n47100 Puchong, Selangor Darul Ehsan"), // TODO: Alamat sebenar
    'phone' => env('COMPANY_PHONE', '+603-8000 1234'), // TODO: Telefon sebenar
    'email' => env('COMPANY_EMAIL', 'accounts@layersoft.com.my'), // TODO: Emel sebenar
    'website' => env('COMPANY_WEBSITE', 'www.layersoft.com.my'), // TODO: Laman web sebenar
    'logo_path' => public_path('images/layersoft-logo.png'),

    // TODO: Kemaskini maklumat akaun bank syarikat sebenar.
    'bank' => [
        'name' => env('COMPANY_BANK_NAME', 'Maybank Berhad'),
        'account_name' => env('COMPANY_BANK_ACCOUNT_NAME', 'LAYERSOFT SOLUTION (M) SDN BHD'),
        'account_no' => env('COMPANY_BANK_ACCOUNT_NO', '5123-4567-8901'),
    ],
];
