=== Category Default Featured Image ===
Contributors: Qiong Wu
Tags: featured image, fallback, categories, thumbnail
Requires at least: 5.5
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Set a global default featured image and category-specific fallbacks with priority ordering.

== Description ==
This plugin adds a global default featured image and allows each category to define its own fallback image. When a post has multiple categories, the highest priority category fallback wins. If no category fallback applies, the global fallback is used.

== Installation ==
1. Upload the `category-default-featured-image` folder to the `/wp-content/plugins/` directory, or upload the zip via Plugins > Add New > Upload Plugin.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Set the global default image under Settings > Default Featured Image.
4. Set category-specific fallbacks and priorities under Posts > Categories.

== Frequently Asked Questions ==
= How does priority work? =
Each category has a numeric priority. Higher numbers take precedence. If priorities are equal, the category with the lowest term ID is used.

= Can I use this for custom post types? =
Yes. Use the `cdfi_supported_post_types` filter to add supported post types.

== Screenshots ==
1. Settings page for global fallback image.
2. Category edit screen for per-category fallback and priority.

== Changelog ==
= 1.0.0 =
* Initial release.
