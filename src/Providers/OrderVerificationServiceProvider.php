<?php

namespace JihadLabs\OrderVerification\Providers;

use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;
use Botble\Ecommerce\Models\Order;
use Botble\Ecommerce\Tables\OrderTable;
use Botble\Table\Columns\FormattedColumn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use JihadLabs\OrderVerification\Services\GeoLocator;
use JihadLabs\OrderVerification\Services\OrderOrigin;
use Throwable;

class OrderVerificationServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function register(): void
    {
        require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
        $this->app->scoped(GeoLocator::class);
        $this->app->scoped(OrderOrigin::class);
        $this->mergeConfigFrom(dirname(__DIR__, 2) . '/config/sectors.php', 'jihadlabs-order-verification');
        $this->app->scoped(\JihadLabs\OrderVerification\Services\SectorOrigins::class);
    }

    public function boot(): void
    {
        $this->setNamespace('plugins/jihadlabs-order-verification')
            ->loadAndPublishViews()->loadMigrations()->loadRoutes(['web']);

        try {
            $this->app->make(GeoLocator::class)->ensureDatabase();
        } catch (Throwable $exception) {
            Log::warning('Bundled GeoIP database unavailable', ['type' => get_class($exception)]);
        }

        $this->app->make(\JihadLabs\OrderVerification\Services\SectorOrigins::class)
            ->register(config('jihadlabs-order-verification.adapters', []));

        if ($this->app->runningInConsole()) {
            $this->commands([\JihadLabs\OrderVerification\Commands\UpdateGeoDatabase::class]);
            $this->app->afterResolving(\Illuminate\Console\Scheduling\Schedule::class, static function ($schedule): void {
                $schedule->command('jihadlabs:geoip-update')->monthlyOn(2, '04:15')->withoutOverlapping();
            });
        }

        Order::saved(function (Order $order): void {
            if ($this->app->runningInConsole() || ! request()->routeIs(...config(
                'jihadlabs-order-verification.native_customer_routes',
                ['public.checkout.save-information', 'public.checkout.process']
            ))) {
                return;
            }
            try {
                $this->app->make(OrderOrigin::class)->capture($order, request());
            } catch (Throwable $exception) {
                // A diagnostic must never prevent checkout or expose customer IPs in logs.
                Log::warning('Order origin capture unavailable', ['type' => get_class($exception)]);
            }
        });
        Order::deleted(function (Order $order): void {
            try {
                DB::table('jhl_order_origins')->where('order_id', $order->getKey())->delete();
            } catch (Throwable) {
                // Never prevent the native order deletion workflow.
            }
        });

        $allowed = static fn (): bool => Auth::check() && Auth::user()->hasPermission('orders.edit');
        add_filter('ecommerce_order_detail_top', function ($html, Order $order) use ($allowed) {
            if (! $allowed()) {
                return $html;
            }
            return ($html ?? '') . view('plugins/jihadlabs-order-verification::panel',
                array_merge(['order' => $order], $this->app->make(OrderOrigin::class)->details($order)))->render();
        }, 75, 2);

        add_filter(BASE_FILTER_TABLE_QUERY, function ($query, $table) use ($allowed) {
            if (! $table instanceof OrderTable || ! $allowed()) {
                return $query;
            }
            // Indexed subquery in the existing table request, not one query per row.
            return $query->addSelect(['jhl_origin_summary' => DB::table('jhl_order_origins')
                ->selectRaw("CONCAT_WS(' · ', ip, NULLIF(city,''), NULLIF(country_code,''))")
                ->whereColumn('jhl_order_origins.order_id', 'ec_orders.id')->limit(1)]);
        }, 85, 2);

        add_filter(BASE_FILTER_TABLE_HEADINGS, function (array $columns, $model, $table) use ($allowed) {
            if (! $table instanceof OrderTable || ! $allowed()) {
                return $columns;
            }
            $columns[] = FormattedColumn::make('jhl_origin_summary')
                ->title(__('IP / Location'))->orderable(false)->searchable(false)
                ->renderUsing(function (FormattedColumn $column): string {
                    $item = $column->getItem();
                    $summary = $item->jhl_origin_summary ?: __('Not recorded');
                    $url = route('orders.edit', $item->getKey()) . '#order-ip-verification';
                    return '<div style="min-width:160px;max-width:240px;white-space:normal">' . e($summary) .
                        '<br><a href="' . e($url) . '">' . e(__('Check details')) . '</a></div>';
                });
            return $columns;
        }, 85, 3);

        add_filter(BASE_FILTER_TABLE_AFTER_RENDER, static function ($html, $table) use ($allowed) {
            if (! $table instanceof OrderTable || ! $allowed()) {
                return $html;
            }
            return ($html ?? '') . '<p class="text-muted small mt-2">' .
                e(__('IP locations are approximate.')) . ' <a href="https://db-ip.com" target="_blank" rel="noopener noreferrer">IP Geolocation by DB-IP</a></p>';
        }, 85, 2);
    }
}
