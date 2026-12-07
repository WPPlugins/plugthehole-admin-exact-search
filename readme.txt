=== PlugTheHole Admin Exact Search ===
Contributors: plugthehole
Tags: admin search, title search, pages, search, custom post types
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find content in wp-admin with exact title matches first, followed by all other matching results. Supports pages, posts and custom post types.

== Description ==

PlugTheHole Admin Exact Search improves searching within WordPress administration list screens. An exact title match appears above partial title matches, without hiding the other results.

The plugin works on Pages by default. Administrators choose additional post types in Settings > PlugTheHole Admin Exact Search.

**Features**

* Put exact title matches first while keeping partial matches visible.
* Search titles only by default, reducing unnecessary content searches.
* Turn off title-only mode to include post excerpts and content.
* Optionally find items by slug or numeric post ID.
* Optionally rank titles starting with the search phrase above looser matches.
* Highlight exact matches and show an exact-match notice.
* Keep existing search preferences during normal deactivation.
* Choose whether to remove saved settings when deactivating from the Plugins screen.

This plugin changes searches only on the selected wp-admin content list screens. Front-end search, public search endpoints and database tables are not changed. No accounts, external service or tracking connection are required.

== Installation ==

1. In WordPress, open Plugins > Add New Plugin > Upload Plugin.
2. Select the PlugTheHole Admin Exact Search ZIP and install it.
3. Activate the plugin.
4. Open Settings > PlugTheHole Admin Exact Search and select the post types and options you prefer.
5. Search from Pages, Posts or another selected content list.

**Moving from Admin Exact Search 1.1.6**

Deactivate the former Admin Exact Search plugin before enabling this renamed plugin. Do not select its settings clean-up if you want to transfer preferences. On activation, PlugTheHole Admin Exact Search copies recognised settings from the former plugin. You may then remove the old plugin after confirming the new settings. The new plugin does not automatically deactivate the former one.

== Frequently Asked Questions ==

= Does an exact match hide partial title matches? =

No. Exact matches appear first, followed by all other matching titles. For example, a search for "account" returns a page titled "Account" plus titles such as "My account" and "Account details".

= Why are some matches missing? =

Check the selected post types and any WordPress list filters for status, author or date. In title-only mode, text found only in post content does not match. Disable title-only mode to include excerpts and content.

= Does this change the public website search? =

No. The plugin runs only in the selected wp-admin content list screens.

= Are slug and post ID matches included? =

Both options are available in the plugin settings and are disabled by default.

= What happens when I deactivate the plugin? =

When deactivating from the WordPress Plugins screen, a confirmation asks whether to delete saved settings. Cancel keeps them; OK removes them. Deleting the plugin through WordPress removes its own saved option.

= Does the plugin collect personal data or send information elsewhere? =

No. Searches run through the site's WordPress database. The plugin does not send search terms or content to any external service.

== Changelog ==

= 1.2.0 =
* Renamed the plugin to PlugTheHole Admin Exact Search with a matching unique slug, class, settings keys, scripts, styles and text domain.
* Preserved exact matches first with all partial matches retained.
* Corrected title-only mode so disabling it also searches excerpts and content.
* Added migration of settings from the earlier Admin Exact Search releases without deleting the old saved values.
* Added real Dutch, German, French and Spanish translations.
* Updated WordPress.org submission documentation and branding.

= 1.1.6 =
* Addressed prepared SQL interpolation warnings while retaining exact-first and partial results.

= 1.1.5 =
* Restored partial matches that a previous strict search revision had hidden.

= 1.1.4 =
* Refined exact-match query logic. Superseded by the corrected matching behaviour in 1.1.5.

= 1.1.3 =
* Corrected translation domain and WordPress.org readme issues.
* Replaced an earlier direct database exact-match probe.

= 1.1.2 =
* Improved deactivation confirmation text and internal naming consistency.

= 1.1.1 =
* Improved cleanup confirmation nonce handling.

= 1.1.0 =
* Initial Admin Exact Search series with title ranking and optional post type support.

== Upgrade Notice ==

= 1.2.0 =
New plugin slug: plugthehole-admin-exact-search. Deactivate the earlier Admin Exact Search plugin first, keeping its settings, then activate this renamed version to transfer settings.
