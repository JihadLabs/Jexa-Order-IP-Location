<?php

namespace JihadLabs\OrderVerification\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class SectorOrigins
{
    private array $adapters = [];

    public function __construct(private GeoLocator $geoLocator)
    {
    }

    public function register(array $adapters): void
    {
        foreach ($adapters as $sector => $adapter) {
            if (! is_string($sector) || $sector === '' || strlen($sector) > 64 || ! is_array($adapter)) {
                throw new InvalidArgumentException('Each order-origin adapter needs a sector key and an array configuration.');
            }

            $model = $adapter['model'] ?? null;
            $routes = $adapter['routes'] ?? null;
            $permission = $adapter['permission'] ?? null;
            $detailHook = $adapter['detail_hook'] ?? null;

            if (! is_string($model) || ! is_subclass_of($model, Model::class)) {
                throw new InvalidArgumentException('The order-origin adapter model must be an Eloquent model class.');
            }
            if (! is_array($routes) || $routes === []) {
                throw new InvalidArgumentException('The order-origin adapter needs at least one customer checkout route name.');
            }
            foreach ($routes as $route) {
                if (! is_string($route) || $route === '') {
                    throw new InvalidArgumentException('Order-origin adapter route names must be non-empty strings.');
                }
            }
            if (! is_string($permission) || $permission === '' || ! is_string($detailHook) || $detailHook === '') {
                throw new InvalidArgumentException('The order-origin adapter needs an admin permission and detail hook.');
            }

            $routes = array_values(array_unique($routes));
            $this->adapters[$sector] = [
                'model' => $model,
                'permission' => $permission,
                'detail_hook' => $detailHook,
            ];

            Event::listen('eloquent.saved: ' . $model, function (Model $order) use ($sector, $routes): void {
                if (app()->runningInConsole()) {
                    return;
                }

                $request = request();
                if (! ($request instanceof Request) || ! $request->isMethod('post') || ! $request->routeIs(...$routes)) {
                    return;
                }

                try {
                    $this->capture($sector, $order, $request);
                } catch (Throwable $exception) {
                    Log::warning('Sector order origin capture unavailable', [
                        'sector' => $sector,
                        'type' => get_class($exception),
                    ]);
                }
            });

            Event::listen('eloquent.deleted: ' . $model, function (Model $order) use ($sector): void {
                $key = $order->getKey();
                if ($key === null) {
                    return;
                }

                try {
                    DB::table('jhl_sector_origins')
                        ->where('sector', $sector)
                        ->where('order_key', (string) $key)
                        ->delete();
                } catch (Throwable $exception) {
                    Log::warning('Sector order origin cleanup unavailable', [
                        'sector' => $sector,
                        'type' => get_class($exception),
                    ]);
                }
            });

            add_filter($detailHook, function ($html, $order) use ($sector, $model, $permission) {
                if (! ($order instanceof $model) || ! $this->canView($permission)) {
                    return $html;
                }

                return (string) ($html ?? '') . $this->panel($sector, $order, $permission);
            }, 75, 2);
        }
    }

    public function panel(string $sector, Model $order, string $permission): string
    {
        $adapter = $this->adapters[$sector] ?? null;
        if ($adapter === null) {
            return '';
        }

        $model = $adapter['model'];
        if (! ($order instanceof $model) || $adapter['permission'] !== $permission || ! $this->canView($adapter['permission'])) {
            return '';
        }

        $key = $order->getKey();
        $origin = $key === null
            ? null
            : DB::table('jhl_sector_origins')
                ->where('sector', $sector)
                ->where('order_key', (string) $key)
                ->first();

        return view('plugins/jihadlabs-order-verification::sector-panel', ['origin' => $origin])->render();
    }

    private function capture(string $sector, Model $order, Request $request): void
    {
        $key = $order->getKey();
        if (! is_int($key) && ! is_string($key)) {
            return;
        }

        $orderKey = (string) $key;
        if ($orderKey === '' || strlen($orderKey) > 128) {
            throw new InvalidArgumentException('The order key must be between 1 and 128 characters.');
        }

        $ip = $request->ip();
        if (! is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            $ip = null;
            $location = [
                'lookup_status' => 'unavailable',
                'country_code' => null,
                'country_name' => null,
                'region' => null,
                'city' => null,
                'database_release' => null,
            ];
        } else {
            $location = $this->geoLocator->lookup($ip);
        }

        DB::table('jhl_sector_origins')->insertOrIgnore(array_merge([
            'sector' => $sector,
            'order_key' => $orderKey,
            'ip' => $ip,
            'ip_source' => $request->isFromTrustedProxy() ? 'trusted_proxy' : 'connection',
            'recorded_at' => now(),
            'location_checked_at' => $ip === null ? null : now(),
        ], $location));
    }

    private function canView(string $permission): bool
    {
        $user = Auth::user();

        return $user !== null && method_exists($user, 'hasPermission') && $user->hasPermission($permission);
    }
}
