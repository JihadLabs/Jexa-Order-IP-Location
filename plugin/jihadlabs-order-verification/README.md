# Order IP & Location Check — by JihadLabs

Botble Ecommerce/Core 7.2+ এবং সামঞ্জস্যপূর্ণ Laravel/PHP সাইটের জন্য। WordPress/WooCommerce প্লাগইন নয়। সাইটের নিজস্ব admin CSS ব্যবহার করে; PrimeZen লোগো, ডোমেইন, গ্রাহক বা অর্ডার ডেটা নেই।

## ইনস্টল

1. আগে সাইট/ডেটাবেসের ব্যাকআপ নিন। ZIP-এর `jihadlabs-order-verification` ফোল্ডারটি `platform/plugins/`-এ রাখুন, অথবা Botble-এর plugin upload ব্যবহার করুন।
2. Admin → Plugins থেকে Activate করুন। Native migration দুটি নতুন IP টেবিল তৈরি করে। অ্যাক্টিভেশনে bundled DB-IP Lite database private storage-এ একবার extract হয়; checkout-এ download/resize চলে না। হোস্টের ZIP upload সীমা কম হলে File Manager দিয়ে extract করুন।
3. নতুন customer checkout এবং admin Orders-এ পরীক্ষা করুন। পুরোনো IP বানিয়ে দেখায় না। Admin-created orders-কে customer IP হিসেবে দেখায় না।
4. মাসিক database update: `php artisan jihadlabs:geoip-update`; scheduler চালাতে hosting cron-এ `php artisan schedule:run` প্রতি মিনিটে চালু থাকতে হবে।

## সাধারণ ও হোলসেল অর্ডার

মূল `Botble\Ecommerce\Models\Order` এবং native checkout ব্যবহার করা সেকশনগুলো saved hook-এর মাধ্যমে IP সংরক্ষণ করে। একই model-এর অন্য customer checkout route থাকলে `native_customer_routes` তালিকায় route name যোগ করুন। যে detail/list স্ক্রিন native OrderTable ও `ecommerce_order_detail_top` hook ব্যবহার করে, সেখানে panel/column স্বয়ংক্রিয়। একটি custom sector-এর অর্ডার অন্য sector-এর একই নম্বরের অর্ডারকে overwrite করে না।

আলাদা model/table বা custom screen কোনো প্লাগইন নিরাপদে অনুমান করতে পারে না। সেই মডিউল প্রথমবার সংযুক্ত করতে `config/sectors.php`-এর উদাহরণ অনুযায়ী model class, **শুধু customer checkout POST route name**, admin permission ও detail hook দিন। Laravel app config `jihadlabs-order-verification.php`-এ একই `adapters` array দিয়েও override করা যায়। API checkout থাকলে সেই authenticated customer route-টি explicit adapter-এ দিন; payment/courier webhook দেবেন না।

নিজস্ব detail hook না থাকলে অনুমোদিত admin view-এ ব্যবহার করুন:

```blade
{!! app(\JihadLabs\OrderVerification\Services\SectorOrigins::class)
    ->panel('wholesale', $order, 'wholesale.orders.edit') !!}
```

`wholesale` adapter key ও permission আপনার মডিউলের সঙ্গে মিলতে হবে। Custom sector panel-এ IP/country/region/city/time থাকে। Native ecommerce-এর same-IP history ও refresh button আলাদা custom sector panel-এ নেই। Custom screen integration ও real checkout অবশ্যই সেই সাইটে যাচাই করুন। অজানা সব module-এ configuration ছাড়াই কাজ করার দাবি করা হচ্ছে না।

## নিরাপত্তা ও সীমা

শুধু admin permission থাকা ব্যবহারকারী IP দেখতে পারেন। কোনো public IP endpoint নেই। Framework-এর trusted proxy configuration মানে; arbitrary forwarded headers বিশ্বাস করে না। CDN থাকলে hosting-এর verified proxy setup ঠিক থাকতে হবে। VPN/carrier network-এ লোকেশন ভিন্ন হতে পারে; বাসার ঠিকানা বা নিশ্চিত fraud verdict দেয় না। Lookup private local file থেকে হয়, গ্রাহকের IP বাইরের geolocation API-তে পাঠায় না।

Deactivate/remove করলে সংরক্ষিত IP থাকে; customer order permanently delete করলে তার sector record মুছে যায়। আপনার privacy policy ও প্রয়োজন অনুযায়ী retention পরিচালনা করুন।

Data: DB-IP Lite November 2026, CC BY 4.0, https://db-ip.com/db/lite.php — attribution admin panel-এ রয়েছে। Bundled MaxMind reader Apache-2.0 license vendor directory-তে রয়েছে।
