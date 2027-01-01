<section class="card mb-3">
    <div class="card-header"><h3 class="card-title">{{ __('Order IP & Location Check') }}</h3></div>
    <div class="card-body">
        @if ($origin)
            <dl class="row mb-2">
                <dt class="col-5">{{ __('Order IP') }}</dt><dd class="col-7"><code>{{ $origin->ip ?: __('Unavailable') }}</code></dd>
                <dt class="col-5">{{ __('Country') }}</dt><dd class="col-7">{{ $origin->country_name ?: __('Unavailable') }}</dd>
                <dt class="col-5">{{ __('Region') }}</dt><dd class="col-7">{{ $origin->region ?: __('Unavailable') }}</dd>
                <dt class="col-5">{{ __('Approximate city') }}</dt><dd class="col-7">{{ $origin->city ?: __('Unavailable') }}</dd>
                <dt class="col-5">{{ __('Recorded') }}</dt><dd class="col-7">{{ $origin->recorded_at }}</dd>
            </dl>
        @else
            <p>{{ __('Customer IP was not recorded for this order. Only new customer orders can be captured; historical IPs are not reconstructed.') }}</p>
        @endif
        <p class="text-muted small mb-0">{{ __('IP locations are approximate. Shared networks and VPNs can affect accuracy.') }} <a href="https://db-ip.com" rel="noopener noreferrer" target="_blank">IP Geolocation by DB-IP</a></p>
    </div>
</section>
