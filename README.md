![OpenVault Read More](.github/assets/banner.png)

# OpenVault Read More

[![WordPress.org](https://img.shields.io/wordpress/plugin/v/openvault-read-more?label=wordpress.org)](https://wordpress.org/plugins/openvault-read-more/) [![Active installs](https://img.shields.io/wordpress/plugin/installs/openvault-read-more)](https://wordpress.org/plugins/openvault-read-more/) ![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759b) ![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4) ![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

First paragraph of long texts plus a "Read more" button for the rest. Elementor, block editor, WPBakery, Beaver Builder or any HTML.

**[Install from wordpress.org](https://wordpress.org/plugins/openvault-read-more/)** · [Plugin page and docs](https://openvault.pro/plugins/openvault-ver-mas?utm_source=github&utm_medium=readme&utm_campaign=openvault-read-more) · [All OpenVault plugins](https://openvault.pro/plugins?utm_source=github&utm_medium=readme&utm_campaign=openvault-read-more) · [Reviews](https://wordpress.org/support/plugin/openvault-read-more/reviews/) · [Support forum](https://wordpress.org/support/plugin/openvault-read-more/)

## Description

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

**[Try it live](https://openvault.pro/plugins/openvault-ver-mas?utm_source=github&utm_medium=readme&utm_campaign=read-more#rm-demo)**: a text with several paragraphs and a single paragraph split with two line breaks.

## Screenshots

![A long text collapsed to its first paragraph, with the "Read more..." button.](.github/assets/screenshot-1.png)
*A long text collapsed to its first paragraph, with the "Read more..." button.*

![The same text expanded, with the "Read less" button at the end.](.github/assets/screenshot-2.png)
*The same text expanded, with the "Read less" button at the end.*

![Settings screen: button texts, behavior, underline, typography, spacing and animation.](.github/assets/screenshot-3.png)
*Settings screen: button texts, behavior, underline, typography, spacing and animation.*

## Installation

1. Install the plugin from *Plugins > Add New* and activate it.
2. Add the CSS class `more` to the text:
   * **Block editor**: select a Group that holds several Paragraphs (or a single Paragraph split with two line breaks) > **Advanced** > **Additional CSS class(es)**.
   * **Elementor**: in the Text Editor widget, turn on **Read more button** (Content tab) and, if you want, pick paragraphs or lines and how many. In any other widget, **Advanced** > **CSS Classes** > `more`. With Elementor v4 atomic elements, create a Global Class named `more` and apply it to a Paragraph (split at a blank line) or to a Flexbox / Div Block that holds several Paragraphs.
   * **WPBakery**: Text Block > **Extra class name**.
   * **Beaver Builder**: Text Editor module > **Advanced** > **Class**.
   * **HTML**: `<div class="more"><p>...</p><p>...</p></div>`.
3. (Optional) Adjust texts and styles in *Settings > OpenVault Read More*.

## FAQ

### Which elements can use it?

Any element whose content has more than one paragraph, or a single paragraph split with two line breaks. The first paragraph stays visible.

### How do I show more than one paragraph, or a few lines?

In *Settings > OpenVault Read More* > **What stays visible**, pick Paragraphs or Lines and the number. For a single element, add the class `ovm-paragraphs-2` (two paragraphs) or `ovm-lines-3` (three lines) next to `more`. In lines mode the text is cut at a word, ends in "…" and is followed by the button; it is cut again when the window is resized.

### Do I need Elementor?

No. Elementor is optional: when it is active you can also pick its Global Colors for the button.

### Is the hidden text still in the page for search engines?

Yes. The whole text is in the HTML; the plugin only hides the rest in the browser until the button is clicked.

### Does it send data anywhere?

No. The plugin makes no external requests.

## More from OpenVault

- **[OpenVault Pro](https://openvault.pro/pricing?utm_source=github&utm_medium=readme&utm_campaign=openvault-read-more)**: every plugin in the catalogue, updated from your WordPress dashboard.
- **[AI Alt Text & Image Renamer](https://openvault.pro/plugins/openvault-ai-image-renamer?utm_source=github&utm_medium=readme&utm_campaign=openvault-read-more)**: alt text and SEO filenames for your media library, written by a vision model (OpenAI, Anthropic or Gemini). Free + Pro.
- **[AI Translator for WPML](https://openvault.pro/plugins/openvault-ai-translator-for-wpml?utm_source=github&utm_medium=readme&utm_campaign=openvault-read-more)**: translate your WordPress site with AI through WPML, with translation memory and cost per language.

Also on wordpress.org: [Cloudflare Turnstile for Elementor Forms](https://wordpress.org/plugins/openvault-human-check-for-elementor-forms/), [reCAPTCHA for Elementor Forms](https://wordpress.org/plugins/openvault-spam-shield-with-recaptcha-for-elementor/), [Mega Menu for Elementor](https://wordpress.org/plugins/openvault-mega-menu-for-elementor/), [Icon Button for Elementor](https://wordpress.org/plugins/openvault-icon-button-for-elementor/), [Mobile Carousel for Elementor](https://wordpress.org/plugins/openvault-mobile-carousel-for-elementor/).

All our wordpress.org plugins: [profiles.wordpress.org/openvault](https://profiles.wordpress.org/openvault/).

The changelog is in [readme.txt](readme.txt). Issues and pull requests are welcome.

Made by [OpenVault](https://openvault.pro?utm_source=github&utm_medium=readme&utm_campaign=openvault-read-more). Not affiliated with WordPress, Elementor or WPML; their names are trademarks of their owners.
