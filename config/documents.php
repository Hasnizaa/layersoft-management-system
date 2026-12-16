<?php

return [
    // Awalan running number dokumen (lihat DocumentNumberService)
    'number_prefix' => env('DOCUMENT_NUMBER_PREFIX', 'LYSM'),

    // TODO: Kemaskini kadar cukai lalai syarikat (contoh: 8.00 untuk SST 8%) jika berkenaan.
    'default_tax_rate' => (float) env('DOCUMENT_DEFAULT_TAX_RATE', 0.00),

    'currency' => env('DOCUMENT_CURRENCY', 'RM'),

    // TODO: Kemaskini nota dan terma lalai mengikut templat rasmi syarikat.
    'default_notes' => 'Terima kasih atas urusan anda bersama kami.',

    'default_terms' => [
        'QUO' => "1. Sebut harga ini sah selama 30 hari dari tarikh dokumen.\n2. Tempoh serahan akan dimaklumkan selepas pengesahan pesanan rasmi (PO).",
        'INV' => "1. Bayaran hendaklah dibuat dalam tempoh 30 hari dari tarikh invois.\n2. Sila nyatakan nombor invois sebagai rujukan semasa membuat bayaran.",
        'DN' => "1. Nota debit ini hendaklah diselesaikan dalam tempoh 14 hari dari tarikh dokumen.\n2. Sila rujuk nombor dokumen ini bagi sebarang pertanyaan.",
        'DO' => "1. Sila periksa semua barangan semasa penerimaan.\n2. Sebarang percanggahan hendaklah dilaporkan dalam tempoh 3 hari bekerja.",
    ],

    'types' => [
        'QUO' => [
            'code' => 'QUO',
            'title' => 'QUOTATION',
            'label_key' => 'documents.types.QUO',
            'has_pricing' => true,
        ],
        'INV' => [
            'code' => 'INV',
            'title' => 'INVOICE',
            'label_key' => 'documents.types.INV',
            'has_pricing' => true,
        ],
        'DN' => [
            'code' => 'DN',
            'title' => 'DEBIT NOTE',
            'label_key' => 'documents.types.DN',
            'has_pricing' => true,
        ],
        'DO' => [
            'code' => 'DO',
            'title' => 'DELIVERY ORDER',
            'label_key' => 'documents.types.DO',
            'has_pricing' => false,
        ],
    ],
];
