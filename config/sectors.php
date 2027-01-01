<?php

return [
    'native_customer_routes' => ['public.checkout.save-information', 'public.checkout.process'],
    // Modules sharing ec_orders are captured automatically on customer POST saves.
    // Add separate Eloquent order models here. Never register payment/webhook routes.
    'adapters' => [
        // 'wholesale' => [
        //     'model' => App\Models\WholesaleOrder::class,
        //     'routes' => ['wholesale.checkout.store'],
        //     'permission' => 'wholesale.orders.edit',
        //     'detail_hook' => 'wholesale_order_detail_top',
        // ],
    ],
];
