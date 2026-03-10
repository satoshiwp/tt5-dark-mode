=== TT5 Dark Mode ===
Contributors: SatoshiWP
Tags: dark mode, twenty twenty-five, accessibility, block theme, gutenberg
Requires at least: 6.7
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add dark / light mode switching to Twenty Twenty-Five — plus global focus fixes, shadow presets, and link hover customization. Gutenberg-native, zero dependencies.

== Description ==

**TT5 Dark Mode** is a companion plugin for the WordPress [Twenty Twenty-Five](https://wordpress.org/themes/twentytwentyfive/) (TT5) theme. It provides a complete dark / light mode system while also fixing several design gaps in the stock theme.

= Why this plugin? =

Twenty Twenty-Five ships with beautiful style variations, but it lacks a few things out of the box:

1. **No dark mode toggle** — Visitors cannot switch between dark and light palettes.
2. **Crude focus outlines** — TT5's global `:focus` rule has no color, no offset, and no `:focus-visible` distinction.
3. **Broken shadow reference** — The "Noon" style variation references `var:preset|shadow|natural` but never defines it, so buttons lose their shadow.
4. **Minimal link hover** — On hover, links only change to a dotted underline. No color shift, no animation.

TT5 Dark Mode addresses all four issues through a single, tabbed settings panel.

= Core Features =

**Dark / Light Mode Switching**

* Two-state toggle (Dark ↔ Light) by default.
* Optional three-state cycle (Auto → Dark → Light) honoring the visitor's `prefers-color-scheme` setting.
* Four dark palettes sourced from official TT5 style variations: Evening, Twilight, Midnight, Sunrise.
* Smart detection — if the active style variation is already dark-based, the plugin automatically inverts its logic and provides a *light* mode switch instead.
* Zero FOUC (Flash of Unstyled Content) — an inline `<head>` script reads the user's preference cookie before the browser's first paint.
* Cookie-based persistence (`tt5dm_pref`), SameSite=Lax, HTTPS-only when available.

**Gutenberg Blocks**

* **Dark Mode Toggle** — A fully styleable button block (`pill`, `icon-only`, or `switch` variant). Place it in your header template, sidebar, or anywhere on the page via the Site Editor.
* **Mode-Aware Content** — A container block that shows its inner content only when a specific mode (dark or light) is active. Great for mode-specific hero sections, logos, or messages.
* Three ready-to-use block patterns: *Header with Toggle*, *Mode-Aware Hero Section*, *Mode-Aware Logo*.

**Global Focus & Outline System**

* Replace TT5's crude `:focus` rule with a proper `:focus-visible` system.
* Customizable outline color, width (1–5 px), style (solid / dashed / dotted), and offset.
* Element-level overrides for buttons, form inputs, and navigation links.
* Separate focus outline color for dark mode backgrounds.
* Option to disable all focus outlines (not recommended for accessibility).

**Box Shadow Presets**

* Define `Natural`, `Soft`, and `Hard` shadow values that appear in the Gutenberg editor's built-in Shadow picker.
* Fixes the broken `var:preset|shadow|natural` reference in the Noon style variation.
* Dark mode shadow adjustment: Inherit (same shadows), Darken (deeper opacity), or Glow (subtle white light).

**Link & Hover Customization**

* Link hover color.
* Hover underline style (solid / dashed / dotted / none).
* Transition duration (0–1000 ms) for smooth hover animations.
* Button hover opacity via `color-mix()` percentage.

**Custom CSS**

* Inject arbitrary CSS in the Advanced tab. Use `html.tt5-dark-mode` and `html.tt5-light-mode` selectors for mode-specific rules.

= Technical Highlights =

* **Zero dependencies** — No jQuery, no external frameworks, no build step.
* **Lightweight** — Under 8 KB total (all files combined).
* **Inline CSS only** — All generated styles are inline; no extra HTTP requests.
* **WordPress Coding Standards** — Clean, well-documented PHP with full i18n support.
* **Developer hooks** — `tt5dm_dark_palette` filter for programmatic palette customization; CSS custom properties (`--tt5c-focus-*`, `--tt5dm-focus-*`) for theme integration.

= Minimum Requirements =

* WordPress 6.7+
* PHP 7.4+
* Twenty Twenty-Five theme (or a child theme of TT5)

== Installation ==

1. Upload the `tt5-dark-mode` folder to `/wp-content/plugins/`, or install directly from the WordPress plugin directory.
2. Activate the plugin through **Plugins → Installed Plugins**.
3. Navigate to **Settings → TT5 Dark Mode** to configure palettes, focus styles, shadows, and link hover effects.
4. Open the **Site Editor** (Appearance → Editor), edit your header template, and insert the **Dark Mode Toggle** block.

== Frequently Asked Questions ==

= Does this plugin work with themes other than Twenty Twenty-Five? =

No. TT5 Dark Mode is purpose-built for Twenty Twenty-Five and relies on its CSS custom properties and theme.json structure. It will display an admin notice and deactivate its features if another theme is active.

= What happens if my TT5 style variation is already dark? =

The plugin detects the base color of the active style variation. If it's already dark (e.g., "Evening" or "Midnight"), the toggle button is automatically labeled "Light mode" and switches to the default TT5 light palette instead.

= How does the "Auto" mode work? =

When enabled in **Settings → TT5 Dark Mode → Auto Mode**, the toggle cycles through three states: Auto → Dark → Light. In "Auto" mode, the plugin follows the visitor's OS-level dark mode preference (`prefers-color-scheme: dark`) and updates in real time if the preference changes.

= Is the cookie GDPR-compliant? =

The plugin stores a single functional cookie (`tt5dm_pref`) to remember the visitor's display preference. Functional cookies for accessibility / preference purposes are generally exempt from GDPR consent requirements per Recital 30 and ICO guidance.

= How do shadow presets work? =

The plugin injects shadow values into the theme.json data via WordPress's `wp_theme_json_data_theme` filter. This makes them automatically available in the Gutenberg editor's Shadow picker for any block that supports box-shadow.

= Can I set different focus outline colors for dark and light mode? =

Yes. In the **Focus & Outline** tab, uncheck "Use same color as light mode" under the Dark Mode Focus section, then specify a separate outline color.

= What is the focus cascade order? =

The toggle block's focus outline uses three levels of CSS custom properties:

1. `--tt5dm-focus-*` (toggle-specific, highest priority)
2. `--tt5c-focus-*` (global plugin settings)
3. Hard-coded CSS defaults (2px solid currentColor, 2px offset)

Global settings apply site-wide; the toggle can be independently overridden.

= Does this work with child themes? =

Yes, as long as the child theme is based on Twenty Twenty-Five and preserves its CSS custom properties.

= How do I style content differently per mode? =

Use the **Mode-Aware Content** block or write custom CSS with these selectors:

`html.tt5-dark-mode .my-element { /* dark styles */ }`
`html.tt5-light-mode .my-element { /* light styles */ }`

== Screenshots ==

1. Settings page — Dark Mode tab with palette selection and color swatches.
2. Settings page — Focus & Outline tab with global and element-level controls.
3. Settings page — Box Shadow tab with preset definitions and live preview.
4. Settings page — Links & Hover tab with transition and underline options.
5. Frontend — Dark mode active with the Evening palette.
6. Site Editor — Toggle block with variant selector and live preview.

== Changelog ==

= 1.0.0 =
* Initial public release.
* Dark / light mode switching with four official TT5 dark palettes.
* Two-state (Dark ↔ Light) and optional three-state (Auto → Dark → Light) cycling.
* Zero-FOUC inline script with cookie persistence.
* "Dark Mode Toggle" Gutenberg block (pill, icon-only, switch variants).
* "Mode-Aware Content" Gutenberg block for conditional visibility.
* Three block patterns: Header with Toggle, Mode-Aware Hero, Mode-Aware Logo.
* Global Focus & Outline system with `:focus-visible` support.
* Element-level focus overrides for buttons, inputs, and navigation.
* Dark mode-specific focus outline color.
* Box shadow presets (Natural, Soft, Hard) injected into theme.json.
* Dark mode shadow adjustment (Inherit / Darken / Glow).
* Link hover customization: color, underline style, transition, button opacity.
* Custom CSS injection with mode-specific selectors.
* Tabbed settings interface with live shadow preview and color swatches.
* Smart base-color detection for dark style variations.
* Full i18n support (text domain: `tt5-dark-mode`).

== Upgrade Notice ==

= 1.0.0 =
Initial release — install to add dark mode and customization to Twenty Twenty-Five.
