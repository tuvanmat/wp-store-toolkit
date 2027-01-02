# Changelog

All notable changes to WP Store Toolkit are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- README "Requirements and compatibility" section: WordPress
  5.8+ (tested up to 7.2), PHP 7.4+, WooCommerce 7.1+ (tested up
  to 11.4), the HPOS and Cart/Checkout Blocks compatibility
  declaration, and how the plugin behaves without WooCommerce
  (settings under the Settings menu, Read More inactive, Quick
  Order shortcodes still working).
- WooCommerce compatibility declaration: the plugin header and
  `readme.txt` now carry "WC requires at least: 7.1" and
  "WC tested up to: 11.4", and the plugin declares compatibility
  with High-Performance Order Storage (`custom_order_tables`) and
  the Cart and Checkout blocks (`cart_checkout_blocks`) through
  `FeaturesUtil::declare_compatibility()` on
  `before_woocommerce_init`. No module reads or writes orders, the
  cart or the checkout, so neither feature can affect the plugin;
  the declaration stops WooCommerce from warning that the plugin
  is untested or incompatible when those features are enabled.
  WooCommerce 11.4 is backwards compatible and its developer
  changes (HPOS checks in Site Health, order webhooks, product
  CSV imports) do not touch the hooks this plugin uses.

- README FAQ / troubleshooting section covering the situations
  that come up in real setups: a Quick Order button hidden because
  no form ID is set (or because the page is Flatsome Quick View),
  an empty popup when the form shortcode template does not match
  the form plugin in use, a missing Read More toggle on short
  descriptions, site-wide asset scope for table-of-contents links
  on pages and posts, and the sticky header selector / scroll
  offset settings.

### Changed

- Compatibility verified against WordPress 7.2: the code uses none
  of the APIs removed or changed in that release (Interactivity API
  directive removals, the admin script/style concatenation loaders,
  REST revision meta, the cross-origin isolation helpers), so
  `readme.txt` now declares "Tested up to: 7.2". No code changes
  were needed.

## [1.0.0] - 2026-12-19

First public release. WP Store Toolkit collects small, single-purpose
WordPress and WooCommerce utilities as modules behind one settings
page; disabled modules are never loaded.

### Added

- Modular plugin framework: module registry
  (`wpst_register_modules` filter), a settings page under the
  WooCommerce menu (Settings menu fallback when WooCommerce is
  inactive) built on the WordPress Settings API, and a filterable
  settings capability (`wpst_settings_capability`, default
  `manage_options`).
- Read More module: collapses long and short WooCommerce product
  descriptions behind a toggle button. Collapse heights, toggle
  labels, asset scope (product pages only or site-wide), sticky
  header selector and scroll offset are settings; labels, selectors
  and offset reach the script through `wp_localize_script` and the
  `wpst_read_more_script_data` filter. Table-of-contents links into
  collapsed descriptions expand them first, heights are re-checked
  when lazy-loaded images finish or the content resizes, and colours
  are CSS variables.
- Quick Order module: a "Quick Order" button that opens a popup with
  an order form (WPForms by default; Contact Form 7 or Fluent Forms
  through the form shortcode setting). Form ID, form shortcode
  template, popup heading and button text are settings. The
  `[wpst_quick_order]` shortcode (legacy `[dathangnhanh]` still
  works) places the button, or it can be auto-injected after the
  add-to-cart button. Each distinct form on a page gets its own
  popup, assets load only where a button renders, and the button is
  hidden in Flatsome Quick View, in the admin and in AJAX requests.
- Accessibility in both modules: the popup is a modal dialog
  (`role="dialog"`, `aria-modal`) with Escape to close, focus
  management and body scroll lock; toggles are real buttons with
  `aria-expanded`; `prefers-reduced-motion` is respected.
- Internationalisation: every user-facing string uses the
  `wp-store-toolkit` text domain; `languages/` ships the `.pot`
  template and a complete Vietnamese translation (`.po`, the
  `.l10n.php` catalogue WordPress 6.5+ loads, and a `.mo` compiled
  into release zips).
- Development tooling: PHP lint and PHPCS (WordPress Coding
  Standards) in GitHub Actions on push and pull request, and a
  release workflow that builds the plugin zip from version tags.

[Unreleased]: https://github.com/tuvanmat/wp-store-toolkit/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/tuvanmat/wp-store-toolkit/releases/tag/v1.0.0
