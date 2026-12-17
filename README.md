# WP Store Toolkit

A lightweight, modular toolkit for WordPress and WooCommerce stores.

WP Store Toolkit collects the small, single-purpose utilities that a
store usually ends up installing as separate plugins — and puts them
behind one settings page. Every utility is a **module**: enable only
the ones you need, and disabled modules are never loaded at all.

## Why this exists

This project started as a set of small private plugins written for
real WooCommerce stores (Flatsome-based shops running WPForms). Each
one solved exactly one problem, but together they meant several
plugins to update, several settings screens, and several slightly
different code styles. WP Store Toolkit is the clean-room rewrite of
those utilities as modules of a single, well-structured plugin —
developed in the open, in English first, with Vietnamese translations
included.

## Modules

| Module | Status | What it does |
| --- | --- | --- |
| Read More for Product Descriptions | Available | Collapses long WooCommerce product descriptions behind a "Read more" toggle, with table-of-contents (EZ TOC) compatibility |
| Quick Order Popup | Available | A "Quick order" button that opens a popup with an order form (WPForms, Contact Form 7 or Fluent Forms); Flatsome Quick View aware |

More modules are added one at a time. See
[docs/ROADMAP.md](docs/ROADMAP.md) for the current plan.

## Read More module settings

Once enabled, the Read More module adds its own section to the
settings page:

- **Long description height** (default 250px) — collapsed height of
  the full product description.
- **Short description height** (default 120px) — collapsed height of
  the short product description.
- **Expand / Collapse label** — text of the toggle while the
  description is collapsed or expanded.
- **Asset scope** — load the module's CSS and JavaScript on product
  pages only, or on the entire site when a sticky table of contents
  must reach headings inside collapsed descriptions on pages and
  posts.
- **Sticky header selector** (default `#header.is-sticky`) — CSS
  selector of the sticky header; its height is subtracted from
  scroll positions so expanded content is not hidden underneath it.
  Leave it empty when the theme has no sticky header.
- **Scroll offset** (default 20px) — extra space between the
  scrolled-to heading and the top of the viewport.

Descriptions shorter than the configured height show no toggle.
The height is re-checked when images inside the description finish
loading, when the content changes size, and on window resize, so
lazy-loaded images cannot leave a long description without its
toggle (or a short one with a toggle it no longer needs).
The toggle is a real `<button>` with `aria-expanded`, and the
smooth scrolling after collapsing (or after a table-of-contents
jump) is disabled when the visitor prefers reduced motion.
The labels, selectors and scroll offset are passed to the script
with `wp_localize_script` (object `wpstReadMore`); the
table-of-contents selectors default to EZ TOC and can be changed
for another TOC plugin with the `wpst_read_more_script_data`
filter, so no theme- or plugin-specific selector is hardcoded in
the JavaScript.

## Quick Order module settings

Once enabled, the Quick Order module adds its own section to the
settings page:

- **Order form ID** (required) — ID of the order form shown
  in the popup. Without a form ID the shortcode renders nothing.
- **Form shortcode** (default `[wpforms id="%d" title="false"
  description="false"]`) — shortcode used to render the order
  form; `%d` is replaced with the form ID. Switch the template to
  use another form plugin, for example `[contact-form-7 id="%d"
  title="Order form"]` for Contact Form 7 or `[fluentform
  id="%d"]` for Fluent Forms.
- **Popup heading** (default "Quick Order") — heading shown at the
  top of the popup.
- **Button text** (default "Quick Order") — default text of the
  button; it can be overridden per shortcode with the `button_text`
  attribute.
- **Auto-inject button** (off by default) — when enabled, the button
  is added automatically on single product pages, right after the
  add-to-cart button, with the configured form and texts.

Place the button with the `[wpst_quick_order]` shortcode (the legacy
`[dathangnhanh]` shortcode still works), or enable auto-inject and
let the module place it after the add-to-cart button itself. The form ID and the form
shortcode template can also be overridden per shortcode with the
`form_id` and `form_shortcode` attributes. Each distinct form used
on a page gets its own popup in the footer, and buttons for the
same form share one popup. The module's CSS and JavaScript are only
loaded on pages where a button actually renders. The button is hidden
in Flatsome Quick View, in the admin and in AJAX requests.

The popup is an accessible dialog (`role="dialog"`,
`aria-modal`): it closes with the Escape key, focus moves into
the popup on open and back to the button on close, the page
behind it does not scroll while it is open, and a long form
scrolls inside the panel so the close button stays in view.
Animations are disabled when the visitor prefers reduced motion.

The popup colours can be restyled from a theme or a custom CSS
snippet by overriding its CSS variables, for example:

```css
:root {
    --wpst-quick-order-overlay-color: rgba(0, 0, 0, 0.6);
    --wpst-quick-order-panel-bg: #bcd8e5;
    --wpst-quick-order-accent-color: #1544a9;
    --wpst-quick-order-accent-hover-color: #0d2d70;
    --wpst-quick-order-close-bg: #fff;
    --wpst-quick-order-close-color: #333;
    --wpst-quick-order-pulse-color: rgba(35, 100, 12, 0.7);
    --wpst-quick-order-fade-duration: 0.3s;
}
```

## Installation

1. Download the latest release (or clone this repository) into
   `wp-content/plugins/wp-store-toolkit`.
2. Activate **WP Store Toolkit** in WordPress → Plugins.
3. Go to **WooCommerce → Store Toolkit** (or **Settings → Store Toolkit**
   if WooCommerce is not active) and enable the modules you want.

## Requirements

- WordPress 5.8 or later
- PHP 7.4 or later
- WooCommerce is required only by the WooCommerce-specific modules;
  each such module checks for it and stays inactive without it.

## Development

- All code, comments, commit messages and documentation are in
  English. Translations live in `languages/`: the template
  (`wp-store-toolkit.pot`), the Vietnamese source
  (`wp-store-toolkit-vi.po`) and its compiled PHP catalogue
  (`wp-store-toolkit-vi.l10n.php`, loaded by WordPress 6.5 and
  later). For older WordPress versions, compile the `.po` file to
  a `.mo` file next to it, for example with
  `wp i18n make-mo languages/wp-store-toolkit-vi.po languages/`.
- Code follows the WordPress Coding Standards. GitHub Actions runs
  a PHP lint (PHP 7.4, 8.1 and 8.3) and PHPCS with the WordPress
  standard on every push to `main` and every pull request. To run
  the same checks locally: `composer install`, then
  `composer lint` and `composer phpcs`.
- Releases are built from version tags (`vX.Y.Z`, matching the
  version in the plugin header): the release workflow compiles the
  Vietnamese `.po` file to a `.mo` file, packages the plugin as
  `wp-store-toolkit-vX.Y.Z.zip` and publishes it as a GitHub
  release.
- Contributions are welcome — see [CONTRIBUTING.md](CONTRIBUTING.md).

## License

WP Store Toolkit is free software, licensed under the GNU General
Public License v2 or later — see [LICENSE](LICENSE). This is the
standard license for WordPress plugins and is fully compatible with
WordPress and WooCommerce.
