=== OpenVault Read More ===
Contributors: openvault
Tags: read more, show more, collapse, elementor, gutenberg
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

First paragraph of long texts plus a "Read more" button for the rest. Elementor, block editor, WPBakery, Beaver Builder or any HTML.

== Description ==

Long texts make pages heavy to scan. Add the CSS class `more` to a text and this
plugin shows only the first paragraph, followed by a "Read more..." button.
Clicking it reveals the rest of the text.

It is not tied to a page builder: it works on any element with the `more` class,
whatever made it.

Features:

* Works with Elementor (v3 widgets and v4 atomic elements), the block editor, WPBakery Page Builder, Beaver Builder and plain HTML.
* Choose what stays visible: the first paragraphs (1 by default) or a number of lines, cut with "…" right before the button.
* Change it per element with the class `ovm-paragraphs-2` or `ovm-lines-3` next to `more`, or from the Elementor Text Editor panel.
* Toggle mode (read more / read less) or expand-only mode.
* Configurable button texts, typography, text color and hover color.
* Optional highlighter-style underline with a custom color, or an Elementor Global Color when Elementor is active.
* Optional fade-in when the text expands.
* No layout jump on load: the text is pre-collapsed with CSS until the script splits it. Without JavaScript the full text is shown.
* Button texts can be translated with WPML String Translation (domain `openvault-read-more`).
* Light: no jQuery, under 5 KB of JavaScript, loaded only on the front end.

All settings live in *Settings > OpenVault Read More*.

**[Try it live](https://openvault.pro/plugins/openvault-ver-mas?utm_source=wordpress.org&utm_medium=readme&utm_campaign=read-more#rm-demo)**: a text with several paragraphs and a single paragraph split with two line breaks.

== Installation ==

1. Install the plugin from *Plugins > Add New* and activate it.
2. Add the CSS class `more` to the text:
   * **Block editor**: select a Group that holds several Paragraphs (or a single Paragraph split with two line breaks) > **Advanced** > **Additional CSS class(es)**.
   * **Elementor**: in the Text Editor widget, turn on **Read more button** (Content tab) and, if you want, pick paragraphs or lines and how many. In any other widget, **Advanced** > **CSS Classes** > `more`. With Elementor v4 atomic elements, create a Global Class named `more` and apply it to a Paragraph (split at a blank line) or to a Flexbox / Div Block that holds several Paragraphs.
   * **WPBakery**: Text Block > **Extra class name**.
   * **Beaver Builder**: Text Editor module > **Advanced** > **Class**.
   * **HTML**: `<div class="more"><p>...</p><p>...</p></div>`.
3. (Optional) Adjust texts and styles in *Settings > OpenVault Read More*.

== Frequently Asked Questions ==

= Which elements can use it? =

Any element whose content has more than one paragraph, or a single paragraph split with two line breaks. The first paragraph stays visible.

= How do I show more than one paragraph, or a few lines? =

In *Settings > OpenVault Read More* > **What stays visible**, pick Paragraphs or Lines and the number. For a single element, add the class `ovm-paragraphs-2` (two paragraphs) or `ovm-lines-3` (three lines) next to `more`. In lines mode the text is cut at a word, ends in "…" and is followed by the button; it is cut again when the window is resized.

= Do I need Elementor? =

No. Elementor is optional: when it is active you can also pick its Global Colors for the button.

= Is the hidden text still in the page for search engines? =

Yes. The whole text is in the HTML; the plugin only hides the rest in the browser until the button is clicked.

= Does it send data anywhere? =

No. The plugin makes no external requests.

== Screenshots ==

1. A long text collapsed to its first paragraph, with the "Read more..." button.
2. The same text expanded, with the "Read less" button at the end.
3. Settings screen: button texts, behavior, underline, typography, spacing and animation.

== Changelog ==

= 1.6.1 =
* Inline script and admin styles/scripts now loaded with the WordPress enqueue functions.

= 1.6.0 =
* Renamed to OpenVault Read More for wordpress.org (new slug `openvault-read-more`).
* English source strings; translations come from translate.wordpress.org.
* Settings saved by earlier versions are kept.
* Elementor Text Editor widget: new **Read more button** switch, no class to type.
* Choose how many paragraphs stay visible, or cut by lines with "…" before the button. Per element with `ovm-paragraphs-N` / `ovm-lines-N`.
* No longer requires Elementor: works with the block editor, WPBakery, Beaver Builder and any HTML with the `more` class.
* Wider "Gap before the button" field.
* The "Read less" button keeps its gap from the text.

= 1.5.2 =
* Settings screen restyled to match the OpenVault suite.

= 1.5.1 =
* Elementor v4: paragraphs revealed inside a Flexbox or Div Block with the `more` Global Class keep the container gap.
* Tested with Elementor 4.3.

= 1.5.0 =
* First public release.
