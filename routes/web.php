<?php

use Botble\Base\Facades\AdminHelper;
use Illuminate\Support\Facades\Route;
use JihadLabs\OrderVerification\Http\Controllers\OrderOriginController;

AdminHelper::registerRoutes(function (): void {
    Route::post('orders/{id}/ip-location-check', [
        'as' => 'jihadlabs.order-origin.refresh',
        'uses' => OrderOriginController::class . '@refresh',
        'permission' => 'orders.edit',
    ])->whereNumber('id');
});
