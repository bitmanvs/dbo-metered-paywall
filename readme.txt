=== Metered Paywall ===
Contributors: yourteam
Tags: paywall, metered, subscription, news, membership
Requires at least: 5.0
Tested up to: 6.5
Stable tag: 1.0.0
License: GPLv2 or later

== Description ==
A professional metered paywall plugin for WordPress, inspired by Leaky Paywall. Supports:
- Metered access for anonymous and logged-in users
- Separate free article limits for each user type
- Rolling Z-day metering window
- Admin-configurable free view and character limits
- Exclusion of specific pages, bots, and whitelisted users
- User/device tracking and article view history
- Admin UI for settings, user history, and filtering
- WP-Cron-based automated resets
- Simple subscribe/paywall UI (mock payment)
- Clean uninstall with database cleanup

== Installation ==
1. Upload the plugin to your `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Configure settings via the Metered Paywall menu in the admin dashboard.

== Frequently Asked Questions ==
= Can I set different free article limits for logged-in and anonymous users? =
Yes, you can set separate limits for each user type in the settings.

= Does the plugin support rolling metering periods? =
Yes, the metering period resets on a rolling basis per user/device.

= How are bots and excluded users handled? =
Bots are automatically detected and excluded. Admins can whitelist users.

== Changelog ==
= 1.0.0 =
* Initial release.
