<section class="card mb-3" id="order-ip-verification" aria-labelledby="order-ip-title" style="scroll-margin-top:80px">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h3 class="card-title mb-0" id="order-ip-title">{{ __('Order IP & Location Check') }}</h3>
        @if ($origin?->ip)
            <form method="POST" action="{{ route('jihadlabs.order-origin.refresh', $order->id) }}">
                @csrf
                <button class="btn btn-sm btn-outline-primary" type="submit">{{ __('Refresh check') }}</button>
            </form>
        @endif
    </div>
    <div class="card-body">
        @if (!$origin)
            <div class="alert alert-info mb-0">{{ __('Customer IP was not recorded for this order. IP capture starts with new website orders after this feature is enabled. An older order cannot be reliably linked to a visitor IP afterwards.') }}</div>
        @else
            <div class="row g-3">
                <div class="col-md-6">
                    <dl class="row mb-0">
                        <dt class="col-5">{{ __('Order IP') }}</dt><dd class="col-7"><code>{{ $origin->ip ?: __('Unavailable') }}</code></dd>
                        <dt class="col-5">{{ __('Country') }}</dt><dd class="col-7">{{ $origin->country_name ?: __('Unavailable') }}</dd>
                        <dt class="col-5">{{ __('Region') }}</dt><dd class="col-7">{{ $origin->region ?: __('Unavailable') }}</dd>
                        <dt class="col-5">{{ __('Approximate city') }}</dt><dd class="col-7">{{ $origin->city ?: __('Unavailable') }}</dd>
                        <dt class="col-5">{{ __('Recorded') }}</dt><dd class="col-7">{{ $origin->recorded_at }}</dd>
                    </dl>
                    @if ($origin->lookup_status !== 'located')
                        <p class="text-muted small mb-1">{{ $origin->lookup_status === 'private_network' ? __('This is a private or reserved network address; public geolocation is unavailable.') : __('Approximate location could not be determined. The recorded IP is retained.') }}</p>
                    @endif
                    <p class="text-muted small mb-0">{{ $origin->ip_source === 'trusted_proxy' ? __('IP source: framework-validated trusted proxy chain.') : __('IP source: website connection address.') }}</p>
                </div>
                <div class="col-md-6">
                    <h4 class="mb-2">{{ __('Previous orders using this IP') }}</h4>
                    <div class="d-flex flex-wrap gap-3 mb-2">
                        <span>{{ __('Orders') }}: <strong>{{ (int) $stats->total }}</strong></span>
                        <span>{{ __('Completed') }}: <strong>{{ (int) $stats->completed }}</strong></span>
                        <span>{{ __('Canceled') }}: <strong>{{ (int) $stats->canceled }}</strong></span>
                        <span>{{ __('Last 24 hours') }}: <strong>{{ (int) $stats->recent }}</strong></span>
                    </div>
                    @forelse ($reasons as $reason)
                        <div class="alert alert-warning py-2 mb-2">{{ $reason }}</div>
                    @empty
                        <p class="text-muted mb-2">{{ __('No warning was found from the available IP history. This does not confirm the customer is genuine.') }}</p>
                    @endforelse
                    @if ($recentOrders->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($recentOrders as $previous)
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('orders.edit', $previous->id) }}#order-ip-verification">{{ $previous->code ?: '#' . $previous->id }} · {{ $previous->status }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            <div class="border-top mt-3 pt-3 text-muted small">
                {{ __('IP location is approximate, not a home address. VPNs and shared mobile networks can show a different area or the same IP for unrelated customers. Use this information to review an order, not to automatically label or block someone as a scammer. VPN/proxy detection is not included in this check.') }}
                <br>{{ __('History includes only orders with captured IPs; older unrecorded orders are not counted.') }}
                <br><a href="https://db-ip.com" target="_blank" rel="noopener noreferrer">IP Geolocation by DB-IP</a>
                @if ($origin->database_release) · {{ __('Database') }}: {{ $origin->database_release }} @endif
            </div>
        @endif
    </div>
</section>
