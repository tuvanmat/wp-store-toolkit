=== WP Store Toolkit ===
Contributors: tuvanmat
Tags: woocommerce, toolkit, modules, store, utilities
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 7.1
WC tested up to: 11.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight, modular toolkit for WordPress and WooCommerce stores. Enable only the small utilities you need.

== Description ==

WP Store Toolkit collects small, single-purpose store utilities into
one plugin. Every utility is a module that can be enabled or disabled
from the toolkit settings page — under WooCommerce → Store Toolkit
when WooCommerce is active, or under Settings → Store Toolkit
otherwise; disabled modules are never loaded.

The module list is growing one module at a time — see the project
roadmap on GitHub for what is available and what is planned.

The first module, Read More for Product Descriptions, collapses long
and short product descriptions behind a "Read more" toggle (heights,
labels and asset scope are configurable in the settings).

The second module, Quick Order Popup, adds a "Quick Order" button
that opens a popup with an order form (WPForms by default;
Contact Form 7 or Fluent Forms via the form shortcode setting;
form ID, popup heading and button text are configurable in the
settings; use the [wpst_quick_order] shortcode, the legacy
[dathangnhanh] shortcode still works). Each distinct form used on
a page gets its own popup, and the module's assets only load on
pages where a button renders.

== Installation ==

1. Upload the `wp-store-toolkit` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to WooCommerce → Store Toolkit (or Settings → Store Toolkit
   if WooCommerce is not active) and enable the modules you want.

== Changelog ==

= 1.0.0 =
* Initial release: plugin framework, module system and settings page.
* Read More module: collapsible product descriptions with configurable heights, toggle labels and asset scope; sticky header selector and scroll offset are settings, and labels, selectors and offset are passed to the script with wp_localize_script (table-of-contents selectors filterable via wpst_read_more_script_data).
* Quick Order module: "Quick Order" button opening a popup with an order form; form ID, form shortcode template (WPForms by default, Contact Form 7 / Fluent Forms supported), popup heading and button text are settings; legacy [dathangnhanh] and new [wpst_quick_order] shortcodes; one popup per distinct form, assets load only when a button renders; the button can also be auto-injected after the add-to-cart button (setting, off by default). Popup colours are CSS variables (--wpst-quick-order-*) and the popup fades in/out with visibility/opacity instead of a display toggle.
* Internationalisation: every user-facing string is translatable with the wp-store-toolkit text domain (including module titles and descriptions); languages/ ships the .pot template and a complete Vietnamese translation (.po plus the .l10n.php catalogue WordPress 6.5+ loads).
* Accessibility (both modules): the popup is a dialog (role="dialog", aria-modal) with Escape to close, focus return and body scroll lock, and its panel scrolls internally so the close button stays in view on small screens; the Read More toggle is a <button> with aria-expanded; both modules respect prefers-reduced-motion.
