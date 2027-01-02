# WP Store Toolkit

A lightweight, modular toolkit for WordPress and WooCommerce stores.

WP Store Toolkit collects the small, single-purpose utilities that a
store usually ends up installing as separate plugins — and puts them
behind one settings page. Every utility is a **module**: enable only
the ones you need, and disabled modules are never loaded at all.

## Why this exists

This project started as a set of small, single-purpose plugins, each
solving exactly one problem. Together they meant several plugins to
update, several settings screens, and several slightly different code
styles. WP Store Toolkit is the clean-room rewrite of those utilities
as modules of a single, well-structured plugin — developed in the
open, in English first, with Vietnamese translations included. It is
free and open-source software, released under the GPL (see
[License](#license)); there is no paid version.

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
    --wpst-quick-order-pulse-fade-color: rgba(35, 100, 12, 0);
    --wpst-quick-order-fade-duration: 0.3s;
}
```

The Read More module exposes two variables of its own:

```css
:root {
    --wpst-read-more-fade-color: #fff;
    --wpst-read-more-link-color: #23640c;
}
```

## Shortcodes

Both shortcodes belong to the Quick Order module and render the same
button; they do nothing while the module is disabled.

| Shortcode | Purpose |
| --- | --- |
| `[wpst_quick_order]` | Places a Quick Order button |
| `[dathangnhanh]` | Legacy name for the same button, kept so existing content keeps working |

Both accept the same optional attributes, which override the module
settings for that one button:

| Attribute | Default | Meaning |
| --- | --- | --- |
| `form_id` | Order form ID setting | ID of the form shown in the popup; with no form ID anywhere, nothing renders |
| `form_shortcode` | Form shortcode setting | Shortcode template used to render the form; `%d` is replaced with the form ID |
| `button_text` | Button text setting | Label shown on the button |

Example — a second button opening a different form:

```
[wpst_quick_order form_id="123" button_text="Order now"]
```

## Hooks and filters

| Hook | Type | Purpose |
| --- | --- | --- |
| `wpst_register_modules` | Filter | Receives and returns the array of registered module instances (`WPST_Module[]`); append your own module to add it to the settings page |
| `wpst_settings_capability` | Filter | Capability required to view and save the settings page (default `manage_options`) |
| `wpst_read_more_script_data` | Filter | Data passed to the Read More script as the `wpstReadMore` object: `stickyHeaderSelector`, `scrollOffset`, `expandLabel`, `collapseLabel`, `tocLinkSelector`, `tocStickyBarSelector`, `tocCloseIconSelector`, `tocOpenIconSelector`, `longDescriptionSelector`. The table-of-contents selectors default to EZ TOC; change them here for another TOC plugin |

The Quick Order module also hooks the standard WooCommerce action
`woocommerce_after_add_to_cart_button` when its auto-inject setting
is on.

## CSS variables

Every colour and the popup animation duration can be overridden
from a theme or a custom CSS snippet; no `!important` is needed.

| Variable | Default | Used for |
| --- | --- | --- |
| `--wpst-read-more-fade-color` | `#fff` | Fade gradient at the bottom of a collapsed description |
| `--wpst-read-more-link-color` | `#23640c` | Read More toggle text |
| `--wpst-quick-order-overlay-color` | `rgba(0, 0, 0, 0.6)` | Popup backdrop |
| `--wpst-quick-order-panel-bg` | `#bcd8e5` | Popup panel background |
| `--wpst-quick-order-accent-color` | `#1544a9` | Popup heading, button and submit button |
| `--wpst-quick-order-accent-hover-color` | `#0d2d70` | Submit button on hover |
| `--wpst-quick-order-close-bg` | `#fff` | Popup close button background |
| `--wpst-quick-order-close-color` | `#333` | Popup close button icon |
| `--wpst-quick-order-pulse-color` | `rgba(35, 100, 12, 0.7)` | Quick Order button pulse ring |
| `--wpst-quick-order-pulse-fade-color` | `rgba(35, 100, 12, 0)` | Pulse ring at the end of its animation |
| `--wpst-quick-order-fade-duration` | `0.3s` | Popup fade in/out duration |

## Requirements and compatibility

| Component | Minimum | Tested up to |
| --- | --- | --- |
| WordPress | 5.8 | 7.2 |
| PHP | 7.4 | — |
| WooCommerce | 7.1 | 11.4 |

WooCommerce is optional. The plugin also runs without it: the
settings page then sits under **Settings → Store Toolkit** instead
of **WooCommerce → Store Toolkit**, the Read More module stays
inactive (its filters target WooCommerce product output), and the
Quick Order shortcodes still render their button and popup — only
the auto-inject option needs WooCommerce product pages.

With WooCommerce active, the plugin declares compatibility with
High-Performance Order Storage (HPOS, `custom_order_tables`) and
the Cart and Checkout blocks (`cart_checkout_blocks`) through
`FeaturesUtil::declare_compatibility()`. No module reads or writes
orders, the cart or the checkout, so enabling those features does
not affect the plugin, and WooCommerce does not warn that it is
untested or incompatible.

## Installation

From a release zip (recommended):

1. Download `wp-store-toolkit-vX.Y.Z.zip` from the
   [releases page](https://github.com/tuvanmat/wp-store-toolkit/releases).
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, choose
   the zip and install it.
3. Activate **WP Store Toolkit**, then go to
   **WooCommerce → Store Toolkit** (or **Settings → Store Toolkit**
   if WooCommerce is not active) and enable the modules you want.

Manually: clone or download this repository into
`wp-content/plugins/wp-store-toolkit`, then activate it as above.
Note that a plain repository copy has no compiled `.mo` translation
file; WordPress 6.5 and later loads the bundled `.l10n.php`
catalogue instead, and older versions can compile one with
`wp i18n make-mo` (see Development below).

## FAQ / troubleshooting

**The Quick Order button does not appear.**
Check that the Quick Order module is enabled and an **Order form
ID** is set: with no form ID (0 or empty) the shortcode deliberately
renders nothing, so a half-configured module never shows visitors a
button that opens an empty popup. A per-button `form_id` attribute
works instead of the setting. The button is also hidden in the
admin, in AJAX responses and in Flatsome Quick View (URLs carrying
`?ux_qv`), so test on the normal product page, not in Quick View.

**The button appears, but the popup form is empty.**
The form itself is rendered by your form plugin, not by this
toolkit. Make sure that plugin is active, the form ID exists, and
the **Form shortcode** template matches the plugin and contains the
`%d` placeholder for the ID — for example
`[contact-form-7 id="%d" title="Order form"]`. A template without
`%d` falls back to the WPForms default, which renders nothing when
WPForms is not the plugin in use.

**A description shows no "Read more" toggle.**
That is expected when the description is shorter than the configured
collapsed height (250px for the long description, 120px for the
short one by default): there is nothing to expand. Lower the height
in the module settings if you want shorter descriptions to collapse
too. The height is re-checked as lazy-loaded images arrive and on
window resize, so a toggle can also appear a moment after the page
loads once the real height is known.

**Table-of-contents links do not expand collapsed descriptions on
pages and posts.**
By default the Read More CSS and JavaScript load on product pages
only. When a sticky table of contents must reach headings inside
collapsed content on regular pages and posts, set **Asset scope** to
the entire site in the module settings. If you use a table-of-
contents plugin other than EZ TOC, point its selectors at your
plugin with the `wpst_read_more_script_data` filter (see
[Hooks and filters](#hooks-and-filters)).

**After a table-of-contents jump, the heading hides under the
sticky header.**
The script subtracts the sticky header's height from the scroll
position, but it has to find the header first: check the **Sticky
header selector** setting matches your theme (default
`#header.is-sticky`; leave it empty when the theme has no sticky
header), and raise the **Scroll offset** if a small gap is still
missing.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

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
