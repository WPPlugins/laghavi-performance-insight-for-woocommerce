=== Laghavi Performance Insight for WooCommerce ===
Contributors: nayan4321
Tags: woocommerce, analytics, seo, statistics, store
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Last 7 days: visitors, sales, top pages and products, coupon results and the SEO problems of every page. No cookies.

== Description ==

**Laghavi Performance Insight for WooCommerce** by Laghavi Digital gives you a quick look at how your site and store are doing, right inside WordPress.

= What you get, free =

* **Last 7 days at a glance** — visitors, page views, orders, sales and conversion rate.
* **Top 20 pages & posts** — visitors, views, visitors from search engines and SEO score.
* **Top 20 products** — visitors, orders, units sold, sales and conversion rate (physical, digital and subscription products).
* **A detail screen for every page and product** — visitors per day, where they came from (search, social, ads, email, other sites), mobile vs desktop, sales and add-to-carts, and the SEO problems found on it.
* **Coupons** — orders and sales with a coupon, average order with vs without, and for the top 10 codes: sales, discount given, discount % of sales, new vs returning customers and top countries. Plus the active coupons nobody used this week.
* **SEO score and problem list for every page, post and product** — weakest first, with a checklist (title, meta description, text length, image alt text, headings, links, photos, reviews, SKU, stock). Works with Yoast SEO, Rank Math, All in One SEO, SEOPress and Elementor pages.
* Works without WooCommerce too — then you see visitors and SEO scores for pages and posts.

= Privacy friendly =

* No cookies and no IP addresses stored. A visitor is counted once per day using a one-way code that changes every day.
* Logged-in staff (administrators, shop managers, editors — you choose) are not counted.
* "Do Not Track" is respected by default, and bots are filtered out.
* Everything is stored in your own WordPress database. This plugin does not send data anywhere.

= The full dashboard: Laghavi Ads Hub (paid) =

Laghavi Ads Hub is a separate paid service by Laghavi Digital. With a plan you receive the **Performance Insight Pro** add-on, which connects your store to your Hub dashboard. There you see:

* Every page, post, product and category with visitors, traffic sources and devices, for any period.
* Per product: add-to-carts, orders, conversion — and which products are visited but not bought.
* Exactly what to fix for SEO on each page, with its Google searches and positions.
* AI review of each product page (text, photos, video) with what to change so more visitors buy.
* Coupons and discount codes, and abandoned carts.
* Your sales next to your ads on Meta, Google, TikTok and more.

This free plugin is complete on its own and never sends data. Only the Pro add-on, installed separately, connects to Laghavi Ads Hub. Learn more at https://laghavi.site/performance-insight/

== Installation ==

1. Install the plugin from **Plugins → Add New** (search for "Laghavi Performance Insight for WooCommerce") or upload the ZIP.
2. Activate it.
3. Open **Performance Insight** in the admin menu. Counting starts with the next visit.

== Frequently Asked Questions ==

= Do I need WooCommerce? =

No. Without WooCommerce you get visitors and SEO scores for pages and posts. With WooCommerce you also get orders, sales and top products.

= Does it slow my site down? =

No. Pages are not changed. A tiny script (under 1 KB) sends one small request after the page has loaded, and the plugin writes one row update per page per day.

= Will numbers match Google Analytics? =

Not exactly. Every analytics tool counts a little differently (ad blockers, bots, consent banners, staff visits). Use these numbers to compare your own pages and products with each other.

= Do I need a cookie banner for this plugin? =

The plugin sets no cookies and stores no IP addresses. Check your local law and your own privacy policy, but this plugin is built to need no consent for counting.

= Is my data sent anywhere? =

No. This plugin keeps everything in your WordPress database. Only the separate Performance Insight Pro add-on (part of a paid Laghavi Ads Hub plan) sends data, and only after you connect it.

= Why does it keep counting more than 7 days? =

So your history is ready if you later connect Laghavi Ads Hub. You choose how long to keep it in **Settings** (default 400 days).

= What happens when I delete the plugin? =

By default all its tables and settings are removed. You can switch that off in **Settings**.

== Screenshots ==

1. Last 7 days — visitors, orders, sales, conversion, top pages and products.
2. Top 20 products — visitors, orders, units, sales and conversion.
3. Top 10 coupon codes.
4. SEO scores for every page, post and product.

== Changelog ==

= 1.1.2 =
* For the Pro add-on's conversion reports: orders also carry the device type, the landing page path and which ad click IDs the visit had (names only), from WooCommerce's own order attribution. Add-to-cart events report the device type to add-ons.

= 1.1.1 =
* Fix: variable products whose variations are all virtual or downloadable now show as Digital, not Physical.
* Subscription products made with YITH, SUMO, WP Swings or WebToffee subscriptions are now recognised as Subscriptions.
* New `lgpi_product_kind` filter to correct a product's kind.

= 1.1.0 =
* New: a detail screen for every page, post and product — visitors per day, sources, devices, sales and its SEO problem list.
* New: richer Coupons screen — new vs returning customers, top countries, discount % of sales, average order with vs without a coupon, and unused coupons.
* The visit counter also sends the visitor's time zone (for visits by country in add-ons) and notes checkout-page visits. Still no cookies and no personal data.
* New `lgpi_hit` action for add-ons.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
Detail screen for every page and product, and a much richer Coupons screen.

= 1.0.0 =
First release.
