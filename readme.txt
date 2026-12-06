=== OpenVault Ver Más ===
Contributors: openvault
Tags: elementor, read more, show more, collapse, wpml
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.5.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a "Read more" button after the first paragraph of Elementor widgets with the "more" class and hides the rest until clicked.

== Description ==

Long texts in Elementor make pages heavy to scan. Add the CSS class `more` to any
Elementor widget (Text Editor, Heading, Rich Text...) and this plugin shows only
the first paragraph, followed by a "Ver más..." button. Clicking it reveals the
rest of the text.

Features:

* Works with Elementor v3 and v4 widgets.
* Toggle mode (show more / show less) or expand-only mode.
* Configurable button texts, typography, text color and hover color.
* Optional highlighter-style underline with custom color or an Elementor Global Color.
* Button texts can be translated with WPML String Translation (domain `openvault-ver-mas`).
* Bundled translations: Catalan, German, English, French, Italian, Japanese, Dutch, Portuguese, Russian and Simplified Chinese.

All settings live in *Settings > OpenVault Ver Más*.

**[Try it live](https://openvault.pro/plugins/openvault-ver-mas?utm_source=wordpress.org&utm_medium=readme&utm_campaign=read-more#rm-demo)**: a text with several paragraphs and a single paragraph split with two line breaks.

== Installation ==

1. Upload the `openvault-ver-mas` folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate the plugin. Elementor must be active.
3. In Elementor, open a widget > **Advanced** > **CSS Classes** and add `more`.
   With Elementor v4 atomic elements, create a Global Class named `more` and apply it to a Paragraph (split at a blank line) or to a Flexbox / Div Block that holds several Paragraphs.
4. (Optional) Adjust texts and styles in *Settings > OpenVault Ver Más*.

== Frequently Asked Questions ==

= Which widgets can use it? =

Any Elementor widget whose content has more than one paragraph. The first paragraph stays visible.

= Does it send data anywhere? =

No. The plugin makes no external requests.

== Changelog ==

= 1.5.2 =
* Settings screen restyled to match the OpenVault suite.

= 1.5.1 =
* Elementor v4: paragraphs revealed inside a Flexbox or Div Block with the `more` Global Class keep the container gap.
* Tested with Elementor 4.3.

= 1.5.0 =
* Current release.
