# JihadLabs Order IP & Location Check

**ভার্সন:** 1.1.0  
**প্রকাশক:** JihadLabs  
**প্ল্যাটফর্ম:** Botble Ecommerce / Botble Core 7.2+  
**PHP:** 8.2+

Botble ওয়েবসাইটের অ্যাডমিন প্যানেল থেকে কাস্টমার অর্ডারের আনুমানিক নেটওয়ার্ক লোকেশন দেখার প্লাগইন। এটি নির্ধারিত checkout route থেকে IP সংরক্ষণ করে এবং লোকাল DB-IP Lite ডেটাবেস দিয়ে আনুমানিক দেশ, অঞ্চল ও শহর শনাক্ত করে।

> এটি Botble প্লাগইন; WordPress বা WooCommerce প্লাগইন নয়। IP geolocation আনুমানিক—এটি কারও নিশ্চিত বাসার ঠিকানা বা এককভাবে fraud প্রমাণ করে না।

## ফিচার

- নির্ধারিত native customer checkout route থেকে IP capture।
- `orders.edit` permission থাকা অ্যাডমিনের জন্য অর্ডার পেজে IP ও আনুমানিক লোকেশন।
- Native orders table-এ IP/location summary।
- Wholesale বা custom order module-এর জন্য configurable adapter।
- লোকাল DB-IP Lite ডেটাবেস; customer IP তৃতীয় পক্ষের geolocation lookup API-তে পাঠানো হয় না।
- মাসিক ডেটাবেস আপডেট কমান্ড: `php artisan jihadlabs:geoip-update`।
- IP capture ব্যর্থ হলেও checkout বন্ধ করে না।

## প্রয়োজনীয়তা

- Botble Ecommerce / Core 7.2.0 বা পরবর্তী সংস্করণ।
- PHP 8.2 বা পরবর্তী সংস্করণ।
- Botble Ecommerce plugin সক্রিয় থাকতে হবে।
- হোস্টিংয়ে প্রয়োজনীয় PHP extension এবং Laravel service থাকতে হবে; database extraction-এর জন্য gzip এবং update-এর জন্য HTTP client access প্রয়োজন।

## ইনস্টলেশন

1. ওয়েবসাইটের ফাইল ও ডেটাবেসের ব্যাকআপ নিন।
2. [GitHub Releases](../../releases) থেকে ZIP ডাউনলোড করুন।
3. ZIP-এর `jihadlabs-order-verification` ফোল্ডারটি `platform/plugins/`-এ Extract করুন, অথবা আপনার Botble সংস্করণের plugin upload ব্যবহার করুন।
4. Admin → Plugins থেকে **Order IP & Location Check** Activate করুন।
5. একটি test customer checkout করে Admin → Ecommerce → Orders-এ ফলাফল যাচাই করুন।

প্লাগইনটি Laravel migration দিয়ে নিজস্ব origin table তৈরি করে। Activation-এর সময় bundled compressed DB-IP Lite database private application storage-এ extract হয়। পুরোনো অর্ডারের জন্য কল্পিত IP তৈরি বা backfill করা হয় না।

## Custom order module

Native capture-এর default route:

- `public.checkout.save-information`
- `public.checkout.process`

Native `Botble\Ecommerce\Models\Order`-এর অন্য customer checkout route থাকলে application config `jihadlabs-order-verification.php`-এর `native_customer_routes`-এ route name যোগ করুন।

আলাদা custom order module-এর জন্য `config/sectors.php` অথবা application config-এর `adapters` array-তে adapter সেট করুন। প্রকৃত model class, customer checkout POST route name, admin permission এবং detail hook দিতে হবে। Payment বা courier webhook-কে customer checkout route হিসেবে দেবেন না। বিদ্যমান integration example এবং Blade panel call-এর জন্য এই repository-র মূল `README.md`-এর সঙ্গে plugin-এর source documentation দেখুন।

## GeoIP database update

ম্যানুয়ালি চালান:

```bash
php artisan jihadlabs:geoip-update
```

Console environment-এ প্লাগইন মাসিক Laravel scheduler task register করে। স্বয়ংক্রিয়ভাবে চালাতে hosting cron-এ `php artisan schedule:run` সাধারণত প্রতি মিনিটে চালু থাকতে হবে। Update ব্যর্থ হলে আগের ডেটাবেস রাখা হয়। Customer IP update server-এ পাঠানো হয় না।

## গোপনীয়তা ও নিরাপত্তা

- অনেক দেশে IP address ব্যক্তিগত তথ্য হিসেবে বিবেচিত হয়। উপযুক্ত privacy notice, lawful basis এবং retention period নির্ধারণ করুন।
- Native order origin দেখতে `orders.edit` permission প্রয়োজন।
- কোনো public IP lookup endpoint নেই।
- Framework-এর trusted-proxy configuration অনুসরণ করা হয়। CDN বা reverse proxy থাকলে কেবল যাচাইকৃত proxy configure করুন।
- VPN, mobile carrier ও proxy-এর কারণে লোকেশন ভুল হতে পারে। শহর পর্যায়ের ফলাফল আনুমানিক।
- Plugin deactivate করলে সংরক্ষিত origin data মুছে যায় না। Native order delete হলে সংশ্লিষ্ট native origin record মুছে যায়।

## তৃতীয় পক্ষের ডেটা ও লাইব্রেরি

- **DB-IP Lite:** Bundled city database হলো DB-IP Lite, November 2026, CC BY 4.0 লাইসেন্সের অধীনে। Attribution: [IP Geolocation by DB-IP](https://db-ip.com)। বিস্তারিত: [DB-IP Lite terms](https://db-ip.com/db/lite.php)।
- **MaxMind DB Reader:** `maxmind-db/reader` dependency Apache License 2.0-এর অধীনে। লাইসেন্স `jihadlabs-order-verification/vendor/maxmind-db/reader/LICENSE`-এ আছে।

তৃতীয় পক্ষের library ও dataset তাদের নিজস্ব লাইসেন্সের অধীন থাকবে। JihadLabs proprietary license সেগুলোকে প্রতিস্থাপন করে না।

## লাইসেন্স

JihadLabs-এর নিজস্ব plugin source code [LICENSE](LICENSE)-এর proprietary terms-এর অধীন। তৃতীয় পক্ষের উপাদানের নিজস্ব লাইসেন্স প্রযোজ্য।
