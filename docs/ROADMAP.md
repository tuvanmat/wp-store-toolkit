# Roadmap

WP Store Toolkit was built in small, regular steps over 13 weeks,
finishing with the v1.0.0 release on 19 December 2026. Each module
was ported from a small production plugin, rewritten to the
toolkit's standards (English first, Settings API, capability
checks, nonces, escaped output, sanitised input) before it landed.
Commits are small and follow the Conventional Commits style.

## Weeks 1–4 — Framework and the Read More module

- **Week 1** — Public repository, GPL-2.0 license, English README,
  plugin bootstrap and `includes/class-plugin.php` (singleton).
- **Week 2** — Settings page via the WordPress Settings API, under
  the WooCommerce menu (with a fallback when WooCommerce is
  inactive), with per-module enable/disable checkboxes.
- **Week 3** — Module: Read More for Product Descriptions. Collapse
  heights (250px long / 120px short) and toggle labels move from
  hardcoded values into settings; new setting for asset scope
  (product pages only, or site-wide for sticky TOC compatibility).
- **Week 4** — Read More front-end fixes: consistent expanded state
  classes, no fixed pixel height after expansion, safe anchor lookup
  for UTF-8 heading ids, `window.scrollY`, colours as CSS variables.

## Weeks 5–8 — Quick Order module and mobile polish

- **Week 5** — Module: Quick Order Popup. No global state, Flatsome
  Quick View exclusion kept, legacy `[dathangnhanh]` shortcode kept
  working next to the new `[wpst_quick_order]` shortcode; default
  form ID, heading and button label become settings.
- **Week 6** — Assets load only on pages that actually render the
  quick order button; multiple distinct popups per page; custom form
  shortcodes (WPForms, Contact Form 7, Fluent Forms).
- **Week 7** — Popup transition fix (visibility/opacity instead of
  `display` toggling), dead code removal, colours as CSS variables,
  fewer `!important` rules.
- **Week 8** — Mobile and accessibility pass for both modules:
  scrollable popup content, close button kept in viewport, body
  scroll lock, Escape to close, semantic `<button>` triggers,
  `aria-expanded`, `role="dialog"`, `aria-modal`,
  `prefers-reduced-motion` support.

## Weeks 9–13 — Extensions, standards, v1.0.0

- **Week 9** — Optional auto-injected Quick Order button via
  WooCommerce single-product hooks; Read More passes labels,
  selectors and offsets to its script via `wp_localize_script()`
  instead of hardcoded selectors.
- **Week 10** — Read More height recalculation when lazy-loaded
  images finish or the viewport resizes (ResizeObserver).
- **Week 11** — Internationalisation audit, translation template
  (.pot) and Vietnamese translation (.po/.mo).
- **Week 12** — GitHub Actions: PHP syntax check and PHPCS
  (WordPress Coding Standards) on every push and pull request;
  release .zip build on version tags.
- **Week 13** — Complete README (installation, shortcode and hook
  reference, CSS variables), CHANGELOG.md, tagged release **v1.0.0**.

## Maintenance after v1.0.0

With the initial 13-week plan complete, the toolkit moves to steady
maintenance in small, single-purpose steps rather than weekly
feature work:

- **Compatibility first.** Each new WordPress or WooCommerce release
  is checked against the APIs, hooks and markup the modules actually
  use. The "Tested up to" version in `readme.txt` is only raised
  after that audit, and the audit is recorded in the changelog — it
  is never bumped on assumption.
- **Fixes from real use.** Bugs and rough edges found while running
  the modules get small, focused fixes (one concern per commit or
  pull request), with PHP syntax checks and PHPCS (WordPress Coding
  Standards) kept green.
- **Documentation from real situations.** The README grows a
  FAQ/troubleshooting section drawn from actual setup questions —
  for example why the quick order button stays hidden until a form
  ID is set, or when Read More assets need the site-wide scope.
- **Translations kept in step.** When user-facing strings change,
  the translation template (`.pot`) is refreshed and the Vietnamese
  translation (`.po`, plus the `.l10n.php` catalogue current
  WordPress loads) is updated and checked in the same step.
- **New modules only for a real need.** A module is added when a
  concrete, recurring problem appears — not to fill a schedule. It
  follows the same pattern as the existing modules: disabled until
  enabled in settings, no assets loaded on pages that do not use it,
  English strings with the `wp-store-toolkit` text domain.
- **Releases as they ship.** Fixes go out as patch releases and new
  settings or modules as minor releases. Each release bumps the
  plugin header, `WPST_VERSION` and the `readme.txt` stable tag
  together, moves the changelog's Unreleased notes under the new
  version, and is tagged with the plugin zip attached.
