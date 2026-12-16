<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kelayakan Cuti Lalai Tahunan
    |--------------------------------------------------------------------------
    | TODO: Muktamadkan dasar kelayakan cuti sebenar bersama pemilik projek
    | (bilangan hari AL, MC, dan peraturan carry forward).
    */
    'default_entitlements' => [
        'AL' => 14, // TODO: Sahkan kelayakan cuti tahunan syarikat
        'MC' => 14, // TODO: Sahkan kelayakan cuti sakit syarikat
    ],
];
