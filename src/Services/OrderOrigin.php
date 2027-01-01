<?php

namespace JihadLabs\OrderVerification\Services;

use Botble\Ecommerce\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderOrigin
{
    public function __construct(private GeoLocator $geoLocator)
    {
    }

    public function capture(Order $order, Request $request): void
    {
        $orderId = $order->getKey();
        if ($orderId === null) {
            return;
        }

        $ip = $request->ip();
        if (! is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            $ip = null;
            $location = $this->emptyLocation('unavailable');
        } else {
            $location = $this->geoLocator->lookup($ip);
        }

        DB::table('jhl_order_origins')->insertOrIgnore(array_merge([
            'order_id' => $orderId,
            'ip' => $ip,
            'ip_source' => $request->isFromTrustedProxy() ? 'trusted_proxy' : 'connection',
            'recorded_at' => now(),
            'location_checked_at' => $ip === null ? null : now(),
        ], $location));
    }

    public function details(Order $order): array
    {
        $origin = DB::table('jhl_order_origins')->where('order_id', $order->getKey())->first();
        $empty = [
            'origin' => $origin,
            'stats' => (object) ['total' => 0, 'completed' => 0, 'canceled' => 0, 'recent' => 0],
            'reasons' => [],
            'recentOrders' => collect(),
        ];

        if ($origin === null || ! is_string($origin->ip) || $origin->ip === '') {
            return $empty;
        }

        $base = DB::table('jhl_order_origins as origins')
            ->join($order->getTable() . ' as orders', 'orders.id', '=', 'origins.order_id')
            ->where('origins.ip', $origin->ip)
            ->where('orders.id', '<>', $order->getKey());

        $stats = (clone $base)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN orders.status = ? THEN 1 ELSE 0 END), 0) AS completed', ['completed'])
            ->selectRaw('COALESCE(SUM(CASE WHEN orders.status IN (?, ?) THEN 1 ELSE 0 END), 0) AS canceled', ['canceled', 'cancelled'])
            ->selectRaw('COALESCE(SUM(CASE WHEN origins.recorded_at >= ? THEN 1 ELSE 0 END), 0) AS recent', [now()->subDay()])
            ->first();

        $recentOrders = (clone $base)
            ->select('orders.id', 'orders.code', 'orders.status')
            ->orderByDesc('origins.recorded_at')
            ->limit(5)
            ->get();

        $reasons = [];
        if ((int) $stats->recent >= 3) {
            $reasons[] = __('Several previous orders from this IP were recorded in the last 24 hours. Review in context; shared networks can explain repeat use.');
        }

        return [
            'origin' => $origin,
            'stats' => $stats,
            'reasons' => $reasons,
            'recentOrders' => $recentOrders,
        ];
    }

    public function refresh(Order $order): bool
    {
        $origin = DB::table('jhl_order_origins')->where('order_id', $order->getKey())->first();
        if ($origin === null || ! is_string($origin->ip) || filter_var($origin->ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        DB::table('jhl_order_origins')
            ->where('order_id', $order->getKey())
            ->update(array_merge($this->geoLocator->lookup($origin->ip), [
                'location_checked_at' => now(),
            ]));

        return true;
    }

    private function emptyLocation(string $status): array
    {
        return [
            'lookup_status' => $status,
            'country_code' => null,
            'country_name' => null,
            'region' => null,
            'city' => null,
            'database_release' => null,
        ];
    }
}
