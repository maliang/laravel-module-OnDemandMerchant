<?php

return [
    'name' => 'OnDemandMerchant',

    /*
    |--------------------------------------------------------------------------
    | 后台配置
    |--------------------------------------------------------------------------
    */
    'backend' => [
        'app_title' => '服务管理中心',
        'logo' => null,
        'path' => '/ondemand-merchant',
        'api_prefix' => 'api/ondemand-merchant',
        'guard' => 'ondemand-merchant',
        'model' => \Modules\OnDemandMerchant\Models\OnDemandMerchantUser::class,
        'table' => 'ondemand_merchant_users',
    ],
];
