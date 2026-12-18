=== Digital Credits Manager ===
Contributors: dcm
Tags: credits, customer-dashboard, service-orders, order-tracking
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 0.3.1
License: GPLv2 or later

A modular, closed-loop credit ledger and service ordering plugin for WordPress.

== Installation ==
1. Upload the ZIP through Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Open Digital Credits > Services and add services with credit prices.
4. Open Digital Credits > Credit adjustment to grant test credits to a WordPress user.
5. Create WordPress pages and add the shortcodes listed below.

== Shortcodes ==
[dcm_dashboard] - combined customer dashboard
[dcm_balance] - available credit balance
[dcm_services] - service catalogue
[dcm_cart] - cart
[dcm_checkout] - checkout
[dcm_transactions] - transaction history
[dcm_tracking] - customer order tracking

== 0.3.1 UI refresh ==
Refreshed WordPress admin screens with a dashboard overview, summary cards, quick actions, tab navigation, improved service management, credit adjustment and order-management layouts. Refreshed customer-facing cards, tables, buttons and responsive spacing.

== Current release scope ==
Implemented: database installation, append-only credit transaction records, administrator credit adjustments, service catalogue and pricing, customer cart, credit-based checkout, order item price snapshots, order status updates and tracking timeline.

Not included in this release: online payment gateway integrations, credit package purchase flow, coupons, automated refunds, downloadable invoices, advanced dashboard theme builder, customer profile editor, public REST API, and automated email notifications. Package table is reserved for the next release and is not yet managed through the UI.

== Important ==
This plugin is intended for closed-loop credits redeemable only for services supplied by the same website. Credits are not transferable and are not withdrawable. Obtain legal advice on applicable prepaid payment instrument and consumer laws before accepting payments.

This release is for controlled testing. Test on a staging site with backups. It has not been certified for production financial transactions. Verify database backup/restore, concurrency, checkout behavior, and your WordPress/PHP environment before launch.
