=== UA Commerce Kit (demo) ===
Tags: woocommerce, nova poshta, wayforpay, keycrm, ukraine
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later

Demo integration for Ukrainian WooCommerce stores: Nova Poshta warehouse delivery, WayForPay payments (sandbox) and optional KeyCRM order export.

== Description ==

* Shipping method "Nova Poshta — warehouse or parcel locker" with city and warehouse search at checkout (Nova Poshta API v2.0, transient cache; offline sample directory when no API key).
* Optional live delivery price (InternetDocument::getDocumentPrice), flat rate and "free from" threshold.
* WayForPay payment gateway (Purchase API): HMAC-MD5 signed form, signed serviceUrl callback, idempotent order status changes, amount/currency check. Test mode uses the public test merchant and adds a callback emulator.
* KeyCRM: paid orders are exported in the background with Action Scheduler (retries, dry-run mode, manual "Send to KeyCRM" order action).
* HPOS compatible. Classic (shortcode) checkout is required for the warehouse picker.
* Translation-ready, Ukrainian translation included.

This is a portfolio demo. Review the API field mapping against your own Nova Poshta / WayForPay / KeyCRM accounts before using it in production.

== Changelog ==

= 0.2.0 =
* WayForPay: one order reference per attempt, reused on reload / second tab; callbacks accepted for every reference issued to the order.
* WayForPay: admin notice while test mode is on; partial refunds only add a note; fees sent as lines.
* Nova Poshta: the server resolves city and warehouse names from the search results it served (hidden name fields are ignored); rate limit and 60-second circuit breaker for the search endpoints.
* "Simplify checkout" hides address fields only while Nova Poshta is selected; other methods still validate them.
* KeyCRM: shipping price and discount in the payload, no retries on 4xx, personal data masked in dry-run logs.
* Settings can be saved by Shop Managers; secrets are no longer printed back into the form.

= 0.1.0 =
* First public demo.
