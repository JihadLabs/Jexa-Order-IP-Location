# JihadLabs Order IP & Location Check

**Version:** 1.1.0  
**Publisher:** JihadLabs  
**Platform:** Botble Ecommerce / Botble Core 7.2+  
**PHP:** 8.2+

Track the approximate network origin of customer orders from the Botble administration panel. This plugin records eligible checkout IP addresses and uses a locally stored DB-IP Lite database to resolve approximate country, region and city information.

> This is a Botble plugin, not a WordPress or WooCommerce plugin. IP geolocation is approximate and must not be treated as a verified street address or a standalone fraud verdict.

## Features

- Captures IP origin information for configured native customer checkout routes.
- Displays IP and approximate location details in the native order administration interface for users with the `orders.edit` permission.
- Adds an IP/location summary to the native orders table.
- Supports separately configured order-sector adapters, such as wholesale or custom order modules.
- Uses a local DB-IP Lite database for lookups; customer IP addresses are not sent to a third-party geolocation lookup API.
- Includes a monthly database update command: `php artisan jihadlabs:geoip-update`.
- Avoids blocking checkout if origin capture fails.

## Requirements

- Botble Ecommerce / Core 7.2.0 or newer (the plugin metadata declares `minimum_core_version: 7.2.0`).
- PHP 8.2 or newer.
- Botble Ecommerce plugin enabled.
- PHP extensions and Laravel services required by the host application, including gzip support for database extraction and HTTP client access for database updates.

## Installation

1. Back up the website files and database.
2. Download the ZIP asset from the [GitHub Releases](../../releases) page.
3. Extract the `jihadlabs-order-verification` directory into `platform/plugins/` (or use the plugin upload mechanism supported by your Botble installation).
4. Activate **Order IP & Location Check** from Admin → Plugins.
5. Place a test customer checkout and verify the result in Admin → Ecommerce → Orders.

The plugin creates its own origin tables through Laravel migrations. It extracts the bundled compressed DB-IP Lite database into private application storage during activation. Existing historical orders are not backfilled with invented IP addresses.

## Configuration and custom order modules

Native order capture is configured for these route names by default:

- `public.checkout.save-information`
- `public.checkout.process`

If the site uses another customer checkout route for the native `Botble\Ecommerce\Models\Order` model, add that route name to `native_customer_routes` in the application configuration `jihadlabs-order-verification.php`.

For a separate custom order module, configure an adapter in `config/sectors.php` or override the `adapters` array through the application configuration. The adapter needs the actual model class, customer checkout POST route name, admin permission and detail hook. Do not configure payment or courier webhook routes as customer checkout routes. See the bundled `README.bn.md` for the existing integration example and Blade panel call.

## GeoIP database updates

Run manually:

```bash
php artisan jihadlabs:geoip-update
```

The plugin registers a monthly Laravel scheduler task when running in console. The host must run `php artisan schedule:run` through its cron configuration (commonly once per minute) for scheduled execution.

The update downloads the current monthly DB-IP Lite city database. It does not transmit customer IP addresses. A failed update retains the previous database.

## Privacy and security notes

- IP addresses are personal data in many jurisdictions. Configure a suitable privacy notice, lawful basis and retention period for your store.
- Access to the native order origin display is restricted to users with the `orders.edit` permission.
- The plugin does not expose a public IP lookup endpoint.
- It relies on the host framework's trusted-proxy configuration. Configure verified CDN / reverse-proxy addresses correctly; do not trust arbitrary forwarded headers.
- VPNs, mobile carrier networks and proxy services can cause location mismatches. City-level results are approximate.
- Deactivation does not erase stored origin records. The native order deletion hook removes the corresponding native order origin record.

## Third-party components and data

- **DB-IP Lite:** The bundled city database is DB-IP Lite, November 2026, licensed under CC BY 4.0. Attribution: [IP Geolocation by DB-IP](https://db-ip.com). The plugin's admin interface also displays attribution. See [DB-IP Lite terms and attribution requirements](https://db-ip.com/db/lite.php).
- **MaxMind DB Reader:** Bundled dependency `maxmind-db/reader` is distributed under Apache License 2.0. Its license is included at `jihadlabs-order-verification/vendor/maxmind-db/reader/LICENSE`.

Third-party components and datasets remain subject to their own licenses. The JihadLabs proprietary license below does not replace or override those terms.

## Versioning

Release tags use semantic versioning where practical: `vMAJOR.MINOR.PATCH`. See [CHANGELOG.md](CHANGELOG.md) for release notes.

## Support

For plugin-specific support, use the repository's GitHub Issues page if the publisher has enabled it. When reporting a problem, include the plugin version, Botble version, PHP version and relevant sanitized logs. Never post customer IP addresses, order details, credentials or database dumps.

## License

The JihadLabs plugin source code is proprietary and is provided under the terms in [LICENSE](LICENSE). Third-party libraries and datasets retain their own licenses.
