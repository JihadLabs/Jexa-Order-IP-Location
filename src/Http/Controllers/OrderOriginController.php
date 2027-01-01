<?php

namespace JihadLabs\OrderVerification\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Models\Order;
use JihadLabs\OrderVerification\Services\OrderOrigin;

class OrderOriginController extends BaseController
{
    public function refresh(int $id, OrderOrigin $origins)
    {
        $order = Order::query()->findOrFail($id);
        $updated = $origins->refresh($order);
        return redirect(route('orders.edit', $order->getKey()) . '#order-ip-verification')
            ->with($updated ? 'success_msg' : 'error_msg', $updated
                ? __('IP location check refreshed.')
                : __('No original customer IP was recorded for this order.'));
    }
}
