<?php
return [
    'models' => [
        'merchant' => env('ONDEMANDMERCHANT_MERCHANT_MODEL', \Modules\Commerce\Models\Merchant::class),
    ],
    'fields' => [
        'merchant' => [
            'name' => 'name',
            'display' => 'name',
        ],
    ],
    'features' => [],
];
